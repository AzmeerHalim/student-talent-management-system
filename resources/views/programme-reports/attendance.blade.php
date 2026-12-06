<section id="attendance" class="{{ $panel }} scroll-mt-20">
    <h3 class="font-semibold text-slate-800">{{ __('Confirmed attendance') }}</h3>
    <p class="mt-1 text-sm text-slate-600">{{ __(':registered registered · :present present, including committee members', ['registered' => $registeredCount, 'present' => $presentCount]) }}</p>
    @if (! $activity->hasEnded())
        <p class="mt-2 text-sm text-slate-600">{{ __('Attendance can be recorded after the programme ends.') }}</p>
    @endif
    @if ($editable && $activity->hasEnded())
        <form id="attendance-form" method="POST" action="{{ route('coordinator.programme-reports.attendance', $activity) }}">
            @csrf @method('PUT')
        </form>
    @endif
    <ul class="mt-3 divide-y divide-slate-100">
        @forelse ($roster as $student)
            @php($state = $student->present === null ? 'unmarked' : ($student->present ? 'present' : 'absent'))
            <li class="flex flex-wrap items-center justify-between gap-2 py-3">
                <div class="min-w-0">
                    <p class="break-words text-sm font-semibold">{{ $student->user?->name ?? $student->student_name ?? $student->matric_no }}</p>
                    <p class="break-words text-xs text-slate-600">{{ $student->matric_no }} @if ($student->committee_role) · {{ $student->committee_role }} @endif</p>
                </div>
                @if ($editable && $activity->hasEnded())
                    <div class="flex flex-wrap items-center gap-2">
                        <select form="attendance-form" name="attendance[{{ $student->id }}]" aria-label="{{ __('Attendance for :matric', ['matric' => $student->matric_no]) }}" class="min-h-11 rounded-lg border-slate-300 text-sm">
                            @if (! $student->committee_role)
                                <option value="unmarked" @selected($state === 'unmarked')>{{ __('Unmarked') }}</option>
                            @endif
                            <option value="present" @selected($state === 'present')>{{ __('Present') }}</option>
                            <option value="absent" @selected($state === 'absent')>{{ __('Absent') }}</option>
                        </select>
                        @if ($student->committee_role)
                            <form method="POST" action="{{ route('coordinator.programme-reports.committee.remove', [$activity, $student]) }}">
                                @csrf @method('DELETE')
                                <button class="min-h-11 px-2 text-xs font-semibold text-red-700 hover:underline">{{ __('Remove committee role') }}</button>
                            </form>
                        @endif
                    </div>
                @else
                    <span class="rounded-full bg-slate-100 px-2 py-1 text-xs font-semibold">{{ __(ucfirst($state)) }}</span>
                @endif
            </li>
        @empty
            <li class="py-3 text-sm text-slate-600">{{ __('No registered students or committee members.') }}</li>
        @endforelse
    </ul>
    @if ($editable && $activity->hasEnded() && $roster->isNotEmpty())
        <button form="attendance-form" class="{{ $primary }} mt-2">{{ __('Save attendance') }}</button>
    @endif
    @if ($roster->hasPages())
        <div class="mt-4">{{ $roster->links() }}</div>
    @endif
    @if ($editable && $activity->hasEnded())
        <form method="POST" action="{{ route('coordinator.programme-reports.committee.add', $activity) }}" class="mt-4 grid gap-3 border-t border-slate-200 pt-4 sm:grid-cols-3 sm:items-end">
            @csrf
            <label class="text-sm font-medium">{{ __('Matric Number') }}
                <input required name="matric_no" maxlength="50" value="{{ old('matric_no') }}" class="{{ $field }}">
            </label>
            <label class="text-sm font-medium">{{ __('Committee role') }}
                <input required name="committee_role" maxlength="255" value="{{ old('committee_role') }}" class="{{ $field }}">
            </label>
            <button class="{{ $secondary }}">{{ __('Add present committee member') }}</button>
        </form>
    @endif
</section>
