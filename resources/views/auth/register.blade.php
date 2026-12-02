<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register — TalentSys FSKTM</title>
    @vite(['resources/css/app.css'])
    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
    <script defer>
        document.addEventListener('DOMContentLoaded', function () {
            if (typeof lucide !== 'undefined') lucide.createIcons();
        });
    </script>
</head>
<body class="min-h-screen flex items-center justify-center bg-gradient-to-br from-violet-100 via-blue-50 to-indigo-100 relative overflow-x-hidden py-10 px-4">

    <!-- Decorative ambient glows -->
    <div class="absolute top-16 -left-20 w-80 h-80 bg-violet-300/30 rounded-full blur-3xl animate-pulse pointer-events-none"></div>
    <div class="absolute bottom-16 -right-20 w-96 h-96 bg-blue-300/30 rounded-full blur-3xl animate-pulse pointer-events-none" style="animation-delay: 1s;"></div>
    <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-72 h-72 bg-indigo-300/20 rounded-full blur-3xl animate-pulse pointer-events-none" style="animation-delay: 2s;"></div>

    <div class="relative w-full max-w-2xl my-auto">
        <div class="bg-white/90 backdrop-blur-xl rounded-3xl shadow-2xl border border-white/60 p-6 sm:p-10 transition-all">

            <!-- Logo & Brand Header -->
            <div class="flex flex-col items-center text-center mb-6">
                <a href="{{ url('/') }}" class="inline-flex items-center gap-3 group mb-3">
                    <div class="w-14 h-14 rounded-2xl gradient-primary flex items-center justify-center text-white shadow-lg group-hover:scale-105 transition-transform duration-300">
                        <i data-lucide="graduation-cap" class="w-7 h-7"></i>
                    </div>
                </a>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-violet-100 text-violet-700 mb-2">
                    <i data-lucide="sparkles" class="w-3.5 h-3.5 text-violet-600"></i>
                    Quick Student Registration
                </span>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Create Student Account</h2>
                <p class="text-sm text-slate-500 mt-1 max-w-md">
                    TalentSys — FSKTM Student Talent & Achievement System, Universiti Tun Hussein Onn Malaysia
                </p>
            </div>

            <!-- Form -->
            <form method="POST" action="{{ route('register') }}" class="space-y-6">
                @csrf

                <!-- Section: Student Identity -->
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 flex items-center gap-1.5 mb-3.5">
                        <i data-lucide="user-circle" class="w-4 h-4 text-violet-600"></i> Account & Identity
                    </h3>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <!-- Full Name -->
                        <div class="sm:col-span-2">
                            <label class="block text-sm font-semibold text-slate-700 mb-1.5">Full Name <span class="text-rose-500">*</span></label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400 pointer-events-none">
                                    <i data-lucide="user" class="w-4 h-4"></i>
                                </span>
                                <input type="text" name="name" value="{{ old('name') }}" required autofocus
                                    placeholder="e.g. Muhammad Azmeer bin Halim"
                                    class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 bg-white/70 text-slate-800 text-sm focus:ring-2 focus:ring-violet-500 focus:border-violet-500 outline-none transition @error('name') border-rose-300 ring-1 ring-rose-300 @enderror">
                            </div>
                            @error('name') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>

                        <!-- Matric Number -->
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1.5">Matric Number <span class="text-rose-500">*</span></label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400 pointer-events-none">
                                    <i data-lucide="hash" class="w-4 h-4"></i>
                                </span>
                                <input type="text" name="matric_no" value="{{ old('matric_no') }}" required
                                    placeholder="e.g. AI210000"
                                    class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 bg-white/70 text-slate-800 text-sm uppercase focus:ring-2 focus:ring-violet-500 focus:border-violet-500 outline-none transition @error('matric_no') border-rose-300 ring-1 ring-rose-300 @enderror">
                            </div>
                            <p class="mt-1 text-[11px] text-slate-400">Official UTHM Matric ID</p>
                            @error('matric_no') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>

                        <!-- Username -->
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1.5">Username <span class="text-rose-500">*</span></label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400 pointer-events-none">
                                    <i data-lucide="at-sign" class="w-4 h-4"></i>
                                </span>
                                <input type="text" name="username" value="{{ old('username') }}" required pattern="[a-zA-Z0-9_.\-]+"
                                    placeholder="e.g. azmeer24"
                                    class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 bg-white/70 text-slate-800 text-sm focus:ring-2 focus:ring-violet-500 focus:border-violet-500 outline-none transition @error('username') border-rose-300 ring-1 ring-rose-300 @enderror">
                            </div>
                            <p class="mt-1 text-[11px] text-slate-400">Letters, numbers, dot, dash, underscore</p>
                            @error('username') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>

                        <!-- Email -->
                        <div class="sm:col-span-2">
                            <label class="block text-sm font-semibold text-slate-700 mb-1.5">Email Address <span class="text-rose-500">*</span></label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400 pointer-events-none">
                                    <i data-lucide="mail" class="w-4 h-4"></i>
                                </span>
                                <input type="email" name="email" value="{{ old('email') }}" required
                                    placeholder="e.g. ai210000@siswa.uthm.edu.my"
                                    class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 bg-white/70 text-slate-800 text-sm focus:ring-2 focus:ring-violet-500 focus:border-violet-500 outline-none transition @error('email') border-rose-300 ring-1 ring-rose-300 @enderror">
                            </div>
                            @error('email') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>

                        <!-- Password -->
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1.5">Password <span class="text-rose-500">*</span></label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400 pointer-events-none">
                                    <i data-lucide="lock" class="w-4 h-4"></i>
                                </span>
                                <input type="password" name="password" required
                                    placeholder="At least 8 characters"
                                    class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 bg-white/70 text-slate-800 text-sm focus:ring-2 focus:ring-violet-500 focus:border-violet-500 outline-none transition @error('password') border-rose-300 ring-1 ring-rose-300 @enderror">
                            </div>
                            @error('password') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>

                        <!-- Confirm Password -->
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1.5">Confirm Password <span class="text-rose-500">*</span></label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400 pointer-events-none">
                                    <i data-lucide="shield-check" class="w-4 h-4"></i>
                                </span>
                                <input type="password" name="password_confirmation" required
                                    placeholder="Re-type your password"
                                    class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 bg-white/70 text-slate-800 text-sm focus:ring-2 focus:ring-violet-500 focus:border-violet-500 outline-none transition @error('password_confirmation') border-rose-300 ring-1 ring-rose-300 @enderror">
                            </div>
                            @error('password_confirmation') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                <hr class="border-slate-200/80">

                <!-- Section: Academic Details -->
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 flex items-center gap-1.5 mb-3.5">
                        <i data-lucide="book-open" class="w-4 h-4 text-violet-600"></i> FSKTM Academic Enrollment
                    </h3>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <!-- Programme -->
                        <div class="sm:col-span-2">
                            <label class="block text-sm font-semibold text-slate-700 mb-1.5">Programme <span class="text-rose-500">*</span></label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400 pointer-events-none">
                                    <i data-lucide="graduation-cap" class="w-4 h-4"></i>
                                </span>
                                <select name="programme" required
                                    class="w-full pl-10 pr-8 py-2.5 rounded-xl border border-slate-200 bg-white/70 text-slate-800 text-sm focus:ring-2 focus:ring-violet-500 focus:border-violet-500 outline-none transition appearance-none @error('programme') border-rose-300 ring-1 ring-rose-300 @enderror">
                                    <option value="">-- Select Degree Programme --</option>
                                    <option value="Bachelor of Computer Science (Information Security)" {{ old('programme') === 'Bachelor of Computer Science (Information Security)' ? 'selected' : '' }}>Bachelor of Computer Science (Information Security) - BIS</option>
                                    <option value="Bachelor of Computer Science (Software Engineering)" {{ old('programme') === 'Bachelor of Computer Science (Software Engineering)' ? 'selected' : '' }}>Bachelor of Computer Science (Software Engineering) - BIP</option>
                                    <option value="Bachelor of Computer Science (Multimedia Computing)" {{ old('programme') === 'Bachelor of Computer Science (Multimedia Computing)' ? 'selected' : '' }}>Bachelor of Computer Science (Multimedia Computing) - BIM</option>
                                    <option value="Bachelor of Computer Science (Web Technology)" {{ old('programme') === 'Bachelor of Computer Science (Web Technology)' ? 'selected' : '' }}>Bachelor of Computer Science (Web Technology) - BIW</option>
                                    <option value="Bachelor of Information Technology" {{ old('programme') === 'Bachelor of Information Technology' ? 'selected' : '' }}>Bachelor of Information Technology - BIT</option>
                                </select>
                                <span class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none text-slate-400">
                                    <i data-lucide="chevron-down" class="w-4 h-4"></i>
                                </span>
                            </div>
                            @error('programme') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>

                        <!-- Year of Study -->
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1.5">Year of Study <span class="text-rose-500">*</span></label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400 pointer-events-none">
                                    <i data-lucide="calendar" class="w-4 h-4"></i>
                                </span>
                                <select name="year" required
                                    class="w-full pl-10 pr-8 py-2.5 rounded-xl border border-slate-200 bg-white/70 text-slate-800 text-sm focus:ring-2 focus:ring-violet-500 focus:border-violet-500 outline-none transition appearance-none @error('year') border-rose-300 ring-1 ring-rose-300 @enderror">
                                    <option value="">Year</option>
                                    @for($y = 1; $y <= 4; $y++)
                                        <option value="{{ $y }}" {{ (string) old('year') === (string) $y ? 'selected' : '' }}>Year {{ $y }}</option>
                                    @endfor
                                </select>
                                <span class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none text-slate-400">
                                    <i data-lucide="chevron-down" class="w-4 h-4"></i>
                                </span>
                            </div>
                            @error('year') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                <!-- Friendly Profile Enrichment Note -->
                <div class="bg-violet-50/80 border border-violet-200/80 rounded-2xl p-3.5 flex items-start gap-3">
                    <div class="w-8 h-8 rounded-xl bg-violet-600 text-white flex items-center justify-center flex-shrink-0 text-sm shadow-sm">
                        <i data-lucide="sparkles" class="w-4 h-4"></i>
                    </div>
                    <div class="text-xs text-slate-600 leading-relaxed">
                        <span class="font-semibold text-slate-800">Fast Registration:</span>
                        You can customize your skills, interests, phone number, and talent portfolio anytime from your profile after logging in.
                    </div>
                </div>

                <!-- Submit Button -->
                <div class="pt-2">
                    <button type="submit"
                        class="w-full py-3 px-6 gradient-primary text-white font-semibold rounded-xl hover:scale-[1.01] active:scale-[0.99] transition-all shadow-lg hover:shadow-violet-500/25 flex items-center justify-center gap-2">
                        <i data-lucide="user-plus" class="w-5 h-5"></i>
                        <span>Create Student Account</span>
                    </button>
                </div>
            </form>

            <!-- Footer Links -->
            <div class="mt-8 pt-6 border-t border-slate-200/60 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-500">
                <p>
                    Already have an account?
                    <a href="{{ route('login') }}" class="text-violet-600 hover:text-violet-700 font-bold hover:underline">Log In</a>
                </p>
                <div class="flex items-center gap-1.5 text-slate-400">
                    <i data-lucide="shield-alert" class="w-3.5 h-3.5 text-slate-400"></i>
                    <span>Staff accounts are provisioned by Coordinator</span>
                </div>
            </div>

        </div>

        <p class="mt-4 text-center text-xs text-slate-500">
            &copy; {{ date('Y') }} TalentSys • Faculty of Computer Science & Information Technology (FSKTM), UTHM
        </p>
    </div>

</body>
</html>
