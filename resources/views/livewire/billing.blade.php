<div class="pf-billing">
    <h1 class="text-[1.0625rem] font-bold tracking-tight">{{ __('profiles::ui.billing.title') }}</h1>

    <div class="mt-3 divide-y divide-zinc-950/[0.06] dark:divide-white/[0.06]">

        <x-profiles::elements.section :title="__('profiles::ui.billing.plan')">
            @if ($isSubscriber && $plan)
                <div class="rounded-lg border border-zinc-950/[0.08] bg-zinc-50/60 p-4 dark:border-white/10 dark:bg-white/[0.03]">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <div class="flex items-center gap-2">
                                <p class="text-[0.9375rem] font-semibold">{{ $plan->name }}</p>
                                @if ($subscription?->status)
                                    <x-profiles::elements.badge :variant="in_array($subscription->status, ['active', 'trialing']) ? 'success' : 'warning'">
                                        {{ str($subscription->status)->headline() }}
                                    </x-profiles::elements.badge>
                                @endif
                            </div>
                            <p class="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400">
                                {{ __('profiles::ui.billing.cycle.'.($subscription->cycle ?? 'month')) }}
                                @if ($subscription?->trial_ends_at?->isFuture())
                                    · {{ __('profiles::ui.billing.trial_ends', ['date' => $subscription->trial_ends_at->format('M j, Y')]) }}
                                @elseif ($subscription?->cancelled_at && $subscription?->ends_at)
                                    · {{ __('profiles::ui.billing.ends', ['date' => $subscription->ends_at->format('M j, Y')]) }}
                                @elseif ($subscription?->next_payment_at)
                                    · {{ __('profiles::ui.billing.renews', ['date' => $subscription->next_payment_at->format('M j, Y')]) }}
                                @endif
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            @if ($manageUrl)
                                <x-profiles::elements.button variant="primary" size="sm" onclick="window.location='{{ $manageUrl }}'">
                                    {{ __('profiles::ui.billing.manage') }}
                                </x-profiles::elements.button>
                            @endif
                            @if ($plansUrl)
                                <x-profiles::elements.button variant="secondary" size="sm" onclick="window.location='{{ $plansUrl }}'">
                                    {{ __('profiles::ui.billing.view_plans') }}
                                </x-profiles::elements.button>
                            @endif
                        </div>
                    </div>
                </div>
            @else
                <div class="flex flex-wrap items-center justify-between gap-3 py-1">
                    <div class="flex items-center gap-2">
                        <p class="font-medium">{{ __('profiles::ui.billing.free') }}</p>
                        <span class="text-zinc-500 dark:text-zinc-400">— {{ __('profiles::ui.billing.no_subscription') }}</span>
                    </div>
                    @if ($plansUrl)
                        <x-profiles::elements.button variant="primary" size="sm" onclick="window.location='{{ $plansUrl }}'">
                            {{ __('profiles::ui.billing.view_plans') }}
                        </x-profiles::elements.button>
                    @endif
                </div>
            @endif
        </x-profiles::elements.section>

        @if ($invoicesUrl && $isSubscriber)
            <x-profiles::elements.section :title="__('profiles::ui.billing.invoices')">
                <div class="py-1">
                    <a href="{{ $invoicesUrl }}" class="pf-action-row group -mx-2 flex items-center gap-2 rounded-md px-2 py-1.5 text-[0.8125rem] font-medium text-zinc-600 transition hover:bg-zinc-950/[0.03] hover:text-zinc-950 dark:text-zinc-400 dark:hover:bg-white/5 dark:hover:text-white">
                        <svg class="size-3.5 text-zinc-400 transition group-hover:text-zinc-600 dark:group-hover:text-zinc-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M9 13h6M9 17h6"/></svg>
                        {{ __('profiles::ui.billing.view_invoices') }}
                    </a>
                </div>
            </x-profiles::elements.section>
        @endif

    </div>
</div>
