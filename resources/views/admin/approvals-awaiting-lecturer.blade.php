@extends('layouts.talentsys')

@section('title', __('Awaiting Lecturer'))

@section('content')
<div class="max-w-7xl mx-auto space-y-5">
    <div>
        <h2 class="text-xl font-bold text-slate-800">{{ __('Awaiting Lecturer') }}</h2>
        <p class="mt-1 text-sm text-slate-500">{{ __('Submissions with evidence that still need lecturer verification.') }}</p>
    </div>


    <form method="GET" class="flex flex-wrap items-center gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
        <div class="min-w-0 flex-1 basis-56">
            <label for="waiting-search" class="sr-only">{{ __('Search submissions') }}</label>
            <input id="waiting-search" type="search" name="search" value="{{ request('search') }}" placeholder="{{ __('Search student or submission') }}"
                class="w-full rounded-lg border-slate-300 text-sm focus:border-violet-500 focus:ring-violet-500">
        </div>
        <div class="min-w-0">
            <label for="waiting-type" class="sr-only">{{ __('Submission type') }}</label>
            <select id="waiting-type" name="type" class="w-full rounded-lg border-slate-300 text-sm focus:border-violet-500 focus:ring-violet-500">
                <option value="achievements" @selected($type === 'achievements')>{{ __('Achievements') }}</option>
                <option value="participations" @selected($type === 'participations')>{{ __('Participations') }}</option>
            </select>
        </div>
        <button class="min-h-10 rounded-lg bg-violet-600 px-4 text-sm font-semibold text-white hover:bg-violet-700">{{ __('Filter') }}</button>
    </form>

    <div class="space-y-3">
        @forelse($submissions as $submission)
            @php
                $lecturer = $submission->accompanyingLecturer;
                $assigned = $lecturers->contains($submission->accompanying_id);
                $replacementLecturers = $lecturers->except($submission->accompanying_id);
                $showErrors = (string) old('review_submission') === (string) $submission->id;
            @endphp
            <article class="grid gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm md:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto]">
                <div class="min-w-0">
                    <h3 class="font-semibold text-slate-800 break-words">{{ $type === 'achievements' ? $submission->title : $submission->activity?->activity_name }}</h3>
                    <div class="mt-1 flex items-center gap-2">
                        <x-profile-avatar :student="$submission->student" :lazy="true" class="h-8 w-8 rounded-full text-xs" />
                        <p class="min-w-0 break-words text-sm text-slate-600">{{ $submission->student?->user?->name }} · {{ $submission->student?->matric_no }}</p>
                    </div>
                </div>
                <div class="min-w-0">
                    @if($assigned)
                        <p class="text-sm font-medium text-slate-800">{{ $lecturer->lecturer_name }}</p>
                        <p class="text-xs text-slate-600">{{ __('Waiting for verification') }}</p>
                    @else
                        <span class="inline-flex rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-700">{{ __('Needs lecturer assignment') }}</span>
                        @if($lecturer)
                            <p class="mt-1 text-xs text-slate-600">{{ $lecturer->lecturer_name }}</p>
                        @endif
                    @endif
                </div>
                <div class="text-sm text-slate-500">
                    <time datetime="{{ $submission->created_at->toDateString() }}">{{ $submission->created_at->locale(app()->getLocale())->translatedFormat('d M Y') }}</time>
                    <p class="text-xs">{{ $submission->created_at->locale(app()->getLocale())->diffForHumans() }}</p>
                </div>

                <div class="border-t border-slate-100 pt-2 md:col-span-3">
                    @if($replacementLecturers->isNotEmpty())
                        <details @if($showErrors) open @endif>
                            <summary class="min-h-8 cursor-pointer text-sm font-semibold text-violet-700">{{ $assigned ? __('Reassign lecturer') : __('Assign lecturer') }}</summary>
                            <form method="POST" action="{{ route('coordinator.approvals.reassign-lecturer', [$type, $submission->id]) }}" class="grid max-w-xl gap-3 pt-2">
                                @csrf
                                <input type="hidden" name="review_submission" value="{{ $submission->id }}">
                                <div>
                                    <label for="lecturer-{{ $submission->id }}" class="text-sm font-medium text-slate-700">{{ __('New lecturer') }}</label>
                                    <select id="lecturer-{{ $submission->id }}" name="lecturer_id" required class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-violet-500 focus:ring-violet-500">
                                        <option value="">{{ __('Select lecturer') }}</option>
                                        @foreach($replacementLecturers as $replacement)
                                            <option value="{{ $replacement->id }}" @selected($showErrors && (string) old('lecturer_id') === (string) $replacement->id)>{{ $replacement->lecturer_name }}</option>
                                        @endforeach
                                    </select>
                                    @if($showErrors)
                                        @error('lecturer_id') <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
                                    @endif
                                </div>
                                <div>
                                    <label for="assignment-reason-{{ $submission->id }}" class="text-sm font-medium text-slate-700">{{ __('Reason') }}</label>
                                    <textarea id="assignment-reason-{{ $submission->id }}" name="reason" required maxlength="1000" rows="2"
                                        class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-violet-500 focus:ring-violet-500">{{ $showErrors ? old('reason') : '' }}</textarea>
                                    @if($showErrors)
                                        @error('reason') <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
                                    @endif
                                </div>
                                <button class="min-h-10 justify-self-start rounded-lg bg-violet-600 px-4 text-sm font-semibold text-white hover:bg-violet-700">{{ __('Save assignment') }}</button>
                            </form>
                        </details>
                    @else
                        <p class="text-xs text-slate-500">{{ $assigned ? __('No other active lecturers are available.') : __('No active lecturers are available.') }}</p>
                    @endif
                    @include('admin.approvals-reassignments', ['reassignments' => $submission->lecturerReassignments])
                </div>
            </article>
        @empty
            <p class="rounded-xl border border-slate-200 bg-white px-4 py-10 text-center text-sm text-slate-500">{{ __('No submissions match these filters.') }}</p>
        @endforelse

        {{ $submissions->links() }}
    </div>
</div>
@endsection
