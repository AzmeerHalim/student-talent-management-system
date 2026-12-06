<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\Category;
use App\Models\ProgrammeReport;
use App\Models\StudentProfile;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProgrammeReporting
{
    public const MONEY_FIELDS = [
        'hep' => 'HEP (TAP 15109)',
        'sponsorship' => 'Tajaan',
        'contribution' => 'Sumbangan Luar',
        'fees' => 'Yuran Komitmen',
        'allocation' => 'Peruntukan Diluluskan',
    ];

    public function roster(Activity $activity): Builder
    {
        return StudentProfile::query()->with('user')
            ->leftJoin('programme_attendees as attendance', function ($join) use ($activity) {
                $join->on('attendance.student_profile_id', '=', 'student_profiles.id')
                    ->where('attendance.activity_id', '=', $activity->id);
            })
            ->select('student_profiles.*', 'attendance.present', 'attendance.committee_role')
            ->withExists(['participations as registered' => fn ($query) => $query->where('activity_id', $activity->id)])
            ->where(fn ($query) => $query
                ->whereHas('participations', fn ($rows) => $rows->where('activity_id', $activity->id))
                ->orWhereNotNull('attendance.committee_role'))
            ->orderBy('student_profiles.matric_no')->orderBy('student_profiles.id');
    }

    public function rows(Collection $students): Collection
    {
        return $students->map(fn (StudentProfile $student) => [
            'name' => $student->user?->name ?? $student->student_name ?? $student->matric_no,
            'matric' => $student->matric_no,
            'committee_role' => $student->committee_role,
        ])->values();
    }

    public function registered(Activity $activity): Collection
    {
        return $this->rows($this->roster($activity)
            ->whereHas('participations', fn ($rows) => $rows->where('activity_id', $activity->id))->get());
    }

    public function blockers(Activity $activity, ProgrammeReport $report): array
    {
        $details = $report->details ?? [];
        $disk = Storage::disk('local');
        $blockers = [];

        if (! $activity->hasEnded()) {
            $blockers[] = __('The programme must end before the report can be finalised.');
        }
        if (! $activity->paperwork_path || ! $disk->exists($activity->paperwork_path)
            || ! $activity->category?->reportingCoreArea()?->official_code || ! $activity->gritt_outcome || blank($activity->location)) {
            $blockers[] = __('Add the approved paperwork, location, official activity category and GRITT outcome in Edit Activity.');
        }
        if ($this->roster($activity)->whereNull('attendance.present')->exists()) {
            $blockers[] = __('Mark attendance for every registered student.');
        }
        if (collect(['report_category', 'summary', 'objectives', 'impact', 'improvements', 'reporting_month', 'campus'])
            ->contains(fn ($field) => blank($details[$field] ?? null))) {
            $blockers[] = __('Complete the report category, campus, reporting month, summary, objectives, impact and improvements.');
        }
        if (empty($details['schedule'])) {
            $blockers[] = __('Add at least one programme itinerary entry.');
        }
        if (count($details['photos'] ?? []) !== 4 || collect($details['photos'] ?? [])->contains(fn ($path) => ! $disk->exists($path))) {
            $blockers[] = __('Upload all four programme photos.');
        }
        if (! isset($details['cost']) || $this->cents($details['cost']) !== $this->expenseCents($details)) {
            $blockers[] = __('Enter the actual cost, including zero for a free programme, and make sure it matches the expense entries.');
        }

        return $blockers;
    }

    public function snapshot(Activity $activity, ProgrammeReport $report, string $coordinator): array
    {
        $coreArea = $activity->category->reportingCoreArea();
        $roster = $this->roster($activity)->get();
        $present = $roster->filter(fn ($student) => (bool) $student->present);
        $details = $report->details;
        $expenses = $this->expenseCents($details);
        $income = collect(self::MONEY_FIELDS)->except('allocation')->keys()
            ->sum(fn ($field) => $this->cents($details[$field] ?? 0));

        return [
            'activity' => [
                'name' => $activity->activity_name,
                'organizer' => $activity->organizer,
                'location' => $activity->location,
                'starts_on' => $activity->activity_date->toDateString(),
                'ends_on' => ($activity->activity_end_date ?? $activity->activity_date)->toDateString(),
                'category_code' => $coreArea->official_code,
                'category' => $coreArea->name,
                'gritt' => $activity->gritt_outcome,
                'lecturer' => $activity->accompanyingLecturer?->lecturer_name,
            ],
            'categories' => Category::official()->pluck('name', 'official_code')->all(),
            'participants' => $this->rows($present->filter(fn ($student) => (bool) $student->registered))->all(),
            'committee' => $this->rows($roster->filter(fn ($student) => filled($student->committee_role)))->all(),
            'hepa_roster' => $this->rows($present)->unique('matric')->values()->all(),
            'details' => $details,
            'income' => $income / 100,
            'expenses' => $expenses / 100,
            'balance' => ($income - $expenses) / 100,
            'coordinator' => $coordinator,
            'finalised_on' => today(Activity::TIMEZONE)->toDateString(),
        ];
    }

    public function updateAttendance(Activity $activity, int $student, ?bool $present, ?string $committeeRole): void
    {
        $key = ['activity_id' => $activity->id, 'student_profile_id' => $student];
        if ($present === null && $committeeRole === null) {
            DB::table('programme_attendees')->where($key)->delete();

            return;
        }

        DB::table('programme_attendees')->upsert(
            [$key + ['present' => $present ?? false, 'committee_role' => $committeeRole]],
            ['activity_id', 'student_profile_id'],
            ['present', 'committee_role']
        );
    }

    private function expenseCents(array $details): int
    {
        return collect($details['expenses'] ?? [])->sum(fn ($expense) => $this->cents($expense['amount']));
    }

    private function cents(string|int|float $value): int
    {
        return (int) round((float) $value * 100);
    }
}
