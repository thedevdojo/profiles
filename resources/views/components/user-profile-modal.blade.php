{{--
    A modal mount of the account area. Include once on a page (e.g. in your
    layout), then open it from anywhere:

        <button x-data @click="$dispatch('profiles-open-modal')">Account</button>

    The <x-profiles::user-button mode="modal" /> dropdown opens it
    automatically from its "Manage account" item.
--}}
<div
    x-data="{ open: false }"
    x-on:profiles-open-modal.window="open = true"
    x-on:keydown.escape.window="open = false"
    x-cloak
    x-show="open"
    class="pf-modal fixed inset-0 z-[60] overflow-y-auto"
    role="dialog"
    aria-modal="true"
    aria-label="{{ __('profiles::ui.nav.title') }}"
>
    <div
        x-show="open"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click="open = false"
        class="fixed inset-0 bg-zinc-950/40 backdrop-blur-[2px]"
        aria-hidden="true"
    ></div>

    <div class="relative flex min-h-full items-start justify-center p-4 pt-12 sm:pt-20">
        <div
            x-show="open"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 translate-y-4 scale-[0.98]"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0 translate-y-2 scale-[0.99]"
            class="relative w-full max-w-3xl"
        >
            <button
                type="button"
                @click="open = false"
                class="absolute -top-9 right-0 flex size-7 items-center justify-center rounded-full text-white/80 transition hover:bg-white/10 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-white"
                aria-label="{{ __('Close') }}"
            >
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                    <path d="M18 6L6 18M6 6l12 12"/>
                </svg>
            </button>

            <livewire:profiles.user-profile />
        </div>
    </div>
</div>
