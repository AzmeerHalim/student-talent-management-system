<?php

use App\Models\AccompanyingLecturer;
use App\Models\Achievement;
use App\Models\Activity;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;

test('private evidence is available only to its owner and assigned review roles', function () {
    Storage::fake('local');
    Storage::fake('public');
    $student = StudentProfile::factory()->create();
    $lecturer = AccompanyingLecturer::factory()->for(User::factory()->lecturer())->create();
    $otherLecturer = AccompanyingLecturer::factory()->for(User::factory()->lecturer())->create();
    $activity = Activity::factory()->create(['accompanying_id' => $otherLecturer->id]);
    $certificate = 'certificates/review.pdf';
    $photo = 'event_photos/legacy.png';
    Storage::disk('local')->put($certificate, '%PDF-1.4 sample');
    $image = studentProofPhoto();
    Storage::disk('local')->put($photo, file_get_contents($image->getPathname()));

    $participation = $activity->participations()->create([
        'student_id' => $student->id,
        'accompanying_id' => $lecturer->id,
        'certificate_path' => $certificate,
        'event_photo_path' => $photo,
    ]);
    $achievement = Achievement::factory()->create([
        'student_id' => $student->id,
        'accompanying_id' => $lecturer->id,
        'requires_lecturer_review' => true,
        'certificate' => $certificate,
        'event_photo_paths' => [$photo],
    ]);
    $outsiders = [User::factory()->student()->create(), $otherLecturer->user, User::factory()->itcAdmin()->create()];
    $reviewers = [$student->user, $lecturer->user, User::factory()->coordinator()->create()];

    foreach ([$participation, $achievement] as $record) {
        $this->app['auth']->forgetGuards();
        $this->get($record->evidenceUrl('certificate'))->assertRedirect(route('login'));
        foreach ($outsiders as $user) {
            $this->actingAs($user)->get($record->evidenceUrl('certificate'))->assertForbidden();
            $this->get($record->evidenceUrl(1))->assertForbidden();
        }
        foreach ($reviewers as $user) {
            $this->actingAs($user)->get($record->evidenceUrl('certificate'))->assertOk()
                ->assertHeader('Content-Type', 'application/pdf')
                ->assertHeader('Cache-Control', 'no-store, private')
                ->assertHeader('X-Content-Type-Options', 'nosniff')
                ->assertStreamedContent('%PDF-1.4 sample');
            $this->get($record->evidenceUrl(1))->assertOk()->assertHeader('Content-Type', 'image/png');
            $this->get($record->evidenceUrl(2))->assertNotFound();
        }
    }

    $participation->update(['accompanying_id' => $otherLecturer->id]);
    $this->actingAs($lecturer->user)->get($participation->evidenceUrl(1))->assertForbidden();
    $this->actingAs($otherLecturer->user)->get($participation->evidenceUrl(1))->assertOk();
    $otherLecturer->update(['is_active' => false]);
    $this->actingAs($otherLecturer->user->fresh())->get($participation->evidenceUrl(1))->assertForbidden();

    $achievement->update(['requires_lecturer_review' => false]);
    $this->actingAs($lecturer->user)->get($achievement->evidenceUrl(1))->assertForbidden();
    Storage::disk('public')->assertMissing([$certificate, $photo]);
});

test('legacy evidence migration verifies a copy before retiring the public files and is safe to repeat', function () {
    $public = Storage::fake('public');
    $private = Storage::fake('local');
    $public->put('certificates/legacy.pdf', '%PDF-1.4 original');
    $public->put('event_photos/legacy.png', 'legacy photo');
    $public->put('other/example.txt', 'unrelated file');
    $this->artisan('evidence:privatize --check')->assertFailed();
    $this->artisan('evidence:privatize')->assertSuccessful();
    $this->artisan('evidence:privatize --check')->assertSuccessful();
    $this->artisan('evidence:privatize')->assertSuccessful();

    expect($private->get('certificates/legacy.pdf'))->toBe('%PDF-1.4 original');
    expect($private->get('event_photos/legacy.png'))->toBe('legacy photo');
    $public->assertMissing(['certificates/legacy.pdf', 'event_photos/legacy.png']);
    $public->assertExists('other/example.txt');
});

test('the evidence migration preserves both copies when an existing private file differs', function () {
    $public = Storage::fake('public');
    $private = Storage::fake('local');
    $path = 'certificates/legacy.pdf';
    $public->put($path, '%PDF-1.4 original');
    $private->put($path, '%PDF-1.4 existing');

    expect(fn () => Artisan::call('evidence:privatize'))
        ->toThrow(RuntimeException::class, 'Could not retire public evidence file');
    expect($public->get($path))->toBe('%PDF-1.4 original');
    expect($private->get($path))->toBe('%PDF-1.4 existing');
});
