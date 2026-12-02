<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Achievement;
use App\Models\Category;
use App\Models\Participation;
use App\Models\StudentProfile;
use Illuminate\Database\Eloquent\Builder;

class DashboardController extends Controller
{
    public function index()
    {
        $students = StudentProfile::with('user')
            ->withSum(['achievements as approved_points' => fn (Builder $query) => $query->where('status', 'approved')], 'score')
            ->get();

        return view('admin.dashboard', [
            'totalStudents' => $students->count(),
            'totalAchievements' => Achievement::count(),
            'readyAchievements' => Achievement::awaitingCoordinatorReview()->count(),
            'readyParticipations' => Participation::awaitingCoordinatorReview()->count(),
            'totalScore' => $students->sum('approved_points'),
            'programmeStats' => $students->groupBy(fn (StudentProfile $student) => $student->programme ?: 'Unspecified')
                ->map(fn ($programmeStudents, $programme) => ['programme' => $programme, 'score' => $programmeStudents->sum('approved_points')])
                ->values(),
            'categoryStats' => Category::withCount('achievements')->orderBy('name')->get()
                ->map(fn (Category $category) => ['name' => $category->name, 'count' => $category->achievements_count]),
            'recentPending' => Achievement::with('student.user')->awaitingCoordinatorReview()->oldest('lecturer_reviewed_at')->take(5)->get(),
            'topStudents' => $students->filter(fn (StudentProfile $student) => $student->approved_points > 0)
                ->sortBy([['approved_points', 'desc'], ['id', 'asc']])->take(3)->values(),
        ]);
    }
}
