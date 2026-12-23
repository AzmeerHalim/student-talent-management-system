<?php

use App\Enums\UserRole;
use App\Models\Achievement;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

test('coordinator settings show why a password change failed', function () {
    $coordinator = User::factory()->coordinator()->create();

    $this->actingAs($coordinator)->from(route('coordinator.settings'))->put(route('password.update'), [
        'current_password' => 'wrong-password',
        'password' => 'weak',
        'password_confirmation' => 'weak',
    ])->assertRedirect(route('coordinator.settings'));

    $this->get(route('coordinator.settings'))
        ->assertOk()
        ->assertSee('Your password was not changed. Check the fields below.')
        ->assertSee('The password is incorrect.')
        ->assertSee('Use at least 8 characters with uppercase and lowercase letters, a number, and a symbol.');
});

test('coordinator settings confirm a successful password change once', function () {
    Mail::fake();
    $coordinator = User::factory()->coordinator()->create();

    $this->actingAs($coordinator)->from(route('coordinator.settings'))->put(route('password.update'), [
        'current_password' => 'password',
        'password' => 'Coordinator-Passw0rd!',
        'password_confirmation' => 'Coordinator-Passw0rd!',
    ])->assertSessionHas('status', 'password-updated');

    $this->get(route('coordinator.settings'))
        ->assertOk()
        ->assertSee('Your password has been changed.')
        ->assertDontSee('Your password was not changed.');
});

test('coordinator settings show profile errors and a single success message', function () {
    $coordinator = User::factory()->coordinator()->create();
    $other = User::factory()->create();

    $this->actingAs($coordinator)->from(route('coordinator.settings'))->put(route('coordinator.settings.update'), [
        'name' => 'Renamed Coordinator',
        'email' => $other->email,
    ])->assertSessionHasErrors('email');
    $this->get(route('coordinator.settings'))->assertSee('The email has already been taken.');

    $this->put(route('coordinator.settings.update'), [
        'name' => 'Renamed Coordinator',
        'email' => $coordinator->email,
    ])->assertSessionHasNoErrors();

    expect(substr_count($this->get(route('coordinator.settings'))->getContent(), 'Profile updated successfully'))->toBe(1);
});

test('a student with records cannot be deleted and is offered archive instead', function () {
    $coordinator = User::factory()->coordinator()->create();
    $student = StudentProfile::factory()->create();
    Achievement::factory()->create(['student_id' => $student->id]);

    $this->actingAs($coordinator)->get(route('coordinator.users.index', ['role' => UserRole::Student->value]))
        ->assertOk()
        ->assertSee(route('coordinator.students.archive', $student))
        ->assertDontSee('action="'.route('coordinator.users.destroy', $student->user).'"', false);

    $this->delete(route('coordinator.users.destroy', $student->user))
        ->assertSessionHas('error', 'This student has activity records. Archive the student instead of deleting.');

    $this->assertModelExists($student->user);
    $this->assertModelExists($student);
    expect($student->achievements()->count())->toBe(1);
});

test('a student without records can still be deleted', function () {
    $coordinator = User::factory()->coordinator()->create();
    $student = StudentProfile::factory()->create();

    $this->actingAs($coordinator)->get(route('coordinator.users.index', ['role' => UserRole::Student->value]))
        ->assertSee('action="'.route('coordinator.users.destroy', $student->user).'"', false);

    $this->delete(route('coordinator.users.destroy', $student->user))
        ->assertSessionHas('success', 'User deleted.');

    $this->assertModelMissing($student->user);
});

test('coordinator can archive and restore a student while keeping records', function () {
    $coordinator = User::factory()->coordinator()->create();
    $student = StudentProfile::factory()->create(['student_status' => 'active']);
    Achievement::factory()->create(['student_id' => $student->id]);
    $list = route('coordinator.users.index', ['role' => UserRole::Student->value]);

    $this->actingAs($coordinator)->from($list)->post(route('coordinator.students.archive', $student))
        ->assertRedirect($list)->assertSessionHas('success', 'Student archived.');
    expect($student->fresh()->student_status)->toBe('archived');

    $this->get($list)
        ->assertSee('Archived')
        ->assertSee(route('coordinator.students.restore', $student))
        ->assertDontSee(route('coordinator.students.archive', $student));

    $this->from($list)->post(route('coordinator.students.restore', $student))
        ->assertRedirect($list)->assertSessionHas('success', 'Student restored.');
    expect($student->fresh()->student_status)->toBe('active')
        ->and($student->achievements()->count())->toBe(1);
});

test('staff accounts keep the delete action', function () {
    $coordinator = User::factory()->coordinator()->create();
    $itc = User::factory()->itcAdmin()->create();

    $this->actingAs($coordinator)->get(route('coordinator.users.index', ['role' => UserRole::ItcAdmin->value]))
        ->assertSee('action="'.route('coordinator.users.destroy', $itc).'"', false);
});

test('changing the coordinator email requires the current password', function () {
    $coordinator = User::factory()->coordinator()->create(['email' => 'old-coordinator@example.test']);
    $this->actingAs($coordinator)->from(route('coordinator.settings'));

    $this->put(route('coordinator.settings.update'), [
        'name' => $coordinator->name,
        'email' => 'new-coordinator@example.test',
    ])->assertSessionHasErrors(['current_password' => 'Enter your current password to change your email.']);

    $this->put(route('coordinator.settings.update'), [
        'name' => $coordinator->name,
        'email' => 'new-coordinator@example.test',
        'current_password' => 'wrong-password',
    ])->assertSessionHasErrors('current_password');

    expect($coordinator->fresh()->email)->toBe('old-coordinator@example.test');
    $this->get(route('coordinator.settings'))->assertSee('Required only when you change your email.');

    $this->put(route('coordinator.settings.update'), [
        'name' => $coordinator->name,
        'email' => 'new-coordinator@example.test',
        'current_password' => 'password',
    ])->assertSessionHasNoErrors();

    expect($coordinator->fresh()->email)->toBe('new-coordinator@example.test');
});

test('changing only the coordinator name does not need the password', function () {
    $coordinator = User::factory()->coordinator()->create(['email' => 'coordinator@example.test']);

    $this->actingAs($coordinator)->put(route('coordinator.settings.update'), [
        'name' => 'Updated Name',
        'email' => 'COORDINATOR@example.test',
    ])->assertSessionHasNoErrors();

    expect($coordinator->fresh()->name)->toBe('Updated Name');
});

test('the categories page describes the core area link', function () {
    $coordinator = User::factory()->coordinator()->create();

    $this->actingAs($coordinator)->get(route('coordinator.categories'))
        ->assertOk()
        ->assertSee('Links this custom category to one of the 16 official Lampiran H core areas.')
        ->assertDontSee('Programme reports use the selected official core area.');
});
