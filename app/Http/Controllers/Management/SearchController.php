<?php

namespace App\Http\Controllers\Management;

use App\Http\Controllers\Controller;
use App\Models\StudentProfile;
use App\Services\NotificationService;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function __construct(private NotificationService $notifications) {}

    public function index(Request $request)
    {
        $filters = $request->validate([
            'skill' => ['nullable', 'string', 'max:255'],
            'interest' => ['nullable', 'string', 'max:255'],
        ]);
        $query = StudentProfile::activeStudent()->with('user')
            ->withSum(['achievements as approved_points' => fn ($achievements) => $achievements->where('status', 'approved')], 'score');

        foreach (['skill' => 'skills', 'interest' => 'interests'] as $filter => $field) {
            if (isset($filters[$filter])) {
                $query->matchingProfileTags([$filters[$filter]], [$field]);
            }
        }

        $students = $query->orderBy('id')->paginate(20)->appends($filters);

        return view('itc.talent-search', compact('students', 'filters'));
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
            ->when($request->user()->isItcAdmin(), fn ($query) => $query->activeStudent())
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
