<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

$accounts = [
    'student' => ['student@strms.test',     UserRole::Student,         'student.dashboard',     '/student/dashboard'],
    'coordinator' => ['coordinator@strms.test', UserRole::Coordinator,     'coordinator.dashboard', '/coordinator/dashboard'],
    'lecturer' => ['lecturer@strms.test',    UserRole::Lecturer,        'lecturer.dashboard',    '/lecturer/dashboard'],
    'itc_admin' => ['itcadmin@strms.test',    UserRole::ItcAdmin,        'itc.dashboard',         '/itc/dashboard'],
];

test('both public entry URLs render the sign-in form with the four active roles', function (string $path) {
    $response = $this->get($path);
    $response->assertOk()
        ->assertViewIs('auth.login')
        ->assertSeeText('Your achievements, recognised.')
        ->assertSeeInOrder(['Evidence submitted', 'Lecturer verified', 'Coordinator approved'])
        ->assertSeeInOrder(['name="email"', 'name="password"', 'type="radio" name="role"'], false)
        ->assertSee('action="'.route('login').'"', false)
        ->assertSee(route('password.request'))
        ->assertSee(route('register'));

    foreach (UserRole::cases() as $role) {
        $response->assertSee('type="radio" name="role" value="'.$role->value.'"', false);
    }

    $response->assertDontSee('<select', false)
        ->assertDontSee('value="committee"', false)
        ->assertDontSee('value="student_affairs"', false);
})->with(['/', '/login']);

dataset('roleAccounts', $accounts);

test('users can log in across every role and land on the correct dashboard', function (string $email, UserRole $role, string $routeName, string $expectedPath) {
    User::updateOrCreate(
        ['email' => $email],
        [
            'name' => 'Test '.str_replace('_', ' ', $role->value),
            'username' => explode('@', $email)[0],
            'password' => Hash::make('password'),
            'role' => $role->value,
            'email_verified_at' => now(),
        ],
    );

    $response = $this->post('/login', [
        'email' => $email,
        'password' => 'password',
        'role' => $role->value,
    ]);

    $this->assertAuthenticatedAs(User::where('email', $email)->first());
    $response->assertRedirect(route($routeName, absolute: false));
    $response->assertRedirectContains($expectedPath);
    $this->get('/')->assertRedirect(route('dashboard'));
    $this->get('/login')->assertRedirect(route('dashboard'));
    $this->get(route('dashboard'))->assertRedirect(route($routeName));
})->with('roleAccounts');

test('login fails when the selected role does not match the user', function () use ($accounts) {
    [$email] = $accounts['coordinator'];
    $user = User::updateOrCreate(
        ['email' => $email],
        [
            'name' => 'Coordinator',
            'username' => 'coordinator',
            'password' => Hash::make('password'),
            'role' => UserRole::Coordinator->value,
            'email_verified_at' => now(),
        ],
    );

    $response = $this->from('/')->post('/login', [
        'email' => $user->email,
        'password' => 'password',
        'role' => 'student',
    ]);

    $response->assertRedirect('/')->assertSessionHasErrors('role');
    $this->assertGuest();
    $this->get('/')
        ->assertSee('id="role-error"', false)
        ->assertSee('aria-describedby="role-error"', false)
        ->assertSee('value="'.$email.'"', false);
});

test('login rejects a retired or unknown role value', function (string $role) use ($accounts) {
    [$email] = $accounts['student'];
    User::updateOrCreate(
        ['email' => $email],
        [
            'name' => 'Student',
            'username' => 'student',
            'password' => Hash::make('password'),
            'role' => UserRole::Student->value,
            'email_verified_at' => now(),
        ],
    );

    $response = $this->post('/login', [
        'email' => $email,
        'password' => 'password',
        'role' => $role,
    ]);

    $response->assertSessionHasErrors('role');
    $this->assertGuest();
})->with(['committee', 'student_affairs', 'superuser']);
