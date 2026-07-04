<?php

namespace Devdojo\Accounts\Livewire;

use Devdojo\Accounts\Accounts;
use Livewire\Component;

/**
 * The account area shell: sidebar navigation + the active tab. Embed it
 * anywhere with <livewire:accounts.user-profile /> or render it inside the
 * provided modal with <x-accounts::user-profile mode="modal" />.
 */
class UserProfile extends Component
{
    /** The active tab slug. */
    public string $tab = 'profile';

    /** Whether the component is mounted as its own page (deep-linkable tabs). */
    public bool $standalone = false;

    /** Whether the component is rendered inside the modal mount (adds a min-height). */
    public bool $modal = false;

    public function mount(?string $tab = null): void
    {
        $slugs = array_column(Accounts::pages(), 'slug');

        $this->tab = ($tab && in_array($tab, $slugs, true)) ? $tab : 'profile';
    }

    public function switchTab(string $slug): void
    {
        if (! Accounts::page($slug)) {
            return;
        }

        $this->tab = $slug;

        if ($this->standalone && ($url = Accounts::url($slug === 'profile' ? null : $slug))) {
            $this->dispatch('accounts-url-changed', url: $url);
        }
    }

    public function render()
    {
        return view('accounts::livewire.user-profile', [
            'pages' => Accounts::pages(),
            'activePage' => Accounts::page($this->tab) ?? Accounts::page('profile'),
        ]);
    }
}
