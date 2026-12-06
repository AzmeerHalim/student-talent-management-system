@extends('layouts.talentsys')

@section('title', __('Edit Profile'))

@section('content')
@if(!$student)
    <div class="max-w-2xl mx-auto">
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-12 text-center">
            <i data-lucide="user-x" class="w-12 h-12 mx-auto text-slate-400 mb-3"></i>
            <h2 class="text-lg font-bold text-slate-800">{{ __('No student profile found') }}</h2>
            <p class="text-sm text-slate-500 mt-1">{{ __('Please contact the talent coordinator.') }}</p>
        </div>
    </div>
@else

<div class="max-w-3xl mx-auto space-y-4" x-data="{
    skills: '{{ addslashes(old('skills', is_array($student->skills) ? implode(', ', $student->skills) : '')) }}',
    interests: '{{ addslashes(old('interests', is_array($student->interests) ? implode(', ', $student->interests) : '')) }}',
    addSkill(tag) {
        let current = this.skills ? this.skills.split(',').map(s => s.trim()).filter(Boolean) : [];
        if (!current.includes(tag)) {
            current.push(tag);
            this.skills = current.join(', ');
        }
    },
    addInterest(tag) {
        let current = this.interests ? this.interests.split(',').map(s => s.trim()).filter(Boolean) : [];
        if (!current.includes(tag)) {
            current.push(tag);
            this.interests = current.join(', ');
        }
    }
}">
    <a href="{{ route('profile') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-violet-600 hover:text-violet-700 transition">
        <i data-lucide="arrow-left" class="w-4 h-4"></i> {{ __('Back to My Profile') }}
    </a>

    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="profile-picture-heading">
        <form method="POST" action="{{ route('profile.photo.update') }}" enctype="multipart/form-data"
            class="flex flex-wrap items-start gap-4 sm:gap-5" x-data="{ preview: null }">
            @csrf
            <x-profile-avatar :name="auth()->user()->name" :photo-url="$student->profilePhotoUrl()"
                class="h-16 w-16 rounded-full text-xl shadow-sm sm:h-20 sm:w-20 sm:text-2xl">
                <template x-if="preview">
                    <img :src="preview" alt="" class="absolute inset-0 h-full w-full object-cover" x-on:error="URL.revokeObjectURL(preview); preview = null">
                </template>
            </x-profile-avatar>

            <div class="min-w-0 flex-1 basis-48">
                <h2 id="profile-picture-heading" class="text-base font-bold text-slate-800">{{ __('Profile Picture') }}</h2>
                <p id="profile-photo-hint" class="mt-1 text-sm text-slate-500">{{ __('JPG, PNG or WebP, up to 2 MB.') }}</p>
                <label for="profile_photo" class="sr-only">{{ __('Choose a profile picture') }}</label>
                <input id="profile_photo" type="file" name="profile_photo" accept="image/jpeg,image/png,image/webp" required
                    aria-describedby="profile-photo-hint @error('profile_photo') profile-photo-error @enderror"
                    @error('profile_photo') aria-invalid="true" @enderror
                    @change="if (preview) URL.revokeObjectURL(preview); preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null"
                    class="mt-3 block w-full rounded-lg border border-slate-200 text-sm text-slate-600 file:mr-3 file:min-h-11 file:border-0 file:bg-violet-50 file:px-3 file:font-semibold file:text-violet-700 hover:file:bg-violet-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-violet-600">
                @error('profile_photo')
                    <p id="profile-photo-error" role="alert" class="mt-2 text-sm text-red-700">{{ $message }}</p>
                @enderror
                <button type="submit" class="gradient-primary mt-3 inline-flex min-h-11 items-center gap-2 rounded-lg px-4 text-sm font-semibold text-white shadow-sm hover:opacity-90 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-violet-600">
                    <i data-lucide="upload" class="h-4 w-4" aria-hidden="true"></i> {{ __('Save Picture') }}
                </button>
            </div>
        </form>
    </section>

    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 sm:p-8">
        <div class="flex items-center gap-3.5 mb-6 pb-6 border-b border-slate-100">
            <div class="w-12 h-12 rounded-xl gradient-primary flex items-center justify-center text-white shadow-md">
                <i data-lucide="user-cog" class="w-6 h-6"></i>
            </div>
            <div>
                <h2 class="text-xl font-bold text-slate-800">{{ __('Edit Talent Profile') }}</h2>
                <p class="text-xs text-slate-500 mt-0.5">{{ __('Keep your academic standing, contact info, and skills up-to-date for talent matching.') }}</p>
            </div>
        </div>

        <form method="POST" action="{{ route('profile.update') }}" class="space-y-8">
            @csrf

            {{-- =================== ACCOUNT IDENTITY (READ ONLY) =================== --}}
            <section>
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 flex items-center gap-1.5 mb-3">
                    <i data-lucide="user" class="w-4 h-4 text-violet-600"></i> {{ __('Account Identity') }}
                </h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('Full Name') }}</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400"><i data-lucide="user" class="w-4 h-4"></i></span>
                            <input type="text" value="{{ auth()->user()->name }}" disabled
                                class="w-full pl-9 pr-4 py-2 rounded-lg border border-slate-200 bg-slate-50 text-slate-500 text-sm cursor-not-allowed">
                        </div>
                        <p class="mt-1 text-[11px] text-slate-400">{{ __('Contact coordinator to request name changes.') }}</p>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('Matric Number') }}</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400"><i data-lucide="hash" class="w-4 h-4"></i></span>
                            <input type="text" value="{{ $student->matric_no }}" disabled
                                class="w-full pl-9 pr-4 py-2 rounded-lg border border-slate-200 bg-slate-50 text-slate-500 text-sm uppercase cursor-not-allowed">
                        </div>
                    </div>
                </div>
            </section>

            <hr class="border-slate-100">

            {{-- =================== ACADEMIC CREDENTIALS =================== --}}
            <section>
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 flex items-center gap-1.5 mb-3">
                    <i data-lucide="graduation-cap" class="w-4 h-4 text-violet-600"></i> {{ __('Academic Enrollment') }}
                </h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <label class="block text-sm font-semibold text-slate-700 mb-1.5">{{ __('Programme') }} <span class="text-red-500">*</span></label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400"><i data-lucide="graduation-cap" class="w-4 h-4"></i></span>
                            <select name="programme" required
                                class="w-full pl-9 pr-8 py-2.5 rounded-lg border border-slate-300 bg-white text-slate-800 text-sm focus:ring-2 focus:ring-violet-500 focus:border-violet-500 outline-none transition appearance-none @error('programme') border-red-300 @enderror">
                                <option value="">{{ __('-- Select Programme --') }}</option>
                                <option value="Bachelor of Computer Science (Information Security)" {{ old('programme', $student->programme) === 'Bachelor of Computer Science (Information Security)' ? __('selected') : '' }}>{{ __('Bachelor of Computer Science (Information Security) - BIS') }}</option>
                                <option value="Bachelor of Computer Science (Multimedia Computing)" {{ old('programme', $student->programme) === 'Bachelor of Computer Science (Multimedia Computing)' ? __('selected') : '' }}>{{ __('Bachelor of Computer Science (Multimedia Computing) - BIM') }}</option>
                                <option value="Bachelor of Computer Science (Software Engineering)" {{ old('programme', $student->programme) === 'Bachelor of Computer Science (Software Engineering)' ? __('selected') : '' }}>{{ __('Bachelor of Computer Science (Software Engineering) - BIP') }}</option>
                                <option value="Bachelor of Computer Science (Web Technology)" {{ old('programme', $student->programme) === 'Bachelor of Computer Science (Web Technology)' ? __('selected') : '' }}>{{ __('Bachelor of Computer Science (Web Technology) - BIW') }}</option>
                                <option value="Bachelor of Information Technology" {{ old('programme', $student->programme) === 'Bachelor of Information Technology' ? __('selected') : '' }}>{{ __('Bachelor of Information Technology - BIT') }}</option>
                            </select>
                            <span class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none text-slate-400">
                                <i data-lucide="chevron-down" class="w-4 h-4"></i>
                            </span>
                        </div>
                        @error('programme') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1.5">{{ __('Year of Study') }} <span class="text-red-500">*</span></label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400"><i data-lucide="calendar" class="w-4 h-4"></i></span>
                            <select name="year" required
                                class="w-full pl-9 pr-8 py-2.5 rounded-lg border border-slate-300 bg-white text-slate-800 text-sm focus:ring-2 focus:ring-violet-500 focus:border-violet-500 outline-none transition appearance-none @error('year') border-red-300 @enderror">
                                @for($y = 1; $y <= 4; $y++)
                                    <option value="{{ $y }}" {{ (string) old('year', $student->year) === (string) $y ? __('selected') : '' }}>{{ __('Year') }} {{ $y }}</option>
                                @endfor
                            </select>
                            <span class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none text-slate-400">
                                <i data-lucide="chevron-down" class="w-4 h-4"></i>
                            </span>
                        </div>
                        @error('year') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1.5">CGPA <span class="text-slate-400 text-xs font-normal">(0.00 – 4.00)</span></label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400"><i data-lucide="bar-chart-3" class="w-4 h-4"></i></span>
                            <input type="number" name="cgpa" value="{{ old('cgpa', $student->cgpa) }}" step="0.01" min="0" max="4"
                                placeholder="e.g. 3.75"
                                class="w-full pl-9 pr-4 py-2.5 rounded-lg border border-slate-300 bg-white text-slate-800 text-sm focus:ring-2 focus:ring-violet-500 focus:border-violet-500 outline-none transition @error('cgpa') border-red-300 @enderror">
                        </div>
                        @error('cgpa') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1.5">{{ __('Expected Graduation') }}</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400"><i data-lucide="calendar-check" class="w-4 h-4"></i></span>
                            <input type="text" name="expected_graduation" value="{{ old('expected_graduation', $student->expected_graduation) }}" maxlength="100"
                                placeholder="{{ __('e.g. July 2027') }}"
                                class="w-full pl-9 pr-4 py-2.5 rounded-lg border border-slate-300 bg-white text-slate-800 text-sm focus:ring-2 focus:ring-violet-500 focus:border-violet-500 outline-none transition @error('expected_graduation') border-red-300 @enderror">
                        </div>
                        @error('expected_graduation') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1.5">{{ __('Mobile Phone') }} <span class="text-slate-400 text-xs font-normal">{{ __('(for competition coordinators)') }}</span></label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400"><i data-lucide="phone" class="w-4 h-4"></i></span>
                            <input type="tel" name="phone" value="{{ old('phone', $student->phone) }}" maxlength="30"
                                placeholder="e.g. 0123456789"
                                class="w-full pl-9 pr-4 py-2.5 rounded-lg border border-slate-300 bg-white text-slate-800 text-sm focus:ring-2 focus:ring-violet-500 focus:border-violet-500 outline-none transition @error('phone') border-red-300 @enderror">
                        </div>
                        @error('phone') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                </div>
            </section>

            <hr class="border-slate-100">

            {{-- =================== TALENT & SPECIALISATION PORTFOLIO =================== --}}
            <section class="space-y-5">
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 flex items-center gap-1.5 mb-1">
                        <i data-lucide="sparkles" class="w-4 h-4 text-violet-600"></i> {{ __('Talent & Skills Showcase') }}
                    </h3>
                    <p class="text-xs text-slate-500">{{ __('This data powers the ITC talent-matching engine when recommending students for hackathons and competitions.') }}</p>
                </div>

                <!-- Talent Headline -->
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">{{ __('Talent / Specialisation Headline') }}</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400"><i data-lucide="sparkles" class="w-4 h-4"></i></span>
                        <input type="text" name="talent" value="{{ old('talent', $student->talent) }}" maxlength="255"
                            placeholder="{{ __('e.g. Full-Stack Web Development, Cyber Security & Penetration Testing, UI/UX') }}"
                            class="w-full pl-9 pr-4 py-2.5 rounded-lg border border-slate-300 bg-white text-slate-800 text-sm focus:ring-2 focus:ring-violet-500 focus:border-violet-500 outline-none transition @error('talent') border-red-300 @enderror">
                    </div>
                    @error('talent') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>

                <!-- Skills -->
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">{{ __('Technical Skills') }} <span class="text-slate-400 text-xs font-normal">{{ __('(comma-separated)') }}</span></label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400"><i data-lucide="wrench" class="w-4 h-4"></i></span>
                        <input type="text" name="skills" x-model="skills"
                            placeholder="PHP, Laravel, React, Python, Docker"
                            class="w-full pl-9 pr-4 py-2.5 rounded-lg border border-slate-300 bg-white text-slate-800 text-sm focus:ring-2 focus:ring-violet-500 focus:border-violet-500 outline-none transition @error('skills') border-red-300 @enderror">
                    </div>
                    <div class="mt-2 flex flex-wrap items-center gap-1.5">
                        <span class="text-[11px] text-slate-400 font-medium mr-1">{{ __('Quick add:') }}</span>
                        @foreach(['Laravel', 'React', 'Vue.js', 'Python', 'Cyber Security', 'UI/UX Design', 'Flutter', 'Data Science', 'Cloud & DevOps', 'Networking'] as $tag)
                            <button type="button" @click="addSkill('{{ $tag }}')"
                                class="px-2 py-0.5 rounded-full text-xs font-medium bg-slate-100 hover:bg-violet-100 hover:text-violet-700 text-slate-600 transition">
                                + {{ $tag }}
                            </button>
                        @endforeach
                    </div>
                    @error('skills') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>

                <!-- Interests -->
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">{{ __('Areas of Interest') }} <span class="text-slate-400 text-xs font-normal">{{ __('(comma-separated)') }}</span></label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400"><i data-lucide="heart" class="w-4 h-4"></i></span>
                        <input type="text" name="interests" x-model="interests"
                            placeholder="{{ __('Hackathons, Open Source, CTF, AI Research') }}"
                            class="w-full pl-9 pr-4 py-2.5 rounded-lg border border-slate-300 bg-white text-slate-800 text-sm focus:ring-2 focus:ring-violet-500 focus:border-violet-500 outline-none transition @error('interests') border-red-300 @enderror">
                    </div>
                    <div class="mt-2 flex flex-wrap items-center gap-1.5">
                        <span class="text-[11px] text-slate-400 font-medium mr-1">{{ __('Quick add:') }}</span>
                        @foreach(['Hackathons', 'CTF Competitions', 'Open Source', 'Competitive Programming', 'AI Competitions', 'Game Development'] as $tag)
                            <button type="button" @click="addInterest('{{ $tag }}')"
                                class="px-2 py-0.5 rounded-full text-xs font-medium bg-slate-100 hover:bg-blue-100 hover:text-blue-700 text-slate-600 transition">
                                + {{ $tag }}
                            </button>
                        @endforeach
                    </div>
                    @error('interests') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
            </section>

            <!-- Actions -->
            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
                <a href="{{ route('profile') }}" class="px-5 py-2.5 rounded-xl border border-slate-200 text-slate-600 text-sm font-medium hover:bg-slate-50 transition">
                    {{ __('Cancel') }}
                </a>
                <button type="submit" class="px-6 py-2.5 gradient-primary text-white text-sm font-semibold rounded-xl hover:scale-[1.02] active:scale-[0.98] transition-all shadow-md flex items-center gap-2">
                    <i data-lucide="save" class="w-4 h-4"></i>
                    <span>{{ __('Save Changes') }}</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection
