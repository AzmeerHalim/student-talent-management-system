<?php

namespace App\Http\Controllers\Coordinator;

use App\Http\Controllers\Controller;
use App\Models\AccompanyingLecturer;
use App\Models\Achievement;
use App\Models\Participation;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LecturerReassignmentController extends Controller
{
    public function __construct(private NotificationService $notifications) {}

    public function store(Request $request, string $type, int $id): RedirectResponse
    {
        $data = $request->validate([
            'lecturer_id' => ['required', 'integer', AccompanyingLecturer::assignmentRule()],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($data, $id, $request, $type) {
            $query = $type === 'achievements' ? Achievement::query() : Participation::query();
            $submission = $query->awaitingLecturerReview()
                ->with('accompanyingLecturer')->lockForUpdate()->find($id);
            abort_unless($submission, 403, 'This submission is no longer awaiting lecturer verification.');

            $lecturer = AccompanyingLecturer::assignable()->lockForUpdate()->find($data['lecturer_id']);
            if (! $lecturer || $lecturer->id === (int) $submission->accompanying_id) {
                throw ValidationException::withMessages(['lecturer_id' => __('Select a different active lecturer.')]);
            }

            $coordinator = $request->user();
            $submission->lecturerReassignments()->create([
                'previous_lecturer_id' => $submission->accompanying_id,
                'new_lecturer_id' => $lecturer->id,
                'coordinator_id' => $coordinator->id,
                'previous_lecturer_name' => $submission->accompanyingLecturer?->lecturer_name,
                'new_lecturer_name' => $lecturer->lecturer_name,
                'coordinator_name' => $coordinator->name,
                'reason' => $data['reason'],
            ]);
            $submission->update(['accompanying_id' => $lecturer->id]);
            $this->notifications->lecturerReassigned($submission->setRelation('accompanyingLecturer', $lecturer));
        });

        return back()->with('success', 'Lecturer assignment updated.');
    }
}
