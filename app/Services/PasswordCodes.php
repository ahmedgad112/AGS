<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Six-digit codes for a forgotten password. One is made for any address typed, known or not, and
 * wrong guesses are counted for any address, so nothing about who has an account can be learned.
 */
class PasswordCodes
{
    public const int MINUTES = 10;

    /** Wrong guesses allowed before the address has to wait. */
    public const int TRIES = 5;

    public const int LOCK_MINUTES = 5;

    /** The wait between one code and the next. */
    public const int RESEND_SECONDS = 60;

    /** A new code for this address, replacing the one before. */
    public function make(string $email): string
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        Cache::put($this->key('code', $email), Hash::make($code), now()->addMinutes(self::MINUTES));
        Cache::put($this->key('sent', $email), now()->addSeconds(self::RESEND_SECONDS)->getTimestamp(), self::RESEND_SECONDS);

        return $code;
    }

    /**
     * Whether this is the address's live code. Every wrong one counts, even across new codes, and
     * the last one allowed throws the code away and starts the wait.
     */
    public function check(string $email, string $code): bool
    {
        if ($this->lockedFor($email) > 0) {
            return false;
        }

        $hash = Cache::get($this->key('code', $email));

        if (is_string($hash) && Hash::check($code, $hash)) {
            return true;
        }

        $wrong = $this->wrong($email) + 1;

        if ($wrong >= self::TRIES) {
            $this->forget($email);
            Cache::put($this->key('lock', $email), now()->addMinutes(self::LOCK_MINUTES)->getTimestamp(), now()->addMinutes(self::LOCK_MINUTES));
        } else {
            Cache::put($this->key('wrong', $email), $wrong, now()->addHour());
        }

        return false;
    }

    /** How many guesses remain. */
    public function left(string $email): int
    {
        return max(0, self::TRIES - $this->wrong($email));
    }

    /** Seconds until this address may try or ask again; zero when it may now. */
    public function lockedFor(string $email): int
    {
        return max(0, (int) Cache::get($this->key('lock', $email), 0) - now()->getTimestamp());
    }

    /** Seconds until another code may be sent; zero when it may now. */
    public function resendIn(string $email): int
    {
        return max(0, (int) Cache::get($this->key('sent', $email), 0) - now()->getTimestamp());
    }

    /** Clears the code and the count. A wait that has started still runs. */
    public function forget(string $email): void
    {
        Cache::forget($this->key('code', $email));
        Cache::forget($this->key('wrong', $email));
    }

    private function wrong(string $email): int
    {
        return (int) Cache::get($this->key('wrong', $email), 0);
    }

    private function key(string $kind, string $email): string
    {
        return "password-{$kind}:".hash('sha256', Str::lower(trim($email)));
    }
}
