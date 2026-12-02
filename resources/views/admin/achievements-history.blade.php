@extends('layouts.talentsys')

@section('title', 'Achievement Approval History')

@section('content')
<div class="max-w-7xl mx-auto space-y-5">
    <div>
        <h2 class="text-xl font-bold text-slate-800">Achievement Approval History</h2>
        <p class="mt-1 text-sm text-slate-500">Final coordinator decisions for self-submitted achievements.</p>
    </div>

    @include('admin.approvals-tabs')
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
                    <p class="text-sm text-slate-600">{{ $achievement->student?->user?->name }} · {{ $achievement->student?->matric_no }}</p>
                    <p class="mt-1 text-xs text-slate-500">{{ $achievement->category?->name ?? 'Uncategorised' }}</p>
                </div>
                <div class="min-w-0 space-y-1 text-sm text-slate-600">
                    @if(! $legacyDecision)
                        <p>Verified by {{ $achievement->lecturerReviewer?->name ?? 'Lecturer' }}</p>
                    @endif
                    <p>{{ $reviewer ? 'Reviewed by '.$reviewer->name : 'Reviewer unavailable' }}</p>
                    @if($notes)
                        <p class="break-words whitespace-pre-line">{{ $notes }}</p>
                    @endif
                    @include('admin.approvals-reassignments', ['reassignments' => $achievement->lecturerReassignments])
                </div>
                <div>
                    @if($decision === 'approved')
                        <span class="inline-flex rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-semibold text-emerald-700">Approved · {{ $achievement->score }} points</span>
                    @else
                        <span class="inline-flex rounded-full bg-red-100 px-2 py-0.5 text-xs font-semibold text-red-700">Rejected</span>
                    @endif
                    <p class="mt-1 text-xs text-slate-500">{{ $decisionAt?->format('d M Y H:i') ?? 'Date unavailable' }}</p>
                </div>
            </article>
        @empty
            <p class="rounded-xl border border-slate-200 bg-white px-4 py-10 text-center text-sm text-slate-500">No final achievement decisions match these filters.</p>
        @endforelse

        {{ $achievements->links() }}
    </div>
</div>
@endsection
