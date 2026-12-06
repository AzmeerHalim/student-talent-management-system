@extends('layouts.talentsys')

@section('title', __('Review Participation'))

@section('content')
<div class="max-w-4xl mx-auto space-y-4">
    <a href="{{ route('coordinator.participation-approvals.index') }}" class="text-sm text-violet-600 hover:text-violet-700 flex items-center gap-1">
        <i data-lucide="arrow-left" class="w-4 h-4"></i> {{ __('Back to queue') }}
    </a>

    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
        <div class="flex flex-wrap justify-between items-start gap-2 mb-4">
            <div>
                <h2 class="text-lg font-bold text-slate-800">{{ $participation->activity->activity_name }}</h2>
                @include('programme-reports.paperwork-link', ['programmeActivity' => $participation->activity])
                <p class="text-sm text-slate-500">{{ $participation->activity->activity_date->locale(app()->getLocale())->translatedFormat('d M Y') }} · {{ $participation->activity->location }}</p>
            </div>
            <span @class(['px-2.5 py-0.5 rounded-full text-xs font-medium', 'bg-emerald-100 text-emerald-700' => $participation->coordinator_status === 'approved', 'bg-red-100 text-red-700' => $participation->lecturer_status === 'rejected' || $participation->coordinator_status === 'rejected', 'bg-amber-100 text-amber-700' => $participation->lecturer_status !== 'rejected' && $participation->coordinator_status === 'pending'])>
                <i data-lucide="clock" class="w-3 h-3 inline"></i> {{ $canReview ? __('Awaiting final approval') : $participation->reviewStage() }}
            </span>
        </div>

        <div class="grid grid-cols-2 gap-4 text-sm">
            <div><p class="text-slate-500">{{ __('Student') }}</p><p class="font-medium text-slate-800">{{ $participation->student->user->name }} ({{ $participation->student->matric_no }})</p></div>
            <div><p class="text-slate-500">{{ __('Programme') }}</p><p class="font-medium text-slate-800">{{ $participation->student->programme }} {{ __('· Year') }} {{ $participation->student->year }}</p></div>
            <div><p class="text-slate-500">{{ __('Participation Role') }}</p><p class="font-medium text-slate-800">{{ $participation->participation_role ?? '—' }}</p></div>
            <div><p class="text-slate-500">{{ __('Result') }}</p><p class="font-medium text-slate-800">{{ $participation->outcome?->label() ?? __('Participation') }}</p></div>
            <div><p class="text-slate-500">{{ __('Accompanying Lecturer') }}</p><p class="font-medium text-slate-800">{{ $participation->accompanyingLecturer?->lecturer_name ?? '—' }}</p></div>
        </div>

        <div class="mt-4 flex gap-3">
            @if($participation->certificate_path)
                <a href="{{ asset('storage/'.$participation->certificate_path) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 text-sm text-violet-600 hover:text-violet-700 font-medium">
                    <i data-lucide="file-text" class="w-4 h-4"></i> {{ __('Certificate') }}
                </a>
            @endif
            @if($participation->event_photo_path)
                <a href="{{ asset('storage/'.$participation->event_photo_path) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 text-sm text-violet-600 hover:text-violet-700 font-medium">
                    <i data-lucide="image" class="w-4 h-4"></i> {{ __('Event Photo') }}
                </a>
            @endif
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-emerald-200 p-5">
        <h3 class="text-sm font-semibold text-emerald-700 flex items-center gap-2 mb-2">
            <i data-lucide="check-circle" class="w-4 h-4"></i> {{ __('Lecturer Review') }}
        </h3>
        <div class="grid grid-cols-2 gap-4 text-sm">
            <div><p class="text-slate-500">{{ __('Reviewed by') }}</p><p class="font-medium text-slate-800">{{ $participation->lecturerReviewer?->name ?? '—' }}</p></div>
            <div><p class="text-slate-500">{{ __('Reviewed at') }}</p><p class="font-medium text-slate-800">{{ $participation->lecturer_reviewed_at?->locale(app()->getLocale())->translatedFormat('d M Y H:i') ?? '—' }}</p></div>
        </div>
        @if($participation->lecturer_notes)
            <div class="mt-3">
                <p class="text-slate-500 text-xs">{{ __('Lecturer notes') }}</p>
                <p class="text-sm text-slate-700 mt-1 whitespace-pre-line">{{ $participation->lecturer_notes }}</p>
            </div>
        @endif
    </div>

    @if($participation->lecturerReassignments->isNotEmpty())
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4">
            @include('admin.approvals-reassignments', ['reassignments' => $participation->lecturerReassignments])
        </div>
    @endif

    @if(in_array($participation->coordinator_status, ['approved', 'rejected']))
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5">
            <h3 class="text-sm font-semibold text-slate-800">{{ __('Final Coordinator Decision') }}</h3>
            <p class="mt-1 text-sm text-slate-600">
                {{ __(ucfirst($participation->coordinator_status)) }} {{ __('by') }} {{ $participation->coordinatorReviewer?->name ?? __('Coordinator') }}
                · {{ $participation->coordinator_reviewed_at?->locale(app()->getLocale())->translatedFormat('d M Y H:i') ?? __('Date unavailable') }}
            </p>
            @if($participation->coordinator_notes)
                <p class="mt-1 break-words whitespace-pre-line text-sm text-slate-600">{{ $participation->coordinator_notes }}</p>
            @endif
        </div>
    @endif

    @if($canReview)
    @if($errors->any())
        <div role="alert" class="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <form method="POST" action="{{ route('coordinator.participation-approvals.approve', $participation) }}" class="bg-white rounded-xl shadow-sm border border-slate-200 p-5 space-y-3">
            @csrf
            <h3 class="text-sm font-semibold text-emerald-700">{{ __('Final Approval') }}</h3>
            <p class="text-sm text-slate-600">{{ __('Approval awards') }} {{ $participation->approvalScore() }} {{ __('merit points.') }}</p>
            <div>
                <label for="approve-notes" class="block text-xs font-medium text-slate-700 mb-1">{{ __('Coordinator notes (optional)') }}</label>
                <textarea id="approve-notes" name="coordinator_notes" maxlength="1000" rows="2" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 outline-none resize-none">{{ old('coordinator_notes') }}</textarea>
            </div>
            <button type="submit" class="w-full px-4 py-2 bg-emerald-500 text-white text-sm font-medium rounded-lg hover:bg-emerald-600 transition">{{ __('Approve') }}</button>
        </form>

        <form method="POST" action="{{ route('coordinator.participation-approvals.reject', $participation) }}" class="bg-white rounded-xl shadow-sm border border-slate-200 p-5 space-y-3">
            @csrf
            <h3 class="text-sm font-semibold text-red-700">{{ __('Reject') }}</h3>
            <div>
                <label for="reject-reason" class="block text-xs font-medium text-slate-700 mb-1">{{ __('Reason') }} <span class="text-red-500">*</span></label>
                <textarea id="reject-reason" name="coordinator_notes" maxlength="1000" rows="2" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm focus:ring-2 focus:ring-red-500 outline-none resize-none">{{ old('coordinator_notes') }}</textarea>
            </div>
            <button type="submit" onclick="return confirm('Reject this participation?')" class="w-full px-4 py-2 bg-red-500 text-white text-sm font-medium rounded-lg hover:bg-red-600 transition">{{ __('Reject') }}</button>
        </form>
    </div>
    @endif
</div>
@endsection
