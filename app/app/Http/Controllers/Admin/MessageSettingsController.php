<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlockedSender;
use App\Models\PlaceOption;
use App\Support\HomeSections;
use App\Support\MessageSettings;
use App\Support\SenderBlocklist;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/** Admin -> Message settings: email notifications, daily limit and the blocked sender list (with CSV import/export). */
class MessageSettingsController extends Controller
{
    private const MAX_ROWS = 5000;
    public const PER_PAGE = [20, 40, 50];

    public function show(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'in:'.implode(',', self::PER_PAGE)],
        ]);
        $search = trim((string) ($filters['q'] ?? ''));
        $perPage = (int) ($filters['per_page'] ?? self::PER_PAGE[0]);
        $blocked = BlockedSender::query()->when($search !== '', fn ($q) => $q->where('pattern', 'like', '%'.addcslashes($search, '%_\\').'%'))
            ->orderBy('pattern')->paginate($perPage)->withQueryString();

        // After removing the last entries of the last page, land on the page that still exists.
        if ($blocked->isEmpty() && $blocked->total() > 0) {
            return redirect($blocked->url($blocked->lastPage()));
        }

        return view('admin.message_settings', [
            'emailEnabled' => MessageSettings::emailEnabled(),
            'dailyLimit' => MessageSettings::dailyLimit(),
            'recipients' => MessageSettings::recipients(),
            'formOpen' => HomeSections::active('contact') && PlaceOption::enabled('show_form'),
            'mailer' => (string) config('mail.default'),
            'search' => $search,
            'blocked' => $blocked,
            'perPage' => $perPage,
            'perPageOptions' => self::PER_PAGE,
        ]);
    }

    public function save(Request $request)
    {
        $data = $request->validate([
            'daily_limit' => ['required', 'integer', 'between:'.MessageSettings::LIMIT_MIN.','.MessageSettings::LIMIT_MAX],
        ]);
        MessageSettings::save($request->boolean('email_enabled'), (int) $data['daily_limit']);

        return back()->with('success', 'Message settings saved.');
    }

    /** Sends a test mail to the signed-in admin so mail settings can be checked without waiting for a real message. */
    public function testEmail(Request $request)
    {
        $to = $request->user()->email;
        try {
            Mail::raw('This is a test from your portfolio. If you can read it, message notifications can be delivered.', fn ($m) => $m->to($to)->subject('Portfolio test email'));
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'The test email could not be sent. Check the MAIL_* settings in .env (details are in the log).');
        }
        $note = config('mail.default') === 'log' ? ' Note: MAIL_MAILER is "log", so it was only written to the log file, not delivered.' : '';

        return back()->with('success', "Test email sent to {$to}.{$note}");
    }

    public function add(Request $request)
    {
        $data = $request->validate(['patterns' => ['required', 'string', 'max:5000'], 'note' => ['nullable', 'string', 'max:190']]);
        $rows = collect(preg_split('/[\r\n,;]+/', $data['patterns']))->map(fn ($p) => trim($p))->filter()
            ->map(fn ($p) => [$p, $data['note'] ?? null])->values()->all();

        return back()->with('success', $this->summary($this->store($rows)));
    }

    public function remove(Request $request)
    {
        $data = $request->validate(['ids' => ['required', 'array', 'min:1'], 'ids.*' => ['integer']], ['ids.required' => 'Tick at least one entry first.']);
        $n = BlockedSender::whereIn('id', $data['ids'])->delete();

        return back()->with('success', "{$n} entr".($n === 1 ? 'y' : 'ies').' removed.');
    }

    public function import(Request $request)
    {
        $request->validate(['csv' => ['required', 'file', 'max:512', 'mimes:csv,txt']]);

        $rows = [];
        $handle = fopen($request->file('csv')->getRealPath(), 'r');
        $first = true;
        while (($line = fgetcsv($handle, 1000, ',', '"', '')) !== false) {
            $pattern = trim((string) ($line[0] ?? ''));
            if ($first) {
                $first = false;
                $pattern = preg_replace('/^\xEF\xBB\xBF/', '', $pattern); // Excel byte-order mark
                if (strtolower($pattern) === 'pattern') {
                    continue; // header row
                }
            }
            if ($pattern === '' || str_starts_with($pattern, '#')) {
                continue;
            }
            $rows[] = [$pattern, ltrim(trim((string) ($line[1] ?? '')), "'") ?: null];
            if (count($rows) > self::MAX_ROWS) {
                fclose($handle);

                return back()->with('error', 'That file has more than '.self::MAX_ROWS.' rows. Split it and upload again.');
            }
        }
        fclose($handle);

        $replace = $request->boolean('replace');
        $usable = array_filter($rows, fn ($r) => SenderBlocklist::normalize($r[0]) !== null);
        if ($replace && ! $usable) {
            return back()->with('error', 'Nothing in that file is usable, so the current list was left as it is.');
        }

        $result = DB::transaction(function () use ($rows, $replace) {
            if ($replace) {
                BlockedSender::query()->delete();
            }

            return $this->store($rows);
        });

        return back()->with('success', ($replace ? 'List replaced. ' : '').$this->summary($result));
    }

    public function template()
    {
        return $this->csv('blocked-senders-template.csv', [
            ['spammer@example.net', 'One exact address'],
            ['@spam-domain.com', 'Everyone at this domain'],
            ['noreply@', 'This mailbox name at any domain'],
            ['*promo*@', 'Any mailbox containing "promo" (* is a wildcard)'],
        ]);
    }

    public function export()
    {
        return $this->csv('blocked-senders.csv', BlockedSender::orderBy('pattern')->get()->map(fn ($b) => [$b->pattern, (string) $b->note])->all());
    }

    /** @return array{added:int, existing:int, invalid:int} */
    private function store(array $rows): array
    {
        $result = ['added' => 0, 'existing' => 0, 'invalid' => 0];
        foreach ($rows as [$raw, $note]) {
            $pattern = SenderBlocklist::normalize($raw);
            if ($pattern === null) {
                $result['invalid']++;
                continue;
            }
            $row = BlockedSender::firstOrCreate(['pattern' => $pattern], ['note' => $note ? mb_substr($note, 0, 190) : null]);
            $result[$row->wasRecentlyCreated ? 'added' : 'existing']++;
        }

        return $result;
    }

    private function summary(array $r): string
    {
        return "{$r['added']} added, {$r['existing']} already on the list, {$r['invalid']} not usable.";
    }

    private function csv(string $name, array $rows)
    {
        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['pattern', 'note'], ',', '"', '');
            foreach ($rows as $r) {
                // Cells starting with = + - @ would run as formulas in a spreadsheet: prefix a quote (import strips it).
                fputcsv($out, array_map(fn ($c) => preg_match('/^[=+\-@]/', $c) ? "'".$c : $c, $r), ',', '"', '');
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
