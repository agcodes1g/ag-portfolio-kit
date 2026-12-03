<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use App\Models\PlaceOption;
use App\Service\TurnstileService;
use App\Support\HomeSections;
use App\Support\MessageNotifier;
use App\Support\MessageSettings;
use App\Support\SenderBlocklist;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class ContactController extends Controller
{
    public function send(Request $request, TurnstileService $turnstile)
    {
        // The form can be switched off in Admin (whole Contact section, or just the form); a direct POST must not bypass that.
        abort_unless(HomeSections::active('contact') && PlaceOption::enabled('show_form'), 404);

        // Honeypot: bots fill the hidden field. Pretend success, store nothing.
        if ($request->filled('website')) {
            return $this->thanks();
        }

        if (! $turnstile->verify((string) $request->input('cf-turnstile-response', ''), (string) $request->ip())) {
            return back()->withErrors(['cf-turnstile-response' => 'Security verification failed. Please try again.'])->withInput();
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email:rfc', 'max:150'],
            'message' => ['required', 'string', 'min:5', 'max:3000'],
        ]);

        if (SenderBlocklist::blocks($data['email'])) {
            throw ValidationException::withMessages(['email' => 'This email address cannot be used here. Please use a personal or work address that can receive replies.']);
        }

        // Daily cap per IP (adjustable in Admin -> Message settings). Only messages actually accepted are counted.
        $key = 'contact-day:'.$request->ip();
        $limit = MessageSettings::dailyLimit();
        if (RateLimiter::tooManyAttempts($key, $limit)) {
            throw ValidationException::withMessages(['message' => "You have reached the limit of {$limit} messages per day. Please try again tomorrow."]);
        }

        // Always stored in the app first; email is an extra that must never block or lose a message.
        $message = ContactMessage::create($data + ['ip' => $request->ip()]);
        RateLimiter::hit($key, 86400);

        // Sent after the response, so a slow or broken mail server never delays or breaks the visitor's submit.
        defer(fn () => MessageNotifier::send($message));

        return $this->thanks();
    }

    private function thanks()
    {
        return redirect()->to(route('home').'#contact')->with('success', 'Thanks, your message was sent.');
    }
}
