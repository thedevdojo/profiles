@props([
    'label' => null,
    'error' => null,
    'hint' => null,
])

<div class="ac-field w-full">
    @if ($label)
        <label @if($attributes->has('id')) for="{{ $attributes->get('id') }}" @endif class="block mb-1 text-[0.8125rem] font-medium text-zinc-900 dark:text-zinc-100">
            {{ $label }}
        </label>
    @endif

    <input {{ $attributes->merge(['type' => 'text'])->class([
        'ac-input block w-full rounded-md border bg-white px-3 py-1.5 text-[0.8125rem] text-zinc-950 placeholder-zinc-400 shadow-sm transition duration-150',
        'focus:outline-none focus:ring-2 focus:ring-offset-0',
        'dark:bg-zinc-900 dark:text-white dark:placeholder-zinc-500',
        'border-zinc-950/10 focus:border-zinc-950/20 focus:ring-zinc-950/10 dark:border-white/10 dark:focus:ring-white/20' => ! $error,
        'border-red-500 focus:border-red-500 focus:ring-red-500/20' => $error,
    ]) }}>

    @if ($hint && ! $error)
        <p class="mt-1.5 text-xs text-zinc-500 dark:text-zinc-400">{{ $hint }}</p>
    @endif

    @if ($error)
        <p class="ac-error mt-1.5 text-xs text-red-600 dark:text-red-400">{{ $error }}</p>
    @endif
</div>
