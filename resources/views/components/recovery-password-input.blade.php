@props(['name', 'label', 'model'])

<div x-data="{ visible: false }">
    <label for="{{ $name }}" class="mb-2 block text-sm font-semibold text-slate-700">{{ $label }}</label>
    <div class="relative">
        <input id="{{ $name }}" name="{{ $name }}" type="password" :type="visible ? 'text' : 'password'" x-model="{{ $model }}"
            required minlength="8" autocomplete="new-password" aria-describedby="password-help @error($name) {{ $name }}-error @enderror" aria-invalid="{{ $errors->has($name) ? 'true' : 'false' }}"
            class="w-full rounded-xl border {{ $errors->has($name) ? 'border-red-400' : 'border-slate-300' }} bg-white py-3 pl-4 pr-16 text-sm text-slate-900 focus:border-violet-500 focus:ring-2 focus:ring-violet-500/20">
        <button type="button" x-cloak @click="visible = !visible" :aria-pressed="visible" aria-controls="{{ $name }}" :aria-label="(visible ? 'Hide ' : 'Show ') + '{{ strtolower($label) }}'" class="absolute inset-y-0 right-0 min-w-14 rounded-r-xl px-3 text-xs font-bold text-violet-700 hover:text-violet-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-violet-600">
            <span x-text="visible ? 'Hide' : 'Show'">Show</span>
        </button>
    </div>
    @error($name) <p id="{{ $name }}-error" role="alert" class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
