<?php

use App\Enums\UserRole;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('registration screen can be rendered', function () {
    $response = $this->get('/register');

    $response->assertOk()
        ->assertSeeTextInOrder(['Create student account', 'Student details', 'Account details'])
        ->assertSeeText('Please use your official UTHM student email address.')
        ->assertSee('value="@student.uthm.edu.my"', false)
        ->assertSeeText('Choose a unique username.')
        ->assertSee(route('login'))
        ->assertSee('aria-controls="password"', false)
        ->assertSee('aria-controls="password_confirmation"', false);
});

test('new students can register with the streamlined payload', function () {
    $payload = [
        'name' => 'Ahmad bin Ali',
        'username' => 'Ahmad2024',
        'email' => 'ahmad.ali@student.uthm.edu.my',
        'password' => 'password',
        'password_confirmation' => 'password',

        'matric_no' => 'A200100',
        'programme' => 'Bachelor of Computer Science (Software Engineering)',
        'year' => 2,
    ];

    $response = $this->post('/register', $payload);

    $response->assertRedirect(route('student.dashboard', absolute: false));
    $this->assertAuthenticated();

    $user = User::where('email', $payload['email'])->first();
    expect($user)->not->toBeNull();
    expect($user->role)->toBe(UserRole::Student);
    expect($user->username)->toBe('ahmad2024');
    expect($user->name)->toBe('Ahmad bin Ali');
    expect(Hash::check('password', $user->password))->toBeTrue();

    $profile = StudentProfile::where('user_id', $user->id)->first();
    expect($profile)->not->toBeNull();
    expect($profile->matric_no)->toBe('A200100');
    expect($profile->programme)->toBe('Bachelor of Computer Science (Software Engineering)');
    expect((int) $profile->year)->toBe(2);
    expect($profile->faculty)->toBe('FSKTM (Faculty of Computer Science and Information Technology)');
    expect($profile->student_status)->toBe('active');
    expect($profile->status)->toBe('active');
    expect($profile->nationality)->toBe('Malaysian');
});

test('registration rejects duplicate usernames regardless of capitalization', function (string $username) {
    User::create([
        'name' => 'Existing User',
        'username' => 'TakenName',
        'email' => 'taken@strms.test',
        'password' => Hash::make('password'),
        'role' => UserRole::Lecturer->value,
    ]);

    $response = $this->from('/register')->post('/register', [
        'name' => 'New User',
        'username' => $username,
        'email' => 'new@strms.test',
        'password' => 'password',
        'password_confirmation' => 'password',
        'matric_no' => 'A200200',
        'programme' => 'Bachelor of Computer Science (Software Engineering)',
        'year' => 1,
    ]);

    $response->assertRedirect('/register')
        ->assertSessionHasErrors('username')
        ->assertSessionHasInput('username', $username)
        ->assertSessionMissing('_old_input.password')
        ->assertSessionMissing('_old_input.password_confirmation');
    $this->assertGuest();

    $this->get('/register')
        ->assertSeeText('Check the highlighted fields and re-enter both passwords.')
        ->assertSeeText('This username is already taken. Choose another username.')
        ->assertSee('id="username-error"', false)
        ->assertSee('value="new@strms.test"', false)
        ->assertSee('value="Bachelor of Computer Science (Software Engineering)" selected', false);
})->with(['TakenName', 'takenname', 'TAKENNAME']);

test('registration rejects duplicate matric number', function () {
    $existing = User::create([
        'name' => 'Existing Student',
        'username' => 'existingstud',
        'email' => 'existing@strms.test',
        'password' => Hash::make('password'),
        'role' => UserRole::Student->value,
    ]);
    StudentProfile::create([
        'user_id' => $existing->id,
        'matric_no' => 'A999999',
        'programme' => 'Bachelor of Computer Science (Software Engineering)',
        'year' => 1,
        'status' => 'active',
    ]);

    $response = $this->from('/register')->post('/register', [
        'name' => 'New Student',
        'username' => 'newstud',
        'email' => 'new@strms.test',
        'password' => 'password',
        'password_confirmation' => 'password',
        'matric_no' => 'A999999',
        'programme' => 'Bachelor of Computer Science (Software Engineering)',
        'year' => 1,
    ]);

    $response->assertRedirect('/register')->assertSessionHasErrors('matric_no');
    $this->assertGuest();

    $this->get('/register')
        ->assertSee('id="matric-no-error"', false)
        ->assertSee('value="A999999"', false);
});

test('register page exposes essential student fields and hides sensitive personal clutter', function () {
    $response = $this->get('/register');
    $response->assertStatus(200);

    // Essential fields exposed
    foreach (['name', 'username', 'email', 'password', 'password_confirmation',
        'matric_no', 'programme', 'year'] as $field) {
        $response->assertSee('name="'.$field.'"', false);
    }

    // Decluttered fields NOT exposed on registration
    foreach (['ic_number', 'date_of_birth', 'gender', 'nationality', 'address',
        'talent', 'skills', 'interests', 'cluster_id', 'role'] as $field) {
        $response->assertDontSee('name="'.$field.'"', false);
    }

    foreach ([
        'Bachelor of Computer Science (Information Security)',
        'Bachelor of Computer Science (Multimedia Computing)',
        'Bachelor of Computer Science (Software Engineering)',
        'Bachelor of Computer Science (Web Technology)',
        'Bachelor of Information Technology',
    ] as $programme) {
        $response->assertSee('value="'.$programme.'"', false);
    }

    $response->assertSee('FSKTM', false);
});
