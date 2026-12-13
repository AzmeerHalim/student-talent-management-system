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
        ->assertSeeText('List of Students Who Joined the Programme')
        ->assertSee('5 registered')
        ->assertSee($profiles[3]->matric_no)
        ->assertViewHas('participations', fn ($rows) => $rows->getCollection()->pluck('student_id')->sort()->values()->all() === $profiles->modelKeys())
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

    $this->get(route('itc.activities.show', ['activity' => $activity, 'stage' => 'Awaiting Lecturer', 'roster_q' => $profiles[1]->matric_no]))
        ->assertOk()
        ->assertViewHas('participations', fn ($rows) => $rows->getCollection()->pluck('student_id')->all() === [$profiles[1]->id])
        ->assertViewHas('stageCounts', fn ($counts) => $counts->get('Approved') === 1);

    $this->get(route('itc.activities.show', ['activity' => $activity, 'stage' => 'Awaiting Proof', 'roster_q' => $profiles[1]->matric_no]))
        ->assertOk()->assertSee('No registrations match these roster filters.');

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

    $registration = route('itc.activities.registration.update', $activity);
    $this->patch($registration, ['is_open' => false])->assertRedirect(route('itc.activities.show', $activity));

    expect($activity->fresh()->is_open)->toBeFalse();
    $this->assertModelExists($participation);
    $this->get(route('itc.activities.show', $activity))->assertSee('Closed');
    $this->patch($registration, ['is_open' => true])->assertSessionHas('success', 'Registration opened.');
    expect($activity->fresh()->is_open)->toBeTrue();

    $activity->update(['is_open' => false, 'max_participants' => 1]);
    $this->patch($registration, ['is_open' => true])->assertSessionHas('error');
    expect($activity->fresh()->is_open)->toBeFalse();
    $this->actingAs($participation->student->user)->patch($registration, ['is_open' => true])->assertForbidden();
    $this->actingAs(User::factory()->itcAdmin()->create());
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
        'activity_date' => today(Activity::TIMEZONE)->addWeek()->toDateString(),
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

    $response = $this->post(route('itc.activities.store'), $payload + ['accompanying_id' => $lecturer->id]
        + programmePublicationFields($payload['activity_date']));
    $response->assertRedirect(route('itc.activities.show', Activity::where('activity_name', $payload['activity_name'])->sole()));
    $this->assertDatabaseHas('activities', [
        'activity_name' => $payload['activity_name'],
        'accompanying_id' => $lecturer->id,
    ]);
});

test('ITC filters open registrations and sees near-term deadlines in order', function () {
    $events = Activity::factory()->state(['activity_date' => today(Activity::TIMEZONE)->addWeek(), 'activity_level' => 'faculty', 'organizer' => 'Operations']);
    $later = $events->create(['activity_name' => 'Later deadline', 'registration_deadline' => today(Activity::TIMEZONE)->addDays(6)]);
    $soon = $events->create(['activity_name' => 'Today deadline', 'registration_deadline' => today(Activity::TIMEZONE)]);
    $full = $events->create(['activity_name' => 'Full event', 'registration_deadline' => today(Activity::TIMEZONE)->addDay(), 'max_participants' => 1]);
    $expired = $events->create(['activity_name' => 'Expired registration', 'registration_deadline' => today(Activity::TIMEZONE)->subDay()]);
    $full->participations()->create(['student_id' => StudentProfile::factory()->create()->id]);
    $this->actingAs(User::factory()->itcAdmin()->create());

    $this->get(route('itc.dashboard'))
        ->assertOk()
        ->assertViewHas('openActivities', 2)
        ->assertViewHas('closingActivities', fn ($rows) => $rows->modelKeys() === [$soon->id, $later->id]);

    $this->get(route('itc.activities.index', ['q' => 'Operations', 'date' => 'upcoming', 'level' => 'faculty', 'registration' => 'open']))
        ->assertOk()
        ->assertViewHas('activities', fn ($page) => $page->getCollection()->modelKeys() === [$later->id, $soon->id]);

    $this->get(route('itc.activities.index', ['registration' => 'closed']))
        ->assertOk()
        ->assertViewHas('activities', fn ($page) => $page->getCollection()->modelKeys() === [$full->id, $expired->id])
        ->assertSee('Deadline Passed');
});

test('duplicate activities start with fresh dates and keep invitation sending opt-in', function () {
    \Illuminate\Support\Facades\Mail::fake();
    $lecturer = AccompanyingLecturer::factory()->for(User::factory()->lecturer())->create();
    $source = Activity::factory()->create([
        'accompanying_id' => $lecturer->id,
        'registration_deadline' => today(Activity::TIMEZONE)->addDays(2),
        'required_talents' => ['Robotics'],
    ]);
    StudentProfile::factory()->create(['talent' => 'Robotics']);
    $this->actingAs(User::factory()->itcAdmin()->create())
        ->get(route('itc.activities.create', ['copy_from' => $source->id]))
        ->assertOk()
        ->assertSee($source->activity_name)
        ->assertSee('id="activity_date" type="date" name="activity_date" value=""', false)
        ->assertSee('id="registration_deadline" type="date" name="registration_deadline" value=""', false)
        ->assertDontSee('name="auto_invite" value="1" checked', false);

    $payload = $source->only('activity_type', 'organizer', 'activity_level', 'accompanying_id') + [
        'activity_name' => 'Robotics Workshop Copy',
        'activity_date' => today(Activity::TIMEZONE)->addDays(8)->toDateString(),
        'required_talents' => 'Robotics',
    ];
    $this->postJson(route('itc.activities.store'), $payload + ['registration_deadline' => today(Activity::TIMEZONE)->addDays(9)->toDateString()])
        ->assertUnprocessable()->assertJsonValidationErrors('registration_deadline');

    $response = $this->post(route('itc.activities.store'), $payload + ['registration_deadline' => today(Activity::TIMEZONE)->addDays(7)->toDateString()]
        + programmePublicationFields($payload['activity_date']));
    $copy = Activity::where('activity_name', $payload['activity_name'])->sole();
    $response->assertRedirect(route('itc.activities.show', $copy));
    expect($copy->invitations()->count())->toBe(0);
    \Illuminate\Support\Facades\Mail::assertNothingSent();
});
