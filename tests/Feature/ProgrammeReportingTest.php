<?php

use App\Models\AccompanyingLecturer;
use App\Models\Activity;
use App\Models\Category;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

test('official programme creation requires approved paperwork and limits access to staff reviewers', function () {
    $day = today(Activity::TIMEZONE)->addDay()->toDateString();
    $lecturer = User::factory()->lecturer()->create();
    $assignment = AccompanyingLecturer::factory()->for($lecturer)->create();
    $itc = User::factory()->itcAdmin()->create();
    $coreArea = Category::where('official_code', 7)->sole();
    $custom = Category::create(['name' => 'Robotics', 'lampiran_h_category_id' => $coreArea->id]);
    $payload = [
        'activity_name' => 'Programme with paperwork',
        'activity_type' => 'Workshop',
        'activity_level' => 'faculty',
        'activity_date' => $day,
        'organizer' => 'FSKTM',
        'accompanying_id' => $assignment->id,
    ];
    expect(Category::official()->pluck('official_code')->all())->toEqual(range(1, 16));

    $this->actingAs($itc)->postJson(route('itc.activities.store'), $payload)
        ->assertUnprocessable()->assertJsonValidationErrors(['paperwork', 'category_id', 'gritt_outcome']);
    $this->post(route('itc.activities.store'), $payload + ['category_id' => $custom->id] + programmePublicationFields($day))->assertRedirect();
    $activity = Activity::where('activity_name', $payload['activity_name'])->sole();
    expect($activity->category->is($custom))->toBeTrue();
    Storage::disk('local')->assertExists($activity->paperwork_path);
    $url = route('activities.paperwork', $activity);
    $this->get($url)->assertOk()->assertHeader('Content-Type', 'application/pdf');
    $this->actingAs($lecturer)->get($url)->assertOk();
    $this->actingAs(User::factory()->coordinator()->create())->get($url)->assertOk();

    $otherLecturer = User::factory()->lecturer()->create();
    AccompanyingLecturer::factory()->for($otherLecturer)->create();
    $this->actingAs($otherLecturer)->get($url)->assertForbidden();
    $student = StudentProfile::factory()->create();
    $this->actingAs($student->user)->get($url)->assertForbidden();
    $this->get(route('student.activities.show', $activity))->assertOk()->assertDontSee($url);
});

test('programme slots and deadline are enforced through the student registration route', function () {
    $this->travelTo(Carbon::parse('2026-12-04 23:59:59', Activity::TIMEZONE));
    $activity = Activity::factory()->create([
        'activity_date' => '2026-12-05',
        'registration_deadline' => '2026-12-04',
        'max_participants' => 1,
        'accompanying_id' => AccompanyingLecturer::factory()->for(User::factory()->lecturer())->create()->id,
    ]);
    $student = StudentProfile::factory()->create();
    $this->actingAs($student->user)->post(route('student.participations.store', $activity))
        ->assertRedirect(route('student.participations.index'));
    $this->post(route('student.participations.store', $activity))->assertSessionHas('error');
    expect($activity->spotsRemaining())->toBe(0);

    $activity->update(['max_participants' => 2]);
    $this->travel(2)->seconds();
    $this->actingAs(StudentProfile::factory()->create()->user)
        ->post(route('student.participations.store', $activity))
        ->assertSessionHas('error', 'The registration deadline has passed.');
    expect($activity->participations()->count())->toBe(1);
});

test('the retired programme report stays off the coordinator portal and ITC registration exports remain available', function () {
    $activity = Activity::factory()->create();
    $archived = $activity->programmeReport()->create([
        'details' => ['summary' => 'Previous programme report'],
        'snapshot' => ['title' => 'Archived programme'],
        'finalised_at' => now(),
    ]);
    $activity->participations()->create(['student_id' => StudentProfile::factory()->create()->id]);

    $this->actingAs(User::factory()->coordinator()->create())->get(route('coordinator.reports'))
        ->assertOk()->assertDontSeeText('Programme Reports');
    $this->get('/coordinator/programme-reports')->assertNotFound();
    $this->get('/coordinator/programme-reports/'.$activity->id)->assertNotFound();
    $this->post('/coordinator/programme-reports/'.$activity->id.'/finalise')->assertNotFound();
    $this->assertModelExists($archived);

    $this->actingAs(User::factory()->itcAdmin()->create());
    foreach (['pdf', 'docx', 'xlsx'] as $format) {
        $this->get(route('itc.activities.registrations', [$activity, $format]))
            ->assertDownload('students-who-joined-programme-'.$activity->id.'.'.$format);
    }
});
