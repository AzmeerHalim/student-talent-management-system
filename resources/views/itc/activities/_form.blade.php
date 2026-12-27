@php
    $isEdit = $activity !== null;
    $isCopy = ! $isEdit && isset($copySource);
    $source = $activity ?? $copySource ?? null;
    $heading = $isEdit ? 'Edit Activity' : ($isCopy ? 'Duplicate Activity' : 'New Activity');
    $fieldClass = 'mt-1 block min-h-11 w-full rounded-lg border-slate-300 bg-white text-sm focus:border-violet-500 focus:ring-violet-500';
    $groupInvite = old('group_invite_url', $activity?->group_invite_url);
@endphp

<div class="mx-auto max-w-5xl space-y-5">
    <div>
        <a href="{{ $isEdit ? route('itc.activities.show', $activity) : route('itc.activities.index') }}" class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-violet-700 hover:underline">
            <i data-lucide="arrow-left" class="h-4 w-4" aria-hidden="true"></i> {{ $isEdit ? __('Back to Activity') : __('Back to Activities') }}
        </a>
        <h2 class="text-xl font-bold text-slate-800">{{ __($heading) }}</h2>
        @if ($isCopy)
            <p class="mt-1 text-sm text-slate-600">{{ __('Enter a new date and check the registration settings before creating this copy.') }}</p>
        @endif
    </div>

    @if ($errors->any())
        <p role="alert" class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800">{{ __('Review the highlighted fields before saving.') }}</p>
    @endif

    <form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="space-y-4"
        x-data="{ submitting: false }" @submit="submitting = true" @pageshow.window="submitting = false" :aria-busy="submitting">
        @csrf
        @if (! $isEdit)
            <input type="hidden" name="submission_key" value="{{ old('submission_key', (string) Str::uuid()) }}">
        @endif
        @if ($method !== 'POST') @method($method) @endif

        <fieldset class="min-w-0 rounded-xl border border-slate-200 bg-white px-4 pb-4 shadow-sm sm:px-5 sm:pb-5">
            <legend class="px-1 text-base font-semibold text-slate-800">{{ __('Event details') }}</legend>
            <div class="mt-3 grid gap-4 sm:grid-cols-2">
                @foreach ([
                    'activity_name' => ['Activity Name', true, 'sm:col-span-2'],
                    'activity_type' => ['Activity Type', true, ''],
                    'organizer' => ['Organiser', true, ''],
                    'location' => ['Location', false, ''],
                ] as $name => [$label, $required, $size])
                    <div class="min-w-0 {{ $size }}">
                        <label for="{{ $name }}" class="text-sm font-medium text-slate-700">{{ __($label) }}</label>
                        <input id="{{ $name }}" name="{{ $name }}" type="text" value="{{ old($name, $source?->{$name}) }}" @required($required) maxlength="255"
                            @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror
                            class="{{ $fieldClass }} @error($name) border-red-500 @enderror">
                        @error($name) <p id="{{ $name }}-error" class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
                    </div>
                @endforeach
                <div>
                    <label for="activity_level" class="text-sm font-medium text-slate-700">{{ __('Level') }}</label>
                    <select id="activity_level" name="activity_level" required class="{{ $fieldClass }}">
                        @foreach (['faculty', 'university', 'state', 'national', 'international'] as $level)
                            <option value="{{ $level }}" @selected(old('activity_level', $source?->activity_level) === $level)>{{ __(ucfirst($level)) }}</option>
                        @endforeach
                    </select>
                    @error('activity_level') <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="category_id" class="text-sm font-medium text-slate-700">{{ __('Category') }}</label>
                    <select id="category_id" name="category_id" class="{{ $fieldClass }}">
                        <option value="">{{ __('Select category') }}</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) old('category_id', $source?->category_id) === (string) $category->id)>
                                {{ $category->official_code ? $category->official_code.' · ' : '' }}{{ $category->displayName() }}@if ($category->lampiranHCategory) ({{ $category->lampiranHCategory->displayName() }})@endif
                            </option>
                        @endforeach
                    </select>
                    @error('category_id') <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="gritt_outcome" class="text-sm font-medium text-slate-700">{{ __('Graduate Outcome (GRITT)') }}</label>
                    <select id="gritt_outcome" name="gritt_outcome" class="{{ $fieldClass }}">
                        <option value="">{{ __('Select') }}</option>
                        @foreach (\App\Models\Activity::GRITT_OUTCOMES as $outcome => $malay)
                            <option value="{{ $outcome }}" @selected(old('gritt_outcome', $source?->gritt_outcome) === $outcome)>{{ app()->isLocale('ms') ? $malay : $outcome }}</option>
                        @endforeach
                    </select>
                    @error('gritt_outcome') <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="accompanying_id" class="text-sm font-medium text-slate-700">{{ __('Accompanying Lecturer') }}</label>
                    <select id="accompanying_id" name="accompanying_id" @required(! $isEdit) class="{{ $fieldClass }}">
                        @if (! $isEdit || ! $activity->accompanying_id)
                            <option value="">{{ __('Select lecturer') }}</option>
                        @endif
                        @if (isset($currentLecturer) && ! $lecturers->contains('id', $currentLecturer->id))
                            <option value="{{ $currentLecturer->id }}" @selected((string) old('accompanying_id', $source?->accompanying_id) === (string) $currentLecturer->id)>{{ $currentLecturer->lecturer_name }} {{ __('(current assignment)') }}</option>
                        @endif
                        @foreach ($lecturers as $lecturer)
                            <option value="{{ $lecturer->id }}" @selected((string) old('accompanying_id', $source?->accompanying_id) === (string) $lecturer->id)>{{ $lecturer->lecturer_name }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-slate-600">{{ __('Students who join are assigned to this lecturer for verification.') }}</p>
                    @if ($lecturers->isEmpty())
                        <p class="mt-1 text-xs text-amber-800">{{ __('Ask the coordinator to set up an active lecturer account for new assignments.') }}</p>
                    @endif
                    @error('accompanying_id') <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
                </div>
                <div class="sm:col-span-2">
                    <label for="description" class="text-sm font-medium text-slate-700">{{ __('Description') }}</label>
                    <textarea id="description" name="description" rows="3" class="{{ $fieldClass }}">{{ old('description', $source?->description) }}</textarea>
                    @error('description') <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
                </div>
                <div class="min-w-0 sm:col-span-2">
                    <label for="group_invite_url" class="text-sm font-medium text-slate-700">{{ __('Group invite link (optional)') }}</label>
                    <input id="group_invite_url" name="group_invite_url" type="url" maxlength="2048" placeholder="https://"
                        value="{{ is_string($groupInvite) ? $groupInvite : '' }}"
                        class="{{ $fieldClass }} @error('group_invite_url') border-red-500 @enderror"
                        aria-describedby="group-invite-help @error('group_invite_url') group-invite-error @enderror"
                        @error('group_invite_url') aria-invalid="true" @enderror>
                    <p id="group-invite-help" class="mt-1 text-xs text-slate-600">{{ __('Paste a group invite link from WhatsApp, Telegram or another app. Students will see it after they register.') }}</p>
                    @error('group_invite_url') <p id="group-invite-error" class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
                </div>
                <div class="min-w-0 sm:col-span-2">
                    <label for="poster" class="text-sm font-medium text-slate-700">{{ __('Activity poster (optional)') }}</label>
                    <input id="poster" name="poster" type="file" accept=".jpg,.jpeg,.png,.webp"
                        class="{{ $fieldClass }} file:mr-3 file:border-0 file:bg-violet-50 file:p-3 file:text-violet-700 @error('poster') border-red-500 @enderror"
                        aria-describedby="poster-help @error('poster') poster-error @enderror" @error('poster') aria-invalid="true" @enderror>
                    <p id="poster-help" class="mt-1 text-xs text-slate-600">{{ __('JPG, PNG or WebP up to 2 MB. Students can see it on Activity Details.') }}</p>
                    @error('poster') <p id="poster-error" class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror

                    @if ($activity?->poster_path)
                        <div class="mt-3 flex flex-wrap items-center gap-4">
                            <img src="{{ route('activities.poster', $activity) }}" alt="{{ __('Current activity poster') }}" class="max-h-32 max-w-full rounded-lg border border-slate-200 object-contain">
                            <label class="inline-flex min-h-11 items-center gap-2 text-sm text-slate-700">
                                <input type="checkbox" name="remove_poster" value="1" @checked(old('remove_poster')) class="rounded border-slate-300 text-violet-600 focus:ring-violet-500">
                                {{ __('Remove current poster') }}
                            </label>
                        </div>
                    @endif
                </div>
            </div>
        </fieldset>

        <fieldset class="min-w-0 rounded-xl border border-slate-200 bg-white px-4 pb-4 shadow-sm sm:px-5">
            <legend class="px-1 text-base font-semibold text-slate-800">{{ __('Approved Paperwork') }}</legend>
            <label for="paperwork" class="mt-3 block text-sm font-medium text-slate-700">{{ __('Approved programme PDF') }}</label>
            <input id="paperwork" name="paperwork" type="file" accept="application/pdf" class="{{ $fieldClass }} file:mr-3 file:border-0 file:bg-violet-50 file:p-3 file:text-violet-700">
            <p class="mt-1 text-xs text-slate-600">{{ __('Upload the already approved PDF (up to 10 MB). Required to open registration.') }}</p>
            @error('paperwork') <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
            @if ($activity?->paperwork_path)
                <a class="mt-2 inline-block text-sm font-semibold text-violet-700 hover:underline" href="{{ route('activities.paperwork', $activity) }}" target="_blank" rel="noopener">{{ __('View approved paperwork') }}</a>
            @endif
        </fieldset>

        <fieldset class="min-w-0 rounded-xl border border-slate-200 bg-white px-4 pb-4 shadow-sm sm:px-5 sm:pb-5">
            <legend class="px-1 text-base font-semibold text-slate-800">{{ __('Registration') }}</legend>
            <div class="mt-3 grid gap-4 sm:grid-cols-2">
                @foreach (['activity_date' => 'Programme start date', 'activity_end_date' => 'Programme end date', 'registration_deadline' => 'Registration Deadline'] as $name => $label)
                    <div class="min-w-0">
                        <label for="{{ $name }}" class="text-sm font-medium text-slate-700">{{ __($label) }}</label>
                        <input id="{{ $name }}" type="date" name="{{ $name }}" value="{{ old($name, $activity?->{$name}?->toDateString()) }}" @required($name === 'activity_date')
                            @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror
                            class="{{ $fieldClass }} @error($name) border-red-500 @enderror">
                        @error($name) <p id="{{ $name }}-error" class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
                    </div>
                @endforeach
                <div>
                    <label for="max_participants" class="text-sm font-medium text-slate-700">{{ __('Maximum Participants') }}</label>
                    <input id="max_participants" type="number" name="max_participants" value="{{ old('max_participants', $source?->max_participants) }}" min="1" placeholder="{{ __('Unlimited') }}" class="{{ $fieldClass }}">
                    @error('max_participants') <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
                </div>
                <div class="flex items-center">
                    <input type="hidden" name="is_open" value="0">
                    <label class="inline-flex min-h-11 items-center gap-2 text-sm font-medium text-slate-700">
                        <input type="checkbox" name="is_open" value="1" @checked(old('is_open', $activity?->is_open ?? ! $isCopy)) class="rounded border-slate-300 text-violet-600 focus:ring-violet-500">
                        {{ __('Open for registration') }}
                    </label>
                </div>
            </div>
            @if (! $isEdit || $activity->paperwork_required)
                <p class="mt-3 text-xs text-slate-600">{{ __('To open registration, complete the dates, capacity, venue, activity core area, GRITT outcome and approved paperwork.') }}</p>
            @endif
        </fieldset>

        <fieldset class="min-w-0 rounded-xl border border-slate-200 bg-white px-4 pb-4 shadow-sm sm:px-5 sm:pb-5">
            <legend class="px-1 text-base font-semibold text-slate-800">{{ __('Activity matching') }}</legend>
            <div class="mt-3">
                <label for="required_talents" class="text-sm font-medium text-slate-700">{{ __('Skills and interests to match (comma-separated)') }}</label>
                <input id="required_talents" type="text" name="required_talents"
                    value="{{ old('required_talents', implode(', ', $source?->getTalentsArray() ?? [])) }}" maxlength="500"
                    placeholder="{{ __('e.g. Web Development, Public Speaking') }}" class="{{ $fieldClass }}">
                <p class="mt-1 text-xs text-slate-600">{{ __('Students match when any of these terms appears in their skills or interests.') }}</p>
                @error('required_talents') <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
            </div>
            @if (! $isEdit)
                <label class="mt-4 flex items-start gap-3 rounded-lg border border-violet-100 bg-violet-50 p-3">
                    <input type="checkbox" name="auto_invite" value="1" @checked(old('auto_invite', false)) class="mt-0.5 rounded border-slate-300 text-violet-600 focus:ring-violet-500">
                    <span>
                        <span class="block text-sm font-semibold text-violet-900">{{ __('Invite matched students when this activity is created') }}</span>
                        <span class="block text-xs leading-relaxed text-slate-600">{{ __('Matching students receive an email invitation and an in-app notification when registration is open.') }}</span>
                    </span>
                </label>
            @endif
        </fieldset>

        <div class="flex flex-wrap justify-end gap-2">
            <a href="{{ $isEdit ? route('itc.activities.show', $activity) : route('itc.activities.index') }}" class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 hover:bg-slate-50">{{ __('Cancel') }}</a>
            <button type="submit" :disabled="submitting" class="gradient-primary min-h-11 rounded-lg px-4 text-sm font-semibold text-white disabled:cursor-wait disabled:opacity-60">
                <span x-text="submitting ? @js($isEdit ? __('Saving changes…') : __('Creating activity…')) : @js($isEdit ? __('Save Changes') : __('Create Activity'))">{{ $isEdit ? __('Save Changes') : __('Create Activity') }}</span>
            </button>
        </div>
    </form>
</div>
