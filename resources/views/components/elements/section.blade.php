@props([
    'title',
    'danger' => false,
])

<div {{ $attributes->class(['pf-section grid grid-cols-1 gap-x-8 gap-y-3 py-5 sm:grid-cols-[11rem_minmax(0,1fr)]']) }}>
    <div>
        <h3 @class([
            'pf-section-title text-[0.8125rem] font-medium',
            'text-zinc-900 dark:text-zinc-100' => ! $danger,
            'text-red-600 dark:text-red-400' => $danger,
        ])>{{ $title }}</h3>

        @isset($description)
            <p class="mt-1 text-xs leading-5 text-zinc-500 dark:text-zinc-400">{{ $description }}</p>
        @endisset
    </div>

    <div class="pf-section-content min-w-0 space-y-1">
        {{ $slot }}
    </div>
</div>
