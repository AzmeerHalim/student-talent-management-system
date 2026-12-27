<?php

namespace App\Http\Controllers\Lecturer;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Participation;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VerificationController extends Controller
{
    public function __construct(private NotificationService $notifications) {}

    public function dashboard()
    {
        return view('lecturer.dashboard');
    }

    public function index(Request $request)
    {
        $profileId = $this->activeProfileId();
        $activityId = $request->integer('activity');

        $query = Participation::with('student.user', 'activity', 'accompanyingLecturer')
            ->awaitingLecturerReview()
            ->when($activityId, fn ($participations) => $participations->where('activity_id', $activityId))
            ->orderByRaw('COALESCE(updated_at, created_at)')
            ->orderBy('id');

        if ($profileId) {
            $query->where('accompanying_id', $profileId);
        } else {
            $query->whereRaw('1 = 0');
        }

        $pending = $query->paginate(15)->withQueryString();
        $activities = $profileId
            ? Activity::whereHas('participations', fn ($participations) => $participations
                ->awaitingLecturerReview()->where('accompanying_id', $profileId))
                ->orderBy('activity_name')->pluck('activity_name', 'id')
            : collect();

        if ($profileId && $activityId && ! $activities->has($activityId)) {
            $activityName = Activity::forLecturerRoster($profileId)->whereKey($activityId)->value('activity_name');
            if ($activityName !== null) {
                $activities->put($activityId, $activityName);
            }
        }

        return view('lecturer.verifications.index', compact('pending', 'activities', 'activityId'));
    }

    public function history()
    {
        $profileId = auth()->user()->accompanyingLecturer?->id;

        $query = Participation::with('student.user', 'activity', 'verifiedBy')
            ->whereIn('lecturer_status', ['verified', 'rejected'])
            ->latest('lecturer_reviewed_at');

        if ($profileId) {
            $query->where('accompanying_id', $profileId);
        } else {
            $query->whereRaw('1 = 0');
        }

        $reviewed = $query->paginate(15);

        return view('lecturer.verifications.history', compact('reviewed'));
    }

    public function show(Participation $participation)
    {
        $this->authorizeAccess($participation);

        $participation->load('student.user', 'activity', 'accompanyingLecturer');

        return view('lecturer.verifications.show', compact('participation'));
    }

    public function verify(Request $request, Participation $participation)
    {
        DB::transaction(function () use ($participation, $request) {
            $participation = Participation::lockForUpdate()->findOrFail($participation->id);
            $this->authorizeAccess($participation);
            $data = $request->validate([
                'verification_notes' => ['nullable', 'string', 'max:1000'],
            ]);
            $participation->update([
                'lecturer_status' => 'verified',
                'lecturer_notes' => $data['verification_notes'] ?? null,
                'lecturer_reviewed_by' => auth()->id(),
                'lecturer_reviewed_at' => now(),
            ]);
            $this->notifications->lecturerVerified(collect([$participation]), $request->user());
        });

        return redirect()->route('lecturer.verifications.index')
            ->with('success', 'Participation forwarded to the coordinator for final approval.');
    }

    public function reject(Request $request, Participation $participation)
    {
        DB::transaction(function () use ($participation, $request) {
            $participation = Participation::lockForUpdate()->findOrFail($participation->id);
            $this->authorizeAccess($participation);
            $data = $request->validate([
                'rejection_reason' => ['required', 'string', 'max:1000'],
            ]);
            $participation->update([
                'lecturer_status' => 'rejected',
                'lecturer_notes' => $data['rejection_reason'],
                'participation_status' => 'rejected',
                'rejection_reason' => $data['rejection_reason'],
                'lecturer_reviewed_by' => auth()->id(),
                'lecturer_reviewed_at' => now(),
            ]);
            $this->notifications->lecturerRejected($participation, $data['rejection_reason']);
        });

        return redirect()->route('lecturer.verifications.index')
            ->with('success', 'Participation returned. The student can upload corrected proof.');
    }

    public function bulkVerify(Request $request)
    {
        $profileId = $this->activeProfileId();
        if (! $profileId) {
            abort(403, 'Accompanying lecturer profile required.');
        }

        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:participations,id'],
            'verification_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $count = DB::transaction(function () use ($data, $profileId, $request) {
            $submissions = Participation::with(['student.user', 'activity'])
                ->whereIn('id', $data['ids'])
                ->where('accompanying_id', $profileId)
                ->awaitingLecturerReview()
                ->orderBy('id')->lockForUpdate()->get();

            Participation::whereKey($submissions->modelKeys())->update([
                'lecturer_status' => 'verified',
                'lecturer_notes' => $data['verification_notes'] ?? 'Batch verified by lecturer',
                'lecturer_reviewed_by' => auth()->id(),
                'lecturer_reviewed_at' => now(),
            ]);
            $this->notifications->lecturerVerified($submissions, $request->user());

            return $submissions->count();
        });

        return redirect()->route('lecturer.verifications.index')
            ->with('success', __(':count participation(s) verified and forwarded to coordinator.', ['count' => $count]));
    }

    public function bulkReject(Request $request)
    {
        $profileId = $this->activeProfileId();
        if (! $profileId) {
            abort(403, 'Accompanying lecturer profile required.');
        }

        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:participations,id'],
            'rejection_reason' => ['required', 'string', 'max:500'],
        ]);

        $count = DB::transaction(function () use ($data, $profileId) {
            $submissions = Participation::with(['student.user', 'activity'])
                ->whereIn('id', $data['ids'])
                ->where('accompanying_id', $profileId)
                ->awaitingLecturerReview()
                ->orderBy('id')->lockForUpdate()->get();

            Participation::whereKey($submissions->modelKeys())->update([
                'lecturer_status' => 'rejected',
                'lecturer_notes' => $data['rejection_reason'],
                'participation_status' => 'rejected',
                'rejection_reason' => $data['rejection_reason'],
                'lecturer_reviewed_by' => auth()->id(),
                'lecturer_reviewed_at' => now(),
            ]);
            $submissions->each(fn ($submission) => $this->notifications->lecturerRejected($submission, $data['rejection_reason']));

            return $submissions->count();
        });

        return redirect()->route('lecturer.verifications.index')
            ->with('success', __(':count participation(s) rejected.', ['count' => $count]));
    }

    private function authorizeAccess(Participation $participation): void
    {
        $profileId = $this->activeProfileId();

        if (! $profileId || (int) $participation->accompanying_id !== (int) $profileId) {
            abort(403, 'This participation is not assigned to you.');
        }

        abort_unless(
            $participation->participation_status === 'pending'
                && $participation->lecturer_status === 'pending'
                && $participation->coordinator_status === 'pending'
                && $participation->hasEvidence(),
            403,
            'This participation is not awaiting lecturer review with submitted proof.'
        );
    }

    private function activeProfileId(): ?int
    {
        $profile = auth()->user()->accompanyingLecturer;

        return $profile?->is_active ? $profile->id : null;
    }
}
