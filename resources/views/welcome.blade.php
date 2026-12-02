<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>TalentSys — FSKTM Student Talent Management System | UTHM</title>
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <meta name="theme-color" content="#4f46e5">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="TalentSys">
    <link rel="apple-touch-icon" href="{{ asset('icons/apple-touch-icon.png') }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('icons/icon.svg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('/sw.js').catch(() => {});
            });
        }
    </script>
    <style>
        [x-cloak] { display: none !important; }
        section[id], #features { scroll-margin-top: 6rem; }
        @media (prefers-reduced-motion: reduce) {
            html { scroll-behavior: auto; }
        }
    </style>
</head>
<body class="font-sans antialiased text-slate-800 bg-slate-50 selection:bg-violet-600 selection:text-white">

{{-- ======================== TOP ANNOUNCEMENT BAR ======================== --}}
<div class="bg-violet-50 text-violet-800 text-[11px] sm:text-xs py-2 px-4 border-b border-violet-100">
    <div class="max-w-7xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-1.5 font-medium">
        <div class="flex items-center gap-2">
            <span class="px-2 py-0.5 rounded-full bg-white text-violet-700 border border-violet-200 font-bold uppercase tracking-wider text-[10px]">UTHM Official</span>
            <span>Faculty of Computer Science & Information Technology (FSKTM)</span>
        </div>
        <div class="flex items-center gap-4 text-slate-500 text-[11px]">
            <span>Parit Raja, Batu Pahat, Johor</span>
            <span class="hidden md:inline">·</span>
            <a href="mailto:fsktm@uthm.edu.my" class="hover:text-violet-700 transition">fsktm@uthm.edu.my</a>
        </div>
    </div>
</div>

{{-- ======================== NAVBAR ======================== --}}
<header x-data="{ open: false }" @keydown.escape.window="open = false" class="sticky top-0 z-50 border-b border-slate-200 bg-white py-3.5 shadow-sm">
    <nav class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between">
            <!-- Brand & University Logo -->
            <a href="{{ url('/') }}" class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl gradient-primary flex items-center justify-center text-white shadow-md shadow-indigo-500/20">
                    <i data-lucide="graduation-cap" class="w-5 h-5"></i>
                </div>
                <div>
                    <span class="text-base font-bold text-slate-900 tracking-tight">TalentSys</span>
                    <p class="text-[11px] text-slate-500 font-medium">FSKTM · UTHM</p>
                </div>
            </a>

            <!-- Desktop Navigation Links -->
            <div class="hidden lg:flex items-center gap-7 text-xs sm:text-sm font-semibold text-slate-600">
                <a href="#about" class="hover:text-violet-600 transition">About FSKTM</a>
                <a href="#programmes" class="hover:text-violet-600 transition">Programmes</a>
                <a href="#features" class="hover:text-violet-600 transition">Features</a>
                <a href="#workflow" class="hover:text-violet-600 transition">Verification Workflow</a>
                <a href="#portals" class="hover:text-violet-600 transition">Portals</a>
            </div>

            <!-- Auth CTAs -->
            <div class="hidden md:flex items-center gap-2.5">
                <a href="{{ route('login') }}" class="px-4 py-2 text-xs sm:text-sm font-bold text-slate-700 hover:text-violet-600 hover:bg-slate-100 rounded-xl transition">
                    Log In
                </a>
                <a href="{{ route('register') }}" class="px-4 py-2 text-xs sm:text-sm font-bold text-white gradient-primary hover:opacity-90 rounded-lg shadow-sm transition">
                    Student Register
                </a>
            </div>

            <!-- Mobile Menu Toggle Button -->
            <button type="button" @click="open = !open" :aria-expanded="open" aria-controls="landing-mobile-menu" class="lg:hidden p-2 rounded-xl text-slate-700 hover:bg-slate-100 transition" aria-label="Toggle menu">
                <i data-lucide="menu" class="w-6 h-6"></i>
            </button>
        </div>

        <!-- Mobile Drawer -->
        <div id="landing-mobile-menu" x-show="open" x-cloak x-transition.opacity class="lg:hidden pt-4 pb-2 border-t border-slate-100 mt-3">
            <div class="flex flex-col gap-2 font-medium text-sm text-slate-700">
                <a href="#about" @click="open = false" class="px-3 py-2 rounded-lg hover:bg-slate-100">About FSKTM</a>
                <a href="#programmes" @click="open = false" class="px-3 py-2 rounded-lg hover:bg-slate-100">Degree Programmes</a>
                <a href="#features" @click="open = false" class="px-3 py-2 rounded-lg hover:bg-slate-100">Features</a>
                <a href="#workflow" @click="open = false" class="px-3 py-2 rounded-lg hover:bg-slate-100">Two-Stage Verification</a>
                <a href="#portals" @click="open = false" class="px-3 py-2 rounded-lg hover:bg-slate-100">System Portals</a>
                <div class="flex gap-2 pt-3 border-t border-slate-100">
                    <a href="{{ route('login') }}" class="flex-1 text-center py-2.5 rounded-xl border border-slate-200 font-semibold text-slate-700">Log In</a>
                    <a href="{{ route('register') }}" class="flex-1 text-center py-2.5 rounded-xl bg-violet-600 font-semibold text-white shadow-sm">Register</a>
                </div>
            </div>
        </div>
    </nav>
</header>

<main>
{{-- ======================== HERO SECTION ======================== --}}
<section class="bg-slate-50 text-slate-800 pt-10 sm:pt-16 pb-10 sm:pb-16 px-4 relative overflow-hidden">
    <div class="max-w-7xl mx-auto">
        <div class="grid lg:grid-cols-12 gap-10 lg:gap-12 items-center">

            <!-- Left Column: Copy & Actions -->
            <div class="lg:col-span-7 space-y-6 text-center lg:text-left">
                <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-violet-50 border border-violet-100 text-violet-700 text-xs font-semibold">
                    <span class="w-2 h-2 rounded-full bg-violet-500"></span>
                    <span>Official FSKTM Student Talent Management Platform</span>
                </div>

                <h1 class="text-3xl sm:text-4xl lg:text-5xl font-bold tracking-tight leading-[1.15]">
                    Empowering Student Talent at <span class="text-violet-600">FSKTM UTHM</span>
                </h1>

                <p class="text-sm sm:text-base text-slate-500 max-w-2xl mx-auto lg:mx-0 font-normal leading-relaxed">
                    A centralized faculty platform to record academic and co-curricular achievements, verify proof through our two-stage approval workflow, compute merit rankings, and connect top students to university competitions.
                </p>

                <!-- Action Buttons -->
                <div class="flex flex-col sm:flex-row items-center justify-center lg:justify-start gap-3.5 pt-2">
                    <a href="{{ route('register') }}" class="w-full sm:w-auto px-7 py-3.5 rounded-xl font-semibold text-white gradient-primary hover:opacity-90 shadow-sm transition flex items-center justify-center gap-2">
                        <span>Get Started as Student</span>
                        <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </a>
                    <a href="{{ route('leaderboard') }}" class="w-full sm:w-auto px-6 py-3.5 rounded-xl font-semibold text-slate-700 bg-white hover:bg-slate-50 border border-slate-200 shadow-sm transition flex items-center justify-center gap-2">
                        <i data-lucide="trophy" class="w-4 h-4 text-amber-400"></i>
                        <span>Explore Leaderboard</span>
                    </a>
                </div>

                <!-- Proof Badges -->
                <div class="grid grid-cols-3 gap-3 pt-4 border-t border-slate-200 max-w-lg mx-auto lg:mx-0 text-center lg:text-left">
                    <div>
                        <p class="text-xl sm:text-2xl font-bold text-slate-800">2-Stage</p>
                        <p class="text-[11px] text-slate-500 font-medium">Lecturer & Coordinator Verification</p>
                    </div>
                    <div>
                        <p class="text-xl sm:text-2xl font-bold text-slate-800">5 Degrees</p>
                        <p class="text-[11px] text-slate-500 font-medium">Computing & IT Specializations</p>
                    </div>
                    <div>
                        <p class="text-xl sm:text-2xl font-bold text-slate-800">100%</p>
                        <p class="text-[11px] text-slate-500 font-medium">Auditable Proof Portfolio</p>
                    </div>
                </div>
            </div>

            <!-- Right Column: FSKTM Campus Showcase Card -->
            <div class="lg:col-span-5 relative">
                <div class="relative mx-auto max-w-md lg:max-w-none">
                    <!-- Glow Behind -->
                    <div class="absolute -inset-1 rounded-3xl bg-violet-100 opacity-40 blur-2xl"></div>

                    <!-- Main Image Frame -->
                    <div class="relative rounded-xl overflow-hidden shadow-sm border border-slate-200 bg-white group">
                        <img src="{{ asset('images/fsktm_campus.png') }}"
                             alt="Faculty of Computer Science and Information Technology (FSKTM), UTHM"
                             class="w-full h-[320px] sm:h-[400px] object-cover object-top group-hover:scale-105 transition duration-700">
                        <div class="absolute inset-0 bg-gradient-to-t from-slate-900/20 to-transparent"></div>

                        <!-- Bottom Tag -->
                        <div class="absolute bottom-4 inset-x-4 p-4 rounded-xl bg-white border border-slate-200 text-slate-800 shadow-sm">
                            <div class="flex items-center justify-between gap-2">
                                <div>
                                    <p class="text-xs font-bold uppercase tracking-wider text-violet-600">UTHM Main Campus</p>
                                    <h3 class="text-sm sm:text-base font-bold">Fakulti Sains Komputer & Teknologi Maklumat</h3>
                                    <p class="text-[11px] text-slate-500">Parit Raja, Batu Pahat, Johor</p>
                                </div>
                                <span class="w-9 h-9 rounded-xl bg-violet-50 flex items-center justify-center text-violet-600 flex-shrink-0">
                                    <i data-lucide="shield-check" class="w-5 h-5"></i>
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Floating Badge 1: Top Podium -->
                    <div class="absolute -top-4 -left-4 sm:-left-6 p-3 rounded-xl bg-white text-slate-900 shadow-sm border border-slate-200 flex items-center gap-3 hidden sm:flex">
                        <div class="w-10 h-10 rounded-xl bg-amber-100 text-amber-600 flex items-center justify-center font-bold">
                            <i data-lucide="medal" class="w-5 h-5"></i>
                        </div>
                        <div>
                            <p class="text-[10px] uppercase font-bold text-slate-500">Faculty Leaderboard</p>
                            <p class="text-xs font-bold text-slate-800">Automated Merit Ranks</p>
                        </div>
                    </div>

                    <!-- Floating Badge 2: Verified System -->
                    <div class="absolute -bottom-4 -right-4 sm:-right-6 p-3 rounded-xl bg-white text-slate-900 shadow-sm border border-slate-200 flex items-center gap-3 hidden sm:flex">
                        <div class="w-10 h-10 rounded-xl bg-emerald-100 text-emerald-600 flex items-center justify-center">
                            <i data-lucide="check-check" class="w-5 h-5"></i>
                        </div>
                        <div>
                            <p class="text-[10px] uppercase font-bold text-slate-400">Authenticity Proof</p>
                            <p class="text-xs font-bold text-slate-800">Lecturer-Verified</p>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>

{{-- ======================== LIVE FACULTY METRICS STRIP ======================== --}}
<section class="max-w-7xl mx-auto px-4 pb-6">
    <div>
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-6">
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-3.5 sm:p-5 flex flex-col sm:flex-row items-start sm:items-center gap-3 sm:gap-4">
                <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl bg-violet-50 text-violet-600 flex items-center justify-center flex-shrink-0">
                    <i data-lucide="users" class="w-6 h-6"></i>
                </div>
                <div>
                    <p class="text-xl sm:text-2xl font-bold text-slate-900">{{ $stats['students'] ?? 0 }}</p>
                    <p class="text-xs font-medium text-slate-500">Active Students</p>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-3.5 sm:p-5 flex flex-col sm:flex-row items-start sm:items-center gap-3 sm:gap-4">
                <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center flex-shrink-0">
                    <i data-lucide="award" class="w-6 h-6"></i>
                </div>
                <div>
                    <p class="text-xl sm:text-2xl font-bold text-slate-900">{{ $stats['achievements'] ?? 0 }}</p>
                    <p class="text-xs font-medium text-slate-500">Verified Achievements</p>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-3.5 sm:p-5 flex flex-col sm:flex-row items-start sm:items-center gap-3 sm:gap-4">
                <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center flex-shrink-0">
                    <i data-lucide="star" class="w-6 h-6"></i>
                </div>
                <div>
                    <p class="text-xl sm:text-2xl font-bold text-slate-900">{{ $stats['points'] ?? 0 }}</p>
                    <p class="text-xs font-medium text-slate-500">Faculty Merits Awarded</p>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-3.5 sm:p-5 flex flex-col sm:flex-row items-start sm:items-center gap-3 sm:gap-4">
                <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl bg-violet-50 text-violet-600 flex items-center justify-center flex-shrink-0">
                    <i data-lucide="calendar" class="w-6 h-6"></i>
                </div>
                <div>
                    <p class="text-xl sm:text-2xl font-bold text-slate-900">{{ $stats['activities'] ?? 0 }}</p>
                    <p class="text-xs font-medium text-slate-500">Co-Curricular Activities</p>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ======================== ABOUT FSKTM SECTION ======================== --}}
<section id="about" class="py-12 sm:py-16 px-4 bg-slate-50">
    <div class="max-w-7xl mx-auto">
        <div class="grid lg:grid-cols-12 gap-12 items-center">

            <!-- Left: Collaboration Photo -->
            <div class="lg:col-span-6 relative order-2 lg:order-1">
                <div class="relative rounded-xl overflow-hidden shadow-xl border border-slate-200 group">
                    <img src="{{ asset('images/fsktm_students.jpg') }}"
                         alt="FSKTM Students Collaborating in Lab"
                         class="w-full h-[360px] sm:h-[420px] object-cover group-hover:scale-105 transition duration-700">
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/80 via-transparent to-transparent"></div>

                    <div class="absolute bottom-4 inset-x-4 text-white p-4">
                        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-violet-600 uppercase tracking-wider">Student Excellence</span>
                        <h4 class="text-base sm:text-lg font-bold mt-1">Innovation & Hackathon Champions</h4>
                        <p class="text-xs text-slate-200">Cultivating industry-ready computing graduates in Parit Raja.</p>
                    </div>
                </div>
            </div>

            <!-- Right: Academic & Institutional Text -->
            <div class="lg:col-span-6 space-y-5 order-1 lg:order-2">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-violet-100 text-violet-800 text-xs font-semibold">
                    <i data-lucide="landmark" class="w-3.5 h-3.5"></i>
                    <span>HEPA FSKTM Initiative</span>
                </div>

                <h2 class="text-2xl sm:text-3xl font-bold text-slate-900 tracking-tight leading-snug">
                    Cultivating Premier Digital Tech Talent at UTHM
                </h2>

                <p class="text-sm sm:text-base text-slate-600 leading-relaxed">
                    The Faculty of Computer Science and Information Technology (FSKTM) at Universiti Tun Hussein Onn Malaysia is committed to developing competent, ethical, and versatile digital professionals.
                </p>

                <p class="text-sm sm:text-base text-slate-600 leading-relaxed">
                    <strong>TalentSys</strong> was initiated by the Student Affairs Unit (HEPA FSKTM) to eradicate fragmented extracurricular records. Every student receives a verified digital talent profile with audited certificates, transparent merit scoring, and faculty-wide leaderboard recognition.
                </p>

                <div id="features" class="grid sm:grid-cols-2 gap-3 pt-2">
                    <div class="flex items-start gap-2.5 p-3 rounded-xl bg-white border border-slate-200">
                        <i data-lucide="check-circle-2" class="w-5 h-5 text-violet-600 flex-shrink-0 mt-0.5"></i>
                        <div>
                            <h4 class="text-xs font-bold text-slate-800">Digital Portfolio</h4>
                            <p class="text-[11px] text-slate-500">Graduation-ready verified talent record.</p>
                        </div>
                    </div>
                    <div class="flex items-start gap-2.5 p-3 rounded-xl bg-white border border-slate-200">
                        <i data-lucide="check-circle-2" class="w-5 h-5 text-indigo-600 flex-shrink-0 mt-0.5"></i>
                        <div>
                            <h4 class="text-xs font-bold text-slate-800">Auto Talent Match</h4>
                            <p class="text-[11px] text-slate-500">Smart invites for national competitions.</p>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>

{{-- ======================== 5 COMPUTING PROGRAMMES ======================== --}}
<section id="programmes" class="py-12 sm:py-16 px-4 bg-white border-y border-slate-200">
    <div class="max-w-7xl mx-auto space-y-12">
        <div class="text-center max-w-3xl mx-auto space-y-3">
            <span class="text-xs font-bold tracking-widest text-violet-600 uppercase">Academic Specializations</span>
            <h2 class="text-2xl sm:text-3xl font-bold text-slate-900 tracking-tight">
                FSKTM Undergraduate Computing Programmes
            </h2>
            <p class="text-sm sm:text-base text-slate-500">
                TalentSys benchmarks achievements across all five Bachelor of Computer Science honours degrees at UTHM.
            </p>
        </div>

        <div class="grid sm:grid-cols-2 lg:grid-cols-5 gap-4">
            <!-- BIS -->
            <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-sm hover:border-violet-300 hover:shadow-md transition duration-300 flex flex-col justify-between group">
                <div>
                    <div class="w-10 h-10 rounded-xl bg-red-100 text-red-600 flex items-center justify-center font-bold text-xs mb-3 group-hover:scale-105 transition">
                        <i data-lucide="shield" class="w-5 h-5"></i>
                    </div>
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-red-50 text-red-700 uppercase">BIS</span>
                    <h3 class="text-sm font-bold text-slate-900 mt-2">Information Security</h3>
                    <p class="text-xs text-slate-500 mt-1 leading-relaxed">Network defense, digital forensics, ethical hacking, and cyber threat management.</p>
                </div>
                <div class="mt-4 pt-3 border-t border-slate-200/60 text-[11px] font-semibold text-slate-600">
                    B.Comp.Sc (Hons)
                </div>
            </div>

            <!-- BIP -->
            <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-sm hover:border-violet-300 hover:shadow-md transition duration-300 flex flex-col justify-between group">
                <div>
                    <div class="w-10 h-10 rounded-xl bg-violet-100 text-violet-600 flex items-center justify-center font-bold text-xs mb-3 group-hover:scale-105 transition">
                        <i data-lucide="code" class="w-5 h-5"></i>
                    </div>
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-violet-50 text-violet-700 uppercase">BIP</span>
                    <h3 class="text-sm font-bold text-slate-900 mt-2">Software Engineering</h3>
                    <p class="text-xs text-slate-500 mt-1 leading-relaxed">Enterprise software architecture, agile full-stack development, and automated testing.</p>
                </div>
                <div class="mt-4 pt-3 border-t border-slate-200/60 text-[11px] font-semibold text-slate-600">
                    B.Comp.Sc (Hons)
                </div>
            </div>

            <!-- BIM -->
            <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-sm hover:border-violet-300 hover:shadow-md transition duration-300 flex flex-col justify-between group">
                <div>
                    <div class="w-10 h-10 rounded-xl bg-violet-100 text-violet-600 flex items-center justify-center font-bold text-xs mb-3 group-hover:scale-105 transition">
                        <i data-lucide="palette" class="w-5 h-5"></i>
                    </div>
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-violet-50 text-violet-700 uppercase">BIM</span>
                    <h3 class="text-sm font-bold text-slate-900 mt-2">Multimedia Computing</h3>
                    <p class="text-xs text-slate-500 mt-1 leading-relaxed">Interactive media, 3D visualization, VR/AR simulation, and digital creative tech.</p>
                </div>
                <div class="mt-4 pt-3 border-t border-slate-200/60 text-[11px] font-semibold text-slate-600">
                    B.Comp.Sc (Hons)
                </div>
            </div>

            <!-- BIW -->
            <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-sm hover:border-violet-300 hover:shadow-md transition duration-300 flex flex-col justify-between group">
                <div>
                    <div class="w-10 h-10 rounded-xl bg-emerald-100 text-emerald-600 flex items-center justify-center font-bold text-xs mb-3 group-hover:scale-105 transition">
                        <i data-lucide="globe" class="w-5 h-5"></i>
                    </div>
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-700 uppercase">BIW</span>
                    <h3 class="text-sm font-bold text-slate-900 mt-2">Web Technology</h3>
                    <p class="text-xs text-slate-500 mt-1 leading-relaxed">Cloud platforms, distributed web APIs, modern frontend engineering, and mobile web.</p>
                </div>
                <div class="mt-4 pt-3 border-t border-slate-200/60 text-[11px] font-semibold text-slate-600">
                    B.Comp.Sc (Hons)
                </div>
            </div>

            <!-- BIT -->
            <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-sm hover:border-violet-300 hover:shadow-md transition duration-300 flex flex-col justify-between group">
                <div>
                    <div class="w-10 h-10 rounded-xl bg-amber-100 text-amber-600 flex items-center justify-center font-bold text-xs mb-3 group-hover:scale-105 transition">
                        <i data-lucide="server" class="w-5 h-5"></i>
                    </div>
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-700 uppercase">BIT</span>
                    <h3 class="text-sm font-bold text-slate-900 mt-2">Information Tech</h3>
                    <p class="text-xs text-slate-500 mt-1 leading-relaxed">Enterprise infrastructure, data warehousing, database administration, and systems IT.</p>
                </div>
                <div class="mt-4 pt-3 border-t border-slate-200/60 text-[11px] font-semibold text-slate-600">
                    B.Inf.Tech (Hons)
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ======================== TWO-STAGE VERIFICATION WORKFLOW ======================== --}}
<section id="workflow" class="py-12 sm:py-16 px-4 bg-white border-y border-slate-200 text-slate-800 relative overflow-hidden">
    <div class="max-w-7xl mx-auto space-y-12">
        <div class="text-center max-w-3xl mx-auto space-y-3">
            <span class="text-xs font-bold tracking-widest text-violet-600 uppercase">Institutional Trust</span>
            <h2 class="text-2xl sm:text-3xl font-bold text-slate-900 tracking-tight">
                Two-Stage Approval & Verification Pipeline
            </h2>
            <p class="text-sm sm:text-base text-slate-500">
                Ensuring every student achievement record is strictly verified and awarded official university merits.
            </p>
        </div>

        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-6 relative">
            <!-- Step 1 -->
            <div class="bg-white rounded-xl p-6 border border-slate-200 shadow-sm space-y-4 relative">
                <span class="w-8 h-8 rounded-full bg-violet-600 text-white font-bold text-xs flex items-center justify-center">1</span>
                <h3 class="text-base font-bold text-slate-800">Student Submission</h3>
                <p class="text-xs text-slate-500 leading-relaxed">Student participates in an activity or submits external competition awards with digital certificates and event photos.</p>
                <div class="text-[11px] font-medium text-violet-600">Proof uploaded</div>
            </div>

            <!-- Step 2 -->
            <div class="bg-white rounded-xl p-6 border border-slate-200 shadow-sm space-y-4 relative">
                <span class="w-8 h-8 rounded-full bg-indigo-600 text-white font-bold text-xs flex items-center justify-center">2</span>
                <h3 class="text-base font-bold text-slate-800">Stage 1: Lecturer Verification</h3>
                <p class="text-xs text-slate-500 leading-relaxed">Accompanying lecturer reviews certificate authenticity via inline document preview or 1-click batch verification.</p>
                <div class="text-[11px] font-medium text-indigo-600">Authenticity confirmed</div>
            </div>

            <!-- Step 3 -->
            <div class="bg-white rounded-xl p-6 border border-slate-200 shadow-sm space-y-4 relative">
                <span class="w-8 h-8 rounded-full bg-violet-600 text-white font-bold text-xs flex items-center justify-center">3</span>
                <h3 class="text-base font-bold text-slate-800">Stage 2: Coordinator Approval</h3>
                <p class="text-xs text-slate-500 leading-relaxed">Talent Coordinator performs final signoff and assigns standardized merit points based on the FSKTM level matrix.</p>
                <div class="text-[11px] font-medium text-violet-600">Merits scored</div>
            </div>

            <!-- Step 4 -->
            <div class="bg-white rounded-xl p-6 border border-slate-200 shadow-sm space-y-4 relative">
                <span class="w-8 h-8 rounded-full bg-emerald-600 text-white font-bold text-xs flex items-center justify-center">4</span>
                <h3 class="text-base font-bold text-slate-800">Leaderboard & Recognition</h3>
                <p class="text-xs text-slate-500 leading-relaxed">Merits automatically recalculate student rankings on the Faculty Leaderboard based on approved achievement points.</p>
                <div class="text-[11px] font-medium text-emerald-600">Rank updated</div>
            </div>
        </div>
    </div>
</section>

{{-- ======================== 4 ROLE PORTALS GRID ======================== --}}
<section id="portals" class="py-12 sm:py-16 px-4 bg-slate-50">
    <div class="max-w-7xl mx-auto space-y-12">
        <div class="text-center max-w-3xl mx-auto space-y-3">
            <span class="text-xs font-bold tracking-widest text-violet-600 uppercase">Role-Based Access Control</span>
            <h2 class="text-2xl sm:text-3xl font-bold text-slate-900 tracking-tight">
                Tailored Portals for Every Stakeholder
            </h2>
            <p class="text-sm sm:text-base text-slate-500">
                Log in directly to your role's dedicated environment.
            </p>
        </div>

        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-6">
            <!-- Student -->
            <div class="bg-white rounded-xl p-6 border border-slate-200 shadow-sm hover:shadow-md transition space-y-3">
                <div class="w-10 h-10 rounded-xl bg-violet-100 text-violet-700 flex items-center justify-center">
                    <i data-lucide="graduation-cap" class="w-5 h-5"></i>
                </div>
                <h3 class="text-base font-bold text-slate-900">Student Portal</h3>
                <p class="text-xs text-slate-500 leading-relaxed">Browse extracurricular events, join activities, upload certificates, track 2-stage verification, and follow merit points and faculty rankings.</p>
                <a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-violet-600 hover:text-violet-700 pt-1">
                    Student Login <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
                </a>
            </div>

            <!-- Lecturer -->
            <div class="bg-white rounded-xl p-6 border border-slate-200 shadow-sm hover:shadow-md transition space-y-3">
                <div class="w-10 h-10 rounded-xl bg-indigo-100 text-indigo-700 flex items-center justify-center">
                    <i data-lucide="clipboard-check" class="w-5 h-5"></i>
                </div>
                <h3 class="text-base font-bold text-slate-900">Lecturer Portal</h3>
                <p class="text-xs text-slate-500 leading-relaxed">Stage-1 verification queue with inline certificate modal viewer and batch 1-click verification tools.</p>
                <a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-indigo-600 hover:text-indigo-700 pt-1">
                    Lecturer Login <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
                </a>
            </div>

            <!-- Coordinator -->
            <div class="bg-white rounded-xl p-6 border border-slate-200 shadow-sm hover:shadow-md transition space-y-3">
                <div class="w-10 h-10 rounded-xl bg-violet-100 text-violet-700 flex items-center justify-center">
                    <i data-lucide="user-check" class="w-5 h-5"></i>
                </div>
                <h3 class="text-base font-bold text-slate-900">Coordinator Portal</h3>
                <p class="text-xs text-slate-500 leading-relaxed">Approve verified submissions, manage awards and announcements, administer users, and export faculty reports.</p>
                <a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-violet-600 hover:text-violet-700 pt-1">
                    Coordinator Login <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
                </a>
            </div>

            <!-- ITC Admin -->
            <div class="bg-white rounded-xl p-6 border border-slate-200 shadow-sm hover:shadow-md transition space-y-3">
                <div class="w-10 h-10 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center">
                    <i data-lucide="layers" class="w-5 h-5"></i>
                </div>
                <h3 class="text-base font-bold text-slate-900">ITC Admin Portal</h3>
                <p class="text-xs text-slate-500 leading-relaxed">Create activities, search for students by talent, and invite matching FSKTM students to participate.</p>
                <a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-amber-600 hover:text-amber-700 pt-1">
                    ITC Admin Login <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
                </a>
            </div>
        </div>
    </div>
</section>

</main>

{{-- ======================== INSTITUTIONAL FOOTER ======================== --}}
<footer class="bg-white text-slate-500 border-t border-slate-200">
    <div class="max-w-7xl mx-auto px-4 py-16">
        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-10">
            <!-- Col 1: Identity -->
            <div class="lg:col-span-2 space-y-4">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl gradient-primary flex items-center justify-center text-white shadow-sm">
                        <i data-lucide="graduation-cap" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <span class="text-lg font-bold text-slate-900">TalentSys</span>
                        <p class="text-[10px] text-slate-500">FSKTM Student Talent Management System</p>
                    </div>
                </div>
                <p class="text-xs sm:text-sm text-slate-500 leading-relaxed max-w-md">
                    Official platform developed under HEPA FSKTM to systematically record, verify, and celebrate student achievements at the Faculty of Computer Science & Information Technology, Universiti Tun Hussein Onn Malaysia.
                </p>
            </div>

            <!-- Col 2: Navigation -->
            <div>
                <h4 class="text-xs font-bold uppercase tracking-wider text-slate-900 mb-4">Quick Links</h4>
                <ul class="space-y-2 text-xs">
                    <li><a href="#about" class="hover:text-violet-700 transition">About FSKTM</a></li>
                    <li><a href="#programmes" class="hover:text-violet-700 transition">Computing Programmes</a></li>
                    <li><a href="#workflow" class="hover:text-violet-700 transition">Two-Stage Verification</a></li>
                    <li><a href="{{ route('leaderboard') }}" class="hover:text-violet-700 transition">Faculty Leaderboard</a></li>
                    <li><a href="{{ route('login') }}" class="hover:text-violet-700 transition">Portal Login</a></li>
                    <li><a href="{{ route('register') }}" class="hover:text-violet-700 transition">Student Registration</a></li>
                </ul>
            </div>

            <!-- Col 3: Institutional Contact -->
            <div>
                <h4 class="text-xs font-bold uppercase tracking-wider text-slate-900 mb-4">FSKTM Location</h4>
                <address class="not-italic text-xs text-slate-500 space-y-1.5 leading-relaxed">
                    <p class="font-semibold text-slate-700">Fakulti Sains Komputer & Teknologi Maklumat</p>
                    <p>Universiti Tun Hussein Onn Malaysia</p>
                    <p>86400 Parit Raja, Batu Pahat</p>
                    <p>Johor Darul Ta'zim, Malaysia</p>
                    <p class="pt-2"><a href="mailto:fsktm@uthm.edu.my" class="text-violet-600 hover:underline">fsktm@uthm.edu.my</a></p>
                </address>
            </div>
        </div>

        <div class="mt-12 pt-8 border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs">
            <p>&copy; {{ date('Y') }} TalentSys · Universiti Tun Hussein Onn Malaysia. All rights reserved.</p>
            <p class="text-slate-500">Student Affairs Unit (HEPA), FSKTM UTHM</p>
        </div>
    </div>
</footer>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        if (window.lucide) {
            window.lucide.createIcons();
        }
    });
</script>

</body>
</html>
