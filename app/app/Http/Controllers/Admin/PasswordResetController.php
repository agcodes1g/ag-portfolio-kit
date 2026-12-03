<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Service\TurnstileService;
use App\Support\AdminAuth;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password as PasswordBroker;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

/**
 * "Forgot password" by email. Reachable ONLY while the owner has switched it on in Admin -> Settings (404 otherwise,
 * so the pages do not exist for visitors). Always answers the same way, so it cannot be used to find out which
 * emails are admins. Two-step sign-in still applies after a reset.
 */
class PasswordResetController extends Controller
{
    public function __construct()
    {
        abort_unless(AdminAuth::resetEnabled(), 404);
    }

    public function showForgot()
    {
        return view('admin.forgot_password');
    }

    public function sendLink(Request $request, TurnstileService $turnstile)
    {
        if (! $turnstile->verify((string) $request->input('cf-turnstile-response', ''), (string) $request->ip())) {
            return back()->withErrors(['cf-turnstile-response' => 'Security verification failed. Please try again.']);
        }
        $data = $request->validate(['email' => ['required', 'email']]);

        $user = User::where('email', $data['email'])->where('is_admin', true)->first();
        if ($user) {
            PasswordBroker::sendResetLink(['email' => $user->email]);
        }

        return back()->with('status', 'If that email belongs to an admin account, a reset link is on its way. It expires in 60 minutes.');
    }

    public function showReset(Request $request, string $token)
    {
        return view('admin.reset_password', ['token' => $token, 'email' => (string) $request->query('email')]);
    }

    public function reset(Request $request)
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', Password::min(12)->letters()->mixedCase()->numbers()->uncompromised()],
        ]);

        $status = PasswordBroker::reset($data + ['password_confirmation' => $request->input('password_confirmation')], function (User $user, string $password) {
            abort_unless($user->is_admin, 403);
            $user->forceFill(['password' => Hash::make($password), 'remember_token' => Str::random(60)])->save();
            event(new PasswordReset($user));
        });

        return $status === PasswordBroker::PASSWORD_RESET
            ? redirect()->route('admin.login')->with('status', 'Password changed. Sign in with the new one.')
            : back()->withErrors(['email' => 'This reset link is invalid or has expired.'])->withInput($request->only('email'));
    }
}
