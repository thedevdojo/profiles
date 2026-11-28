{{--
    A modal mount of the account area. Include once on a page (e.g. in your
    layout), then open it from anywhere:

        <button x-data @click="$dispatch('accounts-open-modal')">Account</button>

    Pass :open="true" to have it open on page load. The
    <x-accounts::user-button mode="modal" /> dropdown opens it automatically
    from its "Manage account" item. Also reachable as
    <x-accounts::user-profile mode="modal" />.
--}}
@props([
    'tab' => null,
    'open' => false,
])

<div
    x-data="{ open: @js((bool) $open) }"
    x-on:accounts-open-modal.window="open = true"
    x-on:accounts-close-modal.window="open = false"
    x-on:keydown.escape.window="open = false"
    x-cloak
    x-show="open"
    class="ac-modal fixed inset-0 z-[60]"
    role="dialog"
    aria-modal="true"
    aria-label="{{ __('accounts::ui.nav.title') }}"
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

    {{-- Full-screen panel: inset from the viewport edges, the account
         area fills it and scrolls its sidebar and content independently. --}}
    <div class="relative flex h-full p-2 sm:p-6" @click.self="open = false">
        <div
            x-show="open"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 translate-y-4 scale-[0.98]"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0 translate-y-2 scale-[0.99]"
            class="relative mx-auto h-full w-full max-w-6xl"
        >
            <livewire:accounts.user-profile :tab="$tab ?? 'profile'" :modal="true" />
        </div>
    </div>
</div>
