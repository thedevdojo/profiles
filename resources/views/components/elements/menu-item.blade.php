@props([
    'danger' => false,
    'href' => null,
])

@php
    $classes = $danger
        ? 'pf-menu-item flex w-full items-center gap-2 rounded-md px-2.5 py-1.5 text-left text-[0.8125rem] text-red-600 transition hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-950/40'
        : 'pf-menu-item flex w-full items-center gap-2 rounded-md px-2.5 py-1.5 text-left text-[0.8125rem] text-zinc-700 transition hover:bg-zinc-950/[0.04] hover:text-zinc-950 dark:text-zinc-300 dark:hover:bg-white/5 dark:hover:text-white';
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class([$classes]) }} role="menuitem">{{ $slot }}</a>
@else
    <button type="button" {{ $attributes->class([$classes]) }} role="menuitem">{{ $slot }}</button>
@endif
