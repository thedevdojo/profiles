<div class="ac-security">
    <h1 class="text-[1.0625rem] font-bold tracking-tight">{{ __('accounts::ui.security.title') }}</h1>

    <div class="mt-3 divide-y divide-zinc-950/[0.06] dark:divide-white/[0.06]">

        {{-- ============================== Password --}}
        @if (\Devdojo\Accounts\Accounts::feature('password'))
            <x-accounts::elements.section :title="__('accounts::ui.security.password.section')">
                <x-accounts::elements.status :message="$status['password'] ?? null" />

                @if ($open !== 'password')
                    <div class="flex items-center justify-between gap-3 py-1">
                        @if (filled($user->password))
                            <p class="pt-1 font-semibold tracking-widest">••••••••••</p>
                            <x-accounts::elements.action-row icon="pencil" wire:click="openForm('password')">
                                {{ __('accounts::ui.security.password.update') }}
                            </x-accounts::elements.action-row>
                        @else
                            <x-accounts::elements.action-row wire:click="openForm('password')">
                                {{ __('accounts::ui.security.password.set') }}
                            </x-accounts::elements.action-row>
                        @endif
                    </div>
                @else
                    <x-accounts::elements.form-card :title="filled($user->password) ? __('accounts::ui.security.password.update') : __('accounts::ui.security.password.set')">
                        <form wire:submit="savePassword" class="space-y-4">
                            @if (filled($user->password))
                                <x-accounts::elements.input
                                    id="ac-current-password"
                                    type="password"
                                    wire:model="current_password"
                                    :label="__('accounts::ui.security.password.current')"
                                    :error="$errors->first('current_password')"
                                    autocomplete="current-password"
                                />
                            @endif

                            <x-accounts::elements.input
                                id="ac-new-password"
                                type="password"
                                wire:model="password"
                                :label="__('accounts::ui.security.password.new')"
                                :error="$errors->first('password')"
                                autocomplete="new-password"
                            />

                            <x-accounts::elements.input
                                id="ac-confirm-password"
                                type="password"
                                wire:model="password_confirmation"
                                :label="__('accounts::ui.security.password.confirm')"
                                :error="$errors->first('password_confirmation')"
                                autocomplete="new-password"
                            />

                            <label class="flex items-start gap-2.5">
                                <input type="checkbox" wire:model="signOutOtherDevices" class="mt-0.5 size-4 rounded border-zinc-300 text-zinc-950 focus:ring-zinc-950/20 dark:border-zinc-600 dark:bg-zinc-800" />
                                <span>
                                    <span class="block text-[0.8125rem] font-medium">{{ __('accounts::ui.security.password.sign_out_others') }}</span>
                                    <span class="block text-xs text-zinc-500 dark:text-zinc-400">{{ __('accounts::ui.security.password.sign_out_others_hint') }}</span>
                                </span>
                            </label>

                            <div class="flex items-center justify-end gap-2">
                                <x-accounts::elements.button variant="ghost" wire:click="closeForm">{{ __('accounts::ui.common.cancel') }}</x-accounts::elements.button>
                                <x-accounts::elements.button variant="primary" type="submit" wire:loading.attr="disabled">{{ __('accounts::ui.common.save') }}</x-accounts::elements.button>
                            </div>
                        </form>
                    </x-accounts::elements.form-card>
                @endif
            </x-accounts::elements.section>
        @endif

        {{-- ============================== Two-step verification --}}
        @if ($twoFactorAvailable)
            <x-accounts::elements.section :title="__('accounts::ui.security.two_factor.section')">
                <x-accounts::elements.status :message="$status['two-factor'] ?? null" />

                @if (! $twoFactorEnabled && ! in_array($open, ['two-factor-setup', 'two-factor-codes']))
                    <div class="py-1">
                        <x-accounts::elements.action-row wire:click="enableTwoFactor">
                            {{ __('accounts::ui.security.two_factor.add') }}
                        </x-accounts::elements.action-row>
                    </div>
                @endif

                {{-- Setup: scan QR + verify --}}
                @if ($open === 'two-factor-setup' && $qrCodeSvg)
                    <x-accounts::elements.form-card :title="__('accounts::ui.security.two_factor.scan_title')">
                        <div x-data="{ manual: false }">
                            <div x-show="! manual">
                                <p class="text-[0.8125rem] text-zinc-600 dark:text-zinc-400">{{ __('accounts::ui.security.two_factor.scan_hint') }}</p>
                                <div class="mt-3 inline-block rounded-lg border border-zinc-950/[0.08] bg-white p-3 dark:border-white/10 [&>svg]:size-36">
                                    {!! $qrCodeSvg !!}
                                </div>
                                <div class="mt-2">
                                    <button type="button" @click="manual = true" class="text-xs font-medium text-zinc-600 underline-offset-2 hover:underline dark:text-zinc-300">
                                        {{ __('accounts::ui.security.two_factor.cant_scan') }}
                                    </button>
                                </div>
                            </div>

                            <div x-cloak x-show="manual">
                                <p class="text-[0.8125rem] text-zinc-600 dark:text-zinc-400">{{ __('accounts::ui.security.two_factor.manual_hint') }}</p>
                                <div x-data="{ copied: false }" class="mt-3 flex items-center gap-2">
                                    <code class="rounded-md border border-zinc-950/[0.08] bg-white px-3 py-1.5 font-mono text-[0.8125rem] tracking-wider dark:border-white/10 dark:bg-zinc-900">{{ $manualKey }}</code>
                                    <x-accounts::elements.button variant="secondary" size="sm" @click="navigator.clipboard.writeText('{{ $manualKey }}'); copied = true; setTimeout(() => copied = false, 2000)">
                                        <span x-show="! copied">{{ __('accounts::ui.common.copy') }}</span>
                                        <span x-cloak x-show="copied">{{ __('accounts::ui.common.copied') }}</span>
                                    </x-accounts::elements.button>
                                </div>
                                <div class="mt-2">
                                    <button type="button" @click="manual = false" class="text-xs font-medium text-zinc-600 underline-offset-2 hover:underline dark:text-zinc-300">
                                        {{ __('accounts::ui.security.two_factor.scan_instead') }}
                                    </button>
                                </div>
                            </div>

                            <div class="mt-4 border-t border-zinc-950/[0.06] pt-4 dark:border-white/[0.06]">
                                <p class="mb-2 text-[0.8125rem] font-medium">{{ __('accounts::ui.security.two_factor.verify_hint') }}</p>
                                <x-accounts::elements.otp-input model="twoFactorCode" submit="confirmTwoFactor" :error="$errors->first('twoFactorCode')" />
                            </div>

                            <div class="mt-4 flex items-center justify-end gap-2">
                                <x-accounts::elements.button variant="ghost" wire:click="closeForm">{{ __('accounts::ui.common.cancel') }}</x-accounts::elements.button>
                                <x-accounts::elements.button variant="primary" wire:click="confirmTwoFactor" wire:loading.attr="disabled">{{ __('accounts::ui.common.continue') }}</x-accounts::elements.button>
                            </div>
                        </div>
                    </x-accounts::elements.form-card>
                @endif

                {{-- Backup codes display (after enable / regenerate) --}}
                @if ($open === 'two-factor-codes' && count($recoveryCodes))
                    <x-accounts::elements.form-card :title="__('accounts::ui.security.two_factor.recovery.title')">
                        <p class="text-[0.8125rem] text-zinc-600 dark:text-zinc-400">{{ __('accounts::ui.security.two_factor.recovery.hint') }}</p>

                        <div class="mt-3 grid grid-cols-1 gap-x-6 gap-y-1.5 rounded-lg border border-zinc-950/[0.08] bg-white p-4 font-mono text-xs dark:border-white/10 dark:bg-zinc-900 sm:grid-cols-2" id="ac-recovery-codes">
                            @foreach ($recoveryCodes as $recoveryCode)
                                <span>{{ $recoveryCode }}</span>
                            @endforeach
                        </div>

                        <div x-data="{ copied: false }" class="mt-3 flex flex-wrap items-center gap-2">
                            <x-accounts::elements.button variant="secondary" size="sm" @click="navigator.clipboard.writeText(@js(implode(PHP_EOL, $recoveryCodes))); copied = true; setTimeout(() => copied = false, 2000)">
                                <span x-show="! copied">{{ __('accounts::ui.common.copy') }}</span>
                                <span x-cloak x-show="copied">{{ __('accounts::ui.common.copied') }}</span>
                            </x-accounts::elements.button>
                            <x-accounts::elements.button variant="secondary" size="sm" @click="
                                const blob = new Blob([@js(implode(PHP_EOL, $recoveryCodes))], { type: 'text/plain' });
                                const a = document.createElement('a');
                                a.href = URL.createObjectURL(blob);
                                a.download = 'backup-codes.txt';
                                a.click();
                                URL.revokeObjectURL(a.href);
                            ">{{ __('accounts::ui.common.download') }}</x-accounts::elements.button>
                            <x-accounts::elements.button variant="secondary" size="sm" @click="window.print()">{{ __('accounts::ui.common.print') }}</x-accounts::elements.button>
                        </div>

                        <div class="mt-4 flex items-center justify-end">
                            <x-accounts::elements.button variant="primary" wire:click="closeForm">{{ __('accounts::ui.common.finish') }}</x-accounts::elements.button>
                        </div>
                    </x-accounts::elements.form-card>
                @endif

                {{-- Enabled state rows --}}
                @if ($twoFactorEnabled && ! in_array($open, ['two-factor-codes']))
                    <div class="flex items-center justify-between gap-3 py-1">
                        <div class="flex min-w-0 items-center gap-2">
                            <p class="font-medium">{{ __('accounts::ui.security.two_factor.authenticator') }}</p>
                            <x-accounts::elements.badge variant="success">{{ __('accounts::ui.security.two_factor.enabled_badge') }}</x-accounts::elements.badge>
                        </div>
                        @if ($open !== 'two-factor-remove')
                            <x-accounts::elements.menu>
                                <x-accounts::elements.menu-item danger wire:click="openForm('two-factor-remove')">
                                    {{ __('accounts::ui.common.remove') }}
                                </x-accounts::elements.menu-item>
                            </x-accounts::elements.menu>
                        @endif
                    </div>

                    @if ($open === 'two-factor-remove')
                        <x-accounts::elements.confirm
                            :title="__('accounts::ui.security.two_factor.remove_title')"
                            :line1="__('accounts::ui.security.two_factor.remove_line1')"
                            :line2="__('accounts::ui.security.two_factor.remove_line2')"
                        >
                            <x-slot:actions>
                                <x-accounts::elements.button variant="ghost" wire:click="closeForm">{{ __('accounts::ui.common.cancel') }}</x-accounts::elements.button>
                                <x-accounts::elements.button variant="danger" wire:click="disableTwoFactor" wire:loading.attr="disabled">{{ __('accounts::ui.common.remove') }}</x-accounts::elements.button>
                            </x-slot:actions>
                        </x-accounts::elements.confirm>
                    @endif

                    <div class="flex items-center justify-between gap-3 py-1">
                        <p class="font-medium">{{ __('accounts::ui.security.two_factor.recovery.section') }}</p>
                        @if ($open !== 'recovery-regenerate')
                            <x-accounts::elements.menu>
                                <x-accounts::elements.menu-item wire:click="openForm('recovery-regenerate')">
                                    {{ __('accounts::ui.security.two_factor.recovery.regenerate') }}
                                </x-accounts::elements.menu-item>
                            </x-accounts::elements.menu>
                        @endif
                    </div>

                    @if ($open === 'recovery-regenerate')
                        <x-accounts::elements.confirm
                            :title="__('accounts::ui.security.two_factor.recovery.regenerate_title')"
                            :line1="__('accounts::ui.security.two_factor.recovery.regenerate_hint')"
                        >
                            <x-slot:actions>
                                <x-accounts::elements.button variant="ghost" wire:click="closeForm">{{ __('accounts::ui.common.cancel') }}</x-accounts::elements.button>
                                <x-accounts::elements.button variant="primary" wire:click="regenerateRecoveryCodes" wire:loading.attr="disabled">{{ __('accounts::ui.security.two_factor.recovery.regenerate') }}</x-accounts::elements.button>
                            </x-slot:actions>
                        </x-accounts::elements.confirm>
                    @endif
                @endif
            </x-accounts::elements.section>
        @endif

        {{-- ============================== Active devices --}}
        @if ($sessionsAvailable && $sessions->isNotEmpty())
            <x-accounts::elements.section :title="__('accounts::ui.security.sessions.section')">
                <x-accounts::elements.status :message="$status['sessions'] ?? null" />

                @foreach ($sessions as $session)
                    <div class="flex items-center justify-between gap-3 py-1.5" wire:key="session-{{ md5($session->id) }}">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="flex size-8 shrink-0 items-center justify-center rounded-md bg-zinc-950/[0.04] text-zinc-500 dark:bg-white/5 dark:text-zinc-400">
                                @if ($session->device->mobile)
                                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="7" y="2" width="10" height="20" rx="2"/><path d="M11 18h2"/></svg>
                                @else
                                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="4" width="20" height="13" rx="2"/><path d="M8 21h8M12 17v4"/></svg>
                                @endif
                            </span>
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <p class="truncate font-medium">{{ $session->device->label() }}</p>
                                    @if ($session->is_current)
                                        <x-accounts::elements.badge variant="success">{{ __('accounts::ui.common.this_device') }}</x-accounts::elements.badge>
                                    @endif
                                </div>
                                <p class="truncate text-xs text-zinc-500 dark:text-zinc-400">
                                    {{ $session->ip_address }} · {{ __('accounts::ui.security.sessions.last_active', ['time' => $session->last_active->diffForHumans()]) }}
                                </p>
                            </div>
                        </div>

                        @unless ($session->is_current)
                            <x-accounts::elements.menu>
                                <x-accounts::elements.menu-item danger wire:click="revokeSession('{{ $session->id }}')">
                                    {{ __('accounts::ui.security.sessions.sign_out') }}
                                </x-accounts::elements.menu-item>
                            </x-accounts::elements.menu>
                        @endunless
                    </div>
                @endforeach
            </x-accounts::elements.section>
        @endif

        {{-- ============================== Delete account --}}
        @if (\Devdojo\Accounts\Accounts::feature('delete_account'))
            <x-accounts::elements.section :title="__('accounts::ui.security.delete.section')" danger>
                @if ($open !== 'delete-account')
                    <div class="py-1">
                        <x-accounts::elements.button variant="danger-ghost" size="md" wire:click="openForm('delete-account')" class="-mx-2">
                            {{ __('accounts::ui.security.delete.button') }}
                        </x-accounts::elements.button>
                    </div>
                @else
                    <x-accounts::elements.confirm
                        :title="__('accounts::ui.security.delete.title')"
                        :line1="__('accounts::ui.security.delete.line1')"
                        :line2="__('accounts::ui.security.delete.line2')"
                        class="border-red-600/20 dark:border-red-400/20"
                    >
                        <div class="mt-4 space-y-4" x-data="{ phrase: '' }">
                            <x-accounts::elements.input
                                id="ac-delete-phrase"
                                wire:model="confirmPhrase"
                                x-model="phrase"
                                :label="__('accounts::ui.security.delete.type_to_confirm', ['phrase' => __('accounts::ui.security.delete.phrase')])"
                                :error="$errors->first('confirmPhrase')"
                                autocomplete="off"
                            />

                            @if (filled($user->password))
                                <x-accounts::elements.input
                                    id="ac-delete-password"
                                    type="password"
                                    wire:model="deletePassword"
                                    :label="__('accounts::ui.security.delete.password')"
                                    :error="$errors->first('deletePassword')"
                                    autocomplete="current-password"
                                />
                            @endif

                            <div class="flex items-center justify-end gap-2">
                                <x-accounts::elements.button variant="ghost" wire:click="closeForm">{{ __('accounts::ui.common.cancel') }}</x-accounts::elements.button>
                                <x-accounts::elements.button
                                    variant="danger"
                                    wire:click="deleteAccount"
                                    wire:loading.attr="disabled"
                                    ::disabled="phrase.trim() !== @js(__('accounts::ui.security.delete.phrase'))"
                                >
                                    {{ __('accounts::ui.security.delete.button') }}
                                </x-accounts::elements.button>
                            </div>
                        </div>
                        <x-slot:actions></x-slot:actions>
                    </x-accounts::elements.confirm>
                @endif
            </x-accounts::elements.section>
        @endif

    </div>
</div>
