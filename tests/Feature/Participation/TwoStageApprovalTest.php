<?php

use App\Enums\UserRole;
use App\Models\AccompanyingLecturer;
use App\Models\Activity;
use App\Models\Notification;
use App\Models\Participation;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {

    $this->studentUser = User::updateOrCreate(
        ['email' => 'two_stage_student@strms.test'],
        [
            'name' => 'Two Stage Student',
            'username' => 'two_stage_student',
            'password' => Hash::make('password'),
            'role' => UserRole::Student->value,
            'email_verified_at' => now(),
        ],
    );
    $this->studentProfile = StudentProfile::updateOrCreate(
        ['user_id' => $this->studentUser->id],
        [
            'student_name' => $this->studentUser->name,
            'matric_no' => 'A999001',
            'ic_number' => '999999999999',
            'phone' => '0129999999',
            'programme' => 'BIP',
            'year' => 2,
            'talent' => 'Testing',
            'student_status' => 'active',
            'status' => 'active',
            'cgpa' => 3.5,
            'faculty' => 'FSKTM',
            'department' => 'Software Engineering',
            'skills' => ['Testing'],
            'interests' => ['QA'],
        ],
    );

    $this->lecturer1 = User::updateOrCreate(
        ['email' => 'two_stage_lecturer1@strms.test'],
        [
            'name' => 'Lecturer One',
            'username' => 'two_stage_lecturer1',
            'password' => Hash::make('password'),
            'role' => UserRole::Lecturer->value,
            'email_verified_at' => now(),
        ],
    );
    $this->lecturer1Profile = AccompanyingLecturer::updateOrCreate(
        ['user_id' => $this->lecturer1->id],
        [
            'lecturer_name' => 'Lecturer One',
            'lecturer_email' => $this->lecturer1->email,
            'lecturer_phone' => '0120000001',
            'department' => 'FSKTM',
            'is_active' => true,
        ],
    );

    $this->lecturer2 = User::updateOrCreate(
        ['email' => 'two_stage_lecturer2@strms.test'],
        [
            'name' => 'Lecturer Two',
            'username' => 'two_stage_lecturer2',
            'password' => Hash::make('password'),
            'role' => UserRole::Lecturer->value,
            'email_verified_at' => now(),
        ],
    );
    $this->lecturer2Profile = AccompanyingLecturer::updateOrCreate(
        ['user_id' => $this->lecturer2->id],
        [
            'lecturer_name' => 'Lecturer Two',
            'lecturer_email' => $this->lecturer2->email,
            'lecturer_phone' => '0120000002',
            'department' => 'FSKTM',
            'is_active' => true,
        ],
    );

    $this->coordinator = User::updateOrCreate(
        ['email' => 'two_stage_coordinator@strms.test'],
        [
            'name' => 'Test Coordinator',
            'username' => 'two_stage_coordinator',
            'password' => Hash::make('password'),
            'role' => UserRole::Coordinator->value,
            'email_verified_at' => now(),
        ],
    );

    $this->itcAdmin = User::updateOrCreate(
        ['email' => 'two_stage_itc@strms.test'],
        [
            'name' => 'Test ITC',
            'username' => 'two_stage_itc',
            'password' => Hash::make('password'),
            'role' => UserRole::ItcAdmin->value,
            'email_verified_at' => now(),
        ],
    );

    $this->activity = Activity::create([
        'activity_name' => 'Two-Stage Test Activity',
        'activity_type' => 'competition',
        'activity_date' => now()->addWeek(),
        'organizer' => 'TalentSys Test',
        'activity_level' => 'faculty',
        'description' => 'Activity for two-stage approval tests',
        'location' => 'FSKTM',
        'created_by' => $this->coordinator->id,
        'is_open' => true,
    ]);
});

test('student submits a participation; both stages start as pending', function () {
    $participation = Participation::create([
        'student_id' => $this->studentProfile->id,
        'activity_id' => $this->activity->id,
        'participation_role' => 'Participant',
        'accompanying_id' => $this->lecturer1Profile->id,
        'participation_status' => 'pending',
        'lecturer_status' => 'pending',
        'coordinator_status' => 'pending',
    ]);

    $participation->refresh();

    expect($participation->lecturer_status)->toBe('pending')
        ->and($participation->coordinator_status)->toBe('pending')
        ->and($participation->participation_status)->toBe('pending')
        ->and($participation->accompanying_id)->toBe($this->lecturer1Profile->id);
});

test('lecturer1 verifies the participation; coordinator stage stays pending and no student notification is sent yet', function () {
    $participation = Participation::create([
        'student_id' => $this->studentProfile->id,
        'activity_id' => $this->activity->id,
        'participation_role' => 'Participant',
        'accompanying_id' => $this->lecturer1Profile->id,
        'event_photo_path' => 'event_photos/attendance.jpg',
        'participation_status' => 'pending',
        'lecturer_status' => 'pending',
        'coordinator_status' => 'pending',
    ]);

    $response = $this->actingAs($this->lecturer1)->post(route('lecturer.verifications.verify', $participation), [
        'verification_notes' => 'Looks legitimate.',
    ]);

    $response->assertRedirect(route('lecturer.verifications.index'));

    $participation->refresh();

    expect($participation->lecturer_status)->toBe('verified')
        ->and($participation->lecturer_reviewed_by)->toBe($this->lecturer1->id)
        ->and($participation->lecturer_notes)->toBe('Looks legitimate.')
        ->and($participation->coordinator_status)->toBe('pending')
        ->and($participation->participation_status)->toBe('pending');

    expect(Notification::where('user_id', $this->studentUser->id)->where('type', 'participation_verified')->count())->toBe(0);
});

test('lecturer2 cannot see or verify lecturer1 participation (per-lecturer scoping)', function () {
    $participation = Participation::create([
        'student_id' => $this->studentProfile->id,
        'activity_id' => $this->activity->id,
        'participation_role' => 'Participant',
        'accompanying_id' => $this->lecturer1Profile->id,
        'certificate_path' => 'certificates/attendance.pdf',
        'participation_status' => 'pending',
        'lecturer_status' => 'pending',
        'coordinator_status' => 'pending',
    ]);

    $index = $this->actingAs($this->lecturer2)->get(route('lecturer.verifications.index'));
    $index->assertStatus(200);
    $index->assertDontSee('Two-Stage Test Activity');

    $verify = $this->actingAs($this->lecturer2)->post(route('lecturer.verifications.verify', $participation));
    $verify->assertStatus(403);

    $participation->refresh();
    expect($participation->lecturer_status)->toBe('pending');
});

test('coordinator approves a lecturer-verified participation and the student gets the verified notification', function () {
    $participation = Participation::create([
        'student_id' => $this->studentProfile->id,
        'activity_id' => $this->activity->id,
        'participation_role' => 'Participant',
        'accompanying_id' => $this->lecturer1Profile->id,
        'participation_status' => 'pending',
        'lecturer_status' => 'pending',
        'coordinator_status' => 'pending',
    ]);
    $participation->update([
        'lecturer_status' => 'verified',
        'lecturer_reviewed_by' => $this->lecturer1->id,
        'lecturer_reviewed_at' => now(),
        'lecturer_notes' => 'Confirmed by lecturer',
    ]);

    $response = $this->actingAs($this->coordinator)->post(
        route('coordinator.participation-approvals.approve', $participation),
        ['coordinator_notes' => 'Final sign-off.']
    );

    $response->assertRedirect(route('coordinator.participation-approvals.index'));

    $participation->refresh();

    expect($participation->coordinator_status)->toBe('approved')
        ->and($participation->coordinator_reviewed_by)->toBe($this->coordinator->id)
        ->and($participation->participation_status)->toBe('verified')
        ->and($participation->verified_by)->toBe($this->coordinator->id);

    $note = Notification::where('user_id', $this->studentUser->id)
        ->where('type', 'participation_verified')
        ->first();
    expect($note)->not->toBeNull();
    expect($note->notification_message)->toContain('Two-Stage Test Activity');
});

test('coordinator rejects a lecturer-verified participation with a reason and the student gets the rejected notification', function () {
    $participation = Participation::create([
        'student_id' => $this->studentProfile->id,
        'activity_id' => $this->activity->id,
        'participation_role' => 'Participant',
        'accompanying_id' => $this->lecturer1Profile->id,
        'participation_status' => 'pending',
        'lecturer_status' => 'verified',
        'coordinator_status' => 'pending',
    ]);
    $participation->update([
        'lecturer_reviewed_by' => $this->lecturer1->id,
        'lecturer_reviewed_at' => now(),
    ]);

    $response = $this->actingAs($this->coordinator)->post(
        route('coordinator.participation-approvals.reject', $participation),
        ['coordinator_notes' => 'Documentation insufficient.']
    );

    $response->assertRedirect(route('coordinator.participation-approvals.index'));

    $participation->refresh();

    expect($participation->coordinator_status)->toBe('rejected')
        ->and($participation->participation_status)->toBe('rejected')
        ->and($participation->rejection_reason)->toBe('Documentation insufficient.');

    $note = Notification::where('user_id', $this->studentUser->id)
        ->where('type', 'participation_rejected')
        ->first();
    expect($note)->not->toBeNull();
    expect($note->notification_message)->toContain('Documentation insufficient');
});

test('non-coordinator cannot access the coordinator participation approval index', function () {
    $response = $this->actingAs($this->itcAdmin)->get(route('coordinator.participation-approvals.index'));
    $response->assertStatus(403);
});

test('lecturer can bulk verify participations in one action', function () {
    $p1 = Participation::create([
        'student_id' => $this->studentProfile->id,
        'activity_id' => $this->activity->id,
        'accompanying_id' => $this->lecturer1Profile->id,
        'certificate_path' => 'certificates/batch-a.pdf',
        'participation_status' => 'pending',
        'lecturer_status' => 'pending',
        'coordinator_status' => 'pending',
    ]);
    $p2 = Participation::create([
        'student_id' => $this->studentProfile->id,
        'activity_id' => $this->activity->id,
        'accompanying_id' => $this->lecturer1Profile->id,
        'event_photo_path' => 'event_photos/batch-b.jpg',
        'participation_status' => 'pending',
        'lecturer_status' => 'pending',
        'coordinator_status' => 'pending',
    ]);

    $response = $this->actingAs($this->lecturer1)->post(route('lecturer.verifications.bulk-verify'), [
        'ids' => [$p1->id, $p2->id],
        'verification_notes' => 'Batch verified for attendance.',
    ]);

    $response->assertRedirect(route('lecturer.verifications.index'));
    expect($p1->fresh()->lecturer_status)->toBe('verified')
        ->and($p2->fresh()->lecturer_status)->toBe('verified');
});

test('lecturer can bulk reject participations with reason', function () {
    $p = Participation::create([
        'student_id' => $this->studentProfile->id,
        'activity_id' => $this->activity->id,
        'accompanying_id' => $this->lecturer1Profile->id,
        'certificate_path' => 'certificates/batch-incomplete.pdf',
        'participation_status' => 'pending',
        'lecturer_status' => 'pending',
        'coordinator_status' => 'pending',
    ]);

    $response = $this->actingAs($this->lecturer1)->post(route('lecturer.verifications.bulk-reject'), [
        'ids' => [$p->id],
        'rejection_reason' => 'Attendance list missing.',
    ]);

    $response->assertRedirect(route('lecturer.verifications.index'));
    expect($p->fresh()->lecturer_status)->toBe('rejected')
        ->and($p->fresh()->rejection_reason)->toBe('Attendance list missing.');
});

test('a participation without proof stays out of the lecturer queue and cannot be reviewed', function () {
    $this->activity->update(['activity_date' => today(Activity::TIMEZONE)->subDay()]);
    $participation = Participation::create([
        'student_id' => $this->studentProfile->id,
        'activity_id' => $this->activity->id,
        'accompanying_id' => $this->lecturer1Profile->id,
        'participation_status' => 'pending',
    ]);

    $this->actingAs($this->studentUser)->get(route('student.participations.show', $participation))
        ->assertOk()->assertSeeText('Awaiting Proof');
    $this->put(route('student.participations.update', $participation))->assertSessionHasErrors('certificate');

    $this->actingAs($this->lecturer1)->get(route('lecturer.verifications.index'))
        ->assertOk()->assertDontSeeText($this->activity->activity_name);
    $this->post(route('lecturer.verifications.verify', $participation))->assertForbidden();
    $this->post(route('lecturer.verifications.reject', $participation), ['rejection_reason' => 'No proof'])->assertForbidden();
    $this->post(route('lecturer.verifications.bulk-verify'), ['ids' => [$participation->id]])->assertRedirect();
    $this->post(route('lecturer.verifications.bulk-reject'), ['ids' => [$participation->id], 'rejection_reason' => 'No proof'])->assertRedirect();

    expect($participation->fresh()->lecturer_status)->toBe('pending');
});

test('replacing verified participation proof sends it back to the lecturer', function () {
    $this->activity->update(['activity_date' => today(Activity::TIMEZONE)->subDay()]);
    Storage::fake('local');
    Storage::disk('local')->put('certificates/original.pdf', '%PDF-1.4');

    $participation = Participation::create([
        'student_id' => $this->studentProfile->id,
        'activity_id' => $this->activity->id,
        'accompanying_id' => $this->lecturer1Profile->id,
        'certificate_path' => 'certificates/original.pdf',
        'event_photo_path' => 'event_photos/original.jpg',
        'participation_status' => 'pending',
        'lecturer_status' => 'verified',
        'coordinator_status' => 'pending',
        'lecturer_reviewed_by' => $this->lecturer1->id,
        'lecturer_reviewed_at' => now(),
    ]);

    $this->actingAs($this->studentUser)->put(route('student.participations.update', $participation), [
        'certificate' => UploadedFile::fake()->createWithContent('updated.pdf', '%PDF-1.4 updated'),
    ])->assertRedirect(route('student.participations.show', $participation));

    $participation->refresh();
    expect($participation->lecturer_status)->toBe('pending')
        ->and($participation->coordinator_status)->toBe('pending')
        ->and($participation->lecturer_reviewed_at)->toBeNull();
    Storage::disk('local')->assertMissing('certificates/original.pdf');
    Storage::disk('local')->assertExists($participation->certificate_path);
});

test('participation proof opens at midnight after the programme end date', function () {
    Storage::fake('local');
    $this->travelTo(Carbon::parse('2026-12-05 23:59:59', Activity::TIMEZONE));
    $this->activity->update(['activity_date' => '2026-12-03', 'activity_end_date' => '2026-12-05']);
    $participation = $this->activity->participations()->create([
        'student_id' => $this->studentProfile->id,
        'accompanying_id' => $this->lecturer1Profile->id,
        'participation_status' => 'pending',
    ]);

    $details = route('student.participations.show', $participation);
    $form = route('student.participations.edit', $participation);
    $list = route('student.participations.index');
    $upload = route('student.participations.update', $participation);
    $payload = [
        'certificate' => UploadedFile::fake()->createWithContent('certificate.pdf', '%PDF-1.4 proof'),
        'event_photos' => [studentProofPhoto()],
    ];
    $notice = 'Proof opens on 06 Dec 2026.';
    $error = 'Proof can only be submitted after the programme ends.';

    $this->actingAs($this->studentUser)->get($list)->assertOk()->assertSeeText($notice)->assertDontSee($form);
    $this->get($details)->assertOk()->assertSeeText($notice)->assertDontSee($form);
    $this->get($form)->assertRedirect($details)->assertSessionHas('error', $error);
    $this->put($upload, $payload)->assertRedirect($details)->assertSessionHas('error', $error);
    expect($participation->fresh()->hasEvidence())->toBeFalse();
    expect(Storage::disk('local')->allFiles('certificates'))->toBeEmpty();
    expect(Storage::disk('local')->allFiles('event_photos'))->toBeEmpty();

    $this->travel(1)->second();
    $this->get($list)->assertOk()->assertSee($form)->assertDontSeeText($notice);
    $this->get($details)->assertOk()->assertSee($form)->assertDontSeeText($notice);
    $this->get($form)->assertOk();
    $this->put($upload, $payload)->assertRedirect($details)->assertSessionHasNoErrors();
    Storage::disk('local')->assertExists($participation->fresh()->certificate_path);
});

test('lecturer filters their ready participations by activity and sees legacy submission age', function () {
    $olderActivity = $this->activity->replicate()->fill(['activity_name' => 'Legacy ready activity']);
    $olderActivity->save();
    $otherActivity = $this->activity->replicate()->fill(['activity_name' => 'Other lecturer activity']);
    $otherActivity->save();

    $fields = [
        'student_id' => $this->studentProfile->id,
        'accompanying_id' => $this->lecturer1Profile->id,
        'certificate_path' => 'certificates/attendance.pdf',
        'participation_status' => 'pending',
    ];
    $older = Participation::create(['activity_id' => $olderActivity->id] + $fields);
    Participation::whereKey($older->id)->update(['created_at' => now()->subDays(5), 'updated_at' => null]);
    Participation::create(['activity_id' => $this->activity->id] + $fields);
    Participation::create(['activity_id' => $otherActivity->id, 'accompanying_id' => $this->lecturer2Profile->id] + $fields);

    $this->actingAs($this->lecturer1)->get(route('lecturer.verifications.index'))
        ->assertOk()->assertSeeText('5 days ago')->assertDontSeeText('Other lecturer activity');

    $this->get(route('lecturer.verifications.index', ['activity' => $olderActivity->id]))->assertOk()
        ->assertSeeTextInOrder(['Last updated', '5 days ago', $olderActivity->activity_name])
        ->assertDontSee(route('lecturer.verifications.show', Participation::where('activity_id', $this->activity->id)->first()), false);
});
