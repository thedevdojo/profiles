<?php

use Devdojo\Profiles\Events\EmailChanged;
use Devdojo\Profiles\Events\ProfileUpdated;
use Devdojo\Profiles\Livewire\ProfileDetails;
use Devdojo\Profiles\Models\PendingEmailChange;
use Devdojo\Profiles\Notifications\EmailChangeVerification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

it('updates the name', function () {
    Event::fake([ProfileUpdated::class]);
    $user = loginAsUser();

    Livewire::test(ProfileDetails::class)
        ->call('openForm', 'profile')
        ->set('name', 'Pepper Potts')
        ->call('saveProfile')
        ->assertHasNoErrors()
        ->assertSet('open', null);

    expect($user->fresh()->name)->toBe('Pepper Potts');
    Event::assertDispatched(ProfileUpdated::class);
});

it('requires a name', function () {
    loginAsUser();

    Livewire::test(ProfileDetails::class)
        ->call('openForm', 'profile')
        ->set('name', '')
        ->call('saveProfile')
        ->assertHasErrors(['name' => 'required']);
});

it('uploads an avatar', function () {
    Storage::fake('public');
    $user = loginAsUser();

    Livewire::test(ProfileDetails::class)
        ->call('openForm', 'profile')
        ->set('avatar', UploadedFile::fake()->image('me.png', 200, 200))
        ->call('saveProfile')
        ->assertHasNoErrors();

    $user->refresh();
    expect($user->avatar)->not->toBeNull();
    Storage::disk('public')->assertExists($user->avatar);
    expect($user->hasUploadedAvatar())->toBeTrue();
});

it('rejects non-image avatars', function () {
    Storage::fake('public');
    loginAsUser();

    Livewire::test(ProfileDetails::class)
        ->call('openForm', 'profile')
        ->set('avatar', UploadedFile::fake()->create('evil.pdf', 100, 'application/pdf'))
        ->call('saveProfile')
        ->assertHasErrors(['avatar']);
});

it('removes an uploaded avatar and falls back to initials', function () {
    Storage::fake('public');
    $user = loginAsUser();

    Livewire::test(ProfileDetails::class)
        ->call('openForm', 'profile')
        ->set('avatar', UploadedFile::fake()->image('me.png'))
        ->call('saveProfile');

    $path = $user->fresh()->avatar;

    Livewire::test(ProfileDetails::class)
        ->call('openForm', 'profile')
        ->call('removeAvatar');

    Storage::disk('public')->assertMissing($path);
    expect($user->fresh()->avatar)->toBeNull();
    expect($user->fresh()->profileAvatarUrl())->toStartWith('data:image/svg+xml');
});

it('starts an email change and sends a verification code', function () {
    Notification::fake();
    $user = loginAsUser();

    Livewire::test(ProfileDetails::class)
        ->call('openForm', 'email')
        ->set('newEmail', 'new@example.com')
        ->call('requestEmailChange')
        ->assertHasNoErrors()
        ->assertSet('open', 'email-verify');

    expect($user->fresh()->pendingEmailChange->email)->toBe('new@example.com');
    expect($user->fresh()->email)->toBe('tony@example.com');

    Notification::assertSentOnDemand(EmailChangeVerification::class);
});

it('rejects an email already in use', function () {
    createUser(['email' => 'taken@example.com', 'username' => null]);
    loginAsUser(['email' => 'mine@example.com', 'username' => 'mine']);

    Livewire::test(ProfileDetails::class)
        ->call('openForm', 'email')
        ->set('newEmail', 'taken@example.com')
        ->call('requestEmailChange')
        ->assertHasErrors(['newEmail']);
});

it('confirms an email change with the correct code', function () {
    Event::fake([EmailChanged::class]);
    $user = loginAsUser();

    PendingEmailChange::create([
        'user_id' => $user->id,
        'email' => 'new@example.com',
        'code' => Hash::make('123456'),
        'expires_at' => now()->addMinutes(10),
    ]);

    Livewire::test(ProfileDetails::class)
        ->set('open', 'email-verify')
        ->set('code', '123456')
        ->call('confirmEmailChange')
        ->assertHasNoErrors();

    $user->refresh();
    expect($user->email)->toBe('new@example.com');
    expect($user->email_verified_at)->not->toBeNull();
    expect($user->pendingEmailChange)->toBeNull();
    Event::assertDispatched(EmailChanged::class);
});

it('rejects a wrong code and counts attempts', function () {
    $user = loginAsUser();

    $pending = PendingEmailChange::create([
        'user_id' => $user->id,
        'email' => 'new@example.com',
        'code' => Hash::make('123456'),
        'expires_at' => now()->addMinutes(10),
    ]);

    Livewire::test(ProfileDetails::class)
        ->set('code', '000000')
        ->call('confirmEmailChange')
        ->assertHasErrors(['code']);

    expect($pending->fresh()->attempts)->toBe(1);
    expect($user->fresh()->email)->toBe('tony@example.com');
});

it('invalidates the pending change after five failed attempts', function () {
    $user = loginAsUser();

    PendingEmailChange::create([
        'user_id' => $user->id,
        'email' => 'new@example.com',
        'code' => Hash::make('123456'),
        'attempts' => 5,
        'expires_at' => now()->addMinutes(10),
    ]);

    Livewire::test(ProfileDetails::class)
        ->set('code', '123456')
        ->call('confirmEmailChange')
        ->assertHasErrors(['code']);

    expect($user->fresh()->pendingEmailChange)->toBeNull();
});

it('rejects an expired code', function () {
    $user = loginAsUser();

    PendingEmailChange::create([
        'user_id' => $user->id,
        'email' => 'new@example.com',
        'code' => Hash::make('123456'),
        'expires_at' => now()->subMinute(),
    ]);

    Livewire::test(ProfileDetails::class)
        ->set('code', '123456')
        ->call('confirmEmailChange')
        ->assertHasErrors(['code']);

    expect($user->fresh()->email)->toBe('tony@example.com');
});

it('cancels a pending email change', function () {
    $user = loginAsUser();

    PendingEmailChange::create([
        'user_id' => $user->id,
        'email' => 'new@example.com',
        'code' => Hash::make('123456'),
        'expires_at' => now()->addMinutes(10),
    ]);

    Livewire::test(ProfileDetails::class)
        ->call('cancelEmailChange');

    expect($user->fresh()->pendingEmailChange)->toBeNull();
});

it('updates the username when the feature is enabled', function () {
    config(['devdojo.profiles.features.username' => true]);
    $user = loginAsUser();

    Livewire::test(ProfileDetails::class)
        ->call('openForm', 'username')
        ->set('username', 'ironman')
        ->call('saveUsername')
        ->assertHasNoErrors();

    expect($user->fresh()->username)->toBe('ironman');
});

it('rejects a taken username', function () {
    config(['devdojo.profiles.features.username' => true]);
    createUser(['email' => 'other@example.com', 'username' => 'ironman']);
    loginAsUser();

    Livewire::test(ProfileDetails::class)
        ->set('username', 'ironman')
        ->call('saveUsername')
        ->assertHasErrors(['username']);
});

it('does not expose the username form when the feature is disabled', function () {
    loginAsUser();

    Livewire::test(ProfileDetails::class)
        ->call('saveUsername')
        ->assertStatus(403);
});
