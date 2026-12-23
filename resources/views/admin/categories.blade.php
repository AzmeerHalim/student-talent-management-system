@extends('layouts.talentsys')

@section('title', __('Categories'))

@section('content')
<div class="mx-auto max-w-4xl space-y-5">
    <h2 class="text-xl font-bold text-slate-800">{{ __('Categories') }}</h2>
    <section class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6" aria-labelledby="add-category-title">
        <h3 id="add-category-title" class="text-base font-semibold text-slate-800">{{ __('Add Category') }}</h3>
        <form action="{{ route('coordinator.categories.store') }}" method="POST" class="mt-4 space-y-4">
            @csrf
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="min-w-0">
                    <label for="category-name" class="block text-sm font-medium text-slate-700">{{ __('Category name') }}</label>
                    <input id="category-name" name="name" value="{{ old('name') }}" required maxlength="255"
                        @error('name') aria-invalid="true" aria-describedby="category-name-error" @enderror
                        class="mt-1 block min-h-11 w-full rounded-lg border-slate-300 text-sm focus:border-violet-500 focus:ring-violet-500">
                    @error('name')
                        <p id="category-name-error" class="mt-1 text-sm text-red-700">{{ $message }}</p>
                    @enderror
                </div>
                <div class="min-w-0">
                    <label for="lampiran-h-category" class="block text-sm font-medium text-slate-700">{{ __('Lampiran H core area') }}</label>
                    <select id="lampiran-h-category" name="lampiran_h_category_id" required
                        aria-describedby="lampiran-h-hint @error('lampiran_h_category_id') lampiran-h-error @enderror"
                        @error('lampiran_h_category_id') aria-invalid="true" @enderror
                        class="mt-1 block min-h-11 w-full rounded-lg border-slate-300 text-sm focus:border-violet-500 focus:ring-violet-500">
                        <option value="">{{ __('Select a core area') }}</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) old('lampiran_h_category_id') === (string) $category->id)>
                                {{ $category->official_code }} · {{ $category->displayName() }}
                            </option>
                        @endforeach
                    </select>
                    <p id="lampiran-h-hint" class="mt-1 text-xs text-slate-500">{{ __('Links this custom category to one of the 16 official Lampiran H core areas.') }}</p>
                    @error('lampiran_h_category_id')
                        <p id="lampiran-h-error" class="mt-1 text-sm text-red-700">{{ $message }}</p>
                    @enderror
                </div>
            </div>
            <button type="submit" class="inline-flex min-h-11 items-center gap-2 rounded-lg bg-violet-600 px-4 text-sm font-semibold text-white hover:bg-violet-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-violet-600">
                <i data-lucide="plus" class="h-4 w-4" aria-hidden="true"></i>{{ __('Add Category') }}
            </button>
        </form>
    </section>

    @if ($customCategories->isNotEmpty())
        <section class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6" aria-labelledby="custom-categories-title">
            <h3 id="custom-categories-title" class="text-sm font-semibold text-slate-800">{{ __('Custom Categories') }}</h3>
            <ul class="mt-2 divide-y divide-slate-100">
                @foreach ($customCategories as $category)
                    <li class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1 py-3 text-sm">
                        <span class="break-all font-medium text-slate-800">{{ $category->displayName() }}</span>
                        <span class="text-xs text-slate-600">{{ $category->lampiranHCategory->official_code }} · {{ $category->lampiranHCategory->displayName() }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <section class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
        <h3 class="text-sm font-semibold text-slate-800">{{ __('Lampiran H') }}</h3>
        <ol class="mt-3 grid gap-2 sm:grid-cols-2">
            @foreach ($categories as $category)
                <li class="flex items-center gap-3 rounded-lg bg-slate-50 p-3 text-sm">
                    <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-md bg-violet-100 font-semibold text-violet-800">{{ $category->official_code }}</span>
                    <span>{{ $category->displayName() }}</span>
                </li>
            @endforeach
        </ol>
    </section>
</div>
@endsection
