<?php

use App\Mail\ActivityInvitationMail;
use App\Models\Activity;
use App\Models\Notification;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

test('ITC previews eligible matches, sends only once, and counts registration after invitation', function () {
    Mail::fake();
    $activity = Activity::factory()->create([
        'required_talents' => ['Robotics'],
        'activity_date' => today()->addWeek(),
        'registration_deadline' => today()->addDays(5),
    ]);
    $recipient = StudentProfile::factory()->create(['interests' => ['Robotics']]);
    $alreadyInvited = StudentProfile::factory()->create(['skills' => ['Robotics']]);
    $alreadyRegistered = StudentProfile::factory()->create(['skills' => ['Robotics']]);
    $archived = StudentProfile::factory()->create(['skills' => ['Robotics'], 'student_status' => 'archived']);
    $headlineMatch = StudentProfile::factory()->create(['skills' => [], 'interests' => [], 'talent' => 'Robotics']);

    $activity->participations()->create([
        'student_id' => $alreadyRegistered->id,
    ])->forceFill(['created_at' => now()->subDays(2)])->save();
    foreach ([$alreadyInvited, $alreadyRegistered] as $student) {
        $activity->invitations()->create([
            'user_id' => $student->user_id,
            'type' => 'activity_invitation',
            'notification_date' => now()->subDay(),
            'notification_message' => 'Activity invitation',
        ]);
    }

    $this->actingAs(User::factory()->itcAdmin()->create());
    $details = route('itc.activities.show', $activity);
    $this->get($details)
        ->assertOk()
        ->assertSee('Recipient Preview')
        ->assertSee($recipient->matric_no)
        ->assertDontSee($alreadyInvited->matric_no)
        ->assertDontSee($archived->matric_no)
        ->assertDontSee($headlineMatch->matric_no)
        ->assertSee('2 invited · 0 registered after invitation')
        ->assertViewHas('invitationRecipients', fn ($matches) => $matches->getCollection()->modelKeys() === [$recipient->id]);

    $this->post(route('itc.activities.invite', $activity))->assertRedirect($details.'#invitations');
    $this->post(route('itc.activities.invite', $activity))->assertRedirect($details.'#invitations');
    $this->get($details)->assertSeeText('Choose Students to Invite');
    Mail::assertSent(ActivityInvitationMail::class, 1);
    Mail::assertSent(ActivityInvitationMail::class, fn ($mail) => $mail->hasTo($recipient->user->email));
    expect($activity->invitations()->count())->toBe(3);

    $activity->participations()->create([
        'student_id' => $recipient->id,
    ])->forceFill(['created_at' => now()->addMinute()])->save();
    $this->get($details)->assertSee('3 invited · 1 registered after invitation');
});

test('ITC cannot send invitations while registration is closed', function () {
    Mail::fake();
    $activity = Activity::factory()->create(['is_open' => false, 'required_talents' => ['Robotics']]);
    StudentProfile::factory()->create(['skills' => ['Robotics']]);

    $this->actingAs(User::factory()->itcAdmin()->create())
        ->post(route('itc.activities.invite', $activity))
        ->assertSessionHas('error', 'Registration for this activity is closed.');

    expect($activity->invitations()->count())->toBe(0);
    Mail::assertNothingSent();
});

test('ITC searches and invites selected eligible students when there are no matches', function (?array $tags) {
    Mail::fake();
    $activity = Activity::factory()->create(['required_talents' => $tags]);
    $recipient = StudentProfile::factory()->create(['student_name' => 'Aina Selected', 'skills' => [], 'interests' => []]);
    $other = StudentProfile::factory()->create(['student_name' => 'Aina Unselected', 'skills' => [], 'interests' => []]);
    $registered = StudentProfile::factory()->create(['student_name' => 'Aina Registered']);
    $invited = StudentProfile::factory()->create(['student_name' => 'Aina Invited']);
    $archived = StudentProfile::factory()->create(['student_name' => 'Aina Archived', 'student_status' => 'archived']);

    $activity->participations()->create(['student_id' => $registered->id]);
    $activity->invitations()->create([
        'user_id' => $invited->user_id,
        'type' => 'activity_invitation',
        'notification_date' => now(),
        'notification_message' => 'Activity invitation',
    ]);

    $details = route('itc.activities.show', $activity);
    $send = route('itc.activities.invite.selected', $activity);
    $this->actingAs(User::factory()->itcAdmin()->create());
    $this->get($details.'?invite_q=Aina')
        ->assertOk()->assertSeeText('Choose Students to Invite')
        ->assertDontSeeText('Invite Matching Students')
        ->assertViewHas('manualRecipients', fn ($students) => $students->getCollection()->modelKeys() === [$recipient->id, $other->id]);
    $this->get($details.'?invite_q='.$recipient->matric_no)
        ->assertOk()->assertViewHas('manualRecipients', fn ($students) => $students->getCollection()->modelKeys() === [$recipient->id]);

    $this->from($details)->post($send, [])->assertSessionHasErrors('student_ids');
    $this->post($send, ['student_ids' => [$recipient->id, $registered->id, $invited->id, $archived->id]])
        ->assertRedirect($details.'#invitations')->assertSessionHas('success');
    $this->post($send, ['student_ids' => [$recipient->id]])
        ->assertSessionHas('error', 'None of the selected students are eligible to receive this activity invitation.');
    Mail::assertSent(ActivityInvitationMail::class, 1);
    Mail::assertSent(ActivityInvitationMail::class, fn ($mail) => ! $mail->matched && $mail->hasTo($recipient->user->email));
    expect($activity->invitations()->where('user_id', $recipient->user_id)->sole()->notification_message)->toStartWith("You're invited");
    expect($activity->invitations()->count())->toBe(2);
    expect($activity->participations()->count())->toBe(1);

    $activity->participations()->create(['student_id' => $recipient->id]);
    $this->get($details)->assertViewHas('registeredInviteesCount', 1);
})->with(['unmatched tags' => [['Robotics']], 'no tags' => [null]]);

test('new profile matches take priority over a previously loaded manual picker', function () {
    Mail::fake();
    $activity = Activity::factory()->create(['required_talents' => ['Robotics']]);
    $recipient = StudentProfile::factory()->create(['skills' => [], 'interests' => []]);
    $this->actingAs(User::factory()->itcAdmin()->create())
        ->get(route('itc.activities.show', $activity))->assertSeeText('Choose Students to Invite');

    $recipient->update(['interests' => ['Robotics']]);
    $this->post(route('itc.activities.invite.selected', $activity), ['student_ids' => [$recipient->id]])
        ->assertSessionHas('error', 'Matching students are now available. Review the updated recipient list.');
    Mail::assertNothingSent();

    $this->get(route('itc.activities.show', $activity))->assertSeeText('Invite Matching Students')
        ->assertDontSeeText('Choose Students to Invite');
    $this->post(route('itc.activities.invite', $activity))->assertSessionHas('success');
    Mail::assertSent(ActivityInvitationMail::class, fn ($mail) => $mail->matched && $mail->hasTo($recipient->user->email));
});

test('manual invitations require open registration with remaining places', function () {
    Mail::fake();
    $activity = Activity::factory()->create(['is_open' => false, 'max_participants' => 1]);
    $student = StudentProfile::factory()->create();
    $send = route('itc.activities.invite.selected', $activity);
    $payload = ['student_ids' => [$student->id]];

    $this->actingAs($student->user)->post($send, $payload)->assertForbidden();
    $this->actingAs(User::factory()->itcAdmin()->create())->post($send, $payload)
        ->assertSessionHas('error', 'Registration for this activity is closed.');

    $activity->update(['is_open' => true]);
    $activity->participations()->create(['student_id' => StudentProfile::factory()->create()->id]);
    $this->post($send, $payload)->assertSessionHas('error', 'This activity is already full. No spots remaining.');
    $this->get(route('itc.activities.show', $activity))->assertDontSeeText('Choose Students to Invite');
    expect($activity->invitations()->count())->toBe(0);
    Mail::assertNothingSent();
});

test('legacy invitations are linked once using the earliest timestamp across saved URLs', function () {
    $migration = require database_path('migrations/2026_11_26_000002_link_activity_invitations_to_notifications.php');
    $migration->down();

    $activity = Activity::factory()->create();
    $user = User::factory()->student()->create();
    $base = [
        'user_id' => $user->id,
        'notification_message' => 'Activity invitation',
    ];
    $later = Notification::create($base + [
        'type' => 'activity_invitation',
        'notification_date' => now()->subDay(),
        'link' => "https://old.test/student/activities/{$activity->id}",
    ]);
    $earliest = Notification::create($base + [
        'type' => 'activity_invitation',
        'notification_date' => now()->subDays(2),
        'link' => "https://other.test/talent/student/activities/{$activity->id}?source=mail",
    ]);
    $unrelated = Notification::create($base + [
        'type' => 'staff_notification',
        'notification_date' => now()->subDays(3),
        'link' => "https://old.test/student/activities/{$activity->id}",
    ]);

    $migration->up();

    expect($activity->invitations()->pluck('id')->all())->toBe([$earliest->id])
        ->and($later->fresh()->invited_activity_id)->toBeNull()
        ->and($unrelated->fresh()->invited_activity_id)->toBeNull();
});
