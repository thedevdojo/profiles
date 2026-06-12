<?php

namespace Devdojo\Accounts;

use Devdojo\Accounts\Livewire\BillingTab;
use Devdojo\Accounts\Livewire\ProfileDetails;
use Devdojo\Accounts\Livewire\Security;
use Devdojo\Accounts\Livewire\UserButton;
use Devdojo\Accounts\Livewire\UserProfile;
use Devdojo\Accounts\Livewire\UserProfilePage;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AccountsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/accounts.php', 'devdojo.accounts');

        // Legacy configs (dynamic key/value profile fields + privacy) keep
        // their original top-level keys so existing references still work.
        $this->mergeConfigFrom(__DIR__.'/../config/profile.php', 'profile');
        $this->mergeConfigFrom(__DIR__.'/../config/privacy.php', 'privacy');
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'accounts');
        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'accounts');

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/accounts.php' => config_path('devdojo/accounts.php'),
                __DIR__.'/../config/profile.php' => config_path('profile.php'),
                __DIR__.'/../config/privacy.php' => config_path('privacy.php'),
            ], 'accounts:config');

            $this->publishes([
                __DIR__.'/../database/migrations' => database_path('migrations'),
            ], 'accounts:migrations');

            $this->publishes([
                __DIR__.'/../resources/views' => resource_path('views/vendor/accounts'),
            ], 'accounts:views');

            $this->publishes([
                __DIR__.'/../resources/lang' => lang_path('vendor/accounts'),
            ], 'accounts:lang');
        }

        // Feature toggle — default-on when no foundation config is present,
        // so the package still works standalone.
        if (! config('foundation.features.accounts', true)) {
            return;
        }

        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        if (class_exists(Livewire::class)) {
            $this->registerLivewireComponents();
        }

        if (config('devdojo.accounts.routes.enabled', true)) {
            $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
        }

        Blade::anonymousComponentPath(__DIR__.'/../resources/views/components', 'accounts');
    }

    protected function registerLivewireComponents(): void
    {
        Livewire::component('accounts.user-profile', UserProfile::class);
        // The full-page variant is mounted by class from the package route;
        // without a registered alias Livewire cannot resolve the component
        // name in the page snapshot on subsequent update requests.
        Livewire::component('accounts.user-profile-page', UserProfilePage::class);
        Livewire::component('accounts.profile-details', ProfileDetails::class);
        Livewire::component('accounts.security', Security::class);
        Livewire::component('accounts.billing', BillingTab::class);
        Livewire::component('accounts.user-button', UserButton::class);
    }
}
