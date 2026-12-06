<?php

namespace App\Http\Controllers\Lecturer;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityRosterController extends Controller
{
    public function index(Request $request): View
    {
        $activities = Activity::forLecturerRoster($this->activeProfileId($request))
            ->latest('activity_date')
            ->orderByDesc('id')
            ->paginate(15);

        return view('lecturer.activities.index', compact('activities'));
    }

    public function show(Request $request, Activity $activity): View
    {
        $profileId = $this->activeProfileId($request);
        $isActivityLecturer = (int) $activity->accompanying_id === $profileId;
        $roster = $activity->participations()
            ->when(! $isActivityLecturer, fn ($participations) => $participations->where('accompanying_id', $profileId));

        $registered = (clone $roster)->count();
        abort_unless($isActivityLecturer || $registered > 0, 403);

        $submitted = (clone $roster)->withEvidence()->count();
        $participations = $roster->with('student.user')->oldest()->orderBy('id')->paginate(20, total: $registered);

        return view('lecturer.activities.show', compact('activity', 'participations', 'registered', 'submitted', 'isActivityLecturer'));
    }

    private function activeProfileId(Request $request): int
    {
        $profile = $request->user()->accompanyingLecturer;
        abort_unless($profile?->is_active, 403);

        return $profile->id;
    }
}
