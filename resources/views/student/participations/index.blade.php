@extends('layouts.talentsys')

@section('title', __('My Participations'))

@section('content')
<div class="max-w-6xl mx-auto space-y-6">

    <h2 class="text-xl font-bold text-slate-800 flex items-center gap-2">
        <i data-lucide="clipboard-list" class="w-6 h-6 text-violet-600"></i>
        {{ __('My Participations') }}
    </h2>

    @if($participations->count() > 0)
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="hidden md:block">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-slate-400 border-b border-slate-100 bg-slate-50">
                    <th class="py-3 px-4 font-medium">{{ __('Activity') }}</th>
                    <th class="py-3 px-4 font-medium">{{ __('Date') }}</th>
                    <th class="py-3 px-4 font-medium">{{ __('Role') }}</th>
                    <th class="py-3 px-4 font-medium">{{ __('Lecturer') }}</th>
                    <th class="py-3 px-4 font-medium">Status</th>
                    <th class="py-3 px-4 font-medium">{{ __('Action') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($participations as $p)
                <tr class="hover:bg-slate-50">
                    <td class="py-3 px-4 font-medium text-slate-800">{{ $p->activity->activity_name }}</td>
                    <td class="py-3 px-4 text-slate-500">{{ $p->activity->activity_date->locale(app()->getLocale())->translatedFormat('d M Y') }}</td>
                    <td class="py-3 px-4 text-slate-600">{{ $p->participation_role ?? '—' }}</td>
                    <td class="py-3 px-4 text-slate-600">{{ $p->accompanyingLecturer?->lecturer_name ?? '—' }}</td>
                    <td class="py-3 px-4">
                        <x-review-stage :stage="$p->reviewStage()" />
                    </td>
                    <td class="py-3 px-4">
                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('student.participations.show', $p) }}" class="text-xs text-violet-600 hover:text-violet-700 font-medium">{{ __('View') }}</a>
                            @if($p->canSubmitProof())
                                <a href="{{ route('student.participations.edit', $p) }}" class="text-xs text-violet-600 hover:text-violet-700 font-medium">{{ __($p->proofActionLabel()) }}</a>
                            @elseif($p->hasEditableProofStatus())
                                <span class="text-xs text-slate-500">{{ __('Proof opens on :date.', ['date' => $p->activity->endDate()->addDay()->locale(app()->getLocale())->translatedFormat('d M Y')]) }}</span>
                            @endif
                        </div>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        </div>
        <div class="divide-y divide-slate-100 md:hidden">
            @foreach($participations as $p)
                <article class="space-y-2 p-4">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <h3 class="text-sm font-semibold text-slate-800">{{ $p->activity->activity_name }}</h3>
                        <x-review-stage :stage="$p->reviewStage()" />
                    </div>
                    <p class="text-xs text-slate-500">{{ $p->activity->activity_date->locale(app()->getLocale())->translatedFormat('d M Y') }}@if($p->participation_role) · {{ $p->participation_role }}@endif</p>
                    @if($p->accompanyingLecturer)
                        <p class="text-xs text-slate-500">{{ $p->accompanyingLecturer->lecturer_name }}</p>
                    @endif
                    <div class="flex flex-wrap justify-end gap-3 text-xs font-medium">
                        <a href="{{ route('student.participations.show', $p) }}" class="text-violet-600 hover:text-violet-700">{{ __('View Details') }}</a>
                        @if($p->canSubmitProof())
                            <a href="{{ route('student.participations.edit', $p) }}" class="text-violet-600 hover:text-violet-700">{{ __($p->proofActionLabel()) }}</a>
                        @elseif($p->hasEditableProofStatus())
                            <span class="text-slate-500">{{ __('Proof opens on :date.', ['date' => $p->activity->endDate()->addDay()->locale(app()->getLocale())->translatedFormat('d M Y')]) }}</span>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    </div>
    @else
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-12 text-center text-slate-400">
        <i data-lucide="inbox" class="w-12 h-12 mx-auto mb-3"></i>
        <p>{{ __('No participations yet.') }}</p>
        <a href="{{ route('student.dashboard') }}#upcoming-activities" class="inline-block mt-3 text-sm text-violet-600 hover:text-violet-700 font-medium">{{ __('Browse Activities') }}</a>
    </div>
    @endif
</div>
@endsection
