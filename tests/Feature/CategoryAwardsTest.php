<?php

use App\Http\Middleware\SetLocale;
use App\Models\Achievement;
use App\Models\Category;
use App\Models\CategoryAwardDecision;
use App\Models\Notification;
use App\Models\StudentAward;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;

beforeEach(function () {
    $this->coordinator = User::factory()->coordinator()->create();
    $this->category = Category::where('official_code', 1)->sole();
    $this->selection = [
        'category_id' => $this->category->id,
        'start_date' => '2026-02-01',
        'end_date' => '2026-03-01',
    ];
    $this->previewUrl = route('coordinator.awards.categories.index', $this->selection);
    $this->storeUrl = route('coordinator.awards.categories.store');
});

function categoryAwardAchievement(StudentProfile $student, Category $category, array $attributes = []): Achievement
{
    return Achievement::factory()->approved()->create([
        'student_id' => $student->id,
        'category_id' => $category->id,
        'level' => 'faculty',
        'outcome' => null,
        'score' => 10,
        'date_achieved' => '2026-02-15',
        ...$attributes,
    ]);
}

test('the category preview uses stored merit and breaks a tie at the highest medal level', function () {
    [$national, $international, $lowerMerit] = StudentProfile::factory()->count(3)->create();
    categoryAwardAchievement($national, $this->category, ['level' => 'national', 'outcome' => 'gold', 'score' => 35, 'date_achieved' => '2026-02-01']);
    categoryAwardAchievement($national, $this->category, ['score' => 5]);
    categoryAwardAchievement($international, $this->category, ['level' => 'international', 'outcome' => 'silver', 'score' => 40, 'date_achieved' => '2026-03-01']);
    categoryAwardAchievement($lowerMerit, $this->category, ['level' => 'international', 'outcome' => 'gold', 'score' => 39]);

    $preview = $this->actingAs($this->coordinator)->get($this->previewUrl)
        ->assertOk()
        ->assertSeeText('The merit tie was broken by the Silver medal count at International level.')
        ->assertSeeTextInOrder([$international->user->name, $national->user->name])
        ->assertDontSeeText($lowerMerit->user->name)
        ->viewData('preview');

    expect($preview['winner_ids'])->toBe([$international->id]);

    $this->post($this->storeUrl, [...$this->selection, 'preview_token' => $preview['token']])
        ->assertRedirect($this->previewUrl);
    $this->assertDatabaseHas('student_awards', ['student_id' => $international->id]);
    $this->assertDatabaseCount('student_awards', 1);
});

test('the preview excludes inactive students, zero merit and records outside the category or session', function () {
    [$candidate, $outside, $undated, $otherArea, $zero] = StudentProfile::factory()->count(5)->create();
    $inactive = StudentProfile::factory()->create(['student_status' => 'inactive']);
    $custom = Category::factory()->create(['lampiran_h_category_id' => $this->category->id]);
    categoryAwardAchievement($candidate, $this->category);
    categoryAwardAchievement($candidate, $this->category, ['status' => 'pending', 'score' => 100]);
    categoryAwardAchievement($candidate, $this->category, ['status' => 'rejected', 'score' => 100]);
    categoryAwardAchievement($outside, $this->category, ['date_achieved' => '2026-01-31', 'score' => 100]);
    categoryAwardAchievement($outside, $this->category, ['date_achieved' => '2026-03-02', 'score' => 100]);
    categoryAwardAchievement($undated, $this->category, ['date_achieved' => null, 'score' => 100]);
    categoryAwardAchievement($otherArea, $custom, ['score' => 100]);
    categoryAwardAchievement($zero, $this->category, ['score' => 0]);
    categoryAwardAchievement($inactive, $this->category, ['score' => 100]);

    $preview = $this->actingAs($this->coordinator)->get($this->previewUrl)
        ->assertOk()
        ->assertSeeText('Approved records without an achievement date were excluded (1).')
        ->viewData('preview');

    expect($preview['winner_ids'])->toBe([$candidate->id])
        ->and($preview['leaders'][0]['points'])->toBe(10);

    $this->get(route('coordinator.awards.categories.index', [...$this->selection, 'category_id' => $custom->id]))
        ->assertOk()
        ->assertViewHas('preview', fn ($preview) => $preview['winner_ids'] === [$otherArea->id]);

    $empty = Category::where('official_code', 2)->sole();
    $this->get(route('coordinator.awards.categories.index', [...$this->selection, 'category_id' => $empty->id]))
        ->assertOk()
        ->assertSeeText('No eligible students earned merit in this category during the selected session.')
        ->assertDontSeeText('Confirm category awards');
});

test('joint awards are published and notified once with a retained decision snapshot and both languages', function () {
    [$first, $second, $third] = StudentProfile::factory()->count(3)->create();
    foreach ([$first, $second] as $winner) {
        categoryAwardAchievement($winner, $this->category, ['outcome' => 'silver', 'score' => 15]);
    }
    categoryAwardAchievement($third, $this->category, ['outcome' => 'bronze', 'score' => 15]);

    $preview = $this->actingAs($this->coordinator)->withCookie(SetLocale::COOKIE, 'ms')->get($this->previewUrl)
        ->assertOk()
        ->assertSeeText('Anugerah Kategori')
        ->assertSeeText('Pemenang bersama')
        ->assertSeeText('Keputusan seri ditentukan oleh bilangan pingat Perak di peringkat Fakulti.')
        ->viewData('preview');
    $confirmation = [...$this->selection, 'preview_token' => $preview['token']];

    $this->post($this->storeUrl, $confirmation)->assertRedirect($this->previewUrl);
    $this->actingAs(User::factory()->coordinator()->create())->post($this->storeUrl, $confirmation)
        ->assertRedirect($this->previewUrl);

    $decision = CategoryAwardDecision::sole();
    expect($decision->points)->toEqual(15)
        ->and($decision->medals['faculty']['silver'])->toBe(1)
        ->and($decision->recipient_count)->toEqual(2)
        ->and($decision->confirmed_by)->toEqual($this->coordinator->id)
        ->and($decision->awards()->orderBy('student_id')->pluck('student_id')->all())->toBe([$first->id, $second->id]);
    expect(Notification::where('type', 'student_award')->orderBy('user_id')->pluck('user_id')->all())
        ->toBe([$first->user_id, $second->user_id]);
    $this->assertDatabaseCount('student_awards', 2);

    $this->get($this->previewUrl)->assertSeeText('Penerima disahkan')->assertDontSeeText('Sahkan anugerah kategori');
    $this->actingAs($first->user)->get(route('student.awards.index'))
        ->assertOk()->assertSeeText('Anugerah Kecemerlangan Kategori')->assertSeeText('Kebudayaan')
        ->assertSeeText('15 mata merit')->assertSeeText('Pemenang bersama');
    $this->get(route('student.notifications.index'))
        ->assertOk()->assertSeeText('Anda menerima Anugerah Kecemerlangan Kategori.');
    $this->withCookie(SetLocale::COOKIE, 'en')->get(route('student.awards.index'))
        ->assertOk()->assertSeeText('Category Excellence Award')->assertSeeText('Culture')->assertSeeText('Joint winner');
    $this->actingAs($third->user)->get(route('student.awards.index'))->assertDontSeeText('Category Excellence Award');

    expect(fn () => $decision->replicate()->save())
        ->toThrow(UniqueConstraintViolationException::class);
});

test('a stale preview cannot be confirmed and the latest results are available for review', function () {
    [$first, $second] = StudentProfile::factory()->count(2)->create();
    categoryAwardAchievement($first, $this->category);

    $preview = $this->actingAs($this->coordinator)->get($this->previewUrl)->assertOk()->viewData('preview');
    categoryAwardAchievement($second, $this->category, ['score' => 20]);

    $this->post($this->storeUrl, [...$this->selection, 'preview_token' => $preview['token']])
        ->assertRedirect($this->previewUrl)
        ->assertSessionHasErrors('preview_token');
    $this->assertDatabaseCount('category_award_decisions', 0);
    $this->assertDatabaseCount('student_awards', 0);
    $this->assertDatabaseCount('notifications', 0);

    $this->get($this->previewUrl)->assertSeeText('The results changed. Review the latest preview before confirming.')
        ->assertViewHas('preview', fn ($preview) => $preview['winner_ids'] === [$second->id]);
});

test('category awards require coordinator access, a selectable category, and ordered session dates', function () {
    $viewer = StudentProfile::factory()->create();
    $this->actingAs($viewer->user)->get($this->previewUrl)->assertForbidden();
    $this->post($this->storeUrl, $this->selection)->assertForbidden();

    $retired = Category::factory()->create();
    $this->actingAs($this->coordinator)->post($this->storeUrl, [...$this->selection, 'category_id' => $retired->id])
        ->assertSessionHasErrors('category_id');
    $this->post($this->storeUrl, [...$this->selection, 'start_date' => '2026-03-02'])
        ->assertSessionHasErrors('end_date');
    $this->post($this->storeUrl, $this->selection)->assertSessionHasErrors('preview_token');
    expect(StudentAward::count())->toBe(0);
});
