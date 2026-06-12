<?php

use Devdojo\Profiles\Livewire\BillingTab;
use Devdojo\Profiles\Livewire\ProfileDetails;
use Devdojo\Profiles\Livewire\Security;
use Devdojo\Profiles\Livewire\UserButton;
use Devdojo\Profiles\Livewire\UserProfile;
use Devdojo\Profiles\Livewire\UserProfilePage;
use Devdojo\Profiles\Profiles;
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

    config(['devdojo.profiles.custom_pages' => [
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
    config(['devdojo.profiles.features.delete_account' => false]);

    loginAsUser();

    $this->get('/user/profile/security')
        ->assertOk()
        ->assertDontSee('Delete account');
});

it('registers runtime pages with per-user visibility', function () {
    view()->addNamespace('test-fixtures', __DIR__.'/../Fixtures/views');

    Profiles::flushPages();
    Profiles::registerPage([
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

    Profiles::flushPages();
});

it('hides runtime pages when the visibility gate fails', function () {
    view()->addNamespace('test-fixtures', __DIR__.'/../Fixtures/views');

    Profiles::flushPages();
    Profiles::registerPage([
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

    Profiles::flushPages();
});

it('resolves every component alias in both directions', function () {
    $registry = app(ComponentRegistry::class);

    $aliases = [
        'profiles.user-profile' => UserProfile::class,
        'profiles.user-profile-page' => UserProfilePage::class,
        'profiles.profile-details' => ProfileDetails::class,
        'profiles.security' => Security::class,
        'profiles.billing' => BillingTab::class,
        'profiles.user-button' => UserButton::class,
    ];

    foreach ($aliases as $alias => $class) {
        expect($registry->getClass($alias))->toBe($class);
        expect($registry->getName($class))->toBe($alias);
    }
});
