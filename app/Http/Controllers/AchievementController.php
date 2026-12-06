<?php

namespace App\Http\Controllers;

use App\Enums\AchievementOutcome;
use App\Models\AccompanyingLecturer;
use App\Models\Achievement;
use App\Models\Category;
use App\Models\Participation;
use App\Models\StudentProfile;
use App\Services\NotificationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use RuntimeException;
use Throwable;

class AchievementController extends Controller
{
    public function __construct(
        private NotificationService $notifications
    ) {}

    /**
     * 🔐 GET CURRENT STUDENT (SAFE)
     */
    private function getStudent()
    {
        $student = auth()->user()->studentProfile;

        if (! $student) {
            abort(403, 'Access denied: Student profile not found');
        }

        return $student;
    }

    /**
     * STUDENT: List own achievements (single source of truth = achievements table).
     * Verified participations are already mirrored into achievements rows
     * by ParticipationApprovalController::createAchievementFromParticipation.
     */
    public function index(Request $request)
    {
        $student = $this->getStudent();

        $query = Achievement::withCurrentCategory()->with('participation.activity')
            ->where('student_id', $student->id);

        $currentStatus = $request->string('status')->toString() ?: 'all';
        if (in_array($currentStatus, ['pending', 'approved', 'rejected'], true)) {
            $query->where('status', $currentStatus);
        }

        $source = $request->string('source')->toString() ?: 'all';
        if ($source === 'participation') {
            $query->whereNotNull('participation_id');
        } elseif ($source === 'self') {
            $query->whereNull('participation_id');
        }

        $search = $request->string('search')->toString();
        if ($search !== '') {
            $query->where('title', 'like', "%{$search}%");
        }

        $achievements = $query->latest()->get();

        $statusCounts = Achievement::where('student_id', $student->id)
            ->selectRaw('status, COUNT(*) as c')
            ->groupBy('status')
            ->pluck('c', 'status')
            ->toArray();

        $sourceCounts = [
            'participation' => (int) Achievement::where('student_id', $student->id)->whereNotNull('participation_id')->count(),
            'self' => (int) Achievement::where('student_id', $student->id)->whereNull('participation_id')->count(),
        ];

        return view('achievements.index', [
            'achievements' => $achievements,
            'statusCounts' => $statusCounts + ['pending' => 0, 'approved' => 0, 'rejected' => 0],
            'sourceCounts' => $sourceCounts,
            'currentStatus' => $currentStatus,
            'currentSource' => $source,
            'search' => $search,
        ]);
    }

    /**
     * STUDENT: Create page
     */
    public function create()
    {
        $this->getStudent(); // 🔥 ensure only student access

        $categories = Category::selectable()->orderBy('name')->get();
        $lecturers = AccompanyingLecturer::assignable()->with('user')->orderBy('lecturer_name')->get();

        return view('achievements.create', compact('categories', 'lecturers'));
    }

    /**
     * STUDENT: Store achievement
     */
    public function store(Request $request)
    {
        $achievement = $this->saveStudentSubmission($request, $this->getStudent()->id);

        return redirect()->route('achievements.index')
            ->with('success', $achievement->isDirectCoordinatorReview()
                ? 'Achievement submitted for direct coordinator review.'
                : 'Achievement submitted for lecturer review.');
    }

    /**
     * STUDENT: Show detail page.
     */
    public function show($id)
    {
        $achievement = Achievement::withCurrentCategory()->with('participation.activity', 'accompanyingLecturer', 'lecturerReviewer', 'coordinatorReviewer')
            ->findOrFail($id);

        if ($achievement->student_id != $this->getStudent()->id) {
            abort(403);
        }

        return view('achievements.show', compact('achievement'));
    }

    /**
     * STUDENT: Edit
     */
    public function edit($id)
    {
        $student = $this->getStudent();

        $achievement = Achievement::findOrFail($id);
        $categories = Category::selectable()->orderBy('name')->get();
        $lecturers = AccompanyingLecturer::assignable()->with('user')->orderBy('lecturer_name')->get();

        if ($achievement->student_id != $student->id) {
            abort(403);
        }

        abort_unless($achievement->isSelfSubmitted() && $achievement->status !== 'approved', 403);

        return view('achievements.edit', compact('achievement', 'categories', 'lecturers'));
    }

    /**
     * STUDENT: Update
     */
    public function update(Request $request, $id)
    {
        $achievement = $this->saveStudentSubmission($request, $this->getStudent()->id, $id);

        return redirect()->route('achievements.index')
            ->with('success', $achievement->isDirectCoordinatorReview()
                ? 'Achievement submitted for direct coordinator review.'
                : 'Achievement submitted for lecturer review.');
    }

    private function saveStudentSubmission(Request $request, int $studentId, ?int $id = null): Achievement
    {
        $newPaths = [];
        $oldPaths = [];
        try {
            $saved = DB::transaction(function () use ($request, $studentId, $id, &$newPaths, &$oldPaths) {
                $achievement = $id === null
                    ? new Achievement(['student_id' => $studentId])
                    : Achievement::lockForUpdate()->findOrFail($id);

                abort_unless($achievement->student_id == $studentId && $achievement->isSelfSubmitted() && $achievement->status !== 'approved', 403);

                $direct = $request->input('accompanying_id') === 'none';
                $data = $request->validate([
                    'title' => 'required|string',
                    'level' => ['required', 'string', Rule::in(array_keys(config('achievements.scores')))],
                    'category_id' => ['required', 'integer', Category::selectionRule()],
                    'outcome' => ['required', Rule::enum(AchievementOutcome::class)],
                    'accompanying_id' => $direct
                        ? ['required', Rule::in(['none'])]
                        : ['bail', 'required', 'integer', AccompanyingLecturer::assignmentRule()],
                    'certificate' => [
                        'nullable', $achievement->hasEvidence() ? 'sometimes' : 'required_without:event_photo',
                        'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120',
                    ],
                    'event_photo' => 'nullable|file|mimes:jpg,jpeg,png|max:5120',
                    'description' => 'nullable|string|max:500',
                    'event_name' => 'nullable|string',
                    'organizer' => 'nullable|string',
                    'location' => 'nullable|string',
                    'date_achieved' => 'nullable|date',
                ], [
                    'certificate.required_without' => __('Upload a certificate or event photo to submit this achievement.'),
                ]);

                foreach (['certificate' => 'certificates', 'event_photo' => 'event_photos'] as $field => $directory) {
                    if ($file = $request->file($field)) {
                        $column = $field === 'certificate' ? 'certificate' : 'event_photo_path';
                        $path = $file->store($directory, 'public');
                        throw_if($path === false, RuntimeException::class, 'Could not store achievement proof.');
                        $newPaths[] = $path;
                        $oldPaths[] = $achievement->$column;
                        $achievement->$column = $path;
                    }
                }

                $achievement->fill([
                    'title' => $request->title,
                    'level' => $request->level,
                    'category_id' => $request->category_id,
                    'outcome' => $data['outcome'],
                    'accompanying_id' => $direct ? null : $data['accompanying_id'],
                    'requires_lecturer_review' => ! $direct,
                    'description' => $request->description,
                    'event_name' => $request->event_name,
                    'organizer' => $request->organizer,
                    'location' => $request->location,
                    'date_achieved' => $request->date_achieved,
                    'status' => 'pending',
                    'score' => 0,
                    'rejection_reason' => null,
                    'reviewed_by' => null,
                    'reviewed_at' => null,
                    'lecturer_status' => 'pending',
                    'lecturer_notes' => null,
                    'lecturer_reviewed_by' => null,
                    'lecturer_reviewed_at' => null,
                    'coordinator_status' => 'pending',
                    'coordinator_notes' => null,
                    'coordinator_reviewed_by' => null,
                    'coordinator_reviewed_at' => null,
                ])->save();

                return $achievement;
            });
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($newPaths);
            throw $exception;
        }
        Storage::disk('public')->delete(array_filter($oldPaths));

        return $saved;
    }

    public function history(Request $request)
    {
        $query = Achievement::with(['student.user', 'category', 'lecturerReviewer', 'coordinatorReviewer', 'reviewedBy', 'lecturerReassignments'])
            ->whereNull('participation_id')
            ->where(fn (Builder $achievements) => $achievements
                ->whereIn('coordinator_status', ['approved', 'rejected'])
                ->orWhere(fn (Builder $legacy) => $legacy->where('coordinator_status', 'pending')
                    ->where('lecturer_status', 'pending')
                    ->whereIn('status', ['approved', 'rejected'])));
        $this->filterAchievements($query, $request);

        return view('admin.achievements-history', [
            'achievements' => $query->orderByRaw('COALESCE(coordinator_reviewed_at, reviewed_at, updated_at) DESC')->paginate(15)->withQueryString(),
            'categories' => Category::orderBy('name')->get(),
            'programmes' => StudentProfile::whereNotNull('programme')->select('programme')->distinct()->orderBy('programme')->pluck('programme'),
        ]);
    }

    /**
     * STUDENT: Delete
     */
    public function destroy($id)
    {
        $student = $this->getStudent();

        $paths = DB::transaction(function () use ($id, $student) {
            $achievement = Achievement::lockForUpdate()->findOrFail($id);
            abort_unless($achievement->student_id == $student->id && $achievement->isSelfSubmitted(), 403);

            if ($achievement->status !== 'pending') {
                return null;
            }

            $paths = array_filter([$achievement->certificate, $achievement->event_photo_path]);
            $achievement->delete();

            return $paths;
        });

        if ($paths === null) {
            return back()->with('error', 'Cannot delete this achievement');
        }
        Storage::disk('public')->delete($paths);

        return back()->with('success', 'Achievement deleted');
    }

    /**
     * ADMIN: View self-submissions ready for final approval.
     */
    public function adminIndex(Request $request)
    {
        $query = Achievement::with(['student.user', 'category', 'lecturerReviewer', 'lecturerReassignments'])
            ->awaitingCoordinatorReview();
        $this->filterAchievements($query, $request);

        return view('admin.approvals', [
            'achievements' => $query->orderByRaw('COALESCE(lecturer_reviewed_at, updated_at, created_at)')
                ->orderBy('id')->paginate(15)->withQueryString(),
            'categories' => Category::orderBy('name')->get(),
            'programmes' => StudentProfile::whereNotNull('programme')->select('programme')->distinct()->orderBy('programme')->pluck('programme'),
        ]);
    }

    public function coordinatorAwaitingLecturer(Request $request)
    {
        $type = $request->query('type') === 'participations' ? 'participations' : 'achievements';
        $relations = ['student.user', 'accompanyingLecturer', 'lecturerReassignments'];
        $query = $type === 'achievements'
            ? Achievement::awaitingLecturerReview()->with($relations)
            : Participation::awaitingLecturerReview()->with([...$relations, 'activity']);
        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function (Builder $query) use ($type, $search) {
                $query->whereHas('student.user', fn (Builder $user) => $user->where('name', 'like', "%{$search}%"));
                if ($type === 'achievements') {
                    $query->orWhere('title', 'like', "%{$search}%");
                } else {
                    $query->orWhereHas('activity', fn (Builder $activity) => $activity->where('activity_name', 'like', "%{$search}%"));
                }
            });
        }

        return view('admin.approvals-awaiting-lecturer', [
            'submissions' => $query->oldest()->paginate(15)->withQueryString(),
            'type' => $type,
            'lecturers' => AccompanyingLecturer::assignable()->orderBy('lecturer_name')->get(),
        ]);
    }

    private function filterAchievements(Builder $query, Request $request): void
    {
        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(fn (Builder $achievements) => $achievements
                ->where('title', 'like', "%{$search}%")
                ->orWhereHas('student.user', fn (Builder $user) => $user->where('name', 'like', "%{$search}%"))
                ->orWhereHas('student', fn (Builder $student) => $student->where('matric_no', 'like', "%{$search}%")));
        }

        if ($categoryId = $request->integer('category_id')) {
            $query->where('category_id', $categoryId);
        }

        if ($programme = $request->string('programme')->trim()->toString()) {
            $query->whereHas('student', fn (Builder $student) => $student->where('programme', $programme));
        }
    }

    /**
     * LECTURER: Verify a self-submitted achievement (stage 1 of 2).
     */
    public function lecturerVerify(Request $request, Achievement $achievement)
    {
        abort_unless($achievement->lecturer_status === 'pending', 403, 'This achievement is not awaiting lecturer verification.');
        abort_if($achievement->participation_id !== null, 403, 'Auto-created achievements do not need lecturer verification.');

        $data = $request->validate([
            'verification_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $achievement->update([
            'lecturer_status' => 'verified',
            'lecturer_notes' => $data['verification_notes'] ?? null,
            'lecturer_reviewed_by' => auth()->id(),
            'lecturer_reviewed_at' => now(),
        ]);

        return back()->with('success', 'Achievement forwarded to the talent coordinator for final approval.');
    }

    /**
     * LECTURER: Reject a self-submitted achievement at stage 1.
     */
    public function lecturerReject(Request $request, Achievement $achievement)
    {
        abort_unless($achievement->lecturer_status === 'pending', 403, 'This achievement is not awaiting lecturer verification.');
        abort_if($achievement->participation_id !== null, 403, 'Auto-created achievements cannot be rejected by the lecturer.');

        $data = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:1000'],
        ]);

        $achievement->update([
            'lecturer_status' => 'rejected',
            'lecturer_notes' => $data['rejection_reason'],
            'lecturer_reviewed_by' => auth()->id(),
            'lecturer_reviewed_at' => now(),
        ]);

        return back()->with('success', 'Achievement rejected at lecturer stage. The student can resubmit.');
    }

    /**
     * COORDINATOR: Final approval of a self-submitted achievement (stage 2 of 2).
     */
    public function approve(Request $request, int $id)
    {
        $data = $request->validate(['coordinator_notes' => ['nullable', 'string', 'max:1000']]);

        $this->reviewAchievement($id, 'approved', $data['coordinator_notes'] ?? null);

        return back()->with('success', 'Achievement approved.');
    }

    /**
     * COORDINATOR: Reject a self-submitted achievement at stage 2.
     */
    public function reject(Request $request, int $id)
    {
        $data = $request->validate(['rejection_reason' => ['required', 'string', 'max:1000']]);

        $this->reviewAchievement($id, 'rejected', $data['rejection_reason']);

        return back()->with('success', 'Achievement rejected.');
    }

    public function bulkApprove(Request $request)
    {
        return $this->reviewAchievementSelection($request, 'approved');
    }

    public function bulkReject(Request $request)
    {
        return $this->reviewAchievementSelection($request, 'rejected');
    }

    private function reviewAchievement(int $id, string $decision, ?string $notes): void
    {
        DB::transaction(function () use ($id, $decision, $notes) {
            $achievement = Achievement::with('student')->awaitingCoordinatorReview()
                ->lockForUpdate()->find($id);

            if (! $achievement) {
                abort_unless(Achievement::whereKey($id)->exists(), 404);
                abort(403, 'Achievement is not awaiting coordinator approval.');
            }

            $this->applyAchievementDecision($achievement, $decision, $notes);
        });
    }

    private function reviewAchievementSelection(Request $request, string $decision)
    {
        // Accept the comma-separated selection sent by the earlier Approvals page.
        if (is_string($request->input('ids'))) {
            $request->merge(['ids' => explode(',', $request->input('ids'))]);
        }

        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['required', 'integer', 'distinct', 'min:1'],
            'rejection_reason' => [$decision === 'rejected' ? 'required' : 'nullable', 'string', 'max:1000'],
        ]);

        $count = DB::transaction(function () use ($data, $decision) {
            $achievements = Achievement::with('student')->awaitingCoordinatorReview()
                ->whereKey($data['ids'])->orderBy('id')->lockForUpdate()->get();

            foreach ($achievements as $achievement) {
                $this->applyAchievementDecision($achievement, $decision, $data['rejection_reason'] ?? null);
            }

            return $achievements->count();
        });

        return back()->with('success', $count === 0
            ? 'No selected achievements are awaiting your approval.'
            : "{$count} achievement(s) {$decision}.");
    }

    private function applyAchievementDecision(Achievement $achievement, string $decision, ?string $notes): void
    {
        $approved = $decision === 'approved';
        $reviewedAt = now();
        $achievement->update([
            'status' => $decision,
            'score' => $approved ? $achievement->approvalScore() : 0,
            'coordinator_status' => $decision,
            'coordinator_notes' => $notes,
            'coordinator_reviewed_by' => auth()->id(),
            'coordinator_reviewed_at' => $reviewedAt,
            'reviewed_by' => auth()->id(),
            'reviewed_at' => $reviewedAt,
            'rejection_reason' => $approved ? null : $notes,
        ]);

        if ($approved) {
            $this->notifications->achievementApproved($achievement->student->user_id, $achievement->title);
        } else {
            $this->notifications->achievementRejected($achievement->student->user_id, $achievement->title, $notes);
        }
    }
}
