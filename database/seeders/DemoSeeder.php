<?php

namespace Database\Seeders;

use App\Enums\AchievementOutcome;
use App\Enums\UserRole;
use App\Models\AccompanyingLecturer;
use App\Models\Achievement;
use App\Models\Activity;
use App\Models\Category;
use App\Models\Participation;
use App\Models\StudentAward;
use App\Models\StudentProfile;
use App\Models\User;
use App\Services\MeritService;
use App\Services\NotificationService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class DemoSeeder extends Seeder
{
    private const LEVELS = ['faculty', 'university', 'national', 'international'];

    private string $folder;

    private string $pdf;

    private string $photo;

    /** @var array<array{string, string}> */
    private array $writtenFiles = [];

    public function run(): void
    {
        $this->assertDemoDatabase();
        $this->folder = 'talentsys-demo-'.Str::uuid();
        $this->writtenFiles = [];
        $this->pdf = app('dompdf.wrapper')
            ->loadHTML('<h1>Programme Record</h1><p>Activity documentation and participation reference.</p>')
            ->output();
        $this->photo = file_get_contents(__DIR__.'/data/demo-evidence.png');
        $password = Hash::make('password');

        try {
            DB::transaction(function () use ($password) {
                $this->assertDemoDatabase();
                $coordinator = User::create([
                    'name' => 'Talent Coordinator',
                    'username' => 'coordinator',
                    'email' => 'coordinator@strms.test',
                    'email_verified_at' => now(),
                    'password' => $password,
                    'role' => UserRole::Coordinator,
                ]);
                $itc = User::create([
                    'name' => 'ITC Admin',
                    'username' => 'itcadmin',
                    'email' => 'itcadmin@strms.test',
                    'email_verified_at' => now(),
                    'password' => $password,
                    'role' => UserRole::ItcAdmin,
                ]);
                $this->call(AccompanyingLecturerSeeder::class);

                // The bulk historical import recalculates merit once after all records are present.
                Achievement::withoutEvents(fn () => $this->seedCohort($coordinator, $itc, $password));
                app(MeritService::class)->recomputeAll();
            });
        } catch (Throwable $error) {
            foreach ($this->writtenFiles as [$disk, $path]) {
                Storage::disk($disk)->delete($path);
            }
            throw $error;
        }

        $this->command?->info('Seeded 96 demo students, 24 activities, 192 participations, 208 achievements, and 8 awards.');
    }

    private function assertDemoDatabase(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('The demo seeder is available in local and testing environments.');
        }

        if (User::exists() || StudentProfile::exists() || Activity::exists()) {
            throw new RuntimeException('The demo seeder requires a clean, migrated database. Create a separate database for the demo.');
        }
    }

    private function seedCohort(User $coordinator, User $itc, string $password): void
    {
        $activityTopics = require __DIR__.'/data/demo-activities.php';
        $programmes = array_values(StudentProfile::PROGRAMMES);
        $categories = Category::official()->pluck('id', 'official_code');
        $lecturers = AccompanyingLecturer::assignable()->orderBy('id')->get();
        $lecturersByAlias = $lecturers->keyBy('lecturer_email');
        $today = today(Activity::TIMEZONE);

        if ($categories->count() !== 16) {
            throw new RuntimeException('Run the migrations to install the official activity categories before seeding the demo.');
        }

        foreach ($activityTopics as $groupIndex => [$name, $skill, $category]) {
            $lecturer = $groupIndex === 0 ? $lecturersByAlias['zubaile@talentsys.fsktm'] : $lecturers[$groupIndex];
            $activity = $this->createActivity($name, $skill, $categories[$category], $lecturer, $itc, $today->copy()->subDays(9 + $groupIndex * 3), false, $groupIndex);
            $upcoming = [
                $this->createActivity("{$skill} Workshop", $skill, $categories[$category], $lecturer, $itc, $today->copy()->addDays(7 + $groupIndex), true, $groupIndex),
                $this->createActivity("{$skill} Showcase", $skill, $categories[$category], $lecturer, $itc, $today->copy()->addDays(19 + $groupIndex), true, $groupIndex + 1),
            ];

            for ($index = 0; $index < 12; $index++) {
                $serial = $groupIndex * 12 + $index;
                $matric = sprintf('DI%06d', 240013 + $serial);
                $student = $this->createStudent($matric, $programmes[$serial % count($programmes)], $skill, $index, $groupIndex, $password);
                $future = $upcoming[$index % count($upcoming)];
                $future->participations()->create([
                    'student_id' => $student->id,
                    'accompanying_id' => $future->accompanying_id,
                    'participation_role' => 'Participant',
                ]);
                $this->seedParticipation($student, $activity, $lecturer, $coordinator, $index % 6, AchievementOutcome::cases()[($index + $groupIndex) % 4]);

                foreach (['Campus Talent Showcase', 'Interfaculty Skills Challenge'] as $entry => $title) {
                    $reviewer = $matric === 'DI240018' && $entry === 0
                        ? $lecturersByAlias['zubaile@talentsys.fsktm']
                        : $lecturers[($serial * 2 + $entry) % $lecturers->count()];
                    $this->seedSelfSubmission($student, $activity, $coordinator, $reviewer, $title, $categories[1 + ($serial + $entry) % 16], $serial, $entry);
                }

                if ($index === 3) {
                    $award = StudentAward::create([
                        'student_id' => $student->id,
                        'award_name' => 'Faculty Achievement Recognition',
                        'award_category' => 'FSKTM',
                        'award_date' => $today,
                        'description' => 'In recognition of contributions to faculty activities.',
                        'recommended_by' => $coordinator->id,
                    ]);
                    app(NotificationService::class)->send($student->user_id, "You received the award \"{$award->award_name}\".", 'student_award', route('student.awards.index'));
                }
            }
        }
    }

    private function createActivity(string $name, string $skill, int $category, AccompanyingLecturer $lecturer, User $itc, Carbon $date, bool $open, int $index): Activity
    {
        return Activity::create([
            'activity_name' => $name,
            'activity_type' => $open ? 'Workshop' : 'Competition',
            'activity_date' => $date,
            'activity_end_date' => $date,
            'registration_deadline' => $date->copy()->subDay(),
            'organizer' => 'FSKTM, UTHM',
            'category_id' => $category,
            'activity_level' => self::LEVELS[$index % count(self::LEVELS)],
            'accompanying_id' => $lecturer->id,
            'description' => $open
                ? "Participants develop their {$skill} skills through practical activities and peer feedback."
                : "Participants apply their {$skill} skills to a challenge and present their work.",
            'location' => 'UTHM Parit Raja',
            'created_by' => $itc->id,
            'is_open' => $open,
            'max_participants' => 30,
            'required_talents' => [$skill],
            'gritt_outcome' => array_keys(Activity::GRITT_OUTCOMES)[$index % count(Activity::GRITT_OUTCOMES)],
            'paperwork_path' => $this->write('local', 'programme-paperwork', Str::slug($name).'.pdf', $this->pdf),
            'paperwork_required' => true,
        ]);
    }

    private function createStudent(string $matric, string $programme, string $skill, int $index, int $groupIndex, string $password): StudentProfile
    {
        $givenNames = ['Aina', 'Haziq', 'Mei Ling', 'Farhan', 'Kavitha', 'Irfan', 'Nur Alya', 'Daniel', 'Syafiqah', 'Jia Wei', 'Arjun', 'Sofea'];
        $familyNames = ['Rahman', 'Ismail', 'Tan', 'Azman', 'Raman', 'Zulkifli', 'Hassan', 'Lim', 'Hamid', 'Wong', 'Kumar', 'Yusof'];
        $name = $givenNames[$index].' '.$familyNames[($index + $groupIndex) % count($familyNames)];
        $user = User::create([
            'name' => $name,
            'username' => strtolower($matric),
            'email' => $matric.'@student.talentsys',
            'email_verified_at' => now(),
            'role' => UserRole::Student,
            'password' => $password,
        ]);

        return $user->studentProfile()->create([
            'student_name' => $name,
            'matric_no' => $matric,
            'programme' => $programme,
            'faculty' => 'FSKTM',
            'year' => 1 + $index % 4,
            'student_status' => 'active',
            'status' => 'active',
            'skills' => [$skill, $index % 2 ? 'Event Management' : 'Teamwork'],
            'interests' => [$index % 2 ? 'Volunteering' : 'Innovation', 'Competitions'],
        ]);
    }

    private function seedParticipation(StudentProfile $student, Activity $activity, AccompanyingLecturer $lecturer, User $coordinator, int $stage, AchievementOutcome $outcome): void
    {
        $day = $activity->activity_date;
        $notes = 'Please add evidence that identifies the programme and the participant.';
        $participation = $activity->participations()->make([
            'student_id' => $student->id,
            'accompanying_id' => $lecturer->id,
            'participation_role' => 'Participant',
        ]);

        if ($stage > 0) {
            [$pdf, $photo] = $this->writeProof($student->matric_no.'-participation');
            $participation->fill(['outcome' => $outcome, 'certificate_path' => $pdf, 'event_photo_paths' => [$photo]]);
        }
        if ($stage >= 2) {
            $participation->fill([
                'lecturer_status' => $stage === 5 ? 'rejected' : 'verified',
                'lecturer_reviewed_by' => $lecturer->user_id,
                'lecturer_reviewed_at' => $day->copy()->addDays(2),
                'lecturer_notes' => $stage === 5 ? $notes : null,
            ]);
        }
        if (in_array($stage, [3, 4], true)) {
            $participation->fill([
                'coordinator_status' => $stage === 3 ? 'approved' : 'rejected',
                'coordinator_reviewed_by' => $coordinator->id,
                'coordinator_reviewed_at' => $day->copy()->addDays(3),
                'coordinator_notes' => $stage === 4 ? $notes : null,
                'verified_by' => $coordinator->id,
                'verified_at' => $day->copy()->addDays(3),
            ]);
        }
        $participation->fill(match ($stage) {
            3 => ['participation_status' => 'verified'],
            4, 5 => ['participation_status' => 'rejected', 'rejection_reason' => $notes],
            default => ['participation_status' => 'pending'],
        });
        $participation->forceFill(['created_at' => $day->copy()->subDays(2)])->save();

        if ($stage === 3) {
            $this->creditParticipation($participation, $activity);
        }
    }

    private function creditParticipation(Participation $participation, Activity $activity): void
    {
        Achievement::create([
            'student_id' => $participation->student_id,
            'participation_id' => $participation->id,
            'title' => 'Participation: '.$activity->activity_name,
            'event_name' => $activity->activity_name,
            'organizer' => $activity->organizer,
            'location' => $activity->location,
            'date_achieved' => $activity->activity_date,
            'category_id' => $activity->category_id,
            'level' => $participation->achievementLevel(),
            'outcome' => $participation->outcome,
            'score' => $participation->approvalScore(),
            'status' => 'approved',
            'accompanying_id' => $participation->accompanying_id,
            'lecturer_status' => 'verified',
            'lecturer_reviewed_by' => $participation->lecturer_reviewed_by,
            'lecturer_reviewed_at' => $participation->lecturer_reviewed_at,
            'coordinator_status' => 'approved',
            'coordinator_reviewed_by' => $participation->coordinator_reviewed_by,
            'coordinator_reviewed_at' => $participation->coordinator_reviewed_at,
            'reviewed_by' => $participation->coordinator_reviewed_by,
            'reviewed_at' => $participation->coordinator_reviewed_at,
            'certificate' => $participation->certificate_path,
            'event_photo_paths' => $participation->event_photo_paths,
        ]);
    }

    private function seedSelfSubmission(StudentProfile $student, Activity $activity, User $coordinator, AccompanyingLecturer $lecturer, string $title, int $category, int $serial, int $entry): void
    {
        [$pdf, $photo] = $this->writeProof($student->matric_no."-submission-{$entry}");
        $stage = ($serial + $entry) % 6;
        $day = $activity->activity_date;
        $direct = $stage === 1 && $serial >= 48;
        $approved = in_array($stage, [3, 4], true);
        $rejected = $stage === 5;
        $decided = $approved || $rejected;
        $level = self::LEVELS[($serial + $entry) % count(self::LEVELS)];
        $outcome = AchievementOutcome::cases()[($serial + $entry * 2) % 4];
        $notes = $rejected ? 'Please upload a clearer copy of the certificate.' : null;

        Achievement::create([
            'student_id' => $student->id,
            'title' => $title,
            'event_name' => $title,
            'organizer' => "{$student->faculty} Student Society",
            'location' => $activity->location,
            'date_achieved' => $day->copy()->subDays($entry + 2),
            'description' => "Submitted for recognition of participation in {$title}.",
            'category_id' => $category,
            'level' => $level,
            'outcome' => $outcome,
            'status' => $approved ? 'approved' : ($rejected ? 'rejected' : 'pending'),
            'score' => $approved ? AchievementOutcome::pointsFor($level, $outcome) : 0,
            'requires_lecturer_review' => ! $direct,
            'accompanying_id' => $direct ? null : $lecturer->id,
            'programme_contact_phone' => $direct ? '0100000000' : null,
            'lecturer_status' => $stage >= 2 ? 'verified' : 'pending',
            'lecturer_reviewed_by' => $stage >= 2 ? $lecturer->user_id : null,
            'lecturer_reviewed_at' => $stage >= 2 ? $day->copy()->addDay() : null,
            'coordinator_status' => $approved ? 'approved' : ($rejected ? 'rejected' : 'pending'),
            'coordinator_reviewed_by' => $decided ? $coordinator->id : null,
            'coordinator_reviewed_at' => $decided ? $day->copy()->addDays(2) : null,
            'reviewed_by' => $decided ? $coordinator->id : null,
            'reviewed_at' => $decided ? $day->copy()->addDays(2) : null,
            'coordinator_notes' => $notes,
            'rejection_reason' => $notes,
            'certificate' => $pdf,
            'event_photo_paths' => [$photo],
        ]);
    }

    private function writeProof(string $key): array
    {
        return [
            $this->write('local', 'certificates', "{$key}.pdf", $this->pdf),
            $this->write('local', 'event_photos', "{$key}.png", $this->photo),
        ];
    }

    private function write(string $disk, string $directory, string $name, string $contents): string
    {
        $path = "{$directory}/{$this->folder}/{$name}";
        if (! Storage::disk($disk)->put($path, $contents)) {
            throw new RuntimeException("Could not write demo file {$path}.");
        }
        $this->writtenFiles[] = [$disk, $path];

        return $path;
    }
}
