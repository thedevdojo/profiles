<?php

namespace Devdojo\Profiles\Livewire;

use Devdojo\Profiles\Profiles;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Livewire\Component;

/**
 * The avatar dropdown: identity header, "Manage account", custom menu items
 * from config, and sign out. Set mode="modal" to open the account area in a
 * modal (requires <x-profiles::user-profile-modal /> on the page) instead of
 * navigating to the profile page.
 */
class UserButton extends Component
{
    public bool $showName = false;

    /** 'page' navigates to the account page, 'modal' dispatches the modal. */
    public string $mode = 'page';

    public function signOut()
    {
        Auth::logout();

        Session::invalidate();
        Session::regenerateToken();

        return redirect(config('devdojo.auth.settings.redirect_after_logout', '/'));
    }

    public function render()
    {
        return view('profiles::livewire.user-button', [
            'user' => auth()->user(),
            'profileUrl' => Profiles::url(),
            'menu' => (array) config('devdojo.profiles.user_button.menu', []),
        ]);
    }
}
