@extends('layouts.talentsys')

@section('title', __('Lecturer Dashboard'))

@section('content')
@php
    $lecturerProfile = auth()->user()->accompanyingLecturer;
    $profileId = $lecturerProfile?->is_active ? $lecturerProfile->id : null;
    $pendingParticipations = $profileId
        ? \App\Models\Participation::awaitingLecturerReview()->where('accompanying_id', $profileId)->count()
        : 0;
    $pendingAchievements = $profileId
        ? \App\Models\Achievement::awaitingLecturerReview()->where('accompanying_id', $profileId)->count()
        : 0;
    $verifiedTotal = $profileId
        ? \App\Models\Participation::where('accompanying_id', $profileId)->whereIn('lecturer_status', ['verified', 'rejected'])->count()
        : 0;
    $recentPending = $profileId
        ? \App\Models\Participation::awaitingLecturerReview()->with('activity', 'student.user')
            ->where('accompanying_id', $profileId)->orderByRaw('COALESCE(updated_at, created_at)')->orderBy('id')->take(5)->get()
        : collect();
@endphp

<div class="max-w-7xl mx-auto space-y-6">
    <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-2">
        <div>
            <h2 class="text-lg sm:text-xl font-bold text-slate-800">{{ __('Lecturer Dashboard') }}</h2>
            <p class="text-xs sm:text-sm text-slate-500">{{ __('Welcome back,') }} {{ auth()->user()->name }} {{ __('— review and verify student submissions.') }}</p>
        </div>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-3.5 sm:p-5 flex items-center gap-3 sm:gap-4">
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-lg bg-amber-100 flex items-center justify-center text-amber-600 flex-shrink-0"><i data-lucide="clipboard-check" class="w-5 h-5 sm:w-6 sm:h-6"></i></div>
            <div class="min-w-0"><p class="text-xl sm:text-2xl font-bold text-slate-800 truncate">{{ $pendingParticipations }}</p><p class="text-[11px] sm:text-xs text-slate-500">{{ __('Participations') }}</p></div>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-3.5 sm:p-5 flex items-center gap-3 sm:gap-4">
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-lg bg-violet-100 flex items-center justify-center text-violet-600 flex-shrink-0"><i data-lucide="trophy" class="w-5 h-5 sm:w-6 sm:h-6"></i></div>
            <div class="min-w-0"><p class="text-xl sm:text-2xl font-bold text-slate-800 truncate">{{ $pendingAchievements }}</p><p class="text-[11px] sm:text-xs text-slate-500">{{ __('Achievements') }}</p></div>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-3.5 sm:p-5 flex items-center gap-3 sm:gap-4">
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-lg bg-emerald-100 flex items-center justify-center text-emerald-600 flex-shrink-0"><i data-lucide="check" class="w-5 h-5 sm:w-6 sm:h-6"></i></div>
            <div class="min-w-0"><p class="text-xl sm:text-2xl font-bold text-slate-800 truncate">{{ $verifiedTotal }}</p><p class="text-[11px] sm:text-xs text-slate-500">{{ __('Total Reviewed') }}</p></div>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-3.5 sm:p-5 flex items-center gap-3 sm:gap-4">
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-lg bg-blue-100 flex items-center justify-center text-blue-600 flex-shrink-0"><i data-lucide="history" class="w-5 h-5 sm:w-6 sm:h-6"></i></div>
            <div class="min-w-0"><p class="text-xl sm:text-2xl font-bold text-slate-800 truncate">{{ $pendingParticipations + $pendingAchievements }}</p><p class="text-[11px] sm:text-xs text-slate-500">{{ __('Needs Attention') }}</p></div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-6">
        <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border border-slate-200 p-4 sm:p-6">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-sm font-semibold text-slate-800">{{ __('Pending Participation Verifications') }}</h3>
                <a href="{{ route('lecturer.verifications.index') }}" class="text-xs text-violet-600 hover:text-violet-700 font-medium">{{ __('View All') }}</a>
            </div>
            @if($recentPending->count() > 0)
            <!-- Desktop Table -->
            <div class="hidden sm:block overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-slate-400 border-b border-slate-100">
                            <th class="pb-3 font-medium">{{ __('Student') }}</th>
                            <th class="pb-3 font-medium">{{ __('Activity') }}</th>
                            <th class="pb-3 font-medium">{{ __('Date') }}</th>
                            <th class="pb-3 font-medium">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($recentPending as $p)
                        <tr class="hover:bg-slate-50">
                            <td class="py-3 font-medium text-slate-800">{{ $p->student->user->name }}</td>
                            <td class="py-3 text-slate-600">{{ $p->activity->activity_name }}</td>
                            <td class="py-3 text-slate-500">{{ $p->created_at->locale(app()->getLocale())->translatedFormat('d M Y') }}</td>
                            <td class="py-3"><a href="{{ route('lecturer.verifications.show', $p) }}" class="text-xs text-violet-600 hover:text-violet-700 font-medium">{{ __('Review') }}</a></td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <!-- Mobile Feed -->
            <div class="sm:hidden divide-y divide-slate-100">
                @foreach($recentPending as $p)
                <div class="py-3 first:pt-0 last:pb-0 space-y-1.5">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="font-semibold text-slate-800 text-xs">{{ $p->student->user->name }}</p>
                            <p class="text-xs text-slate-600 line-clamp-1">{{ $p->activity->activity_name }}</p>
                        </div>
                        <a href="{{ route('lecturer.verifications.show', $p) }}" class="px-2.5 py-1 rounded-lg text-xs font-medium bg-violet-50 text-violet-700 flex-shrink-0">{{ __('Review') }}</a>
                    </div>
                    <div class="flex items-center justify-between text-[11px] text-slate-400">
                        <span>{{ $p->created_at->locale(app()->getLocale())->translatedFormat('d M Y') }}</span>
                    </div>
                </div>
                @endforeach
            </div>
            @else
            <p class="text-sm text-slate-400 text-center py-8">{{ __('All caught up! No pending verifications.') }}</p>
            @endif
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
            <h3 class="text-sm font-semibold text-slate-800 mb-4">{{ __('Quick Actions') }}</h3>
            <div class="space-y-2">
                <a href="{{ route('lecturer.verifications.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-lg bg-amber-50 hover:bg-amber-100 text-sm font-medium text-amber-700 transition">
                    <i data-lucide="clipboard-check" class="w-4 h-4"></i> {{ __('Participations') }}
                    @if($pendingParticipations > 0)<span class="ml-auto px-2 py-0.5 rounded-full text-xs bg-amber-200 text-amber-800">{{ $pendingParticipations }}</span>@endif
                </a>
                <a href="{{ route('lecturer.achievement-verifications.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-lg bg-violet-50 hover:bg-violet-100 text-sm font-medium text-violet-700 transition">
                    <i data-lucide="trophy" class="w-4 h-4"></i> {{ __('Achievements') }}
                    @if($pendingAchievements > 0)<span class="ml-auto px-2 py-0.5 rounded-full text-xs bg-violet-200 text-violet-800">{{ $pendingAchievements }}</span>@endif
                </a>
                <a href="{{ route('lecturer.verifications.history') }}" class="flex items-center gap-3 px-4 py-3 rounded-lg bg-slate-50 hover:bg-slate-100 text-sm font-medium text-slate-700 transition">
                    <i data-lucide="history" class="w-4 h-4"></i> {{ __('Verification History') }}
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
