<?php

use App\Models\AccompanyingLecturer;
use App\Models\Activity;
use App\Models\StudentProfile;
use App\Models\User;

test('ITC can open the activity roster and see stage counts for all registrations', function () {
    $activity = Activity::factory()->create();
    $otherActivity = Activity::factory()->create();
    $profiles = StudentProfile::factory()->count(5)->create();
    $stages = [
        [],
        ['certificate_path' => 'certificates/proof.pdf'],
        ['event_photo_path' => 'event_photos/proof.jpg', 'lecturer_status' => 'verified'],
        ['lecturer_status' => 'verified', 'coordinator_status' => 'approved', 'participation_status' => 'verified'],
        ['lecturer_status' => 'rejected', 'participation_status' => 'rejected'],
    ];

    foreach ($stages as $index => $fields) {
        $activity->participations()->create(['student_id' => $profiles[$index]->id] + $fields);
    }

    $outsideProfile = StudentProfile::factory()->create();
    $otherActivity->participations()->create(['student_id' => $outsideProfile->id]);

    $this->actingAs(User::factory()->itcAdmin()->create())
        ->get(route('itc.activities.index'))
        ->assertSee(route('itc.activities.show', $activity));

    $this->get(route('itc.activities.show', $activity))
        ->assertOk()
        ->assertSee('Participant Roster')
        ->assertSee('5 registered')
        ->assertSee($profiles[3]->matric_no)
        ->assertDontSee($outsideProfile->matric_no)
        ->assertViewHas('stageCounts', fn ($counts) => $counts->sortKeys()->all() === [
            'Approved' => 1,
            'Awaiting Coordinator' => 1,
            'Awaiting Lecturer' => 1,
            'Awaiting Proof' => 1,
            'Needs Correction' => 1,
        ]);

    $this->get(route('itc.activities.show', Activity::factory()->create()))
        ->assertOk()
        ->assertSee('No students have registered');

    $this->actingAs($profiles[0]->user)->get(route('itc.activities.show', $activity))->assertForbidden();
});

test('ITC can close registrations without deleting participant history', function () {
    $activity = Activity::factory()->create();
    $participation = $activity->participations()->create(['student_id' => StudentProfile::factory()->create()->id]);
    $unusedActivity = Activity::factory()->create();

    $this->actingAs(User::factory()->itcAdmin()->create());
    $this->from(route('itc.activities.index'))
        ->delete(route('itc.activities.destroy', $activity))
        ->assertRedirect(route('itc.activities.index'))
        ->assertSessionHas('error');

    $payload = $activity->only('activity_name', 'activity_type', 'activity_level', 'organizer');
    $this->put(route('itc.activities.update', $activity), $payload + [
        'activity_date' => $activity->activity_date->toDateString(),
        'is_open' => '0',
    ])->assertRedirect(route('itc.activities.index'));

    expect($activity->fresh()->is_open)->toBeFalse();
    $this->assertModelExists($participation);
    $this->get(route('itc.activities.show', $activity))->assertSee('Closed');
    $this->delete(route('itc.activities.destroy', $unusedActivity))->assertRedirect(route('itc.activities.index'));
    $this->assertModelMissing($unusedActivity);
});

test('new activities require an active lecturer profile linked to a lecturer account', function () {
    $unlinked = AccompanyingLecturer::factory()->create();
    $inactive = AccompanyingLecturer::factory()->for(User::factory()->lecturer())->create(['is_active' => false]);
    $student = AccompanyingLecturer::factory()->for(User::factory()->student())->create();
    $lecturer = AccompanyingLecturer::factory()->for(User::factory()->lecturer())->create();

    $payload = [
        'activity_name' => 'Faculty Innovation Workshop',
        'activity_type' => 'Workshop',
        'activity_level' => 'faculty',
        'activity_date' => today()->addWeek()->toDateString(),
        'organizer' => 'FSKTM',
    ];
    $this->actingAs(User::factory()->itcAdmin()->create());

    foreach ([null, $unlinked->id, $inactive->id, $student->id] as $lecturerId) {
        $this->postJson(route('itc.activities.store'), $payload + ['accompanying_id' => $lecturerId])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('accompanying_id');
    }

    $this->get(route('itc.activities.create'))
        ->assertOk()
        ->assertSee($lecturer->lecturer_name)
        ->assertDontSee($unlinked->lecturer_name)
        ->assertDontSee($inactive->lecturer_name)
        ->assertDontSee($student->lecturer_name);

    $this->post(route('itc.activities.store'), $payload + ['accompanying_id' => $lecturer->id])
        ->assertRedirect(route('itc.activities.index'));
    $this->assertDatabaseHas('activities', [
        'activity_name' => $payload['activity_name'],
        'accompanying_id' => $lecturer->id,
    ]);
});
