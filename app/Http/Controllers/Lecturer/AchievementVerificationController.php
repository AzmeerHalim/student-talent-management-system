<?php

namespace App\Http\Controllers\Lecturer;

use App\Http\Controllers\Controller;
use App\Models\Achievement;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AchievementVerificationController extends Controller
{
    public function __construct(private NotificationService $notifications) {}

    public function index()
    {
        $profileId = $this->activeProfileId();

        $query = Achievement::with('student.user', 'category', 'accompanyingLecturer')
            ->awaitingLecturerReview()
            ->orderByRaw('COALESCE(updated_at, created_at)')
            ->orderBy('id');

        if ($profileId) {
            $query->where('accompanying_id', $profileId);
        } else {
            $query->whereRaw('1 = 0');
        }

        $pending = $query->paginate(15);

        return view('lecturer.achievement-verifications.index', compact('pending'));
    }

    public function history()
    {
        $profileId = auth()->user()->accompanyingLecturer?->id;

        $query = Achievement::with('student.user', 'category', 'accompanyingLecturer', 'lecturerReviewer')
            ->whereNull('participation_id')
            ->where('requires_lecturer_review', true)
            ->whereNotNull('accompanying_id')
            ->whereIn('lecturer_status', ['verified', 'rejected'])
            ->latest('lecturer_reviewed_at');

        if ($profileId) {
            $query->where('accompanying_id', $profileId);
        } else {
            $query->whereRaw('1 = 0');
        }

        $reviewed = $query->paginate(15);

        return view('lecturer.achievement-verifications.history', compact('reviewed'));
    }

    public function show(Achievement $achievement)
    {
        $this->authorize($achievement);

        $achievement->load('student.user', 'category', 'accompanyingLecturer.user');

        return view('lecturer.achievement-verifications.show', compact('achievement'));
    }

    public function verify(Request $request, Achievement $achievement)
    {
        DB::transaction(function () use ($achievement, $request) {
            $achievement = Achievement::lockForUpdate()->findOrFail($achievement->id);
            $this->authorize($achievement);
            $data = $request->validate([
                'verification_notes' => ['nullable', 'string', 'max:1000'],
            ]);
            $achievement->update([
                'lecturer_status' => 'verified',
                'lecturer_notes' => $data['verification_notes'] ?? null,
                'lecturer_reviewed_by' => auth()->id(),
                'lecturer_reviewed_at' => now(),
            ]);
            $this->notifications->lecturerVerified(collect([$achievement]), $request->user());
        });

        return redirect()->route('lecturer.achievement-verifications.index')
            ->with('success', 'Achievement forwarded to the talent coordinator for final approval.');
    }

    public function reject(Request $request, Achievement $achievement)
    {
        DB::transaction(function () use ($achievement, $request) {
            $achievement = Achievement::lockForUpdate()->findOrFail($achievement->id);
            $this->authorize($achievement);
            $data = $request->validate([
                'rejection_reason' => ['required', 'string', 'max:1000'],
            ]);
            $achievement->update([
                'lecturer_status' => 'rejected',
                'lecturer_notes' => $data['rejection_reason'],
                'lecturer_reviewed_by' => auth()->id(),
                'lecturer_reviewed_at' => now(),
                'status' => 'rejected',
                'rejection_reason' => $data['rejection_reason'],
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
            ]);
            $this->notifications->lecturerRejected($achievement, $data['rejection_reason']);
        });

        return redirect()->route('lecturer.achievement-verifications.index')
            ->with('success', 'Achievement rejected at lecturer stage. The student can resubmit.');
    }

    public function bulkVerify(Request $request)
    {
        $profileId = $this->activeProfileId();
        if (! $profileId) {
            abort(403, 'Accompanying lecturer profile required.');
        }

        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:achievements,id'],
            'verification_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $count = DB::transaction(function () use ($data, $profileId, $request) {
            $submissions = Achievement::with('student.user')
                ->whereIn('id', $data['ids'])
                ->where('accompanying_id', $profileId)
                ->awaitingLecturerReview()
                ->orderBy('id')->lockForUpdate()->get();

            Achievement::whereKey($submissions->modelKeys())->update([
                'lecturer_status' => 'verified',
                'lecturer_notes' => $data['verification_notes'] ?? 'Batch verified by lecturer',
                'lecturer_reviewed_by' => auth()->id(),
                'lecturer_reviewed_at' => now(),
            ]);
            $this->notifications->lecturerVerified($submissions, $request->user());

            return $submissions->count();
        });

        return redirect()->route('lecturer.achievement-verifications.index')
            ->with('success', __(':count achievement(s) verified and forwarded to coordinator.', ['count' => $count]));
    }

    public function bulkReject(Request $request)
    {
        $profileId = $this->activeProfileId();
        if (! $profileId) {
            abort(403, 'Accompanying lecturer profile required.');
        }

        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:achievements,id'],
            'rejection_reason' => ['required', 'string', 'max:500'],
        ]);

        $count = DB::transaction(function () use ($data, $profileId) {
            $submissions = Achievement::with('student.user')
                ->whereIn('id', $data['ids'])
                ->where('accompanying_id', $profileId)
                ->awaitingLecturerReview()
                ->orderBy('id')->lockForUpdate()->get();

            Achievement::whereKey($submissions->modelKeys())->update([
                'lecturer_status' => 'rejected',
                'lecturer_notes' => $data['rejection_reason'],
                'status' => 'rejected',
                'rejection_reason' => $data['rejection_reason'],
                'lecturer_reviewed_by' => auth()->id(),
                'lecturer_reviewed_at' => now(),
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
            ]);
            $submissions->each(fn ($submission) => $this->notifications->lecturerRejected($submission, $data['rejection_reason']));

            return $submissions->count();
        });

        return redirect()->route('lecturer.achievement-verifications.index')
            ->with('success', __(':count achievement(s) rejected.', ['count' => $count]));
    }

    private function authorize(Achievement $achievement): void
    {
        abort_if($achievement->participation_id !== null, 403, 'Auto-created achievements do not need lecturer verification.');

        $profileId = $this->activeProfileId();
        abort_unless($profileId && (int) $achievement->accompanying_id === (int) $profileId, 403, 'This achievement was not assigned to you.');

        abort_unless(
            $achievement->requires_lecturer_review
                && $achievement->status === 'pending'
                && $achievement->lecturer_status === 'pending'
                && $achievement->coordinator_status === 'pending'
                && $achievement->hasEvidence(),
            403,
            'This achievement is not awaiting lecturer review with submitted proof.'
        );
    }

    private function activeProfileId(): ?int
    {
        $profile = auth()->user()->accompanyingLecturer;

        return $profile?->is_active ? $profile->id : null;
    }
}
