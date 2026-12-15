<?php

namespace App\Http\Controllers;

use App\Actions\Fortify\ResetUserPassword;
use App\Mail\AdminMessage;
use App\Models\User;
use App\Services\PasswordCodes;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

use function Illuminate\Support\defer;

/** "Forgot password" by a code sent to the address. Every address gets the same answer. */
class PasswordCodeController extends Controller
{
    private const string SESSION = 'password_code_email';

    /** Set once the code was right: who may choose a new password, and until when. */
    private const string VERIFIED = 'password_code_verified';

    /** How many codes one address can be sent in an hour. */
    private const int CODES = 5;

    public function __construct(private PasswordCodes $codes) {}

    public function send(Request $request): RedirectResponse
    {
        $email = Str::lower((string) $request->validate(['email' => ['required', 'string', 'email', 'max:255']])['email']);
        $request->session()->put(self::SESSION, $email);
        $request->session()->forget(self::VERIFIED);

        // Past the limit nothing is sent, and the screen says the same as always.
        $perAddress = 'password-code:'.$email;
        $perVisitor = 'password-code-ip:'.$request->ip();

        if ($this->codes->lockedFor($email) === 0 && $this->codes->resendIn($email) === 0 && ! RateLimiter::tooManyAttempts($perAddress, self::CODES) && ! RateLimiter::tooManyAttempts($perVisitor, 10)) {
            RateLimiter::hit($perAddress, 3600);
            RateLimiter::hit($perVisitor, 600);

            $code = $this->codes->make($email);
            $language = app()->getLocale();

            // After the answer has gone, so how long it took says nothing either.
            defer(fn () => Mail::to($email)->send(new AdminMessage(
                (string) __('emails.code.subject', [], $language),
                (string) __('emails.code.body', ['code' => $code, 'minutes' => PasswordCodes::MINUTES], $language),
                $language,
                false,
            )));
        }

        return to_route('password.code');
    }

    public function show(Request $request): Response|RedirectResponse
    {
        $email = $request->session()->get(self::SESSION);

        return $email === null
            ? to_route('password.request')
            : Inertia::render('auth/PasswordCode', ['email' => $email, 'lockedFor' => $this->codes->lockedFor($email), 'resendIn' => $this->codes->resendIn($email)]);
    }

    /** Step one: the code alone. */
    public function check(Request $request): RedirectResponse
    {
        $email = $request->session()->get(self::SESSION);

        if ($email === null) {
            return to_route('password.request');
        }

        $input = $request->validate(['code' => ['required', 'string', 'digits:6']]);

        // The same words for a wrong or old code, whether or not the address has an account.
        if (! $this->codes->check($email, $input['code'])) {
            $left = $this->codes->left($email);

            throw ValidationException::withMessages(['code' => $this->codes->lockedFor($email) > 0
                ? __('messages.password_code.locked', ['minutes' => PasswordCodes::LOCK_MINUTES])
                : __('messages.password_code.wrong', ['left' => $left])]);
        }

        // Only whoever reads this mailbox can get here, so saying there is no account tells nobody else.
        if ($this->account($email) === null) {
            throw ValidationException::withMessages(['code' => __('messages.password_code.no_account', ['email' => $email])]);
        }

        // A code is used once; what it opened lasts a few minutes, for this browser only.
        $this->codes->forget($email);
        $request->session()->regenerate();
        $request->session()->put(self::VERIFIED, ['email' => $email, 'until' => now()->addMinutes(PasswordCodes::MINUTES)->getTimestamp()]);

        return to_route('password.new');
    }

    /** Step two: the new password. */
    public function edit(Request $request): Response|RedirectResponse
    {
        $email = $this->verified($request);

        return $email === null
            ? to_route('password.request')
            : Inertia::render('auth/NewPassword', ['email' => $email]);
    }

    public function reset(Request $request, ResetUserPassword $reset): RedirectResponse
    {
        $email = $this->verified($request);
        $user = $email === null ? null : $this->account($email);

        if ($user === null) {
            return to_route('password.request');
        }

        $input = $request->validate([
            'password' => ['required', 'string', 'confirmed'],
            'password_confirmation' => ['required', 'string'],
        ]);
        $reset->reset($user, $input);
        $request->session()->forget([self::SESSION, self::VERIFIED]);
        event(new PasswordReset($user));

        return to_route('login')->with('status', __('messages.password_code.changed'));
    }

    private function account(string $email): ?User
    {
        $user = User::where('email', $email)->first();

        return $user?->is_active ? $user : null;
    }

    private function verified(Request $request): ?string
    {
        $verified = $request->session()->get(self::VERIFIED);

        return is_array($verified) && $verified['until'] >= now()->getTimestamp() ? $verified['email'] : null;
    }
}
