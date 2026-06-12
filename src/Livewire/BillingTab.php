<?php

namespace Devdojo\Profiles\Livewire;

use Devdojo\Profiles\Profiles;
use Illuminate\Support\Facades\Route;
use Livewire\Component;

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

        return view('profiles::livewire.billing', [
            'available' => Profiles::billingTabAvailable(),
            'isSubscriber' => $isSubscriber,
            'plan' => $plan,
            'subscription' => $subscription,
            'manageUrl' => $manageUrl,
            'cancelUrl' => $subscription->cancel_url ?? null,
            'plansUrl' => Route::has('billing.checkout') ? route('billing.checkout') : null,
            'invoicesUrl' => Route::has('billing.invoices') ? route('billing.invoices') : null,
        ]);
    }
}
