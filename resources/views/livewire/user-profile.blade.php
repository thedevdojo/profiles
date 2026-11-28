@php
    $navigation = (array) config('devdojo.accounts.navigation', []);
    $back = $standalone ? ($navigation['back'] ?? null) : null;
    $links = (array) ($navigation['links'] ?? []);
    $allPages = \Devdojo\Accounts\Accounts::pages();
    $searchable = count($allPages) > 5;

    $itemBase = 'ac-nav-item group/item flex w-full items-center gap-2.5 rounded-lg px-2.5 py-[7px] text-left text-[0.8125rem] font-medium transition focus:outline-none focus-visible:ring-2 focus-visible:ring-zinc-950 dark:focus-visible:ring-zinc-300';
    $itemActive = 'bg-white text-zinc-950 shadow-[0_1px_2px_rgba(0,0,0,0.05)] ring-1 ring-zinc-950/[0.08] dark:bg-white/10 dark:text-white dark:ring-white/10';
    $itemIdle = 'text-zinc-600 hover:bg-zinc-950/[0.04] hover:text-zinc-950 dark:text-zinc-400 dark:hover:bg-white/5 dark:hover:text-white';
@endphp

<div
    class="ac-card relative flex h-full w-full flex-col overflow-hidden rounded-2xl border border-zinc-950/[0.08] bg-white text-[0.8125rem] text-zinc-950 shadow-[0_8px_30px_rgba(0,0,0,0.06)] dark:border-white/10 dark:bg-zinc-900 dark:text-white sm:min-h-[32rem]"
    x-data="{
        q: '',
        matches(label) { return label.toLowerCase().includes(this.q.trim().toLowerCase()); },
        openFirstResult() {
            const first = this.$root.querySelector('[data-ac-result]:not([style*=\'display: none\'])');
            if (first) first.click();
        },
    }"
    @if ($standalone)
        x-on:accounts-url-changed.window="window.history.replaceState({}, '', $event.detail.url)"
    @endif
    @if ($searchable)
        x-on:keydown.slash.window="if (! ['INPUT', 'TEXTAREA', 'SELECT'].includes($event.target.tagName) && ! $event.target.isContentEditable) { $event.preventDefault(); $refs.search.focus(); }"
    @endif
>
    {{-- Top bar: back link · section tabs · close --}}
    <header class="ac-topbar flex h-14 shrink-0 items-center gap-3 border-b border-zinc-950/[0.06] px-3 dark:border-white/[0.06] sm:px-4">
        <div class="flex shrink-0 items-center sm:min-w-0 sm:flex-1">
            @if ($back)
                <a
                    href="{{ $back['url'] ?? '/' }}"
                    aria-label="{{ $back['label'] ?? __('accounts::ui.nav.back', ['app' => config('app.name')]) }}"
                    class="inline-flex items-center gap-2 rounded-md px-2 py-1.5 text-[0.8125rem] font-medium text-zinc-600 transition hover:bg-zinc-950/[0.04] hover:text-zinc-950 focus:outline-none focus-visible:ring-2 focus-visible:ring-zinc-950 dark:text-zinc-400 dark:hover:bg-white/5 dark:hover:text-white"
                >
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
                    <span class="hidden truncate sm:inline">{{ $back['label'] ?? __('accounts::ui.nav.back', ['app' => config('app.name')]) }}</span>
                </a>
            @elseif (count($sections) < 2)
                <h2 class="px-2 text-[0.9375rem] font-semibold tracking-tight">{{ __('accounts::ui.nav.title') }}</h2>
            @endif
        </div>

        @if (count($sections) > 1)
            <nav class="ac-sections -my-1 flex min-w-0 overflow-x-auto sm:max-w-[60%] rounded-[0.625rem] bg-zinc-950/[0.04] p-[3px] dark:bg-white/[0.06]" aria-label="{{ __('accounts::ui.nav.title') }}">
                @foreach ($sections as $section)
                    <button
                        type="button"
                        wire:click="switchSection(@js($section))"
                        @class([
                            'shrink-0 whitespace-nowrap rounded-[0.4375rem] px-3 py-1 text-[0.8125rem] font-medium transition focus:outline-none focus-visible:ring-2 focus-visible:ring-zinc-950 dark:focus-visible:ring-zinc-300',
                            'bg-white text-zinc-950 shadow-[0_1px_2px_rgba(0,0,0,0.06)] ring-1 ring-zinc-950/[0.06] dark:bg-zinc-700 dark:text-white dark:ring-white/10' => $section === $activePage['section'],
                            'text-zinc-500 hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-white' => $section !== $activePage['section'],
                        ])
                        @if ($section === $activePage['section']) aria-current="page" @endif
                    >{{ $section }}</button>
                @endforeach
            </nav>
        @endif

        <div class="ml-auto flex shrink-0 items-center justify-end sm:ml-0 sm:flex-1">
            @if ($modal)
                <button
                    type="button"
                    x-on:click="$dispatch('accounts-close-modal')"
                    class="flex size-8 items-center justify-center rounded-md text-zinc-500 transition hover:bg-zinc-950/[0.05] hover:text-zinc-950 focus:outline-none focus-visible:ring-2 focus-visible:ring-zinc-950 dark:text-zinc-400 dark:hover:bg-white/10 dark:hover:text-white"
                    aria-label="{{ __('Close') }}"
                >
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6L6 18M6 6l12 12"/></svg>
                </button>
            @endif
        </div>
    </header>

    @if (session('accounts.success') || session('accounts.error'))
        <div @class([
            'shrink-0 border-b px-5 py-2.5 text-[0.8125rem]',
            'border-emerald-600/10 bg-emerald-50 text-emerald-700 dark:border-emerald-400/10 dark:bg-emerald-950/40 dark:text-emerald-400' => session('accounts.success'),
            'border-red-600/10 bg-red-50 text-red-700 dark:border-red-400/10 dark:bg-red-950/40 dark:text-red-400' => session('accounts.error'),
        ])>
            {{ session('accounts.success') ?? session('accounts.error') }}
        </div>
    @endif

    <div class="flex min-h-0 flex-1 flex-col sm:flex-row">

        {{-- Sidebar --}}
        <aside class="ac-sidebar flex shrink-0 flex-col border-b border-zinc-950/[0.06] bg-zinc-50/80 dark:border-white/[0.06] dark:bg-white/[0.02] sm:w-64 sm:border-b-0 sm:border-r">

            {{-- Mobile nav --}}
            <div
                x-data="{
                    open: false,
                    close(focusTrigger = false) {
                        if (! this.open) return;
                        this.open = false;
                        if (focusTrigger) this.$refs.trigger.focus();
                    },
                    move(step) {
                        if (! this.open) {
                            this.open = true;
                            this.$nextTick(() => this.focusItem(step));
                            return;
                        }
                        this.focusItem(step);
                    },
                    focusItem(step) {
                        const items = Array.from(this.$refs.menu.querySelectorAll('[role=menuitem]'));
                        if (! items.length) return;
                        const current = items.indexOf(document.activeElement);
                        const next = current === -1
                            ? (step > 0 ? 0 : items.length - 1)
                            : (current + step + items.length) % items.length;
                        items[next].focus();
                    },
                }"
                class="relative p-3 sm:hidden"
                {{-- Only swallow Escape while the dropdown is open, so a
                     second press still reaches the modal shell's
                     keydown.escape.window listener. --}}
                @keydown.escape="if (open) { $event.stopPropagation(); $event.preventDefault(); close(true); }"
                @keydown.arrow-down.prevent="move(1)"
                @keydown.arrow-up.prevent="move(-1)"
            >
                <button
                    x-ref="trigger"
                    type="button"
                    @click="open = ! open"
                    class="flex w-full items-center justify-between rounded-lg border border-zinc-950/10 bg-white px-3 py-2 text-[0.8125rem] font-medium dark:border-white/10 dark:bg-zinc-900"
                    aria-haspopup="true"
                    :aria-expanded="open"
                >
                    <span class="flex items-center gap-2">
                        <span class="size-4 text-zinc-500 [&>svg]:size-4">{!! $activePage['icon'] !!}</span>
                        {{ $activePage['label'] }}
                    </span>
                    <svg class="size-4 text-zinc-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6 6-6"/></svg>
                </button>
                <div
                    x-ref="menu"
                    x-cloak
                    x-show="open"
                    @click.outside="close()"
                    @click="close()"
                    class="absolute inset-x-3 z-10 mt-1 overflow-hidden rounded-lg border border-zinc-950/[0.08] bg-white p-1 shadow-lg dark:border-white/10 dark:bg-zinc-900"
                    role="menu"
                    aria-label="{{ __('accounts::ui.nav.title') }}"
                >
                    @foreach ($pages as $page)
                        <button
                            type="button"
                            wire:click="switchTab('{{ $page['slug'] }}')"
                            class="flex w-full items-center gap-2 rounded-md px-2.5 py-1.5 text-left text-[0.8125rem] focus:outline-none focus-visible:ring-2 focus-visible:ring-zinc-950 dark:focus-visible:ring-zinc-300 {{ $tab === $page['slug'] ? 'bg-zinc-950/[0.05] font-medium dark:bg-white/10' : 'text-zinc-600 dark:text-zinc-300' }}"
                            role="menuitem"
                            @if ($tab === $page['slug']) aria-current="page" @endif
                        >
                            <span class="size-4 text-zinc-500 [&>svg]:size-4">{!! $page['icon'] !!}</span>
                            {{ $page['label'] }}
                        </button>
                    @endforeach
                </div>
            </div>

            @if ($searchable)
                <div class="hidden px-3 pt-3 sm:block">
                    <label class="flex items-center gap-2 rounded-lg border border-zinc-950/[0.08] bg-white px-2.5 py-[7px] shadow-[0_1px_2px_rgba(0,0,0,0.03)] transition focus-within:border-zinc-950/20 focus-within:ring-2 focus-within:ring-zinc-950/[0.06] dark:border-white/10 dark:bg-zinc-900">
                        <svg class="size-4 shrink-0 text-zinc-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
                        <input
                            x-ref="search"
                            x-model="q"
                            type="search"
                            placeholder="{{ __('accounts::ui.nav.search') }}"
                            aria-label="{{ __('accounts::ui.nav.search') }}"
                            class="min-w-0 flex-1 border-0 bg-transparent p-0 text-[0.8125rem] placeholder:text-zinc-400 focus:outline-none focus:ring-0 [&::-webkit-search-cancel-button]:hidden"
                            x-on:keydown.escape.stop="q ? (q = '') : $el.blur()"
                            x-on:keydown.enter.prevent="openFirstResult()"
                        >
                        <kbd x-show="! q" class="rounded border border-zinc-950/10 px-1.5 font-sans text-[0.6875rem] leading-4 text-zinc-400 dark:border-white/10">/</kbd>
                    </label>
                </div>
            @endif

            {{-- Desktop nav --}}
            <div class="hidden min-h-0 flex-1 overflow-y-auto px-3 pb-3 pt-2 sm:block">
                <nav x-show="! q.trim()" aria-label="{{ __('accounts::ui.nav.title') }}">
                    @foreach ($groups as $group)
                        <div @class(['mt-4' => ! $loop->first && $group['label'], 'mt-3 border-t border-zinc-950/[0.06] pt-3 dark:border-white/[0.06]' => ! $loop->first && ! $group['label']])>
                            @if ($group['label'])
                                <p class="px-2.5 pb-1 text-[0.6875rem] font-medium text-zinc-400 dark:text-zinc-500">{{ $group['label'] }}</p>
                            @endif
                            <div class="space-y-0.5">
                                @foreach ($group['pages'] as $page)
                                    <button
                                        type="button"
                                        wire:click="switchTab('{{ $page['slug'] }}')"
                                        @class([$itemBase, $itemActive => $tab === $page['slug'], $itemIdle => $tab !== $page['slug']])
                                        @if ($tab === $page['slug']) aria-current="page" @endif
                                    >
                                        <span @class(['size-4 shrink-0 [&>svg]:size-4', 'text-zinc-700 dark:text-zinc-200' => $tab === $page['slug'], 'text-zinc-400 group-hover/item:text-zinc-600 dark:text-zinc-500' => $tab !== $page['slug']])>{!! $page['icon'] !!}</span>
                                        <span class="truncate">{{ $page['label'] }}</span>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </nav>

                @if ($searchable)
                    {{-- Search spans every section, not just the active one. --}}
                    <div x-cloak x-show="q.trim()" class="space-y-0.5">
                        @foreach ($allPages as $page)
                            <button
                                type="button"
                                data-ac-result
                                x-show="matches(@js($page['label'].' '.$page['section'].' '.($page['group'] ?? '')))"
                                wire:click="switchTab('{{ $page['slug'] }}')"
                                x-on:click="q = ''"
                                @class([$itemBase, $itemActive => $tab === $page['slug'], $itemIdle => $tab !== $page['slug']])
                            >
                                <span class="size-4 shrink-0 text-zinc-400 [&>svg]:size-4">{!! $page['icon'] !!}</span>
                                <span class="shrink-0">{{ $page['label'] }}</span>
                                @if (count($sections) > 1)
                                    <span class="ml-auto min-w-0 truncate text-[0.6875rem] font-normal text-zinc-400">{{ $page['section'] }}</span>
                                @endif
                            </button>
                        @endforeach
                        <p
                            x-show="! [...$el.parentElement.querySelectorAll('[data-ac-result]')].some(el => matches(el.textContent))"
                            class="px-2.5 py-2 text-zinc-400"
                        >{{ __('accounts::ui.nav.no_results') }}</p>
                    </div>
                @endif
            </div>

            @if ($links)
                <div class="m-3 mt-0 hidden rounded-lg border border-zinc-950/[0.06] bg-white/70 p-1.5 dark:border-white/[0.06] dark:bg-white/[0.02] sm:block">
                    @foreach ($links as $link)
                        <a
                            href="{{ $link['url'] }}"
                            @if (str_starts_with($link['url'], 'http')) target="_blank" rel="noopener" @endif
                            class="flex items-center gap-2 rounded-md px-2 py-1 text-xs text-zinc-500 transition hover:bg-zinc-950/[0.04] hover:text-zinc-900 dark:text-zinc-400 dark:hover:bg-white/5 dark:hover:text-white"
                        >
                            @if (! empty($link['icon']))
                                <span class="size-3.5 shrink-0 [&>svg]:size-3.5">{!! $link['icon'] !!}</span>
                            @endif
                            {{ $link['label'] }}
                        </a>
                    @endforeach
                </div>
            @endif
        </aside>

        {{-- Content --}}
        <div class="ac-content min-w-0 flex-1 overflow-y-auto">
            <div class="mx-auto w-full max-w-3xl px-5 py-6 sm:px-10 sm:py-9">
                @if ($activePage['component'])
                    @livewire($activePage['component'], [], key('accounts-tab-'.$activePage['slug']))
                @elseif ($activePage['view'])
                    @include($activePage['view'])
                @endif
            </div>
        </div>
    </div>
</div>
