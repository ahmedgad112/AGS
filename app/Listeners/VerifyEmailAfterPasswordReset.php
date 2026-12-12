<?php

namespace App\Listeners;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;

/** Completing a reset from the emailed link proves the invited user owns the address. */
class VerifyEmailAfterPasswordReset
{
    public function handle(PasswordReset $event): void
    {
        if ($event->user instanceof User && ! $event->user->hasVerifiedEmail()) {
            $event->user->markEmailAsVerified();
        }
    }
}
