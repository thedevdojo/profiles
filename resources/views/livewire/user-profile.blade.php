<div
    class="ac-card relative w-full overflow-hidden rounded-2xl border border-zinc-950/[0.08] bg-white text-[0.8125rem] text-zinc-950 shadow-[0_8px_30px_rgba(0,0,0,0.06)] dark:border-white/10 dark:bg-zinc-900 dark:text-white"
    @if ($standalone)
        x-data
        x-on:accounts-url-changed.window="window.history.replaceState({}, '', $event.detail.url)"
    @endif
>
    @if (session('accounts.success') || session('accounts.error'))
        <div @class([
            'border-b px-5 py-2.5 text-[0.8125rem]',
            'border-emerald-600/10 bg-emerald-50 text-emerald-700 dark:border-emerald-400/10 dark:bg-emerald-950/40 dark:text-emerald-400' => session('accounts.success'),
            'border-red-600/10 bg-red-50 text-red-700 dark:border-red-400/10 dark:bg-red-950/40 dark:text-red-400' => session('accounts.error'),
        ])>
            {{ session('accounts.success') ?? session('accounts.error') }}
        </div>
    @endif

    <div @class(['flex flex-col sm:flex-row', 'sm:min-h-[28rem]' => $modal])>

        {{-- Sidebar --}}
        <aside class="ac-sidebar shrink-0 border-b border-zinc-950/[0.06] bg-zinc-50/80 px-4 py-5 dark:border-white/[0.06] dark:bg-white/[0.02] sm:w-56 sm:border-b-0 sm:border-r sm:px-4 sm:py-6">
            <div class="px-2">
                <h2 class="text-[1.0625rem] font-bold tracking-tight">{{ __('accounts::ui.nav.title') }}</h2>
                <p class="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400">{{ __('accounts::ui.nav.subtitle') }}</p>
            </div>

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
                class="relative mt-4 sm:hidden"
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
                    class="flex w-full items-center justify-between rounded-md border border-zinc-950/10 bg-white px-3 py-2 text-[0.8125rem] font-medium dark:border-white/10 dark:bg-zinc-900"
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
                    class="absolute z-10 mt-1 w-full overflow-hidden rounded-lg border border-zinc-950/[0.08] bg-white p-1 shadow-lg dark:border-white/10 dark:bg-zinc-900"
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

            {{-- Desktop nav --}}
            <nav class="mt-5 hidden space-y-0.5 sm:block" aria-label="{{ __('accounts::ui.nav.title') }}">
                @foreach ($pages as $page)
                    <button
                        type="button"
                        wire:click="switchTab('{{ $page['slug'] }}')"
                        @class([
                            'ac-nav-item flex w-full items-center gap-2.5 rounded-md px-2 py-1.5 text-left text-[0.8125rem] font-medium transition focus:outline-none focus-visible:ring-2 focus-visible:ring-zinc-950 dark:focus-visible:ring-zinc-300',
                            'bg-zinc-950/[0.06] text-zinc-950 dark:bg-white/10 dark:text-white' => $tab === $page['slug'],
                            'text-zinc-600 hover:bg-zinc-950/[0.03] hover:text-zinc-950 dark:text-zinc-400 dark:hover:bg-white/5 dark:hover:text-white' => $tab !== $page['slug'],
                        ])
                        @if ($tab === $page['slug']) aria-current="page" @endif
                    >
                        <span class="size-4 shrink-0 text-zinc-500 dark:text-zinc-400 [&>svg]:size-4">{!! $page['icon'] !!}</span>
                        {{ $page['label'] }}
                    </button>
                @endforeach
            </nav>
        </aside>

        {{-- Content --}}
        <div class="ac-content min-w-0 flex-1 px-5 py-6 sm:px-8 sm:py-7">
            @if ($activePage['component'])
                @livewire($activePage['component'], [], key('accounts-tab-'.$activePage['slug']))
            @elseif ($activePage['view'])
                @include($activePage['view'])
            @endif
        </div>
    </div>
</div>
