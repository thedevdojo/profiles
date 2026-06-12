@props([
    'label' => null,
])

<div x-data="{ open: false }" class="ac-menu relative">
    <button
        type="button"
        @click="open = ! open"
        @keydown.escape.window="open = false"
        :aria-expanded="open"
        aria-haspopup="true"
        aria-label="{{ $label ?? __('accounts::ui.common.open_menu') }}"
        class="flex size-7 items-center justify-center rounded-md text-zinc-400 transition hover:bg-zinc-950/[0.04] hover:text-zinc-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-zinc-950 dark:hover:bg-white/5 dark:hover:text-zinc-200"
    >
        <svg class="size-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <circle cx="5" cy="12" r="1.6"/><circle cx="12" cy="12" r="1.6"/><circle cx="19" cy="12" r="1.6"/>
        </svg>
    </button>

    <div
        x-cloak
        x-show="open"
        @click.outside="open = false"
        @click="open = false"
        x-transition:enter="transition ease-out duration-100"
        x-transition:enter-start="opacity-0 scale-95 -translate-y-0.5"
        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
        x-transition:leave="transition ease-in duration-75"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="ac-menu-list absolute right-0 z-20 mt-1 w-48 origin-top-right overflow-hidden rounded-lg border border-zinc-950/[0.08] bg-white p-1 shadow-lg dark:border-white/10 dark:bg-zinc-900"
        role="menu"
    >
        {{ $slot }}
    </div>
</div>
