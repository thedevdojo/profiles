@props([
    'title',
    'danger' => false,
    // Full-width rows: the title sits above its content instead of in a
    // fixed left label column. For sections whose content is a wide card.
    'stacked' => false,
])

<div {{ $attributes->class([
    'ac-section grid grid-cols-1 gap-x-8 gap-y-3 py-5',
    'sm:grid-cols-[11rem_minmax(0,1fr)]' => ! $stacked,
]) }}>
    <div>
        <h3 @class([
            'ac-section-title text-[0.8125rem] font-medium',
            'text-zinc-900 dark:text-zinc-100' => ! $danger,
            'text-red-600 dark:text-red-400' => $danger,
        ])>{{ $title }}</h3>

        @isset($description)
            <p class="mt-1 text-xs leading-5 text-zinc-500 dark:text-zinc-400">{{ $description }}</p>
        @endisset
    </div>

    <div class="ac-section-content min-w-0 space-y-1">
        {{ $slot }}
    </div>
</div>
