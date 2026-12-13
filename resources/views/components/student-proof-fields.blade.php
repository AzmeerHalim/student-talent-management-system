@props(['submission' => null])

@php
    use App\Services\StudentProof;

    $certificate = $submission->certificate_path ?? $submission->certificate ?? null;
    $photos = $submission?->eventPhotos() ?? [];
    $photoError = $errors->first('event_photos') ?: ($errors->first('event_photos.*') ?: $errors->first('event_photo'));
    $fileClasses = 'w-full text-sm text-slate-500 file:mr-4 file:rounded-lg file:border-0 file:bg-violet-50 file:px-4 file:py-2 file:text-sm file:font-medium file:text-violet-700 hover:file:bg-violet-100';
@endphp

<fieldset class="min-w-0 space-y-4">
    <legend class="sr-only">{{ __('Evidence') }}</legend>
    <p class="text-xs text-slate-500">{{ __('A PDF certificate and at least one event photo are required.') }}</p>

    <div>
        <label for="proof-certificate" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('Certificate') }}</label>
        @if($certificate)
            <p class="mb-1.5 text-xs text-slate-500">
                <a href="{{ $submission->evidenceUrl('certificate') }}" target="_blank" rel="noopener" class="font-medium text-violet-700 hover:underline">{{ __('View existing certificate') }}</a>
                <span>{{ __('Select a new PDF to replace it.') }}</span>
            </p>
        @endif
        <input id="proof-certificate" type="file" name="certificate" accept=".pdf,application/pdf" class="{{ $fileClasses }}"
            @required(! StudentProof::hasPdf($certificate))
            aria-describedby="proof-certificate-help @error('certificate') proof-certificate-error @enderror"
            @error('certificate') aria-invalid="true" @enderror>
        <p id="proof-certificate-help" class="mt-1 text-xs text-slate-500">{{ __('One PDF up to :size MB.', ['size' => StudentProof::CERTIFICATE_MEGABYTES]) }}</p>
        @error('certificate')
            <p id="proof-certificate-error" class="mt-1 text-xs text-red-700">{{ $message }}</p>
        @enderror
    </div>

    <div data-proof-photos>
        <label for="proof-event-photos" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('Event photos') }}</label>
        @if($photos)
            <div class="mb-1.5 flex flex-wrap gap-x-3 gap-y-1 text-xs">
                <x-event-photo-links :submission="$submission" />
            </div>
            <p class="mb-1.5 text-xs text-slate-500">{{ __('Selecting new photos replaces all saved photos. Leave this empty to keep them.') }}</p>
        @endif
        <input id="proof-event-photos" type="file" name="event_photos[]" accept=".jpg,.jpeg,.png,image/jpeg,image/png" multiple
            @required($photos === [])
            class="{{ $fileClasses }}"
            aria-describedby="proof-photos-help proof-photos-status proof-photos-error{{ $photoError ? ' proof-photos-server-error' : '' }}"
            @if($photoError) aria-invalid="true" @endif
            data-photo-limit="{{ StudentProof::PHOTO_LIMIT }}" data-photo-bytes="{{ StudentProof::PHOTO_KILOBYTES * 1024 }}"
            data-too-many="{{ __('Select up to :count event photos.', ['count' => StudentProof::PHOTO_LIMIT]) }}"
            data-processing="{{ __('Preparing event photos…') }}"
            data-unreadable="{{ __('Could not prepare :file. Choose a readable JPG or PNG under :size KB.', ['file' => ':file', 'size' => StudentProof::PHOTO_KILOBYTES]) }}">
        <p id="proof-photos-help" class="mt-1 text-xs text-slate-500">
            {{ __('Up to :count JPG or PNG photos, :size KB each after compression.', ['count' => StudentProof::PHOTO_LIMIT, 'size' => StudentProof::PHOTO_KILOBYTES]) }}
        </p>
        <noscript><p class="mt-1 text-xs text-slate-500">{{ __('Resize photos to :size KB each before uploading.', ['size' => StudentProof::PHOTO_KILOBYTES]) }}</p></noscript>
        <ul data-photo-names class="mt-1 break-all text-xs text-slate-600" aria-live="polite"></ul>
        <p id="proof-photos-status" data-photo-status class="mt-1 text-xs text-slate-600" role="status" hidden></p>
        <p id="proof-photos-error" data-photo-error class="mt-1 break-words text-xs text-red-700" role="alert" hidden></p>
        @if($photoError)
            <p id="proof-photos-server-error" class="mt-1 text-xs text-red-700">{{ $photoError }}</p>
        @endif
    </div>
</fieldset>
