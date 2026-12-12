<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Signing in as another account, for support, and returning to your own. */
class ImpersonationController extends Controller
{
    public function start(Request $request, User $user): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->canImpersonate($user), 403);

        AuditLog::activity('impersonation_started', ['user' => $user->name]);
        // Set before signing in, so the sign-in itself is logged against the real person.
        $request->session()->put('impersonator_id', $actor->id);
        $request->session()->forget('auth.password_confirmed_at');
        Auth::login($user);

        return to_route('dashboard');
    }

    public function leave(Request $request): RedirectResponse
    {
        $actor = User::where('id', $request->session()->pull('impersonator_id'))->first();
        abort_unless($actor !== null, 403);

        // The right to return is checked again: the account may have changed meanwhile.
        if (! $actor->is_active || ! $actor->isSuperAdmin()) {
            Auth::logout();
            $request->session()->invalidate();

            return to_route('login');
        }

        $name = $request->user()->name;
        $request->session()->forget('auth.password_confirmed_at');
        Auth::login($actor);
        AuditLog::activity('impersonation_stopped', ['user' => $name]);

        return to_route('admin.users.index');
    }
}
