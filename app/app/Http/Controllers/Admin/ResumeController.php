<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\Resume;
use App\Models\ResumeLog;
use App\Support\HomeSections;
use App\Support\Resumes;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/** Admin -> Resumes: uploaded versions, what the public button does, and the audit log. */
class ResumeController extends Controller
{
    public const PER_PAGE = [20, 40, 50];

    public function index(Request $request)
    {
        $q = trim($request->validate(['q' => ['nullable', 'string', 'max:100']])['q'] ?? '');
        $resumes = Resume::query()
            ->when($q !== '', function ($query) use ($q) {
                $like = '%'.addcslashes($q, '%_\\').'%';
                $query->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('tags', 'like', $like)->orWhere('note', 'like', $like));
            })
            ->orderByDesc('is_live')->orderByDesc('id')->paginate(20)->withQueryString();
        if ($resumes->isEmpty() && $resumes->total() > 0) {
            return redirect($resumes->url($resumes->lastPage()));
        }

        return view('admin.resumes.index', [
            'resumes' => $resumes, 'q' => $q, 'live' => Resume::live(),
            'sectionOn' => HomeSections::active('resume'),
            'mailIsLog' => in_array(config('mail.default'), ['log', 'array'], true),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules() + ['file' => ['required', 'file', 'mimes:pdf', 'max:5120']],
            ['file.mimes' => 'Only PDF files can be uploaded.', 'file.max' => 'The PDF must be 5 MB or smaller.']);
        $file = $request->file('file');
        if (file_get_contents($file->getRealPath(), false, null, 0, 5) !== '%PDF-') {
            return back()->withErrors(['file' => 'That file is not a real PDF.'])->withInput();
        }

        $resume = new Resume(['title' => $data['title'], 'tags' => $data['tags'] ?? null, 'note' => $data['note'] ?? null]);
        $resume->file_path = $file->store('resumes', 'local');
        $resume->original_name = mb_substr($file->getClientOriginalName(), 0, 150);
        $resume->size = $file->getSize();
        $resume->is_live = ! Resume::where('is_live', true)->exists(); // the first one is live straight away
        $resume->save();

        return back()->with('success', 'Resume uploaded.'.($resume->is_live ? ' It is the live version.' : ' Press "Make live" to offer it.'));
    }

    public function update(Request $request, Resume $resume)
    {
        $resume->fill($request->validate($this->rules()))->save();

        return back()->with('success', 'Details saved.');
    }

    public function makeLive(Resume $resume)
    {
        DB::transaction(function () use ($resume) {
            Resume::where('is_live', true)->update(['is_live' => false]);
            $resume->forceFill(['is_live' => true])->save();
        });

        return back()->with('success', "\"{$resume->title}\" is now the live resume.");
    }

    /** Admin's own look at a file (not logged). */
    public function file(Request $request, Resume $resume)
    {
        abort_unless(Storage::disk('local')->exists($resume->file_path), 404);
        $headers = ['Content-Type' => 'application/pdf', 'Cache-Control' => 'no-store, private'];

        return $request->boolean('download')
            ? Storage::disk('local')->download($resume->file_path, $resume->downloadName(), $headers)
            : Storage::disk('local')->response($resume->file_path, $resume->downloadName(), $headers);
    }

    /** One or many. Typed confirmation, checked here too. */
    public function destroy(Request $request)
    {
        $data = $this->confirmedIds($request);
        $count = Resume::whereIn('id', $data)->get()->each->delete()->count(); // model delete also removes the file

        return back()->with('success', "{$count} resume(s) deleted.");
    }

    public function settings(Request $request)
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(array_keys(Resumes::MODES))],
            'link_hours' => ['required', 'integer', 'between:1,720'],
            'daily_limit' => ['required', 'integer', 'between:1,50'],
            'retention_months' => ['required', Rule::in(array_keys(Resumes::RETENTION))],
        ]);
        foreach ($data as $key => $value) {
            AppSetting::set("resume.{$key}", (string) $value);
        }
        AppSetting::set('resume.check_domain', $request->boolean('check_domain') ? '1' : '0');

        return back()->with('success', 'Resume settings saved.');
    }

    public function log(Request $request)
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'q' => ['nullable', 'string', 'max:100'],
            'event' => ['nullable', Rule::in(array_keys(ResumeLog::EVENTS))],
            'per_page' => ['nullable', Rule::in(self::PER_PAGE)],
        ]);
        Resumes::prune();
        $perPage = (int) ($filters['per_page'] ?? self::PER_PAGE[0]);
        $like = ($filters['q'] ?? '') !== '' ? '%'.addcslashes($filters['q'], '%_\\').'%' : null;

        $logs = ResumeLog::query()
            ->when($filters['from'] ?? null, fn ($q, $d) => $q->where('created_at', '>=', $d.' 00:00:00'))
            ->when($filters['to'] ?? null, fn ($q, $d) => $q->where('created_at', '<=', $d.' 23:59:59'))
            ->when($filters['event'] ?? null, fn ($q, $e) => $q->where('event', $e))
            ->when($like, fn ($q) => $q->where(fn ($w) => $w->where('email', 'like', $like)->orWhere('resume_title', 'like', $like)->orWhere('ip', 'like', $like)))
            ->orderByDesc('id')->paginate($perPage)->withQueryString();
        if ($logs->isEmpty() && $logs->total() > 0) {
            return redirect($logs->url($logs->lastPage()));
        }

        return view('admin.resumes.log', ['logs' => $logs, 'filters' => $filters, 'perPage' => $perPage, 'perPageOptions' => self::PER_PAGE]);
    }

    public function destroyLog(Request $request)
    {
        $count = ResumeLog::whereIn('id', $this->confirmedIds($request))->delete();

        return back()->with('success', "{$count} log entr".($count === 1 ? 'y' : 'ies').' deleted.');
    }

    private function confirmedIds(Request $request): array
    {
        return $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['integer'],
            'confirm' => ['required', 'in:DELETE'],
        ], ['ids.required' => 'Tick at least one first.', 'confirm.in' => 'Type DELETE to confirm.', 'confirm.required' => 'Type DELETE to confirm.'])['ids'];
    }

    private function rules(): array
    {
        return ['title' => ['required', 'string', 'max:150'], 'tags' => ['nullable', 'string', 'max:255'], 'note' => ['nullable', 'string', 'max:500']];
    }
}
