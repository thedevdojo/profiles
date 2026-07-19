<?php

use Devdojo\Accounts\Livewire\BillingTab;
use Devdojo\Accounts\Tests\Fixtures\User;
use Livewire\Livewire;

/*
 * Focused coverage for the plan-price string on the billing tab: the price
 * must match the subscribed cycle, and a one-time (lifetime) purchase must
 * render its one-off price with no per-period suffix. Broader billing-tab
 * behavior lives in BillingTabTest.
 */

function loginAsPricedSubscriber(string $cycle, array $planAttributes): void
{
    $user = new class extends User
    {
        public object $fakePlan;

        public object $fakeSubscription;

        public function subscriber(): bool
        {
            return true;
        }

        public function plan(): object
        {
            return $this->fakePlan;
        }

        public function latestSubscription(): object
        {
            return $this->fakeSubscription;
        }
    };

    $user->forceFill([
        'name' => 'Tony Stark',
        'email' => 'tony@example.com',
        'password' => bcrypt('current-password'),
    ])->save();

    $user->fakePlan = (object) array_merge([
        'name' => 'Pro',
        'currency' => '$',
        'monthly_price' => null,
        'yearly_price' => null,
        'onetime_price' => null,
    ], $planAttributes);

    $user->fakeSubscription = (object) [
        'cycle' => $cycle,
        'status' => 'active',
        'update_url' => null,
        'cancel_url' => null,
        'trial_ends_at' => null,
        'cancelled_at' => null,
        'ends_at' => null,
        'next_payment_at' => null,
    ];

    test()->actingAs($user);
}

it('renders a one-time subscription price without a period suffix', function () {
    loginAsPricedSubscriber('onetime', ['onetime_price' => '199', 'monthly_price' => '10']);

    Livewire::test(BillingTab::class)
        ->assertSee('$199')
        ->assertSee('Lifetime')
        ->assertDontSee('/month')
        ->assertDontSee('/year');
});

it('renders the monthly price for a monthly cycle', function () {
    loginAsPricedSubscriber('month', ['monthly_price' => '10']);

    Livewire::test(BillingTab::class)
        ->assertSee('$10/month')
        ->assertSee('Monthly');
});

it('renders the yearly price for a yearly cycle', function () {
    loginAsPricedSubscriber('year', ['yearly_price' => '100']);

    Livewire::test(BillingTab::class)
        ->assertSee('$100/year')
        ->assertSee('Yearly');
});

it('omits the price when the cycle has no numeric amount', function () {
    loginAsPricedSubscriber('onetime', ['monthly_price' => '10']);

    Livewire::test(BillingTab::class)
        ->assertSee('Pro')
        ->assertDontSee('$10');
});
