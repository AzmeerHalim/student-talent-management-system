@extends('layouts.talentsys')

@section('title', __('Activity Details'))

@section('content')
<div class="max-w-7xl mx-auto space-y-6">
    <a href="{{ route('itc.activities.index') }}" class="inline-flex min-h-11 items-center gap-2 text-sm font-medium text-violet-700 hover:underline">
        <i data-lucide="arrow-left" class="w-4 h-4" aria-hidden="true"></i> {{ __('Back to Activities') }}
    </a>

    <section aria-labelledby="activity-title" class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="min-w-0">
                <h2 id="activity-title" class="break-words text-xl font-bold text-slate-800">{{ $activity->activity_name }}</h2>
                <p class="mt-1 break-words text-sm text-slate-500">
                    {{ $activity->activity_type }} · {{ __(ucfirst($activity->activity_level)) }}
                    @if($activity->category) · {{ $activity->category->name }} @endif
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('itc.activities.edit', $activity) }}" class="inline-flex min-h-11 items-center gap-2 rounded-lg bg-violet-600 px-4 text-sm font-semibold text-white hover:bg-violet-700">
                    <i data-lucide="pencil" class="h-4 w-4" aria-hidden="true"></i> {{ __('Edit Activity') }}
                </a>
                <a href="{{ route('itc.activities.create', ['copy_from' => $activity->id]) }}" class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-slate-300 px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    <i data-lucide="copy" class="h-4 w-4" aria-hidden="true"></i> {{ __('Duplicate Activity') }}
                </a>
            </div>
        </div>

        @if ($activity->paperwork_path)
            <div class="mt-4">
                <a class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 px-3 text-sm font-semibold text-violet-700" href="{{ route('activities.paperwork', $activity) }}" target="_blank" rel="noopener">{{ __('View approved paperwork') }}</a>
            </div>
        @endif

        <dl class="mt-5 grid grid-cols-2 gap-4 text-sm lg:grid-cols-4">
            <div class="min-w-0">
                <dt class="text-xs text-slate-500">{{ __('Activity Date') }}</dt>
                <dd class="mt-1 font-medium text-slate-800">
                    {{ $activity->activity_date->locale(app()->getLocale())->translatedFormat('d M Y') }}
                    @if($activity->activity_end_date && ! $activity->activity_end_date->isSameDay($activity->activity_date))
                        – {{ $activity->activity_end_date->locale(app()->getLocale())->translatedFormat('d M Y') }}
                    @endif
                </dd>
            </div>
            <div class="min-w-0">
                <dt class="text-xs text-slate-500">{{ __('Registration Deadline') }}</dt>
                <dd class="mt-1 font-medium text-slate-800">{{ $activity->registration_deadline?->locale(app()->getLocale())->translatedFormat('d M Y') ?? __('No deadline') }}</dd>
            </div>
            <div class="min-w-0">
                <dt class="text-xs text-slate-500">{{ __('Accompanying Lecturer') }}</dt>
                <dd class="mt-1 break-words font-medium text-slate-800">{{ $activity->accompanyingLecturer?->lecturer_name ?? __('Unassigned') }}</dd>
            </div>
            <div class="min-w-0">
                <dt class="text-xs text-slate-500">{{ __('Registration') }}</dt>
                <dd class="mt-1">
                    <x-activity-registration-status :activity="$activity" />
                </dd>
            </div>
        </dl>

        <div class="mt-4 flex flex-wrap gap-x-5 gap-y-2 text-sm text-slate-600">
            <span>{{ __('Organised by') }} {{ $activity->organizer }}</span>
            @if ($activity->location)
                <span class="inline-flex min-w-0 items-start gap-1.5 break-words">
                    <i data-lucide="map-pin" class="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true"></i> {{ $activity->location }}
                </span>
            @endif
        </div>
        @if ($activity->description)
            <p class="mt-3 whitespace-pre-line break-words text-sm text-slate-600">{{ $activity->description }}</p>
        @endif

        <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">
            <div class="space-y-1 text-sm text-slate-600">
                <p>{{ $activity->participations_count }} {{ __('registered ·') }} {{ $activity->max_participants === null ? __('Unlimited places') : __(':count places remaining', ['count' => $activity->spotsRemaining()]) }}</p>
                @if ($registrationClosedReason)
                    <p class="text-xs text-amber-800">{{ __($registrationClosedReason) }}</p>
                @endif
            </div>
            <form method="POST" action="{{ route('itc.activities.registration.update', $activity) }}"
                @if ($activity->is_open) onsubmit="return confirm(@js(__('Close registration for this activity? Existing registrations will stay on the roster.')))" @endif>
                @csrf
                @method('PATCH')
                <input type="hidden" name="is_open" value="{{ $activity->is_open ? 0 : 1 }}">
                <button class="min-h-11 rounded-lg border border-slate-300 px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    {{ $activity->is_open ? __('Close Registration') : __('Reopen Registration') }}
                </button>
            </form>
        </div>
    </section>

    <section class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
        <div>
            <h3 class="text-sm font-semibold text-slate-800">{{ __('Lampiran A · Registration roster') }}</h3>
            <p class="mt-1 text-xs text-slate-600">{{ __('Includes all students who registered.') }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            @foreach (['pdf' => 'PDF', 'docx' => 'Word', 'xlsx' => 'Excel'] as $format => $label)
                <a class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 px-3 text-sm font-semibold text-slate-700 hover:bg-slate-50" href="{{ route('itc.activities.registrations', [$activity, $format]) }}">{{ $label }}</a>
            @endforeach
        </div>
    </section>

    <section aria-labelledby="roster-title" class="space-y-4">
        <div>
            <h3 id="roster-title" class="scroll-mt-24 text-base font-semibold text-slate-800">{{ __('Participant Roster') }}</h3>
            <p class="text-sm text-slate-500">
                {{ $activity->participations_count }} {{ __('registered') }}
                @if($activity->max_participants)
                    {{ __('· Capacity') }} {{ $activity->max_participants }}
                @endif
            </p>
        </div>

        <div class="grid grid-cols-2 gap-3 md:grid-cols-3 lg:grid-cols-5">
            @foreach (\App\Models\Participation::REVIEW_STAGES as $stage)
                @php
                    $active = ($rosterFilters['stage'] ?? null) === $stage;
                @endphp
                <a href="{{ route('itc.activities.show', ['activity' => $activity, 'roster_q' => $rosterFilters['roster_q'] ?? null, 'stage' => $active ? null : $stage]) }}#roster-title"
                    @if ($active) aria-current="true" @endif
                    class="rounded-xl border p-3 shadow-sm focus-visible:outline focus-visible:outline-2 focus-visible:outline-violet-600 sm:p-4 {{ $active ? 'border-violet-300 bg-violet-50' : 'border-slate-200 bg-white hover:border-violet-300' }}">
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
            <p class="rounded-xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500 shadow-sm">
                {{ $activity->participations_count ? __('No registrations match these roster filters.') : __('No students have registered for this activity yet.') }}
            </p>
        @else
            <div class="hidden overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm md:block">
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
                                <td class="break-words px-4 py-3 font-medium text-slate-800">{{ $participation->student?->user?->name ?? $participation->student?->student_name ?? __('Student record unavailable') }}</td>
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
                    <li class="space-y-2 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <p class="min-w-0 break-words text-sm font-semibold text-slate-800">{{ $participation->student?->user?->name ?? $participation->student?->student_name ?? __('Student record unavailable') }}</p>
                            <x-review-stage :stage="$participation->reviewStage()" />
                        </div>
                        <p class="text-xs text-slate-600">{{ $participation->student?->matric_no ?? '—' }}</p>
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
                        <i data-lucide="send" class="w-4 h-4" aria-hidden="true"></i> {{ __('Send Invitations') }}
                    </button>
                </form>
            @endif
        </div>

        @if($registrationClosedReason !== null)
            <p class="text-sm text-amber-700">{{ __($registrationClosedReason) }}</p>
        @endif

        @if($activity->getTalentsArray() === [])
            <p class="text-sm text-slate-500">{{ __('Set the required talents in Edit Activity to find matching students.') }}</p>
        @else
            <p class="break-words text-sm text-slate-600">{{ __('Required talents ·') }} {{ implode(', ', $activity->getTalentsArray()) }}</p>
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
    </section>
</div>
@endsection
