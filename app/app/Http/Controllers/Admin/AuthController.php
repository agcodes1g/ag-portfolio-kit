<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Service\TurnstileService;
use App\Support\Totp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    private const PENDING_TTL = 300; // seconds allowed between password step and code step

    public function showLogin()
    {
        return Auth::check() && Auth::user()->is_admin
            ? redirect()->route('admin.dashboard')
            : view('admin.login');
    }

    public function login(Request $request, TurnstileService $turnstile)
    {
        if (! $turnstile->verify((string) $request->input('cf-turnstile-response', ''), (string) $request->ip())) {
            return back()->withErrors(['cf-turnstile-response' => 'Security verification failed. Please try again.'])->withInput($request->only('email'));
        }

        $data = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);

        // 5 attempts per email+IP per minute, then lock out for the rest of that minute.
        $throttleKey = Str::lower($data['email']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            throw ValidationException::withMessages(['email' => "Too many attempts. Try again in {$seconds} seconds."]);
        }

        // Only admin accounts can sign in here; same error for "no such user" and "wrong password".
        $provider = Auth::guard('web')->getProvider();
        $user = $provider->retrieveByCredentials(['email' => $data['email']]);
        if (! $user instanceof User || ! $user->is_admin || ! $provider->validateCredentials($user, ['password' => $data['password']])) {
            RateLimiter::hit($throttleKey, 60);
            throw ValidationException::withMessages(['email' => 'These credentials do not match our records.']);
        }

        RateLimiter::clear($throttleKey);

        // Two-step: park the verified user in the session (NOT logged in yet) until the code is accepted.
        if ($user->hasTwoFactor()) {
            $request->session()->regenerate();
            $request->session()->put('2fa.user', $user->id);
            $request->session()->put('2fa.at', time());

            return redirect()->route('admin.two-factor.challenge');
        }

        return $this->finish($request, $user);
    }

    public function showChallenge(Request $request)
    {
        if (! $this->pendingUser($request)) {
            return redirect()->route('admin.login');
        }

        return view('admin.two_factor_challenge');
    }

    public function challenge(Request $request)
    {
        $user = $this->pendingUser($request);
        if (! $user) {
            return redirect()->route('admin.login')->withErrors(['email' => 'That sign-in expired. Please start again.']);
        }
        $data = $request->validate(['code' => ['required', 'string', 'max:32']]);

        $key = '2fa|'.$user->id.'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['code' => 'Too many attempts. Try again in '.RateLimiter::availableIn($key).' seconds.']);
        }

        $input = trim($data['code']);
        $ok = false;

        if (preg_match('/^\d{3}\s?\d{3}$/', $input)) {
            $step = Totp::verify((string) $user->two_factor_secret, $input, $user->two_factor_last_step);
            if ($step !== null) {
                $user->forceFill(['two_factor_last_step' => $step])->save(); // a code works once
                $ok = true;
            }
        } else {
            // Recovery code: one use, then it is gone.
            $hash = hash('sha256', strtolower($input));
            $codes = (array) $user->two_factor_recovery_codes;
            if (($i = array_search($hash, $codes, true)) !== false) {
                unset($codes[$i]);
                $user->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();
                $ok = true;
            }
        }

        if (! $ok) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['code' => 'That code is not valid.']);
        }

        RateLimiter::clear($key);

        return $this->finish($request, $user);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')->with('status', 'You have been signed out.');
    }

    private function finish(Request $request, User $user)
    {
        Auth::login($user, false);
        $request->session()->forget(['2fa.user', '2fa.at']);
        $request->session()->regenerate();

        return redirect()->intended(route('admin.dashboard'));
    }

    private function pendingUser(Request $request): ?User
    {
        $id = $request->session()->get('2fa.user');
        $at = (int) $request->session()->get('2fa.at', 0);
        if (! $id || time() - $at > self::PENDING_TTL) {
            $request->session()->forget(['2fa.user', '2fa.at']);

            return null;
        }
        $user = User::find($id);

        return $user && $user->is_admin && $user->hasTwoFactor() ? $user : null;
    }
}
