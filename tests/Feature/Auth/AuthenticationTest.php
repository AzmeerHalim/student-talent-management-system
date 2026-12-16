<?php

use App\Models\User;

test('login screen can be rendered', function () {
    $response = $this->get('/login');

    $response->assertStatus(200);
});

test('production upgrades the public login to HTTPS while allowing loopback and proxied HTTPS requests', function () {
    $this->app->detectEnvironment(fn () => 'production');
    config(['app.url' => 'https://talentsys.example']);

    $this->get('http://talentsys.example/login?source=bookmark')
        ->assertStatus(308)
        ->assertHeader('Location', 'https://talentsys.example/login?source=bookmark');

    $this->post('http://talentsys.example/login')
        ->assertStatus(303)
        ->assertHeader('Location', 'https://talentsys.example/login');

    $this->get('http://localhost/login')->assertOk();

    $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
        ->withHeaders(['X-Forwarded-Proto' => 'https'])
        ->get('http://talentsys.example/login')
        ->assertOk()
        ->assertSee('action="https://talentsys.example/login"', false);
});

test('users can authenticate using the login screen', function () {
    $user = User::factory()->create();

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
        'role' => 'student',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('student.dashboard', absolute: false));
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'wrong-password',
        'role' => 'student',
    ]);

    $this->assertGuest();
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post('/logout');

    $this->assertGuest();
    $response->assertRedirect('/');
    $this->get('/')->assertOk()->assertViewIs('auth.login');
});
