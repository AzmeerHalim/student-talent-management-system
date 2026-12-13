<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\AccompanyingLecturer;
use App\Models\Activity;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class AccompanyingLecturerSeeder extends Seeder
{
    public function run(): void
    {
        $directory = require __DIR__.'/data/fsktm-directory.php';
        $useDemoPassword = app()->environment('local', 'testing');

        $counts = DB::transaction(function () use ($directory, $useDemoPassword) {
            $facultyIds = [];
            $imported = 0;
            $updatedAddresses = 0;
            foreach ($directory as $department => $staff) {
                foreach ($staff as $name => [$alias, $teachingFaculty]) {
                    $username = 'fsktm-'.Str::slug($name);
                    $email = $alias.'@talentsys.fsktm';
                    $previousEmail = $username.'@talentsys.fsktm';
                    $accounts = User::whereIn('email', [$email, $previousEmail])->lockForUpdate()->get();
                    $user = $accounts->first();

                    if ($accounts->count() > 1 || ($user && ! $user->isLecturer())) {
                        throw new RuntimeException("Conflicting accounts for directory address {$email}.");
                    }

                    if (! $user) {
                        $user = User::create([
                            'name' => $name,
                            'username' => $username,
                            'email' => $email,
                            'password' => $useDemoPassword ? 'password' : Str::random(40),
                            'role' => UserRole::Lecturer,
                        ]);
                    } elseif (strcasecmp($user->email, $previousEmail) === 0) {
                        $user->email = $email;
                        if ($useDemoPassword) {
                            $user->password = 'password';
                        }
                        $user->save();
                        $updatedAddresses++;
                    }

                    $profile = $user->accompanyingLecturer()->updateOrCreate([], [
                        'lecturer_name' => $name,
                        'lecturer_email' => $email,
                        'department' => $department,
                        'is_active' => true,
                    ]);

                    if ($teachingFaculty) {
                        $facultyIds[$name] = $profile->id;
                    }
                    $imported++;
                }
            }

            ksort($facultyIds, SORT_NATURAL | SORT_FLAG_CASE);
            $facultyIds = array_values($facultyIds);

            $oldEmails = ['lecturer@strms.test'];
            foreach (range(1, 5) as $i) {
                $oldEmails[] = "lecturer{$i}@strms.test";
            }
            $retired = AccompanyingLecturer::whereIn('lecturer_email', $oldEmails);
            $retiredIds = $retired->pluck('id');

            $activities = Activity::query()
                ->where(fn (Builder $query) => $query->whereIn('accompanying_id', $retiredIds)->orWhereNull('accompanying_id'))
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $registrations = 0;
            foreach ($activities as $index => $activity) {
                $lecturerId = $facultyIds[$index % count($facultyIds)];
                $activity->update(['accompanying_id' => $lecturerId]);

                // Registrations with evidence use the Coordinator's audited reassignment flow.
                $registrations += $activity->participations()
                    ->where(fn (Builder $query) => $query->whereIn('accompanying_id', $retiredIds)->orWhereNull('accompanying_id'))
                    ->where('participation_status', 'pending')
                    ->where('lecturer_status', 'pending')
                    ->where('coordinator_status', 'pending')
                    ->whereNot(fn (Builder $query) => $query->withEvidence())
                    ->update(['accompanying_id' => $lecturerId]);
            }

            return [
                'imported' => $imported,
                'updated_addresses' => $updatedAddresses,
                'retired' => $retired->where('is_active', true)->update(['is_active' => false]),
                'activities' => $activities->count(),
                'registrations' => $registrations,
            ];
        }, attempts: 3);

        $this->command?->info("Synced {$counts['imported']} directory profiles, updated {$counts['updated_addresses']} existing addresses, and retired {$counts['retired']} demo profiles.");
        $this->command?->info("Updated {$counts['activities']} activities and {$counts['registrations']} registrations awaiting proof.");
    }
}
