<?php

use App\Models\AccompanyingLecturer;
use App\Models\Activity;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('an activity moves from ITC publication to student merit through both review portals', function () {
    Storage::fake('public');

    $itc = User::factory()->itcAdmin()->create();
    $lecturer = User::factory()->lecturer()->create();
    $otherLecturer = User::factory()->lecturer()->create();
    $reviewer = AccompanyingLecturer::factory()->for($lecturer)->create();
    AccompanyingLecturer::factory()->for($otherLecturer)->create();
    $student = StudentProfile::factory()->create();
    $coordinator = User::factory()->coordinator()->create();

    $response = $this->actingAs($itc)->post(route('itc.activities.store'), [
        'activity_name' => 'FSKTM Demo Coding Workshop',
        'activity_type' => 'Workshop',
        'activity_level' => 'faculty',
        'activity_date' => today(Activity::TIMEZONE)->toDateString(),
        'registration_deadline' => today(Activity::TIMEZONE)->toDateString(),
        'organizer' => 'FSKTM',
        'accompanying_id' => $reviewer->id,
    ] + programmePublicationFields(today(Activity::TIMEZONE)->toDateString()));

    $activity = Activity::where('activity_name', 'FSKTM Demo Coding Workshop')->firstOrFail();
    $response->assertRedirect(route('itc.activities.show', $activity));
    $this->actingAs($student->user)->post(route('student.participations.store', $activity), [
        'participation_role' => 'Participant',
    ])->assertRedirect(route('student.participations.index'));

    $participation = $activity->participations()->sole();

    $this->actingAs($lecturer)->get(route('lecturer.verifications.index'))->assertDontSee($activity->activity_name);
    $this->actingAs($coordinator)->get(route('coordinator.participation-approvals.index'))->assertDontSee($activity->activity_name);

    $this->actingAs($student->user)->put(route('student.participations.update', $participation), [
        'certificate' => UploadedFile::fake()->createWithContent('certificate.pdf', '%PDF-1.4 proof'),
    ])->assertSessionHasNoErrors();

    $this->actingAs($otherLecturer)->post(route('lecturer.verifications.verify', $participation))->assertForbidden();
    $this->actingAs($lecturer)->get(route('lecturer.verifications.index'))->assertSee($activity->activity_name);
    $this->post(route('lecturer.verifications.verify', $participation))->assertRedirect(route('lecturer.verifications.index'));

    $this->actingAs($coordinator)->get(route('coordinator.participation-approvals.index'))->assertSee($activity->activity_name);
    $this->post(route('coordinator.participation-approvals.approve', $participation))
        ->assertRedirect(route('coordinator.participation-approvals.index'));
    $this->post(route('coordinator.participation-approvals.approve', $participation))->assertForbidden();

    expect($student->achievements()->count())->toBe(1)
        ->and($student->achievements()->sole()->participation_id)->toBe($participation->id)
        ->and($student->getTotalScore())->toBe(config('achievements.scores.faculty'));
    $this->assertDatabaseHas('notifications', ['user_id' => $student->user_id, 'type' => 'participation_verified']);

    $this->actingAs($student->user)->get(route('achievements.index'))->assertSee($activity->activity_name);
    $this->actingAs($itc)->get(route('itc.activities.show', $activity))
        ->assertOk()
        ->assertViewHas('stageCounts', fn ($counts) => $counts->get('Approved') === 1);
});
