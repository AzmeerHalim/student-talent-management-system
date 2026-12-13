@extends('layouts.talentsys')

@section('title', __('Self-Submission History'))

@section('content')
<div class="max-w-7xl mx-auto space-y-5">
    <div>
        <h2 class="text-xl font-bold text-slate-800">{{ __('Self-Submission History') }}</h2>
        <p class="mt-1 text-sm text-slate-500">{{ __('Final coordinator decisions for self-submitted achievements.') }}</p>
    </div>

    @include('admin.approvals-filters')

    <div class="space-y-3">
        @forelse($achievements as $achievement)
            @php
                $legacyDecision = $achievement->coordinator_status === 'pending';
                $decision = $legacyDecision ? $achievement->status : $achievement->coordinator_status;
                $reviewer = $legacyDecision ? $achievement->reviewedBy : $achievement->coordinatorReviewer;
                $decisionAt = $legacyDecision ? $achievement->reviewed_at : $achievement->coordinator_reviewed_at;
                $notes = $achievement->coordinator_notes ?? $achievement->rejection_reason;
            @endphp
            <article class="grid gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm md:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto]">
                <div class="min-w-0">
                    <h3 class="font-semibold text-slate-800 break-words">{{ $achievement->title }}</h3>
                    <div class="mt-1 flex items-center gap-2">
                        <x-profile-avatar :student="$achievement->student" :lazy="true" class="h-8 w-8 rounded-full text-xs" />
                        <p class="min-w-0 break-words text-sm text-slate-600">{{ $achievement->student?->user?->name }} · {{ $achievement->student?->matric_no }}</p>
                    </div>
                    <p class="mt-1 text-xs text-slate-500">{{ $achievement->category?->displayName() ?? __('Uncategorised') }}@if($achievement->outcome) · {{ $achievement->outcome->label() }}@endif</p>
                </div>
                <div class="min-w-0 space-y-1 text-sm text-slate-600">
                    @if($achievement->isDirectCoordinatorReview())
                        <p class="font-medium text-violet-700">{{ __('Direct Coordinator Review') }}</p>
                    @elseif(! $legacyDecision)
                        <p>{{ __('Verified by') }} {{ $achievement->lecturerReviewer?->name ?? __('Lecturer') }}</p>
                    @endif
                    <p>{{ $reviewer ? __('Reviewed by :name', ['name' => $reviewer->name]) : __('Reviewer unavailable') }}</p>
                    @if($notes)
                        <p class="break-words whitespace-pre-line">{{ $notes }}</p>
                    @endif
                    @include('admin.approvals-reassignments', ['reassignments' => $achievement->lecturerReassignments])
                </div>
                <div>
                    @if($decision === 'approved')
                        <span class="inline-flex rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-semibold text-emerald-700">{{ __('Approved ·') }} {{ $achievement->score }} {{ __('points') }}</span>
                    @else
                        <span class="inline-flex rounded-full bg-red-100 px-2 py-0.5 text-xs font-semibold text-red-700">{{ __('Rejected') }}</span>
                    @endif
                    <p class="mt-1 text-xs text-slate-500">{{ $decisionAt?->locale(app()->getLocale())->translatedFormat('d M Y H:i') ?? __('Date unavailable') }}</p>
                </div>
            </article>
        @empty
            <p class="rounded-xl border border-slate-200 bg-white px-4 py-10 text-center text-sm text-slate-500">{{ __('No final achievement decisions match these filters.') }}</p>
        @endforelse

        {{ $achievements->links() }}
    </div>
</div>
@endsection
