<div class="pf-profile-details">
    <h1 class="text-[1.0625rem] font-bold tracking-tight">{{ __('profiles::ui.profile.title') }}</h1>

    <div class="mt-3 divide-y divide-zinc-950/[0.06] dark:divide-white/[0.06]">

        {{-- ============================== Profile (name + avatar) --}}
        @if (\Devdojo\Profiles\Profiles::feature('name') || \Devdojo\Profiles\Profiles::feature('avatar'))
            <x-profiles::elements.section :title="__('profiles::ui.profile.section')">
                <x-profiles::elements.status :message="$status['profile'] ?? null" />

                @if ($open !== 'profile')
                    <div class="flex items-center justify-between gap-3 py-1">
                        <div class="flex min-w-0 items-center gap-3">
                            <x-profiles::elements.avatar :user="$user" size="md" />
                            <p class="truncate font-medium">{{ $user->profileDisplayName() }}</p>
                        </div>
                        <x-profiles::elements.action-row icon="pencil" wire:click="openForm('profile')">
                            {{ __('profiles::ui.profile.update_profile') }}
                        </x-profiles::elements.action-row>
                    </div>
                @else
                    <x-profiles::elements.form-card :title="__('profiles::ui.profile.update_profile')">
                        <form wire:submit="saveProfile" class="space-y-4">
                            @if (\Devdojo\Profiles\Profiles::feature('avatar'))
                                <div class="flex items-center gap-4">
                                    <div class="relative">
                                        @if ($avatar && $avatar->isPreviewable())
                                            <img src="{{ $avatar->temporaryUrl() }}" alt="" class="size-14 rounded-full object-cover" />
                                        @else
                                            <x-profiles::elements.avatar :user="$user" size="lg" />
                                        @endif
                                        <div wire:loading wire:target="avatar" class="absolute inset-0 flex items-center justify-center rounded-full bg-zinc-950/40">
                                            <svg class="size-4 animate-spin text-white" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                                        </div>
                                    </div>
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <label class="pf-button inline-flex cursor-pointer items-center justify-center rounded-md border border-zinc-950/10 bg-white px-2.5 py-1 text-xs font-medium text-zinc-700 shadow-sm transition hover:bg-zinc-50 hover:text-zinc-950 dark:border-white/10 dark:bg-zinc-900 dark:text-zinc-300 dark:hover:bg-zinc-800">
                                                {{ __('profiles::ui.profile.upload') }}
                                                <input type="file" wire:model="avatar" accept="image/*" class="sr-only" />
                                            </label>
                                            @if ($user->hasUploadedAvatar())
                                                <x-profiles::elements.button variant="danger-ghost" size="sm" wire:click="removeAvatar">
                                                    {{ __('profiles::ui.profile.remove_avatar') }}
                                                </x-profiles::elements.button>
                                            @endif
                                        </div>
                                        <p class="mt-1.5 text-xs text-zinc-500 dark:text-zinc-400">
                                            {{ __('profiles::ui.profile.avatar_hint', ['size' => round(config('devdojo.profiles.avatar.max_kilobytes', 10240) / 1024)]) }}
                                        </p>
                                        @error('avatar') <p class="pf-error mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                                    </div>
                                </div>
                            @endif

                            @if (\Devdojo\Profiles\Profiles::feature('name'))
                                <x-profiles::elements.input
                                    id="pf-name"
                                    wire:model="name"
                                    :label="__('profiles::ui.profile.name')"
                                    :placeholder="__('profiles::ui.profile.name_placeholder')"
                                    :error="$errors->first('name')"
                                />
                            @endif

                            <div class="flex items-center justify-end gap-2">
                                <x-profiles::elements.button variant="ghost" wire:click="closeForm">{{ __('profiles::ui.common.cancel') }}</x-profiles::elements.button>
                                <x-profiles::elements.button variant="primary" type="submit" wire:loading.attr="disabled" wire:target="saveProfile, avatar">
                                    {{ __('profiles::ui.common.save') }}
                                </x-profiles::elements.button>
                            </div>
                        </form>
                    </x-profiles::elements.form-card>
                @endif
            </x-profiles::elements.section>
        @endif

        {{-- ============================== Username --}}
        @if ($usernameEnabled)
            <x-profiles::elements.section :title="__('profiles::ui.profile.username.section')">
                <x-profiles::elements.status :message="$status['username'] ?? null" />

                @if ($open !== 'username')
                    <div class="flex items-center justify-between gap-3 py-1">
                        @if (filled($user->username))
                            <p class="truncate font-medium">{{ $user->username }}</p>
                            <x-profiles::elements.action-row icon="pencil" wire:click="openForm('username')">
                                {{ __('profiles::ui.profile.username.update') }}
                            </x-profiles::elements.action-row>
                        @else
                            <x-profiles::elements.action-row wire:click="openForm('username')">
                                {{ __('profiles::ui.profile.username.set') }}
                            </x-profiles::elements.action-row>
                        @endif
                    </div>
                @else
                    <x-profiles::elements.form-card :title="filled($user->username) ? __('profiles::ui.profile.username.update') : __('profiles::ui.profile.username.set')">
                        <form wire:submit="saveUsername" class="space-y-4">
                            <x-profiles::elements.input
                                id="pf-username"
                                wire:model="username"
                                :placeholder="__('profiles::ui.profile.username.placeholder')"
                                :error="$errors->first('username')"
                                autocomplete="off"
                            />
                            <div class="flex items-center justify-end gap-2">
                                <x-profiles::elements.button variant="ghost" wire:click="closeForm">{{ __('profiles::ui.common.cancel') }}</x-profiles::elements.button>
                                <x-profiles::elements.button variant="primary" type="submit" wire:loading.attr="disabled">{{ __('profiles::ui.common.save') }}</x-profiles::elements.button>
                            </div>
                        </form>
                    </x-profiles::elements.form-card>
                @endif
            </x-profiles::elements.section>
        @endif

        {{-- ============================== Email address --}}
        @if (\Devdojo\Profiles\Profiles::feature('email'))
            <x-profiles::elements.section :title="__('profiles::ui.profile.email.section')">
                <x-profiles::elements.status :message="$status['email'] ?? null" />

                <div class="flex items-center justify-between gap-3 py-1">
                    <div class="flex min-w-0 items-center gap-2">
                        <p class="truncate font-medium">{{ $user->email }}</p>
                        <x-profiles::elements.badge>{{ __('profiles::ui.common.primary') }}</x-profiles::elements.badge>
                    </div>

                    @if (! in_array($open, ['email', 'email-verify']))
                        <x-profiles::elements.menu>
                            <x-profiles::elements.menu-item wire:click="openForm('email')">
                                {{ __('profiles::ui.profile.email.update') }}
                            </x-profiles::elements.menu-item>
                        </x-profiles::elements.menu>
                    @endif
                </div>

                @if ($pending && ! in_array($open, ['email', 'email-verify']))
                    <div class="flex items-center justify-between gap-3 py-1">
                        <div class="flex min-w-0 items-center gap-2">
                            <p class="truncate text-zinc-500 dark:text-zinc-400">{{ $pending->email }}</p>
                            <x-profiles::elements.badge variant="warning">{{ __('profiles::ui.profile.email.pending') }}</x-profiles::elements.badge>
                        </div>
                        <x-profiles::elements.menu>
                            <x-profiles::elements.menu-item wire:click="$set('open', 'email-verify')">
                                {{ __('profiles::ui.profile.email.verify_title') }}
                            </x-profiles::elements.menu-item>
                            <x-profiles::elements.menu-item danger wire:click="cancelEmailChange">
                                {{ __('profiles::ui.profile.email.cancel_change') }}
                            </x-profiles::elements.menu-item>
                        </x-profiles::elements.menu>
                    </div>
                @endif

                @if ($open === 'email')
                    <x-profiles::elements.form-card :title="__('profiles::ui.profile.email.title')">
                        <form wire:submit="requestEmailChange" class="space-y-4">
                            <x-profiles::elements.input
                                id="pf-new-email"
                                type="email"
                                wire:model="newEmail"
                                :placeholder="__('profiles::ui.profile.email.placeholder')"
                                :hint="__('profiles::ui.profile.email.hint')"
                                :error="$errors->first('newEmail')"
                                autocomplete="email"
                            />
                            <div class="flex items-center justify-end gap-2">
                                <x-profiles::elements.button variant="ghost" wire:click="closeForm">{{ __('profiles::ui.common.cancel') }}</x-profiles::elements.button>
                                <x-profiles::elements.button variant="primary" type="submit" wire:loading.attr="disabled">{{ __('profiles::ui.common.continue') }}</x-profiles::elements.button>
                            </div>
                        </form>
                    </x-profiles::elements.form-card>
                @endif

                @if ($open === 'email-verify' && $pending)
                    <x-profiles::elements.form-card :title="__('profiles::ui.profile.email.verify_title')">
                        <x-profiles::elements.status :message="$status['email-verify'] ?? null" />

                        <p class="mb-3 text-[0.8125rem] text-zinc-600 dark:text-zinc-400">
                            {{ __('profiles::ui.profile.email.verify_hint', ['email' => $pending->email]) }}
                        </p>

                        <x-profiles::elements.otp-input model="code" submit="confirmEmailChange" :error="$errors->first('code')" />

                        <div class="mt-4 flex items-center justify-between gap-2">
                            @if ($this->resendAvailableIn() > 0)
                                <span class="text-xs text-zinc-400 dark:text-zinc-500" wire:poll.5s>
                                    {{ __('profiles::ui.common.resend_wait', ['seconds' => $this->resendAvailableIn()]) }}
                                </span>
                            @else
                                <button type="button" wire:click="resendEmailCode" class="text-xs font-medium text-zinc-600 underline-offset-2 hover:underline dark:text-zinc-300">
                                    {{ __('profiles::ui.common.resend') }}
                                </button>
                            @endif

                            <div class="flex items-center gap-2">
                                <x-profiles::elements.button variant="ghost" wire:click="cancelEmailChange">{{ __('profiles::ui.common.cancel') }}</x-profiles::elements.button>
                                <x-profiles::elements.button variant="primary" wire:click="confirmEmailChange" wire:loading.attr="disabled">
                                    {{ __('profiles::ui.common.continue') }}
                                </x-profiles::elements.button>
                            </div>
                        </div>
                    </x-profiles::elements.form-card>
                @endif
            </x-profiles::elements.section>
        @endif

        {{-- ============================== Connected accounts --}}
        @if ($connectedEnabled)
            <x-profiles::elements.section :title="__('profiles::ui.profile.connected.section')">
                <x-profiles::elements.status :message="$status['connected'] ?? null" />
                @error('connected') <p class="pf-error py-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror

                @foreach ($connectedAccounts as $account)
                    <div class="py-1" wire:key="connected-{{ $account->provider_slug }}">
                        @if ($open !== 'disconnect-'.$account->provider_slug)
                            <div class="flex items-center justify-between gap-3">
                                <div class="flex min-w-0 items-center gap-2.5">
                                    <span class="flex size-5 shrink-0 items-center justify-center text-zinc-700 dark:text-zinc-300 [&>svg]:size-4">
                                        {!! $account->provider?->svg ?? '' !!}
                                    </span>
                                    <p class="font-medium">{{ $account->provider?->name ?? str($account->provider_slug)->headline() }}</p>
                                    @if ($account->email)
                                        <p class="truncate text-zinc-500 dark:text-zinc-400">· {{ $account->email }}</p>
                                    @endif
                                </div>
                                <x-profiles::elements.menu>
                                    <x-profiles::elements.menu-item danger wire:click="openForm('disconnect-{{ $account->provider_slug }}')">
                                        {{ __('profiles::ui.common.remove') }}
                                    </x-profiles::elements.menu-item>
                                </x-profiles::elements.menu>
                            </div>
                        @else
                            <x-profiles::elements.confirm
                                :title="__('profiles::ui.profile.connected.remove_title')"
                                :line1="__('profiles::ui.profile.connected.remove_line1', ['provider' => $account->provider?->name ?? str($account->provider_slug)->headline()])"
                                :line2="__('profiles::ui.profile.connected.remove_line2')"
                            >
                                <x-slot:actions>
                                    <x-profiles::elements.button variant="ghost" wire:click="closeForm">{{ __('profiles::ui.common.cancel') }}</x-profiles::elements.button>
                                    <x-profiles::elements.button variant="danger" wire:click="disconnect('{{ $account->provider_slug }}')" wire:loading.attr="disabled">
                                        {{ __('profiles::ui.common.remove') }}
                                    </x-profiles::elements.button>
                                </x-slot:actions>
                            </x-profiles::elements.confirm>
                        @endif
                    </div>
                @endforeach

                @if ($availableProviders->isNotEmpty())
                    <div x-data="{ open: false }" class="relative py-1">
                        <x-profiles::elements.action-row x-on:click="open = ! open" ::aria-expanded="open">
                            {{ __('profiles::ui.profile.connected.connect') }}
                        </x-profiles::elements.action-row>
                        <div
                            x-cloak
                            x-show="open"
                            @click.outside="open = false"
                            class="pf-menu-list absolute left-0 z-20 mt-1 w-56 overflow-hidden rounded-lg border border-zinc-950/[0.08] bg-white p-1 shadow-lg dark:border-white/10 dark:bg-zinc-900"
                        >
                            @foreach ($availableProviders as $provider)
                                <a
                                    href="{{ route('profiles.connect', ['provider' => $provider->slug]) }}"
                                    class="pf-menu-item flex w-full items-center gap-2.5 rounded-md px-2.5 py-1.5 text-left text-[0.8125rem] text-zinc-700 transition hover:bg-zinc-950/[0.04] hover:text-zinc-950 dark:text-zinc-300 dark:hover:bg-white/5 dark:hover:text-white"
                                >
                                    <span class="flex size-4 items-center justify-center [&>svg]:size-4">{!! $provider->svg ?? '' !!}</span>
                                    {{ $provider->name }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                @elseif ($connectedAccounts->isEmpty())
                    <p class="py-1 text-zinc-500 dark:text-zinc-400">{{ __('profiles::ui.profile.connected.none_available') }}</p>
                @endif
            </x-profiles::elements.section>
        @endif

    </div>
</div>
