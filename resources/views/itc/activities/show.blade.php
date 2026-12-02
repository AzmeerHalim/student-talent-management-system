@extends('layouts.talentsys')

@section('title', 'Activity Details')

@section('content')
<div class="max-w-7xl mx-auto space-y-6">
    <a href="{{ route('itc.activities.index') }}" class="inline-flex min-h-11 items-center gap-2 text-sm font-medium text-violet-700 hover:underline">
        <i data-lucide="arrow-left" class="w-4 h-4" aria-hidden="true"></i> Back to Activities
    </a>

    <section aria-labelledby="activity-title" class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="min-w-0">
                <h2 id="activity-title" class="break-words text-xl font-bold text-slate-800">{{ $activity->activity_name }}</h2>
                <p class="mt-1 break-words text-sm text-slate-500">
                    {{ $activity->activity_type }} · {{ ucfirst($activity->activity_level) }}
                    @if($activity->category) · {{ $activity->category->name }} @endif
                </p>
            </div>
            <a href="{{ route('itc.activities.edit', $activity) }}" class="inline-flex min-h-11 items-center gap-2 rounded-lg bg-violet-600 px-4 py-2 text-sm font-semibold text-white hover:bg-violet-700">
                <i data-lucide="pencil" class="w-4 h-4" aria-hidden="true"></i> Edit Activity
            </a>
        </div>

        <dl class="mt-5 grid grid-cols-2 gap-4 text-sm lg:grid-cols-4">
            <div class="min-w-0">
                <dt class="text-xs text-slate-500">Activity Date</dt>
                <dd class="mt-1 font-medium text-slate-800">{{ $activity->activity_date->format('d M Y') }}</dd>
            </div>
            <div class="min-w-0">
                <dt class="text-xs text-slate-500">Registration Deadline</dt>
                <dd class="mt-1 font-medium text-slate-800">{{ $activity->registration_deadline?->format('d M Y') ?? 'No deadline' }}</dd>
            </div>
            <div class="min-w-0">
                <dt class="text-xs text-slate-500">Accompanying Lecturer</dt>
                <dd class="mt-1 break-words font-medium text-slate-800">{{ $activity->accompanyingLecturer?->lecturer_name ?? 'Unassigned' }}</dd>
            </div>
            <div class="min-w-0">
                <dt class="text-xs text-slate-500">Registration</dt>
                <dd class="mt-1">
                    @if($registrationClosedReason === null)
                        <span class="inline-flex rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-700">Open</span>
                    @else
                        <span class="inline-flex rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700">Closed</span>
                    @endif
                </dd>
            </div>
        </dl>
    </section>

    <section aria-labelledby="roster-title" class="space-y-4">
        <div>
            <h3 id="roster-title" class="text-base font-semibold text-slate-800">Participant Roster</h3>
            <p class="text-sm text-slate-500">
                {{ $activity->participations_count }} registered
                @if($activity->max_participants)
                    · Capacity {{ $activity->max_participants }}
                @endif
            </p>
        </div>

        <dl class="grid grid-cols-2 gap-3 md:grid-cols-3 lg:grid-cols-5">
            @foreach(['Awaiting Proof', 'Awaiting Lecturer', 'Awaiting Coordinator', 'Approved', 'Needs Correction'] as $stage)
                <div class="rounded-xl border border-slate-200 bg-white p-3 shadow-sm sm:p-4">
                    <dt class="text-xs font-medium text-slate-600">{{ $stage }}</dt>
                    <dd class="mt-1 text-xl font-bold text-slate-800">{{ $stageCounts->get($stage, 0) }}</dd>
                </div>
            @endforeach
        </dl>

        @if($participations->isEmpty())
            <p class="rounded-xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500 shadow-sm">
                No students have registered for this activity yet.
            </p>
        @else
            <div class="hidden overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm md:block">
                <table class="w-full table-fixed text-left text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50 text-slate-600">
                        <tr>
                            <th scope="col" class="w-1/3 px-4 py-3 font-medium">Student</th>
                            <th scope="col" class="w-1/5 px-4 py-3 font-medium">Matric Number</th>
                            <th scope="col" class="w-1/5 px-4 py-3 font-medium">Registered</th>
                            <th scope="col" class="px-4 py-3 font-medium">Review Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($participations as $participation)
                            <tr>
                                <td class="break-words px-4 py-3 font-medium text-slate-800">{{ $participation->student?->user?->name ?? $participation->student?->student_name ?? 'Student record unavailable' }}</td>
                                <td class="break-words px-4 py-3 text-slate-600">{{ $participation->student?->matric_no ?? '—' }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $participation->created_at?->format('d M Y') ?? '—' }}</td>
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
                            <p class="min-w-0 break-words text-sm font-semibold text-slate-800">{{ $participation->student?->user?->name ?? $participation->student?->student_name ?? 'Student record unavailable' }}</p>
                            <x-review-stage :stage="$participation->reviewStage()" />
                        </div>
                        <p class="text-xs text-slate-600">{{ $participation->student?->matric_no ?? '—' }}</p>
                        @if($participation->created_at)
                            <p class="text-xs text-slate-500">Registered {{ $participation->created_at->format('d M Y') }}</p>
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
                <h3 id="invitations-title" class="text-base font-semibold text-slate-800">Invitations</h3>
                <p class="mt-1 text-sm text-slate-600">
                    {{ $invitedStudentsCount }} invited · {{ $registeredInviteesCount }} registered after invitation
                </p>
            </div>
            @if($registrationClosedReason === null && $invitationRecipients->total() > 0)
                <form method="POST" action="{{ route('itc.activities.invite', $activity) }}"
                    onsubmit="return confirm('Send invitations to all eligible matching students?')">
                    @csrf
                    <button type="submit" class="inline-flex min-h-11 items-center gap-2 rounded-lg bg-violet-600 px-4 py-2 text-sm font-semibold text-white hover:bg-violet-700">
                        <i data-lucide="send" class="w-4 h-4" aria-hidden="true"></i> Send Invitations
                    </button>
                </form>
            @endif
        </div>

        @if($registrationClosedReason !== null)
            <p class="text-sm text-amber-700">{{ $registrationClosedReason }}</p>
        @endif

        @if($activity->getTalentsArray() === [])
            <p class="text-sm text-slate-500">Set the required talents in Edit Activity to find matching students.</p>
        @elseif($invitationRecipients->total() === 0)
            <p class="text-sm text-slate-500">No new matching students to invite.</p>
        @else
            <div>
                <h4 class="text-sm font-semibold text-slate-800">Recipient Preview</h4>
                <p class="mt-1 text-xs text-slate-500">{{ $invitationRecipients->total() }} eligible matching {{ Str::plural('student', $invitationRecipients->total()) }}</p>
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
