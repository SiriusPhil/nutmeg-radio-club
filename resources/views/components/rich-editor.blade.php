@props(['name', 'value' => '', 'backupKey' => null, 'placeholder' => 'Write something…'])
@php
    $btn = 'grid size-8 place-items-center rounded-md text-ink-600 hover:bg-ink-100';
    $on = "'bg-ink-900 text-white hover:bg-ink-800'";
@endphp
<div x-data="richEditor({ field: '{{ $name }}', uploadUrl: '{{ route('uploads.images') }}', backupKey: {{ $backupKey ? "'".$backupKey."'" : 'null' }}, placeholder: @js($placeholder) })"
     class="overflow-hidden rounded-xl bg-white ring-1 ring-ink-200 focus-within:ring-2 focus-within:ring-signal-500">
    <input type="hidden" id="{{ $name }}" name="{{ $name }}" value="{{ $value }}">

    <template x-if="backup">
        <div class="flex flex-wrap items-center gap-3 bg-amber-50 px-4 py-2 text-sm text-amber-900">
            <x-icon name="alert" class="size-4" /> There's unsaved writing from <span x-text="new Date(backup.at).toLocaleString()"></span>.
            <button type="button" class="font-semibold underline" @click="restoreBackup()">Bring it back</button>
            <button type="button" class="text-amber-700" @click="discardBackup()">Dismiss</button>
        </div>
    </template>

    <div class="sticky top-14 z-10 flex flex-wrap items-center gap-0.5 border-b border-ink-100 bg-white/95 px-2 py-1.5 backdrop-blur lg:top-0">
        <button type="button" class="{{ $btn }} text-xs font-bold" :class="active.h2 && {{ $on }}" @click="heading(2)" title="Heading">H2</button>
        <button type="button" class="{{ $btn }} text-xs font-bold" :class="active.h3 && {{ $on }}" @click="heading(3)" title="Subheading">H3</button>
        <span class="mx-1 h-5 w-px bg-ink-100"></span>
        <button type="button" class="{{ $btn }} font-bold" :class="active.bold && {{ $on }}" @click="cmd('toggleBold')" title="Bold (⌘B)">B</button>
        <button type="button" class="{{ $btn }} italic" :class="active.italic && {{ $on }}" @click="cmd('toggleItalic')" title="Italic (⌘I)">I</button>
        <button type="button" class="{{ $btn }} underline" :class="active.underline && {{ $on }}" @click="cmd('toggleUnderline')" title="Underline (⌘U)">U</button>
        <button type="button" class="{{ $btn }} line-through" :class="active.strike && {{ $on }}" @click="cmd('toggleStrike')" title="Strikethrough">S</button>
        <span class="mx-1 h-5 w-px bg-ink-100"></span>
        <button type="button" class="{{ $btn }}" :class="active.bullet && {{ $on }}" @click="cmd('toggleBulletList')" title="Bulleted list"><x-icon name="list" class="size-4" /></button>
        <button type="button" class="{{ $btn }} text-xs font-bold" :class="active.ordered && {{ $on }}" @click="cmd('toggleOrderedList')" title="Numbered list">1.</button>
        <button type="button" class="{{ $btn }} text-lg font-serif" :class="active.quote && {{ $on }}" @click="cmd('toggleBlockquote')" title="Quote">“</button>
        <button type="button" class="{{ $btn }} font-mono text-xs" :class="active.code && {{ $on }}" @click="cmd('toggleCodeBlock')" title="Code / fixed-width">{ }</button>
        <button type="button" class="{{ $btn }}" @click="cmd('setHorizontalRule')" title="Divider">—</button>
        <span class="mx-1 h-5 w-px bg-ink-100"></span>
        <button type="button" class="{{ $btn }}" :class="active.link && {{ $on }}" @click="openLink()" title="Link"><x-icon name="link" class="size-4" /></button>
        <button type="button" class="{{ $btn }}" @click="pickImage()" title="Picture (or drag one in)"><x-icon name="image" class="size-4" /></button>
        <button type="button" class="{{ $btn }}" @click="addVideo()" title="YouTube video"><x-icon name="video" class="size-4" /></button>
        <input type="file" accept="image/*" multiple class="hidden" x-ref="imageInput" @change="imagePicked($event)">
        <span class="mx-1 h-5 w-px bg-ink-100"></span>
        <button type="button" class="{{ $btn }}" @click="cmd('undo')" title="Undo (⌘Z)">↶</button>
        <button type="button" class="{{ $btn }}" @click="cmd('redo')" title="Redo (⇧⌘Z)">↷</button>
        <span class="ml-auto pr-2 text-xs text-ink-400">
            <span x-show="uploading" class="font-medium text-signal-600">Uploading…</span>
            <span x-show="!uploading"><span x-text="words"></span> words</span>
        </span>
    </div>

    <div x-cloak x-show="linkOpen" @click.outside="linkOpen = false" class="flex items-center gap-2 border-b border-ink-100 bg-ink-50 px-3 py-2">
        <input x-ref="linkInput" x-model="linkUrl" @keydown.enter.prevent="applyLink()" @keydown.escape="linkOpen = false" class="input py-1.5" placeholder="https://…">
        <button type="button" class="btn-dark py-1.5" @click="applyLink()">Apply</button>
        <button type="button" class="btn-ghost py-1.5" @click="linkUrl = ''; applyLink()">Remove</button>
    </div>

    <div x-ref="editor"></div>
</div>
