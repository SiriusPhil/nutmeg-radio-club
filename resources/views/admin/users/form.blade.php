@php($self = $user->exists && $user->is(auth()->user()))
<x-layouts.app :title="$user->exists ? 'Edit user' : 'Add person'">
    <div class="mx-auto max-w-2xl">
        <a href="{{ route('admin.users.index') }}" class="text-sm font-medium text-ink-500 hover:text-ink-700">← Users</a>
        <h1 class="mt-2 text-2xl font-bold tracking-tight">{{ $user->exists ? 'Edit '.$user->name : 'Add a person' }}</h1>

        <form method="POST" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" class="card mt-6 space-y-6 p-6 sm:p-8">
            @csrf
            @if ($user->exists) @method('PUT') @endif

            <div class="grid gap-5 sm:grid-cols-2">
                <x-field name="name" label="Full name" :value="$user->name" required />
                <x-field name="callsign" label="Callsign" :value="$user->callsign" input-class="font-mono uppercase" />
                <x-field name="email" label="Email (used to sign in)" type="email" :value="$user->email" required class="sm:col-span-2" />
            </div>

            <div>
                <div class="label">Club access</div>
                <div class="overflow-hidden rounded-xl ring-1 ring-ink-200">
                    @foreach ($clubs as $c)
                        @php($current = old('clubs.'.$c->id, $user->exists ? $user->clubs->firstWhere('id', $c->id)?->pivot->role : null))
                        <div class="flex items-center justify-between gap-4 border-b border-ink-100 px-4 py-2.5 last:border-0">
                            <div class="min-w-0"><div class="truncate text-sm font-medium">{{ $c->name }}</div><div class="text-xs text-ink-400">{{ $c->short_name }}</div></div>
                            <select name="clubs[{{ $c->id }}]" class="input w-40 py-1.5">
                                <option value="">No access</option>
                                @foreach (\App\Enums\Role::cases() as $role)
                                    <option value="{{ $role->value }}" @selected($current === $role->value)>{{ $role->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endforeach
                </div>
            </div>

            <label class="flex items-center gap-3 {{ $self ? 'opacity-50' : '' }}">
                <input type="hidden" name="is_super_admin" value="0">
                <input type="checkbox" name="is_super_admin" value="1" @checked(old('is_super_admin', $user->is_super_admin)) @disabled($self) class="size-4 rounded border-ink-300 text-signal-500 focus:ring-signal-500">
                <span class="text-sm"><span class="font-medium">Platform admin</span> <span class="text-ink-500">— can open every club, add clubs and manage everyone's access</span></span>
            </label>
            @if ($self) <p class="-mt-3 text-xs text-ink-400">You can't remove your own platform admin access or deactivate yourself.</p> @endif

            <label class="flex items-center gap-3 {{ $self ? 'opacity-50' : '' }}">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active)) @disabled($self) class="size-4 rounded border-ink-300 text-signal-500 focus:ring-signal-500">
                <span class="text-sm"><span class="font-medium">Active</span> <span class="text-ink-500">— uncheck to block sign-in without deleting history</span></span>
            </label>

            <div class="border-t border-ink-100 pt-6">
                <h2 class="text-sm font-semibold">{{ $user->exists ? 'Reset password' : 'Temporary password' }}</h2>
                <p class="mb-4 text-xs text-ink-500">{{ $user->exists ? 'Leave blank to keep their current password.' : 'Share it with them privately. They can change it under My account.' }} 12+ characters, upper & lower case and a number.</p>
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-field name="password" label="Password" type="password" autocomplete="new-password" :required="! $user->exists" />
                    <x-field name="password_confirmation" label="Confirm password" type="password" autocomplete="new-password" />
                </div>
            </div>

            <div class="flex justify-end gap-3 border-t border-ink-100 pt-6">
                <a href="{{ route('admin.users.index') }}" class="btn-ghost">Cancel</a>
                <button class="btn-primary">{{ $user->exists ? 'Save' : 'Create account' }}</button>
            </div>
        </form>

        @if ($user->exists && ! $self)
            <div class="mt-6 flex flex-wrap justify-end gap-6">
                @if ($user->hasEnabledTwoFactorAuthentication() || $user->two_factor_secret)
                    <form method="POST" action="{{ route('admin.users.reset-two-factor', $user) }}" onsubmit="return confirm('Reset two-factor for {{ $user->name }}? Use this if they lost their phone.')">
                        @csrf
                        <button class="text-sm font-medium text-ink-600 hover:text-ink-800">Reset their two-factor</button>
                    </form>
                @endif
                <form method="POST" action="{{ route('admin.users.destroy', $user) }}" onsubmit="return confirm('Delete {{ $user->name }}\'s account? Consider deactivating instead.')">
                    @csrf @method('DELETE')
                    <button class="text-sm font-medium text-red-600 hover:text-red-700">Delete account</button>
                </form>
            </div>
        @endif
    </div>
</x-layouts.app>
