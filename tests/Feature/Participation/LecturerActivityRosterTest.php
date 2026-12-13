<?php

use App\Http\Middleware\SetLocale;
use App\Models\AccompanyingLecturer;
use App\Models\Activity;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('the activity lecturer sees all registrations and proof statuses as submissions arrive', function () {
    Storage::fake('public');
    $lead = AccompanyingLecturer::factory()->for(User::factory()->lecturer())->create();
    $reviewer = AccompanyingLecturer::factory()->for(User::factory()->lecturer())->create();
    $activity = Activity::factory()->create([
        'accompanying_id' => $lead->id,
        'activity_date' => today(Activity::TIMEZONE)->subDay(),
    ]);
    $empty = Activity::factory()->create(['accompanying_id' => $lead->id]);
    $student = StudentProfile::factory()->create();
    $registration = $activity->participations()->create(['student_id' => $student->id, 'accompanying_id' => $lead->id]);
    $returned = StudentProfile::factory()->create();
    $activity->participations()->create([
        'student_id' => $returned->id,
        'accompanying_id' => $reviewer->id,
        'certificate_path' => 'certificates/returned.pdf',
        'participation_status' => 'rejected',
        'lecturer_status' => 'rejected',
    ]);
    $approved = StudentProfile::factory()->create();
    $activity->participations()->create([
        'student_id' => $approved->id,
        'accompanying_id' => $lead->id,
        'event_photo_path' => 'event_photos/approved.jpg',
        'lecturer_status' => 'verified',
        'coordinator_status' => 'approved',
    ]);

    $index = route('lecturer.activities.index');
    $roster = route('lecturer.activities.participants', $activity);
    $queue = route('lecturer.verifications.index', ['activity' => $activity->id]);

    $this->actingAs($lead->user)->get(route('lecturer.dashboard'))->assertOk()->assertSee($index);
    $this->get($index)->assertOk()->assertSee($roster)->assertSee($empty->activity_name);
    $this->get(route('lecturer.activities.participants', $empty))
        ->assertOk()->assertViewHas('registered', 0)->assertSeeText('No students have registered for this activity yet.');
    $this->get($roster)->assertOk()
        ->assertSee($queue)
        ->assertViewHas('registered', 3)
        ->assertViewHas('submitted', 2)
        ->assertSeeText($student->matric_no)
        ->assertSeeText($returned->matric_no)
        ->assertSeeText($approved->matric_no)
        ->assertSeeText('Not Yet Submitted')
        ->assertSeeText('Needs Correction')
        ->assertSeeText('Approved');
    $this->get($queue)->assertOk()
        ->assertSee($index)
        ->assertViewHas('pending', fn ($pending) => $pending->isEmpty())
        ->assertSee('<option value="'.$activity->id.'" selected>', false);
    $this->post(route('lecturer.verifications.verify', $registration))->assertForbidden();

    $this->actingAs($student->user)->put(route('student.participations.update', $registration), [
        'certificate' => UploadedFile::fake()->createWithContent('certificate.pdf', '%PDF-1.4 proof'),
        'event_photos' => [studentProofPhoto()],
    ])->assertRedirect(route('student.participations.show', $registration));

    $this->actingAs($lead->user)->withCookie(SetLocale::COOKIE, 'ms')->get($roster)
        ->assertOk()->assertViewHas('submitted', 3)->assertSeeText('Bukti Dihantar');
    $this->get($queue)->assertOk()->assertViewHas('pending', fn ($pending) => $pending->getCollection()->modelKeys() === [$registration->id]);
});

test('a reassigned reviewer sees only their own registrations and totals', function () {
    $lead = AccompanyingLecturer::factory()->for(User::factory()->lecturer())->create();
    $reviewer = AccompanyingLecturer::factory()->for(User::factory()->lecturer())->create();
    $otherLecturer = AccompanyingLecturer::factory()->for(User::factory()->lecturer())->create();
    $activity = Activity::factory()->create(['accompanying_id' => $lead->id]);
    $leadStudent = StudentProfile::factory()->create();
    $reviewerStudent = StudentProfile::factory()->create();
    $registration = $activity->participations()->create([
        'student_id' => $reviewerStudent->id,
        'accompanying_id' => $reviewer->id,
        'event_photo_path' => 'event_photos/submitted.jpg',
    ]);
    $activity->participations()->create(['student_id' => $leadStudent->id, 'accompanying_id' => $lead->id]);
    $url = route('lecturer.activities.participants', $activity);
    $index = route('lecturer.activities.index');

    $this->actingAs($reviewer->user)->get($index)->assertOk()->assertSee($url);
    $this->get($url)->assertOk()
        ->assertSeeText('Your Assigned Participants')
        ->assertViewHas('registered', 1)
        ->assertViewHas('submitted', 1)
        ->assertSeeText($reviewerStudent->matric_no)
        ->assertDontSeeText($leadStudent->matric_no);
    $this->actingAs($lead->user)->post(route('lecturer.verifications.verify', $registration))->assertForbidden();

    $this->actingAs($otherLecturer->user)->get($index)->assertOk()->assertDontSee($url);
    $this->get($url)->assertForbidden();
    $this->actingAs($leadStudent->user)->get($url)->assertForbidden();
    $this->actingAs(User::factory()->itcAdmin()->create())->get($url)->assertForbidden();
    $reviewer->update(['is_active' => false]);
    $this->actingAs($reviewer->user->fresh())->get($url)->assertForbidden();
});
