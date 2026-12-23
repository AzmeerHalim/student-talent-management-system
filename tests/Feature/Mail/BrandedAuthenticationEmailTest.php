<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;

test('password reset email carries TalentSys branding and a working link', function () {
    $user = User::factory()->create(['name' => 'Aina Student']);
    $mail = (new ResetPassword('reset-token'))->toMail($user);
    $html = (string) $mail->render();

    expect($mail->subject)->toBe('[TalentSys FSKTM] Reset your password')
        ->and($mail->actionUrl)->toBe(route('password.reset', ['token' => 'reset-token', 'email' => $user->email]))
        ->and($html)->toContain('Hello Aina Student,')
        ->toContain(url('icons/icon-192.png'))
        ->toContain('alt="TalentSys logo"')
        ->not->toContain('laravel.com')
        ->not->toContain('Laravel Logo');

    expect(public_path('icons/icon-192.png'))->toBeFile();
});

test('verification email carries TalentSys branding and the signed link', function () {
    $user = User::factory()->unverified()->create(['name' => 'Aina Student']);
    $mail = (new VerifyEmail)->toMail($user);
    $html = (string) $mail->render();

    expect($mail->subject)->toBe('[TalentSys FSKTM] Verify your email address')
        ->and($mail->actionUrl)->toContain('signature=')
        ->and($html)->toContain('Hello Aina Student,')
        ->toContain('alt="TalentSys logo"')
        ->not->toContain('laravel.com');
});
