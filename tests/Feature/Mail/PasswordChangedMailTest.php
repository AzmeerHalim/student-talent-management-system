<?php

use App\Mail\PasswordChangedMail;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;

test('changing the password on the account page emails the owner', function () {
    Mail::fake();
    $lecturer = User::factory()->lecturer()->create(['must_change_password' => true]);

    $this->actingAs($lecturer)->put(route('account.password.update'), [
        'current_password' => 'password',
        'password' => 'Lecturer-Passw0rd!',
        'password_confirmation' => 'Lecturer-Passw0rd!',
    ])->assertSessionHasNoErrors();

    Mail::assertSent(PasswordChangedMail::class, fn (PasswordChangedMail $mail) => $mail->hasTo($lecturer->email)
        && $mail->via === PasswordChangedMail::VIA_ACCOUNT);
    Mail::assertSentCount(1);
});

test('changing the password in coordinator settings emails the owner', function () {
    Mail::fake();
    $coordinator = User::factory()->coordinator()->create();

    $this->actingAs($coordinator)->from(route('coordinator.settings'))->put(route('password.update'), [
        'current_password' => 'password',
        'password' => 'Coordinator-Passw0rd!',
        'password_confirmation' => 'Coordinator-Passw0rd!',
    ])->assertSessionHasNoErrors();

    Mail::assertSent(PasswordChangedMail::class, fn (PasswordChangedMail $mail) => $mail->hasTo($coordinator->email));
});

test('resetting the password through an email link emails the owner', function () {
    Mail::fake();
    $user = User::factory()->create();
    $token = Password::broker()->createToken($user);

    $this->post(route('password.store'), [
        'token' => $token,
        'email' => $user->email,
        'password' => 'Reset-Passw0rd!',
        'password_confirmation' => 'Reset-Passw0rd!',
    ])->assertSessionHasNoErrors();

    Mail::assertSent(PasswordChangedMail::class, fn (PasswordChangedMail $mail) => $mail->hasTo($user->email)
        && $mail->via === PasswordChangedMail::VIA_RESET);
});

test('no email is sent when the password change is rejected', function () {
    Mail::fake();
    $lecturer = User::factory()->lecturer()->create();

    $this->actingAs($lecturer)->put(route('account.password.update'), [
        'current_password' => 'wrong-password',
        'password' => 'Lecturer-Passw0rd!',
        'password_confirmation' => 'Lecturer-Passw0rd!',
    ])->assertSessionHasErrors('current_password');

    Mail::assertNothingSent();
});

test('an smtp failure does not undo the password change', function () {
    Log::spy();
    Mail::shouldReceive('to')->andThrow(new RuntimeException('SMTP unavailable'));
    $lecturer = User::factory()->lecturer()->create(['must_change_password' => true]);

    $this->actingAs($lecturer)->put(route('account.password.update'), [
        'current_password' => 'password',
        'password' => 'Lecturer-Passw0rd!',
        'password_confirmation' => 'Lecturer-Passw0rd!',
    ])->assertSessionHasNoErrors()->assertRedirect(route('dashboard'));

    $lecturer->refresh();
    expect(Hash::check('Lecturer-Passw0rd!', $lecturer->password))->toBeTrue()
        ->and($lecturer->must_change_password)->toBeFalse();
    Log::shouldHaveReceived('warning')->once();
});

test('the email names the account and time and never contains the password', function () {
    $user = User::factory()->lecturer()->create(['name' => 'Dr. Test Lecturer', 'email' => 'test.lecturer@example.test']);
    $changedAt = Carbon::parse('2026-12-19 02:30:00', 'UTC');

    $mail = new PasswordChangedMail($user, $changedAt);

    $mail->assertHasSubject('[TalentSys FSKTM] Your password was changed');
    $mail->assertSeeInHtml('Dr. Test Lecturer');
    $mail->assertSeeInHtml('test.lecturer@example.test');
    $mail->assertSeeInHtml('19 December 2026, 10:30 AM (MYT)');
    $mail->assertSeeInHtml('Change Password page');
    $mail->assertSeeInHtml(route('password.request'));
    $mail->assertDontSeeInHtml('Lecturer-Passw0rd!');

    (new PasswordChangedMail($user, $changedAt, PasswordChangedMail::VIA_RESET))
        ->assertSeeInHtml('password reset link');
});
