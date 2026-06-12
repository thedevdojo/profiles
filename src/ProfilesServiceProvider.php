<?php

namespace Devdojo\Profiles;

use Devdojo\Profiles\Livewire\BillingTab;
use Devdojo\Profiles\Livewire\ProfileDetails;
use Devdojo\Profiles\Livewire\Security;
use Devdojo\Profiles\Livewire\UserButton;
use Devdojo\Profiles\Livewire\UserProfile;
use Devdojo\Profiles\Livewire\UserProfilePage;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class ProfilesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/profiles.php', 'devdojo.profiles');

        // Legacy configs (dynamic key/value profile fields + privacy) keep
        // their original top-level keys so existing references still work.
        $this->mergeConfigFrom(__DIR__.'/../config/profile.php', 'profile');
        $this->mergeConfigFrom(__DIR__.'/../config/privacy.php', 'privacy');
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'profiles');
        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'profiles');

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/profiles.php' => config_path('devdojo/profiles.php'),
                __DIR__.'/../config/profile.php' => config_path('profile.php'),
                __DIR__.'/../config/privacy.php' => config_path('privacy.php'),
            ], 'profiles:config');

            $this->publishes([
                __DIR__.'/../database/migrations' => database_path('migrations'),
            ], 'profiles:migrations');

            $this->publishes([
                __DIR__.'/../resources/views' => resource_path('views/vendor/profiles'),
            ], 'profiles:views');

            $this->publishes([
                __DIR__.'/../resources/lang' => lang_path('vendor/profiles'),
            ], 'profiles:lang');
        }

        // Feature toggle — default-on when no foundation config is present,
        // so the package still works standalone.
        if (! config('foundation.features.profiles', true)) {
            return;
        }

        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        if (class_exists(Livewire::class)) {
            $this->registerLivewireComponents();
        }

        if (config('devdojo.profiles.routes.enabled', true)) {
            $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
        }

        Blade::anonymousComponentPath(__DIR__.'/../resources/views/components', 'profiles');
    }

    protected function registerLivewireComponents(): void
    {
        Livewire::component('profiles.user-profile', UserProfile::class);
        // The full-page variant is mounted by class from the package route;
        // without a registered alias Livewire cannot resolve the component
        // name in the page snapshot on subsequent update requests.
        Livewire::component('profiles.user-profile-page', UserProfilePage::class);
        Livewire::component('profiles.profile-details', ProfileDetails::class);
        Livewire::component('profiles.security', Security::class);
        Livewire::component('profiles.billing', BillingTab::class);
        Livewire::component('profiles.user-button', UserButton::class);
    }
}
