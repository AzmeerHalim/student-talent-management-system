<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\ProgrammeReport;
use App\Models\StudentProfile;
use App\Services\ProgrammeReporting;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ProgrammeReportController extends Controller
{
    public function __construct(private ProgrammeReporting $reports) {}

    public function index(Request $request)
    {
        $status = $request->validate(['status' => ['nullable', Rule::in(['draft', 'ready', 'finalised'])]])['status'] ?? null;
        $status = $status === 'ready' ? 'draft' : $status;
        $activities = Activity::with('programmeReport')->where(fn ($query) => $query
            ->whereRaw('COALESCE(activity_end_date, activity_date) < ?', [today(Activity::TIMEZONE)->toDateString()])
            ->orWhereHas('programmeReport'));

        match ($status) {
            'draft' => $activities->whereDoesntHave('programmeReport', fn ($q) => $q->whereNotNull('finalised_at')),
            'finalised' => $activities->whereHas('programmeReport', fn ($q) => $q->whereNotNull('finalised_at')),
            default => null,
        };

        return view('programme-reports.index', [
            'activities' => $activities->latest('activity_date')->orderByDesc('id')->paginate(20)->withQueryString(),
            'status' => $status,
        ]);
    }

    public function show(Activity $activity)
    {
        $report = $activity->programmeReport ?? new ProgrammeReport;
        $roster = $this->reports->roster($activity);

        return view('programme-reports.show', [
            'activity' => $activity,
            'report' => $report,
            'roster' => (clone $roster)->paginate(40)->fragment('attendance'),
            'registeredCount' => $activity->participations()->distinct()->count('student_id'),
            'presentCount' => (clone $roster)->where('attendance.present', true)->count(),
            'blockers' => $report->finalised_at ? [] : $this->reports->blockers($activity, $report),
        ]);
    }

    public function save(Request $request, Activity $activity): RedirectResponse
    {
        $rules = [
            'report_category' => ['nullable', Rule::in(ProgrammeReport::REPORT_CATEGORIES)],
            'campus' => ['nullable', Rule::in(['Induk', 'Pagoh'])],
            'reporting_month' => ['nullable', 'date_format:Y-m'],
            'summary' => ['nullable', 'string', 'max:6000'],
            'objectives' => ['nullable', 'string', 'max:6000'],
            'impact' => ['nullable', 'string', 'max:6000'],
            'improvements' => ['nullable', 'string', 'max:6000'],
            'co_organisers' => ['nullable', 'string', 'max:500'],
            'partner_agencies' => ['nullable', 'string', 'max:500'],
            'partner_institutions' => ['nullable', 'string', 'max:500'],
            'officiant' => ['nullable', 'string', 'max:255'],
            'other_officers' => ['nullable', 'string', 'max:500'],
            'sustainability' => ['nullable', 'string', 'max:2000'],
            'financial_references' => ['nullable', 'string', 'max:2000'],
            'supporting_reference' => ['nullable', 'string', 'max:2000'],
            'schedule' => ['nullable', 'array', 'max:30'],
            'schedule.*' => ['array:time,activity'],
            'schedule.*.time' => ['required_with:schedule.*.activity', 'nullable', 'string', 'max:100'],
            'schedule.*.activity' => ['required_with:schedule.*.time', 'nullable', 'string', 'max:500'],
            'expenses' => ['nullable', 'array', 'max:30'],
            'expenses.*' => ['array:item,reference,amount'],
            'expenses.*.item' => ['required_with:expenses.*.amount,expenses.*.reference', 'nullable', 'string', 'max:255'],
            'expenses.*.reference' => ['nullable', 'string', 'max:255'],
            'expenses.*.amount' => ['required_with:expenses.*.item,expenses.*.reference', 'nullable', 'numeric', 'min:0', 'max:99999999.99', 'decimal:0,2'],
            'photos' => ['nullable', 'array:1,2,3,4'],
            'photos.*' => ['image', extension_loaded('gd') ? 'mimes:jpg,jpeg,png' : 'mimes:jpg,jpeg', 'max:3072', 'dimensions:max_width=4096,max_height=4096'],
        ];
        foreach (['cost', ...array_keys(ProgrammeReporting::MONEY_FIELDS)] as $field) {
            $rules[$field] = ['nullable', 'numeric', 'min:0', 'max:99999999.99', 'decimal:0,2'];
        }
        $details = $request->validate($rules);
        $uploads = $details['photos'] ?? [];
        unset($details['photos']);
        $details['schedule'] = array_values(array_filter($details['schedule'] ?? [], fn ($row) => filled($row['activity'] ?? null)));
        $details['expenses'] = array_values(array_filter($details['expenses'] ?? [], fn ($row) => filled($row['item'] ?? null)));
        $details['prepared_by'] = $request->user()->name;
        $disk = Storage::disk('local');
        $newPaths = [];

        try {
            foreach ($uploads as $slot => $upload) {
                $path = $upload->store('programme-photos', 'local');
                if ($path === false) {
                    throw ValidationException::withMessages(['photos.'.$slot => __('The programme photo could not be saved.')]);
                }
                $newPaths[$slot] = $path;
            }

            $oldPaths = $this->mutate($activity, function (Activity $activity, ProgrammeReport $report) use ($details, $newPaths) {
                $this->requireDraft($report);
                $photos = $report->details['photos'] ?? [];
                $report->update(['details' => $details + ['photos' => $newPaths + $photos]]);

                return array_intersect_key($photos, $newPaths);
            });
        } catch (Throwable $exception) {
            $disk->delete(array_values($newPaths));

            throw $exception;
        }

        $disk->delete(array_values($oldPaths));

        return redirect()->route('coordinator.programme-reports.show', $activity)->with('success', 'Report draft saved.');
    }

    public function attendance(Request $request, Activity $activity): RedirectResponse
    {
        $statuses = $request->validate([
            'attendance' => ['required', 'array', 'max:40'],
            'attendance.*' => ['required', Rule::in(['present', 'absent', 'unmarked'])],
        ])['attendance'];
        abort_if(collect(array_keys($statuses))->contains(fn ($id) => ! is_int($id) || $id < 1), 422);

        $this->mutate($activity, function (Activity $activity, ProgrammeReport $report) use ($statuses) {
            $this->requireDraft($report);
            abort_unless($activity->hasEnded(), 409);
            $students = $this->reports->roster($activity)->whereIn('student_profiles.id', array_keys($statuses))->get();
            abort_unless(count($statuses) === $students->count(), 422);

            foreach ($students as $student) {
                $present = match ($statuses[$student->id]) {
                    'present' => true,
                    'absent' => false,
                    'unmarked' => null,
                };
                $this->reports->updateAttendance($activity, $student->id, $present, $student->committee_role);
            }
        });

        return back()->with('success', 'Attendance saved.');
    }

    public function addCommittee(Request $request, Activity $activity): RedirectResponse
    {
        $data = $request->validate([
            'matric_no' => ['required', 'string', 'max:50', 'exists:student_profiles,matric_no'],
            'committee_role' => ['required', 'string', 'max:255'],
        ]);
        $this->mutate($activity, function (Activity $activity, ProgrammeReport $report) use ($data) {
            $this->requireDraft($report);
            abort_unless($activity->hasEnded(), 409);
            $student = StudentProfile::where('matric_no', $data['matric_no'])->firstOrFail();
            $this->reports->updateAttendance($activity, $student->id, true, $data['committee_role']);
        });

        return back()->with('success', 'Committee member recorded as present.');
    }

    public function removeCommittee(Activity $activity, StudentProfile $student): RedirectResponse
    {
        $this->mutate($activity, function (Activity $activity, ProgrammeReport $report) use ($student) {
            $this->requireDraft($report);
            abort_unless($activity->hasEnded(), 409);
            $row = $this->reports->roster($activity)->where('student_profiles.id', $student->id)->firstOrFail();
            abort_unless($row->committee_role, 404);
            $this->reports->updateAttendance($activity, $student->id, $row->registered ? (bool) $row->present : null, null);
        });

        return back()->with('success', 'Committee assignment removed.');
    }

    public function finalise(Request $request, Activity $activity): RedirectResponse
    {
        $this->mutate($activity, function (Activity $activity, ProgrammeReport $report) use ($request) {
            $this->requireDraft($report);
            $this->validateReadiness($activity, $report);
            $user = $request->user();
            $report->update([
                'snapshot' => $this->reports->snapshot($activity, $report, $user->name),
                'finalised_at' => now(),
                'finalised_by' => $user->id,
            ]);
        });

        return back()->with('success', 'Programme report finalised.');
    }

    public function recordSubmission(Request $request, Activity $activity): RedirectResponse
    {
        $data = $request->validate([
            'destination' => ['required', Rule::in(['faculty', 'hepa'])],
            'submitted_on' => ['required', 'date', 'before_or_equal:'.today(Activity::TIMEZONE)->toDateString()],
        ]);
        $this->mutate($activity, function (Activity $activity, ProgrammeReport $report) use ($data) {
            abort_unless($report->finalised_at, 409);
            $report->update([$data['destination'].'_submitted_on' => $data['submitted_on']]);
        });

        return back()->with('success', 'Submission date recorded.');
    }

    public function photo(Activity $activity, int $slot): StreamedResponse
    {
        $report = $activity->programmeReport;
        $details = $report?->snapshot['details'] ?? $report?->details ?? [];
        $photo = $details['photos'][$slot] ?? null;
        $disk = Storage::disk('local');
        abort_unless($photo && $disk->exists($photo), 404);

        return $disk->response($photo, headers: [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function mutate(Activity $activity, Closure $callback): mixed
    {
        return DB::transaction(function () use ($activity, $callback) {
            $locked = Activity::lockForUpdate()->findOrFail($activity->id);

            return $callback($locked, $locked->programmeReport()->firstOrCreate());
        });
    }

    private function requireDraft(ProgrammeReport $report): void
    {
        abort_if($report->finalised_at, 409);
    }

    private function validateReadiness(Activity $activity, ProgrammeReport $report): void
    {
        $blockers = $this->reports->blockers($activity, $report);
        if ($blockers !== []) {
            throw ValidationException::withMessages(['report' => $blockers]);
        }
    }
}
