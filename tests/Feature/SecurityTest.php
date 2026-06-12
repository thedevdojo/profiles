<?php

use Devdojo\Accounts\Events\AccountDeleted;
use Devdojo\Accounts\Events\PasswordUpdated;
use Devdojo\Accounts\Livewire\Security;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

it('updates the password with the current password', function () {
    Event::fake([PasswordUpdated::class]);
    $user = loginAsUser();

    Livewire::test(Security::class)
        ->call('openForm', 'password')
        ->set('current_password', 'current-password')
        ->set('password', 'new-secret-password')
        ->set('password_confirmation', 'new-secret-password')
        ->call('savePassword')
        ->assertHasNoErrors()
        ->assertSet('open', null);

    expect(Hash::check('new-secret-password', $user->fresh()->password))->toBeTrue();
    Event::assertDispatched(PasswordUpdated::class);
});

it('rejects an incorrect current password', function () {
    loginAsUser();

    Livewire::test(Security::class)
        ->set('current_password', 'wrong')
        ->set('password', 'new-secret-password')
        ->set('password_confirmation', 'new-secret-password')
        ->call('savePassword')
        ->assertHasErrors(['current_password']);
});

it('requires the confirmation to match', function () {
    loginAsUser();

    Livewire::test(Security::class)
        ->set('current_password', 'current-password')
        ->set('password', 'new-secret-password')
        ->set('password_confirmation', 'different')
        ->call('savePassword')
        ->assertHasErrors(['password']);
});

it('lets passwordless users set a password without a current password', function () {
    $user = loginAsUser(['password' => null]);

    Livewire::test(Security::class)
        ->call('openForm', 'password')
        ->set('password', 'first-password-123')
        ->set('password_confirmation', 'first-password-123')
        ->call('savePassword')
        ->assertHasNoErrors();

    expect(Hash::check('first-password-123', $user->fresh()->password))->toBeTrue();
});

it('deletes other session records when asked to sign out other devices', function () {
    $user = loginAsUser();

    DB::table('sessions')->insert([
        ['id' => 'other-session', 'user_id' => $user->id, 'ip_address' => '1.1.1.1', 'user_agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) Chrome/120.0', 'payload' => '', 'last_activity' => time()],
    ]);

    Livewire::test(Security::class)
        ->set('current_password', 'current-password')
        ->set('password', 'new-secret-password')
        ->set('password_confirmation', 'new-secret-password')
        ->set('signOutOtherDevices', true)
        ->call('savePassword')
        ->assertHasNoErrors();

    expect(DB::table('sessions')->where('id', 'other-session')->exists())->toBeFalse();
});

it('lists active sessions with device metadata', function () {
    $user = loginAsUser();

    DB::table('sessions')->insert([
        ['id' => 'mac-session', 'user_id' => $user->id, 'ip_address' => '2.2.2.2', 'user_agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 Chrome/120.0.0.0 Safari/537.36', 'payload' => '', 'last_activity' => time()],
    ]);

    Livewire::test(Security::class)
        ->assertSee('Chrome')
        ->assertSee('macOS')
        ->assertSee('2.2.2.2');
});

it('revokes another session', function () {
    $user = loginAsUser();

    DB::table('sessions')->insert([
        ['id' => 'doomed', 'user_id' => $user->id, 'ip_address' => '3.3.3.3', 'user_agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0) CriOS/120.0', 'payload' => '', 'last_activity' => time()],
    ]);

    Livewire::test(Security::class)
        ->call('revokeSession', 'doomed');

    expect(DB::table('sessions')->where('id', 'doomed')->exists())->toBeFalse();
});

it('refuses to revoke the current session', function () {
    $user = loginAsUser();

    session()->setId('current-session-id');
    session()->start();

    DB::table('sessions')->insert([
        ['id' => session()->getId(), 'user_id' => $user->id, 'ip_address' => '4.4.4.4', 'user_agent' => 'x', 'payload' => '', 'last_activity' => time()],
    ]);

    Livewire::test(Security::class)
        ->call('revokeSession', session()->getId());

    expect(DB::table('sessions')->where('id', session()->getId())->exists())->toBeTrue();
});

it('requires the exact phrase to delete the account', function () {
    $user = loginAsUser();

    Livewire::test(Security::class)
        ->call('openForm', 'delete-account')
        ->set('confirmPhrase', 'delete account please')
        ->set('deletePassword', 'current-password')
        ->call('deleteAccount')
        ->assertHasErrors(['confirmPhrase']);

    expect($user->fresh())->not->toBeNull();
});

it('requires the password to delete the account', function () {
    $user = loginAsUser();

    Livewire::test(Security::class)
        ->call('openForm', 'delete-account')
        ->set('confirmPhrase', 'Delete account')
        ->set('deletePassword', 'wrong')
        ->call('deleteAccount')
        ->assertHasErrors(['deletePassword']);

    expect($user->fresh())->not->toBeNull();
});

it('deletes the account with phrase and password', function () {
    Event::fake([AccountDeleted::class]);
    $user = loginAsUser();

    Livewire::test(Security::class)
        ->call('openForm', 'delete-account')
        ->set('confirmPhrase', 'Delete account')
        ->set('deletePassword', 'current-password')
        ->call('deleteAccount')
        ->assertRedirect('/');

    expect($user->fresh())->toBeNull();
    expect(auth()->check())->toBeFalse();
    Event::assertDispatched(AccountDeleted::class);
});

it('blocks account deletion when the feature is disabled', function () {
    config(['devdojo.accounts.features.delete_account' => false]);
    loginAsUser();

    Livewire::test(Security::class)
        ->call('deleteAccount')
        ->assertStatus(403);
});

it('hides two-factor when the auth package is not installed', function () {
    loginAsUser();

    Livewire::test(Security::class)
        ->assertDontSee('Two-step verification');
});
