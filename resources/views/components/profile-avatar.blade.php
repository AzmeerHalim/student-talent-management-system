@props(['name', 'photoUrl' => null, 'lazy' => false])

<span {{ $attributes->class('relative inline-flex shrink-0 items-center justify-center overflow-hidden gradient-primary font-semibold text-white') }} aria-hidden="true">
    {{ mb_strtoupper(mb_substr($name ?: 'U', 0, 1)) }}
    @if ($photoUrl)
        <img src="{{ $photoUrl }}" alt="" class="absolute inset-0 h-full w-full object-cover" @if($lazy) loading="lazy" @endif onerror="this.remove()">
    @endif
    {{ $slot }}
</span>
