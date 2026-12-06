@extends('layouts.talentsys')

@section('title', $achievement->title)

@section('content')
<div class="max-w-4xl mx-auto space-y-4">
    <a href="{{ route('achievements.index') }}" class="text-sm text-violet-600 hover:text-violet-700 flex items-center gap-1">
        <i data-lucide="arrow-left" class="w-4 h-4"></i> {{ __('Back to My Achievements') }}
    </a>

    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
        <div class="flex flex-wrap gap-2 mb-3">
            @if($achievement->participation_id)
                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-100 text-emerald-700">
                    <i data-lucide="clipboard-check" class="w-3 h-3"></i> {{ __('Participation') }}
                </span>
            @else
                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium bg-violet-100 text-violet-700">
                    <i data-lucide="pencil" class="w-3 h-3"></i> {{ __('Self-submitted') }}
                </span>
            @endif
            <span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-700">{{ __(ucfirst($achievement->level)) }}</span>
            @if($achievement->category)
                <span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-700">{{ $achievement->category->displayName() }}</span>
            @endif
            <x-review-stage :stage="$achievement->reviewStage()" />
            @if($achievement->isDirectCoordinatorReview())
                <span class="rounded-full bg-violet-50 px-2.5 py-0.5 text-xs font-medium text-violet-700">{{ __('Direct Coordinator Review') }}</span>
            @endif
        </div>
        <h2 class="text-2xl font-bold text-slate-800 mb-2">{{ $achievement->title }}</h2>
        @if($achievement->event_name)
            <p class="text-sm text-slate-500">{{ $achievement->event_name }}</p>
        @endif

        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm mt-4">
            <div>
                <p class="text-slate-500 text-xs">{{ __('Date Achieved') }}</p>
                <p class="font-medium text-slate-800">{{ $achievement->date_achieved?->locale(app()->getLocale())->translatedFormat('d M Y') ?? '—' }}</p>
            </div>
            <div>
                <p class="text-slate-500 text-xs">{{ __('Organizer') }}</p>
                <p class="font-medium text-slate-800">{{ $achievement->organizer ?? '—' }}</p>
            </div>
            <div>
                <p class="text-slate-500 text-xs">{{ __('Location') }}</p>
                <p class="font-medium text-slate-800">{{ $achievement->location ?? '—' }}</p>
            </div>
            @unless($achievement->isDirectCoordinatorReview())
                <div>
                    <p class="text-slate-500 text-xs">{{ __('Accompanying Lecturer') }}</p>
                    <p class="font-medium text-slate-800">{{ $achievement->accompanyingLecturer?->lecturer_name ?? '—' }}</p>
                </div>
            @endunless
            @if($achievement->outcome)
                <div>
                    <p class="text-slate-500 text-xs">{{ __('Result') }}</p>
                    <p class="font-medium text-slate-800">{{ $achievement->outcome->label() }}</p>
                </div>
            @endif
            @if($achievement->status === 'approved')
                <div>
                    <p class="text-slate-500 text-xs">{{ __('Points Awarded') }}</p>
                    <p class="font-bold text-emerald-600">+{{ $achievement->score }} {{ __('pts') }}</p>
                </div>
            @else
                <div>
                    <p class="text-slate-500 text-xs">{{ __('Reviewed At') }}</p>
                    <p class="font-medium text-slate-800">{{ $achievement->reviewed_at?->locale(app()->getLocale())->translatedFormat('d M Y H:i') ?? '—' }}</p>
                </div>
            @endif
        </div>

        @if($achievement->description)
        <p class="mt-4 text-sm text-slate-600">{{ $achievement->description }}</p>
        @endif

        @if($achievement->status === 'rejected' && $achievement->rejection_reason)
            <div class="mt-4 rounded-lg bg-red-50 p-3 text-sm text-red-700">
                <p class="font-semibold">{{ __('Correction requested by') }} {{ $achievement->coordinator_status === 'rejected' ? 'the coordinator' : 'the lecturer' }}</p>
                <p class="mt-1 whitespace-pre-line">{{ $achievement->rejection_reason }}</p>
            </div>
        @elseif($achievement->reviewStage() === 'Awaiting Proof')
            <p class="mt-4 text-sm text-slate-600">{{ __('Upload a certificate or event photo to submit this achievement.') }}</p>
        @elseif($achievement->reviewStage() === 'Awaiting Lecturer' && ! $achievement->accompanying_id)
            <p class="mt-4 text-sm text-slate-600">{{ __('Select a lecturer to send this achievement for review.') }}</p>
        @endif

        <div class="mt-6 flex flex-wrap gap-3">
            @if($achievement->certificate)
                <a href="{{ asset('storage/'.$achievement->certificate) }}" target="_blank" class="inline-flex items-center gap-1 text-sm text-violet-600 hover:text-violet-700 font-medium">
                    <i data-lucide="file-text" class="w-4 h-4"></i> {{ __('View Certificate') }}
                </a>
            @endif
            @if($achievement->event_photo_path)
                <a href="{{ asset('storage/'.$achievement->event_photo_path) }}" target="_blank" class="inline-flex items-center gap-1 text-sm text-violet-600 hover:text-violet-700 font-medium">
                    <i data-lucide="image" class="w-4 h-4"></i> {{ __('View Event Photo') }}
                </a>
            @endif
            @if($achievement->participation_id)
                <a href="{{ route('student.participations.show', $achievement->participation_id) }}" class="inline-flex items-center gap-1 text-sm text-violet-600 hover:text-violet-700 font-medium">
                    <i data-lucide="external-link" class="w-4 h-4"></i> {{ __('View Linked Participation') }}
                </a>
            @endif
        </div>
    </div>

    <div @class(['grid grid-cols-1 gap-4', 'md:grid-cols-2' => ! $achievement->isDirectCoordinatorReview()])>
        @unless($achievement->isDirectCoordinatorReview())
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5">
            <h3 class="text-sm font-semibold text-violet-700 flex items-center gap-2 mb-3">
                <i data-lucide="user-check" class="w-4 h-4"></i> {{ __('Lecturer Review') }}
            </h3>
            @if($achievement->lecturerReviewer)
                <div class="grid grid-cols-2 gap-3 text-sm">
                    <div><p class="text-slate-500 text-xs">{{ __('Reviewed by') }}</p><p class="font-medium text-slate-800">{{ $achievement->lecturerReviewer->name }}</p></div>
                    <div><p class="text-slate-500 text-xs">{{ __('Reviewed at') }}</p><p class="font-medium text-slate-800">{{ $achievement->lecturer_reviewed_at?->locale(app()->getLocale())->translatedFormat('d M Y H:i') ?? '—' }}</p></div>
                </div>
                @if($achievement->lecturer_notes)
                    <p class="text-xs text-slate-500 mt-2">{{ __('Notes') }}</p>
                    <p class="text-sm text-slate-700 mt-1 whitespace-pre-line">{{ $achievement->lecturer_notes }}</p>
                @endif
            @else
                <p class="text-sm text-slate-500">{{ __('Awaiting lecturer review.') }}</p>
            @endif
        </div>
        @endunless

        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5">
            <h3 class="text-sm font-semibold text-emerald-700 flex items-center gap-2 mb-3">
                <i data-lucide="badge-check" class="w-4 h-4"></i> {{ __('Coordinator Final Approval') }}
            </h3>
            @if($achievement->coordinatorReviewer)
                <div class="grid grid-cols-2 gap-3 text-sm">
                    <div><p class="text-slate-500 text-xs">{{ __('Reviewed by') }}</p><p class="font-medium text-slate-800">{{ $achievement->coordinatorReviewer->name }}</p></div>
                    <div><p class="text-slate-500 text-xs">{{ __('Reviewed at') }}</p><p class="font-medium text-slate-800">{{ $achievement->coordinator_reviewed_at?->locale(app()->getLocale())->translatedFormat('d M Y H:i') ?? '—' }}</p></div>
                </div>
                @if($achievement->coordinator_notes)
                    <p class="text-xs text-slate-500 mt-2">{{ __('Notes') }}</p>
                    <p class="text-sm text-slate-700 mt-1 whitespace-pre-line">{{ $achievement->coordinator_notes }}</p>
                @endif
            @else
                <p class="text-sm text-slate-500">{{ __('Awaiting coordinator final approval.') }}</p>
            @endif
        </div>
    </div>

    @if($achievement->isSelfSubmitted() && $achievement->status !== 'approved')
    <div class="flex justify-end gap-3">
        <a href="{{ route('achievements.edit', $achievement) }}" class="rounded-lg bg-violet-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-violet-700">{{ $achievement->status === 'rejected' ? __('Resubmit Achievement') : ($achievement->hasEvidence() ? __('Edit Achievement') : __('Upload Proof')) }}</a>
        @if($achievement->status === 'pending')
            <form action="{{ route('achievements.destroy', $achievement) }}" method="POST" onsubmit="return confirm('Delete this achievement?')">
                @csrf @method('DELETE')
                <button class="px-5 py-2.5 bg-red-500 text-white text-sm font-medium rounded-lg hover:bg-red-600 transition">{{ __('Delete') }}</button>
            </form>
        @endif
    </div>
    @endif
</div>
@endsection
