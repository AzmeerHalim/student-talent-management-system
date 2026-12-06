@php
    $narratives = [
        'summary' => 'Programme summary',
        'objectives' => 'Objectives',
        'impact' => 'Programme impact',
        'improvements' => 'Suggested improvements',
        'sustainability' => 'Sustainability practices',
        'supporting_reference' => 'Supporting reference or press coverage',
    ];
    $extra = [
        'co_organisers' => 'Co-organisers',
        'partner_agencies' => 'Partner agencies and NGOs',
        'partner_institutions' => 'Partner higher education institutions',
        'officiant' => 'Officiant',
        'other_officers' => 'Additional accompanying officers',
    ];
    $grids = [
        'schedule' => ['Programme itinerary', ['time' => ['Time', 'text'], 'activity' => ['Activity', 'text']]],
        'expenses' => ['Expenses', ['item' => ['Item', 'text'], 'reference' => ['Reference', 'text'], 'amount' => ['Amount (RM)', 'number']]],
    ];
@endphp
<section class="{{ $panel }}">
    <h3 class="font-semibold text-slate-800">{{ __('Report details and evidence') }}</h3>
    @if ($editable)
        <form method="POST" action="{{ route('coordinator.programme-reports.save', $activity) }}" enctype="multipart/form-data" class="mt-4">
            @csrf @method('PUT')
    @endif
    <fieldset class="mt-4 min-w-0 space-y-5" @disabled(! $editable)>
        <div class="grid gap-3 sm:grid-cols-3">
            <label class="text-sm font-medium">{{ __('Report category') }}
                <select name="report_category" class="{{ $field }}">
                    <option value="">{{ __('Select') }}</option>
                    @foreach (\App\Models\ProgrammeReport::REPORT_CATEGORIES as $category)
                        <option value="{{ $category }}" @selected(old('report_category', $details['report_category'] ?? null) === $category)>{{ $category }}</option>
                    @endforeach
                </select>
            </label>
            <label class="text-sm font-medium">{{ __('Campus') }}
                <select name="campus" class="{{ $field }}">
                    <option value="">{{ __('Select') }}</option>
                    @foreach (['Induk', 'Pagoh'] as $campus)
                        <option value="{{ $campus }}" @selected(old('campus', $details['campus'] ?? null) === $campus)>{{ $campus }}</option>
                    @endforeach
                </select>
            </label>
            <label class="text-sm font-medium">{{ __('HEPA reporting month') }}
                <input name="reporting_month" type="month" value="{{ old('reporting_month', $details['reporting_month'] ?? ($activity->activity_end_date ?? $activity->activity_date)->format('Y-m')) }}" class="{{ $field }}">
            </label>
        </div>
        <div class="grid gap-3 sm:grid-cols-2">
            @foreach ($narratives as $name => $label)
                <label class="text-sm font-medium">{{ __($label) }}
                    <textarea name="{{ $name }}" rows="3" class="{{ $field }}">{{ old($name, $details[$name] ?? '') }}</textarea>
                </label>
            @endforeach
        </div>
        <details class="rounded-lg border border-slate-200 p-3" @if (collect($extra)->keys()->contains(fn ($name) => filled($details[$name] ?? null))) open @endif>
            <summary class="cursor-pointer text-sm font-semibold">{{ __('Organisers and accompanying officers') }}</summary>
            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                @foreach ($extra as $name => $label)
                    <label class="text-sm font-medium">{{ __($label) }}
                        <input name="{{ $name }}" value="{{ old($name, $details[$name] ?? '') }}" class="{{ $field }}">
                    </label>
                @endforeach
            </div>
        </details>

        @foreach ($grids as $key => [$title, $columns])
            <div id="report-{{ $key }}" data-language-state="rows" class="rounded-lg border border-slate-200 p-3" x-data="{ rows: @js(array_values(old($key, $details[$key] ?? [[]]))) }">
                <h4 class="text-sm font-semibold">{{ __($title) }}</h4>
                <div class="mt-3 space-y-3">
                    <template x-for="(row, index) in rows" :key="index">
                        <div class="flex flex-wrap items-end gap-2 rounded-lg bg-slate-50 p-2">
                            @foreach ($columns as $name => [$label, $type])
                                <label class="min-w-32 flex-1 text-xs font-medium">{{ __($label) }}
                                    <input type="{{ $type }}" :name="@js($key) + '[' + index + '][{{ $name }}]'" x-model="row.{{ $name }}"
                                        @if ($type === 'number') min="0" max="99999999.99" step="0.01" @endif class="{{ $field }}">
                                </label>
                            @endforeach
                            @if ($editable)
                                <button type="button" x-on:click="rows.splice(index, 1)" class="min-h-10 px-2 text-xs font-semibold text-red-700 hover:underline">{{ __('Remove row') }}</button>
                            @endif
                        </div>
                    </template>
                </div>
                @if ($editable)
                    <button type="button" x-on:click="rows.push({})" :disabled="rows.length >= 30" class="{{ $secondary }} mt-2">{{ __('Add row') }}</button>
                @endif
            </div>
        @endforeach

        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            @foreach (\App\Services\ProgrammeReporting::MONEY_FIELDS + ['cost' => 'Actual programme cost (RM)'] as $name => $label)
                <label class="text-sm font-medium">{{ __($label) }}
                    <input name="{{ $name }}" type="number" min="0" max="99999999.99" step="0.01" value="{{ old($name, $details[$name] ?? '') }}" class="{{ $field }}">
                </label>
            @endforeach
        </div>
        <p class="text-xs text-slate-600">{{ __('Enter zero for a free programme. Actual cost must match the expense entries.') }}</p>
        <label class="block text-sm font-medium">{{ __('Financial references') }}
            <textarea name="financial_references" rows="2" class="{{ $field }}">{{ old('financial_references', $details['financial_references'] ?? '') }}</textarea>
        </label>

        <div>
            <h4 class="text-sm font-semibold">{{ __('Programme photos (Lampiran D)') }}</h4>
            @if ($editable)
                <p class="mt-1 text-xs text-slate-600">{{ __(extension_loaded('gd') ? 'Upload four JPG or PNG files, up to 3 MB each.' : 'Upload four JPG files, up to 3 MB each.') }}</p>
            @endif
            <div class="mt-2 grid gap-3 sm:grid-cols-2">
                @foreach (range(1, 4) as $slot)
                    <div class="min-w-0 rounded-lg border border-slate-200 p-3">
                        <label class="block text-sm font-medium" for="programme-photo-{{ $slot }}">{{ __('Photo :number', ['number' => $slot]) }}</label>
                        @if (isset($details['photos'][$slot]))
                            <a href="{{ route('coordinator.programme-reports.photo', [$activity, $slot]) }}" target="_blank" rel="noopener" class="mt-2 block">
                                <img src="{{ route('coordinator.programme-reports.photo', [$activity, $slot], absolute: false) }}" alt="{{ __('Photo :number', ['number' => $slot]) }}" loading="lazy" class="h-32 w-full rounded-md bg-slate-100 object-contain">
                            </a>
                        @endif
                        @if ($editable)
                            <input id="programme-photo-{{ $slot }}" name="photos[{{ $slot }}]" type="file" accept="{{ extension_loaded('gd') ? 'image/jpeg,image/png' : 'image/jpeg' }}"
                                class="{{ $field }} file:border-0 file:bg-violet-50 file:p-2 file:text-violet-700">
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
        @if ($editable)
            <button class="{{ $primary }}">{{ __('Save report draft') }}</button>
        @endif
    </fieldset>
    @if ($editable)
        </form>
    @endif
</section>
