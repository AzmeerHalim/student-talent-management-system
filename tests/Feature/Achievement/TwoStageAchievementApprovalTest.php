<?php

use App\Enums\AchievementOutcome;
use App\Enums\UserRole;
use App\Models\AccompanyingLecturer;
use App\Models\Achievement;
use App\Models\Category;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->category = Category::official()->firstOrFail();

    $this->studentUser = User::updateOrCreate(
        ['email' => 'two_stage_ach_student@strms.test'],
        [
            'name' => 'Two Stage Ach Student',
            'username' => 'two_stage_ach_student',
            'password' => Hash::make('password'),
            'role' => UserRole::Student->value,
            'email_verified_at' => now(),
        ],
    );
    $this->studentProfile = StudentProfile::updateOrCreate(
        ['user_id' => $this->studentUser->id],
        [
            'student_name' => $this->studentUser->name,
            'matric_no' => 'A888001',
            'ic_number' => '888888888888',
            'phone' => '0128888888',
            'programme' => 'BIP',
            'year' => 2,
            'student_status' => 'active',
            'status' => 'active',
            'cgpa' => 3.5,
            'faculty' => 'FSKTM',
            'department' => 'Software Engineering',
        ],
    );

    $this->lecturer = User::updateOrCreate(
        ['email' => 'two_stage_ach_lecturer@strms.test'],
        [
            'name' => 'Two Stage Ach Lecturer',
            'username' => 'two_stage_ach_lecturer',
            'password' => Hash::make('password'),
            'role' => UserRole::Lecturer->value,
            'email_verified_at' => now(),
        ],
    );
    $this->lecturerProfile = AccompanyingLecturer::updateOrCreate(
        ['user_id' => $this->lecturer->id],
        [
            'lecturer_name' => 'Two Stage Ach Lecturer',
            'lecturer_email' => $this->lecturer->email,
            'lecturer_phone' => '0127770001',
            'department' => 'FSKTM',
            'is_active' => true,
        ],
    );

    $this->coordinator = User::updateOrCreate(
        ['email' => 'two_stage_ach_coordinator@strms.test'],
        [
            'name' => 'Two Stage Ach Coordinator',
            'username' => 'two_stage_ach_coordinator',
            'password' => Hash::make('password'),
            'role' => UserRole::Coordinator->value,
            'email_verified_at' => now(),
        ],
    );
});

test('self-submission approval points use the level base plus the selected medal', function (string $level, array $scores) {
    foreach (AchievementOutcome::cases() as $index => $outcome) {
        expect((new Achievement(['level' => $level, 'outcome' => $outcome]))->approvalScore())->toBe($scores[$index]);
    }
    expect((new Achievement(['level' => $level]))->approvalScore())->toBe($scores[0]);
})->with([
    ['faculty', [5, 10, 15, 20]],
    ['university', [10, 15, 20, 25]],
    ['national', [20, 25, 30, 35]],
    ['international', [30, 35, 40, 45]],
]);

test('explicit None routes evidenced self-submissions directly to the coordinator', function (bool $bulk) {
    Storage::fake('public');
    $fields = [
        'title' => 'External Gold Medal',
        'level' => 'national',
        'outcome' => 'gold',
        'category_id' => $this->category->id,
    ];
    $this->actingAs($this->studentUser);
    $this->postJson(route('achievements.store'), $fields + ['requires_lecturer_review' => false])
        ->assertUnprocessable()->assertJsonValidationErrors('accompanying_id');
    $this->postJson(route('achievements.store'), $fields + ['accompanying_id' => 'none'])
        ->assertUnprocessable()->assertJsonValidationErrors(['certificate', 'programme_contact_phone']);
    $this->postJson(route('achievements.store'), $fields + [
        'accompanying_id' => 'none',
        'programme_contact_phone' => '+60 abc',
    ])->assertUnprocessable()->assertJsonValidationErrors('programme_contact_phone');
    $contact = '+60 12-345 6789';
    $this->post(route('achievements.store'), $fields + [
        'accompanying_id' => 'none',
        'programme_contact_phone' => $contact,
        'certificate' => UploadedFile::fake()->createWithContent('award.pdf', '%PDF-1.4 medal'),
        'event_photos' => [studentProofPhoto()],
    ])->assertRedirect(route('achievements.index'));

    $achievement = Achievement::where('title', $fields['title'])->sole();
    expect($achievement->isDirectCoordinatorReview())->toBeTrue()
        ->and($achievement->accompanying_id)->toBeNull()
        ->and($achievement->programme_contact_phone)->toBe($contact)
        ->and($achievement->toArray())->not->toHaveKey('programme_contact_phone')
        ->and($achievement->reviewStage())->toBe('Awaiting Coordinator')
        ->and($this->studentProfile->getTotalScore())->toBe(0);
    $this->get(route('achievements.show', $achievement))->assertOk()
        ->assertSeeText('Direct Coordinator Review')->assertDontSeeText('Awaiting lecturer review.');
    $this->actingAs($this->lecturer)->post(route('lecturer.achievement-verifications.verify', $achievement))->assertForbidden();

    $this->actingAs($this->coordinator)->get(route('coordinator.approvals'))
        ->assertSeeText('Direct Coordinator Review')->assertSeeText('35 points on approval')
        ->assertSeeText('Programme contact number')->assertSeeText($contact);
    $this->get(route('coordinator.approvals.awaiting-lecturer'))->assertDontSeeText($achievement->title);

    if ($bulk) {
        $this->post(route('coordinator.approvals.bulk-reject'), ['ids' => [$achievement->id], 'rejection_reason' => 'Check the medal.'])->assertRedirect();
    } else {
        $this->post(route('coordinator.achievements.reject', $achievement), ['rejection_reason' => 'Check the medal.'])->assertRedirect();
    }
    expect($achievement->fresh()->status)->toBe('rejected')->and($this->studentProfile->getTotalScore())->toBe(0);
    $this->actingAs($this->studentUser)->get(route('achievements.edit', $achievement))->assertSee($contact);
    $this->put(route('achievements.update', $achievement), $fields + [
        'accompanying_id' => 'none',
        'programme_contact_phone' => '03-4567 1234',
    ])->assertSessionHasNoErrors()->assertRedirect(route('achievements.index'));
    expect($achievement->fresh()->coordinator_notes)->toBeNull()
        ->and($achievement->fresh()->programme_contact_phone)->toBe('03-4567 1234');

    $this->actingAs($this->coordinator);
    if ($bulk) {
        $this->post(route('coordinator.approvals.bulk-approve'), ['ids' => [$achievement->id]])->assertRedirect();
    } else {
        $this->post(route('coordinator.achievements.approve', $achievement))->assertRedirect();
    }
    $this->post(route('coordinator.achievements.approve', $achievement))->assertForbidden();
    $this->get(route('coordinator.achievements.history'))->assertSeeText('Direct Coordinator Review');

    $achievement->refresh();
    expect($achievement->outcome)->toBe(AchievementOutcome::Gold)
        ->and($achievement->score)->toBe(35)
        ->and($achievement->lecturer_reviewed_by)->toBeNull()
        ->and($achievement->coordinator_reviewed_by)->toBe($this->coordinator->id)
        ->and($this->studentProfile->getTotalScore())->toBe(35);
})->with(['individual review' => [false], 'batch review' => [true]]);

test('self-submitted achievement starts with both stages pending', function () {
    $achievement = Achievement::create([
        'student_id' => $this->studentProfile->id,
        'title' => 'Self Achievement',
        'level' => 'faculty',
        'category_id' => $this->category->id,
        'status' => 'pending',
        'score' => 0,
        'lecturer_status' => 'pending',
        'coordinator_status' => 'pending',
    ]);

    expect($achievement->lecturer_status)->toBe('pending')
        ->and($achievement->coordinator_status)->toBe('pending')
        ->and($achievement->status)->toBe('pending');
});

test('lecturer can verify and forward self-submitted achievement', function () {
    $achievement = Achievement::create([
        'student_id' => $this->studentProfile->id,
        'title' => 'Self Achievement',
        'level' => 'faculty',
        'category_id' => $this->category->id,
        'accompanying_id' => $this->lecturerProfile->id,
        'event_photo_path' => 'event_photos/self-achievement.jpg',
        'status' => 'pending',
        'score' => 0,
        'lecturer_status' => 'pending',
        'coordinator_status' => 'pending',
    ]);

    $response = $this->actingAs($this->lecturer)->post(
        route('lecturer.achievement-verifications.verify', $achievement),
        ['verification_notes' => 'Looks legitimate.']
    );

    $response->assertRedirect(route('lecturer.achievement-verifications.index'));
    $achievement->refresh();
    expect($achievement->lecturer_status)->toBe('verified')
        ->and($achievement->lecturer_reviewed_by)->toBe($this->lecturer->id)
        ->and($achievement->coordinator_status)->toBe('pending')
        ->and($achievement->status)->toBe('pending');
});

test('coordinator cannot final-approve before lecturer has verified', function () {
    $achievement = Achievement::create([
        'student_id' => $this->studentProfile->id,
        'title' => 'Self Achievement',
        'level' => 'faculty',
        'category_id' => $this->category->id,
        'status' => 'pending',
        'score' => 0,
        'lecturer_status' => 'pending',
        'coordinator_status' => 'pending',
    ]);

    $response = $this->actingAs($this->coordinator)->post(
        route('coordinator.achievements.approve', $achievement->id)
    );

    $response->assertStatus(403);
    $achievement->refresh();
    expect($achievement->status)->toBe('pending');
});

test('coordinator can final-approve after lecturer verified, awarding points and triggering merit recompute', function () {
    $achievement = Achievement::create([
        'student_id' => $this->studentProfile->id,
        'title' => 'Self Achievement',
        'level' => 'national',
        'category_id' => $this->category->id,
        'status' => 'pending',
        'score' => 0,
        'lecturer_status' => 'verified',
        'coordinator_status' => 'pending',
    ]);
    $achievement->update([
        'lecturer_reviewed_by' => $this->lecturer->id,
        'lecturer_reviewed_at' => now(),
    ]);

    $response = $this->actingAs($this->coordinator)->post(
        route('coordinator.achievements.approve', $achievement->id)
    );

    $response->assertRedirect();
    $achievement->refresh();
    expect($achievement->status)->toBe('approved')
        ->and($achievement->coordinator_status)->toBe('approved')
        ->and($achievement->coordinator_reviewed_by)->toBe($this->coordinator->id)
        ->and((int) $achievement->score)->toBe(config('achievements.scores.national'));
});

test('lecturer can reject self-submitted achievement, marking it rejected', function () {
    $achievement = Achievement::create([
        'student_id' => $this->studentProfile->id,
        'title' => 'Self Achievement',
        'level' => 'faculty',
        'category_id' => $this->category->id,
        'accompanying_id' => $this->lecturerProfile->id,
        'certificate' => 'certificates/self-achievement.pdf',
        'status' => 'pending',
        'score' => 0,
        'lecturer_status' => 'pending',
        'coordinator_status' => 'pending',
    ]);

    $response = $this->actingAs($this->lecturer)->post(
        route('lecturer.achievement-verifications.reject', $achievement),
        ['rejection_reason' => 'Certificate not legible.']
    );

    $response->assertRedirect();
    $achievement->refresh();
    expect($achievement->lecturer_status)->toBe('rejected')
        ->and($achievement->status)->toBe('rejected')
        ->and($achievement->rejection_reason)->toBe('Certificate not legible.');
});

test('coordinator can reject at stage 2 after lecturer verified', function () {
    $achievement = Achievement::create([
        'student_id' => $this->studentProfile->id,
        'title' => 'Self Achievement',
        'level' => 'faculty',
        'category_id' => $this->category->id,
        'status' => 'pending',
        'score' => 0,
        'lecturer_status' => 'verified',
        'coordinator_status' => 'pending',
    ]);
    $achievement->update([
        'lecturer_reviewed_by' => $this->lecturer->id,
        'lecturer_reviewed_at' => now(),
    ]);

    $response = $this->actingAs($this->coordinator)->post(
        route('coordinator.achievements.reject', $achievement->id),
        ['rejection_reason' => 'Insufficient documentation.']
    );

    $response->assertRedirect();
    $achievement->refresh();
    expect($achievement->coordinator_status)->toBe('rejected')
        ->and($achievement->status)->toBe('rejected')
        ->and($achievement->rejection_reason)->toBe('Insufficient documentation.');
});
