<?php

use App\Models\AccompanyingLecturer;
use App\Models\Activity;
use App\Models\Category;
use App\Models\StudentProfile;
use App\Models\User;
use App\Services\ProgrammeDocuments;
use Illuminate\Http\UploadedFile;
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

test('coordinator attendance drives the final report and separate HEPA roster and submission record', function () {
    Storage::fake('local');
    Storage::disk('local')->put('programme-paperwork/approved.pdf', '%PDF-1.4 Approved');
    $coreArea = Category::where('official_code', 7)->sole();
    $custom = Category::create(['name' => 'Workshops', 'lampiran_h_category_id' => $coreArea->id]);
    $activity = Activity::factory()->create([
        'activity_date' => today(Activity::TIMEZONE)->subDays(3),
        'activity_end_date' => today(Activity::TIMEZONE)->subDays(2),
        'category_id' => $custom->id,
        'gritt_outcome' => 'Global',
        'paperwork_path' => 'programme-paperwork/approved.pdf',
    ]);
    [$present, $absent, $committee] = StudentProfile::factory()->count(3)->create()->all();
    foreach ([$present, $absent] as $student) {
        $activity->participations()->create(['student_id' => $student->id]);
    }

    $itc = User::factory()->itcAdmin()->create();
    $coordinator = User::factory()->coordinator()->create();
    $this->actingAs($itc)->get(route('itc.activities.show', $activity))->assertOk()
        ->assertDontSeeText('Programme Reports')->assertDontSeeText('Attendance & Programme Report');
    $this->get('/itc/programme-reports')->assertNotFound();
    $this->get('/itc/programme-reports/'.$activity->id)->assertNotFound();
    $this->get(route('coordinator.programme-reports.show', $activity))->assertForbidden();
    $this->put(route('coordinator.programme-reports.save', $activity), [])->assertForbidden();
    $this->put(route('coordinator.programme-reports.attendance', $activity), [])->assertForbidden();
    $this->post(route('coordinator.programme-reports.finalise', $activity))->assertForbidden();

    $this->actingAs($coordinator)->get(route('coordinator.programme-reports.show', $activity))->assertOk();
    $this->post(route('coordinator.programme-reports.finalise', $activity))->assertSessionHasErrors('report');

    $activity->programmeReport()->firstOrCreate()->forceFill([
        'ready_at' => now(),
        'review_notes' => 'Check the existing cost.',
    ])->save();
    $this->get(route('coordinator.programme-reports.index', ['status' => 'draft']))
        ->assertOk()->assertSeeText($activity->activity_name);
    $this->get(route('coordinator.programme-reports.show', $activity))->assertOk()
        ->assertSeeText('Check the existing cost.')->assertSeeText('Save report draft');

    $this->put(route('coordinator.programme-reports.attendance', $activity), [
        'attendance' => [$present->id => 'present', $absent->id => 'absent'],
    ])->assertSessionHasNoErrors();
    foreach ([$present, $committee] as $member) {
        $this->post(route('coordinator.programme-reports.committee.add', $activity), [
            'matric_no' => $member->matric_no,
            'committee_role' => 'AJK Teknikal',
        ])->assertSessionHasNoErrors();
    }

    $photos = [];
    foreach (range(1, 4) as $slot) {
        $photos[$slot] = UploadedFile::fake()->createWithContent('photo.jpg', base64_decode(
            '/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAAgGBgcGBQgHBwcJCQgKDBQNDAsLDBkSEw8UHRofHh0aHBwgJC4nICIsIxwcKDcpLDAxNDQ0Hyc5PTgyPC4zNDL/2wBDAQkJCQwLDBgNDRgyIRwhMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjL/wAARCAAYACADASIAAhEBAxEB/8QAFQABAQAAAAAAAAAAAAAAAAAAAAX/xAAUEAEAAAAAAAAAAAAAAAAAAAAA/8QAFgEBAQEAAAAAAAAAAAAAAAAAAAUH/8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAwDAQACEQMRAD8AggNFUAAAAAAH/9k='
        ));
    }
    $this->put(route('coordinator.programme-reports.save', $activity), [
        'report_category' => 'Program Fakulti (Dalam Negara)',
        'campus' => 'Induk',
        'reporting_month' => $activity->activity_end_date->format('Y-m'),
        'summary' => 'A student workshop.',
        'objectives' => 'Build a prototype.',
        'impact' => 'Students presented their results.',
        'improvements' => 'Add more peer feedback.',
        'cost' => '35.00',
        'allocation' => '40.00',
        'hep' => '40.00',
        'expenses' => [['item' => 'Materials', 'amount' => '35.00']],
        'schedule' => [['time' => '09:00', 'activity' => 'Workshop']],
        'photos' => $photos,
    ])->assertSessionHasNoErrors();

    $this->post(route('coordinator.programme-reports.finalise', $activity))->assertRedirect()->assertSessionHasNoErrors();
    $this->put(route('coordinator.programme-reports.attendance', $activity), ['attendance' => [$absent->id => 'present']])->assertConflict();

    $snapshot = $activity->programmeReport()->sole()->snapshot;
    expect($snapshot['activity']['category_code'])->toEqual(7)
        ->and($snapshot['activity']['category'])->toBe($coreArea->name);
    expect(array_column($snapshot['participants'], 'matric'))->toBe([$present->matric_no]);
    expect(array_column($snapshot['hepa_roster'], 'matric'))->toEqualCanonicalizing([$present->matric_no, $committee->matric_no]);
    expect($snapshot['expenses'])->toEqual(35);
    $activity->update(['activity_name' => 'Edited after finalising']);

    $this->get(route('coordinator.programme-reports.show', $activity))
        ->assertOk()->assertSeeText($snapshot['activity']['name'])
        ->assertSeeText('Science, Technology, Engineering & Mathematics')
        ->assertSeeText('7 · '.$coreArea->name)
        ->assertSeeText('GRITT+ form values');
    $reportSections = collect(app(ProgrammeDocuments::class)->finalReport($snapshot))->keyBy('heading');
    expect($reportSections['5. Makluman Program']['rows'])->toContain(['Teras', '7 · '.$coreArea->name]);
    expect($reportSections['LAMPIRAN A · SENARAI NAMA PELAJAR (PESERTA)']['headings'])->toBe(['Bil.', 'Nama Pelajar', 'No. Matrik']);
    $this->post(route('coordinator.programme-reports.submission', $activity), [
        'destination' => 'faculty', 'submitted_on' => today(Activity::TIMEZONE)->toDateString(),
    ])->assertSessionHasNoErrors();
    expect($activity->programmeReport()->sole()->hepa_submitted_on)->toBeNull();
    $this->get(route('coordinator.programme-reports.faculty', [$activity, 'pdf']))->assertDownload('laporan-aktiviti-'.$activity->id.'.pdf');
    $word = $this->get(route('coordinator.programme-reports.faculty', [$activity, 'docx']))->assertDownload('laporan-aktiviti-'.$activity->id.'.docx');
    expect($word->streamedContent())->toStartWith('PK');
    $this->get(route('coordinator.programme-reports.hepa', $activity))->assertDownload('gritt-peserta-'.$activity->id.'.xlsx');

    foreach (['pdf', 'docx', 'xlsx'] as $format) {
        $this->actingAs($itc)->get(route('itc.activities.registrations', [$activity, $format]))
            ->assertDownload('students-who-joined-programme-'.$activity->id.'.'.$format);
    }
    $this->actingAs($absent->user)->get(route('coordinator.programme-reports.hepa', $activity))->assertForbidden();
});
