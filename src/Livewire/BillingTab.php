<?php

namespace Devdojo\Accounts\Livewire;

use Devdojo\Accounts\Accounts;
use Illuminate\Support\Facades\Route;
use Livewire\Component;
use Throwable;

/**
 * A thin, read-only billing summary that delegates the heavy lifting to the
 * devdojo/billing package: current plan, status, renewal, and links to the
 * checkout, customer portal, and invoices.
 */
class BillingTab extends Component
{
    protected function user()
    {
        return auth()->user();
    }

    /**
     * Resolve a route name to a URL. The billing pages are Folio pages, whose
     * names Route::has() can't see — so try the name and treat failure as
     * "this surface isn't installed".
     */
    protected function routeUrl(string $name): ?string
    {
        try {
            return route($name);
        } catch (Throwable) {
            return null;
        }
    }

    public function render()
    {
        $user = $this->user();

        $isSubscriber = method_exists($user, 'subscriber') && $user->subscriber();
        $plan = $isSubscriber && method_exists($user, 'plan') ? $user->plan() : null;
        $subscription = $isSubscriber && method_exists($user, 'latestSubscription') ? $user->latestSubscription() : null;

        $provider = config('devdojo.billing.settings.billing_provider');

        $manageUrl = null;
        if ($isSubscriber) {
            if ($provider === 'stripe' && Route::has('stripe.portal')) {
                $manageUrl = route('stripe.portal');
            } elseif ($subscription && filled($subscription->update_url ?? null)) {
                $manageUrl = $subscription->update_url;
            }
        }

        // The plan's display price for the subscribed cycle, when known. A
        // one-time (lifetime) purchase shows its one-off price with no
        // per-period suffix.
        $price = null;
        if ($plan && $subscription) {
            [$amount, $suffix] = match ($subscription->cycle) {
                'year' => [$plan->yearly_price, '/year'],
                'onetime' => [$plan->onetime_price, ''],
                default => [$plan->monthly_price, '/month'],
            };

            if (is_numeric($amount)) {
                $price = ($plan->currency ?? '$').$amount.$suffix;
            }
        }

        return view('accounts::livewire.billing', [
            'available' => Accounts::billingTabAvailable(),
            'isSubscriber' => $isSubscriber,
            'plan' => $plan,
            'price' => $price,
            'subscription' => $subscription,
            'manageUrl' => $manageUrl,
            'cancelUrl' => $subscription->cancel_url ?? null,
            'plansUrl' => $this->routeUrl('billing.checkout'),
            'invoicesUrl' => $this->routeUrl('billing.invoices'),
            // Apps can append their own panel (legacy providers, credits…)
            // below the package summary without forking this tab.
            'appendView' => config('devdojo.accounts.billing.append_view'),
        ]);
    }
}
