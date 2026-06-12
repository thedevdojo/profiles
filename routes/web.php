<?php

use Devdojo\Profiles\Http\Controllers\ConnectedAccountController;
use Devdojo\Profiles\Livewire\UserProfilePage;
use Devdojo\Profiles\Profiles;
use Illuminate\Support\Facades\Route;
use Laravel\Socialite\Facades\Socialite;

$path = trim(config('devdojo.profiles.routes.path', 'user/profile'), '/');
$middleware = config('devdojo.profiles.routes.middleware', ['web', 'auth']);

Route::middleware($middleware)->group(function () use ($path) {
    if (Profiles::authInstalled() && class_exists(Socialite::class)) {
        Route::get("{$path}/connect/{provider}/redirect", [ConnectedAccountController::class, 'redirect'])
            ->name('profiles.connect');

        Route::get("{$path}/connect/{provider}/callback", [ConnectedAccountController::class, 'callback'])
            ->name('profiles.connect.callback');
    }

    Route::get("{$path}/{tab?}", UserProfilePage::class)
        ->where('tab', '[a-zA-Z0-9\-_]+')
        ->name('profiles.show');
});
