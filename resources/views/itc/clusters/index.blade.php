@extends('layouts.talentsys')

@section('title', __('Talent Clusters'))

@section('content')
<div class="mx-auto max-w-7xl space-y-5">
    <h2 class="text-xl font-bold text-slate-800">{{ __('Talent Clusters') }}</h2>

    <div class="grid items-start gap-5 lg:grid-cols-3">
        <section id="cluster-form" aria-labelledby="cluster-form-title" class="scroll-mt-24 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <h3 id="cluster-form-title" class="text-base font-semibold text-slate-800">{{ $editingCluster ? __('Edit Cluster') : __('Add Cluster') }}</h3>
            <form method="POST" action="{{ $editingCluster ? route('itc.clusters.update', $editingCluster) : route('itc.clusters.store') }}" class="mt-4 space-y-3">
                @csrf
                @if ($editingCluster) @method('PUT') @endif
                <label class="block text-sm font-medium text-slate-700" for="cluster_name">{{ __('Cluster name') }}</label>
                <input id="cluster_name" name="cluster_name" type="text" required maxlength="255" value="{{ old('cluster_name', $editingCluster?->cluster_name) }}"
                    class="min-h-11 w-full rounded-lg border-slate-300 text-sm focus:border-violet-500 focus:ring-violet-500"
                    @error('cluster_name') aria-invalid="true" aria-describedby="cluster-name-error" @enderror>
                @error('cluster_name') <p id="cluster-name-error" role="alert" class="text-xs text-red-700">{{ $message }}</p> @enderror
                <label class="block text-sm font-medium text-slate-700" for="description">{{ __('Description (optional)') }}</label>
                <textarea id="description" name="description" rows="3" class="w-full rounded-lg border-slate-300 text-sm focus:border-violet-500 focus:ring-violet-500">{{ old('description', $editingCluster?->description) }}</textarea>
                @error('description') <p role="alert" class="text-xs text-red-700">{{ $message }}</p> @enderror
                <div class="flex flex-wrap gap-2">
                    <button class="gradient-primary min-h-11 rounded-lg px-4 text-sm font-semibold text-white">{{ $editingCluster ? __('Save Changes') : __('Add Cluster') }}</button>
                    @if ($editingCluster)
                        <a href="{{ route('itc.clusters.index') }}" class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-medium text-slate-700 hover:bg-slate-100">{{ __('Cancel') }}</a>
                    @endif
                </div>
            </form>
        </section>

        <section aria-labelledby="cluster-list-title" class="space-y-3 lg:col-span-2">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h3 id="cluster-list-title" class="text-base font-semibold text-slate-800">{{ __('Cluster List') }}</h3>
                <p class="text-sm text-slate-600">{{ $clusters->count() }} {{ Str::plural('cluster', $clusters->count()) }}</p>
            </div>
            <ul class="space-y-3">
                @forelse ($clusters as $cluster)
                    <li class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <h4 class="min-w-0 break-words text-sm font-semibold text-slate-800">{{ $cluster->cluster_name }}</h4>
                            <span class="rounded-full bg-violet-100 px-2 py-0.5 text-xs font-medium text-violet-800">{{ $cluster->student_profiles_count }} {{ Str::plural('student', $cluster->student_profiles_count) }}</span>
                        </div>
                        @if ($cluster->description)
                            <p class="mt-1 break-words text-sm text-slate-600">{{ $cluster->description }}</p>
                        @endif
                        <div class="mt-2 flex flex-wrap items-center gap-x-4 text-sm font-semibold">
                            <a href="{{ route('itc.talent-search', ['cluster' => $cluster->id]) }}" class="inline-flex min-h-11 items-center gap-1.5 text-violet-700 hover:underline">
                                <i data-lucide="users" class="h-4 w-4" aria-hidden="true"></i> {{ __('View Students') }}
                            </a>
                            <a href="{{ route('itc.clusters.index', ['edit' => $cluster->id]) }}#cluster-form" class="inline-flex min-h-11 items-center text-violet-700 hover:underline">{{ __('Edit') }}</a>
                            <form method="POST" action="{{ route('itc.clusters.destroy', $cluster) }}"
                                onsubmit="return confirm(@js('Delete this cluster? '.$cluster->student_profiles_count.' assigned '.Str::plural('student', $cluster->student_profiles_count).' will become unassigned.'))">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="min-h-11 text-red-700 hover:underline">{{ __('Delete') }}</button>
                            </form>
                        </div>
                    </li>
                @empty
                    <li class="rounded-xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-600">{{ __('No clusters yet.') }}</li>
                @endforelse
            </ul>
        </section>
    </div>
</div>
@endsection
