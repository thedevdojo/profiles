@props([
    'variant' => 'neutral',
])

@php
    $variants = [
        'neutral' => 'bg-zinc-950/[0.05] text-zinc-600 dark:bg-white/10 dark:text-zinc-300',
        'warning' => 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20 dark:bg-amber-950/50 dark:text-amber-400 dark:ring-amber-400/20',
        'success' => 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20 dark:bg-emerald-950/50 dark:text-emerald-400 dark:ring-emerald-400/20',
        'danger' => 'bg-red-50 text-red-700 ring-1 ring-inset ring-red-600/20 dark:bg-red-950/50 dark:text-red-400 dark:ring-red-400/20',
    ];
@endphp

<span {{ $attributes->class(['ac-badge inline-flex items-center rounded px-1.5 py-0.5 text-[0.6875rem] font-medium leading-none', $variants[$variant] ?? $variants['neutral']]) }}>
    {{ $slot }}
</span>
