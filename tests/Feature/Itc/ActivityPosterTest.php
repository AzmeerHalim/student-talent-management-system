<?php

use App\Models\AccompanyingLecturer;
use App\Models\Activity;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('ITC can manage a poster that students can open from Activity Details', function () {
    $start = today(Activity::TIMEZONE)->addWeek()->toDateString();
    $lecturer = AccompanyingLecturer::factory()->for(User::factory()->lecturer())->create();
    $itc = User::factory()->itcAdmin()->create();
    $student = StudentProfile::factory()->create()->user;
    $fields = [
        'activity_name' => 'Poster Workshop',
        'activity_type' => 'Workshop',
        'activity_level' => 'faculty',
        'activity_date' => $start,
        'organizer' => 'FSKTM',
        'accompanying_id' => $lecturer->id,
        'is_open' => true,
    ] + programmePublicationFields($start);

    $this->actingAs($itc)->get(route('itc.activities.create'))->assertOk()->assertSee('name="poster"', false);
    $this->post(route('itc.activities.store'), $fields + ['poster' => $fields['paperwork']])->assertSessionHasErrors('poster');
    $this->post(route('itc.activities.store'), $fields + ['poster' => studentProofPhoto('large.png')->size(2049)])->assertSessionHasErrors('poster');
    $this->post(route('itc.activities.store'), $fields + ['poster' => studentProofPhoto('poster.png')])->assertSessionHasNoErrors();

    $activity = Activity::where('activity_name', $fields['activity_name'])->sole();
    $posterUrl = route('activities.poster', $activity);
    $initialPoster = $activity->poster_path;
    $paperwork = $activity->paperwork_path;
    Storage::disk('local')->assertExists([$initialPoster, $paperwork]);
    $this->get(route('itc.activities.edit', $activity))->assertOk()->assertSee($posterUrl);
    $this->get(route('itc.activities.create', ['copy_from' => $activity->id]))->assertOk()->assertDontSee($posterUrl);

    $this->actingAs($student)->get(route('student.activities.show', $activity))
        ->assertOk()->assertSee($posterUrl)->assertSeeText('Open full-size poster')->assertDontSee($paperwork);
    $this->get($posterUrl)->assertOk()
        ->assertHeader('Content-Type', 'image/png')
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertContent(Storage::disk('local')->get($initialPoster));
    $this->get(route('activities.paperwork', $activity))->assertForbidden();
    $this->actingAs($lecturer->user)->get($posterUrl)->assertForbidden();

    $update = route('itc.activities.update', $activity);
    unset($fields['paperwork']);
    $this->actingAs($itc)->put($update, $fields)->assertSessionHasNoErrors();
    expect($activity->fresh()->poster_path)->toBe($initialPoster);
    $this->put($update, $fields + ['poster' => studentProofPhoto('replacement.png')])->assertSessionHasNoErrors();
    $replacement = $activity->fresh()->poster_path;
    expect($replacement)->not->toBe($initialPoster);
    Storage::disk('local')->assertMissing($initialPoster);
    Storage::disk('local')->assertExists([$replacement, $paperwork]);

    $this->put($update, $fields + ['remove_poster' => '1'])->assertSessionHasNoErrors();
    expect($activity->fresh()->poster_path)->toBeNull();
    Storage::disk('local')->assertMissing($replacement);
    $this->get($posterUrl)->assertNotFound();
    $this->actingAs($student)->get(route('student.activities.show', $activity))->assertOk()->assertDontSee($posterUrl);

    $this->actingAs($itc)->put($update, $fields + ['poster' => studentProofPhoto('final.png')])->assertSessionHasNoErrors();
    $lastPoster = $activity->fresh()->poster_path;
    $this->delete(route('itc.activities.destroy', $activity))->assertRedirect(route('itc.activities.index'));
    Storage::disk('local')->assertMissing([$lastPoster, $paperwork]);
});

test('a rejected activity save removes both staged uploads', function () {
    Storage::fake('local');
    $lecturer = AccompanyingLecturer::factory()->for(User::factory()->lecturer())->create();
    $this->actingAs(User::factory()->itcAdmin()->create())->post(route('itc.activities.store'), [
        'activity_name' => 'Incomplete activity',
        'activity_type' => 'Workshop',
        'activity_level' => 'faculty',
        'activity_date' => today(Activity::TIMEZONE)->addWeek()->toDateString(),
        'organizer' => 'FSKTM',
        'accompanying_id' => $lecturer->id,
        'paperwork' => UploadedFile::fake()->createWithContent('paperwork.pdf', '%PDF-1.4 approved'),
        'poster' => studentProofPhoto('poster.png'),
    ])->assertSessionHasErrors('location');

    expect(Storage::disk('local')->allFiles())->toBeEmpty();
});
