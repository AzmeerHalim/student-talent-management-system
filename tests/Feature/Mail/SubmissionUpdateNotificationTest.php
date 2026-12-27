<?php

use App\Mail\SubmissionUpdateMail;
use App\Models\AccompanyingLecturer;
use App\Models\Achievement;
use App\Models\Activity;
use App\Models\Category;
use App\Models\Participation;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Sleep;

beforeEach(function () {
    Storage::fake('local');
    Mail::fake();

    $this->coordinator = User::factory()->coordinator()->create();
    $this->lecturer = User::factory()->lecturer()->create();
    $this->lecturerProfile = AccompanyingLecturer::factory()->for($this->lecturer)->create();
    $this->profile = StudentProfile::factory()->create();
    $this->student = $this->profile->user;
    $this->activity = Activity::factory()->create([
        'activity_name' => 'FSKTM Hackathon',
        'activity_date' => today()->subDays(3),
        'activity_end_date' => today()->subDays(2),
        'accompanying_id' => $this->lecturerProfile->id,
    ]);

    $this->proof = fn () => [
        'certificate' => UploadedFile::fake()->createWithContent('certificate.pdf', '%PDF-1.4 proof'),
        'event_photos' => [studentProofPhoto()],
    ];
    $this->participation = fn (array $attributes = []) => Participation::create($attributes + [
        'student_id' => $this->profile->id,
        'activity_id' => $this->activity->id,
        'accompanying_id' => $this->lecturerProfile->id,
        'participation_role' => 'Participant',
        'participation_status' => 'pending',
        'certificate_path' => 'certificates/proof.pdf',
    ]);
    $this->achievement = fn (array $attributes = []) => Achievement::factory()->create($attributes + [
        'student_id' => $this->profile->id,
        'title' => 'Robotics Medal',
        'level' => 'faculty',
        'accompanying_id' => $this->lecturerProfile->id,
        'certificate' => 'certificates/proof.pdf',
    ]);
    $this->achievementForm = fn (int|string $lecturer) => [
        'title' => 'Robotics Medal',
        'level' => 'faculty',
        'category_id' => Category::where('official_code', 7)->value('id'),
        'outcome' => 'gold',
        'accompanying_id' => $lecturer,
        'programme_contact_phone' => '0123456789',
    ];
});

function assertUpdateSent(User $user, string $heading, int $times = 1): void
{
    expect(Mail::sent(SubmissionUpdateMail::class, fn ($mail) => $mail->hasTo($user->email) && $mail->heading === $heading))
        ->toHaveCount($times);
}

test('the lecturer is told once when activity proof arrives and again after a correction', function () {
    $participation = ($this->participation)(['certificate_path' => null]);
    $url = route('student.participations.update', $participation);
    $heading = 'Proof waiting for your review: FSKTM Hackathon';

    $this->actingAs($this->student)->put($url, ['outcome' => 'silver'] + ($this->proof)())->assertSessionHasNoErrors();
    assertUpdateSent($this->lecturer, $heading);

    $this->put($url, ['outcome' => 'gold'])->assertSessionHasNoErrors();
    Mail::assertSentCount(1);

    $participation->refresh()->update(['participation_status' => 'rejected', 'lecturer_status' => 'rejected']);
    $this->put($url, ['outcome' => 'gold'])->assertSessionHasNoErrors();
    assertUpdateSent($this->lecturer, $heading, 2);
    expect($this->lecturer->notifications()->where('type', 'lecturer_review_needed')->count())->toBe(2);
});

test('a self-submission notifies its lecturer, or the coordinator when there is none', function () {
    $this->actingAs($this->student)->post(route('achievements.store'), ($this->achievementForm)($this->lecturerProfile->id) + ($this->proof)())
        ->assertSessionHasNoErrors();
    assertUpdateSent($this->lecturer, 'Proof waiting for your review: Robotics Medal');
    Mail::assertSentCount(1);

    $achievement = Achievement::sole();
    $this->put(route('achievements.update', $achievement), ($this->achievementForm)($this->lecturerProfile->id))->assertSessionHasNoErrors();
    Mail::assertSentCount(1);

    $this->put(route('achievements.update', $achievement), ($this->achievementForm)('none'))->assertSessionHasNoErrors();
    assertUpdateSent($this->coordinator, 'Proof waiting for your review: Robotics Medal');
    Mail::assertSentCount(2);
});

test('the first approval notifies the student and the coordinator', function (string $type, string $route, string $name) {
    $submission = ($this->$type)();

    $this->actingAs($this->lecturer)->post(route($route, $submission))->assertRedirect();

    assertUpdateSent($this->student, "First approval done: {$name}");
    assertUpdateSent($this->coordinator, "Proof waiting for final approval: {$name}");
    Mail::assertSentCount(2);
    $this->assertDatabaseHas('notifications', ['user_id' => $this->student->id, 'type' => 'lecturer_verified']);
    $this->assertDatabaseHas('notifications', ['user_id' => $this->coordinator->id, 'type' => 'coordinator_review_needed']);
})->with([
    ['participation', 'lecturer.verifications.verify', 'FSKTM Hackathon'],
    ['achievement', 'lecturer.achievement-verifications.verify', 'Robotics Medal'],
]);

test('a lecturer rejection emails the student the reason and leaves the coordinator alone', function (string $type, string $route, string $name) {
    $submission = ($this->$type)();

    $this->actingAs($this->lecturer)->post(route($route, $submission), ['rejection_reason' => 'Certificate is blurry.'])->assertRedirect();

    assertUpdateSent($this->student, "Proof rejected: {$name}");
    Mail::assertSentCount(1);
    Mail::sent(SubmissionUpdateMail::class)->first()
        ->assertSeeInHtml('Certificate is blurry.')->assertSeeInHtml('rejected by your lecturer');
})->with([
    ['participation', 'lecturer.verifications.reject', 'FSKTM Hackathon'],
    ['achievement', 'lecturer.achievement-verifications.reject', 'Robotics Medal'],
]);

test('batch verification emails every student and sends the coordinator one summary', function () {
    $other = StudentProfile::factory()->create();
    $ids = [($this->achievement)()->id, ($this->achievement)(['student_id' => $other->id, 'title' => 'Chess Cup'])->id];

    $this->actingAs($this->lecturer)->post(route('lecturer.achievement-verifications.bulk-verify'), ['ids' => $ids])->assertRedirect();

    assertUpdateSent($this->student, 'First approval done: Robotics Medal');
    assertUpdateSent($other->user, 'First approval done: Chess Cup');
    assertUpdateSent($this->coordinator, '2 submissions waiting for final approval');
    Mail::assertSentCount(3);
    Mail::sent(SubmissionUpdateMail::class, fn ($mail) => $mail->hasTo($this->coordinator->email))->first()
        ->assertSeeInHtml('Robotics Medal')->assertSeeInHtml('Chess Cup');

    $this->post(route('lecturer.achievement-verifications.bulk-verify'), ['ids' => $ids])->assertRedirect();
    Mail::assertSentCount(3);
});

test('batch rejection emails each student of participations', function () {
    $participation = ($this->participation)();

    $this->actingAs($this->lecturer)->post(route('lecturer.verifications.bulk-reject'), [
        'ids' => [$participation->id], 'rejection_reason' => 'Wrong event.',
    ])->assertRedirect();

    assertUpdateSent($this->student, 'Proof rejected: FSKTM Hackathon');
    expect($participation->refresh()->participation_status)->toBe('rejected');
});

test('the coordinator decision emails the student', function () {
    $verified = ['lecturer_status' => 'verified', 'lecturer_reviewed_by' => $this->lecturer->id];
    $participation = ($this->participation)($verified);
    $achievement = ($this->achievement)($verified);

    $this->actingAs($this->coordinator)->post(route('coordinator.participation-approvals.approve', $participation))->assertRedirect();
    assertUpdateSent($this->student, 'Proof approved: FSKTM Hackathon');

    $reason = str_repeat('Evidence is incomplete. ', 40);
    $this->post(route('coordinator.achievements.reject', $achievement->id), ['rejection_reason' => $reason])->assertRedirect();
    assertUpdateSent($this->student, 'Proof rejected: Robotics Medal');
    expect($this->student->notifications()->where('type', 'achievement_rejected')->sole()->notification_message)
        ->toContain(trim($reason));
});

test('a reassigned submission notifies the new lecturer', function () {
    $newLecturer = User::factory()->lecturer()->create();
    $newProfile = AccompanyingLecturer::factory()->for($newLecturer)->create();
    $participation = ($this->participation)();

    $this->actingAs($this->coordinator)->post(route('coordinator.approvals.reassign-lecturer', ['participations', $participation->id]), [
        'lecturer_id' => $newProfile->id, 'reason' => 'On leave.',
    ])->assertSessionHasNoErrors();

    assertUpdateSent($newLecturer, 'Proof waiting for your review: FSKTM Hackathon');
    Mail::assertSentCount(1);
});

test('made-up addresses get the in-app notification without an email', function () {
    $this->lecturer->update(['email' => 'zubaile@talentsys.fsktm']);
    $participation = ($this->participation)(['certificate_path' => null]);

    $this->actingAs($this->student)->put(route('student.participations.update', $participation), ['outcome' => 'silver'] + ($this->proof)())
        ->assertSessionHasNoErrors();

    Mail::assertNothingSent();
    expect($this->lecturer->notifications()->count())->toBe(1);
});

test('a mail failure never undoes a review and rate limits are retried', function (string $error, int $attempts) {
    Sleep::fake();
    Log::spy();
    Mail::shouldReceive('to')->times($attempts * 2)->andThrow(new RuntimeException($error));
    $participation = ($this->participation)();

    $this->actingAs($this->lecturer)->post(route('lecturer.verifications.verify', $participation))
        ->assertRedirect(route('lecturer.verifications.index'));

    expect($participation->refresh()->lecturer_status)->toBe('verified');
    Log::shouldHaveReceived('warning')->twice();
})->with([['SMTP unavailable', 1], ['Too many requests', 3]]);

test('lecturers and coordinators read their own notifications', function (string $role) {
    $user = $this->$role;
    $own = $user->notifications()->create(['notification_message' => 'Proof needs your review.', 'notification_date' => now()]);
    $foreign = $this->student->notifications()->create(['notification_message' => 'Private to the student.', 'notification_date' => now()]);

    $this->actingAs($user)->get(route("{$role}.notifications.index"))
        ->assertOk()->assertSee('Proof needs your review.')->assertDontSee('Private to the student.')
        ->assertDontSee(route('student.announcements.index'));

    $this->post(route("{$role}.notifications.read", $foreign))->assertForbidden();
    $this->post(route("{$role}.notifications.read", $own))->assertRedirect();
    expect($own->refresh()->read_at)->not->toBeNull();

    $this->post(route("{$role}.notifications.readAll"))->assertSessionHas('success');
    $this->get(route('student.notifications.index'))->assertForbidden();
})->with(['lecturer', 'coordinator']);

test('user-entered text is escaped in the email', function () {
    (new SubmissionUpdateMail($this->student, 'Proof rejected: <b>x</b>', 'Message', 'https://example.com', 'View', ['Reason' => "<script>1</script>\nLine two"]))
        ->assertDontSeeInHtml('<script>', false)->assertDontSeeInHtml('<b>x</b>', false)->assertSeeInHtml('Line two');
});
