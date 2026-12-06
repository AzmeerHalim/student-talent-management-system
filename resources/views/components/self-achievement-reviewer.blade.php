@props(['lecturers', 'achievement' => null])

@php
    $selected = old('accompanying_id', $achievement?->isDirectCoordinatorReview() ? 'none' : $achievement?->accompanying_id);
    $selected = is_scalar($selected) ? (string) $selected : '';
@endphp

<div>
    <label for="achievement-lecturer" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('Select the accompanying lecturer who can verify this submission') }}</label>
    <select id="achievement-lecturer" name="accompanying_id" required
        aria-describedby="achievement-lecturer-help @error('accompanying_id') achievement-lecturer-error @enderror"
        @error('accompanying_id') aria-invalid="true" @enderror
        class="w-full rounded-lg border-slate-300 text-sm text-slate-800 focus:border-violet-500 focus:ring-violet-500">
        <option value="">{{ __('-- Select lecturer --') }}</option>
        <option value="none" @selected($selected === 'none')>{{ __('None – no accompanying FSKTM lecturer') }}</option>
        @foreach($lecturers as $lecturer)
            <option value="{{ $lecturer->id }}" @selected($selected === (string) $lecturer->id)>
                {{ $lecturer->lecturer_name }} ({{ $lecturer->user?->email ?? $lecturer->lecturer_email }})
            </option>
        @endforeach
    </select>
    <p id="achievement-lecturer-help" class="mt-1 text-xs text-slate-600">
        {{ __('Choose None if no FSKTM lecturer accompanied you. The Coordinator will review your evidence directly.') }}
    </p>
    @if($lecturers->isEmpty())
        <p class="mt-1 text-xs text-slate-600">{{ __('No lecturer is available. Contact your talent coordinator.') }}</p>
    @endif
    @error('accompanying_id') <p id="achievement-lecturer-error" class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
</div>
