<div id="comment-{{ $comment->id }}" class="flex gap-3">
    <div class="grid size-9 shrink-0 place-items-center rounded-full bg-ink-200 text-xs font-semibold text-ink-700">{{ $comment->user?->initials() ?? '?' }}</div>
    <div class="min-w-0 flex-1">
        <div class="flex flex-wrap items-baseline gap-x-2 text-sm">
            <span class="font-semibold text-ink-900">{{ $comment->user?->name ?? 'Former member' }}</span>
            @if ($comment->user?->callsign)<span class="font-mono text-xs text-ink-500">{{ $comment->user->callsign }}</span>@endif
            <span class="text-xs text-ink-400" title="{{ $comment->created_at->format('M j, Y g:i a') }}">{{ $comment->created_at->diffForHumans() }}</span>
            @if ($comment->canBeDeletedBy(auth()->user()))
                <form method="POST" action="{{ route('comments.destroy', $comment) }}" class="ml-auto" onsubmit="return confirm('Remove this comment?')">
                    @csrf @method('DELETE')
                    <button class="text-xs text-ink-300 hover:text-red-600">Remove</button>
                </form>
            @endif
        </div>
        <div class="mt-1 whitespace-pre-line break-words text-sm text-ink-700">{{ $comment->body }}</div>
    </div>
</div>
