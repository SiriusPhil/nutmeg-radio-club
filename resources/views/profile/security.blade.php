<x-layouts.app title="My account">
    @php
        $status = session('status');
        $pendingConfirm = $user->two_factor_secret && ! $user->two_factor_confirmed_at;
    @endphp

    <div class="mb-8">
        <h1 class="text-2xl font-bold tracking-tight">My account</h1>
        <p class="mt-1 text-sm text-ink-500">Your profile, password and two-factor sign-in.</p>
    </div>

    <div class="grid gap-8 lg:grid-cols-3">
        <div class="lg:col-span-2 space-y-8">

            {{-- Two-factor --}}
            <section class="card p-6" id="two-factor">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 class="flex items-center gap-2 text-lg font-semibold"><x-icon name="shield" class="size-5 text-signal-500" /> Two-factor authentication</h2>
                        <p class="mt-1 text-sm text-ink-500">After your password, you'll also enter a 6-digit code from an app such as Google Authenticator, Microsoft Authenticator, 1Password or Authy.</p>
                    </div>
                    @if ($user->hasEnabledTwoFactorAuthentication())
                        <span class="badge bg-emerald-100 text-emerald-700 shrink-0"><x-icon name="check" class="size-3" /> On</span>
                    @else
                        <span class="badge bg-ink-100 text-ink-600 shrink-0">Off</span>
                    @endif
                </div>

                @if (! $user->two_factor_secret)
                    <form method="POST" action="{{ route('two-factor.enable') }}" class="mt-6">
                        @csrf
                        <button class="btn-primary"><x-icon name="shield" class="size-4" /> Turn on two-factor</button>
                    </form>
                @elseif ($pendingConfirm)
                    <div class="mt-6 grid gap-6 rounded-xl bg-ink-50 p-6 md:grid-cols-[auto,1fr]">
                        <div class="rounded-xl bg-white p-3 shadow-sm">{!! $user->twoFactorQrCodeSvg() !!}</div>
                        <div>
                            <p class="text-sm font-medium text-ink-800">1. Scan this QR code with your authenticator app.</p>
                            <p class="mt-2 text-xs text-ink-500">Can't scan? Enter this key instead:</p>
                            <code class="mt-1 block break-all rounded bg-white px-2 py-1 font-mono text-sm text-ink-800">{{ decrypt($user->two_factor_secret) }}</code>
                            <form method="POST" action="{{ route('two-factor.confirm') }}" class="mt-5 space-y-3">
                                @csrf
                                <p class="text-sm font-medium text-ink-800">2. Enter the 6-digit code it shows.</p>
                                <div class="flex gap-3">
                                    <x-field name="code" bag="confirmTwoFactorAuthentication" inputmode="numeric" autocomplete="one-time-code" maxlength="6" autofocus class="w-40" input-class="font-mono tracking-[0.3em] text-center" />
                                    <button class="btn-primary self-start">Confirm</button>
                                </div>
                            </form>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('two-factor.disable') }}" class="mt-3">
                        @csrf @method('DELETE')
                        <button class="text-sm text-ink-500 hover:text-ink-700">Cancel setup</button>
                    </form>
                @else
                    @if ($showCodes)
                        <div class="mt-6 rounded-xl bg-signal-50 p-5 ring-1 ring-signal-200">
                            <p class="text-sm font-semibold text-signal-800">Recovery codes</p>
                            <p class="mt-1 text-sm text-signal-700">Store these somewhere safe (a password manager is ideal). Each one gets you in once if you lose your phone.</p>
                            <div class="mt-4 grid grid-cols-2 gap-2 font-mono text-sm">
                                @foreach ($user->recoveryCodes() as $code)
                                    <div class="rounded bg-white px-3 py-1.5 text-ink-800">{{ $code }}</div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                    <div class="mt-6 flex flex-wrap gap-3">
                        @if ($showCodes)
                            <form method="POST" action="{{ route('two-factor.regenerate-recovery-codes') }}">
                                @csrf
                                <button class="btn-ghost"><x-icon name="refresh" class="size-4" /> New recovery codes</button>
                            </form>
                        @else
                            <a href="{{ route('profile.recovery-codes') }}" class="btn-ghost"><x-icon name="key" class="size-4" /> Show recovery codes</a>
                        @endif
                        @unless ($user->requiresTwoFactor())
                            <form method="POST" action="{{ route('two-factor.disable') }}" onsubmit="return confirm('Turn off two-factor authentication?')">
                                @csrf @method('DELETE')
                                <button class="btn-ghost text-red-600">Turn off</button>
                            </form>
                        @endunless
                    </div>
                @endif
            </section>

            {{-- Profile --}}
            <section class="card p-6">
                <h2 class="text-lg font-semibold">Profile</h2>
                @if ($status === 'profile-information-updated')
                    <p class="mt-2 text-sm text-emerald-600">Saved.</p>
                @endif
                <form method="POST" action="{{ route('user-profile-information.update') }}" class="mt-6 grid gap-5 sm:grid-cols-2">
                    @csrf @method('PUT')
                    <x-field name="name" label="Full name" :value="$user->name" bag="updateProfileInformation" required />
                    <x-field name="callsign" label="Callsign" :value="$user->callsign" bag="updateProfileInformation" input-class="uppercase" />
                    <x-field name="email" label="Email" type="email" :value="$user->email" bag="updateProfileInformation" required class="sm:col-span-2" />
                    <div class="sm:col-span-2"><button class="btn-dark">Save profile</button></div>
                </form>
            </section>

            {{-- Password --}}
            <section class="card p-6">
                <h2 class="text-lg font-semibold">Change password</h2>
                @if ($status === 'password-updated')
                    <p class="mt-2 text-sm text-emerald-600">Password changed.</p>
                @endif
                <form method="POST" action="{{ route('user-password.update') }}" class="mt-6 grid gap-5 sm:grid-cols-2">
                    @csrf @method('PUT')
                    <x-field name="current_password" label="Current password" type="password" bag="updatePassword" autocomplete="current-password" required class="sm:col-span-2" />
                    <x-field name="password" label="New password" type="password" bag="updatePassword" autocomplete="new-password" required hint="12+ characters, upper & lower case, a number." />
                    <x-field name="password_confirmation" label="Confirm new password" type="password" bag="updatePassword" autocomplete="new-password" required />
                    <div class="sm:col-span-2"><button class="btn-dark">Change password</button></div>
                </form>
            </section>
        </div>

        <aside class="space-y-6">
            <div class="card p-6">
                <h3 class="text-sm font-semibold uppercase tracking-wide text-ink-400">Your access</h3>
                @if ($user->isSuperAdmin())
                    <p class="mt-3 font-semibold">Platform admin</p>
                    <p class="text-sm text-ink-500">You can open every club and manage everyone's access.</p>
                @endif
                <ul class="mt-3 space-y-2">
                    @foreach ($user->clubs as $c)
                        <li class="text-sm"><span class="font-medium">{{ $c->short_name }}</span> <span class="text-ink-500">· {{ \App\Enums\Role::tryFrom($c->pivot->role)?->label() }}</span></li>
                    @endforeach
                </ul>
                @if ($user->last_login_at)
                    <dl class="mt-5 space-y-1 text-sm">
                        <dt class="text-ink-400">Last sign-in</dt>
                        <dd class="text-ink-700">{{ $user->last_login_at->diffForHumans() }} from {{ $user->last_login_ip }}</dd>
                    </dl>
                @endif
            </div>
        </aside>
    </div>
</x-layouts.app>
