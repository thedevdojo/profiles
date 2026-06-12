@props([
    'title',
    'line1' => null,
    'line2' => null,
])

<x-profiles::elements.form-card {{ $attributes }}>
    <h4 class="text-[0.8125rem] font-semibold text-zinc-900 dark:text-zinc-100">{{ $title }}</h4>

    @if ($line1)
        <p class="mt-1.5 text-[0.8125rem] leading-5 text-zinc-600 dark:text-zinc-400">{{ $line1 }}</p>
    @endif

    @if ($line2)
        <p class="mt-1 text-[0.8125rem] leading-5 text-zinc-600 dark:text-zinc-400">{{ $line2 }}</p>
    @endif

    {{ $slot }}

    <div class="mt-4 flex items-center justify-end gap-2">
        {{ $actions }}
    </div>
</x-profiles::elements.form-card>
