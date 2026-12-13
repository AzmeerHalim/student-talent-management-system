<?php

use App\Enums\UserRole;
use App\Models\AccompanyingLecturer;
use App\Models\Activity;
use App\Models\StudentProfile;
use App\Models\User;
use Database\Seeders\AccompanyingLecturerSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

test('the directory replaces demo lecturer choices and carries forward activity registrations awaiting proof', function () {
    $legacy = AccompanyingLecturer::factory()->for(User::factory()->lecturer())->create([
        'lecturer_name' => 'Previous Demo Lecturer',
        'lecturer_email' => 'lecturer1@strms.test',
    ]);
    $existing = AccompanyingLecturer::factory()->for(User::factory()->lecturer())->create();
    $activity = Activity::factory()->create(['accompanying_id' => $legacy->id]);
    $other = Activity::factory()->create(['accompanying_id' => $existing->id]);
    $registration = $activity->participations()->create([
        'student_id' => StudentProfile::factory()->create()->id,
        'accompanying_id' => $legacy->id,
    ]);
    $submitted = $activity->participations()->create([
        'student_id' => StudentProfile::factory()->create()->id,
        'accompanying_id' => $legacy->id,
        'event_photo_paths' => ['event_photos/submitted.jpg'],
    ]);
    $approved = $activity->participations()->create([
        'student_id' => StudentProfile::factory()->create()->id,
        'accompanying_id' => $legacy->id,
        'participation_status' => 'verified',
        'lecturer_status' => 'verified',
        'lecturer_reviewed_by' => $legacy->user_id,
        'coordinator_status' => 'approved',
    ]);

    $this->seed(AccompanyingLecturerSeeder::class);

    $directory = AccompanyingLecturer::assignable()->where('lecturer_email', 'like', '%@talentsys.fsktm')->get();
    expect($directory)->toHaveCount(97)
        ->and($directory->pluck('lecturer_name')->unique())->toHaveCount(97)
        ->and($directory->pluck('lecturer_email'))->toContain('zubaile@talentsys.fsktm')
        ->and($directory->pluck('lecturer_email'))->not->toContain('zanes@talentsys.fsktm')
        ->and($directory->pluck('department'))->not->toContain('Pejabat Dekan', 'Bahagian ICT')
        ->and($directory->pluck('lecturer_name'))->not->toContain('PROF. Ts. Dr. MOHD FARHAN BIN MD. FUDZEE', 'Dr. MOHD ZANES BIN SAHID')
        ->and($legacy->fresh()->is_active)->toBeFalse();

    $replacement = $activity->fresh()->accompanyingLecturer;
    expect($directory->contains($replacement))->toBeTrue()
        ->and($registration->fresh()->accompanying_id)->toBe($replacement->id)
        ->and($other->fresh()->accompanying_id)->toBe($existing->id)
        ->and($submitted->fresh()->accompanying_id)->toBe($legacy->id)
        ->and($approved->fresh()->accompanying_id)->toBe($legacy->id)
        ->and($approved->fresh()->lecturer_reviewed_by)->toBe($legacy->user_id)
        ->and($approved->fresh()->coordinator_status)->toBe('approved');

    $lecturers = route('coordinator.users.index', ['role' => UserRole::Lecturer->value]);
    $this->actingAs(User::factory()->coordinator()->create())
        ->get($lecturers.'&search=Previous+Demo+Lecturer')
        ->assertOk()->assertViewHas('users', fn ($users) => $users->total() === 0);
    $this->get($lecturers.'&search=talentsys.fsktm')
        ->assertOk()->assertViewHas('users', fn ($users) => $users->total() === 97);

    $replacement->user->update(['password' => 'changed-demo-password']);
    $changedPassword = $replacement->user->password;
    $this->seed(AccompanyingLecturerSeeder::class);
    expect(AccompanyingLecturer::count())->toBe(99)
        ->and($activity->fresh()->accompanying_id)->toBe($replacement->id)
        ->and($replacement->user->fresh()->password)->toBe($changedPassword);
});

test('an existing directory lecturer can sign in with the short alias and local demo password', function () {
    $name = 'PROF. MADYA Ts. Dr. ZUBAILE BIN ABDULLAH';
    $oldAddress = 'fsktm-'.Str::slug($name).'@talentsys.fsktm';
    $user = User::factory()->lecturer()->create(['name' => $name, 'email' => $oldAddress, 'password' => 'previous-password']);
    $profile = AccompanyingLecturer::factory()->for($user)->create(['lecturer_name' => $name, 'lecturer_email' => $oldAddress]);
    $activity = Activity::factory()->create(['accompanying_id' => $profile->id]);

    $this->seed(AccompanyingLecturerSeeder::class);

    $email = 'zubaile@talentsys.fsktm';
    expect($user->fresh()->email)->toBe($email)
        ->and($profile->fresh()->lecturer_email)->toBe($email)
        ->and($activity->fresh()->accompanying_id)->toBe($profile->id)
        ->and(User::where('email', $oldAddress)->exists())->toBeFalse()
        ->and(Hash::check('password', User::where('email', 'muhaini@talentsys.fsktm')->firstOrFail()->password))->toBeTrue();

    $this->post(route('login'), [
        'email' => $email,
        'role' => UserRole::Lecturer->value,
        'password' => 'password',
    ])->assertRedirect(route('lecturer.dashboard'));
    $this->assertAuthenticatedAs($user);
});
