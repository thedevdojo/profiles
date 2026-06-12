@props([
    'title' => null,
])

<div
    x-data
    x-show="true"
    x-transition:enter="transition ease-out duration-200"
    x-transition:enter-start="opacity-0 -translate-y-1"
    x-transition:enter-end="opacity-100 translate-y-0"
    {{ $attributes->class(['pf-form-card rounded-lg border border-zinc-950/[0.08] bg-zinc-50/60 p-4 dark:border-white/10 dark:bg-white/[0.03]']) }}
>
    @if ($title)
        <h4 class="mb-3 text-[0.8125rem] font-semibold text-zinc-900 dark:text-zinc-100">{{ $title }}</h4>
    @endif

    {{ $slot }}
</div>
