<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Symfony\Component\Mailer\Exception\TransportException;

test('reset password link screen can be rendered', function () {
    $response = $this->get('/forgot-password');

    $response->assertOk()
        ->assertSeeText('Forgot your password?')
        ->assertSeeText('Send reset link')
        ->assertSeeText('FSKTM')
        ->assertSee('aria-current="step"', false)
        ->assertSee('name="referrer" content="no-referrer"', false)
        ->assertSee('name="robots" content="noindex, nofollow"', false);
});

test('reset password link can be requested', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->from(route('password.request'))->post('/forgot-password', ['email' => $user->email])
        ->assertRedirect(route('password.request'))->assertSessionHasNoErrors()->assertSessionHas('status');

    Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
        expect(Password::tokenExists($user, $notification->token))->toBeTrue();
        expect($notification->toMail($user)->actionUrl)->toBe(route('password.reset', [
            'token' => $notification->token,
            'email' => $user->email,
        ]));

        return true;
    });
});

test('reset password screen can be rendered', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
        $response = $this->get(route('password.reset', ['token' => $notification->token, 'email' => $user->email]));

        $response->assertOk()
            ->assertSeeText('Choose a new password')
            ->assertSee($user->email)
            ->assertSeeText('Save new password')
            ->assertSee('readonly required autocomplete="username"', false)
            ->assertSee('aria-controls="password"', false)
            ->assertSee('aria-controls="password_confirmation"', false);

        return true;
    });
});

test('password can be reset with valid token for every role', function (UserRole $role) {
    Notification::fake();

    $user = User::factory()->create(['role' => $role]);
    $oldRememberToken = $user->remember_token;

    $this->post('/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user, $oldRememberToken, $role) {
        $response = $this->post('/reset-password', [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => 'New-Password-2026!',
            'password_confirmation' => 'New-Password-2026!',
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('login'));

        $user->refresh();
        expect(Hash::check('New-Password-2026!', $user->password))->toBeTrue()
            ->and(Hash::check('password', $user->password))->toBeFalse()
            ->and($user->remember_token)->not->toBe($oldRememberToken)
            ->and($user->role)->toBe($role)
            ->and(Password::tokenExists($user, $notification->token))->toBeFalse();
        $this->assertGuest();
        $this->get(route('login'))->assertSee('Your password has been reset.')->assertSee('Sign in below with your new password');
        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'New-Password-2026!',
            'role' => $role->value,
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertAuthenticatedAs($user);

        return true;
    });
})->with(UserRole::cases());

test('unknown emails and repeated requests receive the same confirmation without extra email', function () {
    Notification::fake();
    $user = User::factory()->create();

    $known = $this->from(route('password.request'))->post(route('password.email'), ['email' => $user->email]);
    $message = session('status');
    $known->assertSessionHasNoErrors();
    $this->post(route('password.email'), ['email' => 'missing@example.test'])
        ->assertSessionHasNoErrors()->assertSessionHas('status', $message);
    $this->post(route('password.email'), ['email' => $user->email])
        ->assertSessionHasNoErrors()->assertSessionHas('status', $message);
    Notification::assertSentToTimes($user, ResetPassword::class, 1);

    $this->get(route('password.request'))
        ->assertOk()
        ->assertSeeText('Check your email')
        ->assertSeeText($message)
        ->assertSeeText('Request another link');
});

test('reset request requires a valid email address', function ($email) {
    Notification::fake();
    $this->from(route('password.request'))->post(route('password.email'), ['email' => $email])
        ->assertRedirect(route('password.request'))
        ->assertSessionHasErrors('email');
    Notification::assertNothingSent();

    $this->get(route('password.request'))
        ->assertOk()
        ->assertSee('aria-describedby="email-error"', false);
})->with([null, 'invalid-email', [['bad@example.test']]]);

test('invalid and incomplete links offer a new link instead of a reset form', function () {
    $this->get(route('password.reset', ['token' => 'invalid', 'email' => 'missing@example.test']))
        ->assertOk()
        ->assertSee('Request a new reset link')
        ->assertDontSee('name="password"', false)
        ->assertDontSee('aria-current="step"', false);
    $this->get(route('password.reset', ['token' => 'invalid']))
        ->assertOk()->assertSee('Request a new reset link');
    $this->get(route('password.reset', ['token' => 'invalid', 'email' => ['unexpected']]))
        ->assertOk()->assertSee('Request a new reset link');
});

test('expired links cannot reset passwords', function () {
    $user = User::factory()->create();
    $originalHash = $user->password;
    $token = Password::createToken($user);
    $this->travel(config('auth.passwords.users.expire') + 1)->minutes();

    $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
        ->assertOk()->assertSee('Request a new reset link')->assertDontSee('name="password"', false);
    $this->post(route('password.store'), [
        'token' => $token, 'email' => $user->email,
        'password' => 'Another-password!', 'password_confirmation' => 'Another-password!',
    ])->assertSessionHasErrors('email');
    expect($user->fresh()->password)->toBe($originalHash);
});

test('tokens are single use and belong only to their account', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $otherHash = $other->password;
    $token = Password::createToken($user);
    $payload = ['token' => $token, 'email' => $user->email, 'password' => 'Another-password!', 'password_confirmation' => 'Another-password!'];

    $this->post(route('password.store'), array_replace($payload, ['email' => $other->email]))
        ->assertSessionHasErrors('email');
    expect($other->fresh()->password)->toBe($otherHash);
    $this->post(route('password.store'), $payload)->assertRedirect(route('login'));
    $this->post(route('password.store'), array_replace($payload, [
        'password' => 'Reused-password!', 'password_confirmation' => 'Reused-password!',
    ]))->assertSessionHasErrors('email');
    expect(Hash::check('Another-password!', $user->fresh()->password))->toBeTrue();
    $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
        ->assertSee('Request a new reset link');
});

test('password validation preserves a valid link and never flashes passwords', function ($password, $confirmation) {
    $user = User::factory()->create();
    $token = Password::createToken($user);
    $url = route('password.reset', ['token' => $token, 'email' => $user->email]);

    $this->from($url)->post(route('password.store'), [
        'token' => $token, 'email' => $user->email,
        'password' => $password, 'password_confirmation' => $confirmation,
    ])->assertRedirect($url)->assertSessionHasErrors('password');
    expect(Password::tokenExists($user, $token))->toBeTrue()
        ->and(session()->getOldInput())->not->toHaveKeys(['password', 'password_confirmation']);
    $this->get($url)->assertOk()->assertSee('Save new password');
})->with([['short', 'short'], ['Long-password!', 'Different-password!']]);

test('requesting a replacement link invalidates the previous token', function () {
    Notification::fake();
    $user = User::factory()->create();
    $oldToken = Password::createToken($user);
    $this->travel(config('auth.passwords.users.throttle') + 1)->seconds();
    $this->post(route('password.email'), ['email' => $user->email])->assertSessionHasNoErrors();

    Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user, $oldToken) {
        expect(Password::tokenExists($user, $oldToken))->toBeFalse()
            ->and(Password::tokenExists($user, $notification->token))->toBeTrue();

        return true;
    });
});

test('email delivery failures show a retry message and allow immediate retry', function () {
    $user = User::factory()->create();
    Notification::shouldReceive('send')->once()->andThrow(new TransportException('Test mail failure'));
    $this->from(route('password.request'))->post(route('password.email'), ['email' => $user->email])
        ->assertRedirect(route('password.request'))->assertSessionHasErrors('email')->assertSessionMissing('status');
    $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);

    Notification::fake();
    $this->post(route('password.email'), ['email' => $user->email])->assertSessionHasNoErrors();
    Notification::assertSentTo($user, ResetPassword::class);
});

test('reset endpoints limit attempts and return helpful feedback', function ($route, $limit) {
    Notification::fake();
    for ($attempt = 0; $attempt < $limit; $attempt++) {
        $this->from(route('password.request'))->post(route($route), [
            'email' => 'missing@example.test', 'token' => 'invalid',
            'password' => 'Another-password!', 'password_confirmation' => 'Another-password!',
        ]);
    }
    $this->post(route($route), ['email' => 'missing@example.test'])
        ->assertRedirect(route('password.request'))
        ->assertSessionHasErrors(['email' => 'Too many attempts. Please wait a minute and try again.'])
        ->assertHeader('Retry-After');
    Notification::assertNothingSent();
})->with([['password.email', 5], ['password.store', 10]]);
