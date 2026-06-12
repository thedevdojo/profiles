<div x-data="{ open: false }" class="pf-user-button relative inline-block text-left">
    <button
        type="button"
        @click="open = ! open"
        @keydown.escape.window="open = false"
        :aria-expanded="open"
        aria-haspopup="true"
        class="flex items-center gap-2 rounded-full p-0.5 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-zinc-950 focus-visible:ring-offset-2 dark:focus-visible:ring-zinc-300 dark:focus-visible:ring-offset-zinc-900"
    >
        <x-profiles::elements.avatar :user="$user" size="sm" class="ring-1 ring-zinc-950/10 dark:ring-white/10" />
        @if ($showName)
            <span class="pr-1.5 text-[0.8125rem] font-medium text-zinc-700 dark:text-zinc-300">{{ $user->profileDisplayName() }}</span>
        @endif
    </button>

    <div
        x-cloak
        x-show="open"
        @click.outside="open = false"
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="pf-user-menu absolute right-0 z-50 mt-2 w-64 origin-top-right overflow-hidden rounded-xl border border-zinc-950/[0.08] bg-white text-[0.8125rem] shadow-xl dark:border-white/10 dark:bg-zinc-900"
        role="menu"
    >
        {{-- Identity header --}}
        <div class="flex items-center gap-3 border-b border-zinc-950/[0.06] px-4 py-3 dark:border-white/[0.06]">
            <x-profiles::elements.avatar :user="$user" size="md" />
            <div class="min-w-0">
                <p class="truncate font-semibold text-zinc-950 dark:text-white">{{ $user->profileDisplayName() }}</p>
                <p class="truncate text-xs text-zinc-500 dark:text-zinc-400">{{ $user->email }}</p>
            </div>
        </div>

        <div class="p-1.5">
            @if ($mode === 'modal')
                <button
                    type="button"
                    @click="open = false; $dispatch('profiles-open-modal')"
                    class="pf-menu-item flex w-full items-center gap-2.5 rounded-md px-2.5 py-1.5 text-left text-zinc-700 transition hover:bg-zinc-950/[0.04] hover:text-zinc-950 dark:text-zinc-300 dark:hover:bg-white/5 dark:hover:text-white"
                    role="menuitem"
                >
                    <svg class="size-4 text-zinc-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                    {{ __('profiles::ui.user_button.manage') }}
                </button>
            @elseif ($profileUrl)
                <a
                    href="{{ $profileUrl }}"
                    class="pf-menu-item flex w-full items-center gap-2.5 rounded-md px-2.5 py-1.5 text-left text-zinc-700 transition hover:bg-zinc-950/[0.04] hover:text-zinc-950 dark:text-zinc-300 dark:hover:bg-white/5 dark:hover:text-white"
                    role="menuitem"
                >
                    <svg class="size-4 text-zinc-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                    {{ __('profiles::ui.user_button.manage') }}
                </a>
            @endif

            @foreach ($menu as $item)
                <a
                    href="{{ $item['url'] ?? '#' }}"
                    class="pf-menu-item flex w-full items-center gap-2.5 rounded-md px-2.5 py-1.5 text-left text-zinc-700 transition hover:bg-zinc-950/[0.04] hover:text-zinc-950 dark:text-zinc-300 dark:hover:bg-white/5 dark:hover:text-white"
                    role="menuitem"
                >
                    <span class="size-4 text-zinc-400 [&>svg]:size-4">{!! $item['icon'] ?? '' !!}</span>
                    {{ $item['label'] ?? '' }}
                </a>
            @endforeach
        </div>

        <div class="border-t border-zinc-950/[0.06] p-1.5 dark:border-white/[0.06]">
            <button
                type="button"
                wire:click="signOut"
                class="pf-menu-item flex w-full items-center gap-2.5 rounded-md px-2.5 py-1.5 text-left text-zinc-700 transition hover:bg-zinc-950/[0.04] hover:text-zinc-950 dark:text-zinc-300 dark:hover:bg-white/5 dark:hover:text-white"
                role="menuitem"
            >
                <svg class="size-4 text-zinc-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></svg>
                {{ __('profiles::ui.user_button.sign_out') }}
            </button>
        </div>
    </div>
</div>
