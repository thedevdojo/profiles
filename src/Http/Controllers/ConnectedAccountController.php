<?php

namespace Devdojo\Profiles\Http\Controllers;

use Devdojo\Auth\Models\SocialProviderUser;
use Devdojo\Profiles\Profiles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Laravel\Socialite\Facades\Socialite;

/**
 * Links a social provider to the currently authenticated user — the piece
 * the devdojo/auth SocialController intentionally doesn't handle (its
 * callback signs users in; this one connects accounts).
 */
class ConnectedAccountController
{
    public function redirect(Request $request, string $provider): RedirectResponse
    {
        abort_unless($this->providerIsActive($provider), 404);

        $this->configureProvider($provider);

        return Socialite::driver($provider)->redirect();
    }

    public function callback(Request $request, string $provider): RedirectResponse
    {
        abort_unless($this->providerIsActive($provider), 404);

        $this->configureProvider($provider);

        $destination = Profiles::url() ?? '/';

        try {
            $socialiteUser = Socialite::driver($provider)->user();
        } catch (\Exception $e) {
            return redirect($destination)->with('profiles.error', __('We could not connect your :provider account. Please try again.', ['provider' => str($provider)->headline()]));
        }

        $user = $request->user();

        // Refuse to link a provider identity that already belongs to a
        // different user — that account should sign in instead.
        $existing = SocialProviderUser::where('provider_slug', $provider)
            ->where('provider_user_id', $socialiteUser->getId())
            ->first();

        if ($existing && (string) $existing->user_id !== (string) $user->getKey()) {
            return redirect($destination)->with('profiles.error', __('That :provider account is already connected to a different user.', ['provider' => str($provider)->headline()]));
        }

        $user->addOrUpdateSocialProviderUser($provider, [
            'provider_user_id' => $socialiteUser->getId(),
            'nickname' => $socialiteUser->getNickname(),
            'name' => $socialiteUser->getName(),
            'email' => $socialiteUser->getEmail(),
            'avatar' => $socialiteUser->getAvatar(),
            'provider_data' => json_encode($socialiteUser->user),
            'token' => $socialiteUser->token,
            'refresh_token' => $socialiteUser->refreshToken ?? null,
            'token_expires_at' => isset($socialiteUser->expiresIn) && $socialiteUser->expiresIn
                ? now()->addSeconds($socialiteUser->expiresIn)
                : null,
        ]);

        return redirect($destination)->with('profiles.success', __(':provider has been connected to your account.', ['provider' => str($provider)->headline()]));
    }

    protected function providerIsActive(string $provider): bool
    {
        if (! Profiles::connectedAccountsAvailable()) {
            return false;
        }

        return collect(Profiles::socialProviders())->contains(fn ($p) => $p->slug === $provider);
    }

    /**
     * Push the provider credentials from the devdojo/auth config into the
     * services config, pointing the redirect at our linking callback.
     */
    protected function configureProvider(string $provider): void
    {
        $config = config("devdojo.auth.providers.{$provider}", []);

        config(["services.{$provider}" => array_filter([
            'client_id' => $config['client_id'] ?? null,
            'client_secret' => $config['client_secret'] ?? null,
        ]) + ['redirect' => route('profiles.connect.callback', ['provider' => $provider])]]);
    }
}
