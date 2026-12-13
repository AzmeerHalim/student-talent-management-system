@extends('layouts.talentsys')

@section('title', __('Activity Details'))

@section('content')
<div class="max-w-7xl mx-auto space-y-6">
    <a href="{{ route('itc.activities.index') }}" class="inline-flex min-h-11 items-center gap-2 text-sm font-medium text-violet-700 hover:underline">
        <i data-lucide="arrow-left" class="w-4 h-4" aria-hidden="true"></i> {{ __('Back to Activities') }}
    </a>

    <header class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="h-1 gradient-primary" aria-hidden="true"></div>
        <div class="flex flex-wrap items-start justify-between gap-4 p-4 sm:p-6">
            <div class="min-w-0 flex-1 basis-72">
                <p class="text-xs font-semibold text-violet-700">
                    {{ $activity->activity_type }} · {{ __(ucfirst($activity->activity_level)) }}
                </p>
                <h2 class="mt-1 break-words text-xl font-bold text-slate-800 sm:text-2xl">{{ $activity->activity_name }}</h2>
                @if ($activity->category)
                    <p class="mt-2 break-words text-sm text-slate-600">{{ $activity->category->displayName() }}</p>
                @endif
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('itc.activities.edit', $activity) }}" class="inline-flex min-h-11 items-center gap-2 rounded-lg bg-violet-600 px-4 text-sm font-semibold text-white hover:bg-violet-700">
                    <i data-lucide="pencil" class="h-4 w-4" aria-hidden="true"></i> {{ __('Edit Activity') }}
                </a>
                <a href="{{ route('itc.activities.create', ['copy_from' => $activity->id]) }}" class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-slate-300 px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    <i data-lucide="copy" class="h-4 w-4" aria-hidden="true"></i> {{ __('Duplicate Activity') }}
                </a>
            </div>
        </div>

        <nav aria-label="{{ __('Activity sections') }}" class="flex flex-wrap gap-x-4 border-t border-slate-200 bg-slate-50 px-4 sm:gap-x-6 sm:px-6">
            @foreach (['activity-overview' => 'Overview', 'roster-title' => 'Participant Roster', 'invitations' => 'Invitations'] as $section => $label)
                <a href="#{{ $section }}" class="inline-flex min-h-11 items-center rounded-sm text-sm font-medium text-slate-700 hover:text-violet-700 hover:underline focus-visible:outline focus-visible:outline-2 focus-visible:outline-violet-600">{{ __($label) }}</a>
            @endforeach
        </nav>
    </header>

    <div class="grid items-start gap-4 xl:grid-cols-[minmax(0,1fr)_minmax(17rem,21rem)]">
        <section aria-labelledby="activity-overview" class="min-w-0 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
            <h3 id="activity-overview" class="scroll-mt-24 text-base font-semibold text-slate-800">{{ __('Overview') }}</h3>
            <dl class="mt-4 grid grid-cols-1 gap-x-5 gap-y-4 rounded-lg bg-slate-50 p-4 text-sm sm:grid-cols-2">
                <div class="min-w-0">
                    <dt class="text-xs text-slate-600">{{ __('Activity Date') }}</dt>
                    <dd class="mt-1 font-medium text-slate-800">
                        {{ $activity->activity_date->locale(app()->getLocale())->translatedFormat('d M Y') }}
                        @if ($activity->activity_end_date && ! $activity->activity_end_date->isSameDay($activity->activity_date))
                            – {{ $activity->activity_end_date->locale(app()->getLocale())->translatedFormat('d M Y') }}
                        @endif
                    </dd>
                </div>
                <div class="min-w-0">
                    <dt class="text-xs text-slate-600">{{ __('Location') }}</dt>
                    <dd class="mt-1 break-words font-medium text-slate-800">{{ $activity->location ?: '—' }}</dd>
                </div>
                <div class="min-w-0">
                    <dt class="text-xs text-slate-600">{{ __('Organizer') }}</dt>
                    <dd class="mt-1 break-words font-medium text-slate-800">{{ $activity->organizer }}</dd>
                </div>
                <div class="min-w-0">
                    <dt class="text-xs text-slate-600">{{ __('Accompanying Lecturer') }}</dt>
                    <dd class="mt-1 break-words font-medium text-slate-800">{{ $activity->accompanyingLecturer?->lecturer_name ?? __('Unassigned') }}</dd>
                </div>
            </dl>

            @if ($activity->description)
                <p class="mt-4 whitespace-pre-line break-words text-sm leading-relaxed text-slate-700">{{ $activity->description }}</p>
            @endif
        </section>

        <div class="min-w-0 space-y-4">
            <section aria-labelledby="registration-title" class="space-y-4 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 id="registration-title" class="text-base font-semibold text-slate-800">{{ __('Registration') }}</h3>
                    <x-activity-registration-status :activity="$activity" />
                </div>
                <dl class="grid grid-cols-2 gap-3 text-sm">
                    <div class="min-w-0">
                        <dt class="text-xs text-slate-600">{{ __('Registration Deadline') }}</dt>
                        <dd class="mt-1 font-medium text-slate-800">{{ $activity->registration_deadline?->locale(app()->getLocale())->translatedFormat('d M Y') ?? __('No deadline') }}</dd>
                    </div>
                    <div class="min-w-0">
                        <dt class="text-xs text-slate-600">{{ __('Availability') }}</dt>
                        <dd class="mt-1 font-medium text-slate-800">{{ $activity->max_participants === null ? __('Unlimited places') : __(':count places remaining', ['count' => $activity->spotsRemaining()]) }}</dd>
                    </div>
                </dl>
                @if ($registrationClosedReason)
                    <p class="rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800">{{ __($registrationClosedReason) }}</p>
                @endif
                <form method="POST" action="{{ route('itc.activities.registration.update', $activity) }}"
                    @if ($activity->is_open) onsubmit="return confirm(@js(__('Close registration for this activity? Existing registrations will stay on the roster.')))" @endif>
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="is_open" value="{{ $activity->is_open ? 0 : 1 }}">
                    <button class="min-h-11 w-full rounded-lg border border-slate-300 px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                        {{ $activity->is_open ? __('Close Registration') : __('Reopen Registration') }}
                    </button>
                </form>
            </section>

            <section aria-labelledby="documents-title" class="space-y-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <h3 id="documents-title" class="text-base font-semibold text-slate-800">{{ __('Documents') }}</h3>
                @if ($activity->paperwork_path)
                    <a class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-violet-700 hover:underline" href="{{ route('activities.paperwork', $activity) }}" target="_blank" rel="noopener">
                        <i data-lucide="file-text" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                        {{ __('View approved paperwork') }}
                    </a>
                @endif
                <p id="roster-export-label" class="text-sm font-medium text-slate-700">{{ __('List of Students Who Joined the Programme') }}</p>
                <div role="group" aria-labelledby="roster-export-label" class="grid grid-cols-3 gap-2">
                    @foreach (['pdf' => 'PDF', 'docx' => 'Word', 'xlsx' => 'Excel'] as $format => $label)
                        <a class="inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-300 px-2 text-sm font-semibold text-slate-700 hover:bg-slate-50" href="{{ route('itc.activities.registrations', [$activity, $format]) }}">{{ $label }}</a>
                    @endforeach
                </div>
            </section>
        </div>
    </div>

    <section aria-labelledby="roster-title" class="space-y-4 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
        <div>
            <h3 id="roster-title" class="scroll-mt-24 text-base font-semibold text-slate-800">{{ __('Participant Roster') }}</h3>
            <p class="text-sm text-slate-500">
                {{ $activity->participations_count }} {{ __('registered') }}
                @if($activity->max_participants)
                    {{ __('· Capacity') }} {{ $activity->max_participants }}
                @endif
            </p>
        </div>

        <div class="grid grid-cols-2 gap-2 md:grid-cols-3 lg:grid-cols-5">
            @foreach (\App\Models\Participation::REVIEW_STAGES as $stage)
                @php
                    $active = ($rosterFilters['stage'] ?? null) === $stage;
                @endphp
                <a href="{{ route('itc.activities.show', ['activity' => $activity, 'roster_q' => $rosterFilters['roster_q'] ?? null, 'stage' => $active ? null : $stage]) }}#roster-title"
                    @if ($active) aria-current="true" @endif
                    class="flex min-w-0 flex-col justify-between rounded-lg border p-3 focus-visible:outline focus-visible:outline-2 focus-visible:outline-violet-600 {{ $active ? 'border-violet-300 bg-violet-50' : 'border-slate-200 bg-slate-50 hover:border-violet-300' }}">
                    <span class="block text-xs font-medium text-slate-600">{{ __($stage) }}</span>
                    <span class="mt-1 block text-xl font-bold text-slate-800">{{ $stageCounts->get($stage, 0) }}</span>
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('itc.activities.show', $activity) }}#roster-title" class="flex flex-wrap items-end gap-2">
            @if (isset($rosterFilters['stage']))
                <input type="hidden" name="stage" value="{{ $rosterFilters['stage'] }}">
            @endif
            <label class="w-full max-w-sm text-sm font-medium text-slate-700">
                {{ __('Search roster') }}
                <input type="search" name="roster_q" value="{{ $rosterFilters['roster_q'] ?? '' }}" maxlength="255" placeholder="{{ __('Student name or matric number') }}"
                    class="mt-1 block min-h-11 w-full rounded-lg border-slate-300 text-sm focus:border-violet-500 focus:ring-violet-500">
            </label>
            <button class="min-h-11 rounded-lg bg-violet-600 px-4 text-sm font-semibold text-white hover:bg-violet-700">{{ __('Search') }}</button>
            @if (! empty($rosterFilters['stage']) || ! empty($rosterFilters['roster_q']))
                <a href="{{ route('itc.activities.show', $activity) }}#roster-title" class="inline-flex min-h-11 items-center px-2 text-sm font-semibold text-violet-700 hover:underline">{{ __('Clear roster filters') }}</a>
            @endif
        </form>

        @if($participations->isEmpty())
            <p class="rounded-lg border border-dashed border-slate-200 bg-slate-50 p-6 text-center text-sm text-slate-600">
                {{ $activity->participations_count ? __('No registrations match these roster filters.') : __('No students have registered for this activity yet.') }}
            </p>
        @else
            <div class="hidden overflow-hidden rounded-lg border border-slate-200 md:block">
                <table class="w-full table-fixed text-left text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50 text-slate-600">
                        <tr>
                            <th scope="col" class="w-1/3 px-4 py-3 font-medium">{{ __('Student') }}</th>
                            <th scope="col" class="w-1/5 px-4 py-3 font-medium">{{ __('Matric Number') }}</th>
                            <th scope="col" class="w-1/5 px-4 py-3 font-medium">{{ __('Registered') }}</th>
                            <th scope="col" class="px-4 py-3 font-medium">{{ __('Review Status') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($participations as $participation)
                            <tr>
                                <td class="break-words px-4 py-3 font-medium text-slate-800">
                                    <div class="flex items-center gap-2">
                                        <x-profile-avatar :student="$participation->student" :lazy="true" class="h-8 w-8 rounded-full text-xs" />
                                        <div class="min-w-0">
                                            {{ $participation->student?->user?->name ?? $participation->student?->student_name ?? __('Student record unavailable') }}
                                            @if($participation->outcome)
                                                <p class="text-xs text-slate-600">{{ __('Result') }} · {{ $participation->outcome->label() }}</p>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="break-words px-4 py-3 text-slate-600">{{ $participation->student?->matric_no ?? '—' }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $participation->created_at?->locale(app()->getLocale())->translatedFormat('d M Y') ?? '—' }}</td>
                                <td class="px-4 py-3"><x-review-stage :stage="$participation->reviewStage()" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <ul class="space-y-3 md:hidden">
                @foreach($participations as $participation)
                    <li class="space-y-2 rounded-lg border border-slate-200 p-4">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div class="flex min-w-0 items-center gap-2">
                                <x-profile-avatar :student="$participation->student" :lazy="true" class="h-8 w-8 rounded-full text-xs" />
                                <p class="min-w-0 break-words text-sm font-semibold text-slate-800">{{ $participation->student?->user?->name ?? $participation->student?->student_name ?? __('Student record unavailable') }}</p>
                            </div>
                            <x-review-stage :stage="$participation->reviewStage()" />
                        </div>
                        <p class="text-xs text-slate-600">{{ $participation->student?->matric_no ?? '—' }}</p>
                        @if($participation->outcome)
                            <p class="text-xs text-slate-600">{{ __('Result') }} · {{ $participation->outcome->label() }}</p>
                        @endif
                        @if($participation->created_at)
                            <p class="text-xs text-slate-500">{{ __('Registered') }} {{ $participation->created_at->locale(app()->getLocale())->translatedFormat('d M Y') }}</p>
                        @endif
                    </li>
                @endforeach
            </ul>

            {{ $participations->links() }}
        @endif
    </section>

    <section id="invitations" aria-labelledby="invitations-title" class="scroll-mt-24 space-y-4 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h3 id="invitations-title" class="text-base font-semibold text-slate-800">{{ __('Invitations') }}</h3>
                <p class="mt-1 text-sm text-slate-600">
                    {{ $invitedStudentsCount }} {{ __('invited ·') }} {{ $registeredInviteesCount }} {{ __('registered after invitation') }}
                    @if ($invitedStudentsCount > 0)
                        · {{ round($registeredInviteesCount / $invitedStudentsCount * 100) }}{{ __('% registered') }}
                    @endif
                </p>
            </div>
            @if($registrationClosedReason === null && $invitationRecipients->total() > 0)
                <form method="POST" action="{{ route('itc.activities.invite', $activity) }}"
                    onsubmit="return confirm(@js(__('Send invitations to all eligible matching students?')))">
                    @csrf
                    <button type="submit" class="inline-flex min-h-11 items-center gap-2 rounded-lg bg-violet-600 px-4 py-2 text-sm font-semibold text-white hover:bg-violet-700">
                        <i data-lucide="send" class="w-4 h-4" aria-hidden="true"></i> {{ __('Invite Matching Students') }}
                    </button>
                </form>
            @endif
        </div>

        @if($registrationClosedReason !== null)
            <p class="text-sm text-amber-700">{{ __($registrationClosedReason) }}</p>
        @endif

        @if($activity->getTalentsArray() === [])
            <p class="text-sm text-slate-500">{{ __('Add skills and interests in Edit Activity to find matching students.') }}</p>
        @else
            <p class="break-words text-sm text-slate-600">{{ __('Skills and interests to match') }} · {{ implode(', ', $activity->getTalentsArray()) }}</p>
        @endif
        @if($activity->getTalentsArray() !== [] && $invitationRecipients->total() === 0)
            <p class="text-sm text-slate-500">{{ __('No new matching students to invite.') }}</p>
        @elseif($invitationRecipients->total() > 0)
            <div>
                <h4 class="text-sm font-semibold text-slate-800">{{ __('Recipient Preview') }}</h4>
                <p class="mt-1 text-xs text-slate-500">{{ $invitationRecipients->total() }} {{ __('eligible matching') }} {{ Str::plural('student', $invitationRecipients->total()) }}</p>
            </div>
            <ul class="divide-y divide-slate-100 rounded-lg border border-slate-200">
                @foreach($invitationRecipients as $recipient)
                    <li class="flex flex-wrap justify-between gap-x-4 gap-y-1 px-3 py-2.5 text-sm">
                        <span class="min-w-0 break-words font-medium text-slate-800">{{ $recipient->user?->name ?? $recipient->student_name }}</span>
                        <span class="min-w-0 break-words text-slate-600">{{ $recipient->matric_no }}</span>
                    </li>
                @endforeach
            </ul>
            {{ $invitationRecipients->links() }}
        @endif

        @if($manualRecipients !== null)
            <div class="space-y-3 rounded-xl border border-slate-200 bg-slate-50 p-4">
                <h4 class="text-sm font-semibold text-slate-800">{{ __('Choose Students to Invite') }}</h4>
                <form method="GET" action="{{ route('itc.activities.show', $activity) }}#invitations" class="space-y-1">
                    @foreach ($rosterFilters as $key => $value)
                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endforeach
                    <label for="invite-q" class="block text-sm font-medium text-slate-700">{{ __('Student name or matric number') }}</label>
                    <div class="flex flex-wrap gap-2">
                        <input type="search" id="invite-q" name="invite_q" value="{{ $inviteSearch }}" maxlength="255"
                            class="min-h-11 w-full flex-1 rounded-lg border-slate-300 bg-white text-sm focus:border-violet-500 focus:ring-violet-500 sm:w-auto">
                        <button type="submit" class="min-h-11 rounded-lg border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 hover:bg-slate-100">{{ __('Search students') }}</button>
                    </div>
                </form>

                @error('student_ids')
                    <p role="alert" class="text-sm text-red-700">{{ $message }}</p>
                @enderror
                @error('student_ids.*')
                    <p role="alert" class="text-sm text-red-700">{{ $message }}</p>
                @enderror

                @if ($manualRecipients->isEmpty())
                    <p class="text-sm text-slate-500">{{ $inviteSearch !== '' ? __('No students found matching your criteria.') : __('No eligible students to invite.') }}</p>
                @else
                    <form method="POST" action="{{ route('itc.activities.invite.selected', $activity) }}" class="space-y-3"
                        onsubmit="return confirm(@js(__('Send invitations to the selected students?')))">
                        @csrf
                        <div class="divide-y divide-slate-100 rounded-lg border border-slate-200 bg-white">
                            @foreach ($manualRecipients as $recipient)
                                <label class="flex min-h-11 cursor-pointer items-center gap-3 px-3 py-2 text-sm hover:bg-slate-50">
                                    <input type="checkbox" name="student_ids[]" value="{{ $recipient->id }}"
                                        @checked(in_array($recipient->id, (array) old('student_ids', [])))
                                        class="shrink-0 rounded border-slate-300 text-violet-600 focus:ring-violet-500">
                                    <span class="flex min-w-0 flex-1 flex-wrap justify-between gap-x-3">
                                        <span class="break-words font-medium text-slate-800">{{ $recipient->user?->name ?? $recipient->student_name }}</span>
                                        <span class="text-slate-600">{{ $recipient->matric_no }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        <button type="submit" class="inline-flex min-h-11 items-center gap-2 rounded-lg bg-violet-600 px-4 py-2 text-sm font-semibold text-white hover:bg-violet-700">
                            <i data-lucide="send" class="h-4 w-4" aria-hidden="true"></i> {{ __('Send Selected Invitations') }}
                        </button>
                    </form>
                @endif
                {{ $manualRecipients->links() }}
            </div>
        @endif
    </section>
</div>
@endsection
