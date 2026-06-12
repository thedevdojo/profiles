<?php

use Devdojo\Profiles\Livewire\UserProfile;
use Livewire\Livewire;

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
