<?php

use App\Models\AccompanyingLecturer;
use App\Models\Achievement;
use App\Models\Activity;
use App\Models\Category;
use App\Models\Participation;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    $this->student = User::factory()->student()->create();
    $profile = StudentProfile::factory()->for($this->student)->create();
    $this->lecturer = User::factory()->lecturer()->create();
    $lecturerProfile = AccompanyingLecturer::factory()->for($this->lecturer)->create();
    $this->coordinator = User::factory()->coordinator()->create();
    $activity = Activity::factory()->create([
        'category_id' => Category::where('official_code', 1)->value('id'),
        'activity_date' => today(Activity::TIMEZONE)->subDays(2),
        'activity_level' => 'faculty',
        'accompanying_id' => $lecturerProfile->id,
    ]);
    $this->participation = $activity->participations()->create([
        'student_id' => $profile->id,
        'accompanying_id' => $lecturerProfile->id,
    ]);
    $this->achievementFields = [
        'title' => 'Programme achievement with evidence',
        'level' => 'faculty',
        'outcome' => 'gold',
        'category_id' => $activity->category_id,
        'accompanying_id' => 'none',
        'programme_contact_phone' => '+60 12-345 6789',
    ];
});

test('participation proof can be reviewed and credited with the certificate and every photo', function () {
    $participation = $this->participation;
    $update = route('student.participations.update', $participation);
    $this->actingAs($this->student)->put($update, [
        'certificate' => UploadedFile::fake()->createWithContent('certificate.pdf', '%PDF-1.4 proof'),
        'event_photos' => [studentProofPhoto(), studentProofPhoto('presentation.png')],
    ])->assertSessionHasNoErrors()->assertRedirect(route('student.participations.show', $participation));

    $paths = $participation->fresh()->eventPhotos();
    expect($paths)->toHaveCount(2);
    Storage::disk('local')->assertExists($paths);

    $this->actingAs($this->lecturer);
    foreach (['lecturer.verifications.index', 'lecturer.verifications.show'] as $route) {
        $this->get(route($route, $route === 'lecturer.verifications.show' ? $participation : []))
            ->assertOk()->assertSee($participation->evidenceUrl(1))->assertSee($participation->evidenceUrl(2));
    }
    $this->get(route('lecturer.activities.participants', $participation->activity))->assertOk()->assertViewHas('submitted', 1);
    $this->post(route('lecturer.verifications.verify', $participation))->assertSessionHasNoErrors()->assertRedirect();

    $this->actingAs($this->coordinator);
    $this->get(route('coordinator.participation-approvals.show', $participation))->assertOk()
        ->assertSee($participation->evidenceUrl(1))->assertSee($participation->evidenceUrl(2));
    $this->post(route('coordinator.participation-approvals.approve', $participation))->assertSessionHasNoErrors()->assertRedirect();

    $achievement = Achievement::where('participation_id', $participation->id)->firstOrFail();
    expect($achievement->eventPhotos())->toBe($paths)
        ->and($achievement->certificate)->toBe($participation->fresh()->certificate_path)
        ->and($achievement->status)->toBe('approved');
    expect(Storage::disk('local')->allFiles('event_photos'))->toHaveCount(2);
    $this->actingAs($this->student)->get(route('achievements.show', $achievement))->assertOk()
        ->assertSee($achievement->evidenceUrl(1))->assertSee($achievement->evidenceUrl(2));
});

test('a self-submission with both kinds of proof enters the selected review route', function (bool $accompanied) {
    $fields = $this->achievementFields;
    if ($accompanied) {
        $fields['accompanying_id'] = $this->lecturer->accompanyingLecturer->id;
    }
    $this->actingAs($this->student)->post(route('achievements.store'), [
        ...$fields,
        'certificate' => UploadedFile::fake()->createWithContent('certificate.pdf', '%PDF-1.4 proof'),
        'event_photos' => [studentProofPhoto(), studentProofPhoto('awards.png')],
    ])->assertSessionHasNoErrors()->assertRedirect(route('achievements.index'));

    $achievement = Achievement::where('title', $fields['title'])->firstOrFail();
    expect($achievement->eventPhotos())->toHaveCount(2)
        ->and($achievement->certificate)->toEndWith('.pdf')
        ->and($achievement->programme_contact_phone)->toBe($accompanied ? null : $fields['programme_contact_phone']);
    $reviewer = $accompanied ? $this->lecturer : $this->coordinator;
    $queue = $accompanied ? 'lecturer.achievement-verifications.index' : 'coordinator.approvals';
    $this->actingAs($reviewer)->get(route($queue))->assertOk()->assertSee($achievement->evidenceUrl(2));
    if (! $accompanied) {
        $this->actingAs($this->student)->put(route('achievements.update', $achievement), [
            ...$fields,
            'accompanying_id' => $this->lecturer->accompanyingLecturer->id,
        ])->assertSessionHasNoErrors();
        expect($achievement->fresh()->programme_contact_phone)->toBeNull();
    }
})->with(['with an accompanying lecturer' => true, 'direct to Coordinator' => false]);

test('both student proof forms enforce photo and certificate rules', function (string $form) {
    $this->actingAs($this->student);
    $page = $form === 'achievement'
        ? route('achievements.create')
        : route('student.participations.edit', $this->participation);
    $html = $this->get($page)->assertOk()
        ->assertSeeText('A PDF certificate and at least one event photo are required.')
        ->assertSeeText('One PDF up to 2 MB.')->getContent();
    foreach (['proof-certificate', 'proof-event-photos'] as $id) {
        $this->assertMatchesRegularExpression('/<input id="'.$id.'"[^>]*\brequired\b/', $html);
    }

    $send = fn (array $files) => $form === 'achievement'
        ? $this->post(route('achievements.store'), [...$this->achievementFields, ...$files])
        : $this->put(route('student.participations.update', $this->participation), $files);

    $pdf = fn () => UploadedFile::fake()->createWithContent('certificate.pdf', '%PDF-1.4 sample');
    $send([])->assertSessionHasErrors(['certificate', 'event_photos']);
    $send(['event_photos' => [studentProofPhoto()]])->assertSessionHasErrors('certificate');
    $send(['certificate' => $pdf()])->assertSessionHasErrors('event_photos');
    $send(['event_photos' => array_map(fn () => studentProofPhoto(), range(1, 6))])->assertSessionHasErrors('event_photos');
    $send(['event_photos' => [studentProofPhoto()->size(501)]])->assertSessionHasErrors('event_photos.0');
    $send(['event_photos' => [UploadedFile::fake()->createWithContent('invalid.png', 'invalid image')]])->assertSessionHasErrors('event_photos.0');
    $send(['certificate' => studentProofPhoto()])->assertSessionHasErrors('certificate');
    $send(['certificate' => $pdf()->size(2049), 'event_photos' => [studentProofPhoto()]])->assertSessionHasErrors('certificate');
    expect(Storage::disk('local')->allFiles())->toBeEmpty();

    $send([
        'certificate' => $pdf()->size(2048),
        'event_photos' => [],
        'event_photo' => studentProofPhoto()->size(500),
    ])->assertSessionHasNoErrors();
    expect(Storage::disk('local')->allFiles('event_photos'))->toHaveCount(1);
})->with(['achievement', 'participation']);

test('legacy proof remains viewable and edits require a PDF in place of an image certificate', function () {
    $participation = $this->participation;
    $participation->update([
        'event_photo_path' => 'event_photos/original.jpg',
        'certificate_path' => 'certificates/legacy.jpg',
        'lecturer_status' => 'verified',
    ]);
    $previous = [$participation->event_photo_path, $participation->certificate_path];
    foreach ($previous as $path) {
        Storage::disk('local')->put($path, 'old evidence');
    }
    $this->actingAs($this->student)->get(route('student.participations.edit', $participation))
        ->assertOk()->assertSee($participation->evidenceUrl(1))->assertSee($participation->evidenceUrl('certificate'));

    $update = route('student.participations.update', $participation);
    $this->put($update, ['event_photos' => [studentProofPhoto()]])->assertSessionHasErrors('certificate');
    $replacement = [
        'certificate' => UploadedFile::fake()->createWithContent('certificate.pdf', '%PDF-1.4 updated'),
        'event_photos' => [studentProofPhoto(), studentProofPhoto()],
    ];
    Event::listen('eloquent.saving: '.Participation::class, fn () => throw new RuntimeException('Simulated save failure'));
    $this->put($update, $replacement)->assertServerError();
    Event::forget('eloquent.saving: '.Participation::class);
    Storage::disk('local')->assertExists($previous);
    expect(Storage::disk('local')->allFiles())->toHaveCount(2);
    expect($participation->fresh()->eventPhotos())->toBe([$previous[0]]);

    $this->put($update, $replacement)->assertSessionHasNoErrors();
    $participation->refresh();
    expect($participation->eventPhotos())->toHaveCount(2)
        ->and($participation->event_photo_path)->toBeNull()
        ->and($participation->lecturer_status)->toBe('pending');
    Storage::disk('local')->assertMissing($previous);
    Storage::disk('local')->assertExists([$participation->certificate_path, ...$participation->eventPhotos()]);

    $itc = User::factory()->itcAdmin()->create();
    $this->actingAs($itc)->get(route('itc.activities.show', [
        'activity' => $participation->activity,
        'stage' => 'Awaiting Lecturer',
    ]))->assertOk()->assertViewHas('stageCounts', fn ($counts) => $counts->get('Awaiting Lecturer') === 1)
        ->assertViewHas('participations', fn ($rows) => $rows->total() === 1);
});

test('deleting a pending self-submission clears all its photos', function () {
    $this->actingAs($this->student)->post(route('achievements.store'), [
        ...$this->achievementFields,
        'certificate' => UploadedFile::fake()->createWithContent('certificate.pdf', '%PDF-1.4 proof'),
        'event_photos' => [studentProofPhoto(), studentProofPhoto()],
    ])->assertSessionHasNoErrors();
    $achievement = Achievement::where('title', $this->achievementFields['title'])->firstOrFail();

    $this->delete(route('achievements.destroy', $achievement))->assertRedirect();
    Storage::disk('local')->assertMissing([$achievement->certificate, ...$achievement->eventPhotos()]);
});
