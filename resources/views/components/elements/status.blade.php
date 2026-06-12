@props([
    'message' => null,
])

@if ($message)
    <div
        x-data="{ shown: true }"
        x-show="shown"
        x-init="setTimeout(() => shown = false, 6000)"
        x-transition:leave="transition ease-in duration-300"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        {{ $attributes->class(['ac-status flex items-start gap-1.5 py-1 text-[0.8125rem] text-emerald-700 dark:text-emerald-400']) }}
        role="status"
    >
        <svg class="mt-0.5 size-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M20 6L9 17l-5-5"/>
        </svg>
        <span>{{ $message }}</span>
    </div>
@endif
