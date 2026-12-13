@props(['submission', 'preview' => false])

@foreach($submission->eventPhotos() as $index => $path)
    @php
        $label = __('Event photo :number', ['number' => $index + 1]);
        $url = $submission->evidenceUrl($index + 1);
    @endphp
    @if($preview)
        <a href="{{ $url }}" target="_blank" rel="noopener" @click.prevent="openPreview(@js($label), $el.href)"
            class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-50 px-2.5 py-1 text-xs font-medium text-indigo-700 transition hover:bg-indigo-100">
            <i data-lucide="image" class="h-3.5 w-3.5" aria-hidden="true"></i>
            {{ $label }}
        </a>
    @else
        <a href="{{ $url }}" target="_blank" rel="noopener"
            class="inline-flex items-center gap-1 font-medium text-violet-700 hover:underline">
            <i data-lucide="image" class="h-4 w-4" aria-hidden="true"></i>
            {{ $label }}
        </a>
    @endif
@endforeach
