<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\StudentProfile;
use Illuminate\Support\Collection;

class ProgrammeReporting
{
    public function registered(Activity $activity): Collection
    {
        return StudentProfile::with('user')
            ->whereHas('participations', fn ($rows) => $rows->where('activity_id', $activity->id))
            ->orderBy('matric_no')->orderBy('id')->get()
            ->map(fn (StudentProfile $student) => [
                'name' => $student->user?->name ?? $student->student_name ?? $student->matric_no,
                'matric' => $student->matric_no,
            ])->values();
    }
}
