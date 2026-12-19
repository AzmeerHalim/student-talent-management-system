<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;

function flaggedLecturer(): User
{
    return User::factory()->lecturer()->create(['must_change_password' => true]);
}

test('a flagged lecturer is held on the change password page', function () {
    $lecturer = flaggedLecturer();

    $this->actingAs($lecturer)->get(route('lecturer.dashboard'))
        ->assertRedirect(route('account.password.edit'));
    $this->get(route('leaderboard'))->assertRedirect(route('account.password.edit'));
    $this->get('/dashboard')->assertRedirect(route('account.password.edit'));

    $this->get(route('account.password.edit'))
        ->assertOk()
        ->assertSee('Please set a new password')
        ->assertSee('Use at least 8 characters with uppercase and lowercase letters, a number, and a symbol.');
});

test('a flagged lecturer can still sign out and switch language', function () {
    $lecturer = flaggedLecturer();

    $this->actingAs($lecturer)->post(route('locale.update', 'ms'))->assertRedirect();
    $this->post(route('logout'))->assertRedirect('/');
    $this->assertGuest();
});

test('signing in as a flagged lecturer leads to the change password page', function () {
    $lecturer = flaggedLecturer();

    $this->post('/login', ['email' => $lecturer->email, 'password' => 'password', 'role' => UserRole::Lecturer->value])
        ->assertRedirect(route('lecturer.dashboard'));
    $this->get(route('lecturer.dashboard'))->assertRedirect(route('account.password.edit'));
});

test('changing the password clears the flag and opens the portal', function () {
    $lecturer = flaggedLecturer();

    $this->actingAs($lecturer)->put(route('account.password.update'), [
        'current_password' => 'password',
        'password' => 'Lecturer-Passw0rd!',
        'password_confirmation' => 'Lecturer-Passw0rd!',
    ])->assertSessionHasNoErrors()->assertRedirect(route('dashboard'));

    $lecturer->refresh();
    expect($lecturer->must_change_password)->toBeFalse()
        ->and(Hash::check('Lecturer-Passw0rd!', $lecturer->password))->toBeTrue();

    $this->get(route('lecturer.dashboard'))->assertOk();
});

test('the new password must be strong, confirmed and different from the current one', function () {
    $lecturer = flaggedLecturer();
    $this->actingAs($lecturer);

    $this->put(route('account.password.update'), [
        'current_password' => 'wrong-password',
        'password' => 'Lecturer-Passw0rd!',
        'password_confirmation' => 'Lecturer-Passw0rd!',
    ])->assertSessionHasErrors('current_password');

    $this->put(route('account.password.update'), [
        'current_password' => 'password',
        'password' => 'weakpass',
        'password_confirmation' => 'weakpass',
    ])->assertSessionHasErrors('password');

    $this->put(route('account.password.update'), [
        'current_password' => 'password',
        'password' => 'Lecturer-Passw0rd!',
        'password_confirmation' => 'Different-Passw0rd!',
    ])->assertSessionHasErrors('password');

    $lecturer->forceFill(['password' => Hash::make('Same-Passw0rd!'), 'must_change_password' => true])->save();
    $this->put(route('account.password.update'), [
        'current_password' => 'Same-Passw0rd!',
        'password' => 'Same-Passw0rd!',
        'password_confirmation' => 'Same-Passw0rd!',
    ])->assertSessionHasErrors('password');

    expect($lecturer->fresh()->must_change_password)->toBeTrue();
});

test('accounts without the flag are not redirected and can change the password voluntarily', function () {
    $lecturer = User::factory()->lecturer()->create();

    $this->actingAs($lecturer)->get(route('lecturer.dashboard'))->assertOk()->assertSee(route('account.password.edit'));
    $this->get(route('account.password.edit'))->assertOk()->assertDontSee('Please set a new password');

    $this->from(route('account.password.edit'))->put(route('account.password.update'), [
        'current_password' => 'password',
        'password' => 'Lecturer-Passw0rd!',
        'password_confirmation' => 'Lecturer-Passw0rd!',
    ])->assertSessionHasNoErrors()
        ->assertRedirect(route('account.password.edit'))
        ->assertSessionHas('status', 'password-updated');
});

test('resetting the password through email also clears the flag', function () {
    $lecturer = flaggedLecturer();
    $token = Password::broker()->createToken($lecturer);

    $this->post(route('password.store'), [
        'token' => $token,
        'email' => $lecturer->email,
        'password' => 'Reset-Passw0rd!',
        'password_confirmation' => 'Reset-Passw0rd!',
    ])->assertSessionHasNoErrors()->assertRedirect(route('login'));

    expect($lecturer->fresh()->must_change_password)->toBeFalse();
});

test('a temporary password assigned to an already flagged lecturer keeps the flag', function () {
    $coordinator = User::factory()->coordinator()->create();
    $lecturer = flaggedLecturer();

    $this->actingAs($coordinator)->put(route('coordinator.users.update', $lecturer), [
        'name' => $lecturer->name,
        'username' => $lecturer->username,
        'email' => $lecturer->email,
        'password' => 'another-temporary',
        'role' => UserRole::Lecturer->value,
    ])->assertSessionHasNoErrors();

    expect($lecturer->fresh()->must_change_password)->toBeTrue();
});

test('coordinator-assigned lecturer passwords are temporary', function () {
    $coordinator = User::factory()->coordinator()->create();

    $this->actingAs($coordinator)->post(route('coordinator.users.store'), [
        'name' => 'New Lecturer',
        'username' => 'new_lecturer',
        'email' => 'new-lecturer@example.test',
        'password' => 'temporary-pass',
        'role' => UserRole::Lecturer->value,
    ])->assertSessionHasNoErrors();

    $lecturer = User::where('username', 'new_lecturer')->firstOrFail();
    expect($lecturer->must_change_password)->toBeTrue();

    $lecturer->forceFill(['must_change_password' => false])->save();
    $this->put(route('coordinator.users.update', $lecturer), [
        'name' => $lecturer->name,
        'username' => $lecturer->username,
        'email' => $lecturer->email,
        'role' => UserRole::Lecturer->value,
    ])->assertSessionHasNoErrors();
    expect($lecturer->fresh()->must_change_password)->toBeFalse();

    $this->put(route('coordinator.users.update', $lecturer), [
        'name' => $lecturer->name,
        'username' => $lecturer->username,
        'email' => $lecturer->email,
        'password' => 'another-temporary',
        'role' => UserRole::Lecturer->value,
    ])->assertSessionHasNoErrors();
    expect($lecturer->fresh()->must_change_password)->toBeTrue();
});

test('coordinator-created staff of other roles are not forced to change passwords', function () {
    $coordinator = User::factory()->coordinator()->create();

    $this->actingAs($coordinator)->post(route('coordinator.users.store'), [
        'name' => 'New ITC',
        'username' => 'new_itc',
        'email' => 'new-itc@example.test',
        'password' => 'temporary-pass',
        'role' => UserRole::ItcAdmin->value,
    ])->assertSessionHasNoErrors();

    expect(User::where('username', 'new_itc')->firstOrFail()->must_change_password)->toBeFalse();
});

test('the migration flags existing lecturers only', function () {
    $migration = require database_path('migrations/2026_12_19_000001_add_must_change_password_to_users.php');
    $lecturer = User::factory()->lecturer()->create();
    $student = User::factory()->create();

    $migration->down();
    $migration->up();

    expect((bool) DB::table('users')->where('id', $lecturer->id)->value('must_change_password'))->toBeTrue()
        ->and((bool) DB::table('users')->where('id', $student->id)->value('must_change_password'))->toBeFalse();
});
