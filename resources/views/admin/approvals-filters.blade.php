<form method="GET" class="flex flex-wrap items-center gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
    <div class="min-w-0 flex-1 basis-full sm:basis-44">
        <label for="approval-search" class="sr-only">{{ __('Search achievements') }}</label>
        <input id="approval-search" type="search" name="search" value="{{ request('search') }}"
            placeholder="{{ __('Student, matric number or achievement') }}" class="w-full rounded-lg border-slate-300 text-sm focus:border-violet-500 focus:ring-violet-500">
    </div>
    <div class="min-w-0 flex-1 basis-36">
        <label for="approval-programme" class="sr-only">{{ __('Programme') }}</label>
        <select id="approval-programme" name="programme" class="w-full rounded-lg border-slate-300 text-sm focus:border-violet-500 focus:ring-violet-500">
            <option value="">{{ __('All programmes') }}</option>
            @foreach($programmes as $programme)
                <option value="{{ $programme }}" @selected(request('programme') === $programme)>{{ $programme }}</option>
            @endforeach
        </select>
    </div>
    <div class="min-w-0 flex-1 basis-32">
        <label for="approval-category" class="sr-only">{{ __('Category') }}</label>
        <select id="approval-category" name="category_id" class="w-full rounded-lg border-slate-300 text-sm focus:border-violet-500 focus:ring-violet-500">
            <option value="">{{ __('All categories') }}</option>
            @foreach($categories as $category)
                <option value="{{ $category->id }}" @selected((string) request('category_id') === (string) $category->id)>{{ $category->displayName() }}</option>
            @endforeach
        </select>
    </div>
    <button class="min-h-10 rounded-lg bg-violet-600 px-4 text-sm font-semibold text-white hover:bg-violet-700">{{ __('Filter') }}</button>
</form>
