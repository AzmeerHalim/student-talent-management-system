<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, viewport-fit=cover, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', __('Dashboard')) — TalentSys</title>

    <!-- PWA & Mobile Web App Meta Tags -->
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#4f46e5">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="TalentSys">
    <meta name="format-detection" content="telephone=no">

    <link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">
    <link rel="icon" type="image/svg+xml" href="/icons/icon.svg">
    <link rel="icon" type="image/png" sizes="192x192" href="/icons/icon-192.png">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script defer>
        document.addEventListener('DOMContentLoaded', function () {
            if (typeof lucide !== 'undefined') lucide.createIcons();
        });
    </script>
</head>
<body class="bg-slate-50 text-slate-800 font-sans antialiased selection:bg-violet-500 selection:text-white">

@php
    $currentUser = auth()->user();
    $currentRole = $currentUser?->role;
    $isStudent = $currentRole === \App\Enums\UserRole::Student;
    $profilePhotoUrl = $isStudent ? $currentUser->studentProfile?->profilePhotoUrl() : null;
    $unreadNotifications = $currentUser?->unreadNotificationsCount() ?? 0;
    $studentDashboardActive = request()->routeIs('student.dashboard', 'student.activities.*', 'student.participations.create', 'student.participations.store');
    $studentParticipationsActive = request()->routeIs('student.participations.*') && ! $studentDashboardActive;

    $coordinatorApprovalsActive = request()->routeIs(
        'coordinator.approvals*',
        'coordinator.achievements.history',
        'coordinator.participation-approvals.*',
        'admin.approvals*',
        'admin.achievements.history',
        'admin.participation-approvals.*'
    );

    // Badges calculation for current user role
    $coordinatorAchPending = 0;
    $coordinatorPartPending = 0;
    $lecturerPartPending = 0;
    $lecturerAchPending = 0;

    if ($currentRole === \App\Enums\UserRole::Coordinator) {
        $coordinatorAchPending = \App\Models\Achievement::awaitingCoordinatorReview()->count();
        $coordinatorPartPending = \App\Models\Participation::awaitingCoordinatorReview()->count();
    } elseif ($currentRole === \App\Enums\UserRole::Lecturer) {
        $lecturerProfile = $currentUser->accompanyingLecturer;
        if ($lecturerProfile?->is_active) {
            $lecturerPartPending = \App\Models\Participation::awaitingLecturerReview()->where('accompanying_id', $lecturerProfile->id)->count();
            $lecturerAchPending = \App\Models\Achievement::awaitingLecturerReview()->where('accompanying_id', $lecturerProfile->id)->count();
        }
    }

@endphp

<div x-data="{
    desktop: window.matchMedia('(min-width: 1024px)').matches,
    sidebarOpen: false,
    @if ($isStudent)
    studentSidebarCollapsed: false,
    toggleStudentSidebar() {
        this.studentSidebarCollapsed = !this.studentSidebarCollapsed;
        try {
            localStorage.setItem('talentsys_student_sidebar_collapsed', String(this.studentSidebarCollapsed));
        } catch {}
    },
    @endif
    profileOpen: false,
    mobileMoreOpen: false,
    pwaInstallPrompt: null,
    showInstallBanner: false,
    init() {
        @if ($isStudent)
        try {
            this.studentSidebarCollapsed = localStorage.getItem('talentsys_student_sidebar_collapsed') === 'true';
        } catch {}
        @endif
        window.addEventListener('beforeinstallprompt', (e) => {
            e.preventDefault();
            this.pwaInstallPrompt = e;
            if (!localStorage.getItem('talentsys_pwa_dismissed')) {
                this.showInstallBanner = true;
            }
        });
        window.matchMedia('(min-width: 1024px)').addEventListener('change', ({ matches }) => {
            this.desktop = matches;
            this.sidebarOpen = false;
        });
    },
    installPwa() {
        if (this.pwaInstallPrompt) {
            this.pwaInstallPrompt.prompt();
            this.pwaInstallPrompt.userChoice.then((choiceResult) => {
                this.pwaInstallPrompt = null;
                this.showInstallBanner = false;
            });
        }
    },
    dismissInstall() {
        this.showInstallBanner = false;
        localStorage.setItem('talentsys_pwa_dismissed', 'true');
    }
}" class="flex min-h-screen relative">

    <!-- MOBILE SIDEBAR OVERLAY -->
    <div x-show="sidebarOpen && !desktop"
         x-cloak
         x-transition:enter="transition-opacity ease-linear duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition-opacity ease-linear duration-300"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         @click="sidebarOpen = false"
         class="fixed inset-0 z-40 bg-slate-900/60 backdrop-blur-sm lg:hidden"></div>

    <!-- SIDEBAR -->
    <aside x-show="desktop || sidebarOpen"
           x-cloak
           x-transition:enter="transition ease-in-out duration-300 transform"
           x-transition:enter-start="-translate-x-full"
           x-transition:enter-end="translate-x-0"
           x-transition:leave="transition ease-in-out duration-300 transform"
           x-transition:leave-start="translate-x-0"
           x-transition:leave-end="-translate-x-full"
           @if ($isStudent)
               :class="studentSidebarCollapsed ? 'lg:w-[4.5rem]' : 'lg:w-64'"
               :data-collapsed="desktop && studentSidebarCollapsed ? 'true' : 'false'"
           @endif
           class="group/sidebar fixed inset-y-0 left-0 z-50 flex w-72 shrink-0 flex-col border-r border-slate-200/90 bg-white pt-safe transition-all duration-300 motion-reduce:transition-none lg:static lg:inset-auto lg:translate-x-0 {{ $isStudent ? '' : 'lg:w-64' }}">

        <!-- BRAND HEADER -->
        <div class="flex items-center justify-between border-b border-slate-100 p-5 {{ $isStudent ? 'gap-2 lg:px-4 group-data-[collapsed=true]/sidebar:flex-col' : '' }}">
            <div class="flex min-w-0 items-center gap-3">
                <div class="w-10 h-10 shrink-0 rounded-xl gradient-primary flex items-center justify-center text-white shadow-md shadow-indigo-500/20">
                    <i data-lucide="graduation-cap" class="w-5 h-5" aria-hidden="true"></i>
                </div>
                <div class="min-w-0 group-data-[collapsed=true]/sidebar:hidden">
                    <h1 class="text-base font-bold text-slate-900 tracking-tight">TalentSys</h1>
                    <p class="text-[11px] text-slate-500 font-medium">
                        {{ $currentRole?->portal() ?? __('Portal') }}
                    </p>
                </div>
            </div>
            @if ($isStudent)
                <button type="button" @click="toggleStudentSidebar()" aria-controls="student-sidebar-navigation student-sidebar-footer"
                    :aria-expanded="!studentSidebarCollapsed"
                    :aria-label="studentSidebarCollapsed ? @js(__('Expand sidebar')) : @js(__('Collapse sidebar'))"
                    :title="studentSidebarCollapsed ? @js(__('Expand sidebar')) : @js(__('Collapse sidebar'))"
                    class="hidden h-10 w-10 shrink-0 items-center justify-center rounded-lg text-slate-600 hover:bg-violet-50 hover:text-violet-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-violet-600 lg:flex">
                    <span x-show="studentSidebarCollapsed" x-cloak>
                        <i data-lucide="panel-left-open" class="h-5 w-5" aria-hidden="true"></i>
                    </span>
                    <span x-show="!studentSidebarCollapsed" x-cloak>
                        <i data-lucide="panel-left-close" class="h-5 w-5" aria-hidden="true"></i>
                    </span>
                </button>
            @endif
            <!-- Close button on mobile -->
            <button @click="sidebarOpen = false" class="lg:hidden p-1.5 text-slate-400 hover:text-slate-600 rounded-lg hover:bg-slate-100">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <!-- NAVIGATION LINKS -->
        <nav class="flex-1 px-3 py-4 space-y-1 overflow-y-auto"
            @if ($isStudent) id="student-sidebar-navigation" aria-label="{{ __('Student navigation') }}" @endif>
            @if($currentRole === \App\Enums\UserRole::Coordinator)
                <x-nav-link-talentsys href="{{ route('coordinator.dashboard') }}" active="{{ request()->routeIs('coordinator.dashboard') }}" icon="layout-dashboard" label="{{ __('Dashboard') }}" />
                <x-nav-link-talentsys href="{{ route('coordinator.approvals') }}" active="{{ $coordinatorApprovalsActive }}" icon="check-circle" label="{{ __('Approvals') }}" />
                <x-nav-link-talentsys href="{{ route('coordinator.students') }}" active="{{ request()->routeIs('coordinator.students*') }}" icon="users" label="{{ __('Students') }}" />
                <x-nav-link-talentsys href="{{ route('coordinator.users.index') }}" active="{{ request()->routeIs('coordinator.users*') }}" icon="user-cog" label="{{ __('Users') }}" />
                <x-nav-link-talentsys href="{{ route('coordinator.categories') }}" active="{{ request()->routeIs('coordinator.categories') }}" icon="folder-tree" label="{{ __('Categories') }}" />
                <x-nav-link-talentsys href="{{ route('coordinator.awards.index') }}" active="{{ request()->routeIs('coordinator.awards*') }}" icon="award" label="{{ __('Awards') }}" />
                <x-nav-link-talentsys href="{{ route('coordinator.reports') }}" active="{{ request()->routeIs('coordinator.reports') }}" icon="bar-chart-3" label="{{ __('Reports') }}" />
                <x-nav-link-talentsys href="{{ route('coordinator.announcements.index') }}" active="{{ request()->routeIs('coordinator.announcements*') }}" icon="megaphone" label="{{ __('Announcements') }}" />
                <x-nav-link-talentsys href="{{ route('coordinator.settings') }}" active="{{ request()->routeIs('coordinator.settings') }}" icon="settings" label="{{ __('Account Settings') }}" />
            @elseif($currentRole === \App\Enums\UserRole::Lecturer)
                <x-nav-link-talentsys href="{{ route('lecturer.dashboard') }}" active="{{ request()->routeIs('lecturer.dashboard') }}" icon="layout-dashboard" label="{{ __('Dashboard') }}" />
                <x-nav-link-talentsys href="{{ route('lecturer.verifications.index') }}" active="{{ request()->routeIs('lecturer.verifications.index') }}" icon="clipboard-check" label="{{ __('Participations') }}" />
                <x-nav-link-talentsys href="{{ route('lecturer.achievement-verifications.index') }}" active="{{ request()->routeIs('lecturer.achievement-verifications*') }}" icon="trophy" label="{{ __('Achievements') }}" />
                <x-nav-link-talentsys href="{{ route('lecturer.verifications.history') }}" active="{{ request()->routeIs('lecturer.verifications.history') || request()->routeIs('lecturer.achievement-verifications.history') }}" icon="history" label="{{ __('History') }}" />
            @elseif($currentRole === \App\Enums\UserRole::ItcAdmin)
                <x-nav-link-talentsys href="{{ route('itc.dashboard') }}" active="{{ request()->routeIs('itc.dashboard') }}" icon="layout-dashboard" label="{{ __('Dashboard') }}" />
                <x-nav-link-talentsys href="{{ route('itc.activities.index') }}" active="{{ request()->routeIs('itc.activities*') }}" icon="calendar" label="{{ __('Activities') }}" />
                <x-nav-link-talentsys href="{{ route('itc.clusters.index') }}" active="{{ request()->routeIs('itc.clusters*') }}" icon="layers" label="{{ __('Clusters') }}" />
                <x-nav-link-talentsys href="{{ route('itc.talent-search') }}" active="{{ request()->routeIs('itc.talent-search') }}" icon="search" label="{{ __('Talent Search') }}" />
            @else
                <x-nav-link-talentsys href="{{ route('student.dashboard') }}" :active="$studentDashboardActive" icon="layout-dashboard" label="{{ __('Dashboard') }}" :collapsible="true" />
                <x-nav-link-talentsys href="{{ route('student.participations.index') }}" :active="$studentParticipationsActive" icon="clipboard-list" label="{{ __('My Participations') }}" :collapsible="true" />
                <x-nav-link-talentsys href="{{ route('achievements.index') }}" active="{{ request()->routeIs('achievements.*') }}" icon="trophy" label="{{ __('My Achievements') }}" :collapsible="true" />
                <x-nav-link-talentsys href="{{ route('leaderboard') }}" active="{{ request()->routeIs('leaderboard') }}" icon="medal" label="{{ __('Leaderboard') }}" :collapsible="true" />
            @endif
        </nav>

        <!-- USER FOOTER -->
        <div class="p-4 border-t border-slate-100 pb-safe"
            @if ($isStudent) id="student-sidebar-footer" x-show="!desktop || !studentSidebarCollapsed" x-cloak @endif>
            <div class="flex items-center gap-3 mb-3">
                <x-profile-avatar :name="$currentUser?->name" :photo-url="$profilePhotoUrl" class="h-9 w-9 rounded-full text-sm shadow" />
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-semibold text-slate-800 truncate">{{ $currentUser?->name }}</p>
                    <p class="text-xs text-slate-400 truncate">{{ $currentRole?->label() ?? __('User') }}</p>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                    class="w-full flex items-center justify-center gap-2 px-3 py-2 text-xs font-semibold text-red-600 rounded-lg bg-red-50 hover:bg-red-100 transition active:scale-95">
                    <i data-lucide="log-out" class="w-3.5 h-3.5"></i>
                    <span>{{ __('Log Out') }}</span>
                </button>
            </form>
        </div>

    </aside>

    <!-- MAIN VIEWPORT WRAPPER -->
    <div class="flex-1 flex flex-col min-h-screen min-w-0 lg:ml-0">

        <!-- TOPBAR -->
        <header class="sticky top-0 z-30 h-16 bg-white/90 backdrop-blur-md border-b border-slate-200/80 flex items-center justify-between px-4 sm:px-6 pt-safe">
            <div class="flex items-center gap-3">
                <!-- Hamburger drawer button on mobile -->
                <button @click="sidebarOpen = !sidebarOpen"
                    class="p-2 text-slate-600 hover:bg-slate-100 active:bg-slate-200 rounded-xl transition lg:hidden tap-highlight-transparent"
                    aria-label="{{ __('Toggle navigation') }}">
                    <i data-lucide="menu" class="w-5 h-5"></i>
                </button>

                <!-- Brand on Mobile -->
                <div class="flex items-center gap-2 lg:hidden">
                    <div class="w-8 h-8 rounded-lg gradient-primary flex items-center justify-center text-white shadow-sm">
                        <i data-lucide="graduation-cap" class="w-4 h-4"></i>
                    </div>
                    <span @class([
                        'font-bold text-slate-900 text-sm',
                        'max-[399px]:hidden' => in_array($currentRole, [\App\Enums\UserRole::Coordinator, \App\Enums\UserRole::Lecturer], true),
                    ])>TalentSys</span>
                </div>

                <!-- Desktop Page Title -->
                <h1 class="hidden lg:block text-lg font-bold text-slate-800 tracking-tight">
                    @yield('title', __('Dashboard'))
                </h1>
            </div>

            <div class="flex items-center gap-2 sm:gap-4">
                <!-- ROLE SPECIFIC QUICK ACTIONS / NOTIFICATIONS -->
                @if($currentRole === \App\Enums\UserRole::Coordinator)
                <div class="flex items-center gap-1">
                    <a href="{{ route('coordinator.approvals') }}"
                       title="{{ __('Achievement approvals') }}"
                       class="relative p-2 text-slate-600 hover:bg-slate-100 rounded-xl transition">
                        <i data-lucide="award" class="w-5 h-5"></i>
                        @if($coordinatorAchPending > 0)
                        <span class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 bg-red-500 text-white text-[10px] font-bold rounded-full flex items-center justify-center shadow-sm">
                            {{ $coordinatorAchPending }}
                        </span>
                        @endif
                    </a>
                    <a href="{{ route('coordinator.participation-approvals.index') }}"
                       title="{{ __('Participation approvals') }}"
                       class="relative p-2 text-slate-600 hover:bg-slate-100 rounded-xl transition">
                        <i data-lucide="clipboard-check" class="w-5 h-5"></i>
                        @if($coordinatorPartPending > 0)
                        <span class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 bg-amber-500 text-white text-[10px] font-bold rounded-full flex items-center justify-center shadow-sm">
                            {{ $coordinatorPartPending }}
                        </span>
                        @endif
                    </a>
                </div>
                @elseif($currentRole === \App\Enums\UserRole::Student && Route::has('student.notifications.index'))
                <a href="{{ route('student.notifications.index') }}"
                   class="relative p-2 text-slate-600 hover:bg-slate-100 rounded-xl transition tap-highlight-transparent"
                   title="{{ __('Notifications') }}">
                    <i data-lucide="bell" class="w-5 h-5"></i>
                    @if($unreadNotifications > 0)
                    <span class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 bg-red-500 text-white text-[10px] font-bold rounded-full flex items-center justify-center shadow-sm animate-pulse">
                        {{ $unreadNotifications }}
                    </span>
                    @endif
                </a>
                @elseif($currentRole === \App\Enums\UserRole::Lecturer)
                <div class="flex items-center gap-1">
                    <a href="{{ route('lecturer.verifications.index') }}"
                       title="{{ __('Pending participations') }}"
                       class="relative p-2 text-slate-600 hover:bg-slate-100 rounded-xl transition">
                        <i data-lucide="clipboard-check" class="w-5 h-5"></i>
                        @if($lecturerPartPending > 0)
                        <span class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 bg-red-500 text-white text-[10px] font-bold rounded-full flex items-center justify-center shadow-sm">
                            {{ $lecturerPartPending }}
                        </span>
                        @endif
                    </a>
                    <a href="{{ route('lecturer.achievement-verifications.index') }}"
                       title="{{ __('Pending achievement verifications') }}"
                       class="relative p-2 text-slate-600 hover:bg-slate-100 rounded-xl transition">
                        <i data-lucide="trophy" class="w-5 h-5"></i>
                        @if($lecturerAchPending > 0)
                        <span class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 bg-amber-500 text-white text-[10px] font-bold rounded-full flex items-center justify-center shadow-sm">
                            {{ $lecturerAchPending }}
                        </span>
                        @endif
                    </a>
                </div>
                @endif

                <x-language-switch />

                <!-- USER AVATAR & DROPDOWN -->
                <div class="relative" @click.outside="profileOpen = false">
                    <button type="button" @click="profileOpen = !profileOpen" :aria-expanded="profileOpen"
                        aria-label="{{ __('Profile menu') }}"
                        class="flex h-9 w-9 rounded-full shadow transition hover:opacity-90 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-violet-600 tap-highlight-transparent">
                        <x-profile-avatar :name="$currentUser?->name" :photo-url="$profilePhotoUrl" class="h-full w-full rounded-full text-xs" />
                    </button>

                    <div x-show="profileOpen"
                         x-cloak
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="transform opacity-0 scale-95"
                         x-transition:enter-end="transform opacity-100 scale-100"
                         x-transition:leave="transition ease-in duration-100"
                         x-transition:leave-start="transform opacity-100 scale-100"
                         x-transition:leave-end="transform opacity-0 scale-95"
                         class="absolute right-0 mt-2 w-56 bg-white rounded-2xl shadow-xl border border-slate-200 py-2 z-50">
                        <div class="px-4 py-3 border-b border-slate-100">
                            <p class="text-sm font-semibold text-slate-800 truncate">{{ $currentUser?->name }}</p>
                            <p class="text-xs text-slate-400 truncate">{{ $currentUser?->email }}</p>
                            <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-violet-100 text-violet-700">
                                {{ $currentRole?->label() }}
                            </span>
                        </div>

                        @if($currentRole === \App\Enums\UserRole::Student)
                        <a href="{{ route('profile') }}"
                            class="flex items-center gap-3 px-4 py-2.5 text-sm text-slate-600 hover:bg-slate-50 hover:text-slate-900 transition">
                            <i data-lucide="user" class="w-4 h-4"></i> {{ __('My Profile') }}
                        </a>
                        <a href="{{ route('history') }}"
                            class="flex items-center gap-3 px-4 py-2.5 text-sm text-slate-600 hover:bg-slate-50 hover:text-slate-900 transition">
                            <i data-lucide="history" class="w-4 h-4"></i> {{ __('History') }}
                        </a>
                        @elseif($currentRole === \App\Enums\UserRole::Coordinator)
                        <a href="{{ route('coordinator.settings') }}"
                            class="flex items-center gap-3 px-4 py-2.5 text-sm text-slate-600 hover:bg-slate-50 hover:text-slate-900 transition">
                            <i data-lucide="settings" class="w-4 h-4"></i> {{ __('Account Settings') }}
                        </a>
                        @endif

                        <div class="border-t border-slate-100 mt-1 pt-1">
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit"
                                    class="w-full flex items-center gap-3 px-4 py-2 text-sm text-red-600 hover:bg-red-50 transition">
                                    <i data-lucide="log-out" class="w-4 h-4"></i> {{ __('Logout') }}
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <!-- PWA INSTALL FLOATING BANNER (MOBILE) -->
        <div x-show="showInstallBanner"
             x-cloak
             x-transition:enter="transition ease-out duration-300 transform"
             x-transition:enter-start="-translate-y-4 opacity-0"
             x-transition:enter-end="translate-y-0 opacity-100"
             x-transition:leave="transition ease-in duration-200 transform"
             x-transition:leave-start="translate-y-0 opacity-100"
             x-transition:leave-end="-translate-y-4 opacity-0"
             class="lg:hidden mx-3 mt-3 p-3.5 bg-gradient-to-r from-violet-600 to-indigo-600 text-white rounded-2xl shadow-lg flex items-center justify-between gap-3 z-30">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-10 h-10 rounded-xl bg-white/20 backdrop-blur-md flex items-center justify-center shrink-0">
                    <i data-lucide="smartphone" class="w-5 h-5 text-white"></i>
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-bold truncate">{{ __('Install TalentSys App') }}</p>
                    <p class="text-[11px] text-white/80 truncate">{{ __('Add to Home Screen for quick mobile access') }}</p>
                </div>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <button @click="installPwa()" class="px-3 py-1.5 rounded-lg bg-white text-violet-700 text-xs font-bold shadow hover:bg-slate-100 active:scale-95 transition">
                    {{ __('Install') }}
                </button>
                <button @click="dismissInstall()" class="p-1 text-white/70 hover:text-white" aria-label="{{ __('Dismiss banner') }}">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
        </div>

        <!-- PAGE CONTENT CONTAINER -->
        <main class="flex-1 p-3.5 sm:p-6 pb-28 lg:pb-8 max-w-full {{ request()->routeIs('student.dashboard') ? 'overflow-x-clip xl:pr-0' : 'overflow-x-hidden' }}">
            @if(session('success'))
                <div class="mb-4 flex items-center gap-2 px-4 py-3 bg-emerald-50 border border-emerald-200 text-emerald-700 rounded-xl text-sm shadow-sm">
                    <i data-lucide="check-circle" class="w-4 h-4 shrink-0"></i>
                    <span>{{ __(session('success')) }}</span>
                </div>
            @endif
            @if(session('error'))
                <div class="mb-4 flex items-center gap-2 px-4 py-3 bg-red-50 border border-red-200 text-red-600 rounded-xl text-sm shadow-sm">
                    <i data-lucide="alert-circle" class="w-4 h-4 shrink-0"></i>
                    <span>{{ __(session('error')) }}</span>
                </div>
            @endif

            @yield('content')
        </main>

        <!-- DESKTOP FOOTER -->
        <footer class="hidden lg:block px-6 py-4 border-t border-slate-200 text-center text-xs text-slate-400">
            &copy; {{ date('Y') }} TalentSys — FSKTM Universiti Tun Hussein Onn Malaysia (UTHM).
        </footer>

    </div>

    <!-- ============================================================== -->
    <!-- MOBILE PWA BOTTOM NAVIGATION BAR (FIXED BOTTOM FOR PHONES)     -->
    <!-- ============================================================== -->
    <nav class="fixed bottom-0 inset-x-0 z-40 bg-white/95 backdrop-blur-lg border-t border-slate-200/90 shadow-[0_-4px_25px_rgba(0,0,0,0.06)] lg:hidden bottom-nav-safe">
        @php($mobileDashboardLabel = app()->isLocale('ms') ? __('Home') : __('Dashboard'))
        <div class="flex items-center justify-around max-w-lg mx-auto">
            @if($currentRole === \App\Enums\UserRole::Coordinator)
                <x-mobile-nav-item href="{{ route('coordinator.dashboard') }}" active="{{ request()->routeIs('coordinator.dashboard') }}" icon="layout-dashboard" :label="$mobileDashboardLabel" />
                <x-mobile-nav-item href="{{ route('coordinator.approvals') }}" active="{{ $coordinatorApprovalsActive }}" icon="check-circle" label="{{ __('Approvals') }}" :badge="$coordinatorAchPending + $coordinatorPartPending" />
                <x-mobile-nav-item href="{{ route('coordinator.students') }}" active="{{ request()->routeIs('coordinator.students*') }}" icon="users" label="{{ __('Students') }}" />
                <x-mobile-nav-item href="{{ route('coordinator.awards.index') }}" active="{{ request()->routeIs('coordinator.awards*') }}" icon="award" label="{{ __('Awards') }}" />
                <button @click="mobileMoreOpen = true"
                    class="relative flex flex-col items-center justify-center flex-1 py-1.5 px-1 min-h-[54px] tap-highlight-transparent text-slate-500 hover:text-slate-700 active:scale-95">
                    <i data-lucide="grid" class="w-5 h-5 stroke-[1.8]"></i>
                    <span class="text-[10px] mt-0.5 tracking-tight font-normal text-slate-500">{{ __('More') }}</span>
                </button>
            @elseif($currentRole === \App\Enums\UserRole::Lecturer)
                <x-mobile-nav-item href="{{ route('lecturer.dashboard') }}" active="{{ request()->routeIs('lecturer.dashboard') }}" icon="layout-dashboard" :label="$mobileDashboardLabel" />
                <x-mobile-nav-item href="{{ route('lecturer.verifications.index') }}" active="{{ request()->routeIs('lecturer.verifications.index') }}" icon="clipboard-check" label="{{ __('Participate') }}" :badge="$lecturerPartPending" />
                <x-mobile-nav-item href="{{ route('lecturer.achievement-verifications.index') }}" active="{{ request()->routeIs('lecturer.achievement-verifications*') }}" icon="trophy" label="{{ __('Achievements') }}" :badge="$lecturerAchPending" />
                <x-mobile-nav-item href="{{ route('lecturer.verifications.history') }}" active="{{ request()->routeIs('lecturer.verifications.history') || request()->routeIs('lecturer.achievement-verifications.history') }}" icon="history" label="{{ __('History') }}" />
                <button @click="mobileMoreOpen = true"
                    class="relative flex flex-col items-center justify-center flex-1 py-1.5 px-1 min-h-[54px] tap-highlight-transparent text-slate-500 hover:text-slate-700 active:scale-95">
                    <i data-lucide="grid" class="w-5 h-5 stroke-[1.8]"></i>
                    <span class="text-[10px] mt-0.5 tracking-tight font-normal text-slate-500">{{ __('More') }}</span>
                </button>
            @elseif($currentRole === \App\Enums\UserRole::ItcAdmin)
                <x-mobile-nav-item href="{{ route('itc.dashboard') }}" active="{{ request()->routeIs('itc.dashboard') }}" icon="layout-dashboard" :label="$mobileDashboardLabel" />
                <x-mobile-nav-item href="{{ route('itc.activities.index') }}" active="{{ request()->routeIs('itc.activities*') }}" icon="calendar" label="{{ __('Activities') }}" />
                <x-mobile-nav-item href="{{ route('itc.clusters.index') }}" active="{{ request()->routeIs('itc.clusters*') }}" icon="layers" label="{{ __('Clusters') }}" />
                <x-mobile-nav-item href="{{ route('itc.talent-search') }}" active="{{ request()->routeIs('itc.talent-search') }}" icon="search" label="{{ __('Search') }}" />
                <button @click="mobileMoreOpen = true"
                    class="relative flex flex-col items-center justify-center flex-1 py-1.5 px-1 min-h-[54px] tap-highlight-transparent text-slate-500 hover:text-slate-700 active:scale-95">
                    <i data-lucide="grid" class="w-5 h-5 stroke-[1.8]"></i>
                    <span class="text-[10px] mt-0.5 tracking-tight font-normal text-slate-500">{{ __('More') }}</span>
                </button>
            @else
                <!-- STUDENT TABS -->
                <x-mobile-nav-item href="{{ route('student.dashboard') }}" :active="$studentDashboardActive" icon="layout-dashboard" label="{{ __('Home') }}" />
                <x-mobile-nav-item href="{{ route('student.participations.index') }}" :active="$studentParticipationsActive" icon="clipboard-list" label="{{ __('Joined') }}" aria-label="{{ __('My Participations') }}" />
                <x-mobile-nav-item href="{{ route('achievements.index') }}" active="{{ request()->routeIs('achievements.*') }}" icon="trophy" label="{{ __('Talents') }}" />
                <x-mobile-nav-item href="{{ route('leaderboard') }}" active="{{ request()->routeIs('leaderboard') }}" icon="medal" label="{{ __('Rank') }}" />
                <button @click="mobileMoreOpen = true"
                    class="relative flex flex-col items-center justify-center flex-1 py-1.5 px-1 min-h-[54px] tap-highlight-transparent text-slate-500 hover:text-slate-700 active:scale-95">
                    <i data-lucide="grid" class="w-5 h-5 stroke-[1.8]"></i>
                    <span class="text-[10px] mt-0.5 tracking-tight font-normal text-slate-500">{{ __('More') }}</span>
                    @if($unreadNotifications > 0)
                        <span class="absolute top-1 right-2 w-2 h-2 rounded-full bg-red-500"></span>
                    @endif
                </button>
            @endif
        </div>
    </nav>

    <!-- ============================================================== -->
    <!-- MOBILE "MORE" SLIDE-UP BOTTOM SHEET MODAL                       -->
    <!-- ============================================================== -->
    <div x-show="mobileMoreOpen"
         x-cloak
         class="fixed inset-0 z-50 lg:hidden flex flex-col justify-end"
         role="dialog"
         aria-modal="true">

        <!-- Backdrop -->
        <div x-show="mobileMoreOpen"
             x-transition:enter="transition-opacity ease-linear duration-300"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition-opacity ease-linear duration-200"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             @click="mobileMoreOpen = false"
             class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm"></div>

        <!-- Sheet Panel -->
        <div x-show="mobileMoreOpen"
             x-transition:enter="transition ease-out duration-300 transform"
             x-transition:enter-start="translate-y-full"
             x-transition:enter-end="translate-y-0"
             x-transition:leave="transition ease-in duration-200 transform"
             x-transition:leave-start="translate-y-0"
             x-transition:leave-end="translate-y-full"
             class="relative bg-white rounded-t-3xl shadow-2xl max-h-[85vh] flex flex-col overflow-hidden pb-safe">

            <!-- Sheet Drag Handle -->
            <div class="pt-3 pb-2 flex justify-center cursor-pointer" @click="mobileMoreOpen = false">
                <div class="w-12 h-1.5 rounded-full bg-slate-300"></div>
            </div>

            <!-- Profile Overview Header -->
            <div class="px-5 py-3 border-b border-slate-100 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <x-profile-avatar :name="$currentUser?->name" :photo-url="$profilePhotoUrl" class="h-11 w-11 rounded-2xl shadow-md" />
                    <div>
                        <p class="font-bold text-slate-800 text-sm leading-tight">{{ $currentUser?->name }}</p>
                        <p class="text-xs text-slate-400">{{ $currentUser?->email }}</p>
                        <span class="inline-block mt-0.5 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-violet-100 text-violet-700">
                            {{ $currentRole?->portal() }}
                        </span>
                    </div>
                </div>
                <button @click="mobileMoreOpen = false" class="p-2 text-slate-400 hover:text-slate-600 rounded-full hover:bg-slate-100">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <!-- Sheet Menu Options List -->
            <div class="p-4 space-y-1 overflow-y-auto max-h-[60vh]">
                @if($currentRole === \App\Enums\UserRole::Coordinator)
                    <x-mobile-sheet-link href="{{ route('coordinator.categories') }}" icon="folder-tree" label="{{ __('Categories') }}" />
                    <x-mobile-sheet-link href="{{ route('coordinator.users.index') }}" icon="user-cog" label="{{ __('User Management') }}" />
                    <x-mobile-sheet-link href="{{ route('coordinator.reports') }}" icon="bar-chart-3" label="{{ __('Reports & Exports') }}" />
                    <x-mobile-sheet-link href="{{ route('coordinator.announcements.index') }}" icon="megaphone" label="{{ __('Announcements') }}" />
                    <x-mobile-sheet-link href="{{ route('coordinator.participation-approvals.index') }}" icon="clipboard-check" label="{{ __('Participation Approvals') }}" :badge="$coordinatorPartPending" badgeColor="bg-amber-100 text-amber-700" />
                    <x-mobile-sheet-link href="{{ route('coordinator.settings') }}" icon="settings" label="{{ __('Account Settings') }}" />
                @elseif($currentRole === \App\Enums\UserRole::Student)
                    <x-mobile-sheet-link href="{{ route('profile') }}" icon="user" label="{{ __('My Profile') }}" />
                    <x-mobile-sheet-link href="{{ route('history') }}" icon="history" label="{{ __('Activity History') }}" />
                    <x-mobile-sheet-link href="{{ route('student.notifications.index') }}" icon="bell" label="{{ __('Notifications') }}" :badge="$unreadNotifications" badgeColor="bg-red-500 text-white" />
                @elseif($currentRole === \App\Enums\UserRole::Lecturer)
                    <x-mobile-sheet-link href="{{ route('leaderboard') }}" icon="medal" label="{{ __('Global Leaderboard') }}" />
                @endif

                <!-- PWA Install Action -->
                <button x-show="pwaInstallPrompt"
                        @click="installPwa(); mobileMoreOpen = false"
                        type="button"
                        class="w-full flex items-center justify-between px-4 py-3 rounded-xl bg-violet-50 text-violet-700 font-semibold transition active:scale-[0.99] text-left">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-lg bg-violet-600 text-white flex items-center justify-center shadow-sm">
                            <i data-lucide="download" class="w-4 h-4"></i>
                        </div>
                        <span class="text-sm">{{ __('Install PWA Application') }}</span>
                    </div>
                    <span class="px-2 py-0.5 rounded-full text-xs bg-violet-200 text-violet-800 font-bold">{{ __('App') }}</span>
                </button>

                <!-- Logout Action -->
                <div class="pt-3 mt-2 border-t border-slate-100">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                            class="w-full flex items-center justify-center gap-2 px-4 py-3 bg-red-50 hover:bg-red-100 text-red-600 font-semibold rounded-xl text-sm transition active:scale-95">
                            <i data-lucide="log-out" class="w-4 h-4"></i> {{ __('Log Out') }}
                        </button>
                    </form>
                </div>
            </div>

        </div>
    </div>

</div>

<!-- PWA Service Worker Registration -->
<script>
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register('/sw.js')
                .then((reg) => {
                    console.log('[TalentSys PWA] Service Worker registered:', reg.scope);
                })
                .catch((err) => {
                    console.warn('[TalentSys PWA] SW registration failed:', err);
                });
        });
    }
</script>

<style>
    [x-cloak] { display: none !important; }
</style>

</body>
</html>
