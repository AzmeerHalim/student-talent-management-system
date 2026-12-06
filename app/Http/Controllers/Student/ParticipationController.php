<?php

namespace App\Http\Controllers\Student;

use App\Enums\AchievementOutcome;
use App\Http\Controllers\Controller;
use App\Models\AccompanyingLecturer;
use App\Models\Activity;
use App\Models\Participation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class ParticipationController extends Controller
{
    public function index()
    {
        $student = auth()->user()->studentProfile;
        abort_unless($student, 403);

        $participations = Participation::with('activity', 'accompanyingLecturer', 'verifiedBy')
            ->where('student_id', $student->id)
            ->latest()
            ->get();

        return view('student.participations.index', compact('participations'));
    }

    public function create(Activity $activity)
    {
        $lecturers = AccompanyingLecturer::assignable()->with('user')
            ->orderBy('lecturer_name')
            ->get();

        if ($reason = $activity->registrationClosedReason()) {
            return redirect()->route('student.activities.show', $activity)->with('error', $reason);
        }

        $assignedLecturer = $lecturers->find($activity->accompanying_id);

        return view('student.participations.create', compact('activity', 'lecturers', 'assignedLecturer'));
    }

    public function store(Request $request, Activity $activity)
    {
        $student = auth()->user()->studentProfile;
        abort_unless($student, 403);

        return DB::transaction(function () use ($request, $activity, $student) {
            $activity = Activity::lockForUpdate()->findOrFail($activity->id);

            if ($reason = $activity->registrationClosedReason()) {
                return back()->with('error', $reason);
            }

            if ($student->participations()->where('activity_id', $activity->id)->exists()) {
                return back()->with('error', 'You have already joined this activity.');
            }

            if ($activity->accompanying_id && AccompanyingLecturer::assignable()->whereKey($activity->accompanying_id)->exists()) {
                $request->merge(['accompanying_id' => $activity->accompanying_id]);
            }

            $data = $request->validate([
                'participation_role' => ['nullable', 'string', 'max:255'],
                'accompanying_id' => ['bail', 'required', 'integer', AccompanyingLecturer::assignmentRule()],
            ]);

            Participation::create([
                'student_id' => $student->id,
                'activity_id' => $activity->id,
                'participation_role' => $data['participation_role'] ?? null,
                'accompanying_id' => $data['accompanying_id'],
                'participation_status' => 'pending',
            ]);

            return redirect()->route('student.participations.index')
                ->with('success', 'You have joined the activity. You can upload proof after the programme ends.');
        });
    }

    public function show(Participation $participation)
    {
        if ($participation->student_id !== auth()->user()->studentProfile?->id) {
            abort(403);
        }

        $participation->load('activity', 'accompanyingLecturer', 'lecturerReviewer', 'coordinatorReviewer');

        return view('student.participations.show', compact('participation'));
    }

    public function edit(Participation $participation)
    {
        if ($participation->student_id !== auth()->user()->studentProfile?->id) {
            abort(403);
        }

        if (! $participation->hasEditableProofStatus()) {
            return back()->with('error', 'You can only upload proof for pending or rejected participations.');
        }

        $participation->load('activity');

        if (! $participation->canSubmitProof()) {
            return $this->proofNotOpen($participation);
        }

        return view('student.participations.edit', compact('participation'));
    }

    public function update(Request $request, Participation $participation)
    {
        if ($participation->student_id !== auth()->user()->studentProfile?->id) {
            abort(403);
        }

        if (! $participation->hasEditableProofStatus()) {
            return back()->with('error', 'You can only upload proof for pending or rejected participations.');
        }

        $newPaths = [];
        $oldPaths = [];
        try {
            $restarted = DB::transaction(function () use ($request, $participation, &$newPaths, &$oldPaths) {
                $activity = Activity::lockForUpdate()->findOrFail($participation->activity_id);
                if (! $activity->hasEnded()) {
                    return null;
                }

                $participation = Participation::lockForUpdate()->findOrFail($participation->id);
                abort_unless($participation->hasEditableProofStatus(), 403);

                $data = $request->validate([
                    'outcome' => ['sometimes', 'required', Rule::enum(AchievementOutcome::class)],
                    'certificate' => [
                        'nullable', $participation->hasEvidence() ? 'sometimes' : 'required_without:event_photo',
                        'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120',
                    ],
                    'event_photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:5120'],
                ], [
                    'certificate.required_without' => __('Upload a certificate or event photo to submit proof.'),
                ]);

                $participation->outcome = $data['outcome'] ?? $participation->outcome ?? AchievementOutcome::Participation;

                foreach (['certificate' => ['certificate_path', 'certificates'], 'event_photo' => ['event_photo_path', 'event_photos']] as $field => [$column, $directory]) {
                    if ($file = $request->file($field)) {
                        $path = $file->store($directory, 'public');
                        throw_if($path === false, RuntimeException::class, 'Could not store participation proof.');
                        $newPaths[] = $path;
                        $oldPaths[] = $participation->$column;
                        $participation->$column = $path;
                    }
                }

                if (! $participation->isDirty(['outcome', 'certificate_path', 'event_photo_path'])
                    && $participation->participation_status !== 'rejected') {
                    throw ValidationException::withMessages(['outcome' => __('Select a different result or upload new evidence.')]);
                }

                $restarted = $participation->participation_status === 'rejected'
                    || $participation->lecturer_status === 'verified';
                if ($restarted) {
                    $participation->fill([
                        'participation_status' => 'pending',
                        'lecturer_status' => 'pending',
                        'rejection_reason' => null,
                        'lecturer_notes' => null,
                        'lecturer_reviewed_by' => null,
                        'lecturer_reviewed_at' => null,
                        'verification_notes' => null,
                        'verified_by' => null,
                        'verified_at' => null,
                        'coordinator_status' => 'pending',
                        'coordinator_notes' => null,
                        'coordinator_reviewed_by' => null,
                        'coordinator_reviewed_at' => null,
                    ]);
                }

                $participation->save();

                return $restarted;
            });
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($newPaths);
            throw $exception;
        }

        if ($restarted === null) {
            return $this->proofNotOpen($participation);
        }

        Storage::disk('public')->delete(array_filter($oldPaths));

        $message = $restarted
            ? 'Participation updated and sent back to the lecturer for re-verification.'
            : 'Proof submitted for lecturer review.';

        return redirect()->route('student.participations.show', $participation)
            ->with('success', $message);
    }

    private function proofNotOpen(Participation $participation): RedirectResponse
    {
        return redirect()->route('student.participations.show', $participation)
            ->with('error', 'Proof can only be submitted after the programme ends.');
    }
}
