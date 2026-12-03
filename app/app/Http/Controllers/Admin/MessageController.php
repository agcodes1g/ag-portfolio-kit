<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    public const PER_PAGE = [10, 20, 40, 50];

    public function index(Request $request)
    {
        $filters = $request->validate([
            'tab' => ['nullable', 'in:pending,completed'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'per_page' => ['nullable', 'integer', 'in:'.implode(',', self::PER_PAGE)],
        ]);
        $tab = $filters['tab'] ?? 'pending';
        $perPage = (int) ($filters['per_page'] ?? self::PER_PAGE[0]);

        $inRange = fn () => ContactMessage::query()
            ->when($filters['from'] ?? null, fn ($q, $d) => $q->where('created_at', '>=', $d.' 00:00:00'))
            ->when($filters['to'] ?? null, fn ($q, $d) => $q->where('created_at', '<=', $d.' 23:59:59'));

        $messages = ($tab === 'completed' ? $inRange()->whereNotNull('read_at') : $inRange()->whereNull('read_at'))
            ->orderByDesc('created_at')->orderByDesc('id') // newest first
            ->paginate($perPage)->withQueryString();

        // After deleting or moving the last rows of the last page, land on the page that still exists.
        if ($messages->isEmpty() && $messages->total() > 0) {
            return redirect($messages->url($messages->lastPage()));
        }

        return view('admin.messages', [
            'messages' => $messages, 'tab' => $tab, 'perPage' => $perPage, 'perPageOptions' => self::PER_PAGE,
            'from' => $filters['from'] ?? '', 'to' => $filters['to'] ?? '',
            'counts' => ['pending' => $inRange()->whereNull('read_at')->count(), 'completed' => $inRange()->whereNotNull('read_at')->count()],
        ]);
    }

    /** Toggle one message between pending (unread) and completed (read). */
    public function read(ContactMessage $message)
    {
        // read_at is not mass-assignable (the public form uses create()), so it must be set explicitly.
        $message->forceFill(['read_at' => $message->read_at ? null : now()])->save();

        return back()->with('success', $message->read_at ? 'Moved to Completed.' : 'Moved back to Pending.');
    }

    /** Actions on the ticked messages. Delete needs the typed confirmation, checked here too. */
    public function bulk(Request $request)
    {
        $data = $request->validate([
            'action' => ['required', 'in:read,unread,delete'],
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['integer'],
            'confirm' => ['required_if:action,delete', 'nullable', 'in:DELETE'],
        ], ['ids.required' => 'Tick at least one message first.']);

        $query = ContactMessage::whereIn('id', $data['ids']);
        $count = match ($data['action']) {
            'delete' => $query->delete(),
            'read' => $query->whereNull('read_at')->update(['read_at' => now()]), // query update: no mass-assignment guard
            'unread' => $query->update(['read_at' => null]),
        };
        $verb = ['delete' => 'deleted', 'read' => 'moved to Completed', 'unread' => 'moved to Pending'][$data['action']];

        return back()->with('success', "{$count} message(s) {$verb}.");
    }

    public function destroy(Request $request, ContactMessage $message)
    {
        // Destructive: typed confirmation, checked server-side too.
        $request->validate(['confirm' => ['required', 'in:DELETE']]);
        $message->delete();

        return back()->with('success', 'Message deleted.');
    }
}
