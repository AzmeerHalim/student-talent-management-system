<?php

use App\Models\Achievement;
use App\Models\Activity;
use App\Models\Notification;
use App\Models\Participation;
use App\Models\User;

beforeEach(function () {
    $this->coordinator = User::factory()->coordinator()->create();
    $this->student = User::factory()->student()->create();
    $this->profile = $this->student->studentProfile()->create([
        'student_name' => $this->student->name,
        'matric_no' => 'AI260001',
        'programme' => 'Bachelor of Information Technology',
        'year' => 2,
    ]);
    $this->lecturer = User::factory()->lecturer()->create();
    $this->lecturerProfile = $this->lecturer->accompanyingLecturer()->create([
        'lecturer_name' => $this->lecturer->name,
        'lecturer_email' => $this->lecturer->email,
        'is_active' => true,
    ]);
});

test('the coordinator queue shows reviewed submissions and separates items awaiting a lecturer', function () {
    $achievement = $this->profile->achievements()->create([
        'title' => 'Ready after lecturer verification',
        'level' => 'faculty',
        'certificate' => 'certificates/reviewed.pdf',
        'accompanying_id' => $this->lecturerProfile->id,
    ]);
    $this->profile->achievements()->create([
        'title' => 'Unassigned legacy achievement',
        'level' => 'faculty',
        'certificate' => 'certificates/unassigned.pdf',
    ]);

    $this->actingAs($this->lecturer)->post(route('lecturer.achievement-verifications.verify', $achievement), [
        'verification_notes' => 'Evidence matches the event.',
    ])->assertRedirect(route('lecturer.achievement-verifications.index'));

    $this->actingAs($this->coordinator)->get(route('coordinator.approvals'))
        ->assertOk()
        ->assertSeeText($achievement->title)
        ->assertSeeText('Evidence matches the event.')
        ->assertDontSeeText('Unassigned legacy achievement');

    $this->get(route('coordinator.approvals.awaiting-lecturer'))
        ->assertOk()
        ->assertSeeText('Unassigned legacy achievement')
        ->assertSeeText('Needs lecturer assignment')
        ->assertDontSeeText($achievement->title);
});

test('achievement history keeps decisions recorded before two-stage approval', function () {
    $this->profile->achievements()->create([
        'title' => 'Legacy faculty merit',
        'level' => 'faculty',
        'status' => 'approved',
        'score' => 5,
        'reviewed_by' => $this->coordinator->id,
        'reviewed_at' => now(),
    ]);
    $this->profile->achievements()->create([
        'title' => 'Rejected at lecturer stage',
        'level' => 'faculty',
        'lecturer_status' => 'rejected',
        'status' => 'rejected',
    ]);

    $this->actingAs($this->coordinator)->get(route('admin.achievements.history'))
        ->assertOk()
        ->assertSeeText('Legacy faculty merit')
        ->assertSeeText('Approved · 5 points')
        ->assertSeeText('Reviewed by '.$this->coordinator->name)
        ->assertDontSeeText('Rejected at lecturer stage');
});

test('batch decisions require a rejection reason and notify students once for eligible submissions', function () {
    $pending = $this->profile->achievements()->create([
        'title' => 'Waiting for lecturer',
        'level' => 'faculty',
    ]);
    $approvable = $this->profile->achievements()->create([
        'title' => 'Eligible for batch approval',
        'level' => 'faculty',
        'lecturer_status' => 'verified',
    ]);
    $rejectable = $this->profile->achievements()->create([
        'title' => 'Eligible for batch rejection',
        'level' => 'faculty',
        'lecturer_status' => 'verified',
    ]);

    $this->actingAs($this->coordinator)->postJson(route('coordinator.approvals.bulk-reject'), [
        'ids' => [$rejectable->id],
    ])->assertUnprocessable()->assertJsonValidationErrors('rejection_reason');
    expect($rejectable->fresh()->coordinator_status)->toBe('pending');

    $this->post(route('coordinator.approvals.bulk-approve'), [
        'ids' => [$pending->id, $approvable->id],
    ])->assertRedirect();
    $this->post(route('coordinator.approvals.bulk-reject'), [
        'ids' => [$approvable->id, $rejectable->id],
        'rejection_reason' => 'Evidence is incomplete.',
    ])->assertRedirect();

    expect($pending->fresh()->coordinator_status)->toBe('pending')
        ->and($approvable->fresh()->coordinator_status)->toBe('approved')
        ->and($approvable->fresh()->score)->toEqual(config('achievements.scores.faculty'))
        ->and($rejectable->fresh()->rejection_reason)->toBe('Evidence is incomplete.');

    $this->post(route('coordinator.achievements.approve', $approvable))->assertForbidden();
    $this->assertDatabaseHas('notifications', [
        'user_id' => $this->student->id,
        'type' => 'achievement_rejected',
        'notification_message' => 'Your achievement "Eligible for batch rejection" was rejected. Reason: Evidence is incomplete.',
    ]);
    expect(Notification::where('user_id', $this->student->id)->where('type', 'achievement_approved')->count())->toBe(1)
        ->and(Notification::where('user_id', $this->student->id)->where('type', 'achievement_rejected')->count())->toBe(1);
    $this->get(route('coordinator.achievements.history'))->assertOk()->assertSeeText('Evidence is incomplete.');
});

test('the coordinator can reassign a pending review and retain its evidence and assignment history', function (string $type) {
    $replacementUser = User::factory()->lecturer()->create(['name' => 'Replacement Lecturer']);
    $replacement = $replacementUser->accompanyingLecturer()->create([
        'lecturer_name' => $replacementUser->name,
        'lecturer_email' => $replacementUser->email,
        'is_active' => true,
    ]);
    $activity = Activity::create([
        'activity_name' => 'Faculty technical workshop',
        'activity_type' => 'Workshop',
        'activity_date' => now()->toDateString(),
        'organizer' => 'FSKTM',
    ]);
    $evidenceColumn = $type === 'achievements' ? 'certificate' : 'certificate_path';
    $details = [
        'accompanying_id' => $this->lecturerProfile->id,
        $evidenceColumn => 'certificates/existing.pdf',
    ];
    $submission = $type === 'achievements'
        ? $this->profile->achievements()->create(['title' => 'Faculty competition', 'level' => 'faculty', ...$details])
        : $this->profile->participations()->create(['activity_id' => $activity->id, ...$details]);
    $assignmentRoute = route('coordinator.approvals.reassign-lecturer', [$type, $submission->id]);
    $pendingUrl = route('coordinator.approvals.awaiting-lecturer', ['type' => $type]);

    $this->actingAs($this->student)->postJson($assignmentRoute, [
        'lecturer_id' => $replacement->id,
        'reason' => 'Lecturer unavailable.',
    ])->assertForbidden();

    $this->actingAs($this->coordinator)->postJson($assignmentRoute, [
        'lecturer_id' => $replacement->id,
    ])->assertUnprocessable()->assertJsonValidationErrors('reason');
    $this->postJson($assignmentRoute, [
        'lecturer_id' => $this->lecturerProfile->id,
        'reason' => 'Same assignee.',
    ])->assertUnprocessable()->assertJsonValidationErrors('lecturer_id');

    $this->from($pendingUrl)->post($assignmentRoute, [
        'lecturer_id' => $replacement->id,
        'reason' => 'Lecturer unavailable.',
    ])->assertRedirect($pendingUrl);
    $submission->refresh();
    expect($submission->accompanying_id)->toBe($replacement->id)
        ->and($submission->lecturer_status)->toBe('pending')
        ->and($submission->$evidenceColumn)->toBe('certificates/existing.pdf');
    $assignment = $submission->lecturerReassignments()->sole();
    expect($assignment->previous_lecturer_id)->toBe($this->lecturerProfile->id)
        ->and($assignment->new_lecturer_id)->toBe($replacement->id)
        ->and($assignment->coordinator_id)->toBe($this->coordinator->id)
        ->and($assignment->reason)->toBe('Lecturer unavailable.');
    $this->get($pendingUrl)->assertOk()->assertSeeText('Lecturer unavailable.');

    $verification = $submission instanceof Achievement ? 'lecturer.achievement-verifications.verify' : 'lecturer.verifications.verify';
    $this->actingAs($replacementUser)->post(route($verification, $submission))->assertRedirect();

    $this->actingAs($this->coordinator)->postJson($assignmentRoute, [
        'lecturer_id' => $this->lecturerProfile->id,
        'reason' => 'Assignment after verification.',
    ])->assertForbidden();
    expect($submission->lecturerReassignments()->count())->toBe(1);

    if ($submission instanceof Participation) {
        $this->get(route('coordinator.participation-approvals.show', $submission))->assertOk()->assertSeeText('Lecturer unavailable.');
    } else {
        $this->get(route('coordinator.approvals'))->assertOk()->assertSeeText('Lecturer unavailable.');
    }
})->with(['achievements', 'participations']);
