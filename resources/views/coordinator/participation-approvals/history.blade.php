@extends('layouts.talentsys')

@section('title', __('Participation Approval History'))

@section('content')
<div class="max-w-7xl mx-auto space-y-6">

    <div class="flex justify-between items-center">
        <div>
            <h2 class="text-xl font-bold text-slate-800 flex items-center gap-2">
                <i data-lucide="history" class="w-6 h-6 text-violet-600"></i>
                {{ __('Participation Approval History') }}
            </h2>
            <p class="text-xs text-slate-500 mt-1">{{ __('All finalised participations.') }}</p>
        </div>
        <a href="{{ route('coordinator.participation-approvals.index') }}" class="text-sm text-violet-600 hover:text-violet-700 font-medium flex items-center gap-1">
            <i data-lucide="arrow-left" class="w-4 h-4"></i> {{ __('Back to queue') }}
        </a>
    </div>

    @include('admin.approvals-tabs')

    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4">
        <form method="GET" class="flex flex-wrap items-center gap-3">
            <div class="flex-1 min-w-[220px]">
                <div class="relative">
                    <i data-lucide="search" class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400"></i>
                    <input type="text" name="search" value="{{ $search }}" placeholder="{{ __('Search student or activity...') }}"
                        class="w-full pl-9 pr-4 py-2 rounded-lg border border-slate-300 text-sm focus:ring-2 focus:ring-violet-500 focus:border-violet-500 outline-none">
                </div>
            </div>
            <button type="submit" class="px-4 py-2 gradient-primary text-white text-sm font-medium rounded-lg">{{ __('Filter') }}</button>
        </form>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-slate-400 border-b border-slate-100 bg-slate-50">
                        <th class="py-3 px-4 font-medium">{{ __('Student') }}</th>
                        <th class="py-3 px-4 font-medium">{{ __('Activity') }}</th>
                        <th class="py-3 px-4 font-medium">{{ __('Lecturer') }}</th>
                        <th class="py-3 px-4 font-medium">{{ __('Coordinator') }}</th>
                        <th class="py-3 px-4 font-medium">{{ __('Decision') }}</th>
                        <th class="py-3 px-4 font-medium">{{ __('Date') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($reviewed as $p)
                    <tr class="hover:bg-slate-50">
                        <td class="py-3 px-4">
                            <p class="font-medium text-slate-800">{{ $p->student->user->name }}</p>
                            <p class="text-xs text-slate-400">{{ $p->student->matric_no }}</p>
                        </td>
                        <td class="py-3 px-4">
                            <p class="font-medium text-slate-800"><a class="text-violet-700 hover:underline" href="{{ route('coordinator.participation-approvals.show', $p) }}">{{ $p->activity->activity_name }}</a></p>
                            <p class="text-xs text-slate-400">{{ $p->activity->activity_date->locale(app()->getLocale())->translatedFormat('d M Y') }}</p>
                        </td>
                        <td class="py-3 px-4 text-slate-600">
                            {{ $p->lecturerReviewer?->name ?? '—' }}
                            @if($p->lecturer_notes)
                                <p class="text-xs text-slate-400 mt-1 line-clamp-2">{{ $p->lecturer_notes }}</p>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-slate-600">
                            {{ $p->coordinatorReviewer?->name ?? '—' }}
                            @if($p->coordinator_notes)
                                <p class="text-xs text-slate-400 mt-1 line-clamp-2">{{ $p->coordinator_notes }}</p>
                            @endif
                        </td>
                        <td class="py-3 px-4">
                            @if($p->coordinator_status === 'approved')
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-100 text-emerald-700">
                                    <i data-lucide="check" class="w-3 h-3"></i> {{ __('Approved') }}
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-700">
                                    <i data-lucide="x" class="w-3 h-3"></i> {{ __('Rejected') }}
                                </span>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-slate-500">{{ $p->coordinator_reviewed_at?->locale(app()->getLocale())->translatedFormat('d M Y H:i') ?? '—' }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="py-12 text-center text-slate-400">
                            <i data-lucide="inbox" class="w-10 h-10 mx-auto mb-2"></i>
                            <p>{{ __('No history yet.') }}</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="divide-y divide-slate-100 md:hidden">
            @forelse($reviewed as $participation)
                <article class="space-y-2 p-4">
                    <h3 class="font-semibold text-slate-800 break-words">
                        <a href="{{ route('coordinator.participation-approvals.show', $participation) }}" class="text-violet-700 hover:underline">{{ $participation->activity->activity_name }}</a>
                    </h3>
                    <p class="text-sm text-slate-600">{{ $participation->student->user->name }} · {{ $participation->student->matric_no }}</p>
                    <p @class(['text-xs font-semibold', 'text-emerald-700' => $participation->coordinator_status === 'approved', 'text-red-700' => $participation->coordinator_status === 'rejected'])>
                        {{ __(ucfirst($participation->coordinator_status)) }} · {{ $participation->coordinator_reviewed_at?->locale(app()->getLocale())->translatedFormat('d M Y H:i') ?? __('Date unavailable') }}
                    </p>
                    <p class="text-xs text-slate-600">{{ __('Coordinator') }} {{ $participation->coordinatorReviewer?->name ?? 'unavailable' }}</p>
                    @if($participation->coordinator_notes)
                        <p class="text-xs text-slate-600 break-words">{{ $participation->coordinator_notes }}</p>
                    @endif
                </article>
            @empty
                <p class="p-6 text-center text-sm text-slate-500">{{ __('No history yet.') }}</p>
            @endforelse
        </div>

        @if($reviewed->hasPages())
        <div class="px-4 py-3 border-t border-slate-100">
            {{ $reviewed->links() }}
        </div>
        @endif
    </div>

</div>
@endsection
