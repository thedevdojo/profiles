<?php

use Devdojo\Profiles\Livewire\UserButton;
use Livewire\Livewire;

it('renders the user identity', function () {
    loginAsUser();

    Livewire::test(UserButton::class)
        ->assertSee('Tony Stark')
        ->assertSee('tony@example.com')
        ->assertSee('Manage account')
        ->assertSee('Sign out');
});

it('renders custom menu items from config', function () {
    config(['devdojo.profiles.user_button.menu' => [
        ['label' => 'Dashboard', 'url' => '/dashboard'],
    ]]);

    loginAsUser();

    Livewire::test(UserButton::class)
        ->assertSee('Dashboard');
});

it('signs the user out', function () {
    loginAsUser();

    Livewire::test(UserButton::class)
        ->call('signOut')
        ->assertRedirect('/');

    expect(auth()->check())->toBeFalse();
});
