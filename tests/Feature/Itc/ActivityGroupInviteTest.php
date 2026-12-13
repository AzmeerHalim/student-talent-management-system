<?php

use App\Models\AccompanyingLecturer;
use App\Models\Activity;
use App\Models\StudentProfile;
use App\Models\User;

test('ITC can provide a group invite that only registered students see', function () {
    $start = today(Activity::TIMEZONE)->addWeek()->toDateString();
    $lecturer = AccompanyingLecturer::factory()->for(User::factory()->lecturer())->create();
    $itc = User::factory()->itcAdmin()->create();
    $student = StudentProfile::factory()->create();
    $otherStudent = StudentProfile::factory()->create();
    $invite = 'https://chat.example.test/group/robotics?invite=sample&source=programme';
    $fields = [
        'activity_name' => 'Robotics Group',
        'activity_type' => 'Workshop',
        'activity_level' => 'faculty',
        'activity_date' => $start,
        'organizer' => 'FSKTM',
        'accompanying_id' => $lecturer->id,
        'is_open' => true,
    ] + programmePublicationFields($start);

    $this->actingAs($itc)->post(route('itc.activities.store'), $fields + [
        'group_invite_url' => 'javascript:alert(1)',
    ])->assertSessionHasErrors('group_invite_url');
    $this->post(route('itc.activities.store'), $fields + ['group_invite_url' => $invite])->assertSessionHasNoErrors();
    $activity = Activity::where('activity_name', $fields['activity_name'])->sole();
    expect($activity->group_invite_url)->toBe($invite)
        ->and($activity->toArray())->not->toHaveKey('group_invite_url');
    $this->get(route('itc.activities.edit', $activity))->assertOk()->assertSee($invite);
    $this->get(route('itc.activities.create', ['copy_from' => $activity->id]))->assertOk()->assertDontSee($invite);

    $details = route('student.activities.show', $activity);
    $join = route('student.participations.store', $activity);
    $this->actingAs($student->user)->get($details)->assertOk()->assertDontSee($invite);
    $this->get(route('student.participations.create', $activity))->assertOk()
        ->assertDontSee($invite)->assertDontSee('name="participation_role"', false);
    $response = $this->post($join, ['participation_role' => 'Team Leader'])->assertSessionHasNoErrors();
    $participation = $student->participations()->sole();
    expect($participation->participation_role)->toBe('Participant');
    $participationUrl = route('student.participations.show', $participation);
    $response->assertRedirect($participationUrl);
    $this->get($participationUrl)->assertOk()->assertSeeText('Join group')
        ->assertSee('href="'.e($invite).'" target="_blank" rel="noopener noreferrer"', false);
    $this->get($details)->assertOk()->assertSee($invite);
    $this->get(route('student.participations.index'))->assertOk()->assertSee($participationUrl);
    $this->actingAs($otherStudent->user)->get($details)->assertOk()->assertDontSee($invite);
    $this->get($participationUrl)->assertForbidden();

    $newInvite = 'https://another.example.test/invite/robotics';
    $fields['is_open'] = false;
    unset($fields['paperwork']);
    $update = route('itc.activities.update', $activity);
    $this->actingAs($itc)->put($update, $fields + ['group_invite_url' => $newInvite])->assertSessionHasNoErrors();
    $this->actingAs($student->user)->get($participationUrl)->assertOk()->assertSee($newInvite)->assertDontSee($invite);

    $this->actingAs($itc)->put($update, $fields + ['group_invite_url' => ''])->assertSessionHasNoErrors();
    $this->actingAs($student->user)->get($participationUrl)->assertOk()->assertDontSeeText('Join group');
    $this->get($details)->assertOk()->assertDontSee($newInvite);
});
