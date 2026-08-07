<div class="ac-billing">
    <h1 class="text-[1.0625rem] font-bold tracking-tight">{{ __('accounts::ui.billing.title') }}</h1>

    <div class="mt-3 divide-y divide-zinc-950/[0.06] dark:divide-white/[0.06]">

        <x-accounts::elements.section :title="__('accounts::ui.billing.plan')" stacked>
            @if ($isSubscriber && $plan)
                <div class="rounded-xl border border-zinc-950/[0.08] bg-zinc-50/60 p-4 dark:border-white/10 dark:bg-white/[0.03]">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="flex size-10 flex-none items-center justify-center rounded-lg bg-zinc-950 text-white dark:bg-white dark:text-zinc-950">
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 2 2.4 4.86 5.36.78-3.88 3.78.92 5.34L12 14.24l-4.8 2.52.92-5.34L4.24 7.64l5.36-.78z"/></svg>
                            </span>
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <p class="text-[0.9375rem] font-semibold">{{ $plan->name }}</p>
                                    @if ($price)
                                        <span class="text-xs font-medium text-zinc-500 dark:text-zinc-400">{{ $price }}</span>
                                    @endif
                                    @if ($subscription?->status)
                                        <x-accounts::elements.badge :variant="in_array($subscription->status, ['active', 'trialing']) ? 'success' : 'warning'">
                                            {{ str($subscription->status)->headline() }}
                                        </x-accounts::elements.badge>
                                    @endif
                                </div>
                                <p class="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400">
                                    {{ __('accounts::ui.billing.cycle.'.($subscription->cycle ?? 'month')) }}
                                    @if ($subscription?->trial_ends_at?->isFuture())
                                        · {{ __('accounts::ui.billing.trial_ends', ['date' => $subscription->trial_ends_at->format('M j, Y')]) }}
                                    @elseif ($subscription?->cancelled_at && $subscription?->ends_at)
                                        · {{ __('accounts::ui.billing.ends', ['date' => $subscription->ends_at->format('M j, Y')]) }}
                                    @elseif ($subscription?->next_payment_at)
                                        · {{ __('accounts::ui.billing.renews', ['date' => $subscription->next_payment_at->format('M j, Y')]) }}
                                    @endif
                                </p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            @if ($manageUrl)
                                <x-accounts::elements.button variant="primary" size="sm" onclick="window.location='{{ $manageUrl }}'">
                                    {{ __('accounts::ui.billing.manage') }}
                                </x-accounts::elements.button>
                            @endif
                            @if ($plansUrl)
                                <x-accounts::elements.button variant="secondary" size="sm" onclick="window.location='{{ $plansUrl }}'">
                                    {{ __('accounts::ui.billing.view_plans') }}
                                </x-accounts::elements.button>
                            @endif
                        </div>
                    </div>

                    @if ($manageUrl)
                        <p class="mt-3 flex items-center gap-1.5 border-t border-zinc-950/[0.06] pt-3 text-xs text-zinc-500 dark:border-white/[0.06] dark:text-zinc-400">
                            <svg class="size-3.5 flex-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                            {{ __('accounts::ui.billing.portal_hint') }}
                        </p>
                    @endif
                </div>
            @else
                <div class="rounded-xl border border-zinc-950/[0.08] bg-zinc-50/60 p-4 dark:border-white/10 dark:bg-white/[0.03]">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-[0.9375rem] font-semibold">{{ __('accounts::ui.billing.free') }}</p>
                            <p class="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400">{{ __('accounts::ui.billing.no_subscription') }}</p>
                        </div>
                        @if ($plansUrl)
                            <x-accounts::elements.button variant="primary" size="sm" onclick="window.location='{{ $plansUrl }}'">
                                {{ __('accounts::ui.billing.upgrade') }}
                            </x-accounts::elements.button>
                        @endif
                    </div>
                </div>
            @endif
        </x-accounts::elements.section>

        @if ($invoicesUrl && $isSubscriber)
            <x-accounts::elements.section :title="__('accounts::ui.billing.invoices')" stacked>
                <div class="py-1">
                    <a href="{{ $invoicesUrl }}" class="ac-action-row group -mx-2 flex items-center gap-2 rounded-md px-2 py-1.5 text-[0.8125rem] font-medium text-zinc-600 transition hover:bg-zinc-950/[0.03] hover:text-zinc-950 dark:text-zinc-400 dark:hover:bg-white/5 dark:hover:text-white">
                        <svg class="size-3.5 text-zinc-400 transition group-hover:text-zinc-600 dark:group-hover:text-zinc-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M9 13h6M9 17h6"/></svg>
                        {{ __('accounts::ui.billing.view_invoices') }}
                    </a>
                </div>
            </x-accounts::elements.section>
        @endif

        @if ($appendView)
            {{-- The host app's own billing panel (legacy providers, usage,
                 credits…) rides below the package summary. --}}
            @include($appendView)
        @endif

    </div>
</div>
