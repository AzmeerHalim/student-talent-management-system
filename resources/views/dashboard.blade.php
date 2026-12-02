@extends('layouts.talentsys')

@section('title', 'Student Dashboard')

@section('content')
@php
    $student = auth()->user()->studentProfile ?? auth()->user()->student;
    $score = $student?->getTotalScore() ?? 0;
    $achievements = $student?->achievements()->with('category')->latest()->get() ?? collect();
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
    $categories = \App\Models\Category::all();
    $categoryScores = $categories->map(function($cat) use ($student) {
        return ['name' => $cat->name, 'score' => $student?->getScoreByCategory($cat->id) ?? 0];
    });

    if ($categories->count() === 0 || $categoryScores->sum('score') === 0) {
        $categoryScores = collect([
            ['name' => 'Academic', 'score' => 0],
            ['name' => 'Sports', 'score' => 0],
            ['name' => 'Leadership', 'score' => 0],
            ['name' => 'Community', 'score' => 0],
            ['name' => 'Skills', 'score' => 0],
        ]);
    }

    // Monthly progress (last 6 months)
    $months = collect();
    for ($i = 5; $i >= 0; $i--) {
        $m = now()->subMonths($i);
        $monthlyScore = $approved->filter(function($a) use ($m) {
            return $a->created_at->format('Y-m') === $m->format('Y-m');
        })->sum('score');
        $months->push(['label' => $m->format('M'), 'score' => $monthlyScore]);
    }

    // Top students from the same approved-point ranking used for the faculty rank.
    $topLeaderboard = $rankedStudents->take(5);

    $recentAchievements = $achievements->take(6);
@endphp

<div class="max-w-7xl mx-auto space-y-6">

    <!-- WELCOME & QUICK ACTIONS -->
    <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3">
        <div>
            <h2 class="text-xl sm:text-2xl font-bold text-slate-800">Welcome back, {{ auth()->user()->name }} 👋</h2>
            <p class="text-xs sm:text-sm text-slate-500">{{ now()->format('l, j F Y') }} · Faculty of Computer Science & Information Technology (FSKTM)</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('achievements.create') }}" class="px-3.5 py-2 rounded-xl bg-violet-600 hover:bg-violet-700 text-white text-xs font-semibold shadow-sm transition flex items-center gap-1.5">
                <i data-lucide="plus-circle" class="w-4 h-4"></i>
                Submit Achievement
            </a>
            <a href="{{ route('student.activities.index') }}" class="px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 text-xs font-semibold shadow-sm transition flex items-center gap-1.5">
                <i data-lucide="compass" class="w-4 h-4 text-violet-600"></i>
                Browse Activities
            </a>
        </div>
    </div>

    <!-- REJECTION ALERT (IF ANY) -->
    @if($rejectedSubmissions->count() > 0)
    <div class="bg-red-50 border border-red-200 rounded-2xl p-4 sm:p-5 flex items-start gap-3">
        <div class="w-9 h-9 rounded-xl bg-red-100 text-red-600 flex items-center justify-center flex-shrink-0 mt-0.5">
            <i data-lucide="alert-circle" class="w-5 h-5"></i>
        </div>
        <div class="flex-1 min-w-0">
            <h4 class="text-sm font-bold text-red-900">Submission Needs Revision</h4>
            <p class="text-xs text-red-700 mt-0.5">
                You have <strong>{{ $rejectedSubmissions->count() }}</strong> submission(s) that require attention. Review the lecturer feedback and resubmit:
            </p>
            <div class="mt-2 space-y-1.5">
                @foreach($rejectedSubmissions->take(2) as $rej)
                <div class="flex items-center justify-between bg-white/70 px-3 py-1.5 rounded-lg text-xs">
                    <span class="font-medium text-slate-800 truncate mr-2">"{{ $rej->title }}" — <span class="text-red-600">{{ $rej->rejection_reason ?? 'Please verify details' }}</span></span>
                    <a href="{{ route('achievements.edit', $rej) }}" class="text-violet-700 font-bold hover:underline flex-shrink-0">Edit & Resubmit →</a>
                </div>
                @endforeach
            </div>
        </div>
    </div>
    @endif

    <!-- STATS CARDS -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-5">
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4 sm:p-5 flex items-center gap-3 sm:gap-4">
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl gradient-card flex items-center justify-center text-white shadow-sm flex-shrink-0">
                <i data-lucide="trophy" class="w-5 h-5 sm:w-6 sm:h-6"></i>
            </div>
            <div class="min-w-0">
                <p class="text-xl sm:text-2xl font-bold text-slate-800 truncate">{{ $score }}</p>
                <p class="text-[11px] sm:text-xs text-slate-500">Total Merit Points</p>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4 sm:p-5 flex items-center gap-3 sm:gap-4">
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl bg-blue-100 flex items-center justify-center text-blue-600 flex-shrink-0">
                <i data-lucide="award" class="w-5 h-5 sm:w-6 sm:h-6"></i>
            </div>
            <div class="min-w-0">
                <p class="text-xl sm:text-2xl font-bold text-slate-800 truncate">{{ $achievementCount }}</p>
                <p class="text-[11px] sm:text-xs text-slate-500">Approved Achievements</p>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4 sm:p-5 flex items-center gap-3 sm:gap-4">
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl bg-amber-100 flex items-center justify-center text-amber-600 flex-shrink-0">
                <i data-lucide="clock" class="w-5 h-5 sm:w-6 sm:h-6"></i>
            </div>
            <div class="min-w-0">
                <p class="text-xl sm:text-2xl font-bold text-slate-800 truncate">{{ $pendingCount }}</p>
                <p class="text-[11px] sm:text-xs text-slate-500">In Verification</p>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4 sm:p-5 flex items-center gap-3 sm:gap-4">
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl bg-emerald-100 flex items-center justify-center text-emerald-600 flex-shrink-0">
                <i data-lucide="trending-up" class="w-5 h-5 sm:w-6 sm:h-6"></i>
            </div>
            <div class="min-w-0">
                <p class="text-xl sm:text-2xl font-bold text-slate-800 truncate">#{{ $rank }}</p>
                <p class="text-[11px] sm:text-xs text-slate-500">Faculty Rank</p>
            </div>
        </div>
    </div>

    <!-- CHARTS SECTION -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-6">
        <!-- Merit by Category -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4 sm:p-6">
            <h3 class="text-sm font-bold text-slate-800 mb-4 flex items-center gap-2">
                <i data-lucide="pie-chart" class="w-4 h-4 text-violet-600"></i>
                Merit Distribution by Category
            </h3>
            <div class="h-56 sm:h-64 flex items-center justify-center">
                <canvas id="categoryChart"></canvas>
            </div>
        </div>

        <!-- Monthly Progress -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4 sm:p-6">
            <h3 class="text-sm font-bold text-slate-800 mb-4 flex items-center gap-2">
                <i data-lucide="bar-chart-2" class="w-4 h-4 text-violet-600"></i>
                Monthly Points Earned
            </h3>
            <div class="h-56 sm:h-64 flex items-center justify-center">
                <canvas id="monthlyChart"></canvas>
            </div>
        </div>
    </div>

    <!-- RECENT ACHIEVEMENTS WITH VISUAL 2-STAGE STEPPER -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4 sm:p-6">
        <div class="flex justify-between items-center mb-4">
            <div>
                <h3 class="text-base font-bold text-slate-800 flex items-center gap-2">
                    <i data-lucide="list-checks" class="w-5 h-5 text-violet-600"></i>
                    Recent Submissions & Status
                </h3>
                <p class="text-xs text-slate-500">Track your submissions through the two-stage approval pipeline.</p>
            </div>
            <a href="{{ route('achievements.index') }}" class="text-xs text-violet-600 hover:text-violet-700 font-semibold flex items-center gap-1">
                View All <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
            </a>
        </div>

        @if($recentAchievements->count() > 0)
        <!-- Desktop Table View with 2-Stage Review Stepper -->
        <div class="hidden sm:block overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-slate-400 border-b border-slate-100 text-xs uppercase tracking-wider">
                        <th class="pb-3 font-semibold">Achievement / Activity</th>
                        <th class="pb-3 font-semibold">Category</th>
                        <th class="pb-3 font-semibold">Level</th>
                        <th class="pb-3 font-semibold">Stage 1: Lecturer</th>
                        <th class="pb-3 font-semibold">Stage 2: Coordinator</th>
                        <th class="pb-3 font-semibold text-right">Points</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($recentAchievements as $a)
                    <tr class="hover:bg-slate-50/70 transition">
                        <td class="py-3.5">
                            <a href="{{ route('achievements.show', $a) }}" class="font-semibold text-slate-800 hover:text-violet-600 transition block">
                                {{ $a->title }}
                            </a>
                            <span class="text-xs text-slate-400">{{ $a->created_at->format('d M Y') }}</span>
                        </td>
                        <td class="py-3.5">
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-violet-50 text-violet-700">
                                {{ $a->category?->name ?? 'N/A' }}
                            </span>
                        </td>
                        <td class="py-3.5">
                            <span class="capitalize text-xs font-medium text-slate-600">{{ $a->level }}</span>
                        </td>
                        
                        <!-- Stage 1: Lecturer Stepper -->
                        <td class="py-3.5">
                            @if($a->lecturer_status === 'verified')
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                    <i data-lucide="check" class="w-3 h-3"></i> Verified
                                </span>
                            @elseif($a->lecturer_status === 'rejected')
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-red-50 text-red-700 border border-red-200">
                                    <i data-lucide="x" class="w-3 h-3"></i> Rejected
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium bg-amber-50 text-amber-700 border border-amber-200">
                                    <i data-lucide="clock" class="w-3 h-3"></i> Reviewing
                                </span>
                            @endif
                        </td>

                        <!-- Stage 2: Coordinator Stepper -->
                        <td class="py-3.5">
                            @if($a->coordinator_status === 'approved' || $a->status === 'approved')
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">
                                    <i data-lucide="check-check" class="w-3 h-3"></i> Approved
                                </span>
                            @elseif($a->coordinator_status === 'rejected' || $a->status === 'rejected')
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-800">
                                    <i data-lucide="x" class="w-3 h-3"></i> Rejected
                                </span>
                            @elseif($a->lecturer_status === 'verified')
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-50 text-blue-700 border border-blue-200">
                                    <i data-lucide="clock" class="w-3 h-3"></i> In Queue
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs text-slate-400">
                                    <i data-lucide="lock" class="w-3 h-3"></i> Awaiting Stage 1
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
                        <p class="text-xs text-slate-400 mt-0.5">{{ $a->category?->name }} · {{ $a->created_at->format('d M Y') }}</p>
                    </div>
                    @if($a->score)
                        <span class="px-2 py-0.5 rounded-lg bg-emerald-100 text-emerald-800 font-bold text-xs">+{{ $a->score }} pts</span>
                    @endif
                </div>

                <!-- 2-Stage Stepper for Mobile -->
                <div class="flex items-center justify-between bg-slate-50 p-2 rounded-xl text-xs">
                    <div class="flex items-center gap-1.5">
                        <span class="text-[10px] font-bold text-slate-500 uppercase">Stage 1 (Lecturer):</span>
                        @if($a->lecturer_status === 'verified')
                            <span class="text-emerald-700 font-semibold flex items-center gap-0.5"><i data-lucide="check" class="w-3 h-3"></i> Verified</span>
                        @elseif($a->lecturer_status === 'rejected')
                            <span class="text-red-700 font-semibold flex items-center gap-0.5"><i data-lucide="x" class="w-3 h-3"></i> Rejected</span>
                        @else
                            <span class="text-amber-700 font-medium">Reviewing...</span>
                        @endif
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="text-[10px] font-bold text-slate-500 uppercase">Stage 2:</span>
                        @if($a->status === 'approved')
                            <span class="text-emerald-700 font-bold flex items-center gap-0.5"><i data-lucide="check-check" class="w-3 h-3"></i> Done</span>
                        @elseif($a->status === 'rejected')
                            <span class="text-red-700 font-bold">Rejected</span>
                        @else
                            <span class="text-slate-400">Pending</span>
                        @endif
                    </div>
                </div>
            </div>
            @endforeach
        </div>

        @else
        <div class="text-center py-10 text-slate-400">
            <div class="w-14 h-14 rounded-full bg-violet-50 text-violet-500 flex items-center justify-center mx-auto mb-2">
                <i data-lucide="inbox" class="w-7 h-7"></i>
            </div>
            <p class="font-semibold text-slate-700 text-sm">No Achievements Submitted Yet</p>
            <p class="text-xs text-slate-500 mt-0.5">Submit your competitions, sports, or leadership proof to earn FSKTM merits.</p>
            <a href="{{ route('achievements.create') }}" class="inline-flex items-center gap-1.5 mt-3 px-4 py-2 rounded-xl bg-violet-600 hover:bg-violet-700 text-white text-xs font-semibold shadow-sm transition">
                <i data-lucide="plus-circle" class="w-4 h-4"></i> Submit Achievement
            </a>
        </div>
        @endif
    </div>

    <!-- LEADERBOARD PREVIEW (TOP 5) -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4 sm:p-6">
        <div class="flex justify-between items-center mb-4">
            <div>
                <h3 class="text-base font-bold text-slate-800 flex items-center gap-2">
                    <i data-lucide="medal" class="w-5 h-5 text-amber-500"></i>
                    FSKTM Leaderboard Podium
                </h3>
                <p class="text-xs text-slate-500">Top talent performers across the faculty.</p>
            </div>
            <a href="{{ route('leaderboard') }}" class="text-xs text-violet-600 hover:text-violet-700 font-semibold flex items-center gap-1">
                View Full Leaderboard <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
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
                    <div class="w-8 h-8 rounded-full bg-violet-100 text-violet-700 flex items-center justify-center text-xs font-bold">
                        {{ strtoupper(substr($pUser?->name ?? 'S', 0, 1)) }}
                    </div>
                    <div>
                        <p class="text-xs sm:text-sm font-bold text-slate-800 flex items-center gap-1.5">
                            {{ $pUser?->name ?? 'Student' }}
                            @if($isMe)
                                <span class="px-1.5 py-0.2 rounded text-[10px] bg-violet-600 text-white font-bold">You</span>
                            @endif
                        </p>
                        <p class="text-[11px] text-slate-400">{{ $lead->programme ?? 'FSKTM' }}</p>
                    </div>
                </div>
                <span class="text-xs sm:text-sm font-extrabold text-violet-700">{{ $lead->total_points }} pts</span>
            </div>
            @empty
                <p class="py-4 text-center text-sm text-slate-500">Rankings will appear once achievements are approved.</p>
            @endforelse
        </div>
    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof Chart === 'undefined') return;

    // Category Chart (Doughnut)
    const catCtx = document.getElementById('categoryChart')?.getContext('2d');
    if (catCtx) {
        new Chart(catCtx, {
            type: 'doughnut',
            data: {
                labels: {!! json_encode($categoryScores->pluck('name')) !!},
                datasets: [{
                    data: {!! json_encode($categoryScores->pluck('score')) !!},
                    backgroundColor: ['#3b82f6', '#22c55e', '#8b5cf6', '#f97316', '#ec4899'],
                    borderWidth: 0,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom', labels: { padding: 14, usePointStyle: true, font: { size: 11 } } }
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
                    label: 'Points',
                    data: {!! json_encode($months->pluck('score')) !!},
                    backgroundColor: '#8b5cf6',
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
                    y: { beginAtZero: true, ticks: { color: '#94a3b8', font: { size: 10 } } },
                    x: { ticks: { color: '#94a3b8', font: { size: 10 } } }
                }
            }
        });
    }
});
</script>
@endsection
