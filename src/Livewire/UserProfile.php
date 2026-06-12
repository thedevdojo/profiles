<?php

namespace Devdojo\Profiles\Livewire;

use Devdojo\Profiles\Profiles;
use Livewire\Component;

/**
 * The account area shell: sidebar navigation + the active tab. Embed it
 * anywhere with <livewire:profiles.user-profile /> or render it inside the
 * provided modal with <x-profiles::user-profile-modal />.
 */
class UserProfile extends Component
{
    /** The active tab slug. */
    public string $tab = 'profile';

    /** Whether the component is mounted as its own page (deep-linkable tabs). */
    public bool $standalone = false;

    public function mount(?string $tab = null): void
    {
        $slugs = array_column(Profiles::pages(), 'slug');

        $this->tab = ($tab && in_array($tab, $slugs, true)) ? $tab : 'profile';
    }

    public function switchTab(string $slug): void
    {
        if (! Profiles::page($slug)) {
            return;
        }

        $this->tab = $slug;

        if ($this->standalone && ($url = Profiles::url($slug === 'profile' ? null : $slug))) {
            $this->dispatch('profiles-url-changed', url: $url);
        }
    }

    public function render()
    {
        return view('profiles::livewire.user-profile', [
            'pages' => Profiles::pages(),
            'activePage' => Profiles::page($this->tab) ?? Profiles::page('profile'),
        ]);
    }
}
