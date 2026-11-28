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

    /** Whether the component is rendered inside the modal mount (adds a close button). */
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

    /**
     * Switch to a top tab (section): opens its first page.
     */
    public function switchSection(string $section): void
    {
        foreach (Accounts::pages() as $page) {
            if ($page['section'] === $section) {
                $this->switchTab($page['slug']);

                return;
            }
        }
    }

    public function render()
    {
        $activePage = Accounts::page($this->tab) ?? Accounts::page('profile');

        // The active section's pages, bucketed by group in order of first
        // appearance — the sidebar renders one block per group.
        $groups = [];
        foreach (Accounts::pages() as $page) {
            if ($page['section'] !== $activePage['section']) {
                continue;
            }

            $key = $page['group'] ?? '';
            $groups[$key] ??= ['label' => $page['group'], 'pages' => []];
            $groups[$key]['pages'][] = $page;
        }

        return view('accounts::livewire.user-profile', [
            'pages' => array_merge(...array_column($groups, 'pages')),
            'groups' => array_values($groups),
            'sections' => Accounts::sections(),
            'activePage' => $activePage,
        ]);
    }
}
