<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Totp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/** The signed-in admin's own account. Every change here needs the current password. */
class ProfileController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();
        $pending = $user->two_factor_secret && ! $user->two_factor_confirmed_at;

        return view('admin.profile', [
            'user' => $user,
            'setupSecret' => $pending ? $user->two_factor_secret : null,
            'setupUri' => $pending ? Totp::uri($user->two_factor_secret, $user->email, config('app.name')) : null,
            'recoveryLeft' => $user->hasTwoFactor() ? count((array) $user->two_factor_recovery_codes) : 0,
        ]);
    }

    public function updateDetails(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:190', Rule::unique('users', 'email')->ignore($user->id)],
            'current_password' => ['required', 'current_password'],
        ]);
        $user->forceFill(['name' => $data['name'], 'email' => strtolower($data['email'])])->save();

        return back()->with('success', 'Profile updated.');
    }

    /** Only controls what is sent to your own address, so no password is asked. */
    public function updateNotifications(Request $request)
    {
        $on = $request->boolean('notify_messages');
        $request->user()->forceFill(['notify_messages' => $on])->save();

        return back()->with('success', $on ? 'You will get new contact messages by email.' : 'Message emails to you are off.');
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(12)->letters()->mixedCase()->numbers()->uncompromised()],
        ]);
        $request->user()->forceFill(['password' => Hash::make($data['password'])])->save();
        $request->session()->regenerate();

        return back()->with('success', 'Password changed.');
    }

    /** Step 1 of enabling two-step sign-in: password, then a secret to add to the authenticator app. */
    public function twoFactorStart(Request $request)
    {
        $request->validate(['current_password' => ['required', 'current_password']]);
        $user = $request->user();
        if ($user->hasTwoFactor()) {
            return back()->with('error', 'Two-step sign-in is already on.');
        }
        $user->forceFill(['two_factor_secret' => Totp::generateSecret(), 'two_factor_confirmed_at' => null, 'two_factor_recovery_codes' => null, 'two_factor_last_step' => null])->save();

        return redirect()->route('admin.profile')->with('success', 'Add the key to your authenticator app, then enter a code below to finish.');
    }

    /** Step 2: prove the app works by entering a current code. Recovery codes are shown once. */
    public function twoFactorConfirm(Request $request)
    {
        $user = $request->user();
        $data = $request->validate(['code' => ['required', 'string', 'max:12']]);
        if (! $user->two_factor_secret || $user->two_factor_confirmed_at) {
            return redirect()->route('admin.profile');
        }
        $key = '2fa-setup|'.$user->id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['code' => 'Too many attempts. Wait a minute and try again.']);
        }
        $step = Totp::verify($user->two_factor_secret, $data['code']);
        if ($step === null) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['code' => 'That code is not valid. Check the app and your phone clock.']);
        }
        RateLimiter::clear($key);

        [$plain, $hashed] = Totp::recoveryCodes();
        $user->forceFill(['two_factor_confirmed_at' => now(), 'two_factor_last_step' => $step, 'two_factor_recovery_codes' => $hashed])->save();

        return redirect()->route('admin.profile')->with('success', 'Two-step sign-in is ON.')->with('recovery_codes', $plain);
    }

    public function twoFactorCancelSetup(Request $request)
    {
        $user = $request->user();
        if (! $user->hasTwoFactor()) {
            $user->clearTwoFactor();
        }

        return redirect()->route('admin.profile');
    }

    public function twoFactorDisable(Request $request)
    {
        $request->validate(['current_password' => ['required', 'current_password']]);
        $request->user()->clearTwoFactor();

        return back()->with('success', 'Two-step sign-in is OFF.');
    }

    public function twoFactorRecovery(Request $request)
    {
        $request->validate(['current_password' => ['required', 'current_password']]);
        $user = $request->user();
        abort_unless($user->hasTwoFactor(), 404);
        [$plain, $hashed] = Totp::recoveryCodes();
        $user->forceFill(['two_factor_recovery_codes' => $hashed])->save();

        return back()->with('success', 'New recovery codes created. The old ones no longer work.')->with('recovery_codes', $plain);
    }
}
