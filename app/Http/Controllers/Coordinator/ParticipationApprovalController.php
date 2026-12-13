<?php

namespace App\Http\Controllers\Coordinator;

use App\Http\Controllers\Controller;
use App\Models\Achievement;
use App\Models\Participation;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ParticipationApprovalController extends Controller
{
    public function __construct(
        private NotificationService $notifications,
    ) {}

    public function index(Request $request)
    {
        $query = Participation::with(['student.user', 'activity', 'accompanyingLecturer.user', 'lecturerReviewer'])
            ->awaitingCoordinatorReview();

        if ($search = $request->string('search')->toString()) {
            $query->where(function ($q) use ($search) {
                $q->whereHas('student.user', fn ($q2) => $q2->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('activity', fn ($q2) => $q2->where('activity_name', 'like', "%{$search}%"));
            });
        }

        $participations = $query->oldest('lecturer_reviewed_at')->paginate(15)->withQueryString();

        $pendingCount = Participation::where('lecturer_status', 'verified')
            ->where('coordinator_status', 'pending')
            ->count();

        return view('coordinator.participation-approvals.index', [
            'participations' => $participations,
            'pendingCount' => $pendingCount,
            'search' => $search,
        ]);
    }

    public function show(Participation $participation)
    {
        $participation->load([
            'student.user',
            'activity',
            'accompanyingLecturer.user',
            'lecturerReviewer',
            'coordinatorReviewer',
            'lecturerReassignments',
        ]);

        return view('coordinator.participation-approvals.show', [
            'participation' => $participation,
            'canReview' => Participation::awaitingCoordinatorReview()->whereKey($participation)->exists(),
        ]);
    }

    public function approve(Request $request, Participation $participation)
    {
        $data = $request->validate([
            'coordinator_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->reviewParticipation($participation, 'approved', $data['coordinator_notes'] ?? null);

        return redirect()->route('coordinator.participation-approvals.index')
            ->with('success', 'Participation approved and credited to the student.');
    }

    public function reject(Request $request, Participation $participation)
    {
        $data = $request->validate([
            'coordinator_notes' => ['required', 'string', 'max:1000'],
        ]);

        $this->reviewParticipation($participation, 'rejected', $data['coordinator_notes']);

        return redirect()->route('coordinator.participation-approvals.index')
            ->with('success', 'Participation rejected.');
    }

    private function reviewParticipation(Participation $participation, string $decision, ?string $notes): void
    {
        DB::transaction(function () use ($participation, $decision, $notes) {
            $participation = Participation::with(['activity', 'student', 'lecturerReviewer'])
                ->awaitingCoordinatorReview()->lockForUpdate()->find($participation->id);
            abort_unless($participation, 403, 'This participation is not awaiting coordinator approval.');

            $approved = $decision === 'approved';
            $reviewedAt = now();
            $participation->update([
                'coordinator_status' => $decision,
                'coordinator_notes' => $notes,
                'coordinator_reviewed_by' => auth()->id(),
                'coordinator_reviewed_at' => $reviewedAt,
                'participation_status' => $approved ? 'verified' : 'rejected',
                'rejection_reason' => $approved ? null : $notes,
                'verified_by' => auth()->id(),
                'verified_at' => $reviewedAt,
            ]);

            if ($approved) {
                $this->createAchievementFromParticipation($participation);
                $this->notifications->participationVerified($participation->student->user_id, $participation->activity->activity_name);
            } else {
                $this->notifications->participationRejected($participation->student->user_id, $participation->activity->activity_name, $notes);
            }
        });
    }

    public function history(Request $request)
    {
        $query = Participation::with(['student.user', 'activity', 'lecturerReviewer', 'coordinatorReviewer'])
            ->whereIn('coordinator_status', ['approved', 'rejected']);

        if ($search = $request->string('search')->toString()) {
            $query->where(function ($q) use ($search) {
                $q->whereHas('student.user', fn ($q2) => $q2->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('activity', fn ($q2) => $q2->where('activity_name', 'like', "%{$search}%"));
            });
        }

        $reviewed = $query->latest('coordinator_reviewed_at')->paginate(15)->withQueryString();

        return view('coordinator.participation-approvals.history', [
            'reviewed' => $reviewed,
            'search' => $search,
        ]);
    }

    private function createAchievementFromParticipation(Participation $participation): void
    {
        if (Achievement::where('participation_id', $participation->id)->exists()) {
            return;
        }

        $activity = $participation->activity;
        $lecturerName = $participation->lecturerReviewer?->name ?? '—';
        $coordinatorName = auth()->user()?->name ?? '—';

        Achievement::create([
            'student_id' => $participation->student_id,
            'title' => 'Participation: '.$activity->activity_name,
            'level' => $participation->achievementLevel(),
            'outcome' => $participation->outcome,
            'category_id' => $activity->category_id,
            'participation_id' => $participation->id,
            'accompanying_id' => $participation->accompanying_id,
            'event_name' => $activity->activity_name,
            'organizer' => $activity->organizer,
            'location' => $activity->location,
            'date_achieved' => $activity->activity_date,
            'description' => "Auto-credited from verified participation. Lecturer: {$lecturerName}. Coordinator: {$coordinatorName}.",
            'certificate' => $participation->certificate_path,
            'event_photo_path' => $participation->event_photo_path,
            'event_photo_paths' => $participation->event_photo_paths,
            'status' => 'approved',
            'score' => $participation->approvalScore(),
            'lecturer_status' => $participation->lecturer_status,
            'lecturer_reviewed_by' => $participation->lecturer_reviewed_by,
            'lecturer_reviewed_at' => $participation->lecturer_reviewed_at,
            'lecturer_notes' => $participation->lecturer_notes,
            'coordinator_status' => $participation->coordinator_status,
            'coordinator_reviewed_by' => $participation->coordinator_reviewed_by,
            'coordinator_reviewed_at' => $participation->coordinator_reviewed_at,
            'coordinator_notes' => $participation->coordinator_notes,
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
        ]);
    }
}
