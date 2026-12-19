<?php

use App\Enums\UserRole;
use App\Http\Middleware\SetLocale;
use App\Models\AccompanyingLecturer;
use App\Models\Achievement;
use App\Models\Activity;
use App\Models\Category;
use App\Models\StudentAward;
use App\Models\StudentProfile;
use App\Models\User;

test('coordinator dashboard shows only current categories with achievements', function () {
    $official = Category::official()->firstOrFail();
    $used = Category::create(['name' => 'Active robotics category', 'lampiran_h_category_id' => $official->id]);
    $unused = Category::create(['name' => 'Empty research category', 'lampiran_h_category_id' => $official->id]);
    $retired = Category::create(['name' => 'Old academic category']);
    $student = StudentProfile::factory()->create();

    Achievement::factory()->approved()->create(['student_id' => $student->id, 'category_id' => $retired->id]);

    $this->actingAs(User::factory()->coordinator()->create())->get(route('coordinator.dashboard'))
        ->assertOk()->assertSee('id="categoryChart" data-has-values="false"', false)
        ->assertSeeText('No achievements in current categories yet.')
        ->assertDontSee($used->name)->assertDontSee($unused->name)->assertDontSee($retired->name);

    Achievement::factory()->approved()->create(['student_id' => $student->id, 'category_id' => $used->id]);

    $this->get(route('coordinator.dashboard'))->assertOk()
        ->assertSee('id="categoryChart" data-has-values="true"', false)->assertSee($used->name)
        ->assertDontSee($unused->name)->assertDontSee($retired->name)
        ->assertViewHas('categoryStats', fn ($stats) => $stats->all() === [['name' => $used->name, 'count' => 1]]);
});

test('coordinator dashboard groups approved merit by course code and keeps approval queues first', function () {
    $url = route('coordinator.dashboard');
    $this->actingAs(User::factory()->coordinator()->create())->get($url)
        ->assertOk()
        ->assertSeeText('No merit points have been awarded yet.')
        ->assertSeeText('No achievements ready for approval.')
        ->assertDontSee('id="programmeChart"', false);

    $category = Category::official()->firstOrFail();
    foreach ([
        ['BIS', 4], ['BIM', 5], ['BIP', 10], [StudentProfile::PROGRAMMES['BIP'], 15],
        ['BIW', 3], ['BIT', 7], ['Historical Programme A', 8], ['Historical Programme B', 2], [null, 6],
    ] as [$programme, $score]) {
        $student = StudentProfile::factory()->create(compact('programme'));
        Achievement::factory()->approved()->create(['student_id' => $student->id, 'category_id' => $category->id, 'score' => $score]);
    }

    Achievement::factory()->create([
        'student_id' => $student->id,
        'category_id' => $category->id,
        'title' => 'Competition ready to review',
        'lecturer_status' => 'verified',
        'coordinator_status' => 'pending',
        'requires_lecturer_review' => true,
    ]);
    Activity::factory()->create()->participations()->create([
        'student_id' => $student->id,
        'participation_status' => 'pending',
        'lecturer_status' => 'verified',
        'coordinator_status' => 'pending',
    ]);

    $this->get($url)->assertOk()
        ->assertViewHas('programmeStats', fn ($rows) => $rows->pluck('score', 'code')->all() === [
            'BIS' => 4, 'BIM' => 5, 'BIP' => 25, 'BIW' => 3, 'BIT' => 7, 'other' => 10, 'unspecified' => 6,
        ])
        ->assertViewHas('totalScore', 60)
        ->assertViewHas('readyAchievements', 1)
        ->assertViewHas('readyParticipations', 1)
        ->assertSeeInOrder(['id="dashboard-approvals"', 'id="dashboard-pending"', 'id="programmeChart"', 'id="dashboard-performers"'], false)
        ->assertSee(route('coordinator.participation-approvals.index'))
        ->assertSee(route('coordinator.approvals.awaiting-lecturer'))
        ->assertSee(route('coordinator.approvals', ['search' => 'Competition ready to review']))
        ->assertSeeText(StudentProfile::PROGRAMMES['BIP']);

    $this->withCookie(SetLocale::COOKIE, 'ms')->get($url)->assertOk()
        ->assertSeeText('Pecahan mengikut program')
        ->assertSeeText('Tidak dinyatakan');
});

test('coordinator can add a mapped category to the active catalogue', function () {
    $official = Category::official()->firstOrFail();
    $historical = Category::create(['name' => 'Historical academic record']);
    $coordinator = User::factory()->coordinator()->create();
    $url = route('coordinator.categories');
    $payload = ['name' => 'Robotics and automation', 'lampiran_h_category_id' => $official->id];

    $this->actingAs($coordinator)->get($url)->assertOk()
        ->assertSeeText('Add Category')
        ->assertDontSeeText('Categories from earlier records')
        ->assertDontSeeText($historical->name);

    $this->post(route('coordinator.categories.store'), $payload)
        ->assertRedirect($url)->assertSessionHasNoErrors();
    $custom = Category::where('name', $payload['name'])->sole();
    expect($custom->reportingCoreArea()->is($official))->toBeTrue();
    $this->get($url)->assertSeeText($custom->name)->assertDontSeeText($historical->name);

    $this->postJson(route('coordinator.categories.store'), $payload)
        ->assertUnprocessable()->assertJsonValidationErrors('name');
    $this->postJson(route('coordinator.categories.store'), ['name' => 'Another category', 'lampiran_h_category_id' => $historical->id])
        ->assertUnprocessable()->assertJsonValidationErrors('lampiran_h_category_id');

    $student = StudentProfile::factory()->create();
    $this->actingAs($student->user)->post(route('coordinator.categories.store'), $payload)->assertForbidden();
    $this->get(route('achievements.create'))->assertOk()->assertSeeText($custom->name)->assertDontSeeText($historical->name);
    $this->actingAs(User::factory()->itcAdmin()->create())->get(route('itc.activities.create'))
        ->assertOk()->assertSeeText($custom->name)->assertDontSeeText($historical->name);
});

test('coordinator can provision student and lecturer accounts that open their portals', function () {
    $coordinator = User::factory()->coordinator()->create();
    $credentials = ['password' => 'talent-demo-pass'];

    $this->actingAs($coordinator)->post(route('coordinator.users.store'), [
        ...$credentials,
        'name' => 'Demo Student',
        'username' => 'demo_student',
        'email' => 'demo-student@example.test',
        'role' => UserRole::Student->value,
        'matric_no' => 'AI260100',
        'programme' => StudentProfile::PROGRAMMES['BIP'],
        'year' => 2,
    ])->assertRedirect(route('coordinator.users.index', ['role' => UserRole::Student->value]));

    $this->post(route('coordinator.users.store'), [
        ...$credentials,
        'name' => 'Demo Lecturer',
        'username' => 'demo_lecturer',
        'email' => 'demo-lecturer@example.test',
        'role' => UserRole::Lecturer->value,
    ])->assertRedirect(route('coordinator.users.index', ['role' => UserRole::Lecturer->value]));

    $student = User::where('username', 'demo_student')->firstOrFail();
    $lecturer = User::where('username', 'demo_lecturer')->firstOrFail();
    expect($student->studentProfile->matric_no)->toBe('AI260100')
        ->and($student->studentProfile->programme)->toBe(StudentProfile::PROGRAMMES['BIP'])
        ->and((int) $student->studentProfile->year)->toBe(2)
        ->and($lecturer->accompanyingLecturer->lecturer_email)->toBe($lecturer->email)
        ->and($lecturer->accompanyingLecturer->is_active)->toBeTrue();

    $this->get(route('coordinator.users.edit', $lecturer))
        ->assertOk()
        ->assertSee('value="lecturer" selected', false);
    $this->post(route('logout'));

    foreach ([$student, $lecturer] as $user) {
        $this->post(route('login'), [
            ...$credentials,
            'email' => $user->email,
            'role' => $user->role->value,
        ])->assertRedirect(route($user->role->dashboardRoute()));

        // Lecturers replace the Coordinator-assigned password before using the portal.
        $user->role === UserRole::Lecturer
            ? $this->get(route($user->role->dashboardRoute()))->assertRedirect(route('account.password.edit'))
            : $this->get(route($user->role->dashboardRoute()))->assertOk();
        $this->post(route('logout'));
    }
});

test('coordinator can repair an existing lecturer account without replacing its reviewer profile', function () {
    $coordinator = User::factory()->coordinator()->create();
    $lecturer = User::factory()->lecturer()->create();
    $profile = AccompanyingLecturer::factory()->create([
        'user_id' => null,
        'lecturer_email' => $lecturer->email,
    ]);

    $this->actingAs($coordinator)->put(route('coordinator.users.update', $lecturer), [
        'name' => $lecturer->name,
        'username' => $lecturer->username,
        'email' => $lecturer->email,
        'role' => UserRole::Lecturer->value,
    ])->assertRedirect(route('coordinator.users.index', ['role' => UserRole::Lecturer->value]));

    expect($profile->fresh()->user_id)->toBe($lecturer->id);
});

test('coordinator validates student profile fields before creating logins and edits the programme field', function () {
    $coordinator = User::factory()->coordinator()->create();
    $profile = StudentProfile::factory()->create(['programme' => 'BIP']);
    $student = $profile->user;
    $studentList = route('coordinator.users.index', ['role' => UserRole::Student->value]);
    $edit = route('coordinator.users.edit', $student);

    $this->actingAs($coordinator)->post(route('coordinator.users.store'), [
        'name' => 'Incomplete Student',
        'username' => 'incomplete_student',
        'email' => 'incomplete-student@example.test',
        'password' => 'talent-demo-pass',
        'role' => UserRole::Student->value,
    ])->assertSessionHasErrors(['matric_no', 'programme', 'year']);
    $this->assertDatabaseMissing('users', ['username' => 'incomplete_student']);

    $this->get(route('coordinator.students.edit', $profile))
        ->assertRedirect($edit);
    $this->get($edit)->assertOk()
        ->assertSee('<option value="'.StudentProfile::PROGRAMMES['BIP'].'" selected>', false)
        ->assertSee('value="'.$profile->matric_no.'" readonly', false)
        ->assertDontSee('name="matric_no"', false);

    $update = [
        'name' => 'Updated Student',
        'username' => $student->username,
        'email' => $student->email,
        'role' => UserRole::Student->value,
        'programme' => 'BIT',
        'year' => 3,
        'skills' => 'Coding, Web design',
        'interests' => 'Robotics',
        'matric_no' => 'SHOULD-NOT-CHANGE',
    ];
    $this->put(route('coordinator.users.update', $student), array_replace($update, ['year' => 9]))
        ->assertSessionHasErrors('year');
    expect($student->fresh()->name)->toBe($student->name)
        ->and($profile->fresh()->programme)->toBe('BIP');

    $this->put(route('coordinator.users.update', $student), $update)->assertRedirect($studentList);
    $saved = $profile->fresh();
    expect($student->fresh()->name)->toBe('Updated Student')
        ->and($saved->student_name)->toBe('Updated Student')
        ->and($saved->programme)->toBe(StudentProfile::PROGRAMMES['BIT'])
        ->and((int) $saved->year)->toBe(3)
        ->and($saved->matric_no)->toBe($profile->matric_no)
        ->and($saved->skills)->toBe(['Coding', 'Web design'])
        ->and($saved->interests)->toBe(['Robotics']);

    $this->get(route('admin.students'))->assertRedirect($studentList);
    $this->get(route('admin.students.edit', $profile))->assertRedirect($edit);
    $this->post(route('admin.students.update', $profile), ['course' => 'BIP', 'year' => 4])
        ->assertRedirect($studentList);
    expect($profile->fresh()->programme)->toBe(StudentProfile::PROGRAMMES['BIP']);

    $this->actingAs($profile->user)
        ->post(route('coordinator.students.update', $profile), ['programme' => 'BIP', 'year' => 3])
        ->assertForbidden();
    $this->put(route('coordinator.users.update', $student), $update)->assertForbidden();
    expect((int) $profile->fresh()->year)->toBe(4);
});

test('users are listed and searched within their role tabs', function () {
    $coordinator = User::factory()->coordinator()->create();
    $student = StudentProfile::factory()->create();
    $lecturer = User::factory()->lecturer()->create();
    $admin = User::factory()->itcAdmin()->create();
    $this->actingAs($coordinator)->get(route('coordinator.users.index'))
        ->assertOk()
        ->assertViewHas('selectedRole', UserRole::Student)
        ->assertSeeText($student->matric_no)
        ->assertDontSeeText($lecturer->email);

    foreach ([$lecturer, $admin, $coordinator] as $account) {
        $this->get(route('coordinator.users.index', ['role' => $account->role->value]))
            ->assertViewHas('users', fn ($users) => $users->getCollection()->modelKeys() === [$account->id])
            ->assertDontSeeText($student->matric_no);
    }

    $this->get(route('coordinator.users.index', ['search' => $student->matric_no]))
        ->assertViewHas('users', fn ($users) => $users->getCollection()->modelKeys() === [$student->user_id]);
    $this->get(route('coordinator.users.index', ['role' => UserRole::Lecturer->value, 'search' => $student->matric_no]))
        ->assertViewHas('users', fn ($users) => $users->isEmpty());
    User::factory()->lecturer()->count(16)->create(['name' => 'Roster Lecturer']);
    $this->get(route('coordinator.users.index', ['role' => UserRole::Lecturer->value, 'search' => 'Roster']))
        ->assertViewHas('users', fn ($users) => $users->total() === 16
            && str_contains($users->nextPageUrl(), 'role=lecturer')
            && str_contains($users->nextPageUrl(), 'search=Roster'));

    $this->get(route('coordinator.users.create', ['role' => UserRole::ItcAdmin->value]))
        ->assertOk()->assertSee('value="itc_admin" selected', false);
    $this->put(route('coordinator.users.update', $admin), [
        'name' => $admin->name,
        'username' => $admin->username,
        'email' => $admin->email,
        'role' => UserRole::Lecturer->value,
    ])->assertRedirect(route('coordinator.users.index', ['role' => UserRole::Lecturer->value]));
    expect($admin->fresh()->role)->toBe(UserRole::Lecturer);

    $this->withCookie(SetLocale::COOKIE, 'ms')->get(route('coordinator.users.index'))
        ->assertOk()->assertSeeText('Pengurusan Pengguna')->assertSeeText('Pentadbir ITC');
});

test('coordinator report programme chart and legacy CSV use student programme', function () {
    $coordinator = User::factory()->coordinator()->create();
    $profile = StudentProfile::factory()->create(['programme' => StudentProfile::PROGRAMMES['BIP']]);
    Achievement::factory()->create(['student_id' => $profile->id, 'status' => 'approved', 'score' => 20]);

    $this->actingAs($coordinator)->get(route('coordinator.reports'))
        ->assertOk()
        ->assertViewHas('programmeStats', fn ($stats) => $stats->contains(fn ($row) => $row['programme'] === $profile->programme && (int) $row['score'] === 20));

    $response = $this->get(route('coordinator.reports.export'))->assertDownload('achievements-report.csv');
    expect($response->streamedContent())->toContain($profile->programme);
});

test('programme and date filters apply to charts and both sets of exports', function () {
    $coordinator = User::factory()->coordinator()->create();
    $period = today()->subMonth()->startOfMonth();
    $softwareStudent = StudentProfile::factory()->create(['programme' => 'BIP', 'created_at' => $period]);
    $otherProgramme = StudentProfile::factory()->create(['programme' => 'BIT', 'created_at' => $period]);
    $outsidePeriod = StudentProfile::factory()->create(['programme' => 'BIP', 'created_at' => $period->copy()->subDay()]);
    $included = Achievement::factory()->create([
        'student_id' => $softwareStudent->id,
        'created_at' => $period->copy()->endOfDay(),
        'status' => 'approved',
        'score' => 20,
        'title' => 'Selected period achievement',
    ]);
    Achievement::factory()->create([
        'student_id' => $otherProgramme->id,
        'created_at' => $period,
        'status' => 'approved',
        'title' => 'Outside programme achievement',
    ]);
    Achievement::factory()->create([
        'student_id' => $outsidePeriod->id,
        'created_at' => $period->copy()->subDay(),
        'status' => 'approved',
        'title' => 'Outside date achievement',
    ]);

    $filters = [
        'programme' => StudentProfile::PROGRAMMES['BIP'],
        'date_from' => $period->toDateString(),
        'date_to' => $period->toDateString(),
    ];
    $this->actingAs($coordinator)->get(route('coordinator.reports', $filters))
        ->assertOk()
        ->assertViewHas('programmeStats', fn ($rows) => $rows->count() === 1 && (int) $rows->sole()['score'] === 20)
        ->assertViewHas('monthlyData', fn ($rows) => $rows->count() === 1 && (int) $rows->sole()['score'] === 20)
        ->assertSee(route('management.reports.achievements', $filters + ['status' => 'approved', 'format' => 'pdf']))
        ->assertSee(route('management.reports.students', $filters + ['format' => 'xlsx']));

    $rows = $this->get(route('management.reports.achievements', $filters + ['status' => 'approved']))
        ->assertDownload('achievements-report.csv')
        ->streamedContent();
    expect($rows)->toContain($included->title)
        ->not->toContain('Outside programme achievement', 'Outside date achievement');

    $rows = $this->get(route('management.reports.students', $filters))
        ->assertDownload('students-report.csv')
        ->streamedContent();
    expect($rows)->toContain($softwareStudent->matric_no)
        ->not->toContain($otherProgramme->matric_no, $outsidePeriod->matric_no);

    $this->getJson(route('coordinator.reports', ['date_from' => '2026-11-30', 'date_to' => '2026-11-01']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('date_to');
});

test('student can see their coordinator-issued award and notification only in their portal', function () {
    $coordinator = User::factory()->coordinator()->create();
    $recipient = StudentProfile::factory()->create();
    $otherStudent = StudentProfile::factory()->create();
    StudentAward::factory()->create(['student_id' => $otherStudent->id, 'award_name' => 'Private award for another student']);

    $this->actingAs($coordinator)->post(route('coordinator.awards.store'), [
        'student_id' => $recipient->id,
        'award_name' => 'FSKTM Faculty Excellence',
        'award_category' => 'Innovation',
        'award_date' => today()->toDateString(),
    ])->assertRedirect(route('coordinator.awards.index'));

    $this->assertDatabaseHas('notifications', [
        'user_id' => $recipient->user_id,
        'type' => 'student_award',
        'link' => route('student.awards.index'),
    ]);

    $this->get(route('student.awards.index'))->assertForbidden();
    $this->actingAs($recipient->user)->get(route('profile'))
        ->assertOk()
        ->assertSee(route('student.awards.index'));
    $this->get(route('student.awards.index'))
        ->assertOk()
        ->assertSee('FSKTM Faculty Excellence')
        ->assertDontSee('Private award for another student');
});
