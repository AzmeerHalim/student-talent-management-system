@props(['name', 'label', 'autocomplete' => 'new-password', 'hint' => null])

@php
    $invalid = $errors->has($name);
    $descriptions = trim(($hint ? $name.'-help ' : '').($invalid ? $name.'-error' : ''));
@endphp

<div class="min-w-0" x-data="{ visible: false }">
    <label for="{{ $name }}" class="mb-1.5 block text-sm font-semibold text-slate-700">{{ $label }}</label>
    <div class="group relative">
        <svg class="auth-field-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>
        </svg>
        <input id="{{ $name }}" name="{{ $name }}" type="password" :type="visible ? 'text' : 'password'"
            autocomplete="{{ $autocomplete }}" required
            @if ($invalid) aria-invalid="true" @endif
            @if ($descriptions !== '') aria-describedby="{{ $descriptions }}" @endif
            {{ $attributes->class(['auth-field pr-16', 'border-red-500' => $invalid, 'border-slate-300' => ! $invalid]) }}>
        <button type="button" x-cloak @click="visible = !visible" aria-controls="{{ $name }}"
            :aria-label="visible ? @js(__('Hide :field', ['field' => strtolower($label)])) : @js(__('Show :field', ['field' => strtolower($label)]))"
            class="absolute inset-y-1 right-1 min-w-14 rounded-lg px-2 text-xs font-semibold text-violet-700 hover:bg-violet-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-violet-600">
            <span x-text="visible ? @js(__('Hide')) : @js(__('Show'))">{{ __('Show') }}</span>
        </button>
    </div>
    @if ($hint)
        <p id="{{ $name }}-help" class="mt-1.5 text-xs leading-relaxed text-slate-600">{{ $hint }}</p>
    @endif
    @error($name)
        <p id="{{ $name }}-error" class="mt-1.5 text-sm text-red-700" role="alert">{{ $message }}</p>
    @enderror
</div>
