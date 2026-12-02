<?php

namespace App\Http\Controllers\Itc;

use App\Http\Controllers\Controller;
use App\Models\AccompanyingLecturer;
use App\Models\Activity;
use App\Models\Category;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ActivityController extends Controller
{
    public function __construct(private NotificationService $notifications) {}

    public function dashboard()
    {
        return view('itc.dashboard');
    }

    public function index()
    {
        $activities = Activity::with('category')->withCount('participations')->latest('activity_date')->paginate(15);

        return view('itc.activities.index', compact('activities'));
    }

    public function show(Activity $activity)
    {
        $activity->load('category', 'accompanyingLecturer')->loadCount('participations');
        $participations = $activity->participations()
            ->with('student.user')
            ->latest()
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString()
            ->fragment('roster-title');

        $stageCounts = $activity->participations()
            ->select('participation_status', 'lecturer_status', 'coordinator_status', 'certificate_path', 'event_photo_path')
            ->cursor()
            ->countBy(fn ($participation) => $participation->reviewStage())
            ->collect();

        $registrationClosedReason = $activity->registrationClosedReason();
        $invitationRecipients = $activity->invitationRecipients()
            ->with('user')
            ->orderBy('student_profiles.id')
            ->paginate(20, ['*'], 'invitees_page')
            ->withQueryString()
            ->fragment('invitations');

        return view('itc.activities.show', [
            'activity' => $activity,
            'participations' => $participations,
            'stageCounts' => $stageCounts,
            'registrationClosedReason' => $registrationClosedReason,
            'invitationRecipients' => $invitationRecipients,
            'invitedStudentsCount' => $activity->invitations()->count(),
            'registeredInviteesCount' => $activity->registeredInviteesCount(),
        ]);
    }

    public function create()
    {
        $categories = Category::orderBy('name')->get();
        $lecturers = AccompanyingLecturer::assignable()->orderBy('lecturer_name')->get();

        return view('itc.activities.create', compact('categories', 'lecturers'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'activity_name' => ['required', 'string', 'max:255'],
            'activity_type' => ['required', 'string', 'max:255'],
            'activity_date' => ['required', 'date'],
            'registration_deadline' => ['nullable', 'date'],
            'organizer' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'activity_level' => ['required', 'in:faculty,university,state,national,international'],
            'accompanying_id' => ['bail', 'required', 'integer', AccompanyingLecturer::assignmentRule()],
            'description' => ['nullable', 'string'],
            'location' => ['nullable', 'string', 'max:255'],
            'is_open' => ['boolean'],
            'max_participants' => ['nullable', 'integer', 'min:1'],
            'required_talents' => ['nullable', 'string', 'max:500'],
        ]);

        $data['created_by'] = auth()->id();
        $data['is_open'] = $request->boolean('is_open', true);
        $data['required_talents'] = $this->parseTalents($data['required_talents'] ?? null);

        $activity = Activity::create($data);

        if ($request->boolean('auto_invite') && ! empty($activity->required_talents)) {
            $result = $this->sendInvitationsForActivity($activity);

            $message = match (true) {
                $result['closedReason'] !== null => 'Activity created. '.$result['closedReason'],
                $result['sent'] > 0 => "Activity created and invited {$result['sent']} matched students.",
                default => 'Activity created. No eligible matching students were found.',
            };

            return redirect()->route('itc.activities.index')->with('success', $message);
        }

        return redirect()->route('itc.activities.index')
            ->with('success', 'Activity created.');
    }

    public function edit(Activity $activity)
    {
        $categories = Category::orderBy('name')->get();
        $lecturers = AccompanyingLecturer::assignable()->orderBy('lecturer_name')->get();
        $currentLecturer = $activity->accompanyingLecturer;

        return view('itc.activities.edit', compact('activity', 'categories', 'lecturers', 'currentLecturer'));
    }

    public function update(Request $request, Activity $activity)
    {
        $keepsCurrentLecturer = (string) $request->input('accompanying_id', $activity->accompanying_id)
            === (string) $activity->accompanying_id;

        $data = $request->validate([
            'activity_name' => ['required', 'string', 'max:255'],
            'activity_type' => ['required', 'string', 'max:255'],
            'activity_date' => ['required', 'date'],
            'registration_deadline' => ['nullable', 'date'],
            'organizer' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'activity_level' => ['required', 'in:faculty,university,state,national,international'],
            'accompanying_id' => $keepsCurrentLecturer
                ? ['nullable', 'integer', 'exists:accompanying_lecturers,id']
                : ['bail', 'required', 'integer', AccompanyingLecturer::assignmentRule()],
            'description' => ['nullable', 'string'],
            'location' => ['nullable', 'string', 'max:255'],
            'is_open' => ['boolean'],
            'max_participants' => ['nullable', 'integer', 'min:1'],
            'required_talents' => ['nullable', 'string', 'max:500'],
        ]);

        $data['is_open'] = $request->boolean('is_open');
        $data['required_talents'] = $this->parseTalents($data['required_talents'] ?? null);

        $activity->update($data);

        return redirect()->route('itc.activities.index')
            ->with('success', 'Activity updated.');
    }

    public function destroy(Activity $activity)
    {
        $deleted = DB::transaction(function () use ($activity) {
            $lockedActivity = Activity::whereKey($activity->getKey())->lockForUpdate()->firstOrFail();

            if ($lockedActivity->participations()->exists()) {
                return false;
            }

            return $lockedActivity->delete();
        });

        if (! $deleted) {
            return back()->with('error', 'This activity has registered students. Close registration to keep their records.');
        }

        return redirect()->route('itc.activities.index')
            ->with('success', 'Activity deleted.');
    }

    public function inviteMatchedStudents(Activity $activity)
    {
        if ($activity->getTalentsArray() === []) {
            return back()->with('error', 'This activity has no required talents set.');
        }

        $result = $this->sendInvitationsForActivity($activity);
        $redirect = redirect()->to(route('itc.activities.show', $activity).'#invitations');
        if ($result['closedReason'] !== null) {
            return $redirect->with('error', $result['closedReason']);
        }

        if ($result['sent'] === 0) {
            return $redirect->with('success', 'There are no new matching students to invite.');
        }

        return $redirect->with('success', "Invited {$result['sent']} students to \"{$activity->activity_name}\".");
    }

    /** @return array{sent: int, closedReason: ?string} */
    private function sendInvitationsForActivity(Activity $activity): array
    {
        return DB::transaction(function () use ($activity) {
            $lockedActivity = Activity::whereKey($activity->getKey())->lockForUpdate()->firstOrFail();
            $reason = $lockedActivity->registrationClosedReason();
            if ($reason !== null) {
                return ['sent' => 0, 'closedReason' => $reason];
            }

            $sent = 0;
            foreach ($lockedActivity->invitationRecipients()->with('user')->lazyById() as $student) {
                if ($student->user && $this->notifications->activityInvitation($student->user, $lockedActivity)) {
                    $sent++;
                }
            }

            return ['sent' => $sent, 'closedReason' => null];
        }, 3);
    }

    private function parseTalents(?string $value): ?array
    {
        if (blank($value)) {
            return null;
        }
        $parts = array_filter(array_map('trim', explode(',', $value)), fn ($v) => $v !== '');

        return $parts === [] ? null : array_values($parts);
    }
}
