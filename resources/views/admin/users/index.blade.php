<x-layouts.app title="People & access">
    <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">People &amp; access</h1>
            <p class="mt-1 text-sm text-ink-500">Everyone who can sign in to the platform, and their role in each club. There is no public sign-up.</p>
        </div>
        <a href="{{ route('admin.users.create') }}" class="btn-primary"><x-icon name="plus" class="size-4" /> Add person</a>
    </div>

    <div class="card overflow-hidden">
        <table class="min-w-full divide-y divide-ink-100">
            <thead class="bg-ink-50/50">
                <tr>
                    <th class="th">Name</th>
                    <th class="th">Clubs</th>
                    <th class="th hidden md:table-cell">Two-factor</th>
                    <th class="th hidden md:table-cell">Last sign-in</th>
                    <th class="th"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-ink-100">
                @foreach ($users as $user)
                    <tr class="{{ $user->is_active ? '' : 'opacity-50' }}">
                        <td class="td">
                            <div class="flex items-center gap-3">
                                <div class="grid size-9 place-items-center rounded-full bg-ink-100 text-sm font-semibold text-ink-600">{{ $user->initials() }}</div>
                                <div>
                                    <div class="font-medium text-ink-900">{{ $user->name }} @if($user->callsign)<span class="font-mono text-ink-500">· {{ $user->callsign }}</span>@endif</div>
                                    <div class="text-xs text-ink-400">{{ $user->email }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="td">
                            @if ($user->isSuperAdmin()) <span class="badge bg-signal-100 text-signal-700">Platform admin</span> @endif
                            @foreach ($user->clubs as $c)
                                <span class="badge bg-ink-100 text-ink-600">{{ $c->short_name }}: {{ \App\Enums\Role::tryFrom($c->pivot->role)?->label() }}</span>
                            @endforeach
                            @unless ($user->is_active) <span class="badge bg-red-100 text-red-700">Deactivated</span> @endunless
                        </td>
                        <td class="td hidden md:table-cell">
                            @if ($user->hasEnabledTwoFactorAuthentication())
                                <span class="inline-flex items-center gap-1 text-emerald-600"><x-icon name="shield" class="size-4" /> On</span>
                            @else
                                <span class="text-ink-400">Off</span>
                            @endif
                        </td>
                        <td class="td hidden md:table-cell">{{ $user->last_login_at?->diffForHumans() ?? 'Never' }}</td>
                        <td class="td text-right">
                            <a href="{{ route('admin.users.edit', $user) }}" class="font-medium text-signal-600 hover:text-signal-700">Edit</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-layouts.app>
