<?php

use App\Enums\UserRole;
use App\Http\Middleware\SetLocale;
use App\Models\AccompanyingLecturer;
use App\Models\Activity;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {

    $this->studentUser = User::updateOrCreate(
        ['email' => 'test_student@strms.test'],
        [
            'name' => 'Test Student',
            'username' => 'teststudent',
            'password' => Hash::make('password'),
            'role' => UserRole::Student,
            'email_verified_at' => now(),
        ]
    );

    $this->studentProfile = StudentProfile::updateOrCreate(
        ['user_id' => $this->studentUser->id],
        [
            'student_name' => 'Test Student',
            'matric_no' => 'AI220001',
            'programme' => 'BIP',
            'year' => 2,
            'cgpa' => 3.70,
            'student_status' => 'active',
            'status' => 'active',
            'faculty' => 'FSKTM',
            'skills' => ['PHP', 'Laravel', 'Web Development'],
            'interests' => ['Hackathons'],
        ]
    );

    $this->coordinatorUser = User::updateOrCreate(
        ['email' => 'test_coordinator@strms.test'],
        [
            'name' => 'Test Coordinator',
            'username' => 'testcoordinator',
            'password' => Hash::make('password'),
            'role' => UserRole::Coordinator,
            'email_verified_at' => now(),
        ]
    );

    $this->lecturerUser = User::updateOrCreate(
        ['email' => 'test_lecturer@strms.test'],
        [
            'name' => 'Dr Test Lecturer',
            'username' => 'testlecturer',
            'password' => Hash::make('password'),
            'role' => UserRole::Lecturer,
            'email_verified_at' => now(),
        ]
    );

    $this->accompanyingLecturer = AccompanyingLecturer::updateOrCreate(
        ['user_id' => $this->lecturerUser->id],
        [
            'lecturer_name' => 'Dr Test Lecturer',
            'lecturer_email' => $this->lecturerUser->email,
            'department' => 'Software Engineering',
            'is_active' => true,
        ]
    );

    $this->itcAdminUser = User::updateOrCreate(
        ['email' => 'test_itcadmin@strms.test'],
        [
            'name' => 'Test ITC Admin',
            'username' => 'testitcadmin',
            'password' => Hash::make('password'),
            'role' => UserRole::ItcAdmin,
            'email_verified_at' => now(),
        ]
    );

});

test('every portal renders its Malay dashboard with the shared language switch', function () {
    $this->withCookie(SetLocale::COOKIE, 'ms');

    foreach ([
        [$this->studentUser, 'Papan Pemuka Pelajar'],
        [$this->coordinatorUser, 'Papan Pemuka Penyelaras'],
        [$this->lecturerUser, 'Papan Pemuka Pensyarah'],
        [$this->itcAdminUser, 'Papan Pemuka Pentadbir ITC'],
    ] as [$user, $title]) {
        $this->actingAs($user)->get(route($user->role->dashboardRoute()))
            ->assertOk()
            ->assertSee('<html lang="ms">', false)
            ->assertSeeText($title)
            ->assertSee('data-theme-toggle', false)
            ->assertSee('aria-label="Mod gelap"', false)
            ->assertSee('aria-label="Bahasa Melayu" title="Bahasa Melayu" aria-pressed="true"', false);
    }
});

test('student can access student portal pages', function () {
    $this->actingAs($this->studentUser)->get(route('student.dashboard'))->assertOk()->assertDontSee('data-coordinator-menu', false);
    $this->actingAs($this->studentUser)->get(route('student.activities.index'))->assertOk();
    $this->actingAs($this->studentUser)->get(route('student.participations.index'))->assertOk();
    $this->actingAs($this->studentUser)->get(route('achievements.index'))->assertOk();
    $this->actingAs($this->studentUser)->get(route('leaderboard'))->assertOk();
    $this->actingAs($this->studentUser)->get(route('history'))->assertOk();
    $this->actingAs($this->studentUser)->get(route('student.announcements.index'))->assertOk();
    $this->actingAs($this->studentUser)->get(route('student.notifications.index'))->assertOk();
});

test('coordinator can access coordinator portal pages', function () {
    $this->actingAs($this->coordinatorUser)->get(route('coordinator.dashboard'))->assertOk()
        ->assertSee('data-coordinator-menu="approvals"', false)
        ->assertSee('data-coordinator-menu="management"', false)
        ->assertSee('data-coordinator-menu="reports"', false);
    $this->actingAs($this->coordinatorUser)->get(route('coordinator.approvals'))->assertOk();
    $this->actingAs($this->coordinatorUser)->get(route('coordinator.students'))
        ->assertRedirect(route('coordinator.users.index', ['role' => UserRole::Student->value]));
    $users = $this->actingAs($this->coordinatorUser)->get(route('coordinator.users.index'))->assertOk();
    $this->assertMatchesRegularExpression('/data-coordinator-menu="management"\s+open\b/', $users->getContent());
    $this->actingAs($this->coordinatorUser)->get(route('coordinator.categories'))->assertOk();
    $this->actingAs($this->coordinatorUser)->get(route('coordinator.awards.index'))->assertOk();
    $this->actingAs($this->coordinatorUser)->get(route('coordinator.reports'))->assertOk();
    $this->actingAs($this->coordinatorUser)->get(route('coordinator.announcements.index'))->assertOk();
    $this->actingAs($this->coordinatorUser)->get(route('coordinator.settings'))->assertOk();
    $participations = $this->actingAs($this->coordinatorUser)->get(route('coordinator.participation-approvals.index'))->assertOk();
    $this->assertMatchesRegularExpression('/data-coordinator-menu="approvals"\s+open\b/', $participations->getContent());
    $participations->assertDontSee('aria-label="Coordinator approvals"', false);
    $this->get(route('coordinator.achievements.history'))->assertOk()
        ->assertSeeText('Self-Submission History')
        ->assertDontSee('aria-label="Coordinator approvals"', false);
    $this->withCookie(SetLocale::COOKIE, 'ms')->get(route('coordinator.achievements.history'))->assertOk()
        ->assertSeeText('Sejarah Penghantaran Sendiri');
});

test('lecturer can access lecturer portal pages', function () {
    $this->actingAs($this->lecturerUser)->get(route('lecturer.dashboard'))->assertOk();
    $this->actingAs($this->lecturerUser)->get(route('lecturer.verifications.index'))->assertOk();
    $this->actingAs($this->lecturerUser)->get(route('lecturer.achievement-verifications.index'))->assertOk();
    $this->actingAs($this->lecturerUser)->get(route('lecturer.verifications.history'))->assertOk();
});

test('itc admin can access itc portal pages', function () {
    $this->actingAs($this->itcAdminUser)->get(route('itc.dashboard'))->assertOk();
    $this->actingAs($this->itcAdminUser)->get(route('itc.activities.index'))->assertOk();
    $this->get('/itc/clusters')->assertNotFound();
    $this->get(route('itc.talent-search', ['skill' => 'PHP']))
        ->assertOk()
        ->assertSeeText('Talent Search')
        ->assertSee('Test Student');
});

test('the retired portals are gone from the sign-in page and routes', function () {
    $this->get('/')->assertOk()->assertDontSee('Committee Login')->assertDontSee('HEPA Login');

    $this->actingAs($this->coordinatorUser)->get('/committee/dashboard')->assertNotFound();
    $this->get('/committee/search')->assertNotFound();
    $this->get('/affairs/dashboard')->assertNotFound();
});

test('coordinator cannot create an account with a retired role', function (string $role) {
    $this->actingAs($this->coordinatorUser)->postJson(route('coordinator.users.store'), [
        'name' => 'New Staff Member',
        'username' => 'newstaff',
        'email' => 'newstaff@strms.test',
        'password' => 'password',
        'role' => $role,
    ])->assertUnprocessable()->assertJsonValidationErrors('role');
})->with(['committee', 'student_affairs']);

test('coordinator reports link to both downloads in all three formats', function () {
    $page = $this->actingAs($this->coordinatorUser)->get(route('coordinator.reports'))->assertOk();

    foreach (['csv', 'pdf', 'xlsx'] as $format) {
        $achievements = route('management.reports.achievements', ['status' => 'approved', 'format' => $format]);
        $students = route('management.reports.students', ['format' => $format]);

        $page->assertSee($achievements)->assertSee($students);
        $this->get($achievements)->assertDownload("achievements-report.{$format}");
        $this->get($students)->assertDownload("students-report.{$format}");
    }

    $csv = $this->get(route('management.reports.students', ['format' => 'csv']))->streamedContent();
    expect($csv)->toContain('Skills,Interests', 'Laravel', 'Hackathons')->not->toContain('Cluster');
});

test('only coordinators may download faculty reports', function () {
    foreach ([$this->studentUser, $this->lecturerUser, $this->itcAdminUser] as $user) {
        $this->actingAs($user)->get(route('management.reports.achievements'))->assertForbidden();
        $this->get(route('management.reports.students'))->assertForbidden();
    }
});

test('only itc admins and coordinators may notify selected students', function () {
    $payload = [
        'student_ids' => [$this->studentProfile->id],
        'message' => 'Faculty activity invitation',
    ];

    foreach ([$this->studentUser, $this->lecturerUser] as $user) {
        $this->actingAs($user)->post(route('notify.students'), $payload)->assertForbidden();
    }

    foreach ([$this->itcAdminUser, $this->coordinatorUser] as $user) {
        $this->actingAs($user)->post(route('notify.students'), $payload)->assertRedirect();
    }

    expect($this->studentUser->notifications()->where('type', 'staff_notification')->count())->toBe(2);
});

test('ITC filters active students by their skills and interests', function () {
    $skillMatch = StudentProfile::factory()->create(['skills' => ['Laravel'], 'interests' => ['Photography']]);
    $interestMatch = StudentProfile::factory()->create(['skills' => ['Python'], 'interests' => ['Hackathons']]);
    $headlineMatch = StudentProfile::factory()->create(['skills' => [], 'interests' => [], 'talent' => 'Laravel Hackathons']);
    $archived = StudentProfile::factory()->create(['skills' => ['Laravel'], 'interests' => ['Hackathons'], 'student_status' => 'archived']);
    $this->actingAs($this->itcAdminUser);

    $this->get(route('itc.talent-search', ['skill' => 'LARAV']))
        ->assertOk()
        ->assertViewHas('students', fn ($page) => $page->getCollection()->modelKeys() === [$this->studentProfile->id, $skillMatch->id]);
    $this->get(route('itc.talent-search', ['interest' => 'hackathon']))
        ->assertOk()
        ->assertViewHas('students', fn ($page) => $page->getCollection()->modelKeys() === [$this->studentProfile->id, $interestMatch->id]);
    $this->get(route('itc.talent-search', ['skill' => 'Laravel', 'interest' => 'Hackathons']))
        ->assertOk()
        ->assertSee('1 student found')
        ->assertDontSee($headlineMatch->matric_no)
        ->assertDontSee($archived->matric_no)
        ->assertViewHas('students', fn ($page) => $page->getCollection()->modelKeys() === [$this->studentProfile->id]);
    $this->get(route('itc.talent-search', ['skill' => '%']))
        ->assertOk()->assertViewHas('students', fn ($page) => $page->isEmpty());

    $this->post(route('notify.students'), ['student_ids' => [$archived->id], 'message' => 'Workshop update'])
        ->assertSessionHas('error');
    expect($archived->user->notifications()->count())->toBe(0);
});

test('itc admin can create activity and invite matching students', function () {
    $response = $this->actingAs($this->itcAdminUser)->post(route('itc.activities.store'), [
        'activity_name' => 'National Hackathon 2026',
        'activity_type' => 'Competition',
        'activity_date' => now()->addDays(14)->toDateString(),
        'registration_deadline' => now()->addDays(7)->toDateString(),
        'organizer' => 'FSKTM UTHM',
        'location' => 'Main Hall',
        'activity_level' => 'national',
        'accompanying_id' => $this->accompanyingLecturer->id,
        'max_participants' => 50,
        'required_talents' => 'Web Development, PHP',
    ] + programmePublicationFields(now()->addDays(14)->toDateString()));

    $activity = Activity::where('activity_name', 'National Hackathon 2026')->first();
    expect($activity)->not->toBeNull();
    $response->assertRedirect(route('itc.activities.show', $activity));

    // Invite matching students
    $inviteResponse = $this->actingAs($this->itcAdminUser)->post(route('itc.activities.invite', $activity));
    $inviteResponse->assertRedirect();

    $this->actingAs($this->studentUser)->get(route('student.dashboard'))
        ->assertOk()
        ->assertSee($activity->activity_name)
        ->assertSee(route('student.activities.show', $activity));

    $this->get(route('student.activities.show', $activity))
        ->assertOk()
        ->assertSee(route('student.participations.create', $activity));
});

test('coordinator can create announcement and awards', function () {
    $announcementResponse = $this->actingAs($this->coordinatorUser)->post(route('coordinator.announcements.store'), [
        'announcement_title' => 'Important Faculty Notice',
        'announcement_message' => 'All students must submit achievements before end of semester.',
        'announcement_date' => now()->toDateString(),
    ]);
    $announcementResponse->assertRedirect(route('coordinator.announcements.index'));

    $awardResponse = $this->actingAs($this->coordinatorUser)->post(route('coordinator.awards.store'), [
        'student_id' => $this->studentProfile->id,
        'award_name' => 'Dean List Talent Award',
        'award_category' => 'Excellence',
        'award_date' => now()->toDateString(),
        'description' => 'Outstanding contribution in software engineering competitions.',
    ]);
    $awardResponse->assertRedirect(route('coordinator.awards.index'));
});
