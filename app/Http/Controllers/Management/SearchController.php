<?php

namespace App\Http\Controllers\Management;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Cluster;
use App\Models\StudentProfile;
use App\Services\NotificationService;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function __construct(private NotificationService $notifications) {}

    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'programme' => ['nullable', 'string', 'max:255'],
            'year' => ['nullable', 'integer', 'between:1,4'],
            'cluster' => ['nullable', 'integer'],
        ]);
        $clusterId = $filters['cluster'] ?? null;
        $query = StudentProfile::with(['user', 'cluster'])
            ->where('student_status', 'active')
            ->whereHas('user', fn ($user) => $user->where('role', UserRole::Student->value))
            ->withSum(['achievements as approved_points' => fn ($achievements) => $achievements->where('status', 'approved')], 'score');

        if ($clusterId !== null) {
            $query->where('cluster_id', $clusterId);
        }

        if (isset($filters['q'])) {
            $q = $filters['q'];
            $query->where(function ($qb) use ($q) {
                $qb->whereHas('user', fn ($u) => $u->where('name', 'like', "%{$q}%"))
                    ->orWhere('matric_no', 'like', "%{$q}%")
                    ->orWhere('talent', 'like', "%{$q}%")
                    ->orWhere('skills', 'like', "%{$q}%")
                    ->orWhere('interests', 'like', "%{$q}%");
            });
        }

        if (isset($filters['programme'])) {
            $query->where('programme', $filters['programme']);
        }

        if (isset($filters['year'])) {
            $query->where('year', $filters['year']);
        }

        $talents = $request->query('talents', []);
        $selectedTalents = collect(is_string($talents) ? explode(',', $talents) : $talents)
            ->filter('is_string')->map(fn ($talent) => trim($talent))->filter()->unique()->values()->all();

        if ($selectedTalents !== []) {
            $query->where(function ($qb) use ($selectedTalents) {
                foreach ($selectedTalents as $talent) {
                    $qb->orWhere('talent', 'like', "%{$talent}%")
                        ->orWhere('skills', 'like', "%{$talent}%")
                        ->orWhere('interests', 'like', "%{$talent}%");
                }
            });
        }

        $students = $query->orderBy('id')->paginate(20)->withQueryString();
        $programmes = StudentProfile::select('programme')->distinct()->pluck('programme');
        $clusters = Cluster::orderBy('cluster_name')->get();

        $allTalents = StudentProfile::whereNotNull('talent')
            ->where('talent', '!=', '')
            ->where('student_status', 'active')
            ->select('talent')
            ->distinct()
            ->pluck('talent')
            ->filter()
            ->sort()
            ->values();

        return view('itc.talent-search', compact('students', 'programmes', 'clusters', 'clusterId', 'allTalents', 'selectedTalents', 'filters'));
    }

    public function notifySelected(Request $request)
    {
        if (! $request->user()->isItcAdmin() && ! $request->user()->isCoordinator()) {
            abort(403);
        }

        $data = $request->validate([
            'student_ids' => ['required', 'array', 'min:1'],
            'student_ids.*' => ['integer', 'exists:student_profiles,id'],
            'message' => ['required', 'string', 'max:500'],
        ]);

        $students = StudentProfile::with('user')
            ->whereIn('id', $data['student_ids'])
            ->when($request->user()->isItcAdmin(), fn ($query) => $query
                ->where('student_status', 'active')
                ->whereHas('user', fn ($user) => $user->where('role', UserRole::Student->value)))
            ->get();
        $notified = 0;

        foreach ($students as $student) {
            if ($student->user) {
                $this->notifications->send(
                    $student->user->id,
                    $data['message'],
                    'staff_notification',
                    route('student.activities.index')
                );
                $notified++;
            }
        }

        if ($notified === 0 && $request->user()->isItcAdmin()) {
            return back()->with('error', 'None of the selected students are currently eligible to receive this notification.');
        }

        return back()->with('success', __('Notified :count students.', ['count' => $notified]));
    }
}
