@extends('layouts.talentsys')

@section('title', __('Participation Details'))

@section('content')
<div class="max-w-3xl mx-auto space-y-4">
    <a href="{{ route('student.participations.index') }}" class="text-sm text-violet-600 hover:text-violet-700 flex items-center gap-1">
        <i data-lucide="arrow-left" class="w-4 h-4"></i> {{ __('Back') }}
    </a>

    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
        <h2 class="text-lg font-bold text-slate-800 mb-2">{{ $participation->activity->activity_name }}</h2>
        <p class="text-sm text-slate-500 mb-4">{{ $participation->activity->activity_date->locale(app()->getLocale())->translatedFormat('d M Y') }} · {{ $participation->activity->location }}</p>

        <div class="grid grid-cols-2 gap-4 text-sm">
            <div><p class="text-slate-500">{{ __('Role') }}</p><p class="font-medium text-slate-800">{{ $participation->participation_role ?? '—' }}</p></div>
            @if($participation->outcome)
                <div><p class="text-slate-500">{{ __('Result') }}</p><p class="font-medium text-slate-800">{{ $participation->outcome->label() }}</p></div>
            @endif
            <div><p class="text-slate-500">{{ __('Lecturer') }}</p><p class="font-medium text-slate-800">{{ $participation->accompanyingLecturer?->lecturer_name ?? '—' }}</p></div>
            <div><p class="mb-1 text-slate-500">Status</p>
                <x-review-stage :stage="$participation->reviewStage()" />
            </div>
            <div><p class="text-slate-500">{{ __('Approved At') }}</p><p class="font-medium text-slate-800">{{ $participation->verified_at?->locale(app()->getLocale())->translatedFormat('d M Y H:i') ?? '—' }}</p></div>
        </div>

        @if($participation->hasEditableProofStatus() && ! $participation->activity->hasEnded())
            <p class="mt-4 text-sm text-slate-600">{{ __('Proof opens on :date.', ['date' => $participation->activity->endDate()->addDay()->locale(app()->getLocale())->translatedFormat('d M Y')]) }}</p>
        @elseif($participation->reviewStage() === 'Awaiting Proof')
            <p class="mt-4 text-sm text-slate-600">{{ __('Upload a certificate or event photo after attending to send this participation for lecturer review.') }}</p>
        @endif

        @if($participation->verification_notes)
        <div class="mt-4 p-3 bg-slate-50 rounded-lg text-sm">
            <p class="text-xs text-slate-500 mb-1">{{ __('Verification Notes') }}</p>
            <p class="text-slate-800">{{ $participation->verification_notes }}</p>
        </div>
        @endif

        @if($participation->participation_status === 'rejected' && $participation->rejection_reason)
        <div class="mt-4 p-3 bg-red-50 rounded-lg text-sm">
            <p class="mb-1 font-semibold text-red-700">{{ __('Correction requested by') }} {{ $participation->coordinator_status === 'rejected' ? 'the coordinator' : 'the lecturer' }}</p>
            <p class="whitespace-pre-line text-red-700">{{ $participation->rejection_reason }}</p>
        </div>
        @endif

        <div class="mt-4 flex flex-wrap gap-3">
            @if($participation->canSubmitProof())
                <a href="{{ route('student.participations.edit', $participation) }}" class="flex items-center gap-1 rounded-lg bg-violet-600 px-4 py-2 text-sm font-medium text-white hover:bg-violet-700">
                    <i data-lucide="upload" class="w-4 h-4"></i> {{ __($participation->proofActionLabel()) }}
                </a>
            @endif
            @if($participation->certificate_path)
                <a href="{{ asset('storage/'.$participation->certificate_path) }}" target="_blank" class="text-sm text-violet-600 hover:text-violet-700 font-medium flex items-center gap-1">
                    <i data-lucide="file-text" class="w-4 h-4"></i> {{ __('View Certificate') }}
                </a>
            @endif
            @if($participation->event_photo_path)
                <a href="{{ asset('storage/'.$participation->event_photo_path) }}" target="_blank" class="text-sm text-violet-600 hover:text-violet-700 font-medium flex items-center gap-1">
                    <i data-lucide="image" class="w-4 h-4"></i> {{ __('View Event Photo') }}
                </a>
            @endif
        </div>
    </div>
    <div class="grid gap-4 sm:grid-cols-2">
        <div class="rounded-xl border border-slate-200 bg-white p-4 text-sm shadow-sm">
            <h3 class="font-semibold text-slate-800">{{ __('Lecturer Review') }}</h3>
            @if($participation->lecturer_reviewed_at)
                <p class="mt-2 text-slate-600">{{ $participation->lecturerReviewer?->name ?? __('Lecturer') }} · {{ $participation->lecturer_reviewed_at->locale(app()->getLocale())->translatedFormat('d M Y H:i') }}</p>
                @if($participation->lecturer_notes && $participation->lecturer_status !== 'rejected')
                    <p class="mt-2 whitespace-pre-line text-slate-600">{{ $participation->lecturer_notes }}</p>
                @endif
            @else
                <p class="mt-2 text-slate-500">{{ $participation->hasEvidence() ? __('Awaiting lecturer review.') : __('Review starts after you upload proof.') }}</p>
            @endif
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 text-sm shadow-sm">
            <h3 class="font-semibold text-slate-800">{{ __('Coordinator Approval') }}</h3>
            @if($participation->coordinator_reviewed_at)
                <p class="mt-2 text-slate-600">{{ $participation->coordinatorReviewer?->name ?? __('Coordinator') }} · {{ $participation->coordinator_reviewed_at->locale(app()->getLocale())->translatedFormat('d M Y H:i') }}</p>
            @else
                <p class="mt-2 text-slate-500">{{ $participation->lecturer_status === 'verified' ? __('Awaiting the final decision.') : __('The coordinator reviews after lecturer verification.') }}</p>
            @endif
        </div>
    </div>
</div>
@endsection
