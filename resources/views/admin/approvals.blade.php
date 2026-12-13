@extends('layouts.talentsys')

@section('title', __('Achievement Approvals'))

@section('content')
<div class="max-w-7xl mx-auto space-y-5" x-data="{ selected: [], pageIds: @js($achievements->modelKeys()) }">
    <div>
        <h2 class="text-xl font-bold text-slate-800">{{ __('Achievement Approvals') }}</h2>
        <p class="mt-1 text-sm text-slate-500">{{ __('Lecturer-verified and direct self-submissions ready for your decision.') }}</p>
    </div>


    <!-- Filters -->
    @include('admin.approvals-filters')

    @if($errors->any())
        <div role="alert" class="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>
    @endif

    <!-- Bulk Actions -->
    @if($achievements->isNotEmpty())
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-sm">
            <label class="inline-flex min-h-10 items-center gap-2 text-sm font-medium text-slate-700">
                <input type="checkbox" class="rounded border-slate-300 text-violet-600 focus:ring-violet-500"
                    :checked="selected.length === pageIds.length"
                    @change="selected = $event.target.checked ? pageIds.map(String) : []">
                {{ __('Select page') }}
            </label>
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-xs text-slate-500" x-text="selected.length + ' selected'"></span>
                <button type="button" :disabled="selected.length === 0" @click="$refs.bulkApprove.showModal()"
                    class="min-h-10 rounded-lg bg-emerald-600 px-3 text-xs font-semibold text-white hover:bg-emerald-700 disabled:opacity-50">{{ __('Approve selected') }}</button>
                <button type="button" :disabled="selected.length === 0" @click="$refs.bulkReject.showModal()"
                    class="min-h-10 rounded-lg bg-red-50 px-3 text-xs font-semibold text-red-700 hover:bg-red-100 disabled:opacity-50">{{ __('Reject selected') }}</button>
            </div>
        </div>

        @foreach(['approve' => 'Approve', 'reject' => 'Reject'] as $action => $label)
            <dialog x-ref="{{ $action === 'approve' ? 'bulkApprove' : 'bulkReject' }}"
                aria-labelledby="bulk-{{ $action }}-title" class="w-[calc(100%-2rem)] max-w-md rounded-xl bg-white p-5 shadow-xl backdrop:bg-slate-900/50">
                <form method="POST" action="{{ route('coordinator.approvals.bulk-'.$action) }}" class="space-y-4">
                    @csrf
                    <div>
                        <h3 id="bulk-{{ $action }}-title" class="font-bold text-slate-800">{{ __($label) }} {{ __('selected achievements') }}</h3>
                        <p class="mt-1 text-sm text-slate-600" x-text="selected.length + ' achievements selected'"></p>
                    </div>
                    <template x-for="id in selected" :key="id">
                        <input type="hidden" name="ids[]" :value="id">
                    </template>
                    @if($action === 'reject')
                        <div>
                            <label for="bulk-rejection-reason" class="block text-sm font-medium text-slate-700">{{ __('Reason for all selected achievements') }}</label>
                            <textarea id="bulk-rejection-reason" name="rejection_reason" required maxlength="1000" rows="3"
                                class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-red-500 focus:ring-red-500"></textarea>
                        </div>
                    @endif
                    <div class="flex flex-wrap justify-end gap-2">
                        <button type="button" @click="$el.closest('dialog').close()" class="min-h-10 rounded-lg border border-slate-200 px-4 text-sm font-medium text-slate-700">{{ __('Cancel') }}</button>
                        <button @class(['min-h-10 rounded-lg px-4 text-sm font-semibold text-white', 'bg-emerald-600 hover:bg-emerald-700' => $action === 'approve', 'bg-red-600 hover:bg-red-700' => $action === 'reject'])>
                            {{ __($label) }} {{ __('selected') }}
                        </button>
                    </div>
                </form>
            </dialog>
        @endforeach
    @endif

    <div class="space-y-3">
        @forelse($achievements as $achievement)
            <article class="grid gap-4 rounded-xl border border-slate-200 bg-white p-4 shadow-sm md:grid-cols-[auto_minmax(0,1.3fr)_minmax(0,1fr)_auto]">
                <label class="flex items-center gap-2 self-start text-sm text-slate-600">
                    <input type="checkbox" value="{{ $achievement->id }}" x-model="selected"
                        class="rounded border-slate-300 text-violet-600 focus:ring-violet-500">
                    <span class="md:sr-only">{{ __('Select') }} <span class="sr-only">{{ $achievement->title }}</span></span>
                </label>
                <div class="min-w-0">
                    <h3 class="font-semibold text-slate-800 break-words">{{ $achievement->title }}</h3>
                    <div class="mt-1 flex items-center gap-2">
                        <x-profile-avatar :student="$achievement->student" :lazy="true" class="h-8 w-8 rounded-full text-xs" />
                        <p class="min-w-0 break-words text-sm text-slate-600">{{ $achievement->student?->user?->name }} · {{ $achievement->student?->matric_no }}</p>
                    </div>
                    <p class="text-xs text-slate-500">{{ $achievement->student?->programme }}</p>
                    <p class="mt-2 text-xs text-slate-600">{{ $achievement->category?->displayName() ?? __('Uncategorised') }} · {{ __(ucfirst($achievement->level)) }} · {{ $achievement->outcome?->label() ?? __('Participation') }} · {{ $achievement->approvalScore() }} {{ __('points on approval') }}</p>
                    @if($achievement->isDirectCoordinatorReview() && ($achievement->event_name || $achievement->organizer || $achievement->date_achieved))
                        <p class="mt-1 break-words text-xs text-slate-600">{{ implode(' · ', array_filter([$achievement->event_name, $achievement->organizer, $achievement->date_achieved?->locale(app()->getLocale())->translatedFormat('d M Y')])) }}</p>
                    @endif
                    @if($achievement->description)
                        <p class="mt-2 whitespace-pre-line break-words text-sm text-slate-600">{{ $achievement->description }}</p>
                    @endif
                </div>
                <div>
                    @if($achievement->isDirectCoordinatorReview())
                        <p class="text-sm font-semibold text-violet-700">{{ __('Direct Coordinator Review') }}</p>
                        @if($achievement->programme_contact_phone)
                            <p class="mt-1 text-xs text-slate-600">
                                {{ __('Programme contact number') }}
                                <span class="block font-medium text-slate-800" dir="ltr">{{ $achievement->programme_contact_phone }}</span>
                            </p>
                        @endif
                    @else
                        <p class="text-sm font-semibold text-emerald-700">{{ __('Lecturer verified') }}</p>
                        <p class="text-xs text-slate-600">{{ $achievement->lecturerReviewer?->name ?? __('Lecturer') }} · {{ $achievement->lecturer_reviewed_at?->locale(app()->getLocale())->translatedFormat('d M Y') ?? __('Date unavailable') }}</p>
                        @if($achievement->lecturer_notes)
                            <p class="mt-1 break-words text-xs text-slate-600">{{ $achievement->lecturer_notes }}</p>
                        @endif
                    @endif
                    <!-- Evidence -->
                    <div class="mt-2 flex flex-wrap gap-x-3 gap-y-1 text-xs font-semibold text-violet-700">
                        @if($achievement->certificate)
                            <a href="{{ asset('storage/'.$achievement->certificate) }}" target="_blank" rel="noopener" class="hover:underline">{{ __('Open certificate') }}</a>
                        @endif
                        <x-event-photo-links :paths="$achievement->eventPhotos()" />
                        @if(!$achievement->hasEvidence())
                            <span class="font-normal text-slate-500">{{ __('No evidence attached') }}</span>
                        @endif
                    </div>
                    @include('admin.approvals-reassignments', ['reassignments' => $achievement->lecturerReassignments])
                </div>
                <div class="flex flex-wrap items-start gap-2">
                    <form method="POST" action="{{ route('coordinator.achievements.approve', $achievement) }}">
                        @csrf
                        <button class="min-h-10 rounded-lg bg-emerald-600 px-3 text-sm font-semibold text-white hover:bg-emerald-700">{{ __('Approve') }}</button>
                    </form>
                    <button type="button" @click="document.getElementById('reject-achievement-{{ $achievement->id }}').showModal()"
                        class="min-h-10 rounded-lg bg-red-50 px-3 text-sm font-semibold text-red-700 hover:bg-red-100">{{ __('Reject') }}</button>
                    <dialog id="reject-achievement-{{ $achievement->id }}" aria-labelledby="reject-title-{{ $achievement->id }}"
                        class="w-[calc(100%-2rem)] max-w-md rounded-xl bg-white p-5 shadow-xl backdrop:bg-slate-900/50">
                        <form method="POST" action="{{ route('coordinator.achievements.reject', $achievement) }}" class="space-y-4">
                            @csrf
                            <h4 id="reject-title-{{ $achievement->id }}" class="font-bold text-slate-800">{{ __('Reject') }} {{ $achievement->title }}</h4>
                            <div>
                                <label for="reason-{{ $achievement->id }}" class="block text-sm font-medium text-slate-700">{{ __('Reason shown to the student') }}</label>
                                <textarea id="reason-{{ $achievement->id }}" name="rejection_reason" required maxlength="1000" rows="3"
                                    class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-red-500 focus:ring-red-500"></textarea>
                            </div>
                            <div class="flex flex-wrap justify-end gap-2">
                                <button type="button" @click="$el.closest('dialog').close()" class="min-h-10 rounded-lg border border-slate-200 px-4 text-sm font-medium text-slate-700">{{ __('Cancel') }}</button>
                                <button class="min-h-10 rounded-lg bg-red-600 px-4 text-sm font-semibold text-white hover:bg-red-700">{{ __('Reject achievement') }}</button>
                            </div>
                        </form>
                    </dialog>
                </div>
            </article>
        @empty
            <p class="rounded-xl border border-slate-200 bg-white px-4 py-10 text-center text-sm text-slate-500">{{ __('No achievements awaiting your approval.') }}</p>
        @endforelse

        {{ $achievements->links() }}
    </div>
</div>
@endsection
