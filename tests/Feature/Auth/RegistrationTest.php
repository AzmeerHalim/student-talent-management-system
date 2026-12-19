<?php

use App\Enums\UserRole;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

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
        'password' => 'Str0ng!Pass',
        'password_confirmation' => 'Str0ng!Pass',

        'matric_no' => 'AI260100',
        'programme' => 'Bachelor of Computer Science (Software Engineering)',
        'year' => 2,
    ];

    $response = $this->post('/register', $payload);

    $response->assertRedirect(route('verification.notice', absolute: false));
    $this->assertAuthenticated();

    $user = User::where('email', $payload['email'])->first();
    expect($user)->not->toBeNull();
    expect($user->role)->toBe(UserRole::Student);
    expect($user->username)->toBe('ahmad2024');
    expect($user->name)->toBe('Ahmad bin Ali');
    expect(Hash::check('Str0ng!Pass', $user->password))->toBeTrue();

    $profile = StudentProfile::where('user_id', $user->id)->first();
    expect($profile)->not->toBeNull();
    expect($profile->matric_no)->toBe('AI260100');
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
        'email' => 'new@student.uthm.edu.my',
        'password' => 'Str0ng!Pass',
        'password_confirmation' => 'Str0ng!Pass',
        'matric_no' => 'AI260200',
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
        ->assertSee('value="new@student.uthm.edu.my"', false)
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
        'matric_no' => 'AI999999',
        'programme' => 'Bachelor of Computer Science (Software Engineering)',
        'year' => 1,
        'status' => 'active',
    ]);

    $response = $this->from('/register')->post('/register', [
        'name' => 'New Student',
        'username' => 'newstud',
        'email' => 'new@student.uthm.edu.my',
        'password' => 'Str0ng!Pass',
        'password_confirmation' => 'Str0ng!Pass',
        'matric_no' => 'AI999999',
        'programme' => 'Bachelor of Computer Science (Software Engineering)',
        'year' => 1,
    ]);

    $response->assertRedirect('/register')->assertSessionHasErrors('matric_no');
    $this->assertGuest();

    $this->get('/register')
        ->assertSee('id="matric-no-error"', false)
        ->assertSee('value="AI999999"', false);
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

/** A valid registration payload that individual tests override. */
function registrationPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'Nur Aisyah',
        'username' => 'aisyah26',
        'email' => 'ai260001@student.uthm.edu.my',
        'password' => 'Str0ng!Pass',
        'password_confirmation' => 'Str0ng!Pass',
        'matric_no' => 'AI260001',
        'programme' => 'Bachelor of Computer Science (Software Engineering)',
        'year' => 1,
    ], $overrides);
}

test('matric number must be two letters followed by six digits', function (string $matric) {
    $this->from('/register')->post('/register', registrationPayload(['matric_no' => $matric]))
        ->assertRedirect('/register')
        ->assertSessionHasErrors('matric_no');

    $this->assertGuest();
    expect(User::count())->toBe(0);
})->with([
    'one letter' => 'A2601234',
    'three letters' => 'AIX260000',
    'five digits' => 'AI26000',
    'seven digits' => 'AI2600000',
    'digits first' => '26AI0000',
    'symbol inside' => 'AI26-000',
    'blank' => '',
]);

test('matric number is accepted in any letter case and stored in capitals', function () {
    $this->post('/register', registrationPayload(['matric_no' => ' ai260001 ']))
        ->assertRedirect(route('verification.notice', absolute: false));

    expect(StudentProfile::first()->matric_no)->toBe('AI260001');
});

test('email must be a UTHM student address', function (string $email) {
    $this->from('/register')->post('/register', registrationPayload(['email' => $email]))
        ->assertRedirect('/register')
        ->assertSessionHasErrors('email');

    $this->assertGuest();
    expect(User::count())->toBe(0);
})->with([
    'gmail' => 'ai260001@gmail.com',
    'staff domain' => 'ai260001@uthm.edu.my',
    'lookalike suffix' => 'ai260001@student.uthm.edu.my.evil.com',
    'lookalike prefix' => 'ai260001@notstudent.uthm.edu.my',
    'subdomain trick' => 'ai260001@student.uthm.edu.my@gmail.com',
    'domain only' => '@student.uthm.edu.my',
]);

test('student email is accepted in any letter case and stored in lowercase', function () {
    $this->post('/register', registrationPayload(['email' => 'AI260001@Student.UTHM.edu.my']))
        ->assertRedirect(route('verification.notice', absolute: false));

    expect(User::first()->email)->toBe('ai260001@student.uthm.edu.my');
});

test('password must mix upper and lower case letters, a number and a symbol', function (string $password) {
    $this->from('/register')->post('/register', registrationPayload([
        'password' => $password,
        'password_confirmation' => $password,
    ]))
        ->assertRedirect('/register')
        ->assertSessionHasErrors('password');

    $this->assertGuest();
    expect(User::count())->toBe(0);
})->with([
    'too short' => 'Aa1!',
    'lowercase only' => 'password',
    'no uppercase' => 'password1!',
    'no lowercase' => 'PASSWORD1!',
    'no number' => 'Password!!',
    'no symbol' => 'Password11',
]);

test('a new student must verify their email before using the student portal', function () {
    Notification::fake();

    $this->post('/register', registrationPayload())
        ->assertRedirect(route('verification.notice', absolute: false));

    $user = User::where('email', 'ai260001@student.uthm.edu.my')->firstOrFail();
    expect($user->hasVerifiedEmail())->toBeFalse();
    Notification::assertSentTo($user, VerifyEmail::class);

    $this->get(route('student.dashboard'))->assertRedirect(route('verification.notice'));
    $this->get(route('verification.notice'))
        ->assertOk()
        ->assertSeeText('Verify your email')
        ->assertSeeText('ai260001@student.uthm.edu.my');

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1($user->email)]
    );
    $this->get($verificationUrl)->assertRedirect();

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
    $this->get(route('student.dashboard'))->assertOk();
});

test('registration still succeeds when the verification email cannot be sent', function () {
    Event::listen(Registered::class, function () {
        throw new RuntimeException('SMTP is unreachable');
    });

    $this->post('/register', registrationPayload())
        ->assertRedirect(route('verification.notice', absolute: false))
        ->assertSessionHas('status', 'verification-link-failed');

    $this->assertAuthenticated();
    expect(User::where('email', 'ai260001@student.uthm.edu.my')->exists())->toBeTrue();

    $this->get(route('verification.notice'))
        ->assertOk()
        ->assertSeeText('We could not send the verification email.');
});

test('the register form states the matric, email and password rules', function () {
    $this->get('/register')
        ->assertOk()
        ->assertSee('pattern="[A-Za-z]{2}[0-9]{6}"', false)
        ->assertSeeText('two letters followed by six digits')
        ->assertSeeText('It must end in @student.uthm.edu.my')
        ->assertSeeText('uppercase and lowercase letters, a number, and a symbol');
});

test('accounts that existed before email verification are marked verified by the migration', function () {
    $legacy = User::factory()->unverified()->create();
    $migration = require database_path('migrations/2026_12_16_000001_mark_existing_users_email_verified.php');

    $migration->up();

    expect($legacy->fresh()->hasVerifiedEmail())->toBeTrue();
});
