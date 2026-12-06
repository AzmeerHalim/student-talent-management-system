<?php

use App\Models\Achievement;
use App\Models\Activity;
use App\Models\Leaderboard;
use App\Models\Merit;
use App\Models\Participation;
use App\Models\StudentProfile;
use App\Models\User;

test('dashboard previews the next four activities with registration states', function () {
    $student = StudentProfile::factory()->create();
    $otherStudent = StudentProfile::factory()->create();
    $activities = Activity::factory()->state(['registration_deadline' => null]);

    $later = $activities->create(['activity_name' => 'Later campus event', 'activity_date' => today(Activity::TIMEZONE)->addDays(5)]);
    $joined = $activities->create(['activity_name' => 'Student workshop', 'activity_date' => today(Activity::TIMEZONE)->addDay()]);
    $today = $activities->create([
        'activity_name' => 'Campus meet today',
        'activity_date' => today(Activity::TIMEZONE),
        'registration_deadline' => today(Activity::TIMEZONE),
        'location' => 'Faculty Hall',
    ]);
    $full = $activities->create(['activity_name' => 'Capacity workshop', 'activity_date' => today(Activity::TIMEZONE)->addDays(2), 'max_participants' => 1]);
    $fourth = $activities->create([
        'activity_name' => 'Faculty exhibition',
        'activity_date' => today(Activity::TIMEZONE)->addDays(2),
        'registration_deadline' => today(Activity::TIMEZONE)->addDay(),
    ]);

    $activities->create(['activity_name' => 'Past campus event', 'activity_date' => today(Activity::TIMEZONE)->subDay()]);
    $activities->create(['activity_name' => 'Closed campus event', 'activity_date' => today(Activity::TIMEZONE), 'is_open' => false]);
    $activities->create(['activity_name' => 'Expired deadline event', 'activity_date' => today(Activity::TIMEZONE), 'registration_deadline' => today(Activity::TIMEZONE)->subDay()]);

    Participation::create(['student_id' => $student->id, 'activity_id' => $joined->id]);
    Participation::create(['student_id' => $otherStudent->id, 'activity_id' => $full->id]);

    $this->actingAs($student->user)->get(route('student.dashboard'))
        ->assertOk()
        ->assertSeeInOrder(['Upcoming Activities', 'View all activities', $today->activity_name, 'Faculty Hall', 'Registration closes today', $joined->activity_name, '>Joined<', $full->activity_name, '>Full<', $fourth->activity_name, 'Register by '.today(Activity::TIMEZONE)->addDay()->format('j M Y')], false)
        ->assertSee('aria-labelledby="upcoming-activity-'.$today->id.'-name"', false)
        ->assertSee(route('student.activities.show', $today))
        ->assertSee(route('student.activities.index'))
        ->assertSee('aria-controls="student-sidebar-navigation student-sidebar-footer"', false)
        ->assertDontSee('href="#upcoming-activities"', false)
        ->assertDontSee($later->activity_name)
        ->assertDontSee('Past campus event')
        ->assertDontSee('Closed campus event')
        ->assertDontSee('Expired deadline event');

    $this->get(route('student.activities.index'))
        ->assertOk()
        ->assertSee($later->activity_name);
});

test('the full activities list filters eligible events by level and type', function () {
    $student = StudentProfile::factory()->create();
    $activities = Activity::factory()->state(['activity_date' => today(Activity::TIMEZONE)->addDay(), 'registration_deadline' => null]);
    $activities->create(['activity_name' => 'National Skills Workshop', 'activity_level' => 'national', 'activity_type' => 'Workshop']);
    $activities->create(['activity_name' => 'Faculty Skills Workshop', 'activity_level' => 'faculty', 'activity_type' => 'Workshop']);
    $activities->create(['activity_name' => 'National Skills Seminar', 'activity_level' => 'national', 'activity_type' => 'Seminar']);

    $this->actingAs($student->user)->get(route('student.activities.index', ['level' => 'national', 'type' => 'Workshop']))
        ->assertOk()
        ->assertSee('National Skills Workshop')
        ->assertDontSee('Faculty Skills Workshop')
        ->assertDontSee('National Skills Seminar');
});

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
        ->assertSee('No upcoming activities at the moment.')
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
