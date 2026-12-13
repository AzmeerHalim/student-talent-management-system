<?php

use App\Enums\UserRole;
use App\Models\AccompanyingLecturer;
use App\Models\Achievement;
use App\Models\Activity;
use App\Models\Category;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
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
            'expected_graduation' => 'July 2026',
            'faculty' => 'FSKTM',
            'talent' => 'Legacy specialisation',
        ],
    );
});

test('profile page shows all relevant data sections', function () {
    $response = $this->actingAs($this->studentUser)->get(route('profile'));

    $response->assertStatus(200);
    $response->assertSee('My Profile');
    $response->assertSee('Academic & Contact');
    $response->assertSee('Skills and Interests');
    $response->assertDontSee('Legacy specialisation');
    $response->assertSee('Points by Category');
    $response->assertSee('Skills');
    $response->assertSee('Interests');
    $response->assertSee('Recent Activity');
    $response->assertSee($this->studentProfile->matric_no);
});

test('edit profile displays the programme as read-only and omits CGPA and expected graduation', function () {
    $this->studentProfile->update(['programme' => 'BIP']);
    $response = $this->actingAs($this->studentUser)->get(route('profile.edit'));

    $response->assertOk()
        ->assertSeeTextInOrder(['Account Identity', StudentProfile::PROGRAMMES['BIP'], 'Contact your coordinator to request a programme change.'])
        ->assertDontSeeText('CGPA')
        ->assertDontSeeText('Expected Graduation')
        ->assertSee('name="profile_photo"', false);

    foreach (['year', 'phone', 'skills', 'interests'] as $field) {
        $response->assertSee('name="'.$field.'"', false);
    }

    foreach (['programme', 'cgpa', 'expected_graduation', 'ic_number', 'date_of_birth', 'gender', 'nationality', 'address',
        'emergency_contact_name', 'emergency_contact_phone', 'talent'] as $field) {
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
    $firstLeaderboardUrl = $this->studentProfile->leaderboardPhotoUrl();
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
    $this->get($firstLeaderboardUrl)
        ->assertOk()
        ->assertHeader('Content-Type', 'image/png')
        ->assertHeader('Cache-Control', 'no-store, private');
    $this->get(route('leaderboard.photo.show', [$otherStudent, basename($firstPath)]))->assertNotFound();

    $staff = User::factory()->lecturer()->create();
    $this->actingAs($staff)->get($firstLeaderboardUrl)->assertOk();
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
    $this->get($firstLeaderboardUrl)->assertNotFound();
    $this->get($this->studentProfile->leaderboardPhotoUrl())->assertOk();

    auth()->guard()->forgetUser();
    $this->get($this->studentProfile->leaderboardPhotoUrl())->assertRedirect(route('login'));
});

test('leaderboards show student pictures in the podium and ranking rows', function () {
    $rankedStudent = StudentProfile::factory()->create();
    $rankedStudent->profile_photo_path = 'student-profile-photos/ranked.png';
    $rankedStudent->save();
    $studentWithoutPhoto = StudentProfile::factory()->create();
    $category = Category::where('official_code', 1)->firstOrFail();
    Achievement::factory()->approved()->create([
        'student_id' => $rankedStudent->id,
        'category_id' => $category->id,
    ]);

    $avatar = 'src="'.$rankedStudent->leaderboardPhotoUrl().'"';
    $response = $this->actingAs($this->studentUser)->get(route('leaderboard', ['category_id' => $category->id]));
    $response->assertOk()->assertSeeText($studentWithoutPhoto->user->name);
    expect(substr_count($response->getContent(), $avatar))->toBe(2);

    $this->get(route('student.dashboard'))->assertOk()->assertSee($avatar, false);
    $sharedCategoryUrl = route('leaderboard', ['category_id' => $category->id]);
    $this->actingAs(User::factory()->coordinator()->create())
        ->get(route('coordinator.category.leaderboard', $category))
        ->assertRedirect($sharedCategoryUrl);
    $this->get($sharedCategoryUrl)
        ->assertOk()
        ->assertSee($avatar, false);
});

test('staff can see the saved student photo on user, review and activity screens', function () {
    Storage::fake('local');
    $photo = 'student-profile-photos/staff-preview.png';
    Storage::disk('local')->put($photo, studentProofPhoto()->getContent());
    $this->studentProfile->profile_photo_path = $photo;
    $this->studentProfile->save();
    $avatarUrl = $this->studentProfile->leaderboardPhotoUrl();
    $src = 'src="'.$avatarUrl.'"';
    $coordinator = User::factory()->coordinator()->create();
    $itc = User::factory()->itcAdmin()->create();
    $lecturer = AccompanyingLecturer::factory()->for(User::factory()->lecturer())->create();
    $activity = Activity::factory()->create(['accompanying_id' => $lecturer->id]);
    $participation = $activity->participations()->create([
        'student_id' => $this->studentProfile->id,
        'accompanying_id' => $lecturer->id,
        'certificate_path' => 'certificates/staff-preview.pdf',
    ]);

    $this->actingAs($coordinator);
    $this->get(route('coordinator.users.index'))->assertOk()->assertSee($src, false);
    $this->get(route('coordinator.users.edit', $this->studentUser))->assertOk()->assertSee($src, false)
        ->assertDontSee('name="profile_photo"', false);
    $this->get(route('coordinator.participation-approvals.show', $participation))->assertOk()->assertSee($src, false);
    $this->get($avatarUrl)->assertOk()->assertHeader('Cache-Control', 'no-store, private');

    $this->actingAs($lecturer->user);
    $this->get(route('lecturer.verifications.show', $participation))->assertOk()->assertSee($src, false);
    $this->get(route('lecturer.activities.participants', $activity))->assertOk()->assertSee($src, false);
    $this->get($avatarUrl)->assertOk();

    $this->actingAs($itc);
    $this->get(route('itc.talent-search'))->assertOk()->assertSee($src, false);
    $this->get(route('itc.activities.show', $activity))->assertOk()->assertSee($src, false);
    $this->get($avatarUrl)->assertOk();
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

test('student can save editable profile fields without changing protected academic details', function () {
    $response = $this->actingAs($this->studentUser)->post(route('profile.update'), [
        'programme' => StudentProfile::PROGRAMMES['BIT'],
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
        ->and((string) $this->studentProfile->cgpa)->toBe('3.50')
        ->and($this->studentProfile->expected_graduation)->toBe('July 2026')
        ->and($this->studentProfile->phone)->toBe('0123456789')
        ->and($this->studentProfile->talent)->toBe('Legacy specialisation')
        ->and($this->studentProfile->skills)->toBe(['PHP', 'Laravel', 'JavaScript'])
        ->and($this->studentProfile->interests)->toBe(['Hackathons', 'Open Source']);
});

test('profile update safely handles legacy personal fields if submitted', function () {
    $response = $this->actingAs($this->studentUser)->post(route('profile.update'), [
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

test('profile update validates the year of study', function () {
    $response = $this->actingAs($this->studentUser)->post(route('profile.update'), [
        'year' => 99,
    ]);

    $response->assertSessionHasErrors('year');
});

test('profile update parses CSV skills and interests into arrays', function () {
    $this->actingAs($this->studentUser)->post(route('profile.update'), [
        'year' => 2,
        'skills' => '  PHP , Laravel , ,  Vue ',
        'interests' => 'Hackathons,Open Source',
    ])->assertRedirect(route('profile'));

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
