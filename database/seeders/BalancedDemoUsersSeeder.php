<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Cluster;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class BalancedDemoUsersSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $staffAccounts = [
            ['name' => 'Talent Coordinator',     'username' => 'coordinator', 'email' => 'coordinator@strms.test', 'role' => UserRole::Coordinator],
            ['name' => 'Accompanying Lecturer',  'username' => 'lecturer',    'email' => 'lecturer@strms.test',    'role' => UserRole::Lecturer],
            ['name' => 'ITC Admin',              'username' => 'itcadmin',    'email' => 'itcadmin@strms.test',    'role' => UserRole::ItcAdmin],
        ];

        foreach ($staffAccounts as $account) {
            User::updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'username' => $account['username'],
                    'password' => Hash::make('password'),
                    'role' => $account['role']->value,
                    'email_verified_at' => $now,
                ],
            );
        }

        $studentAccounts = [
            ['username' => 'student',      'email' => 'student@strms.test',              'matric' => 'A123456',  'name' => 'Student Demo',     'programme' => 'Bachelor of Computer Science (Software Engineering)',    'year' => 3, 'talent' => 'Full-Stack Web Development'],
            ['username' => 'azmeerhalim',  'email' => 'azmeerhalim2004@gmail.com',       'matric' => 'DI240001', 'name' => 'Azmeer Halim',     'programme' => 'Bachelor of Computer Science (Software Engineering)',    'year' => 2, 'talent' => 'Full-Stack Web Development'],
            ['username' => 'halimawi',     'email' => 'halimawi6225@gmail.com',          'matric' => 'DI240002', 'name' => 'Halim Awi',        'programme' => 'Bachelor of Computer Science (Information Security)',   'year' => 2, 'talent' => 'Cyber Security & Network Infrastructure'],
            ['username' => 'di240013',     'email' => 'di240013@student.uthm.edu.my',    'matric' => 'DI240013', 'name' => 'Student DI240013', 'programme' => 'Bachelor of Computer Science (Web Technology)',          'year' => 1, 'talent' => 'Web & Mobile Application Design'],
        ];

        $clusters = Cluster::all();

        foreach ($studentAccounts as $account) {
            $user = User::updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'username' => $account['username'],
                    'password' => Hash::make('password'),
                    'role' => UserRole::Student->value,
                    'email_verified_at' => $now,
                ],
            );

            StudentProfile::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'student_name' => $account['name'],
                    'matric_no' => $account['matric'],
                    'ic_number' => '0101010'.str_pad((string) random_int(0, 99999), 5, '0', STR_PAD_LEFT),
                    'phone' => '012'.str_pad((string) random_int(0, 99999999), 8, '0', STR_PAD_LEFT),
                    'programme' => $account['programme'],
                    'year' => $account['year'],
                    'talent' => $account['talent'],
                    'student_status' => 'active',
                    'status' => 'active',
                    'cgpa' => round(random_int(250, 400) / 100, 2),
                    'faculty' => 'FSKTM',
                    'department' => collect(['Software Engineering', 'Information Security', 'Multimedia', 'Web Technology'])->random(),
                    'cluster_id' => $clusters->isNotEmpty() ? $clusters->random()->id : null,
                    'skills' => ['PHP', 'Laravel', 'JavaScript'],
                    'interests' => ['Hackathons', 'Open Source'],
                ],
            );
        }

        $this->command->info('Seeded '.User::count().' users:');
        $rows = User::query()
            ->selectRaw('role, COUNT(*) as c')
            ->groupBy('role')
            ->orderBy('role')
            ->get();
        foreach ($rows as $row) {
            $roleValue = $row->role instanceof UserRole ? $row->role->value : (string) $row->role;
            $this->command->info("  {$roleValue}: {$row->c}");
        }
    }
}
