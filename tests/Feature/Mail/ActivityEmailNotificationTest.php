<?php

use App\Enums\UserRole;
use App\Mail\ActivityInvitationMail;
use App\Mail\GeneralNotificationMail;
use App\Models\AccompanyingLecturer;
use App\Models\Activity;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->itcAdmin = User::updateOrCreate(
        ['email' => 'itcadmin_test@example.com'],
        [
            'name' => 'ITC Test Admin',
            'username' => 'itctestadmin',
            'password' => Hash::make('password'),
            'role' => UserRole::ItcAdmin->value,
            'email_verified_at' => now(),
        ]
    );

    $this->matchingStudentUser = User::updateOrCreate(
        ['email' => 'invited_student@example.com'],
        [
            'name' => 'Invited Student',
            'username' => 'invited_student',
            'password' => Hash::make('password'),
            'role' => UserRole::Student->value,
            'email_verified_at' => now(),
        ]
    );

    $this->matchingProfile = StudentProfile::updateOrCreate(
        ['user_id' => $this->matchingStudentUser->id],
        [
            'student_name' => 'Invited Student',
            'matric_no' => 'M990001',
            'programme' => 'Bachelor of Computer Science (Software Engineering)',
            'year' => 2,
            'student_status' => 'active',
            'status' => 'active',
            'skills' => ['Laravel', 'Vue.js', 'Cyber Security'],
            'interests' => ['Hackathons'],
            'talent' => 'Web Developer',
        ]
    );

    $this->nonMatchingStudentUser = User::updateOrCreate(
        ['email' => 'other_student@example.com'],
        [
            'name' => 'Other Student',
            'username' => 'other_student',
            'password' => Hash::make('password'),
            'role' => UserRole::Student->value,
            'email_verified_at' => now(),
        ]
    );

    $this->nonMatchingProfile = StudentProfile::updateOrCreate(
        ['user_id' => $this->nonMatchingStudentUser->id],
        [
            'student_name' => 'Other Student',
            'matric_no' => 'M990002',
            'programme' => 'Bachelor of Computer Science (Multimedia Computing)',
            'year' => 1,
            'student_status' => 'active',
            'status' => 'active',
            'skills' => ['Photoshop', '3D Modeling'],
            'interests' => ['Animation'],
            'talent' => '3D Artist',
        ]
    );
});

test('itc admin inviting matched students dispatches ActivityInvitationMail', function () {
    Mail::fake();

    $activity = Activity::create([
        'activity_name' => 'National Hackathon 2026',
        'activity_type' => 'Competition',
        'activity_date' => now()->addDays(14),
        'registration_deadline' => now()->addDays(7),
        'organizer' => 'FSKTM ITC',
        'activity_level' => 'national',
        'required_talents' => ['Laravel', 'Hackathons'],
        'created_by' => $this->itcAdmin->id,
        'is_open' => true,
    ]);

    $response = $this->actingAs($this->itcAdmin)
        ->post(route('itc.activities.invite', $activity));

    $response->assertRedirect(route('itc.activities.show', $activity).'#invitations');

    Mail::assertSent(ActivityInvitationMail::class, function ($mail) {
        return $mail->hasTo('invited_student@example.com') &&
            $mail->activity->activity_name === 'National Hackathon 2026';
    });

    Mail::assertNotSent(ActivityInvitationMail::class, function ($mail) {
        return $mail->hasTo('other_student@example.com');
    });
});

test('creating activity with auto_invite dispatches email to matched students', function () {
    Mail::fake();
    $lecturer = AccompanyingLecturer::factory()->for(User::factory()->lecturer())->create();

    $response = $this->actingAs($this->itcAdmin)
        ->post(route('itc.activities.store'), [
            'activity_name' => 'Cyber Security CTF 2026',
            'activity_type' => 'Workshop',
            'activity_date' => now()->addDays(20)->toDateString(),
            'registration_deadline' => now()->addDays(10)->toDateString(),
            'organizer' => 'FSKTM InfoSec',
            'activity_level' => 'university',
            'accompanying_id' => $lecturer->id,
            'required_talents' => 'Cyber Security',
            'auto_invite' => '1',
            'is_open' => '1',
        ] + programmePublicationFields(now()->addDays(20)->toDateString()));

    $response->assertRedirect(route('itc.activities.show', Activity::where('activity_name', 'Cyber Security CTF 2026')->sole()));

    Mail::assertSent(ActivityInvitationMail::class, function ($mail) {
        return $mail->hasTo('invited_student@example.com') &&
            $mail->activity->activity_name === 'Cyber Security CTF 2026';
    });
});

test('submitting the same create form again keeps one activity and one invitation', function () {
    Mail::fake();
    $lecturer = AccompanyingLecturer::factory()->for(User::factory()->lecturer())->create();
    $payload = fn (string $key, array $changes = []) => $changes + [
        'submission_key' => $key,
        'activity_name' => 'Gardening Project',
        'activity_type' => 'Workshop',
        'activity_date' => now()->addDays(20)->toDateString(),
        'registration_deadline' => now()->addDays(10)->toDateString(),
        'organizer' => 'ITC FSKTM',
        'activity_level' => 'university',
        'accompanying_id' => $lecturer->id,
        'required_talents' => 'Cyber Security',
        'auto_invite' => '1',
        'is_open' => '1',
    ] + programmePublicationFields(now()->addDays(20)->toDateString());
    $key = (string) Str::uuid();
    $store = route('itc.activities.store');

    $this->actingAs($this->itcAdmin)
        ->get(route('itc.activities.create'))->assertOk()->assertSee('name="submission_key"', false);

    // A rejected form keeps its key usable for the corrected submit.
    $this->post($store, $payload($key, ['activity_name' => '']))->assertSessionHasErrors('activity_name');
    $this->post($store, $payload($key))->assertSessionHasNoErrors();
    $activity = Activity::where('activity_name', 'Gardening Project')->sole();

    $this->post($store, $payload($key))
        ->assertRedirect(route('itc.activities.show', $activity))
        ->assertSessionHas('success', fn ($message) => str_contains($message, 'already created'));
    expect(Activity::where('activity_name', 'Gardening Project')->count())->toBe(1);
    Mail::assertSentCount(1);

    $this->post($store, $payload((string) Str::uuid()))->assertSessionHasNoErrors();
    expect(Activity::where('activity_name', 'Gardening Project')->count())->toBe(2);
});

test('staff notifySelected sends GeneralNotificationMail to selected students', function () {
    Mail::fake();

    $response = $this->actingAs($this->itcAdmin)
        ->post(route('notify.students'), [
            'student_ids' => [$this->matchingProfile->id],
            'message' => 'Please attend the briefing session tomorrow.',
        ]);

    $response->assertSessionHas('success');

    Mail::assertSent(GeneralNotificationMail::class, function ($mail) {
        return $mail->hasTo('invited_student@example.com') &&
            str_contains($mail->messageText, 'Please attend the briefing session tomorrow.');
    });
});

test('activity invitation email template renders expected content', function () {
    $activity = Activity::create([
        'activity_name' => 'Robotics Challenge',
        'activity_type' => 'Contest',
        'activity_date' => now()->addDays(30),
        'organizer' => 'FSKTM UTHM',
        'activity_level' => 'faculty',
        'required_talents' => ['Robotics', 'Python'],
        'created_by' => $this->itcAdmin->id,
        'is_open' => true,
    ]);

    $mailable = new ActivityInvitationMail(
        $this->matchingStudentUser,
        $activity,
        route('student.activities.show', $activity)
    );

    $mailable->assertSeeInHtml('Robotics Challenge');
    $mailable->assertSeeInHtml('Invited Student');
    $mailable->assertSeeInHtml('FSKTM');
    $mailable->assertSeeInHtml('View Event & Register Now', false);
});
