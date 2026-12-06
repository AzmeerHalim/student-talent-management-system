<section id="auth-intro" data-language-state="motionPaused" class="auth-intro relative isolate flex flex-col justify-center overflow-hidden bg-indigo-950 px-5 pb-6 pt-[calc(1.5rem+env(safe-area-inset-top))] text-white sm:px-10 lg:px-12 lg:py-14 xl:px-20"
    aria-labelledby="intro-heading" x-data="{ motionPaused: false }" :data-motion="motionPaused ? 'paused' : 'playing'">
    <div class="mx-auto w-full max-w-lg">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <span class="gradient-card flex h-11 w-11 shrink-0 items-center justify-center rounded-xl shadow-lg ring-1 ring-inset ring-white/20 lg:h-12 lg:w-12">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M22 10v3M2.4 10.8a1 1 0 0 1 0-1.6l8.7-4a2 2 0 0 1 1.8 0l8.7 4a1 1 0 0 1 0 1.6l-8.7 4a2 2 0 0 1-1.8 0zM6 12.5V16a6 3 0 0 0 12 0v-3.5"/>
                    </svg>
                </span>
                <div>
                    <p class="text-base font-bold leading-tight tracking-tight lg:text-lg">TalentSys</p>
                    <p class="mt-0.5 text-xs font-medium text-violet-200">FSKTM · UTHM</p>
                </div>
            </div>
            <div class="flex shrink-0 items-center gap-2">
                <x-theme-toggle />
                <x-language-switch />
                <button type="button" x-cloak @click="motionPaused = !motionPaused"
                    :aria-label="motionPaused ? @js(__('Play animation')) : @js(__('Pause animation'))"
                    class="inline-flex min-h-11 shrink-0 items-center gap-2 rounded-full border border-white/20 bg-white/5 px-3.5 text-xs font-medium text-white transition-colors hover:bg-white/15 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white motion-reduce:hidden">
                    <svg x-show="!motionPaused" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <rect x="6" y="4" width="4" height="16" rx="1"/><rect x="14" y="4" width="4" height="16" rx="1"/>
                    </svg>
                    <svg x-show="motionPaused" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true">
                        <path d="m6 4 14 8-14 8z"/>
                    </svg>
                    <span class="hidden sm:inline" x-text="motionPaused ? @js(__('Play')) : @js(__('Pause'))">{{ __('Pause') }}</span>
                </button>
            </div>
        </div>

        {{ $slot }}
    </div>
</section>
