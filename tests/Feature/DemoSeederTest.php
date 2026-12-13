<?php

use App\Enums\UserRole;
use App\Models\AccompanyingLecturer;
use App\Models\Achievement;
use App\Models\Activity;
use App\Models\Category;
use App\Models\Participation;
use App\Models\StudentAward;
use App\Models\StudentProfile;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    $this->seed(DemoSeeder::class);
});

test('the clean demo database includes only FSKTM students across its five programmes, review stages, and openable evidence', function () {
    $profiles = StudentProfile::with('user')->get();
    expect($profiles->countBy('faculty')->all())->toBe(['FSKTM' => 96])
        ->and($profiles->countBy('programme')->sortKeys()->all())
        ->toBe(collect(array_combine(array_values(StudentProfile::PROGRAMMES), [20, 19, 19, 19, 19]))->sortKeys()->all());
    expect(Activity::count())->toBe(24)
        ->and(Participation::count())->toBe(192)
        ->and(Achievement::count())->toBe(208)
        ->and(StudentAward::count())->toBe(8)
        ->and(AccompanyingLecturer::assignable()->count())->toBe(97)
        ->and(Achievement::whereNotNull('accompanying_id')->distinct()->count('accompanying_id'))->toBe(97);

    foreach ($profiles as $student) {
        expect($student->user->email)->toMatch('/^[A-Z]{2}[0-9]{6}@student\.talentsys$/D')
            ->toBe($student->matric_no.'@student.talentsys');
    }
    expect(Participation::all()->map->reviewStage()->unique()->values()->all())
        ->toEqualCanonicalizing(Participation::REVIEW_STAGES);
    expect(Achievement::awaitingCoordinatorReview()->where('requires_lecturer_review', false)->exists())->toBeTrue();

    $activity = Activity::where('activity_name', 'Campus Cybersecurity Challenge')->sole();
    $sample = $activity->participations()->where('coordinator_status', 'approved')->firstOrFail();
    Storage::disk('local')->assertExists($activity->paperwork_path);
    Storage::disk('local')->assertExists([$sample->certificate_path, ...$sample->eventPhotos()]);
    expect(Storage::disk('local')->get($sample->certificate_path))->toStartWith('%PDF');
    expect(getimagesizefromstring(Storage::disk('local')->get($sample->eventPhotos()[0]))['mime'])->toBe('image/png');
    expect(Storage::disk('local')->size($sample->eventPhotos()[0]))->toBeLessThanOrEqual(500 * 1024);
    expect(Achievement::where('title', 'like', '%Demo:%')->exists())->toBeFalse();
    $this->assertDatabaseCount('merits', 96);

    $student = User::where('email', 'DI240013@student.talentsys')->sole();
    $this->post(route('login'), ['email' => $student->email, 'password' => 'password', 'role' => UserRole::Student->value])
        ->assertRedirect(route('student.dashboard'));
    $this->assertAuthenticatedAs($student);
    $this->get(route('leaderboard'))->assertOk()->assertViewHas('programmes',
        fn ($programmes) => $programmes->sort()->values()->all() === collect(StudentProfile::PROGRAMMES)->sort()->values()->all());

    expect(fn () => $this->seed(DemoSeeder::class))->toThrow(RuntimeException::class, 'requires a clean, migrated database');
    $this->assertDatabaseCount('student_profiles', 96);
});

test('demo accounts publish an activity and take it through proof, approvals, merit, and roster export', function () {
    $itc = User::where('email', 'itcadmin@strms.test')->sole();
    $student = StudentProfile::where('matric_no', 'DI240013')->sole();
    $lecturer = User::where('email', 'zubaile@talentsys.fsktm')->sole();
    $coordinator = User::where('email', 'coordinator@strms.test')->sole();
    $start = today(Activity::TIMEZONE);
    $sample = $student->achievements()->firstOrFail();
    $pdf = Storage::disk('local')->get($sample->certificate);
    $photo = Storage::disk('local')->get($sample->eventPhotos()[0]);
    $initialScore = $student->getTotalScore();

    $this->actingAs($itc)->post(route('itc.activities.store'), [
        'activity_name' => 'Demo rehearsal workshop',
        'activity_type' => 'Workshop',
        'activity_level' => 'faculty',
        'activity_date' => $start->toDateString(),
        'activity_end_date' => $start->toDateString(),
        'registration_deadline' => $start->toDateString(),
        'organizer' => 'FSKTM',
        'location' => 'UTHM Parit Raja',
        'accompanying_id' => $lecturer->accompanyingLecturer->id,
        'category_id' => Category::where('official_code', 7)->value('id'),
        'gritt_outcome' => 'Global',
        'max_participants' => 20,
        'paperwork' => UploadedFile::fake()->createWithContent('paperwork.pdf', $pdf),
    ])->assertSessionHasNoErrors();

    $activity = Activity::where('activity_name', 'Demo rehearsal workshop')->sole();
    $this->actingAs($student->user)->post(route('student.participations.store', $activity))
        ->assertRedirect(route('student.participations.index'));
    $participation = $activity->participations()->sole();
    $this->travelTo($start->copy()->addDay());
    $this->put(route('student.participations.update', $participation), [
        'outcome' => 'gold',
        'certificate' => UploadedFile::fake()->createWithContent('certificate.pdf', $pdf),
        'event_photos' => [UploadedFile::fake()->createWithContent('event.png', $photo)],
    ])->assertSessionHasNoErrors()->assertRedirect(route('student.participations.show', $participation));

    $this->actingAs($lecturer)->get(route('lecturer.activities.participants', $activity))->assertOk()->assertSeeText($student->matric_no);
    $this->post(route('lecturer.verifications.verify', $participation))->assertRedirect(route('lecturer.verifications.index'));
    $this->actingAs($coordinator)->post(route('coordinator.participation-approvals.approve', $participation))
        ->assertRedirect(route('coordinator.participation-approvals.index'));

    expect($participation->fresh()->reviewStage())->toBe('Approved');
    $this->actingAs($student->user)->get(route('leaderboard'))->assertOk()
        ->assertViewHas('students', fn ($students) => (int) $students->firstWhere('id', $student->id)->total_score === $initialScore + 20);

    $export = $this->actingAs($itc)->get(route('itc.activities.registrations', [$activity, 'pdf']))
        ->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertDownload("students-who-joined-programme-{$activity->id}.pdf");
    expect($export->getContent())->toStartWith('%PDF');
});

test('a demo student corrects a rejected self-submission and earns merit on the original record', function () {
    $student = StudentProfile::where('matric_no', 'DI240018')->sole();
    $achievement = $student->achievements()->whereNull('participation_id')->where('status', 'rejected')->sole();
    $lecturer = $achievement->accompanyingLecturer->user;
    $coordinator = User::where('email', 'coordinator@strms.test')->sole();
    $count = $student->achievements()->count();
    $initialScore = $student->getTotalScore();
    $originalCertificate = $achievement->certificate;

    $this->actingAs($student->user)->get(route('achievements.edit', $achievement))->assertOk();
    $this->put(route('achievements.update', $achievement), [
        'title' => $achievement->title,
        'description' => 'Corrected certificate and programme details.',
        'level' => $achievement->level,
        'category_id' => $achievement->category_id,
        'accompanying_id' => $achievement->accompanying_id,
        'outcome' => 'silver',
        'certificate' => UploadedFile::fake()->createWithContent('replacement.pdf', Storage::disk('local')->get($originalCertificate)),
    ])->assertSessionHasNoErrors()->assertRedirect(route('achievements.index'));

    expect($achievement->fresh()->status)->toBe('pending')
        ->and($achievement->fresh()->lecturer_status)->toBe('pending')
        ->and($achievement->fresh()->rejection_reason)->toBeNull()
        ->and($achievement->fresh()->certificate)->not->toBe($originalCertificate);
    $this->actingAs($lecturer)->post(route('lecturer.achievement-verifications.verify', $achievement))
        ->assertRedirect(route('lecturer.achievement-verifications.index'));
    $this->actingAs($coordinator)->post(route('coordinator.achievements.approve', $achievement))->assertRedirect();

    expect($achievement->fresh()->status)->toBe('approved')
        ->and($student->achievements()->count())->toBe($count)
        ->and($student->getTotalScore())->toBe($initialScore + $achievement->fresh()->approvalScore());
});
