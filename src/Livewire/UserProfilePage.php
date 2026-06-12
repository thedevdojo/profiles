<?php

namespace Devdojo\Accounts\Livewire;

/**
 * The full-page mount of the account area, used by the package route at
 * /user/profile/{tab?}. Renders the same shell inside a layout.
 */
class UserProfilePage extends UserProfile
{
    public bool $standalone = true;

    public function render()
    {
        return parent::render()
            ->layout(config('devdojo.accounts.routes.layout') ?: 'accounts::layouts.account', [
                'title' => __('accounts::ui.nav.title'),
            ]);
    }
}
