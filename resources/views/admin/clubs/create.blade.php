<x-layouts.app title="Add a club">
    <div class="mx-auto max-w-2xl">
        <a href="{{ route('admin.clubs.index') }}" class="text-sm font-medium text-ink-500 hover:text-ink-700">← All clubs</a>
        <h1 class="mt-2 text-2xl font-bold tracking-tight">Add a club</h1>
        <p class="mt-1 text-sm text-ink-500">The club gets its own net log, member roster and team. You can add its people next.</p>
        <form method="POST" action="{{ route('admin.clubs.store') }}" class="card mt-6 space-y-5 p-6 sm:p-8">
            @csrf
            <x-field name="name" label="Club name" required placeholder="Greater Bridgeport Amateur Radio Club" />
            <div class="grid gap-5 sm:grid-cols-3">
                <x-field name="short_name" label="Short name" required placeholder="GBARC" />
                <x-field name="slug" label="Web address" placeholder="gbarc" hint="Leave blank to use the short name." input-class="font-mono lowercase" />
                <x-field name="callsign" label="Club callsign" input-class="font-mono uppercase" />
            </div>
            <div class="grid gap-5 sm:grid-cols-2">
                <x-field name="city" label="Town / area" />
                <x-field name="website" label="Website" type="url" placeholder="https://" />
            </div>
            <x-field name="admin_email" label="Club admin's email (optional)" type="email" hint="Someone who already has an account. You can add more people from the club's settings." />
            <div class="flex justify-end gap-3 border-t border-ink-100 pt-6">
                <a href="{{ route('admin.clubs.index') }}" class="btn-ghost">Cancel</a>
                <button class="btn-primary">Add club</button>
            </div>
        </form>
    </div>
</x-layouts.app>
