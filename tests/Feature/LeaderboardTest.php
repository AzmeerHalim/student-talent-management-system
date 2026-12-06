<?php

use App\Http\Middleware\SetLocale;
use App\Models\Achievement;
use App\Models\Category;
use App\Models\StudentProfile;
use App\Models\User;

test('the leaderboard combines course and category filters for ranks and points', function () {
    $course = StudentProfile::PROGRAMMES['BIP'];
    $viewer = StudentProfile::factory()->create(['programme' => 'BIP']);
    $classmate = StudentProfile::factory()->create(['programme' => $course]);
    $otherStudent = StudentProfile::factory()->create(['programme' => 'BIT']);
    $category = Category::where('official_code', 1)->sole();
    $otherCategory = Category::where('official_code', 2)->sole();

    foreach ([
        [$viewer, $category, 10],
        [$viewer, $otherCategory, 30],
        [$classmate, $category, 20],
        [$otherStudent, $category, 50],
    ] as [$student, $area, $points]) {
        Achievement::factory()->approved()->create([
            'student_id' => $student->id,
            'category_id' => $area->id,
            'score' => $points,
        ]);
    }

    $url = route('leaderboard', ['programme' => $course, 'category_id' => $category->id]);
    $this->actingAs($viewer->user)->get($url)
        ->assertOk()
        ->assertViewHas('programmes', fn ($courses) => $courses->all() === [$course, StudentProfile::PROGRAMMES['BIT']])
        ->assertViewHas('students', fn ($students) => $students->modelKeys() === [$classmate->id, $viewer->id]
            && $students->pluck('total_score')->map(fn ($points) => (int) $points)->all() === [20, 10])
        ->assertSeeText('Complete Rankings')
        ->assertSee('class="bg-violet-50"', false)
        ->assertSeeText('You')
        ->assertDontSee('leaderboard-stage', false)
        ->assertDontSeeText('Your Position')
        ->assertDontSeeText($otherStudent->user->name);

    $this->get(route('leaderboard', ['programme' => 'BIP']))
        ->assertViewHas('students', fn ($students) => $students->modelKeys() === [$viewer->id, $classmate->id]);

    $this->get(route('leaderboard', ['programme' => 'BIT']))
        ->assertViewHas('students', fn ($students) => $students->modelKeys() === [$otherStudent->id])
        ->assertDontSee('leaderboard-stage', false);

    $this->get(route('leaderboard'))
        ->assertSee('leaderboard-stage', false)
        ->assertSeeTextInOrder(['1st Place', '2nd Place', '3rd Place']);

    $this->withCookie(SetLocale::COOKIE, 'ms')->get($url)
        ->assertOk()
        ->assertSeeText('Program Pengajian')
        ->assertSee('<option value="'.$course.'" selected>', false)
        ->assertSee('<option value="'.$category->id.'" selected>', false);
});

test('an empty leaderboard shows the rankings empty state', function () {
    $this->actingAs(User::factory()->lecturer()->create())->get(route('leaderboard'))
        ->assertOk()
        ->assertSeeText('No students found matching your criteria.')
        ->assertDontSee('leaderboard-stage', false);
});
