<?php

use App\Mail\AdminMessage;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::resetPasswords());
});

test('reset password link screen can be rendered', function () {
    $response = $this->get(route('password.request'));

    $response->assertOk();
});

test('a reset link, as sent with an invitation, can be made', function () {
    Notification::fake();

    $user = User::factory()->create();

    Password::sendResetLink(['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class);
});

test('reset password screen can be rendered', function () {
    Notification::fake();

    $user = User::factory()->create();

    Password::sendResetLink(['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function ($notification) {
        $response = $this->get(route('password.reset', $notification->token));

        $response->assertOk();

        return true;
    });
});

test('password can be reset with valid token', function () {
    Notification::fake();

    $user = User::factory()->create();

    Password::sendResetLink(['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
        $response = $this->post(route('password.update'), [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('login'));

        return true;
    });
});

test('password cannot be reset with invalid token', function () {
    $user = User::factory()->create();

    $response = $this->post(route('password.update'), [
        'token' => 'invalid-token',
        'email' => $user->email,
        'password' => 'newpassword123',
        'password_confirmation' => 'newpassword123',
    ]);

    $response->assertSessionHasErrors('email');
});

/** The code inside the one email that was sent. */
function sentCode(string $to): string
{
    $mail = Mail::sent(AdminMessage::class, fn (AdminMessage $mail) => $mail->hasTo($to))->last();
    preg_match('/\b(\d{6})\b/', $mail->body, $match);

    return $match[1];
}

test('known and unknown addresses get the same answer and a code', function () {
    Mail::fake();
    $user = User::factory()->create();

    foreach ([$user->email, 'nobody@example.com'] as $email) {
        $this->post(route('password.email'), ['email' => $email])
            ->assertRedirect(route('password.code'))->assertSessionHasNoErrors();
        Mail::assertSent(AdminMessage::class, fn (AdminMessage $mail) => $mail->hasTo($email));
    }

    Mail::assertSentCount(2);
});

test('the right code opens the new password page, once', function () {
    Mail::fake();
    $user = User::factory()->create();
    $secret = ['password' => 'brand-new-secret', 'password_confirmation' => 'brand-new-secret'];
    $this->post(route('password.email'), ['email' => $user->email]);
    $code = sentCode($user->email);

    $this->get(route('password.code'))->assertOk();
    // Without the code, the password page and its form stay shut.
    $this->get(route('password.new'))->assertRedirect(route('password.request'));
    $this->post(route('password.new.store'), $secret)->assertRedirect(route('password.request'));

    $this->post(route('password.code.check'), ['code' => $code])->assertRedirect(route('password.new'));
    $this->get(route('password.new'))->assertOk();
    $this->post(route('password.new.store'), $secret)->assertRedirect(route('login'));
    expect(Hash::check('brand-new-secret', $user->fresh()->password))->toBeTrue();
    $this->post(route('password.new.store'), $secret)->assertRedirect(route('password.request'));
});

test('what a code opened closes after a few minutes', function () {
    Mail::fake();
    $user = User::factory()->create();
    $this->post(route('password.email'), ['email' => $user->email]);
    $this->post(route('password.code.check'), ['code' => sentCode($user->email)]);
    $this->travel(11)->minutes();

    $this->get(route('password.new'))->assertRedirect(route('password.request'));
});

test('each wrong code says how many tries are left, the same for any address, then there is a wait', function () {
    Mail::fake();
    $user = User::factory()->create();

    foreach ([$user->email, 'nobody@example.com'] as $email) {
        $this->post(route('password.email'), ['email' => $email]);
        $right = sentCode($email);
        $wrong = $right === '000000' ? '111111' : '000000';

        foreach ([4, 3, 2, 1] as $left) {
            $this->post(route('password.code.check'), ['code' => $wrong])
                ->assertSessionHasErrors(['code' => __('messages.password_code.wrong', ['left' => $left])]);
        }

        $this->post(route('password.code.check'), ['code' => $wrong])
            ->assertSessionHasErrors(['code' => __('messages.password_code.locked', ['minutes' => 5])]);
        $this->get(route('password.code'))->assertInertia(fn ($page) => $page->where('lockedFor', fn (int $seconds) => $seconds > 290));
        // While waiting, not even the right code works and no new one is sent.
        $this->post(route('password.code.check'), ['code' => $right])->assertSessionHasErrors('code');
        $this->post(route('password.email'), ['email' => $email]);
    }

    Mail::assertSentCount(2);
    expect(User::where('email', 'nobody@example.com')->exists())->toBeFalse();

    $this->travel(6)->minutes();
    $this->post(route('password.email'), ['email' => $user->email]);
    $this->post(route('password.code.check'), ['code' => sentCode($user->email)])->assertRedirect(route('password.new'));
});

test('one address is sent five codes an hour at most', function () {
    Mail::fake();

    foreach (range(1, 7) as $i) {
        $this->post(route('password.email'), ['email' => 'nobody@example.com'])->assertRedirect(route('password.code'));
        $this->travel(61)->seconds();
    }

    Mail::assertSentCount(5);
});

test('another code waits a minute, and the screen counts it', function () {
    Mail::fake();
    $email = 'nobody@example.com';

    $this->post(route('password.email'), ['email' => $email]);
    $this->post(route('password.email'), ['email' => $email]);
    Mail::assertSentCount(1);
    $this->get(route('password.code'))->assertInertia(fn ($page) => $page->where('resendIn', fn (int $seconds) => $seconds > 50));

    $this->travel(61)->seconds();
    $this->post(route('password.email'), ['email' => $email]);
    Mail::assertSentCount(2);
});

test('only someone who reads the mailbox learns it has no account', function () {
    Mail::fake();
    $this->post(route('password.email'), ['email' => 'typo@example.com']);

    $this->post(route('password.code.check'), ['code' => sentCode('typo@example.com')])
        ->assertSessionHasErrors(['code' => __('messages.password_code.no_account', ['email' => 'typo@example.com'])]);
    $this->get(route('password.new'))->assertRedirect(route('password.request'));
});
