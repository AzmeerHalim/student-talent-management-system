@extends('layouts.talentsys')

@section('title', __('My Profile'))

@section('content')
@php
    $user = auth()->user();
    $scores = \App\Models\Category::selectable()->orderBy('name')->get()->map(fn($c) => [
        'name' => $c->name,
        'score' => $student?->getScoreByCategory($c->id) ?? 0,
    ]);
    $totalScore = $student?->getTotalScore() ?? 0;
    $approvedCount = $student?->achievements()->where('status', 'approved')->count() ?? 0;
    $pendingCount = $student?->achievements()->where('status', 'pending')->count() ?? 0;
    $rejectedCount = $student?->achievements()->where('status', 'rejected')->count() ?? 0;
    $verifiedParticipationsCount = $student?->verifiedParticipations()->count() ?? 0;
    $rank = $student
        ? \App\Models\Merit::where('student_id', $student->id)->value('ranking')
        : null;
    $recentAchievements = $student?->achievements()->latest()->take(5)->get() ?? collect();
    $clusters = \App\Models\Cluster::orderBy('cluster_name')->get();
@endphp

@if(!$student)
    <div class="max-w-2xl mx-auto">
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-12 text-center">
            <i data-lucide="user-x" class="w-12 h-12 mx-auto text-slate-400 mb-3"></i>
            <h2 class="text-lg font-bold text-slate-800">{{ __('No student profile found') }}</h2>
            <p class="text-sm text-slate-500 mt-1">{{ __('Please contact the talent coordinator.') }}</p>
        </div>
    </div>
@else

<div class="max-w-6xl mx-auto space-y-6">

    {{-- =================== HEADER =================== --}}
    <div class="flex flex-col md:flex-row md:justify-between md:items-center gap-4">
        <div>
            <h2 class="text-xl font-bold text-slate-800 flex items-center gap-2">
                <i data-lucide="user-circle" class="w-6 h-6 text-violet-600"></i>
                {{ __('My Profile') }}
            </h2>
            <p class="text-sm text-slate-500">{{ __('All the information the talent system has on you.') }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('student.awards.index') }}"
                class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">
                <i data-lucide="award" class="h-4 w-4" aria-hidden="true"></i> {{ __('My Awards') }}
            </a>
            <a href="{{ route('profile.edit') }}"
                class="inline-flex items-center gap-2 px-4 py-2.5 gradient-primary text-white text-sm font-medium rounded-lg hover:scale-[1.02] transition shadow-md">
                <i data-lucide="edit" class="w-4 h-4"></i> {{ __('Edit Profile') }}
            </a>
        </div>
    </div>

    {{-- =================== STATS =================== --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3 sm:gap-4">
        <div class="col-span-2 sm:col-span-1 bg-white rounded-xl shadow-sm border border-slate-200 p-3.5 sm:p-4 flex items-center gap-3">
            <div class="w-10 h-10 rounded-lg gradient-primary flex items-center justify-center text-white shadow flex-shrink-0">
                <i data-lucide="trophy" class="w-5 h-5"></i>
            </div>
            <div class="min-w-0">
                <p class="text-xl sm:text-2xl font-bold text-slate-800 truncate">{{ $totalScore }}</p>
                <p class="text-[11px] sm:text-xs text-slate-500">{{ __('Total Points') }}</p>
            </div>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-3.5 sm:p-4">
            <p class="text-[11px] sm:text-xs text-slate-500">{{ __('Approved') }}</p>
            <p class="text-xl sm:text-2xl font-bold text-emerald-600">{{ $approvedCount }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-3.5 sm:p-4">
            <p class="text-[11px] sm:text-xs text-slate-500">{{ __('Pending') }}</p>
            <p class="text-xl sm:text-2xl font-bold text-amber-600">{{ $pendingCount }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-3.5 sm:p-4">
            <p class="text-[11px] sm:text-xs text-slate-500">{{ __('Participations') }}</p>
            <p class="text-xl sm:text-2xl font-bold text-blue-600">{{ $verifiedParticipationsCount }}</p>
        </div>
        <div class="col-span-2 sm:col-span-1 bg-white rounded-xl shadow-sm border border-slate-200 p-3.5 sm:p-4">
            <p class="text-[11px] sm:text-xs text-slate-500">{{ __('Leaderboard Rank') }}</p>
            <p class="text-xl sm:text-2xl font-bold text-violet-600">{{ $rank ? '#'.$rank : '—' }}</p>
        </div>
    </div>

    {{-- =================== PROFILE CARD =================== --}}
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4 sm:p-6">
        <div class="flex flex-col sm:flex-row gap-4 sm:gap-6 items-center sm:items-start">
            <x-profile-avatar :name="$user->name" :photo-url="$student->profilePhotoUrl()"
                class="h-20 w-20 rounded-full text-2xl shadow-lg sm:h-28 sm:w-28 sm:text-3xl" />
            <div class="flex-1 text-center sm:text-left min-w-0">
                <h2 class="text-xl sm:text-2xl font-bold text-slate-800">{{ $user->name }}</h2>
                <p class="text-xs sm:text-sm text-slate-500 mt-0.5 truncate">@ {{ $user->email }}</p>
                <div class="flex flex-wrap items-center justify-center sm:justify-start gap-1.5 sm:gap-2 mt-3">
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium bg-violet-100 text-violet-700">
                        <i data-lucide="hash" class="w-3 h-3"></i> {{ $student->matric_no }}
                    </span>
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-700">
                        <i data-lucide="graduation-cap" class="w-3 h-3"></i> {{ $student->programme ?? '—' }}
                    </span>
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-100 text-emerald-700">
                        <i data-lucide="calendar" class="w-3 h-3"></i> {{ __('Year') }} {{ $student->year }}
                    </span>
                    @if($student->cgpa)
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium bg-amber-100 text-amber-700">
                            <i data-lucide="bar-chart-3" class="w-3 h-3"></i> CGPA {{ $student->cgpa }}
                        </span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- =================== TWO-COLUMN BALANCED BODY =================== --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">

        {{-- LEFT COLUMN: Academic & Talent Portfolio --}}
        <div class="space-y-6">

            {{-- 1. ACADEMIC & CONTACT --}}
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5 sm:p-6">
                <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
                    <h3 class="text-sm font-semibold text-slate-800 flex items-center gap-2">
                        <i data-lucide="graduation-cap" class="w-4 h-4 text-violet-600"></i> {{ __('Academic & Contact') }}
                    </h3>
                    <span class="text-xs px-2.5 py-0.5 rounded-full bg-violet-50 text-violet-700 font-semibold border border-violet-100">FSKTM</span>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div>
                        <p class="text-slate-400 text-xs font-medium">{{ __('Matric Number') }}</p>
                        <p class="font-semibold text-slate-800 uppercase mt-0.5">{{ $student->matric_no }}</p>
                    </div>
                    <div>
                        <p class="text-slate-400 text-xs font-medium">{{ __('Year of Study') }}</p>
                        <p class="font-medium text-slate-800 mt-0.5">{{ __('Year') }} {{ $student->year }}</p>
                    </div>
                    <div class="sm:col-span-2">
                        <p class="text-slate-400 text-xs font-medium">{{ __('Degree Programme') }}</p>
                        <p class="font-medium text-slate-800 mt-0.5">{{ $student->programme ?? '—' }}</p>
                    </div>
                    <div>
                        <p class="text-slate-400 text-xs font-medium">CGPA</p>
                        <div class="flex items-center gap-2 mt-0.5">
                            <span class="font-semibold text-slate-800">{{ $student->cgpa ? number_format($student->cgpa, 2) : '—' }}</span>
                            @if($student->cgpa && $student->cgpa >= 3.50)
                                <span class="text-[10px] px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 font-bold">{{ __('Dean\'s List') }}</span>
                            @endif
                        </div>
                    </div>
                    <div>
                        <p class="text-slate-400 text-xs font-medium">{{ __('Expected Graduation') }}</p>
                        <p class="font-medium text-slate-800 mt-0.5">{{ $student->expected_graduation ?? '—' }}</p>
                    </div>
                    <div>
                        <p class="text-slate-400 text-xs font-medium">{{ __('Student Email') }}</p>
                        <p class="font-medium text-slate-800 truncate mt-0.5" title="{{ $user->email }}">{{ $user->email }}</p>
                    </div>
                    <div>
                        <p class="text-slate-400 text-xs font-medium">{{ __('Mobile Phone') }}</p>
                        <p class="font-medium text-slate-800 mt-0.5">{{ $student->phone ?? '—' }}</p>
                    </div>
                </div>
            </div>

            {{-- 2. TALENT & COMPETENCIES PORTFOLIO --}}
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5 sm:p-6 space-y-5">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <h3 class="text-sm font-semibold text-slate-800 flex items-center gap-2">
                        <i data-lucide="sparkles" class="w-4 h-4 text-violet-600"></i> {{ __('Talent & Competencies') }}
                    </h3>
                    @if($student->cluster)
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-violet-50 text-violet-700 border border-violet-100">
                            <i data-lucide="layers" class="w-3.5 h-3.5"></i> {{ $student->cluster->cluster_name }}
                        </span>
                    @endif
                </div>

                {{-- Specialisation Headline --}}
                <div class="bg-gradient-to-br from-violet-50/80 via-indigo-50/40 to-slate-50 rounded-xl border border-violet-100/80 p-4">
                    <div class="flex items-center justify-between mb-1">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-violet-700 flex items-center gap-1">
                            <i data-lucide="award" class="w-3.5 h-3.5"></i> {{ __('Talent Specialisation') }}
                        </span>
                    </div>
                    <p class="text-base font-bold text-slate-800">
                        {{ $student->talent ?: __('No specialisation headline set yet') }}
                    </p>
                    <p class="text-xs text-slate-500 mt-1">
                        {{ $student->talent ? __('Used by ITC Admin and event coordinators to discover matching talents for competitions.') : __('Click Edit Profile to add your technical specialisation headline.') }}
                    </p>
                </div>

                {{-- Talent Cluster Detail --}}
                <div class="text-xs bg-slate-50 rounded-lg p-3 border border-slate-100">
                    <div class="flex items-center justify-between mb-1">
                        <span class="font-bold text-slate-700 uppercase tracking-wider text-[11px] flex items-center gap-1.5">
                            <i data-lucide="layers" class="w-3.5 h-3.5 text-violet-600"></i> {{ __('Talent Cluster') }}
                        </span>
                        @if($student->cluster)
                            <span class="text-violet-700 font-semibold">{{ $student->cluster->cluster_name }}</span>
                        @endif
                    </div>
                    @if($student->cluster)
                        <p class="text-slate-600 mt-0.5">{{ $student->cluster->description }}</p>
                    @else
                        <p class="text-slate-400 italic">{{ __('Not assigned to a cluster yet. Contact your coordinator to be assigned.') }}</p>
                    @endif
                </div>

                {{-- Skills --}}
                <div>
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500 flex items-center gap-1.5 mb-2.5">
                        <i data-lucide="wrench" class="w-3.5 h-3.5 text-violet-600"></i>
                        <span>{{ __('Skills') }}</span>
                        @if($student->skills && count($student->skills) > 0)
                            <span class="text-[11px] font-semibold text-violet-600 bg-violet-50 px-1.5 py-0.2 rounded-full">{{ count($student->skills) }}</span>
                        @endif
                    </h4>
                    @if($student->skills && count($student->skills) > 0)
                        <div class="flex flex-wrap gap-1.5">
                            @foreach($student->skills as $skill)
                                <span class="px-2.5 py-1 bg-violet-50 border border-violet-100 text-violet-700 text-xs font-medium rounded-full shadow-2xs hover:bg-violet-100 transition">{{ $skill }}</span>
                            @endforeach
                        </div>
                    @else
                        <p class="text-xs text-slate-400 italic">{{ __('No skills added yet. Add skills via Edit Profile.') }}</p>
                    @endif
                </div>

                {{-- Interests --}}
                <div>
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500 flex items-center gap-1.5 mb-2.5">
                        <i data-lucide="heart" class="w-3.5 h-3.5 text-blue-600"></i>
                        <span>{{ __('Interests') }}</span>
                        @if($student->interests && count($student->interests) > 0)
                            <span class="text-[11px] font-semibold text-blue-600 bg-blue-50 px-1.5 py-0.2 rounded-full">{{ count($student->interests) }}</span>
                        @endif
                    </h4>
                    @if($student->interests && count($student->interests) > 0)
                        <div class="flex flex-wrap gap-1.5">
                            @foreach($student->interests as $interest)
                                <span class="px-2.5 py-1 bg-blue-50 border border-blue-100 text-blue-700 text-xs font-medium rounded-full shadow-2xs hover:bg-blue-100 transition">{{ $interest }}</span>
                            @endforeach
                        </div>
                    @else
                        <p class="text-xs text-slate-400 italic">{{ __('No interests added yet. Add interests via Edit Profile.') }}</p>
                    @endif
                </div>
            </div>

        </div>

        {{-- RIGHT COLUMN: Merit Standing & Recent Activity --}}
        <div class="space-y-6">

            {{-- 3. POINTS BY CATEGORY --}}
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5 sm:p-6">
                <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
                    <h3 class="text-sm font-semibold text-slate-800 flex items-center gap-2">
                        <i data-lucide="bar-chart-2" class="w-4 h-4 text-violet-600"></i> {{ __('Points by Category') }}
                    </h3>
                    <span class="text-xs text-slate-500">{{ __('Merit Standing') }}</span>
                </div>
                <div class="bg-violet-50/60 rounded-xl p-4 text-center mb-5 border border-violet-100/60">
                    <p class="text-3xl font-extrabold text-violet-700">{{ $totalScore }}</p>
                    <p class="text-xs text-slate-500 font-medium mt-0.5">{{ __('Total Verified Merit Points') }}</p>
                </div>
                <div class="space-y-3.5">
                    @forelse($scores as $s)
                        <div>
                            <div class="flex justify-between text-xs mb-1.5 font-medium">
                                <span class="text-slate-700">{{ $s['name'] }}</span>
                                <span class="text-slate-800 font-bold">{{ $s['score'] }} {{ __('pts') }}</span>
                            </div>
                            <div class="w-full bg-slate-100 rounded-full h-2 overflow-hidden">
                                <div class="bg-gradient-to-r from-violet-500 to-indigo-600 h-2 rounded-full transition-all duration-300" style="width: {{ $totalScore > 0 ? min(($s['score'] / $totalScore) * 100, 100) : 0 }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-slate-400 text-center py-4">{{ __('No categories recorded yet.') }}</p>
                    @endforelse
                </div>
            </div>

            {{-- 4. RECENT ACTIVITY --}}
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5 sm:p-6">
                <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
                    <h3 class="text-sm font-semibold text-slate-800 flex items-center gap-2">
                        <i data-lucide="history" class="w-4 h-4 text-violet-600"></i> {{ __('Recent Activity') }}
                    </h3>
                    <a href="{{ route('achievements.index') }}" class="text-xs text-violet-600 hover:text-violet-700 font-semibold inline-flex items-center gap-1">
                        {{ __('View all') }} <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                    </a>
                </div>
                <div class="space-y-3">
                    @forelse($recentAchievements as $a)
                    <div class="flex items-start gap-3 p-3 rounded-lg hover:bg-slate-50 transition border border-transparent hover:border-slate-100">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center flex-shrink-0 mt-0.5
                            {{ $a->status === 'approved' ? 'bg-emerald-50 text-emerald-600' : ($a->status === 'pending' ? 'bg-amber-50 text-amber-600' : 'bg-red-50 text-red-600') }}">
                            @if($a->status === 'approved')
                                <i data-lucide="check-circle" class="w-4 h-4"></i>
                            @elseif($a->status === 'pending')
                                <i data-lucide="clock" class="w-4 h-4"></i>
                            @else
                                <i data-lucide="x-circle" class="w-4 h-4"></i>
                            @endif
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-semibold text-slate-800 truncate" title="{{ $a->title }}">{{ $a->title }}</p>
                            <div class="flex flex-wrap items-center gap-2 mt-1 text-xs text-slate-500">
                                <span>{{ $a->created_at->locale(app()->getLocale())->translatedFormat('d M Y') }}</span>
                                @if($a->score)
                                    <span class="font-bold text-emerald-600 bg-emerald-50 px-1.5 py-0.5 rounded text-[11px]">+{{ $a->score }} {{ __('pts') }}</span>
                                @endif
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold
                                    {{ $a->status === 'approved' ? 'bg-emerald-100 text-emerald-700' : ($a->status === 'pending' ? 'bg-amber-100 text-amber-700' : 'bg-red-100 text-red-700') }}">
                                    {{ __(ucfirst($a->status)) }}
                                </span>
                            </div>
                        </div>
                    </div>
                    @empty
                    <div class="text-center py-8">
                        <i data-lucide="inbox" class="w-10 h-10 text-slate-300 mx-auto mb-2"></i>
                        <p class="text-sm text-slate-400">{{ __('No achievements recorded yet.') }}</p>
                    </div>
                    @endforelse
                </div>
            </div>

        </div>

    </div>

</div>
@endif
@endsection
