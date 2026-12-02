<?php

use App\Models\Achievement;
use App\Models\Leaderboard;
use App\Models\Merit;
use App\Models\StudentProfile;
use App\Models\User;

test('dashboard ranks approved points above zero scores and stale cached positions', function () {
    $students = collect(['Zero Points', 'Lower Scorer', 'Middle Scorer', 'Student Demo', 'Fourth Scorer', 'Fifth Scorer', 'Sixth Scorer'])
        ->map(fn ($name) => StudentProfile::factory()->create([
            'user_id' => User::factory()->student()->create(['name' => $name])->id,
        ]));

    foreach ([0, 10, 30, 60, 8, 5, 2] as $index => $score) {
        if ($score > 0) {
            Achievement::factory()->create([
                'student_id' => $students[$index]->id,
                'status' => 'approved',
                'lecturer_status' => 'verified',
                'coordinator_status' => 'approved',
                'score' => $score,
            ]);
        }
    }

    // Simulate stale snapshots, including unranked rows with null positions.
    foreach ($students as $index => $student) {
        Leaderboard::updateOrCreate(['student_id' => $student->id], [
            'total_points' => 0,
            'position' => $index === 0 ? null : $index + 1,
        ]);
    }
    Merit::where('student_id', $students[3]->id)->update(['total_score' => 999, 'ranking' => 4]);

    $response = $this->actingAs($students[3]->user)->get(route('student.dashboard'))->assertOk();
    $response->assertDontSee('Your Current Talent Tier');
    $response->assertSeeInOrder(['60', 'Total Merit Points', '#1', 'Faculty Rank']);
    $response->assertSeeInOrder(['FSKTM Leaderboard Podium', 'Student Demo', '60 pts', 'Middle Scorer', '30 pts', 'Lower Scorer', '10 pts', 'Fourth Scorer', '8 pts', 'Fifth Scorer', '5 pts']);
    $response->assertDontSee('Zero Points');
    $response->assertDontSee('Sixth Scorer');

    // A student's faculty rank must also work outside the five-person preview.
    $this->actingAs($students[6]->user)->get(route('student.dashboard'))
        ->assertOk()->assertSeeInOrder(['#6', 'Faculty Rank']);
});

test('dashboard excludes pending and rejected scores from rankings', function () {
    $student = StudentProfile::factory()->create();
    foreach (['pending', 'rejected'] as $status) {
        Achievement::factory()->create([
            'student_id' => $student->id,
            'status' => $status,
            'score' => 500,
        ]);
    }

    $this->actingAs($student->user)->get(route('student.dashboard'))
        ->assertOk()
        ->assertSeeInOrder(['0', 'Total Merit Points', '#-', 'Faculty Rank'])
        ->assertSee('Rankings will appear once achievements are approved.');
});

test('dashboard orders equal scores consistently by student profile id', function () {
    $first = StudentProfile::factory()->create([
        'user_id' => User::factory()->student()->create(['name' => 'First Tied Student'])->id,
    ]);
    $second = StudentProfile::factory()->create([
        'user_id' => User::factory()->student()->create(['name' => 'Second Tied Student'])->id,
    ]);

    foreach ([$second, $first] as $student) {
        Achievement::factory()->approved()->create(['student_id' => $student->id, 'score' => 20]);
    }

    $this->actingAs($second->user)->get(route('student.dashboard'))
        ->assertOk()
        ->assertSeeInOrder(['#2', 'Faculty Rank'])
        ->assertSeeInOrder(['FSKTM Leaderboard Podium', 'First Tied Student', 'Second Tied Student']);
});
