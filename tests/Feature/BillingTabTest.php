<?php

use Devdojo\Accounts\Livewire\BillingTab;
use Devdojo\Accounts\Tests\Fixtures\User;
use Devdojo\Billing\Models\Plan;
use Devdojo\Billing\Models\Subscription;
use Devdojo\Billing\Traits\HasSubscriptions;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;

/*
 * Broad billing-tab coverage against the REAL devdojo/billing models — the
 * cross-package seam the tab renders through on the platform (subscription
 * datetime casts included). Focused price-string cases live in
 * BillingPriceTest.
 *
 * devdojo/billing is a suggest-only dependency: it is not in this package's
 * vendor (neither symlinked nor copied), so its models and trait are
 * autoloaded straight from the sibling workspace checkout — the same source
 * the platform's Composer path repo symlinks in. The autoloader deliberately
 * refuses everything outside Models/Traits/Support — most importantly the
 * BillingServiceProvider — so Accounts::billingInstalled() stays false and
 * the shell's "billing tab hidden when the package is missing" coverage is
 * unaffected for the rest of the suite.
 */

spl_autoload_register(function (string $class): void {
    foreach (['Devdojo\\Billing\\Models\\', 'Devdojo\\Billing\\Traits\\', 'Devdojo\\Billing\\Support\\'] as $prefix) {
        if (str_starts_with($class, $prefix)) {
            $file = dirname(__DIR__, 3).'/billing/src/'.str_replace('\\', '/', substr($class, strlen('Devdojo\\Billing\\'))).'.php';

            if (is_file($file)) {
                require $file;
            }

            return;
        }
    }
});

beforeEach(function () {
    if (! is_dir(dirname(__DIR__, 3).'/billing/src')) {
        $this->markTestSkipped('The devdojo/billing package is not checked out beside this package.');
    }

    // The billing tables (mirroring the billing package's migrations) —
    // enough of them for the tab's plan/subscription reads.
    Schema::create('plans', function (Blueprint $table) {
        $table->increments('id');
        $table->string('name');
        $table->text('description')->nullable();
        $table->string('features')->nullable();
        $table->string('monthly_price_id')->nullable();
        $table->string('yearly_price_id')->nullable();
        $table->string('onetime_price_id')->nullable();
        $table->boolean('active')->default(1);
        $table->unsignedBigInteger('role_id')->nullable();
        $table->boolean('default')->default(0);
        $table->string('monthly_price')->nullable();
        $table->string('yearly_price')->nullable();
        $table->string('onetime_price')->nullable();
        $table->string('currency')->nullable();
        $table->timestamps();
    });

    Schema::create('subscriptions', function (Blueprint $table) {
        $table->id();
        $table->morphs('billable');
        $table->unsignedInteger('plan_id');
        $table->string('vendor_slug');
        $table->string('vendor_product_id')->nullable();
        $table->string('vendor_transaction_id')->nullable();
        $table->string('vendor_customer_id')->nullable();
        $table->string('vendor_subscription_id')->nullable();
        $table->string('status');
        $table->string('cycle')->default('month');
        $table->integer('seats')->default(1);
        $table->timestamp('trial_ends_at')->nullable();
        $table->timestamp('ends_at')->nullable();
        $table->timestamp('cancelled_at')->nullable();
        $table->timestamp('last_payment_at')->nullable();
        $table->timestamp('next_payment_at')->nullable();
        $table->text('cancel_url')->nullable();
        $table->text('update_url')->nullable();
        $table->timestamps();
    });
});

function billingTabSubscriber(): User
{
    $user = new class extends User
    {
        use HasSubscriptions;
    };

    $user->forceFill([
        'name' => 'Tony Stark',
        'email' => 'tony@example.com',
        'password' => bcrypt('current-password'),
    ])->save();

    test()->actingAs($user);

    return $user;
}

function billingTabPlan(array $attributes = []): Plan
{
    return Plan::create(array_merge([
        'name' => 'Pro',
        'description' => 'Pro plan',
        'features' => ['a'],
        'monthly_price' => '10',
        'currency' => '$',
        'active' => true,
        'role_id' => 1,
    ], $attributes));
}

function billingTabSubscription(User $user, Plan $plan, array $attributes = []): Subscription
{
    return Subscription::create(array_merge([
        'billable_type' => 'user',
        'billable_id' => $user->id,
        'plan_id' => $plan->id,
        'vendor_slug' => 'stripe',
        'cycle' => 'month',
        'status' => 'active',
        'seats' => 1,
    ], $attributes));
}

it('renders the subscribed plan name, status, and renewal date', function () {
    $user = billingTabSubscriber();
    $plan = billingTabPlan();
    $renewsAt = now()->addMonth();

    billingTabSubscription($user, $plan, ['next_payment_at' => $renewsAt]);

    Livewire::test(BillingTab::class)
        ->assertSee('Pro')
        ->assertSee('$10/month')
        ->assertSee('Active')
        ->assertSee('Renews '.$renewsAt->format('M j, Y'));
});

it('renders the trial line when trial_ends_at is in the future', function () {
    $user = billingTabSubscriber();
    $plan = billingTabPlan();
    $trialEndsAt = now()->addDays(7);

    billingTabSubscription($user, $plan, ['trial_ends_at' => $trialEndsAt]);

    // The view calls ->isFuture() and ->format('M j, Y') on trial_ends_at —
    // this only renders because billing casts it to a datetime.
    Livewire::test(BillingTab::class)
        ->assertSee('Trial ends '.$trialEndsAt->format('M j, Y'));
});

it('shows the upgrade CTA to a user without a subscription', function () {
    Route::get('/billing/checkout', fn () => 'checkout')->name('billing.checkout');

    loginAsUser();

    Livewire::test(BillingTab::class)
        ->assertSee('Free')
        ->assertSee('You are on the free plan')
        ->assertSee('Upgrade');
});

it('prefers the stripe portal for the manage link, then falls back to update_url', function () {
    Route::get('/stripe/portal', fn () => 'portal')->name('stripe.portal');

    $user = billingTabSubscriber();
    $plan = billingTabPlan();

    billingTabSubscription($user, $plan, ['update_url' => 'https://vendor.test/manage']);

    config(['devdojo.billing.settings.billing_provider' => 'stripe']);

    Livewire::test(BillingTab::class)
        ->assertSeeHtml("window.location='".route('stripe.portal')."'")
        ->assertDontSeeHtml('https://vendor.test/manage');

    // Without a stripe portal (e.g. Paddle), the vendor's update_url wins.
    config(['devdojo.billing.settings.billing_provider' => 'paddle']);

    Livewire::test(BillingTab::class)
        ->assertSeeHtml("window.location='https://vendor.test/manage'");
});
