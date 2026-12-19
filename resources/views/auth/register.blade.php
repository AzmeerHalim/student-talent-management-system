<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ __('Create student account — TalentSys') }}</title>
    <x-brand-icons />
    <x-theme-head />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script defer src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
</head>
<body class="bg-slate-50 text-slate-900 antialiased">
    <main class="min-h-screen supports-[height:100svh]:min-h-[100svh] lg:grid lg:grid-cols-[40%_60%]">
        <x-auth-intro>
            <h1 id="intro-heading" class="mt-5 text-2xl font-bold leading-tight tracking-tight sm:text-3xl lg:mt-12 lg:text-[2.75rem] lg:leading-[1.08] xl:text-[3.25rem]">{{ __('Start your') }} <span class="text-violet-200 lg:block">{{ __('TalentSys profile') }}</span></h1>
            <p class="mt-2 max-w-sm text-sm leading-relaxed text-indigo-100 lg:mt-5 lg:text-base">{{ __('Use your FSKTM student details to join activities, submit achievements, and track merit points.') }}</p>
        </x-auth-intro>

        <section class="auth-panel min-w-0 flex flex-col justify-center px-5 pt-4 pb-[calc(1.5rem+env(safe-area-inset-bottom))] sm:px-10 sm:pt-6 lg:px-8 lg:py-7 xl:px-12" aria-labelledby="registration-heading">
            <div class="mx-auto w-full max-w-2xl">
                <a href="{{ route('login') }}" class="mb-2 inline-flex min-h-11 items-center gap-2 rounded text-sm font-semibold text-violet-700 hover:underline focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-violet-600">
                    <i data-lucide="arrow-left" class="h-4 w-4" aria-hidden="true"></i>
                    {{ __('Back to sign in') }}
                </a>

                <div class="sm:rounded-[1.75rem] sm:border sm:border-slate-200 sm:bg-white sm:shadow-xl sm:shadow-indigo-950/10">
                    <div class="sm:p-7 xl:p-9">
                        <h2 id="registration-heading" class="text-3xl font-bold tracking-tight xl:text-4xl">{{ __('Create student account') }}</h2>

                        @if ($errors->any())
                            <p role="alert" class="mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                                {{ __('Check the highlighted fields and re-enter both passwords.') }}
                            </p>
                        @endif

                        <form method="POST" action="{{ route('register') }}" class="mt-6 space-y-6">
                            @csrf

                            <fieldset class="min-w-0">
                                <legend class="mb-3 text-lg font-semibold tracking-tight text-slate-900">{{ __('Student details') }}</legend>
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div class="min-w-0 sm:col-span-2">
                                        <label for="name" class="mb-1.5 block text-sm font-semibold text-slate-700">{{ __('Full name') }}</label>
                                        <div class="group relative">
                                            <i data-lucide="user" class="auth-field-icon" aria-hidden="true"></i>
                                            <input id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" required maxlength="255"
                                                placeholder="{{ __('Enter your full name') }}"
                                                @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
                                                class="auth-field pr-3 @error('name') border-red-500 @else border-slate-300 @enderror">
                                        </div>
                                        @error('name')
                                            <p id="name-error" class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <div class="min-w-0">
                                        <label for="matric_no" class="mb-1.5 block text-sm font-semibold text-slate-700">{{ __('Matric number') }}</label>
                                        <div class="group relative">
                                            <i data-lucide="hash" class="auth-field-icon" aria-hidden="true"></i>
                                            <input id="matric_no" name="matric_no" type="text" value="{{ old('matric_no') }}" autocapitalize="characters" spellcheck="false" required maxlength="8" minlength="8" pattern="[A-Za-z]{2}[0-9]{6}" title="{{ __('Two letters followed by six digits, for example AI260000.') }}"
                                                placeholder="{{ __('e.g. AI260000') }}"
                                                aria-describedby="matric-no-help @error('matric_no') matric-no-error @enderror"
                                                @error('matric_no') aria-invalid="true" @enderror
                                                class="auth-field pr-3 @error('matric_no') border-red-500 @else border-slate-300 @enderror">
                                        </div>
                                        <p id="matric-no-help" class="mt-1.5 text-xs text-slate-600">{{ __('Use your official UTHM matric number: two letters followed by six digits.') }}</p>
                                        @error('matric_no')
                                            <p id="matric-no-error" class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <div class="min-w-0">
                                        <label for="year" class="mb-1.5 block text-sm font-semibold text-slate-700">{{ __('Year of study') }}</label>
                                        <div class="group relative">
                                            <i data-lucide="calendar" class="auth-field-icon" aria-hidden="true"></i>
                                            <select id="year" name="year" required
                                                @error('year') aria-invalid="true" aria-describedby="year-error" @enderror
                                                class="auth-field pr-10 invalid:text-slate-500 @error('year') border-red-500 @else border-slate-300 @enderror">
                                                <option value="">{{ __('Select your year') }}</option>
                                                @for ($year = 1; $year <= 4; $year++)
                                                    <option value="{{ $year }}" @selected((string) old('year') === (string) $year)>{{ __('Year') }} {{ $year }}</option>
                                                @endfor
                                            </select>
                                        </div>
                                        @error('year')
                                            <p id="year-error" class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <div class="min-w-0 sm:col-span-2" x-data="{ programme: '' }">
                                        <label for="programme" class="mb-1.5 block text-sm font-semibold text-slate-700">{{ __('Programme') }}</label>
                                        <div class="group relative">
                                            <i data-lucide="graduation-cap" class="auth-field-icon" aria-hidden="true"></i>
                                            <select id="programme" name="programme" required x-init="programme = $el.selectedOptions[0]?.value ? $el.selectedOptions[0].text : ''" @change="programme = $el.value"
                                                @error('programme') aria-invalid="true" aria-describedby="programme-error" @enderror
                                                class="auth-field pr-10 invalid:text-slate-500 @error('programme') border-red-500 @else border-slate-300 @enderror">
                                                <option value="">{{ __('Select your programme') }}</option>
                                                @foreach (\App\Models\StudentProfile::PROGRAMMES as $code => $programmeName)
                                                    <option value="{{ $programmeName }}" @selected(old('programme') === $programmeName)>{{ $code }} — {{ $programmeName }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <p x-cloak x-show="programme" x-text="programme" aria-hidden="true" class="mt-1.5 text-xs leading-relaxed text-slate-600 sm:hidden"></p>
                                        @error('programme')
                                            <p id="programme-error" class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                                        @enderror
                                    </div>
                                </div>
                            </fieldset>

                            <fieldset class="min-w-0">
                                <legend class="w-full border-t border-slate-200 pt-5 text-lg font-semibold tracking-tight text-slate-900">{{ __('Account details') }}</legend>
                                <div class="mt-3 grid gap-4 sm:grid-cols-2">
                                    <div class="min-w-0">
                                        <label for="email" class="mb-1.5 block text-sm font-semibold text-slate-700">{{ __('Student email address') }}</label>
                                        <div class="group relative">
                                            <i data-lucide="mail" class="auth-field-icon" aria-hidden="true"></i>
                                            <input id="email" name="email" type="email" value="{{ old('email', '@student.uthm.edu.my') }}" autocomplete="email" required maxlength="255" pattern="[A-Za-z0-9._%+\-]+@[Ss][Tt][Uu][Dd][Ee][Nn][Tt]\.[Uu][Tt][Hh][Mm]\.[Ee][Dd][Uu]\.[Mm][Yy]" title="{{ __('Use your UTHM student email ending in @student.uthm.edu.my.') }}"
                                                placeholder="{{ __('Enter your email') }}"
                                                aria-describedby="email-help @error('email') email-error @enderror"
                                                @error('email') aria-invalid="true" @enderror
                                                class="auth-field pr-3 @error('email') border-red-500 @else border-slate-300 @enderror">
                                        </div>
                                        <p id="email-help" class="mt-1.5 text-xs text-slate-600">{{ __('Please use your official UTHM student email address.') }} {{ __('It must end in @student.uthm.edu.my. We will send a verification link to it.') }}</p>
                                        @error('email')
                                            <p id="email-error" class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <div class="min-w-0">
                                        <label for="username" class="mb-1.5 block text-sm font-semibold text-slate-700">{{ __('Username') }}</label>
                                        <div class="group relative">
                                            <i data-lucide="at-sign" class="auth-field-icon" aria-hidden="true"></i>
                                            <input id="username" name="username" type="text" value="{{ old('username') }}" autocomplete="username" autocapitalize="none" spellcheck="false" required maxlength="255" pattern="[a-zA-Z0-9_.\-]+"
                                                placeholder="{{ __('Choose a username') }}"
                                                aria-describedby="username-help @error('username') username-error @enderror"
                                                @error('username') aria-invalid="true" @enderror
                                                class="auth-field pr-3 @error('username') border-red-500 @else border-slate-300 @enderror">
                                        </div>
                                        <p id="username-help" class="mt-1.5 text-xs text-slate-600">{{ __('Choose a unique username.') }} {{ __('Use letters, numbers, periods, hyphens, or underscores.') }}</p>
                                        @error('username')
                                            <p id="username-error" class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <x-auth-password-input name="password" label="{{ __('Password') }}" minlength="8" placeholder="{{ __('Create a password') }}" hint="{{ __('Use at least 8 characters with uppercase and lowercase letters, a number, and a symbol.') }}" />
                                    <x-auth-password-input name="password_confirmation" label="{{ __('Password confirmation') }}" minlength="8" placeholder="{{ __('Re-enter your password') }}" />
                                </div>
                            </fieldset>

                            <button type="submit" class="gradient-primary flex min-h-12 w-full items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold text-white shadow-md shadow-violet-700/20 hover:from-violet-700 hover:to-indigo-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-violet-600">
                                {{ __('Create student account') }}
                                <i data-lucide="arrow-right" class="h-4 w-4" aria-hidden="true"></i>
                            </button>
                        </form>
                    </div>

                    <p class="mt-5 border-t border-slate-200 pt-4 text-center text-sm text-slate-600 sm:mt-0 sm:rounded-b-[1.75rem] sm:bg-slate-50 sm:px-6 sm:py-4">{{ __('Staff accounts are created by the coordinator.') }}</p>
                </div>
                <p class="mt-4 text-center text-xs leading-relaxed text-slate-500">&copy; {{ now()->year }} {{ __('TalentSys · Faculty of Computer Science & Information Technology (FSKTM), Universiti Tun Hussein Onn Malaysia') }}</p>
            </div>
        </section>
    </main>
</body>
</html>
