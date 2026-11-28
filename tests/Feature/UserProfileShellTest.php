<?php

use Devdojo\Accounts\Accounts;
use Devdojo\Accounts\Livewire\BillingTab;
use Devdojo\Accounts\Livewire\ProfileDetails;
use Devdojo\Accounts\Livewire\Security;
use Devdojo\Accounts\Livewire\UserButton;
use Devdojo\Accounts\Livewire\UserProfile;
use Devdojo\Accounts\Livewire\UserProfilePage;
use Livewire\Livewire;
use Livewire\Mechanisms\ComponentRegistry;

it('renders the account page for authenticated users', function () {
    loginAsUser();

    $this->get('/user/profile')
        ->assertOk()
        ->assertSee('Account')
        ->assertSee('Profile details');
});

it('redirects guests away from the account page', function () {
    $this->get('/user/profile')->assertRedirect();
});

it('deep links to the security tab', function () {
    loginAsUser();

    $this->get('/user/profile/security')
        ->assertOk()
        ->assertSee('Password');
});

it('falls back to the profile tab for unknown tabs', function () {
    loginAsUser();

    Livewire::test(UserProfile::class, ['tab' => 'nope'])
        ->assertSet('tab', 'profile');
});

it('switches tabs', function () {
    loginAsUser();

    Livewire::test(UserProfile::class)
        ->call('switchTab', 'security')
        ->assertSet('tab', 'security')
        ->call('switchTab', 'nope')
        ->assertSet('tab', 'security');
});

it('hides the billing tab when the billing package is missing', function () {
    loginAsUser();

    Livewire::test(UserProfile::class)
        ->call('switchTab', 'billing')
        ->assertSet('tab', 'profile');
});

it('registers custom pages from config', function () {
    view()->addNamespace('test-fixtures', __DIR__.'/../Fixtures/views');

    config(['devdojo.accounts.custom_pages' => [
        ['slug' => 'api-keys', 'label' => 'API Keys', 'view' => 'test-fixtures::custom-page'],
    ]]);

    loginAsUser();

    Livewire::test(UserProfile::class)
        ->assertSee('API Keys')
        ->call('switchTab', 'api-keys')
        ->assertSet('tab', 'api-keys')
        ->assertSee('Custom page content.');
});

it('hides feature sections via config', function () {
    config(['devdojo.accounts.features.delete_account' => false]);

    loginAsUser();

    $this->get('/user/profile/security')
        ->assertOk()
        ->assertDontSee('Delete account');
});

it('registers runtime pages with per-user visibility', function () {
    view()->addNamespace('test-fixtures', __DIR__.'/../Fixtures/views');

    Accounts::flushPages();
    Accounts::registerPage([
        'slug' => 'admin-tools',
        'label' => 'Admin Tools',
        'view' => 'test-fixtures::custom-page',
        'when' => fn () => auth()->user()?->email === 'tony@example.com',
    ]);

    loginAsUser();

    Livewire::test(UserProfile::class)
        ->assertSee('Admin Tools')
        ->call('switchTab', 'admin-tools')
        ->assertSet('tab', 'admin-tools');

    Accounts::flushPages();
});

it('hides runtime pages when the visibility gate fails', function () {
    view()->addNamespace('test-fixtures', __DIR__.'/../Fixtures/views');

    Accounts::flushPages();
    Accounts::registerPage([
        'slug' => 'admin-tools',
        'label' => 'Admin Tools',
        'view' => 'test-fixtures::custom-page',
        'when' => fn () => false,
    ]);

    loginAsUser();

    Livewire::test(UserProfile::class)
        ->assertDontSee('Admin Tools')
        ->call('switchTab', 'admin-tools')
        ->assertSet('tab', 'profile');

    Accounts::flushPages();
});

it('renders inline without the modal shell by default', function () {
    loginAsUser();

    $this->blade('<x-accounts::user-profile />')
        ->assertSee('ac-card', false)
        ->assertDontSee('ac-modal');
});

it('renders the modal shell when mode is modal', function () {
    loginAsUser();

    $this->blade('<x-accounts::user-profile mode="modal" />')
        ->assertSee('ac-modal', false)
        ->assertSee('role="dialog"', false)
        ->assertSee('{ open: false }', false)
        ->assertSee('$dispatch(\'accounts-close-modal\')', false);
});

it('opens the modal on page load when open is true', function () {
    loginAsUser();

    $this->blade('<x-accounts::user-profile mode="modal" :open="true" />')
        ->assertSee('{ open: true }', false);
});

it('passes the tab through to the modal', function () {
    loginAsUser();

    $this->blade('<x-accounts::user-profile mode="modal" tab="security" />')
        ->assertSee('Password');
});

it('does not apply the modal min-height when embedded inline', function () {
    loginAsUser();

    Livewire::test(UserProfile::class)
        ->assertDontSeeHtml('sm:min-h-[28rem]');
});

it('resolves every component alias in both directions', function () {
    $registry = app(ComponentRegistry::class);

    $aliases = [
        'accounts.user-profile' => UserProfile::class,
        'accounts.user-profile-page' => UserProfilePage::class,
        'accounts.profile-details' => ProfileDetails::class,
        'accounts.security' => Security::class,
        'accounts.billing' => BillingTab::class,
        'accounts.user-button' => UserButton::class,
    ];

    foreach ($aliases as $alias => $class) {
        expect($registry->getClass($alias))->toBe($class);
        expect($registry->getName($class))->toBe($alias);
    }
});

it('renders sections as top tabs and switches to a section\'s first page', function () {
    view()->addNamespace('test-fixtures', __DIR__.'/../Fixtures/views');

    config(['devdojo.accounts.navigation.default_section' => 'Account Settings']);

    Accounts::flushPages();
    Accounts::registerPage(['slug' => 'invoices', 'label' => 'Invoices', 'view' => 'test-fixtures::custom-page', 'section' => 'Billing & Usage']);
    Accounts::registerPage(['slug' => 'usage', 'label' => 'Usage Meter', 'view' => 'test-fixtures::custom-page', 'section' => 'Billing & Usage', 'group' => 'Metering']);

    loginAsUser();

    Livewire::test(UserProfile::class)
        ->assertSee('Account Settings')
        ->assertSee('Billing &amp; Usage', false)
        ->assertDontSee('Metering')
        ->call('switchSection', 'Billing & Usage')
        ->assertSet('tab', 'invoices')
        ->assertSee('Metering')
        ->call('switchSection', 'Nope')
        ->assertSet('tab', 'invoices');

    expect(Accounts::sections())->toBe(['Account Settings', 'Billing & Usage']);

    Accounts::flushPages();
});
