@props([
    'icon' => 'plus',
])

<button {{ $attributes->merge(['type' => 'button'])->class(['ac-action-row group flex items-center gap-2 rounded-md px-2 py-1.5 -mx-2 text-[0.8125rem] font-medium text-zinc-600 transition hover:text-zinc-950 hover:bg-zinc-950/[0.03] focus:outline-none focus-visible:ring-2 focus-visible:ring-zinc-950 dark:text-zinc-400 dark:hover:text-white dark:hover:bg-white/5']) }}>
    @if ($icon === 'plus')
        <svg class="size-3.5 text-zinc-400 transition group-hover:text-zinc-600 dark:group-hover:text-zinc-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
            <path d="M12 5v14M5 12h14"/>
        </svg>
    @elseif ($icon === 'pencil')
        <svg class="size-3.5 text-zinc-400 transition group-hover:text-zinc-600 dark:group-hover:text-zinc-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/>
        </svg>
    @endif

    {{ $slot }}
</button>
