@extends('layouts.talentsys')

@section('title', __('Student Dashboard'))

@section('content')
@php
    $student = auth()->user()->studentProfile ?? auth()->user()->student;
    $score = $student?->getTotalScore() ?? 0;
    $achievements = $student?->achievements()->withCurrentCategory()->latest()->get() ?? collect();
    $pendingCount = $achievements->where('status', 'pending')->count();
    $approved = $achievements->where('status', 'approved');
    $achievementCount = $approved->count();
    $rejectedSubmissions = $achievements->where('status', 'rejected');

    // Rank from approved achievement points; cached Leaderboard / Merit positions may be stale.
    $rankedStudents = \App\Models\StudentProfile::with('user')
        ->withSum(['achievements as total_points' => fn ($query) => $query->where('status', 'approved')], 'score')
        ->orderByDesc('total_points')
        ->orderBy('id')
        ->get()
        ->filter(fn ($profile) => $profile->total_points > 0)
        ->values();
    $rankIndex = $rankedStudents->search(fn ($profile) => $profile->id === $student?->id);
    $rank = $rankIndex === false ? '-' : $rankIndex + 1;

    // Category scores
    $approvedByCategory = $approved->filter(fn ($achievement) => $achievement->category)->groupBy('category_id');
    $categoryScores = $joinedCategories->concat($approvedByCategory->map(fn ($records) => $records->first()->category))
        ->unique('id')->sortBy('name')->values()
        ->map(fn ($category) => [
            'name' => $category->displayName(),
            'score' => $approvedByCategory->get($category->id)?->sum('score') ?? 0,
        ]);

    // Monthly progress (last 6 months)
    $months = collect();
    for ($i = 5; $i >= 0; $i--) {
        $m = now()->subMonths($i);
        $monthlyScore = $approved->filter(function($a) use ($m) {
            return $a->created_at->format('Y-m') === $m->format('Y-m');
        })->sum('score');
        $months->push(['label' => $m->locale(app()->getLocale())->translatedFormat('M'), 'score' => $monthlyScore]);
    }

    // Top students from the same approved-point ranking used for the faculty rank.
    $topLeaderboard = $rankedStudents->take(5);

    $recentAchievements = $achievements->take(6);
@endphp

<div class="student-dashboard mx-auto grid max-w-7xl gap-6 xl:max-w-none">

    <div class="student-dashboard-overview min-w-0 space-y-6">
        <!-- WELCOME & QUICK ACTIONS -->
        <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3">
            <div class="min-w-0">
                <h2 class="text-xl sm:text-2xl font-bold text-slate-800">{{ __('Welcome back,') }} {{ auth()->user()->name }} 👋</h2>
                <p class="text-xs sm:text-sm text-slate-500">{{ now()->format('l, j F Y') }} {{ __('· Faculty of Computer Science & Information Technology (FSKTM)') }}</p>
            </div>
            <a href="{{ route('achievements.create') }}" class="inline-flex w-fit shrink-0 items-center gap-1.5 whitespace-nowrap rounded-xl bg-violet-600 px-3.5 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-violet-700">
                <i data-lucide="plus-circle" class="h-4 w-4" aria-hidden="true"></i>
                {{ __('Submit Achievement') }}
            </a>
        </div>

        <!-- REJECTION ALERT (IF ANY) -->
        @if($rejectedSubmissions->count() > 0)
        <div class="bg-red-50 border border-red-200 rounded-2xl p-4 sm:p-5 flex items-start gap-3">
            <div class="w-9 h-9 rounded-xl bg-red-100 text-red-600 flex items-center justify-center flex-shrink-0 mt-0.5">
                <i data-lucide="alert-circle" class="w-5 h-5"></i>
            </div>
            <div class="flex-1 min-w-0">
                <h4 class="text-sm font-bold text-red-900">{{ __('Submission Needs Revision') }}</h4>
                <p class="text-xs text-red-700 mt-0.5">
                    {{ __('You have') }} <strong>{{ $rejectedSubmissions->count() }}</strong> {{ __('submission(s) that require attention. Review the lecturer feedback and resubmit:') }}
                </p>
                <div class="mt-2 space-y-1.5">
                    @foreach($rejectedSubmissions->take(2) as $rej)
                    <div class="flex items-center justify-between bg-white/70 px-3 py-1.5 rounded-lg text-xs">
                        <span class="font-medium text-slate-800 truncate mr-2">"{{ $rej->title }}" — <span class="text-red-600">{{ $rej->rejection_reason ?? __('Please verify details') }}</span></span>
                        <a href="{{ route('achievements.edit', $rej) }}" class="text-violet-700 font-bold hover:underline flex-shrink-0">{{ __('Edit & Resubmit →') }}</a>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
        @endif
    </div>

    <!-- STATS CARDS -->
    <div class="student-dashboard-stats grid min-w-0 grid-cols-2 gap-3 sm:gap-5 lg:grid-cols-4">
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4 sm:p-5 flex items-center gap-3 sm:gap-4">
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl gradient-card flex items-center justify-center text-white shadow-sm flex-shrink-0">
                <i data-lucide="trophy" class="w-5 h-5 sm:w-6 sm:h-6"></i>
            </div>
            <div class="min-w-0">
                <p class="text-xl sm:text-2xl font-bold text-slate-800 truncate">{{ $score }}</p>
                <p class="text-[11px] sm:text-xs text-slate-500">{{ __('Total Merit Points') }}</p>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4 sm:p-5 flex items-center gap-3 sm:gap-4">
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl bg-blue-100 flex items-center justify-center text-blue-600 flex-shrink-0">
                <i data-lucide="award" class="w-5 h-5 sm:w-6 sm:h-6"></i>
            </div>
            <div class="min-w-0">
                <p class="text-xl sm:text-2xl font-bold text-slate-800 truncate">{{ $achievementCount }}</p>
                <p class="text-[11px] sm:text-xs text-slate-500">{{ __('Approved Achievements') }}</p>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4 sm:p-5 flex items-center gap-3 sm:gap-4">
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl bg-amber-100 flex items-center justify-center text-amber-600 flex-shrink-0">
                <i data-lucide="clock" class="w-5 h-5 sm:w-6 sm:h-6"></i>
            </div>
            <div class="min-w-0">
                <p class="text-xl sm:text-2xl font-bold text-slate-800 truncate">{{ $pendingCount }}</p>
                <p class="text-[11px] sm:text-xs text-slate-500">{{ __('In Verification') }}</p>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4 sm:p-5 flex items-center gap-3 sm:gap-4">
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl bg-emerald-100 flex items-center justify-center text-emerald-600 flex-shrink-0">
                <i data-lucide="trending-up" class="w-5 h-5 sm:w-6 sm:h-6"></i>
            </div>
            <div class="min-w-0">
                <p class="text-xl sm:text-2xl font-bold text-slate-800 truncate">#{{ $rank }}</p>
                <p class="text-[11px] sm:text-xs text-slate-500">{{ __('Faculty Rank') }}</p>
            </div>
        </div>
    </div>

    <aside id="upcoming-activities" aria-labelledby="upcoming-activities-heading"
        class="student-dashboard-activities min-w-0 scroll-mt-24 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5 xl:sticky xl:top-16 xl:flex xl:h-[calc(100dvh-4rem)] xl:flex-col xl:self-start xl:overflow-hidden xl:rounded-none xl:border-y-0 xl:border-r-0 xl:p-0 xl:shadow-none">
        <div class="flex flex-wrap items-center justify-between gap-x-1.5 gap-y-1 border-b border-slate-100 pb-3 xl:shrink-0 xl:px-5 xl:pb-3 xl:pt-5">
            <h3 id="upcoming-activities-heading" class="flex items-center gap-2.5 text-sm font-bold text-slate-800 sm:text-base">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-violet-100 text-violet-700">
                    <i data-lucide="calendar-days" class="h-5 w-5" aria-hidden="true"></i>
                </span>
                {{ __('Upcoming Activities') }}
            </h3>
            <a href="{{ route('student.activities.index') }}" aria-label="{{ __('View all activities') }}"
                class="inline-flex min-h-11 shrink-0 items-center gap-0.5 rounded-lg px-1.5 text-xs font-semibold text-violet-700 hover:bg-violet-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-violet-600 xl:px-0">
                {{ __('View all') }}
                <i data-lucide="chevron-right" class="h-3.5 w-3.5" aria-hidden="true"></i>
            </a>
        </div>

        <div class="min-h-0 pt-3 xl:flex-1 xl:overflow-y-auto xl:px-5 xl:pb-5">
            @if ($upcomingActivities->isEmpty())
                <div class="rounded-xl border border-dashed border-slate-200 bg-slate-50 px-3 py-5 text-center text-sm text-slate-600">
                    <i data-lucide="calendar-x" class="mx-auto mb-2 h-5 w-5 text-slate-500" aria-hidden="true"></i>
                    <p>{{ __('No upcoming activities at the moment.') }}</p>
                </div>
            @else
                <ul class="grid gap-2.5">
                    @foreach ($upcomingActivities as $activity)
                        <li>
                            <a href="{{ route('student.activities.show', $activity) }}" aria-labelledby="upcoming-activity-{{ $activity->id }}-name"
                                aria-describedby="upcoming-activity-{{ $activity->id }}-date"
                                class="group grid grid-cols-[2.75rem_minmax(0,1fr)_0.75rem] items-start gap-2.5 rounded-xl border border-slate-200 bg-slate-50/60 p-2.5 transition-colors hover:border-violet-300 hover:bg-violet-50 focus-visible:outline focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-violet-600 motion-reduce:transition-none">
                                <time id="upcoming-activity-{{ $activity->id }}-date" datetime="{{ $activity->activity_date->toDateString() }}"
                                    aria-label="{{ $activity->activity_date->format('j F Y') }}" class="rounded-lg bg-white px-1 py-1.5 text-center text-violet-700 ring-1 ring-inset ring-violet-100">
                                    <span class="block text-[10px] font-semibold uppercase tracking-wide">{{ $activity->activity_date->locale(app()->getLocale())->translatedFormat('M') }}</span>
                                    <span class="block text-lg font-bold leading-tight">{{ $activity->activity_date->format('d') }}</span>
                                    <span class="block text-[10px] text-slate-600">{{ $activity->activity_date->format('Y') }}</span>
                                </time>
                                <div class="min-w-0">
                                    <h4 id="upcoming-activity-{{ $activity->id }}-name" class="break-words text-sm font-semibold leading-snug text-slate-900 group-hover:text-violet-800">
                                        {{ $activity->activity_name }}
                                    </h4>
                                    <p class="mt-0.5 break-words text-xs font-medium text-violet-700">{{ $activity->activity_type }}</p>
                                    @if ($activity->location)
                                        <p class="mt-1 flex items-start gap-1 text-xs text-slate-600">
                                            <i data-lucide="map-pin" class="mt-0.5 h-3 w-3 shrink-0" aria-hidden="true"></i>
                                            <span class="min-w-0 break-words">{{ $activity->location }}</span>
                                        </p>
                                    @endif
                                    @if ($activity->already_joined)
                                        <span class="mt-1.5 inline-block rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-800">{{ __('Joined') }}</span>
                                    @elseif ($activity->isFull())
                                        <span class="mt-1.5 inline-block rounded-full bg-red-100 px-2 py-0.5 text-xs font-medium text-red-800">{{ __('Full') }}</span>
                                    @elseif ($activity->registration_deadline)
                                        @php
                                            $closesToday = $activity->registration_deadline->toDateString() === today(\App\Models\Activity::TIMEZONE)->toDateString();
                                        @endphp
                                        <p @class([
                                            'mt-1.5 flex items-start gap-1 text-xs font-medium',
                                            'text-amber-800' => $closesToday,
                                            'text-slate-600' => ! $closesToday,
                                        ])>
                                            <i data-lucide="clock" class="mt-0.5 h-3 w-3 shrink-0" aria-hidden="true"></i>
                                            @if ($closesToday)
                                                <span>{{ __('Registration closes today') }}</span>
                                            @else
                                                <span>{{ __('Register by') }} {{ $activity->registration_deadline->locale(app()->getLocale())->translatedFormat('j M Y') }}</span>
                                            @endif
                                        </p>
                                    @endif
                                </div>
                                <i data-lucide="chevron-right" class="mt-0.5 h-3.5 w-3.5 text-slate-500 group-hover:text-violet-700" aria-hidden="true"></i>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </aside>

    <!-- CHARTS SECTION -->
    <div class="student-dashboard-charts grid min-w-0 grid-cols-1 gap-4 sm:gap-6 lg:grid-cols-2 xl:grid-cols-1 2xl:grid-cols-2">
        <!-- Merit by Category -->
        <x-dashboard-category-chart :title="__('Merit Distribution by Category')" icon="pie-chart"
            :has-data="$categoryScores->contains(fn ($category) => $category['score'] > 0)"
            :labels="$categoryScores->pluck('name')" :empty-message="__('No approved points in current categories yet.')" />

        <!-- Monthly Progress -->
        <div class="min-w-0 bg-white rounded-xl shadow-sm border border-slate-200 p-4 sm:p-6">
            <h3 class="text-sm font-bold text-slate-800 mb-4 flex items-center gap-2">
                <i data-lucide="bar-chart-2" class="w-4 h-4 text-violet-600"></i>
                {{ __('Monthly Points Earned') }}
            </h3>
            <div class="h-56 sm:h-64 flex items-center justify-center">
                <canvas id="monthlyChart"></canvas>
            </div>
        </div>
    </div>

    <!-- RECENT ACHIEVEMENTS WITH VISUAL 2-STAGE STEPPER -->
    <div class="student-dashboard-submissions min-w-0 bg-white rounded-xl shadow-sm border border-slate-200 p-4 sm:p-6">
        <div class="flex justify-between items-center mb-4">
            <div>
                <h3 class="text-base font-bold text-slate-800 flex items-center gap-2">
                    <i data-lucide="list-checks" class="w-5 h-5 text-violet-600"></i>
                    {{ __('Recent Submissions & Status') }}
                </h3>
                <p class="text-xs text-slate-500">{{ __('Track your submissions through the two-stage approval pipeline.') }}</p>
            </div>
            <a href="{{ route('achievements.index') }}" class="text-xs text-violet-600 hover:text-violet-700 font-semibold flex items-center gap-1">
                {{ __('View All') }} <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
            </a>
        </div>

        @if($recentAchievements->count() > 0)
        <!-- Desktop Table View with 2-Stage Review Stepper -->
        <div class="hidden sm:block overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-slate-400 border-b border-slate-100 text-xs uppercase tracking-wider">
                        <th class="pb-3 font-semibold">{{ __('Achievement / Activity') }}</th>
                        <th class="pb-3 font-semibold">{{ __('Category') }}</th>
                        <th class="pb-3 font-semibold">{{ __('Level') }}</th>
                        <th class="pb-3 font-semibold">{{ __('Stage 1: Lecturer') }}</th>
                        <th class="pb-3 font-semibold">{{ __('Stage 2: Coordinator') }}</th>
                        <th class="pb-3 font-semibold text-right">{{ __('Points') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($recentAchievements as $a)
                    <tr class="hover:bg-slate-50/70 transition">
                        <td class="py-3.5">
                            <a href="{{ route('achievements.show', $a) }}" class="font-semibold text-slate-800 hover:text-violet-600 transition block">
                                {{ $a->title }}
                            </a>
                            <span class="text-xs text-slate-400">{{ $a->created_at->locale(app()->getLocale())->translatedFormat('d M Y') }}</span>
                        </td>
                        <td class="py-3.5">
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-violet-50 text-violet-700">
                                {{ $a->category?->displayName() ?? '—' }}
                            </span>
                        </td>
                        <td class="py-3.5">
                            <span class="capitalize text-xs font-medium text-slate-600">{{ $a->level }}</span>
                        </td>
                        
                        <!-- Stage 1: Lecturer Stepper -->
                        <td class="py-3.5">
                            @if($a->isDirectCoordinatorReview())
                                <span class="text-xs font-medium text-violet-700">{{ __('Direct Coordinator Review') }}</span>
                            @elseif($a->lecturer_status === 'verified')
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                    <i data-lucide="check" class="w-3 h-3"></i> {{ __('Verified') }}
                                </span>
                            @elseif($a->lecturer_status === 'rejected')
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-red-50 text-red-700 border border-red-200">
                                    <i data-lucide="x" class="w-3 h-3"></i> {{ __('Rejected') }}
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium bg-amber-50 text-amber-700 border border-amber-200">
                                    <i data-lucide="clock" class="w-3 h-3"></i> {{ __('Reviewing') }}
                                </span>
                            @endif
                        </td>

                        <!-- Stage 2: Coordinator Stepper -->
                        <td class="py-3.5">
                            @if($a->coordinator_status === 'approved' || $a->status === 'approved')
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">
                                    <i data-lucide="check-check" class="w-3 h-3"></i> {{ __('Approved') }}
                                </span>
                            @elseif($a->coordinator_status === 'rejected' || $a->status === 'rejected')
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-800">
                                    <i data-lucide="x" class="w-3 h-3"></i> {{ __('Rejected') }}
                                </span>
                            @elseif($a->reviewStage() === 'Awaiting Coordinator')
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-50 text-blue-700 border border-blue-200">
                                    <i data-lucide="clock" class="w-3 h-3"></i> {{ __('In Queue') }}
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs text-slate-400">
                                    <i data-lucide="lock" class="w-3 h-3"></i> {{ __('Awaiting Stage 1') }}
                                </span>
                            @endif
                        </td>

                        <td class="py-3.5 text-right font-bold">
                            @if($a->score)
                                <span class="text-emerald-600">+{{ $a->score }}</span>
                            @else
                                <span class="text-slate-400">—</span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- Mobile Responsive Stepper Cards -->
        <div class="sm:hidden divide-y divide-slate-100">
            @foreach($recentAchievements as $a)
            <div class="py-3.5 first:pt-0 last:pb-0 space-y-2.5">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <a href="{{ route('achievements.show', $a) }}" class="text-sm font-semibold text-slate-800 line-clamp-1 hover:text-violet-600">
                            {{ $a->title }}
                        </a>
                        <p class="text-xs text-slate-400 mt-0.5">
                            @if ($a->category){{ $a->category->displayName() }} · @endif
                            {{ $a->created_at->locale(app()->getLocale())->translatedFormat('d M Y') }}
                        </p>
                    </div>
                    @if($a->score)
                        <span class="px-2 py-0.5 rounded-lg bg-emerald-100 text-emerald-800 font-bold text-xs">+{{ $a->score }} {{ __('pts') }}</span>
                    @endif
                </div>

                <!-- 2-Stage Stepper for Mobile -->
                <div class="flex items-center justify-between bg-slate-50 p-2 rounded-xl text-xs">
                    @if($a->isDirectCoordinatorReview())
                        <span class="font-medium text-violet-700">{{ __('Direct Coordinator Review') }}</span>
                        <x-review-stage :stage="$a->reviewStage()" />
                    @else
                    <div class="flex items-center gap-1.5">
                        <span class="text-[10px] font-bold text-slate-500 uppercase">{{ __('Stage 1 (Lecturer):') }}</span>
                        @if($a->lecturer_status === 'verified')
                            <span class="text-emerald-700 font-semibold flex items-center gap-0.5"><i data-lucide="check" class="w-3 h-3"></i> {{ __('Verified') }}</span>
                        @elseif($a->lecturer_status === 'rejected')
                            <span class="text-red-700 font-semibold flex items-center gap-0.5"><i data-lucide="x" class="w-3 h-3"></i> {{ __('Rejected') }}</span>
                        @else
                            <span class="text-amber-700 font-medium">{{ __('Reviewing...') }}</span>
                        @endif
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="text-[10px] font-bold text-slate-500 uppercase">{{ __('Stage 2:') }}</span>
                        @if($a->status === 'approved')
                            <span class="text-emerald-700 font-bold flex items-center gap-0.5"><i data-lucide="check-check" class="w-3 h-3"></i> {{ __('Done') }}</span>
                        @elseif($a->status === 'rejected')
                            <span class="text-red-700 font-bold">{{ __('Rejected') }}</span>
                        @else
                            <span class="text-slate-400">{{ __('Pending') }}</span>
                        @endif
                    </div>
                    @endif
                </div>
            </div>
            @endforeach
        </div>

        @else
        <div class="text-center py-10 text-slate-400">
            <div class="w-14 h-14 rounded-full bg-violet-50 text-violet-500 flex items-center justify-center mx-auto mb-2">
                <i data-lucide="inbox" class="w-7 h-7"></i>
            </div>
            <p class="font-semibold text-slate-700 text-sm">{{ __('No Achievements Submitted Yet') }}</p>
            <p class="text-xs text-slate-500 mt-0.5">{{ __('Submit your competitions, sports, or leadership proof to earn FSKTM merits.') }}</p>
            <a href="{{ route('achievements.create') }}" class="inline-flex items-center gap-1.5 mt-3 px-4 py-2 rounded-xl bg-violet-600 hover:bg-violet-700 text-white text-xs font-semibold shadow-sm transition">
                <i data-lucide="plus-circle" class="w-4 h-4"></i> {{ __('Submit Achievement') }}
            </a>
        </div>
        @endif
    </div>

    <!-- LEADERBOARD PREVIEW (TOP 5) -->
    <div class="student-dashboard-leaderboard min-w-0 bg-white rounded-xl shadow-sm border border-slate-200 p-4 sm:p-6">
        <div class="flex justify-between items-center mb-4">
            <div>
                <h3 class="text-base font-bold text-slate-800 flex items-center gap-2">
                    <i data-lucide="medal" class="w-5 h-5 text-amber-500"></i>
                    {{ __('FSKTM Leaderboard Podium') }}
                </h3>
                <p class="text-xs text-slate-500">{{ __('Top talent performers across the faculty.') }}</p>
            </div>
            <a href="{{ route('leaderboard') }}" class="text-xs text-violet-600 hover:text-violet-700 font-semibold flex items-center gap-1">
                {{ __('View Full Leaderboard') }} <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
            </a>
        </div>

        <div class="space-y-2">
            @forelse($topLeaderboard as $index => $lead)
            @php 
                $isMe = $lead->id === $student?->id;
                $pUser = $lead->user;
            @endphp
            <div class="flex items-center justify-between py-2.5 px-3.5 rounded-xl transition {{ $isMe ? 'bg-violet-50 border border-violet-300' : 'hover:bg-slate-50' }}">
                <div class="flex items-center gap-3">
                    <span class="w-6 text-sm font-bold text-center {{ $index === 0 ? 'text-amber-500 text-base' : ($index === 1 ? 'text-slate-400 text-base' : ($index === 2 ? 'text-amber-700 text-base' : 'text-slate-400')) }}">
                        @if($index === 0) 🥇 @elseif($index === 1) 🥈 @elseif($index === 2) 🥉 @else #{{ $index + 1 }} @endif
                    </span>
                    <x-profile-avatar :name="$pUser?->name ?? 'S'" :photo-url="$lead->leaderboardPhotoUrl()"
                        class="h-8 w-8 rounded-full text-xs" />
                    <div>
                        <p class="text-xs sm:text-sm font-bold text-slate-800 flex items-center gap-1.5">
                            {{ $pUser?->name ?? __('Student') }}
                            @if($isMe)
                                <span class="px-1.5 py-0.2 rounded text-[10px] bg-violet-600 text-white font-bold">{{ __('You') }}</span>
                            @endif
                        </p>
                        <p class="text-[11px] text-slate-400">{{ $lead->programme ?? 'FSKTM' }}</p>
                    </div>
                </div>
                <span class="text-xs sm:text-sm font-extrabold text-violet-700">{{ $lead->total_points }} {{ __('pts') }}</span>
            </div>
            @empty
                <p class="py-4 text-center text-sm text-slate-500">{{ __('Rankings will appear once achievements are approved.') }}</p>
            @endforelse
        </div>
    </div>

</div>

<script data-page-charts>
(() => {
    if (typeof Chart === 'undefined') return;
    const chartColor = window.talentSysChartColor;
    const grid = { color: chartColor(Chart.defaults.borderColor, 'grid') };

    // Category Chart (Doughnut)
    const catCtx = document.querySelector('#categoryChart[data-has-values="true"]')?.getContext('2d');
    if (catCtx) {
        new Chart(catCtx, {
            type: 'doughnut',
            data: {
                labels: @js($categoryScores->pluck('name')),
                datasets: [{
                    data: @js($categoryScores->pluck('score')),
                    backgroundColor: ['#3b82f6', '#22c55e', '#8b5cf6', '#f97316', '#ec4899'],
                    borderWidth: 0,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom', labels: { padding: 14, usePointStyle: true, font: { size: 11 }, color: chartColor(Chart.defaults.color, 'label') } }
                }
            }
        });
    }

    // Monthly Chart (Bar)
    const monCtx = document.getElementById('monthlyChart')?.getContext('2d');
    if (monCtx) {
        new Chart(monCtx, {
            type: 'bar',
            data: {
                labels: {!! json_encode($months->pluck('label')) !!},
                datasets: [{
                    label: @js(__('Points')),
                    data: {!! json_encode($months->pluck('score')) !!},
                    backgroundColor: chartColor('#8b5cf6', 'accent'),
                    borderRadius: 6,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: { beginAtZero: true, grid, border: grid, ticks: { color: chartColor('#94a3b8', 'label'), font: { size: 10 } } },
                    x: { grid, border: grid, ticks: { color: chartColor('#94a3b8', 'label'), font: { size: 10 } } }
                }
            }
        });
    }
})();
</script>
@endsection
