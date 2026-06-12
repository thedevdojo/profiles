<?php

use Devdojo\Accounts\Http\Controllers\ConnectedAccountController;
use Devdojo\Accounts\Livewire\UserProfilePage;
use Devdojo\Accounts\Accounts;
use Illuminate\Support\Facades\Route;
use Laravel\Socialite\Facades\Socialite;

$path = trim(config('devdojo.accounts.routes.path', 'user/profile'), '/');
$middleware = config('devdojo.accounts.routes.middleware', ['web', 'auth']);

Route::middleware($middleware)->group(function () use ($path) {
    if (Accounts::authInstalled() && class_exists(Socialite::class)) {
        Route::get("{$path}/connect/{provider}/redirect", [ConnectedAccountController::class, 'redirect'])
            ->name('accounts.connect');

        Route::get("{$path}/connect/{provider}/callback", [ConnectedAccountController::class, 'callback'])
            ->name('accounts.connect.callback');
    }

    Route::get("{$path}/{tab?}", UserProfilePage::class)
        ->where('tab', '[a-zA-Z0-9\-_]+')
        ->name('accounts.show');
});
