@props(['programmeActivity'])

@if ($programmeActivity->paperwork_path)
    <a href="{{ route('activities.paperwork', $programmeActivity) }}" target="_blank" rel="noopener"
        class="inline-flex min-h-11 items-center gap-2 rounded-md text-sm font-semibold text-violet-700 hover:underline">
        <i data-lucide="file-text" class="h-4 w-4" aria-hidden="true"></i>{{ __('View approved paperwork') }}
    </a>
@endif

