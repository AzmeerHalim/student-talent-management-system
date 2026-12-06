<div class="flex flex-wrap items-center gap-x-3 text-xs font-semibold">
    <a href="{{ route('itc.activities.edit', $activity) }}" class="inline-flex min-h-11 items-center text-violet-700 hover:underline">{{ __('Edit') }}</a>
    @if ($activity->getTalentsArray() !== [])
        <a href="{{ route('itc.activities.show', $activity) }}#invitations" class="inline-flex min-h-11 items-center text-violet-700 hover:underline">{{ __('Preview invitations') }}</a>
    @endif
    @if ($activity->participations_count === 0)
        <form method="POST" action="{{ route('itc.activities.destroy', $activity) }}" onsubmit="return confirm(@js(__('Delete this activity?')))">
            @csrf
            @method('DELETE')
            <button class="min-h-11 text-red-700 hover:underline">{{ __('Delete') }}</button>
        </form>
    @endif
</div>
