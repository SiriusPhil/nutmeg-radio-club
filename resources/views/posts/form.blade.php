@php
    $editing = $post->exists;
    $scope = old('scope', $post->club_id ?? 'statewide');
    $publishAt = old('publish_at', $post->published_at && ($post->status !== 'published' || $post->published_at->isFuture()) ? $post->published_at->format('Y-m-d\TH:i') : null);
@endphp
<x-layouts.app :title="$editing ? 'Edit post' : 'Write a post'">
    <form method="POST" action="{{ $editing ? route('posts.update', $post) : route('posts.store') }}" enctype="multipart/form-data"
          x-data="{ scope: @js((string) $scope), schedule: {{ $publishAt ? 'true' : 'false' }}, cover: @js($post->coverUrl()), removeCover: false }">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <a href="{{ $editing && $post->isLive() ? route('posts.show', $post) : route('posts.index') }}" class="text-sm font-medium text-ink-500 hover:text-ink-700">← {{ $editing ? 'Back' : 'Posts' }}</a>
            @if ($editing)
                @php([$label, $class] = $post->stateBadge())
                <div class="flex items-center gap-3 text-sm">
                    <span class="badge {{ $class }}">{{ $label }}</span>
                    <a href="{{ route('posts.show', $post) }}" class="font-medium text-ink-500 hover:text-ink-700" target="_blank">{{ $post->isLive() ? 'View' : 'Preview' }} ↗</a>
                </div>
            @endif
        </div>

        @if ($errors->any())
            <div class="mb-6 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700 ring-1 ring-red-200">{{ $errors->first() }}</div>
        @endif

        <div class="grid gap-8 lg:grid-cols-[1fr_20rem]">
            <div class="min-w-0 space-y-5">
                <input name="title" value="{{ old('title', $post->title) }}" required maxlength="200" placeholder="Title"
                       class="w-full border-0 bg-transparent px-0 text-4xl font-extrabold tracking-tight text-ink-950 placeholder:text-ink-200 focus:ring-0">
                <x-rich-editor name="body" :value="old('body', $post->body)" :backup-key="'post-'.($post->id ?? 'new')" placeholder="Tell the story… drag pictures right in." />
                <div>
                    <label for="excerpt" class="label">Summary <span class="font-normal text-ink-400">(optional; shown on cards and under the title)</span></label>
                    <textarea id="excerpt" name="excerpt" rows="2" maxlength="500" class="input">{{ old('excerpt', $post->excerpt) }}</textarea>
                </div>
            </div>

            <aside class="space-y-5">
                <div class="card space-y-4 p-5">
                    <h3 class="text-sm font-semibold text-ink-900">Publish</h3>
                    <label class="flex items-center gap-2 text-sm text-ink-700"><input type="checkbox" x-model="schedule" class="rounded border-ink-300 text-signal-600 focus:ring-signal-500"> Publish at a set time</label>
                    <div x-show="schedule" x-cloak>
                        <input type="datetime-local" name="publish_at" value="{{ $publishAt }}" class="input" :disabled="!schedule">
                        <p class="mt-1 text-xs text-ink-400">It goes live by itself at this time.</p>
                    </div>
                    <div>
                        <label class="label text-xs">Take down on <span class="font-normal text-ink-400">(optional)</span></label>
                        <input type="datetime-local" name="expires_at" value="{{ old('expires_at', $post->expires_at?->format('Y-m-d\TH:i')) }}" class="input">
                    </div>
                    <div class="flex flex-col gap-2 border-t border-ink-100 pt-4">
                        @if ($editing && $post->status === 'published')
                            <button name="action" value="save" class="btn-primary w-full">Update</button>
                            <button name="action" value="draft" class="btn-ghost w-full">Switch to draft</button>
                        @else
                            <button name="action" value="publish" class="btn-primary w-full" x-text="schedule ? 'Schedule' : 'Publish'">Publish</button>
                            <button name="action" value="draft" class="btn-ghost w-full">Save draft</button>
                        @endif
                    </div>
                </div>

                <div class="card space-y-4 p-5">
                    <h3 class="text-sm font-semibold text-ink-900">Audience</h3>
                    <div>
                        <label class="label text-xs">Post for</label>
                        <select name="scope" class="input" x-model="scope">
                            @foreach ($scopes as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="label text-xs">Who can read it</label>
                        <select name="visibility" class="input">
                            @foreach (\App\Models\Post::VISIBILITIES as $value => $label)
                                <option value="{{ $value }}" @selected(old('visibility', $post->visibility) === $value) @if ($value === 'club') :disabled="scope === 'statewide'" @endif>{{ $label }}</option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-xs text-ink-400">"Public" posts will also show on the public website when it launches.</p>
                    </div>
                </div>

                <div class="card space-y-4 p-5" x-data="{ newCat: {{ old('new_category') ? 'true' : 'false' }} }">
                    <h3 class="text-sm font-semibold text-ink-900">Organize</h3>
                    <div>
                        <div class="flex items-center justify-between"><label class="label text-xs">Category</label><button type="button" class="text-xs font-medium text-signal-600" @click="newCat = !newCat" x-text="newCat ? 'Pick one' : '+ New'"></button></div>
                        <select name="category_id" class="input" x-show="!newCat" :disabled="newCat">
                            <option value="">None</option>
                            @foreach ($categories as $c)
                                <option value="{{ $c->id }}" @selected((int) old('category_id', $post->category_id) === $c->id)>{{ $c->name }}</option>
                            @endforeach
                        </select>
                        <input x-cloak x-show="newCat" :disabled="!newCat" name="new_category" value="{{ old('new_category') }}" class="input" placeholder="New category name" maxlength="60">
                    </div>
                    <div>
                        <label class="label text-xs">Tags</label>
                        <input name="tags" value="{{ old('tags', $post->exists ? $post->tags->pluck('name')->implode(', ') : '') }}" class="input" placeholder="hf, antennas, field day">
                        <p class="mt-1 text-xs text-ink-400">Separate with commas.</p>
                    </div>
                </div>

                <div class="card space-y-3 p-5">
                    <h3 class="text-sm font-semibold text-ink-900">Cover picture</h3>
                    <template x-if="cover && !removeCover">
                        <div class="relative">
                            <img :src="cover" class="aspect-[16/9] w-full rounded-lg object-cover">
                            <button type="button" class="absolute right-2 top-2 grid size-7 place-items-center rounded-full bg-ink-950/70 text-white hover:bg-ink-950" @click="removeCover = true; cover = null; $refs.cover.value = ''" title="Remove"><x-icon name="x" class="size-4" /></button>
                        </div>
                    </template>
                    <input type="hidden" name="remove_cover" :value="removeCover ? 1 : 0">
                    <input type="file" name="cover" accept="image/*" x-ref="cover" class="block w-full text-sm text-ink-500 file:mr-3 file:rounded-lg file:border-0 file:bg-ink-100 file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-ink-700 hover:file:bg-ink-200"
                           @change="const f = $event.target.files[0]; if (f) { cover = URL.createObjectURL(f); removeCover = false }">
                </div>

                <div class="card space-y-3 p-5">
                    <h3 class="text-sm font-semibold text-ink-900">Options</h3>
                    <input type="hidden" name="is_pinned" value="0"><input type="hidden" name="is_featured" value="0"><input type="hidden" name="allow_comments" value="0">
                    <label class="flex items-start gap-2 text-sm text-ink-700"><input type="checkbox" name="is_pinned" value="1" @checked(old('is_pinned', $post->is_pinned)) class="mt-0.5 rounded border-ink-300 text-signal-600 focus:ring-signal-500"> <span>Pin to the top of the feed</span></label>
                    <label class="flex items-start gap-2 text-sm text-ink-700"><input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $post->is_featured)) class="mt-0.5 rounded border-ink-300 text-signal-600 focus:ring-signal-500"> <span>Feature it (large on the home page)</span></label>
                    <label class="flex items-start gap-2 text-sm text-ink-700"><input type="checkbox" name="allow_comments" value="1" @checked(old('allow_comments', $post->allow_comments ?? true)) class="mt-0.5 rounded border-ink-300 text-signal-600 focus:ring-signal-500"> <span>Allow comments</span></label>
                </div>
            </aside>
        </div>
    </form>

    @if ($editing)
        <div class="mt-8 grid gap-8 lg:grid-cols-[1fr_20rem]">
            <div></div>
            <div class="space-y-5">
                @if ($revisions->isNotEmpty())
                    <div class="card p-5" x-data="{ open: false }">
                        <button type="button" class="flex w-full items-center justify-between text-sm font-semibold text-ink-900" @click="open = !open">
                            Earlier versions <span class="badge bg-ink-100 text-ink-600">{{ $revisions->count() }}</span>
                        </button>
                        <ul x-cloak x-show="open" class="mt-3 divide-y divide-ink-100">
                            @foreach ($revisions as $rev)
                                <li class="flex items-center justify-between gap-2 py-2 text-xs">
                                    <div class="min-w-0">
                                        <div class="font-medium text-ink-700">{{ $rev->created_at->format('M j, g:i a') }}</div>
                                        <div class="truncate text-ink-400">{{ $rev->user?->name }} · {{ \Illuminate\Support\Str::limit($rev->title, 30) }}</div>
                                    </div>
                                    <form method="POST" action="{{ route('posts.revisions.restore', [$post, $rev]) }}" onsubmit="return confirm('Replace the current text with this version? The current text is kept as a version too.')">
                                        @csrf
                                        <button class="font-semibold text-signal-600 hover:text-signal-700">Restore</button>
                                    </form>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                <form method="POST" action="{{ route('posts.destroy', $post) }}" class="text-right" onsubmit="return confirm('Delete this post?')">
                    @csrf @method('DELETE')
                    <button class="text-sm font-medium text-red-600 hover:text-red-700">Delete post</button>
                </form>
            </div>
        </div>
    @endif
</x-layouts.app>
