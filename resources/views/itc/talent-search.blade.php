@extends('layouts.talentsys')

@section('title', __('Talent Search'))

@section('content')
@php
    $pageStudents = $students->map(fn ($student) => ['id' => $student->id, 'name' => $student->user?->name ?? $student->student_name])->values();
    $pageSelection = collect(old('student_ids', []))->map(fn ($id) => (int) $id)->intersect($pageStudents->pluck('id'))->values();
    $searchFilters = array_filter($filters);
@endphp

<div class="mx-auto max-w-7xl space-y-5" x-data="{
    roster: @js($pageStudents),
    selected: @js($pageSelection),
    message: @js(old('message', '')),
    reviewing: false,
    sending: false,
    togglePage() {
        this.selected = this.selected.length === this.roster.length ? [] : this.roster.map(student => student.id);
    }
}">
    <div>
        <h2 class="text-xl font-bold text-slate-800">{{ __('Talent Search') }}</h2>
        <p class="mt-1 text-sm text-slate-600">{{ __('Find students by name, skills, interests, or cluster.') }}</p>
    </div>

    <form method="GET" action="{{ route('itc.talent-search') }}" class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        @foreach ($selectedTalents as $talent)
            <input type="hidden" name="talents[]" value="{{ $talent }}">
        @endforeach
        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <label class="min-w-0 text-sm font-medium text-slate-700">
                {{ __('Search students') }}
                <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="255" placeholder="{{ __('Name, matric number, or skill') }}" class="mt-1 block min-h-11 w-full rounded-lg border-slate-300 text-sm focus:border-violet-500 focus:ring-violet-500">
            </label>
            @foreach ([
                'programme' => ['Programme', $programmes->filter()->mapWithKeys(fn ($programme) => [$programme => $programme])],
                'year' => ['Year of Study', [1 => 'Year 1', 2 => 'Year 2', 3 => 'Year 3', 4 => 'Year 4']],
                'cluster' => ['Cluster', $clusters->pluck('cluster_name', 'id')],
            ] as $name => [$label, $options])
                <label class="min-w-0 text-sm font-medium text-slate-700">
                    {{ __($label) }}
                    <select name="{{ $name }}" class="mt-1 block min-h-11 w-full rounded-lg border-slate-300 text-sm focus:border-violet-500 focus:ring-violet-500">
                        <option value="">{{ __('All') }}</option>
                        @foreach ($options as $value => $option)
                            <option value="{{ $value }}" @selected((string) ($filters[$name] ?? '') === (string) $value)>{{ $name === 'cluster' ? $option : __($option) }}</option>
                        @endforeach
                    </select>
                </label>
            @endforeach
        </div>

        @if ($allTalents->isNotEmpty())
            <div class="mt-4 border-t border-slate-100 pt-3">
                <p class="mb-2 text-xs font-medium text-slate-600">{{ __('Filter by talent') }}</p>
                <div class="flex flex-wrap gap-1.5">
                    @foreach ($allTalents as $talent)
                        @php
                            $active = in_array($talent, $selectedTalents, true);
                            $talentFilters = $active ? array_values(array_diff($selectedTalents, [$talent])) : [...$selectedTalents, $talent];
                        @endphp
                        <a href="{{ route('itc.talent-search', $searchFilters + ['talents' => $talentFilters]) }}"
                            @if ($active) aria-current="true" @endif
                            class="inline-flex min-h-9 items-center rounded-full px-3 text-xs font-medium {{ $active ? 'bg-violet-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                            {{ $talent }}
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="mt-4 flex flex-wrap gap-2">
            <button class="gradient-primary min-h-11 rounded-lg px-4 text-sm font-semibold text-white">{{ __('Search') }}</button>
            <a href="{{ route('itc.talent-search') }}" class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-medium text-slate-700 hover:bg-slate-100">{{ __('Clear filters') }}</a>
        </div>
    </form>

    @if ($errors->has('student_ids') || $errors->has('student_ids.*') || $errors->has('message'))
        <p role="alert" class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800">{{ $errors->first('student_ids') ?: ($errors->first('student_ids.*') ?: $errors->first('message')) }}</p>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-2">
        <p class="text-sm font-medium text-slate-600">{{ $students->total() }} {{ Str::plural('student', $students->total()) }} {{ __('found') }}</p>
        @if ($students->isNotEmpty())
            <button type="button" x-cloak @click="togglePage(); reviewing = false" class="min-h-11 rounded-lg px-3 text-sm font-semibold text-violet-700 hover:bg-violet-50">
                <span x-text="selected.length === roster.length ? @js(__('Clear page selection')) : @js(__('Select this page'))"></span>
            </button>
        @endif
    </div>

    {{-- NOTIFY PANEL --}}
    <section x-cloak x-show="selected.length" aria-labelledby="notification-composer" class="space-y-3 rounded-xl border border-violet-200 bg-violet-50 p-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h3 id="notification-composer" class="text-base font-semibold text-slate-800"><span x-text="selected.length"></span> {{ __('selected on this page') }}</h3>
            <button type="button" @click="selected = []; reviewing = false" class="min-h-11 rounded px-2 text-sm font-semibold text-violet-700 hover:underline">{{ __('Clear selection') }}</button>
        </div>

        <form x-show="!reviewing" @submit.prevent="reviewing = true" class="space-y-2">
            <label for="notification-message" class="block text-sm font-medium text-slate-700">{{ __('Notification message') }}</label>
            <textarea id="notification-message" x-model="message" required maxlength="500" rows="3" class="w-full rounded-lg border-slate-300 bg-white text-sm focus:border-violet-500 focus:ring-violet-500"></textarea>
            <button type="submit" class="gradient-primary min-h-11 rounded-lg px-4 text-sm font-semibold text-white">{{ __('Review message') }}</button>
        </form>

        <form method="POST" action="{{ route('notify.students') }}" x-show="reviewing" @submit="sending = true" class="space-y-3">
            @csrf
            <template x-for="student in roster.filter(student => selected.includes(student.id))" :key="student.id">
                <input type="hidden" name="student_ids[]" :value="student.id">
            </template>
            <input type="hidden" name="message" :value="message">
            <div class="rounded-lg border border-violet-100 bg-white p-3 text-sm text-slate-700">
                <p class="font-semibold">{{ __('Recipients') }}</p>
                <p class="mt-1 break-words" x-text="roster.filter(student => selected.includes(student.id)).map(student => student.name).join(', ')"></p>
                <p class="mt-3 font-semibold">{{ __('Message') }}</p>
                <p class="mt-1 whitespace-pre-wrap break-words" x-text="message"></p>
            </div>
            <button type="button" @click="reviewing = false" class="min-h-11 rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700">{{ __('Edit message') }}</button>
            <button type="submit" :disabled="sending" class="gradient-primary min-h-11 rounded-lg px-4 text-sm font-semibold text-white disabled:opacity-60">{{ __('Send notification') }}</button>
        </form>
    </section>

    @if ($students->isEmpty())
        <p class="rounded-xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-600">{{ __('No students found matching your criteria.') }}</p>
    @else
        <div class="hidden overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm md:block">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-slate-600">
                    <tr>
                        <th scope="col" class="px-4 py-3"><span class="sr-only">{{ __('Select') }}</span></th>
                        @foreach (['Student', 'Programme', 'Cluster', 'Talent and Skills', 'Points'] as $heading)
                            <th scope="col" class="px-4 py-3 font-medium">{{ __($heading) }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($students as $student)
                        <tr>
                            <td class="px-4 py-3">
                                <input type="checkbox" value="{{ $student->id }}" x-model.number="selected" @change="reviewing = false"
                                    aria-label="Select {{ $student->user?->name ?? $student->matric_no }}" class="rounded border-slate-300 text-violet-600 focus:ring-violet-500">
                            </td>
                            <td class="px-4 py-3">
                                <p class="font-semibold text-slate-800">{{ $student->user?->name ?? $student->student_name }}</p>
                                <p class="text-xs text-slate-600">{{ $student->matric_no }}</p>
                            </td>
                            <td class="px-4 py-3 text-slate-700">{{ $student->programme }} {{ __('· Year') }} {{ $student->year }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $student->cluster?->cluster_name ?? __('Unassigned') }}</td>
                            <td class="px-4 py-3">@include('itc._student-talents', ['student' => $student])</td>
                            <td class="px-4 py-3 font-semibold text-violet-700">{{ (int) $student->approved_points }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <ul class="space-y-3 md:hidden">
            @foreach ($students as $student)
                <li class="space-y-2 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                    <label class="flex min-h-11 items-start gap-3 text-sm font-semibold text-slate-800">
                        <input type="checkbox" value="{{ $student->id }}" x-model.number="selected" @change="reviewing = false" class="mt-0.5 rounded border-slate-300 text-violet-600 focus:ring-violet-500">
                        <span class="min-w-0 break-words">
                            {{ $student->user?->name ?? $student->student_name }}
                            <span class="block text-xs font-normal text-slate-600">{{ $student->matric_no }}</span>
                        </span>
                    </label>
                    <p class="break-words text-xs text-slate-600">{{ $student->programme }} {{ __('· Year') }} {{ $student->year }}</p>
                    <p class="break-words text-xs text-slate-600">{{ $student->cluster?->cluster_name ?? __('Unassigned') }} · {{ (int) $student->approved_points }} {{ __('points') }}</p>
                    @include('itc._student-talents', ['student' => $student])
                </li>
            @endforeach
        </ul>
        {{ $students->links() }}
    @endif
</div>
@endsection
