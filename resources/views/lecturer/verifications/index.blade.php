@extends('layouts.talentsys')

@section('title', __('Pending Verifications'))

@section('content')
<div class="max-w-6xl mx-auto space-y-6" x-data="{
    selected: [],
    allSelected: false,
    previewOpen: false,
    previewTitle: '',
    previewUrl: '',
    isPdf: false,
    bulkVerifyModal: false,
    bulkRejectModal: false,
    bulkNotes: '',
    bulkReason: '',
    toggleAll(ids) {
        if (this.allSelected) {
            this.selected = [];
            this.allSelected = false;
        } else {
            this.selected = [...ids];
            this.allSelected = true;
        }
    },
    openPreview(title, url) {
        this.previewTitle = title;
        this.previewUrl = url;
        this.isPdf = url.toLowerCase().endsWith('.pdf');
        this.previewOpen = true;
    }
}">

    <!-- HEADER & NAVIGATION TABS -->
    <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-4">
        <div>
            <h2 class="text-xl font-bold text-slate-800 flex items-center gap-2">
                <i data-lucide="clipboard-check" class="w-6 h-6 text-violet-600"></i>
                {{ __('Verification Inbox') }}
            </h2>
            <p class="text-xs sm:text-sm text-slate-500">{{ __('Stage-1 review and proof validation for student submissions.') }}</p>
        </div>

        <!-- TABS -->
        <div class="flex items-center gap-2 bg-slate-100 p-1 rounded-xl text-xs font-medium">
            <a href="{{ route('lecturer.verifications.index') }}" class="px-3 py-1.5 rounded-lg bg-white shadow-sm text-violet-700 font-semibold flex items-center gap-1.5">
                <i data-lucide="calendar" class="w-3.5 h-3.5"></i>
                {{ __('Activities') }}
                <span class="px-1.5 py-0.2 rounded-full text-[10px] bg-violet-100 text-violet-800 font-bold">{{ $pending->total() }}</span>
            </a>
            <a href="{{ route('lecturer.achievement-verifications.index') }}" class="px-3 py-1.5 rounded-lg text-slate-600 hover:text-slate-900 transition flex items-center gap-1.5">
                <i data-lucide="trophy" class="w-3.5 h-3.5"></i>
                {{ __('Self-Achievements') }}
            </a>
            <a href="{{ route('lecturer.verifications.history') }}" class="px-3 py-1.5 rounded-lg text-slate-600 hover:text-slate-900 transition flex items-center gap-1.5">
                <i data-lucide="history" class="w-3.5 h-3.5"></i>
                {{ __('History') }}
            </a>
        </div>
    </div>

    @if(session('success'))
    <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm flex items-center gap-2">
        <i data-lucide="check-circle" class="w-4 h-4 text-emerald-600 flex-shrink-0"></i>
        <span>{{ session('success') }}</span>
    </div>
    @endif

    <form method="GET" action="{{ route('lecturer.verifications.index') }}" class="flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 bg-white p-3 sm:p-4">
        <div class="min-w-0 w-full sm:max-w-xs">
            <label for="activity-filter" class="mb-1 block text-xs font-medium text-slate-700">{{ __('Activity') }}</label>
            <select id="activity-filter" name="activity" class="w-full rounded-lg border-slate-300 text-sm focus:border-violet-500 focus:ring-violet-500">
                <option value="">{{ __('All activities') }}</option>
                @foreach($activities as $id => $name)
                    <option value="{{ $id }}" @selected($activityId === (int) $id)>{{ $name }}</option>
                @endforeach
            </select>
        </div>
        <button class="rounded-lg bg-violet-600 px-4 py-2 text-sm font-medium text-white hover:bg-violet-700">{{ __('Filter') }}</button>
        @if($activityId)
            <a href="{{ route('lecturer.verifications.index') }}" class="rounded-lg px-2 py-2 text-sm font-medium text-violet-600 hover:text-violet-700">{{ __('Clear Filter') }}</a>
        @endif
    </form>

    @if($pending->count() > 0)
    @php
        $pendingIds = $pending->pluck('id')->toArray();
    @endphp

    <!-- BATCH ACTION FLOATING TOOLBAR -->
    <div x-show="selected.length > 0" 
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 -translate-y-2"
         x-transition:enter-end="opacity-100 translate-y-0"
         class="sticky top-20 z-20 bg-gradient-to-r from-violet-600 to-indigo-700 text-white rounded-xl shadow-lg p-3 sm:p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-center gap-2">
            <span class="w-7 h-7 rounded-full bg-white/20 flex items-center justify-center font-bold text-xs" x-text="selected.length"></span>
            <span class="text-sm font-medium">{{ __('Student participations selected') }}</span>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" @click="bulkVerifyModal = true" class="px-3 py-1.5 rounded-lg bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-semibold shadow transition flex items-center gap-1.5">
                <i data-lucide="check" class="w-3.5 h-3.5"></i>
                {{ __('Verify Selected (') }}<span x-text="selected.length"></span>)
            </button>
            <button type="button" @click="bulkRejectModal = true" class="px-3 py-1.5 rounded-lg bg-white/10 hover:bg-red-500/80 text-white text-xs font-semibold transition flex items-center gap-1.5">
                <i data-lucide="x" class="w-3.5 h-3.5"></i>
                {{ __('Reject Selected') }}
            </button>
            <button type="button" @click="selected = []; allSelected = false" class="px-2.5 py-1.5 rounded-lg text-white/70 hover:text-white text-xs transition">
                {{ __('Clear') }}
            </button>
        </div>
    </div>

    <!-- SELECT ALL BAR -->
    <div class="flex items-center justify-between bg-white px-4 py-2.5 rounded-xl border border-slate-200 text-xs text-slate-600">
        <label class="flex items-center gap-2 cursor-pointer select-none">
            <input type="checkbox" 
                   :checked="allSelected" 
                   @change="toggleAll({{ json_encode($pendingIds) }})"
                   class="rounded text-violet-600 focus:ring-violet-500 border-slate-300 w-4 h-4">
            <span class="font-medium">{{ __('Select All on Page (') }}{{ $pending->count() }})</span>
        </label>
        <span class="text-slate-400">{{ __('Total awaiting your review:') }} {{ $pending->total() }}</span>
    </div>

    <!-- PARTICIPATION CARDS LIST -->
    <div class="grid grid-cols-1 gap-3">
        @foreach($pending as $p)
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4 sm:p-5 hover:shadow-md transition relative group"
             :class="{ 'ring-2 ring-violet-500 bg-violet-50/20': selected.includes({{ $p->id }}) }">
            <div class="grid grid-cols-[auto_minmax(0,1fr)] items-start gap-3 sm:flex">
                <!-- Checkbox -->
                <div class="pt-1">
                    <input type="checkbox" 
                           :value="{{ $p->id }}" 
                           x-model="selected"
                           class="rounded text-violet-600 focus:ring-violet-500 border-slate-300 w-4 h-4">
                </div>

                <!-- Info -->
                <div class="flex-1 min-w-0">
                    <div class="flex flex-wrap items-center gap-2 mb-1.5">
                        <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-amber-100 text-amber-700">
                            {{ __('Stage 1: Awaiting Lecturer') }}
                        </span>
                        <x-review-wait :since="$p->updated_at ?? $p->created_at" />
                        @if($p->participation_role)
                            <span class="px-2 py-0.5 rounded-full text-[11px] bg-slate-100 text-slate-600 font-medium">{{ __('Role:') }} {{ $p->participation_role }}</span>
                        @endif
                    </div>

                    <h3 class="text-base font-semibold text-slate-800 leading-snug">{{ $p->activity->activity_name }}</h3>
                    
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-500 mt-1.5">
                        <span class="flex items-center gap-1 font-medium text-slate-700">
                            <i data-lucide="user" class="w-3.5 h-3.5 text-violet-500"></i>
                            {{ $p->student->user->name }}
                            <span class="text-slate-400 font-normal">({{ $p->student->matric_no }})</span>
                        </span>
                        <span class="flex items-center gap-1">
                            <i data-lucide="calendar" class="w-3.5 h-3.5 text-slate-400"></i>
                            {{ $p->activity->activity_date->locale(app()->getLocale())->translatedFormat('d M Y') }}
                        </span>
                        @if($p->student->programme)
                        <span class="text-slate-400">· {{ $p->student->programme }} {{ __('(Yr') }} {{ $p->student->year }})</span>
                        @endif
                        <span>{{ $p->outcome?->label() ?? __('Participation') }} · {{ $p->approvalScore() }} {{ __('points on approval') }}</span>
                    </div>

                    <!-- PROOF DOCUMENTS & INLINE PREVIEW BUTTONS -->
                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        @if($p->certificate_path)
                            <button type="button" 
                                    @click="openPreview('Certificate — {{ addslashes($p->student->user->name) }}', '{{ asset('storage/'.$p->certificate_path) }}')"
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-medium bg-violet-50 text-violet-700 hover:bg-violet-100 transition">
                                <i data-lucide="file-text" class="w-3.5 h-3.5"></i>
                                {{ __('View Certificate') }}
                            </button>
                        @endif

                        @if($p->event_photo_path)
                            <button type="button" 
                                    @click="openPreview('Event Photo — {{ addslashes($p->student->user->name) }}', '{{ asset('storage/'.$p->event_photo_path) }}')"
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-medium bg-indigo-50 text-indigo-700 hover:bg-indigo-100 transition">
                                <i data-lucide="image" class="w-3.5 h-3.5"></i>
                                {{ __('View Event Photo') }}
                            </button>
                        @endif

                        @if(!$p->certificate_path && !$p->event_photo_path)
                            <span class="text-xs text-slate-400 italic">{{ __('No files attached') }}</span>
                        @endif
                    </div>
                </div>

                <!-- ACTIONS -->
                <div class="col-start-2 flex flex-wrap items-center gap-2 sm:shrink-0">
                    <form method="POST" action="{{ route('lecturer.verifications.verify', $p) }}" class="inline">
                        @csrf
                        <button type="submit" class="flex min-h-11 items-center gap-1 rounded-lg bg-emerald-500 px-3 text-xs font-medium text-white transition hover:bg-emerald-600">
                            <i data-lucide="check" class="w-3.5 h-3.5"></i>
                            <span>{{ __('Verify') }}</span>
                        </button>
                    </form>
                    <a href="{{ route('lecturer.verifications.show', $p) }}" class="inline-flex min-h-11 items-center rounded-lg border border-slate-200 px-3 text-xs font-medium text-slate-700 transition hover:bg-slate-50">
                        {{ __('Details') }}
                    </a>
                </div>
            </div>
        </div>
        @endforeach
    </div>

    <div>{{ $pending->links() }}</div>

    @else
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-12 text-center text-slate-400">
        <div class="w-16 h-16 rounded-full bg-emerald-50 text-emerald-500 flex items-center justify-center mx-auto mb-3">
            <i data-lucide="check-circle" class="w-8 h-8"></i>
        </div>
        <p class="font-bold text-slate-700 text-base">{{ __('All Caught Up!') }}</p>
        <p class="text-sm mt-1">{{ __('There are no pending activity participations requiring your verification right now.') }}</p>
        <a href="{{ route('lecturer.verifications.history') }}" class="inline-flex items-center gap-1.5 text-xs text-violet-600 hover:text-violet-700 font-semibold mt-4">
            <i data-lucide="history" class="w-3.5 h-3.5"></i> {{ __('View Verification History') }}
        </a>
    </div>
    @endif

    <!-- INLINE DOCUMENT PREVIEW MODAL -->
    <div x-show="previewOpen" 
         x-cloak
         class="fixed inset-0 z-50 overflow-y-auto"
         aria-labelledby="modal-title" role="dialog" aria-modal="true"
         @keydown.escape.window="previewOpen = false">
        <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <!-- Backdrop -->
            <div x-show="previewOpen" 
                 x-transition:enter="ease-out duration-300" 
                 x-transition:enter-start="opacity-0" 
                 x-transition:enter-end="opacity-100" 
                 x-transition:leave="ease-in duration-200" 
                 x-transition:leave-start="opacity-100" 
                 x-transition:leave-end="opacity-0" 
                 class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity" 
                 @click="previewOpen = false"></div>

            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

            <!-- Modal Content -->
            <div x-show="previewOpen" 
                 x-transition:enter="ease-out duration-300" 
                 x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" 
                 x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100" 
                 x-transition:leave="ease-in duration-200" 
                 x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100" 
                 x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" 
                 class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-3xl sm:w-full">
                
                <div class="bg-slate-50 px-5 py-3.5 border-b border-slate-200 flex items-center justify-between">
                    <h3 class="text-sm font-bold text-slate-800" x-text="previewTitle"></h3>
                    <div class="flex items-center gap-2">
                        <a :href="previewUrl" target="_blank" class="text-xs text-violet-600 hover:text-violet-700 font-medium flex items-center gap-1">
                            <i data-lucide="external-link" class="w-3.5 h-3.5"></i> {{ __('Open in New Tab') }}
                        </a>
                        <button type="button" @click="previewOpen = false" class="text-slate-400 hover:text-slate-600 p-1">
                            <i data-lucide="x" class="w-5 h-5"></i>
                        </button>
                    </div>
                </div>

                <div class="p-4 sm:p-6 bg-slate-900/5 flex items-center justify-center min-h-[300px] max-h-[75vh] overflow-auto">
                    <template x-if="!isPdf">
                        <img :src="previewUrl" alt="{{ __('Proof Document') }}" class="max-w-full max-h-[70vh] rounded-lg shadow-sm object-contain">
                    </template>
                    <template x-if="isPdf">
                        <iframe :src="previewUrl" class="w-full h-[65vh] rounded-lg border border-slate-200" frameborder="0"></iframe>
                    </template>
                </div>

                <div class="bg-slate-50 px-5 py-3 border-t border-slate-200 flex justify-end">
                    <button type="button" @click="previewOpen = false" class="px-4 py-2 rounded-lg bg-slate-200 text-slate-700 text-xs font-semibold hover:bg-slate-300 transition">
                        {{ __('Close Preview') }}
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- BATCH VERIFY MODAL -->
    <div x-show="bulkVerifyModal" 
         x-cloak 
         class="fixed inset-0 z-50 overflow-y-auto"
         @keydown.escape.window="bulkVerifyModal = false">
        <div class="flex items-center justify-center min-h-screen px-4">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" @click="bulkVerifyModal = false"></div>
            <div class="relative bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-4">
                <div class="w-12 h-12 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center">
                    <i data-lucide="check-check" class="w-6 h-6"></i>
                </div>
                <div>
                    <h3 class="text-lg font-bold text-slate-800">{{ __('Verify Selected Submissions') }}</h3>
                    <p class="text-xs text-slate-500 mt-1">
                        {{ __('You are verifying') }} <strong class="text-slate-800" x-text="selected.length"></strong> {{ __('student participation(s). They will be forwarded to the Coordinator for final Stage-2 approval and scoring.') }}
                    </p>
                </div>
                <form method="POST" action="{{ route('lecturer.verifications.bulk-verify') }}">
                    @csrf
                    <template x-for="id in selected" :key="id">
                        <input type="hidden" name="ids[]" :value="id">
                    </template>
                    <div class="mb-4">
                        <label class="block text-xs font-medium text-slate-700 mb-1">{{ __('Verification Notes (optional)') }}</label>
                        <textarea name="verification_notes" x-model="bulkNotes" rows="2" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 focus:ring-2 focus:ring-emerald-500 outline-none resize-none" placeholder="{{ __('e.g. Verified attendance and certificates.') }}"></textarea>
                    </div>
                    <div class="flex items-center justify-end gap-2">
                        <button type="button" @click="bulkVerifyModal = false" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-lg">{{ __('Cancel') }}</button>
                        <button type="submit" class="px-4 py-2 text-xs font-semibold text-white bg-emerald-500 hover:bg-emerald-600 rounded-lg shadow">{{ __('Confirm & Verify All') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- BATCH REJECT MODAL -->
    <div x-show="bulkRejectModal" 
         x-cloak 
         class="fixed inset-0 z-50 overflow-y-auto"
         @keydown.escape.window="bulkRejectModal = false">
        <div class="flex items-center justify-center min-h-screen px-4">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" @click="bulkRejectModal = false"></div>
            <div class="relative bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-4">
                <div class="w-12 h-12 rounded-full bg-red-100 text-red-600 flex items-center justify-center">
                    <i data-lucide="alert-triangle" class="w-6 h-6"></i>
                </div>
                <div>
                    <h3 class="text-lg font-bold text-slate-800">{{ __('Reject Selected Submissions') }}</h3>
                    <p class="text-xs text-slate-500 mt-1">
                        {{ __('You are rejecting') }} <strong class="text-slate-800" x-text="selected.length"></strong> {{ __('student submission(s). Students will be notified and given your reason.') }}
                    </p>
                </div>
                <form method="POST" action="{{ route('lecturer.verifications.bulk-reject') }}">
                    @csrf
                    <template x-for="id in selected" :key="id">
                        <input type="hidden" name="ids[]" :value="id">
                    </template>
                    <div class="mb-4">
                        <label class="block text-xs font-medium text-slate-700 mb-1">{{ __('Rejection Reason') }} <span class="text-red-500">*</span></label>
                        <textarea name="rejection_reason" x-model="bulkReason" required rows="3" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 focus:ring-2 focus:ring-red-500 outline-none resize-none" placeholder="{{ __('Explain what is missing or incorrect...') }}"></textarea>
                    </div>
                    <div class="flex items-center justify-end gap-2">
                        <button type="button" @click="bulkRejectModal = false" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-lg">{{ __('Cancel') }}</button>
                        <button type="submit" class="px-4 py-2 text-xs font-semibold text-white bg-red-500 hover:bg-red-600 rounded-lg shadow">{{ __('Reject Selected') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

</div>
@endsection
