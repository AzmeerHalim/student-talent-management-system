<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Achievement;
use App\Models\Category;
use App\Models\Participation;
use App\Models\StudentProfile;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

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
            'programmeStats' => $this->programmeStats($students),
            'categoryStats' => Category::selectable()->has('achievements')->withCount('achievements')->orderBy('name')->get()
                ->map(fn (Category $category) => ['name' => $category->displayName(), 'count' => $category->achievements_count]),
            'recentPending' => Achievement::with('student.user')->awaitingCoordinatorReview()->oldest('lecturer_reviewed_at')->take(5)->get(),
            'topStudents' => $students->filter(fn (StudentProfile $student) => $student->approved_points > 0)
                ->sortBy([['approved_points', 'desc'], ['id', 'asc']])->take(3)->values(),
        ]);
    }

    private function programmeStats(Collection $students): Collection
    {
        $programmes = StudentProfile::PROGRAMMES;
        $codesByName = array_change_key_case(array_flip($programmes));
        $groups = $students->groupBy(function (StudentProfile $student) use ($programmes, $codesByName) {
            $programme = trim((string) $student->programme);
            $code = strtoupper($programme);

            return match (true) {
                $programme === '' => 'unspecified',
                isset($programmes[$code]) => $code,
                default => $codesByName[strtolower($programme)] ?? 'other',
            };
        });

        return collect($programmes + ['other' => __('Other'), 'unspecified' => __('Unspecified')])
            ->only($groups->keys()->all())
            ->map(fn (string $programme, string $code) => [
                'code' => $code,
                'label' => match ($code) {
                    'other' => __('Other'),
                    'unspecified' => '—',
                    default => $code,
                },
                'programme' => $programme,
                'score' => $groups[$code]->sum('approved_points'),
            ])
            ->values();
    }
}
