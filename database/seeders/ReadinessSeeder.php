<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Activity;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class ReadinessSeeder extends Seeder
{
    public function run(): void
    {
        $password = getenv('TALENTSYS_LOAD_PASSWORD');
        if (! app()->environment('testing') || ! is_string($password) || strlen($password) < 16 || User::exists()) {
            throw new RuntimeException('Use an empty testing database and set TALENTSYS_LOAD_PASSWORD to at least 16 characters.');
        }

        $this->call(DemoSeeder::class);
        $hash = Hash::make($password);
        $programmes = array_values(StudentProfile::PROGRAMMES);

        $template = Activity::where('activity_name', 'Cybersecurity Workshop')->sole();
        $paperwork = dirname($template->paperwork_path).'/readiness-registration.pdf';
        if (! Storage::disk('local')->copy($template->paperwork_path, $paperwork)) {
            throw new RuntimeException('Could not prepare the load-test activity paperwork.');
        }

        $activity = DB::transaction(function () use ($hash, $programmes, $template, $paperwork) {
            foreach (range(1, 500) as $number) {
                $matric = sprintf('LT%06d', 240000 + $number);
                User::create([
                    'name' => "Readiness Student {$number}",
                    'username' => strtolower($matric),
                    'email' => "{$matric}@student.talentsys",
                    'email_verified_at' => now(),
                    'password' => $hash,
                    'role' => UserRole::Student,
                ])->studentProfile()->create([
                    'student_name' => "Readiness Student {$number}",
                    'matric_no' => $matric,
                    'programme' => $programmes[($number - 1) % count($programmes)],
                    'faculty' => 'FSKTM',
                    'year' => ($number - 1) % 4 + 1,
                    'student_status' => 'active',
                    'status' => 'active',
                    'skills' => ['Cybersecurity', 'Teamwork'],
                    'interests' => ['Competitions'],
                ]);
            }

            $activity = $template->replicate();
            $activity->fill([
                'activity_name' => 'Readiness registration rehearsal',
                'max_participants' => 50,
                'paperwork_path' => $paperwork,
            ])->save();

            return $activity;
        });

        $this->command?->info("Seeded 500 test logins. Capacity test activity ID: {$activity->id}.");
    }
}
