@extends('layouts.talentsys')

@section('title', $achievement->status === 'rejected' ? 'Resubmit Achievement' : 'Edit Achievement')

@section('content')
<div class="max-w-3xl mx-auto">
    <a href="{{ route('achievements.index') }}" class="text-sm text-violet-600 hover:text-violet-700 flex items-center gap-1 mb-3">
        <i data-lucide="arrow-left" class="w-4 h-4"></i> {{ __('Back to My Achievements') }}
    </a>

    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
        <div class="flex items-center gap-3 mb-2">
            <div class="w-10 h-10 rounded-lg bg-blue-100 flex items-center justify-center text-blue-600">
                <i data-lucide="pencil" class="w-5 h-5"></i>
            </div>
            <div>
                <h2 class="text-lg font-bold text-slate-800">{{ $achievement->status === 'rejected' ? __('Resubmit Achievement') : __('Edit Achievement') }}</h2>
                <p class="text-xs text-slate-500">{{ __('Submitting changes sends the achievement back to the lecturer for review.') }}</p>
            </div>
        </div>

        @if($achievement->status === 'rejected' && $achievement->rejection_reason)
            <p class="mt-4 rounded-lg bg-red-50 p-3 text-sm text-red-700 whitespace-pre-line">{{ $achievement->rejection_reason }}</p>
        @endif

        <form method="POST" action="{{ route('achievements.update', $achievement->id) }}" enctype="multipart/form-data" class="space-y-8 mt-6">
            @csrf @method('PUT')

            {{-- =================== ACHIEVEMENT =================== --}}
            <section>
                <h3 class="text-sm font-semibold text-slate-700 flex items-center gap-2 mb-4">
                    <i data-lucide="award" class="w-4 h-4 text-violet-600"></i> {{ __('Achievement Details') }}
                </h3>
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">{{ __('Achievement Title') }} <span class="text-red-500">*</span></label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400"><i data-lucide="type" class="w-4 h-4"></i></span>
                            <input type="text" name="title" value="{{ old('title', $achievement->title) }}" required autofocus
                                class="w-full pl-9 pr-4 py-2.5 rounded-lg border border-slate-300 bg-white text-slate-800 text-sm focus:ring-2 focus:ring-violet-500 focus:border-violet-500 outline-none transition @error('title') border-red-300 @enderror">
                        </div>
                        @error('title') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">{{ __('Category') }} <span class="text-red-500">*</span></label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400"><i data-lucide="layers" class="w-4 h-4"></i></span>
                                <select name="category_id" required
                                    class="w-full pl-9 pr-4 py-2.5 rounded-lg border border-slate-300 bg-white text-slate-800 text-sm focus:ring-2 focus:ring-violet-500 focus:border-violet-500 outline-none transition appearance-none @error('category_id') border-red-300 @enderror">
                                    <option value="">{{ __('Select category') }}</option>
                                    @foreach($categories as $cat)
                                        <option value="{{ $cat->id }}" {{ (string) old('category_id', $achievement->category_id) === (string) $cat->id ? __('selected') : '' }}>{{ $cat->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            @if ($achievement->category_id && ! $categories->contains('id', $achievement->category_id))
                                <p class="mt-1 text-xs text-slate-600">{{ __('Select a current category before saving.') }}</p>
                            @endif
                            @error('category_id') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">{{ __('Level') }} <span class="text-red-500">*</span></label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400"><i data-lucide="bar-chart-3" class="w-4 h-4"></i></span>
                                <select name="level" required
                                    class="w-full pl-9 pr-4 py-2.5 rounded-lg border border-slate-300 bg-white text-slate-800 text-sm focus:ring-2 focus:ring-violet-500 focus:border-violet-500 outline-none transition appearance-none @error('level') border-red-300 @enderror">
                                    <option value="faculty" {{ old('level', $achievement->level) === 'faculty' ? __('selected') : '' }}>{{ __('Faculty (5 pts)') }}</option>
                                    <option value="university" {{ old('level', $achievement->level) === 'university' ? __('selected') : '' }}>{{ __('University (10 pts)') }}</option>
                                    <option value="national" {{ old('level', $achievement->level) === 'national' ? __('selected') : '' }}>{{ __('National (20 pts)') }}</option>
                                    <option value="international" {{ old('level', $achievement->level) === 'international' ? __('selected') : '' }}>{{ __('International (30 pts)') }}</option>
                                </select>
                            </div>
                            @error('level') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">{{ __('Description') }}</label>
                        <div class="relative">
                            <textarea name="description" rows="3" maxlength="500"
                                class="w-full px-4 py-2.5 rounded-lg border border-slate-300 bg-white text-slate-800 text-sm focus:ring-2 focus:ring-violet-500 focus:border-violet-500 outline-none transition resize-none @error('description') border-red-300 @enderror">{{ old('description', $achievement->description) }}</textarea>
                        </div>
                        <div class="flex justify-end mt-1">
                            <span class="text-xs text-slate-400">{{ strlen(old('description', $achievement->description ?? '')) }}/500</span>
                        </div>
                        @error('description') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                </div>
            </section>

            <hr class="border-slate-200">

            {{-- =================== EVENT =================== --}}
            <section>
                <h3 class="text-sm font-semibold text-slate-700 flex items-center gap-2 mb-4">
                    <i data-lucide="calendar" class="w-4 h-4 text-violet-600"></i> {{ __('Event Details') }}
                </h3>
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">{{ __('Event / Competition Name') }}</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400"><i data-lucide="megaphone" class="w-4 h-4"></i></span>
                            <input type="text" name="event_name" value="{{ old('event_name', $achievement->event_name) }}"
                                class="w-full pl-9 pr-4 py-2.5 rounded-lg border border-slate-300 bg-white text-slate-800 text-sm focus:ring-2 focus:ring-violet-500 focus:border-violet-500 outline-none transition">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">{{ __('Organizer') }}</label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400"><i data-lucide="building" class="w-4 h-4"></i></span>
                                <input type="text" name="organizer" value="{{ old('organizer', $achievement->organizer) }}"
                                    class="w-full pl-9 pr-4 py-2.5 rounded-lg border border-slate-300 bg-white text-slate-800 text-sm focus:ring-2 focus:ring-violet-500 focus:border-violet-500 outline-none transition">
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">{{ __('Date of Achievement') }}</label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400"><i data-lucide="calendar" class="w-4 h-4"></i></span>
                                <input type="date" name="date_achieved" value="{{ old('date_achieved', $achievement->date_achieved?->format('Y-m-d')) }}"
                                    class="w-full pl-9 pr-4 py-2.5 rounded-lg border border-slate-300 bg-white text-slate-800 text-sm focus:ring-2 focus:ring-violet-500 focus:border-violet-500 outline-none transition">
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">{{ __('Location') }}</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400"><i data-lucide="map-pin" class="w-4 h-4"></i></span>
                            <input type="text" name="location" value="{{ old('location', $achievement->location) }}"
                                class="w-full pl-9 pr-4 py-2.5 rounded-lg border border-slate-300 bg-white text-slate-800 text-sm focus:ring-2 focus:ring-violet-500 focus:border-violet-500 outline-none transition">
                        </div>
                    </div>
                </div>
            </section>

            <hr class="border-slate-200">

            {{-- =================== ACCOMPANYING LECTURER =================== --}}
            <section>
                <h3 class="text-sm font-semibold text-slate-700 flex items-center gap-2 mb-4">
                    <i data-lucide="user-check" class="w-4 h-4 text-violet-600"></i> {{ __('Accompanying Lecturer') }}
                </h3>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">{{ __('Select the accompanying lecturer who can verify this submission') }}</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400"><i data-lucide="user-check" class="w-4 h-4"></i></span>
                        <select name="accompanying_id" required
                            class="w-full pl-9 pr-4 py-2.5 rounded-lg border border-slate-300 bg-white text-slate-800 text-sm focus:ring-2 focus:ring-violet-500 focus:border-violet-500 outline-none transition appearance-none @error('accompanying_id') border-red-300 @enderror">
                            <option value="">{{ __('-- Select lecturer --') }}</option>
                            @foreach($lecturers as $lecturer)
                                <option value="{{ $lecturer->id }}" {{ (string) old('accompanying_id', $achievement->accompanying_id) === (string) $lecturer->id ? __('selected') : '' }}>
                                    {{ $lecturer->lecturer_name }} ({{ $lecturer->user?->email ?? $lecturer->lecturer_email }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <p class="mt-1 text-xs text-slate-500">{{ __('The lecturer verifies your evidence before the coordinator gives final approval.') }}</p>
                    @if($lecturers->isEmpty())
                        <p class="mt-1 text-xs text-slate-500">{{ __('No lecturer is available. Contact your talent coordinator.') }}</p>
                    @endif
                    @error('accompanying_id') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
            </section>

            <hr class="border-slate-200">

            {{-- =================== EVIDENCE =================== --}}
            <section>
                <h3 class="text-sm font-semibold text-slate-700 flex items-center gap-2 mb-4">
                    <i data-lucide="file-check-2" class="w-4 h-4 text-violet-600"></i> {{ __('Evidence') }}
                </h3>
                <p class="text-xs text-slate-500 mb-4">{{ __('Keep existing proof or upload a certificate or event photo. At least one file is required for review.') }}</p>
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">{{ __('Certificate') }}</label>
                        @if($achievement->certificate)
                            <div class="mb-2 text-xs text-slate-500">
                                {{ __('Current file:') }}
                                <a href="{{ asset('storage/'.$achievement->certificate) }}" target="_blank" class="text-violet-600 hover:text-violet-700 font-medium">{{ __('View existing certificate') }}</a>
                            </div>
                        @endif
                        <input type="file" name="certificate" accept=".pdf,.jpg,.jpeg,.png"
                            class="w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-violet-50 file:text-violet-700 hover:file:bg-violet-100">
                        <p class="mt-1 text-xs text-slate-400">{{ __('PDF, JPG, PNG (max 5MB). Optional — leave empty to keep the existing file.') }}</p>
                        @error('certificate') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">{{ __('Event Photo') }}</label>
                        @if($achievement->event_photo_path)
                            <div class="mb-2 text-xs text-slate-500">
                                {{ __('Current file:') }}
                                <a href="{{ asset('storage/'.$achievement->event_photo_path) }}" target="_blank" class="text-violet-600 hover:text-violet-700 font-medium">{{ __('View existing event photo') }}</a>
                            </div>
                        @endif
                        <input type="file" name="event_photo" accept=".jpg,.jpeg,.png"
                            class="w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-violet-50 file:text-violet-700 hover:file:bg-violet-100">
                        <p class="mt-1 text-xs text-slate-400">{{ __('JPG, PNG (max 5MB). Optional.') }}</p>
                        @error('event_photo') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                </div>
            </section>

            <div class="flex items-center justify-end gap-3 pt-2">
                <a href="{{ route('achievements.index') }}" class="px-5 py-2.5 rounded-lg border border-slate-300 text-slate-700 text-sm font-medium hover:bg-slate-50 transition">{{ __('Cancel') }}</a>
                <button type="submit" @disabled($lecturers->isEmpty()) class="px-6 py-2.5 gradient-primary text-white text-sm font-medium rounded-lg hover:scale-[1.02] transition shadow-md flex items-center gap-2 disabled:opacity-50">
                    <i data-lucide="save" class="w-4 h-4"></i> {{ $achievement->status === 'rejected' ? __('Resubmit Achievement') : __('Submit Changes') }}
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
