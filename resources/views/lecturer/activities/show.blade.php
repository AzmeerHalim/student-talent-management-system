@extends('layouts.talentsys')

@section('title', __('Participant Roster'))

@section('content')
<div class="mx-auto max-w-6xl space-y-5">
    <a href="{{ route('lecturer.activities.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-violet-700 hover:underline">
        <i data-lucide="arrow-left" class="h-4 w-4" aria-hidden="true"></i> {{ __('My Activities') }}
    </a>

    <header class="flex flex-wrap items-start justify-between gap-3">
        <div class="min-w-0">
            <h2 class="break-words text-xl font-bold text-slate-800">{{ $activity->activity_name }}</h2>
            <p class="mt-1 text-sm text-slate-500">{{ $isActivityLecturer ? __('Participant Roster') : __('Your Assigned Participants') }}</p>
        </div>
        <a href="{{ route('lecturer.verifications.index', ['activity' => $activity->id]) }}"
            class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">
            <i data-lucide="clipboard-check" class="h-4 w-4" aria-hidden="true"></i> {{ __('Verification Queue') }}
        </a>
    </header>

    <dl class="grid grid-cols-3 gap-2 sm:gap-4">
        @foreach(['Registered' => $registered, 'Proof Submitted' => $submitted, 'Not Yet Submitted' => $registered - $submitted] as $label => $count)
            <div class="rounded-xl border border-slate-200 bg-white p-3 shadow-sm sm:p-4">
                <dt class="text-xs font-medium text-slate-600 sm:text-sm">{{ __($label) }}</dt>
                <dd class="mt-1 text-xl font-bold text-slate-800">{{ $count }}</dd>
            </div>
        @endforeach
    </dl>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        @if($participations->isNotEmpty())
            <div class="hidden overflow-x-auto md:block">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-100 bg-slate-50 text-slate-600">
                        <tr>
                            <th scope="col" class="px-4 py-3 font-semibold">{{ __('Student') }}</th>
                            <th scope="col" class="px-4 py-3 font-semibold">{{ __('Matric Number') }}</th>
                            <th scope="col" class="px-4 py-3 font-semibold">{{ __('Proof Status') }}</th>
                            <th scope="col" class="px-4 py-3 font-semibold">{{ __('Review Stage') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($participations as $participation)
                            <tr>
                                <th scope="row" class="px-4 py-3 font-medium text-slate-800">
                                    <div class="flex items-center gap-2">
                                        <x-profile-avatar :student="$participation->student" :lazy="true" class="h-8 w-8 rounded-full text-xs" />
                                        <span class="min-w-0 break-words">{{ $participation->student->user?->name ?? $participation->student->student_name ?? __('Student') }}</span>
                                    </div>
                                </th>
                                <td class="px-4 py-3 text-slate-600">{{ $participation->student->matric_no }}</td>
                                <td class="px-4 py-3">@include('lecturer.activities._proof-status', ['hasProof' => $participation->hasEvidence()])</td>
                                <td class="px-4 py-3"><x-review-stage :stage="$participation->reviewStage()" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <ul class="divide-y divide-slate-100 md:hidden">
                @foreach($participations as $participation)
                    <li class="space-y-2 p-4">
                        <div class="flex items-center gap-2">
                            <x-profile-avatar :student="$participation->student" :lazy="true" class="h-8 w-8 rounded-full text-xs" />
                            <div class="min-w-0">
                                <p class="break-words text-sm font-semibold text-slate-800">{{ $participation->student->user?->name ?? $participation->student->student_name ?? __('Student') }}</p>
                                <p class="mt-0.5 text-xs text-slate-500">{{ $participation->student->matric_no }}</p>
                            </div>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            @include('lecturer.activities._proof-status', ['hasProof' => $participation->hasEvidence()])
                            <x-review-stage :stage="$participation->reviewStage()" />
                        </div>
                    </li>
                @endforeach
            </ul>
        @else
            <p class="p-8 text-center text-sm text-slate-500">{{ __('No students have registered for this activity yet.') }}</p>
        @endif
    </div>

    {{ $participations->links() }}
</div>
@endsection
