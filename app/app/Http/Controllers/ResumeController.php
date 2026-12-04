<?php

namespace App\Http\Controllers;

use App\Mail\ResumeLinkMail;
use App\Models\PortfolioPage;
use App\Models\Resume;
use App\Models\ResumeLog;
use App\Service\TurnstileService;
use App\Support\HomeSource;
use App\Support\PageSource;
use App\Support\Resumes;
use App\Support\SenderBlocklist;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * The public resume button: e-mail address + checks, then download, view or e-mailed link, all written to the log.
 * Files are private: the only way to one is a random, expiring link created here.
 */
class ResumeController extends Controller
{
    private const MAX_OPENS = 20;   // per link
    private const HEADERS = ['X-Robots-Tag' => 'noindex, nofollow, noarchive', 'Cache-Control' => 'no-store, private', 'Referrer-Policy' => 'no-referrer'];

    public function request(Request $request, TurnstileService $turnstile)
    {
        // Where the form came from decides which resume is offered. A switched-off section cannot be posted to.
        $page = null;
        if ($slug = (string) $request->input('page', '')) {
            $page = PortfolioPage::where('slug', $slug)->firstOrFail();
            $isAdmin = (bool) $request->user()?->is_admin;
            abort_unless($isAdmin || PortfolioPage::live()->whereKey($page->id)->exists(), 404);
        }
        $src = $page ? new PageSource($page) : new HomeSource;
        abort_unless($src->active('resume') && ($resume = Resumes::offered($src)), 404);

        $back = ($page ? $page->url() : route('home')).'#resume';
        $fail = fn (string $field, string $message) => redirect()->to($back)->withErrors([$field => $message], 'resume')->withInput($request->only('email'));

        // Honeypot: bots fill the hidden field. Pretend success, do nothing.
        if ($request->filled('website')) {
            return redirect()->to($back)->with('resume_sent', 'Thanks.');
        }
        if (! $turnstile->verify((string) $request->input('cf-turnstile-response', ''), (string) $request->ip())) {
            return $fail('email', 'Security verification failed. Please try again.');
        }

        $check = Validator::make($request->only('email'), ['email' => ['required', 'string', Resumes::checkDomain() ? 'email:rfc,dns' : 'email:rfc', 'max:150']],
            ['email.email' => 'Please enter a real e-mail address that can receive mail.']);
        if ($check->fails()) {
            return $fail('email', $check->errors()->first('email'));
        }
        $email = Str::lower($check->validated()['email']);
        $mode = Resumes::mode();
        $entry = [
            'resume_id' => $resume->id, 'resume_title' => $resume->title, 'email' => $email, 'mode' => $mode, 'page' => $page?->slug,
            'ip' => $request->ip(), 'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
        ];

        $limit = Resumes::dailyLimit();
        $keys = ['resume-ip:'.$request->ip(), 'resume-mail:'.sha1($email)];
        foreach ($keys as $key) {
            if (RateLimiter::tooManyAttempts($key, $limit)) {
                return $fail('email', 'The daily limit for this request has been reached. Please try again tomorrow.');
            }
        }

        if (SenderBlocklist::blocks($email)) {
            foreach ($keys as $key) {
                RateLimiter::hit($key, 86400);
            }
            ResumeLog::record($entry + ['event' => 'blocked']);

            return $fail('email', 'This email address cannot be used here. Please use a personal or work address.');
        }
        foreach ($keys as $key) {
            RateLimiter::hit($key, 86400);
        }
        Resumes::prune();

        $token = Str::random(48);
        $log = ResumeLog::record($entry + [
            'event' => 'requested', 'token_hash' => hash('sha256', $token),
            'expires_at' => $mode === 'email' ? now()->addHours(Resumes::linkHours()) : now()->addMinutes(30),
        ]);
        $link = route('resume.open', $token);

        if ($mode !== 'email') {
            return redirect()->to($back)->with('resume_ready', ['url' => $link, 'mode' => $mode]);
        }

        try {
            Mail::to($email)->send(new ResumeLinkMail($src->name(), $link, Resumes::linkHours()));
        } catch (\Throwable $e) {
            report($e);
            $log->forceFill(['event' => 'email_failed', 'token_hash' => null])->save();

            return $fail('email', 'The e-mail could not be sent just now. Please try again later.');
        }
        $log->forceFill(['event' => 'emailed'])->save();

        return redirect()->to($back)->with('resume_sent', 'Check your inbox: the link is on its way to '.$email.'.');
    }

    /** The link: downloads the file, or shows the read-only viewer. Every opening is logged. */
    public function open(Request $request, string $token)
    {
        [$log, $resume] = $this->grant($token);
        if (! $resume) {
            return response()->view('public.resume_expired', [], 410)->withHeaders(self::HEADERS);
        }
        $this->note($request, $log, $log->mode === 'view' ? 'viewed' : 'downloaded');

        if ($log->mode === 'view') {
            return response()->view('public.resume_view', ['resume' => $resume, 'fileUrl' => route('resume.file', $token)])->withHeaders(self::HEADERS);
        }

        return Storage::disk('local')->download($resume->file_path, $resume->downloadName(), self::HEADERS + ['Content-Type' => 'application/pdf']);
    }

    /** The bytes the read-only viewer draws. */
    public function file(string $token)
    {
        [$log, $resume] = $this->grant($token);
        abort_unless($resume && $log->mode === 'view', 404);

        return Storage::disk('local')->response($resume->file_path, 'resume.pdf', self::HEADERS + ['Content-Type' => 'application/pdf']);
    }

    /** @return array{0: ?ResumeLog, 1: ?Resume} the request behind a still-valid link */
    private function grant(string $token): array
    {
        $log = ResumeLog::where('token_hash', hash('sha256', $token))->where('expires_at', '>', now())->first();
        $resume = $log?->resume_id ? Resume::find($log->resume_id) : null;
        if (! $resume || ! Storage::disk('local')->exists($resume->file_path)) {
            return [$log, null];
        }

        return [$log, $resume];
    }

    private function note(Request $request, ResumeLog $grant, string $event): void
    {
        $key = 'resume-open:'.$grant->id;
        abort_if(RateLimiter::tooManyAttempts($key, self::MAX_OPENS), 429);
        RateLimiter::hit($key, 86400 * 30);

        ResumeLog::record([
            'resume_id' => $grant->resume_id, 'resume_title' => $grant->resume_title, 'email' => $grant->email, 'mode' => $grant->mode,
            'page' => $grant->page, 'event' => $event, 'ip' => $request->ip(), 'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
        ]);
    }
}
