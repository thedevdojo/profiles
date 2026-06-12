<?php

namespace Devdojo\Profiles;

use Illuminate\Support\ServiceProvider;

class ProfilesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Merge under the top-level profile/privacy keys so existing
        // config('profile.fields') / config('privacy.defaults') references work.
        $this->mergeConfigFrom(__DIR__.'/../config/profile.php', 'profile');
        $this->mergeConfigFrom(__DIR__.'/../config/privacy.php', 'privacy');
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/profile.php' => config_path('profile.php'),
                __DIR__.'/../config/privacy.php' => config_path('privacy.php'),
            ], 'profiles:config');

            $this->publishes([
                __DIR__.'/../database/migrations' => database_path('migrations'),
            ], 'profiles:migrations');
        }
    }
}
