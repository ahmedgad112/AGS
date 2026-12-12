<?php

namespace App\Listeners;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Str;

/** Sign-ins, sign-outs and refused attempts. Passwords are never read. */
class RecordAuthActivity
{
    public function handleLogin(Login $event): void
    {
        AuditLog::activity('login', [], (int) $event->user->getAuthIdentifier());
    }

    public function handleLogout(Logout $event): void
    {
        AuditLog::activity('logout', [], (int) $event->user->getAuthIdentifier());
    }

    /** The attempt is filed under the account it targeted, when there is one. */
    public function handleFailed(Failed $event): void
    {
        $email = (string) ($event->credentials['email'] ?? '');
        $userId = $event->user?->getAuthIdentifier() ?? User::where('email', Str::lower($email))->value('id');

        AuditLog::activity('login_failed', ['email' => $email], $userId === null ? null : (int) $userId);
    }

    public function handleLockout(Lockout $event): void
    {
        AuditLog::activity('lockout', ['email' => (string) $event->request->input('email')]);
    }

    public function handlePasswordReset(PasswordReset $event): void
    {
        AuditLog::activity('password_reset', [], (int) $event->user->getAuthIdentifier());
    }
}
