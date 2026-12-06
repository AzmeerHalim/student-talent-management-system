<?php

use App\Enums\UserRole;
use App\Models\Cluster;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $cluster = Cluster::firstOrCreate(['cluster_name' => 'Test Cluster'], ['description' => 't']);

    $this->studentUser = User::updateOrCreate(
        ['email' => 'profile_student@strms.test'],
        [
            'name' => 'Profile Student',
            'username' => 'profile_student',
            'password' => Hash::make('password'),
            'role' => UserRole::Student->value,
            'email_verified_at' => now(),
        ],
    );
    $this->studentProfile = StudentProfile::updateOrCreate(
        ['user_id' => $this->studentUser->id],
        [
            'student_name' => 'Profile Student',
            'matric_no' => 'A600001',
            'programme' => 'Bachelor of Computer Science (Software Engineering)',
            'year' => 2,
            'student_status' => 'active',
            'status' => 'active',
            'cgpa' => 3.5,
            'faculty' => 'FSKTM',
            'cluster_id' => $cluster->id,
        ],
    );
});

test('profile page shows all relevant data sections', function () {
    $response = $this->actingAs($this->studentUser)->get(route('profile'));

    $response->assertStatus(200);
    $response->assertSee('My Profile');
    $response->assertSee('Academic & Contact');
    $response->assertSee('Talent Specialisation');
    $response->assertSee('Talent Cluster');
    $response->assertSee('Points by Category');
    $response->assertSee('Skills');
    $response->assertSee('Interests');
    $response->assertSee('Recent Activity');
    $response->assertSee($this->studentProfile->matric_no);
});

test('edit profile form exposes streamlined talent fields and excludes personal clutter', function () {
    $response = $this->actingAs($this->studentUser)->get(route('profile.edit'));

    $response->assertStatus(200);
    $response->assertSee('name="profile_photo"', false);
    foreach (['programme', 'year', 'cgpa', 'expected_graduation',
        'phone', 'talent', 'skills', 'interests'] as $field) {
        $response->assertSee('name="'.$field.'"', false);
    }

    foreach (['ic_number', 'date_of_birth', 'gender', 'nationality', 'address',
        'emergency_contact_name', 'emergency_contact_phone'] as $field) {
        $response->assertDontSee('name="'.$field.'"', false);
    }
});

test('a student can upload and replace their own private profile picture', function () {
    Storage::fake('local');

    $picture = fn () => UploadedFile::fake()->createWithContent('avatar.png', base64_decode(
        'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aPfsAAAAASUVORK5CYII='
    ));

    $this->actingAs($this->studentUser)
        ->post(route('profile.photo.update'), ['profile_photo' => $picture()])
        ->assertRedirect(route('profile'))
        ->assertSessionHas('success', 'Profile picture updated.');

    $this->studentProfile->refresh();
    $firstPath = $this->studentProfile->profile_photo_path;
    $firstUrl = $this->studentProfile->profilePhotoUrl();
    Storage::disk('local')->assertExists($firstPath);
    expect($this->studentProfile->year)->toBe(2);
    $this->get(route('profile'))->assertOk()->assertSee('src="'.$firstUrl.'"', false);
    $this->get(route('student.dashboard'))->assertOk()->assertSee('src="'.$firstUrl.'"', false);
    $this->get($firstUrl)
        ->assertOk()
        ->assertHeader('Content-Type', 'image/png')
        ->assertHeader('Cache-Control', 'no-store, private');

    $otherStudent = StudentProfile::factory()->for(User::factory()->student())->create();
    $this->actingAs($otherStudent->user)->get($firstUrl)->assertNotFound();
    $staff = User::factory()->lecturer()->create();
    $this->actingAs($staff)->post(route('profile.photo.update'), ['profile_photo' => $picture()])
        ->assertForbidden();

    $this->actingAs($this->studentUser)
        ->post(route('profile.photo.update'), ['profile_photo' => $picture()])
        ->assertRedirect(route('profile'));

    $this->studentProfile->refresh();
    expect($this->studentProfile->profilePhotoUrl())->not->toBe($firstUrl);
    Storage::disk('local')->assertMissing($firstPath);
    Storage::disk('local')->assertExists($this->studentProfile->profile_photo_path);
    $this->get($firstUrl)->assertNotFound();
});

test('a non-image upload does not change the current picture', function () {
    Storage::fake('local');
    $path = 'student-profile-photos/current.png';
    Storage::disk('local')->put($path, 'existing picture');
    $this->studentProfile->profile_photo_path = $path;
    $this->studentProfile->save();
    $invalid = UploadedFile::fake()->createWithContent('avatar.png', 'Not an image');

    $this->actingAs($this->studentUser)->from(route('profile.edit'))
        ->post(route('profile.photo.update'), [
            'profile_photo' => new UploadedFile($invalid->getPathname(), 'avatar.png', test: true),
        ])
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHasErrors('profile_photo');

    expect($this->studentProfile->fresh()->profile_photo_path)->toBe($path);
    Storage::disk('local')->assertExists($path);
});

test('student can update the full talent profile with the streamlined fields', function () {
    $response = $this->actingAs($this->studentUser)->post(route('profile.update'), [
        'programme' => 'Bachelor of Computer Science (Software Engineering)',
        'year' => 3,
        'cgpa' => 3.85,
        'expected_graduation' => 'July 2027',
        'phone' => '0123456789',
        'talent' => 'Web Development',
        'skills' => 'PHP, Laravel, JavaScript',
        'interests' => 'Hackathons, Open Source',
    ]);

    $response->assertRedirect(route('profile'));

    $this->studentProfile->refresh();
    expect($this->studentProfile->programme)->toBe('Bachelor of Computer Science (Software Engineering)')
        ->and((int) $this->studentProfile->year)->toBe(3)
        ->and((string) $this->studentProfile->cgpa)->toBe('3.85')
        ->and($this->studentProfile->expected_graduation)->toBe('July 2027')
        ->and($this->studentProfile->phone)->toBe('0123456789')
        ->and($this->studentProfile->talent)->toBe('Web Development')
        ->and($this->studentProfile->skills)->toBe(['PHP', 'Laravel', 'JavaScript'])
        ->and($this->studentProfile->interests)->toBe(['Hackathons', 'Open Source']);
});

test('profile update safely handles legacy personal fields if submitted', function () {
    $response = $this->actingAs($this->studentUser)->post(route('profile.update'), [
        'programme' => 'Bachelor of Computer Science (Software Engineering)',
        'year' => 3,
        'ic_number' => '030512101234',
        'gender' => 'Male',
        'address' => '12 Jalan Cempaka',
        'emergency_contact_name' => 'Parent Name',
    ]);

    $response->assertRedirect(route('profile'));

    $this->studentProfile->refresh();
    expect($this->studentProfile->ic_number)->toBe('030512101234')
        ->and($this->studentProfile->gender)->toBe('Male')
        ->and($this->studentProfile->address)->toBe('12 Jalan Cempaka')
        ->and($this->studentProfile->emergency_contact_name)->toBe('Parent Name');
});

test('profile update validates programme and year are required', function () {
    $response = $this->actingAs($this->studentUser)->post(route('profile.update'), [
        'programme' => '',
        'year' => 99,
    ]);

    $response->assertSessionHasErrors(['programme', 'year']);
});

test('profile update validates cgpa is within 0-4', function () {
    $response = $this->actingAs($this->studentUser)->post(route('profile.update'), [
        'programme' => 'Bachelor of Computer Science (Software Engineering)',
        'year' => 2,
        'cgpa' => 5.0,
    ]);

    $response->assertSessionHasErrors('cgpa');
});

test('profile update parses CSV skills and interests into arrays', function () {
    $this->actingAs($this->studentUser)->post(route('profile.update'), [
        'programme' => 'Bachelor of Computer Science (Software Engineering)',
        'year' => 2,
        'skills' => '  PHP , Laravel , ,  Vue ',
        'interests' => 'Hackathons,Open Source',
    ]);

    $this->studentProfile->refresh();
    expect($this->studentProfile->skills)->toBe(['PHP', 'Laravel', 'Vue'])
        ->and($this->studentProfile->interests)->toBe(['Hackathons', 'Open Source']);
});

test('name and matric number are not editable through the form', function () {
    $response = $this->actingAs($this->studentUser)->get(route('profile.edit'));
    $response->assertSee('value="'.$this->studentUser->name.'"', false);
    $response->assertSee('value="'.$this->studentProfile->matric_no.'"', false);
    $response->assertSee('cursor-not-allowed', false);
});
