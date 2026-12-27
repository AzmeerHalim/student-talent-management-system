<?php

namespace App\Http\Controllers\Itc;

use App\Http\Controllers\Controller;
use App\Models\AccompanyingLecturer;
use App\Models\Activity;
use App\Models\Category;
use App\Models\Participation;
use App\Models\StudentProfile;
use App\Services\NotificationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class ActivityController extends Controller
{
    private const POSTER_RULES = ['bail', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:min_width=1,min_height=1'];

    private const INVITATION_PAGE_SIZE = 20;

    public function __construct(private NotificationService $notifications) {}

    public function dashboard()
    {
        $upcomingActivities = Activity::upcoming()->withCount('participations')
            ->orderBy('activity_date')->orderBy('id')->limit(5)->get();
        $closingActivities = Activity::registrationClosingSoon()->withCount('participations')
            ->orderBy('registration_deadline')->orderBy('id')->limit(5)->get();

        return view('itc.dashboard', [
            'totalActivities' => Activity::count(),
            'openActivities' => Activity::openForRegistration()->count(),
            'studentsWithSkillsOrInterests' => StudentProfile::activeStudent()
                ->where(fn (Builder $students) => $students->whereJsonLength('skills', '>', 0)->orWhereJsonLength('interests', '>', 0))
                ->count(),
            'totalParticipations' => Participation::count(),
            'upcomingActivities' => $upcomingActivities,
            'closingActivities' => $closingActivities,
        ]);
    }

    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'date' => ['nullable', Rule::in(['upcoming', 'past'])],
            'category' => ['nullable', 'integer'],
            'level' => ['nullable', Rule::in(['faculty', 'university', 'state', 'national', 'international'])],
            'registration' => ['nullable', Rule::in(['open', 'closed'])],
            'closing' => ['nullable', 'boolean'],
        ]);

        $query = Activity::with('category')->withCount('participations');
        if (isset($filters['q'])) {
            $term = '%'.$filters['q'].'%';
            $query->where(fn (Builder $matching) => $matching
                ->where('activity_name', 'like', $term)
                ->orWhere('organizer', 'like', $term));
        }

        $query->when($filters['category'] ?? null, fn (Builder $activities, $category) => $activities->where('category_id', $category))
            ->when($filters['level'] ?? null, fn (Builder $activities, $level) => $activities->where('activity_level', $level));

        match ($filters['date'] ?? null) {
            'upcoming' => $query->upcoming(),
            'past' => $query->where('activity_date', '<', today(Activity::TIMEZONE)->toDateString()),
            default => null,
        };
        match ($filters['registration'] ?? null) {
            'open' => $query->openForRegistration(),
            'closed' => $query->whereNot(fn (Builder $activities) => $activities->openForRegistration()),
            default => null,
        };

        if ($request->boolean('closing')) {
            $query->registrationClosingSoon()->orderBy('registration_deadline');
        }

        $dateOrder = ($filters['date'] ?? null) === 'upcoming' || $request->boolean('closing') ? 'asc' : 'desc';
        $activities = $query->orderBy('activity_date', $dateOrder)->orderBy('id')->paginate(15)->withQueryString();
        $categories = Category::orderBy('name')->get();

        return view('itc.activities.index', compact('activities', 'categories', 'filters'));
    }

    public function show(Request $request, Activity $activity)
    {
        $rosterFilters = $request->validate([
            'roster_q' => ['nullable', 'string', 'max:255'],
            'stage' => ['nullable', Rule::in(Participation::REVIEW_STAGES)],
        ]);
        $inviteSearch = $request->validate(['invite_q' => ['nullable', 'string', 'max:255']])['invite_q'] ?? '';
        $activity->load('category', 'accompanyingLecturer')->loadCount('participations');
        $participations = $activity->participations()
            ->with('student.user')
            ->when(isset($rosterFilters['roster_q']), function ($roster) use ($rosterFilters) {
                $term = '%'.$rosterFilters['roster_q'].'%';
                $roster->whereHas('student', fn (Builder $student) => $student
                    ->where('matric_no', 'like', $term)
                    ->orWhere('student_name', 'like', $term)
                    ->orWhereHas('user', fn (Builder $user) => $user->where('name', 'like', $term)));
            })
            ->when($rosterFilters['stage'] ?? null, fn ($roster, string $stage) => $roster->forReviewStage($stage))
            ->latest()
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString()
            ->fragment('roster-title');

        $stageCounts = $activity->participations()
            ->select('participation_status', 'lecturer_status', 'coordinator_status', 'certificate_path', 'event_photo_path', 'event_photo_paths')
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

        $manualRecipients = null;
        if ($registrationClosedReason === null && $invitationRecipients->total() === 0) {
            $manualRecipients = $activity->eligibleInvitationRecipients()
                ->with('user')
                ->when($inviteSearch !== '', function (Builder $recipients) use ($inviteSearch) {
                    $term = '%'.$inviteSearch.'%';

                    $recipients->where(fn (Builder $students) => $students
                        ->where('matric_no', 'like', $term)
                        ->orWhere('student_name', 'like', $term)
                        ->orWhereHas('user', fn (Builder $user) => $user->where('name', 'like', $term)));
                })
                ->orderBy('student_profiles.id')
                ->paginate(self::INVITATION_PAGE_SIZE, ['*'], 'manual_invitees_page')
                ->withQueryString()
                ->fragment('invitations');
        }

        return view('itc.activities.show', [
            'activity' => $activity,
            'participations' => $participations,
            'stageCounts' => $stageCounts,
            'registrationClosedReason' => $registrationClosedReason,
            'invitationRecipients' => $invitationRecipients,
            'manualRecipients' => $manualRecipients,
            'inviteSearch' => $inviteSearch,
            'invitedStudentsCount' => $activity->invitations()->count(),
            'registeredInviteesCount' => $activity->registeredInviteesCount(),
            'rosterFilters' => $rosterFilters,
        ]);
    }

    public function create(Request $request)
    {
        $copyId = $request->validate(['copy_from' => ['nullable', 'integer']])['copy_from'] ?? null;
        $copySource = $copyId === null ? null : Activity::findOrFail($copyId);
        $categories = Category::selectable()->with('lampiranHCategory')
            ->orderByRaw('official_code IS NULL')->orderBy('official_code')->orderBy('name')->get();
        $lecturers = AccompanyingLecturer::assignable()->orderBy('lecturer_name')->get();

        return view('itc.activities.create', compact('categories', 'lecturers', 'copySource'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'activity_name' => ['required', 'string', 'max:255'],
            'activity_type' => ['required', 'string', 'max:255'],
            'activity_date' => ['required', 'date'],
            'activity_end_date' => ['nullable', 'date', 'after_or_equal:activity_date'],
            'registration_deadline' => ['nullable', 'date', 'before_or_equal:activity_date'],
            'organizer' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer', Category::selectionRule()],
            'gritt_outcome' => ['nullable', Rule::in(array_keys(Activity::GRITT_OUTCOMES))],
            'paperwork' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
            'poster' => self::POSTER_RULES,
            'group_invite_url' => ['nullable', 'string', 'max:2048', 'url:http,https'],
            'activity_level' => ['required', 'in:faculty,university,state,national,international'],
            'accompanying_id' => ['bail', 'required', 'integer', AccompanyingLecturer::assignmentRule()],
            'description' => ['nullable', 'string'],
            'location' => ['nullable', 'string', 'max:255'],
            'is_open' => ['boolean'],
            'max_participants' => ['nullable', 'integer', 'min:1'],
            'required_talents' => ['nullable', 'string', 'max:500'],
        ]);

        $data['created_by'] = auth()->id();
        $data['paperwork_required'] = true;
        $data['is_open'] = $request->boolean('is_open', true);
        $data['required_talents'] = $this->parseTalents($data['required_talents'] ?? null);

        $submissionKey = $request->validate(['submission_key' => ['nullable', 'uuid']])['submission_key'] ?? null;
        [$activity, $alreadyCreated] = $this->createActivityOnce($data, $submissionKey);

        if ($alreadyCreated) {
            return redirect()->route('itc.activities.show', $activity)
                ->with('success', __('This activity was already created, so no second copy was made. To make another one, use Duplicate Activity.'));
        }

        if ($request->boolean('auto_invite') && ! empty($activity->required_talents)) {
            $result = $this->sendInvitationsForActivity($activity);

            $message = match (true) {
                $result['error'] !== null => __('Activity created.').' '.__($result['error']),
                $result['sent'] > 0 => __('Activity created and invited :count matched students.', ['count' => $result['sent']]),
                default => 'Activity created. No eligible matching students were found.',
            };

            return redirect()->route('itc.activities.show', $activity)->with('success', $message);
        }

        return redirect()->route('itc.activities.show', $activity)
            ->with('success', 'Activity created.');
    }

    public function edit(Activity $activity)
    {
        $categories = Category::selectable($activity->category_id)->with('lampiranHCategory')
            ->orderByRaw('official_code IS NULL')->orderBy('official_code')->orderBy('name')->get();
        $lecturers = AccompanyingLecturer::assignable()->orderBy('lecturer_name')->get();
        $currentLecturer = $activity->accompanyingLecturer;

        return view('itc.activities.edit', compact('activity', 'categories', 'lecturers', 'currentLecturer'));
    }

    public function update(Request $request, Activity $activity)
    {
        $keepsCurrentLecturer = (string) $request->input('accompanying_id', $activity->accompanying_id)
            === (string) $activity->accompanying_id;
        $keepsCurrentSchedule = $request->input('activity_date') === $activity->activity_date->toDateString()
            && $request->input('registration_deadline') === $activity->registration_deadline?->toDateString();

        $data = $request->validate([
            'activity_name' => ['required', 'string', 'max:255'],
            'activity_type' => ['required', 'string', 'max:255'],
            'activity_date' => ['required', 'date'],
            'activity_end_date' => ['nullable', 'date', 'after_or_equal:activity_date'],
            'registration_deadline' => $keepsCurrentSchedule ? ['nullable', 'date'] : ['nullable', 'date', 'before_or_equal:activity_date'],
            'organizer' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer', Category::selectionRule($activity->category_id)],
            'gritt_outcome' => ['nullable', Rule::in(array_keys(Activity::GRITT_OUTCOMES))],
            'paperwork' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
            'poster' => self::POSTER_RULES,
            'group_invite_url' => ['nullable', 'string', 'max:2048', 'url:http,https'],
            'remove_poster' => ['sometimes', 'boolean'],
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

        $this->saveActivity($activity, $data);

        return redirect()->route('itc.activities.show', $activity)
            ->with('success', 'Activity updated.');
    }

    public function updateRegistration(Request $request, Activity $activity)
    {
        $request->validate(['is_open' => ['required', 'boolean']]);
        $open = $request->boolean('is_open');

        $reason = DB::transaction(function () use ($activity, $open) {
            $lockedActivity = Activity::whereKey($activity->id)->lockForUpdate()->firstOrFail();
            $lockedActivity->is_open = $open;

            if ($open && ! $lockedActivity->readyForRegistration()) {
                return 'Complete the approved paperwork and programme details before opening registration.';
            }

            if ($open && ($reason = $lockedActivity->registrationClosedReason()) !== null) {
                return $reason;
            }

            $lockedActivity->save();

            return null;
        });

        $redirect = redirect()->route('itc.activities.show', $activity);

        return $reason === null
            ? $redirect->with('success', $open ? 'Registration opened.' : 'Registration closed.')
            : $redirect->with('error', $reason);
    }

    public function destroy(Activity $activity)
    {
        $result = DB::transaction(function () use ($activity) {
            $lockedActivity = Activity::whereKey($activity->getKey())->lockForUpdate()->firstOrFail();

            if ($lockedActivity->participations()->exists() || $lockedActivity->programmeReport()->exists()) {
                return false;
            }

            $lockedActivity->delete();

            return array_filter([$lockedActivity->paperwork_path, $lockedActivity->poster_path]);
        });

        if ($result === false) {
            return back()->with('error', $activity->programmeReport()->exists()
                ? 'This activity has linked records and cannot be deleted.'
                : 'This activity has registered students. Close registration to keep their records.');
        }

        if ($result) {
            Storage::disk('local')->delete($result);
        }

        return redirect()->route('itc.activities.index')
            ->with('success', 'Activity deleted.');
    }

    /**
     * Each opened create form carries its own key, so pressing Create again while
     * the first request is still sending invitations returns the same activity.
     *
     * @return array{Activity, bool} The activity and whether an earlier submit created it.
     */
    private function createActivityOnce(array $data, ?string $submissionKey): array
    {
        if ($submissionKey === null) {
            return [$this->saveActivity(new Activity, $data), false];
        }

        $cacheKey = 'activity-submission:'.auth()->id().':'.$submissionKey;

        return Cache::lock("{$cacheKey}:lock", 60)->block(30, function () use ($cacheKey, $data) {
            $existing = Activity::find(Cache::get($cacheKey));
            if ($existing !== null) {
                return [$existing, true];
            }

            $activity = $this->saveActivity(new Activity, $data);
            Cache::put($cacheKey, $activity->id, now()->addDay());

            return [$activity, false];
        });
    }

    private function saveActivity(Activity $activity, array $data): Activity
    {
        $uploads = [
            'paperwork' => ['paperwork_path', 'programme-paperwork', __('The paperwork could not be saved.')],
            'poster' => ['poster_path', 'activity-posters', __('The poster could not be saved. Please try again.')],
        ];
        $newPaths = [];
        $removePoster = $data['remove_poster'] ?? false;
        unset($data['remove_poster']);

        try {
            foreach ($uploads as $field => [$column, $directory, $error]) {
                if ($file = $data[$field] ?? null) {
                    $path = $file->store($directory, 'local');
                    if ($path === false) {
                        throw ValidationException::withMessages([$field => $error]);
                    }
                    $newPaths[$column] = $path;
                }
                unset($data[$field]);
            }
            $changes = $removePoster ? $newPaths + ['poster_path' => null] : $newPaths;

            [$saved, $oldPaths] = DB::transaction(function () use ($activity, $data, $changes) {
                $saved = $activity->exists ? Activity::lockForUpdate()->findOrFail($activity->id) : $activity;
                $oldPaths = array_filter($saved->only(array_keys($changes)));
                $saved->fill($data)->fill($changes);

                $saved->unsetRelation('category');
                if ($saved->is_open && ! $saved->readyForRegistration()) {
                    $errors = [];
                    foreach ([
                        'paperwork' => $saved->paperwork_path,
                        'activity_end_date' => $saved->activity_end_date,
                        'registration_deadline' => $saved->registration_deadline,
                        'max_participants' => $saved->max_participants,
                        'gritt_outcome' => $saved->gritt_outcome,
                        'category_id' => $saved->category?->reportingCoreArea()?->official_code,
                        'location' => $saved->location,
                        'accompanying_id' => $saved->accompanying_id,
                    ] as $field => $value) {
                        if (blank($value)) {
                            $errors[$field] = __('This field is required to open registration.');
                        }
                    }
                    throw ValidationException::withMessages($errors);
                }

                $saved->save();

                return [$saved, $oldPaths];
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($newPaths);
            throw $exception;
        }

        Storage::disk('local')->delete($oldPaths);

        return $saved;
    }

    public function inviteMatchedStudents(Activity $activity)
    {
        if ($activity->getTalentsArray() === []) {
            return back()->with('error', 'This activity has no skills or interests set for matching.');
        }

        $result = $this->sendInvitationsForActivity($activity);
        $redirect = redirect()->to(route('itc.activities.show', $activity).'#invitations');
        if ($result['error'] !== null) {
            return $redirect->with('error', $result['error']);
        }

        if ($result['sent'] === 0) {
            return $redirect->with('success', 'There are no new matching students to invite.');
        }

        return $redirect->with('success', __('Invited :count students to ":activity".', ['count' => $result['sent'], 'activity' => $activity->activity_name]));
    }

    public function inviteSelectedStudents(Request $request, Activity $activity)
    {
        $data = $request->validate([
            'student_ids' => ['required', 'array', 'list', 'min:1', 'max:'.self::INVITATION_PAGE_SIZE],
            'student_ids.*' => ['required', 'integer', 'min:1', 'distinct'],
        ]);

        $result = $this->sendInvitationsForActivity($activity, $data['student_ids']);
        $redirect = redirect()->to(route('itc.activities.show', $activity).'#invitations');
        if ($result['error'] !== null) {
            return $redirect->with('error', $result['error']);
        }

        if ($result['sent'] === 0) {
            return $redirect->with('error', 'None of the selected students are eligible to receive this activity invitation.');
        }

        return $redirect->with('success', __('Invited :count students to ":activity".', ['count' => $result['sent'], 'activity' => $activity->activity_name]));
    }

    /** @return array{sent: int, error: ?string} */
    private function sendInvitationsForActivity(Activity $activity, ?array $studentIds = null): array
    {
        return DB::transaction(function () use ($activity, $studentIds) {
            $lockedActivity = Activity::whereKey($activity->getKey())->lockForUpdate()->firstOrFail();
            $reason = $lockedActivity->registrationClosedReason();
            if ($reason !== null) {
                return ['sent' => 0, 'error' => $reason];
            }

            $matches = $lockedActivity->invitationRecipients();
            if ($studentIds !== null && $matches->exists()) {
                return ['sent' => 0, 'error' => 'Matching students are now available. Review the updated recipient list.'];
            }
            $recipients = $studentIds === null ? $matches : $lockedActivity->eligibleInvitationRecipients()->whereKey($studentIds);

            $sent = 0;
            foreach ($recipients->with('user')->lazyById() as $student) {
                if ($student->user && $this->notifications->activityInvitation($student->user, $lockedActivity, matched: $studentIds === null)) {
                    $sent++;
                }
            }

            return ['sent' => $sent, 'error' => null];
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
