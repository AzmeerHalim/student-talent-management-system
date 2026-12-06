@extends('layouts.talentsys')

@section('title', __('Review Achievement'))

@section('content')
<div class="max-w-3xl mx-auto space-y-4">
    <a href="{{ route('lecturer.achievement-verifications.index') }}" class="text-sm text-violet-600 hover:text-violet-700 flex items-center gap-1">
        <i data-lucide="arrow-left" class="w-4 h-4"></i> {{ __('Back') }}
    </a>

    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
        <h2 class="text-lg font-bold text-slate-800 mb-1">{{ $achievement->title }}</h2>
        <p class="text-sm text-slate-500">{{ __(ucfirst($achievement->level)) }}@if($achievement->date_achieved) · {{ $achievement->date_achieved->locale(app()->getLocale())->translatedFormat('d M Y') }}@endif</p>

        <div class="grid grid-cols-2 gap-4 text-sm mt-4">
            <div><p class="text-slate-500">{{ __('Student') }}</p><p class="font-medium text-slate-800">{{ $achievement->student->user->name }} ({{ $achievement->student->matric_no }})</p></div>
            <div><p class="text-slate-500">{{ __('Programme') }}</p><p class="font-medium text-slate-800">{{ $achievement->student->programme }} {{ __('· Year') }} {{ $achievement->student->year }}</p></div>
            <div><p class="text-slate-500">{{ __('Category') }}</p><p class="font-medium text-slate-800">{{ $achievement->category?->displayName() ?? '—' }}</p></div>
            <div><p class="text-slate-500">{{ __('Event Name') }}</p><p class="font-medium text-slate-800">{{ $achievement->event_name ?? '—' }}</p></div>
            <div><p class="text-slate-500">{{ __('Organizer') }}</p><p class="font-medium text-slate-800">{{ $achievement->organizer ?? '—' }}</p></div>
            <div><p class="text-slate-500">{{ __('Date') }}</p><p class="font-medium text-slate-800">{{ $achievement->date_achieved?->locale(app()->getLocale())->translatedFormat('d M Y') ?? '—' }}</p></div>
        </div>

        @if($achievement->description)
            <p class="mt-3 text-sm text-slate-700">{{ $achievement->description }}</p>
        @endif

        <p class="mt-4 text-sm font-medium text-slate-700">
            {{ $achievement->outcome?->label() ?? __('Participation') }} · {{ $achievement->approvalScore() }} {{ __('points on approval') }}
        </p>
        <div class="mt-2 flex flex-wrap gap-3">
            @if($achievement->certificate)
                <a href="{{ asset('storage/'.$achievement->certificate) }}" target="_blank" class="inline-flex items-center gap-1 text-sm text-violet-600 hover:text-violet-700 font-medium">
                    <i data-lucide="file-text" class="w-4 h-4"></i> {{ __('Certificate') }}
                </a>
            @endif
            @if($achievement->event_photo_path)
                <a href="{{ asset('storage/'.$achievement->event_photo_path) }}" target="_blank" class="inline-flex items-center gap-1 text-sm text-violet-600 hover:text-violet-700 font-medium">
                    <i data-lucide="image" class="w-4 h-4"></i> {{ __('Event Photo') }}
                </a>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <form method="POST" action="{{ route('lecturer.achievement-verifications.verify', $achievement) }}" class="bg-white rounded-xl shadow-sm border border-slate-200 p-5 space-y-3">
            @csrf
            <h3 class="text-sm font-semibold text-emerald-700">{{ __('Forward to Coordinator') }}</h3>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">{{ __('Notes (optional)') }}</label>
                <textarea name="verification_notes" rows="2" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 outline-none resize-none"></textarea>
            </div>
            <button type="submit" class="w-full px-4 py-2 bg-emerald-500 text-white text-sm font-medium rounded-lg hover:bg-emerald-600 transition">{{ __('Verify') }}</button>
        </form>

        <form method="POST" action="{{ route('lecturer.achievement-verifications.reject', $achievement) }}" class="bg-white rounded-xl shadow-sm border border-slate-200 p-5 space-y-3">
            @csrf
            <h3 class="text-sm font-semibold text-red-700">{{ __('Reject') }}</h3>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">{{ __('Reason') }} <span class="text-red-500">*</span></label>
                <textarea name="rejection_reason" rows="2" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm focus:ring-2 focus:ring-red-500 outline-none resize-none"></textarea>
            </div>
            <button type="submit" onclick="return confirm(@js(__('Reject this achievement?')))" class="w-full px-4 py-2 bg-red-500 text-white text-sm font-medium rounded-lg hover:bg-red-600 transition">{{ __('Reject') }}</button>
        </form>
    </div>
</div>
@endsection
