<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\AdminAuth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Admin accounts: at most AdminAuth::maxAdmins(). Every change needs the signed-in admin's own password.
 * Your OWN account is read-only here (change it in My profile). The root admin (id 1) cannot be removed, and nobody
 * else can change it either: otherwise "cannot be deleted" would be worthless (reset its password and take it over).
 */
class UserController extends Controller
{
    public function index()
    {
        return view('admin.users', ['users' => User::where('is_admin', true)->orderBy('id')->get(), 'max' => AdminAuth::maxAdmins()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:190', 'unique:users,email'],
            'password' => ['required', Password::min(12)->letters()->mixedCase()->numbers()->uncompromised()],
            'current_password' => ['required', 'current_password'],
        ]);
        if (User::where('is_admin', true)->count() >= AdminAuth::maxAdmins()) {
            return back()->with('error', 'The limit of '.AdminAuth::maxAdmins().' admin accounts is reached. Remove one first.');
        }
        $u = new User(['name' => $data['name'], 'email' => strtolower($data['email']), 'password' => Hash::make($data['password'])]);
        $u->is_admin = true;
        $u->notify_messages = $request->boolean('notify_messages');
        $u->save();

        return back()->with('success', "Admin {$u->email} added.");
    }

    public function update(Request $request, User $user)
    {
        abort_unless($user->is_admin, 404);
        if ($refusal = $this->locked($request, $user)) {
            return $refusal;
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:190', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', Password::min(12)->letters()->mixedCase()->numbers()->uncompromised()],
            'current_password' => ['required', 'current_password'],
        ]);
        $user->forceFill(['name' => $data['name'], 'email' => strtolower($data['email']), 'notify_messages' => $request->boolean('notify_messages')]);
        if (filled($data['password'] ?? null)) {
            $user->password = Hash::make($data['password']);
        }
        $user->save();

        return back()->with('success', 'Account updated.');
    }

    /** Lock-out rescue: clears another admin's two-step sign-in (they must set it up again). */
    public function resetTwoFactor(Request $request, User $user)
    {
        abort_unless($user->is_admin, 404);
        if ($refusal = $this->locked($request, $user)) {
            return $refusal;
        }
        $request->validate(['current_password' => ['required', 'current_password']]);
        $user->clearTwoFactor();

        return back()->with('success', "Two-step sign-in cleared for {$user->email}.");
    }

    public function destroy(Request $request, User $user)
    {
        abort_unless($user->is_admin, 404);
        $request->validate(['confirm' => ['required', 'in:DELETE'], 'current_password' => ['required', 'current_password']]);
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'You cannot remove your own account.');
        }
        if ($user->isRoot()) {
            return back()->with('error', 'The root admin cannot be removed.');
        }
        if (User::where('is_admin', true)->count() <= 1) {
            return back()->with('error', 'The last admin cannot be removed.');
        }
        $user->delete();

        return back()->with('success', 'Admin removed.');
    }

    /** Why this record cannot be edited from the users screen, as a redirect; null when it can. */
    private function locked(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Change your own account in My profile.');
        }
        if ($user->isRoot()) {
            return back()->with('error', 'The root admin can only be changed by that admin, in My profile.');
        }

        return null;
    }
}
