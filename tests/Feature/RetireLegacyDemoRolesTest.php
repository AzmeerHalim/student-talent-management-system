<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->migration = require database_path('migrations/2026_11_19_000001_retire_legacy_demo_roles.php');
    $this->demoAccounts = [
        ['name' => 'Committee Member', 'username' => 'committee', 'email' => 'committee@strms.test', 'role' => 'committee', 'password' => 'unused'],
        ['name' => 'Student Affairs Officer', 'username' => 'affairs', 'email' => 'affairs@strms.test', 'role' => 'student_affairs', 'password' => 'unused'],
    ];

    DB::table('users')->insert($this->demoAccounts);
});

test('retiring roles removes only the demo accounts and can run again safely', function () {
    $coordinator = User::factory()->coordinator()->create();

    $this->migration->up();
    $this->migration->up();

    $this->assertDatabaseCount('users', 1);
    $this->assertModelExists($coordinator);
});

test('retiring roles leaves both demos intact when an unexpected retired account exists', function () {
    DB::table('users')->insert([
        'name' => 'Other Staff Member',
        'username' => 'otherstaff',
        'email' => 'otherstaff@strms.test',
        'role' => 'committee',
        'password' => 'unused',
    ]);

    expect(fn () => $this->migration->up())->toThrow(RuntimeException::class, 'has a retired role');

    $this->assertDatabaseCount('users', 3);
});

test('retiring roles preserves both demos and linked records when either is referenced', function () {
    $affairsId = DB::table('users')->where('username', 'affairs')->value('id');
    DB::table('notifications')->insert(['user_id' => $affairsId, 'notification_message' => 'Keep this record']);

    expect(fn () => $this->migration->up())->toThrow(RuntimeException::class, 'linked records in notifications');

    $this->assertDatabaseCount('users', 2);
    $this->assertDatabaseHas('notifications', ['user_id' => $affairsId]);
});
