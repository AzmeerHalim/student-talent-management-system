<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\FacultyReportRequest;
use App\Models\StudentProfile;
use Illuminate\Support\Carbon;

class ReportsController extends Controller
{
    public function index(FacultyReportRequest $request)
    {
        $filters = $request->filters();
        $hasDateFilter = isset($filters['date_from']) || isset($filters['date_to']);
        $programmes = StudentProfile::whereNotNull('programme')->distinct()->pluck('programme')
            ->map(fn (string $programme) => StudentProfile::PROGRAMMES[$programme] ?? $programme)
            ->filter()->unique()->sort()->values();

        $approved = $request->achievements()->where('achievements.status', 'approved');
        $programmeStats = (clone $approved)
            ->join('student_profiles', 'student_profiles.id', '=', 'achievements.student_id')
            ->select('student_profiles.programme')
            ->selectRaw('SUM(achievements.score) as points')
            ->groupBy('student_profiles.programme')
            ->get()
            ->groupBy(fn ($row) => StudentProfile::PROGRAMMES[$row->programme] ?? $row->programme ?? 'Unspecified')
            ->map(fn ($rows, $programme) => [
                'programme' => $programme,
                // Short axis label: the course code for official programmes, otherwise the stored name.
                'label' => array_search($programme, StudentProfile::PROGRAMMES, true) ?: $programme,
                'score' => $rows->sum('points'),
            ])
            ->sortKeys()
            ->values();

        $month = now()->startOfMonth();
        $pointsByMonth = $approved
            ->when(! $hasDateFilter, fn ($query) => $query->where('created_at', '>=', $month->copy()->subMonths(11)))
            ->get(['created_at', 'score'])
            ->groupBy(fn ($achievement) => $achievement->created_at->format('Y-m'))
            ->map(fn ($achievements) => $achievements->sum('score'));

        $monthlyData = $hasDateFilter
            ? $pointsByMonth->sortKeys()->map(fn ($points, $key) => [
                'label' => Carbon::createFromFormat('!Y-m', $key)->format('M Y'),
                'score' => $points,
            ])->values()
            : collect(range(11, 0))->map(function (int $offset) use ($month, $pointsByMonth) {
                $date = $month->copy()->subMonths($offset);

                return ['label' => $date->format('M Y'), 'score' => $pointsByMonth->get($date->format('Y-m'), 0)];
            });

        return view('admin.reports', compact('programmeStats', 'monthlyData', 'filters', 'programmes', 'hasDateFilter'));
    }

    public function export(FacultyReportRequest $request)
    {
        // Keep the legacy approved-achievement CSV available at its original URL.
        $achievements = $request->achievements()->with('student.user', 'category')
            ->where('achievements.status', 'approved')
            ->latest()
            ->get();

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="achievements-report.csv"',
        ];

        $callback = function () use ($achievements) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Student', 'Matric No', 'Programme', 'Achievement', 'Category', 'Level', 'Points', 'Date']);

            foreach ($achievements as $a) {
                fputcsv($file, [
                    $a->student->user->name,
                    $a->student->matric_no,
                    $a->student->programme,
                    $a->title,
                    $a->category?->name,
                    $a->level,
                    $a->score,
                    $a->created_at->format('Y-m-d'),
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
