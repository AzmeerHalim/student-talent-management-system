<?php

use App\Enums\UserRole;
use App\Http\Middleware\SetLocale;
use App\Models\User;

test('the website language follows the browser preference through sign in and sign out', function () {
    $admin = User::factory()->create(['role' => UserRole::ItcAdmin]);

    $this->get('/')
        ->assertSee('<html lang="en">', false)
        ->assertSee('aria-label="Bahasa Melayu"', false);

    $change = $this->post(route('locale.update', 'ms'), ['return_to' => '/login']);
    $change->assertRedirect('/login')->assertCookie(SetLocale::COOKIE, 'ms');
    $this->withCookie(SetLocale::COOKIE, $change->getCookie(SetLocale::COOKIE)->getValue());

    $this->get('/login')
        ->assertSee('<html lang="ms">', false)
        ->assertSeeText('Gunakan e-mel berdaftar dan peranan akaun anda.');

    $this->get('/forgot-password')->assertSeeText('Lupa kata laluan anda?');
    $this->get('/register')->assertSeeText('Butiran pelajar');
    $this->from('/login')->post('/login', [])->assertSessionHasErrors([
        'email' => 'Alamat e-mel diperlukan.',
    ]);

    $this->post('/login', [
        'email' => $admin->email,
        'password' => 'password',
        'role' => UserRole::ItcAdmin->value,
    ])->assertRedirect(route('itc.dashboard', absolute: false));

    $this->get(route('itc.dashboard'))
        ->assertSee('<html lang="ms">', false)
        ->assertSeeText('Papan Pemuka Pentadbir ITC')
        ->assertSeeText('Aktiviti Akan Datang')
        ->assertSee('aria-label="Bahasa Melayu" title="Bahasa Melayu" aria-pressed="true"', false);

    $this->post('/logout')->assertRedirect('/');
    $this->get('/')->assertSee('<html lang="ms">', false);

    $change = $this->post(route('locale.update', 'en'), ['return_to' => '/forgot-password']);
    $change->assertRedirect('/forgot-password')->assertCookie(SetLocale::COOKIE, 'en');
    $this->withCookie(SetLocale::COOKIE, $change->getCookie(SetLocale::COOKIE)->getValue())
        ->get('/forgot-password')->assertSeeText('Forgot your password?');
});

test('switching languages preserves the active page filters', function () {
    $path = '/itc/activities?date=upcoming&registration=open';

    $this->post(route('locale.update', 'ms'), ['return_to' => $path])
        ->assertRedirect($path);
});

test('a language switch uses the home page for invalid return paths', function ($path) {
    $this->post(route('locale.update', 'ms'), ['return_to' => $path])
        ->assertRedirect('/');
})->with(['https://example.com', '//example.com', '/\example.com', "/\t/example.com"]);

test('an unsupported language cannot be set', function () {
    $this->post(route('locale.update', 'fr'))->assertNotFound()->assertCookieMissing(SetLocale::COOKIE);
    $this->withCookie(SetLocale::COOKIE, 'fr')->get('/')->assertSee('<html lang="en">', false);
});
