@props([
    'variant' => 'primary',
    'size' => 'md',
])

@php
    $base = 'pf-button inline-flex items-center justify-center gap-1.5 font-medium rounded-md transition duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-zinc-950 dark:focus-visible:ring-zinc-300 dark:focus-visible:ring-offset-zinc-900 disabled:opacity-50 disabled:cursor-not-allowed';

    $sizes = [
        'sm' => 'px-2.5 py-1 text-xs',
        'md' => 'px-3 py-1.5 text-[0.8125rem]',
    ];

    $variants = [
        'primary' => 'bg-zinc-950 text-white shadow-[inset_0_1px_0_rgba(255,255,255,0.12)] hover:bg-zinc-800 dark:bg-white dark:text-zinc-950 dark:hover:bg-zinc-200',
        'secondary' => 'bg-white text-zinc-700 border border-zinc-950/10 shadow-sm hover:bg-zinc-50 hover:text-zinc-950 dark:bg-zinc-900 dark:text-zinc-300 dark:border-white/10 dark:hover:bg-zinc-800',
        'ghost' => 'text-zinc-600 hover:text-zinc-950 hover:bg-zinc-950/[0.04] dark:text-zinc-400 dark:hover:text-white dark:hover:bg-white/5',
        'danger' => 'bg-red-600 text-white hover:bg-red-700',
        'danger-ghost' => 'text-red-600 hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-950/40',
    ];
@endphp

<button {{ $attributes->merge(['type' => 'button'])->class([$base, $sizes[$size] ?? $sizes['md'], $variants[$variant] ?? $variants['primary']]) }}>
    {{ $slot }}
</button>
