<?php

namespace Devdojo\Accounts;

use Devdojo\Auth\AuthServiceProvider;
use Devdojo\Billing\BillingServiceProvider;
use Illuminate\Support\Facades\Route;
use PragmaRX\Google2FA\Google2FA;

class Accounts
{
    /**
     * Custom pages registered at runtime via Accounts::registerPage().
     *
     * @var array<int, array>
     */
    protected static array $registeredPages = [];

    /**
     * Container key under which the computed pages() array is memoized for
     * the rest of the request. The cache rides on the application instance —
     * not a static property — so it can never leak across requests in
     * long-running runtimes (Octane, queue workers) or across tests.
     */
    protected const PAGES_CACHE_KEY = 'devdojo.accounts.pages';

    /**
     * Determine whether a feature section is enabled in config.
     */
    public static function feature(string $key): bool
    {
        return (bool) config("devdojo.accounts.features.{$key}", true);
    }

    /**
     * Register a custom account page at runtime (e.g. from a service
     * provider). Accepts the same keys as the custom_pages config, plus an
     * optional 'when' closure for per-user visibility:
     *
     *     Accounts::registerPage([
     *         'slug' => 'api-keys',
     *         'label' => 'API Keys',
     *         'icon' => '<svg …>',
     *         'view' => 'pages.account.api-keys',   // or 'component' => alias
     *         'when' => fn () => auth()->user()?->can('manage-api-keys'),
     *         'section' => 'Developers',   // optional top tab (default: nav.default_section)
     *         'group' => 'developer',      // optional sidebar group; a divider separates groups
     *     ]);
     */
    public static function registerPage(array $page): void
    {
        static::$registeredPages[] = $page;

        static::forgetPagesCache();
    }

    /**
     * Forget all runtime-registered pages (useful in tests).
     */
    public static function flushPages(): void
    {
        static::$registeredPages = [];

        static::forgetPagesCache();
    }

    /**
     * Drop the per-request pages() memo so the next call recomputes.
     */
    protected static function forgetPagesCache(): void
    {
        app()->forgetInstance(static::PAGES_CACHE_KEY);
    }

    /**
     * Whether the devdojo/auth package is installed.
     */
    public static function authInstalled(): bool
    {
        return class_exists(AuthServiceProvider::class);
    }

    /**
     * Whether the devdojo/billing package is installed and enabled.
     */
    public static function billingInstalled(): bool
    {
        return class_exists(BillingServiceProvider::class)
            && config('foundation.features.billing', true);
    }

    /**
     * Whether TOTP two-factor authentication can be offered. Requires the
     * devdojo/auth package (which brings the 2FA columns and google2fa).
     */
    public static function twoFactorAvailable(): bool
    {
        return static::feature('two_factor')
            && static::authInstalled()
            && class_exists(Google2FA::class)
            && config('devdojo.auth.settings.enable_2fa', true);
    }

    /**
     * Whether connected (social) accounts can be offered.
     */
    public static function connectedAccountsAvailable(): bool
    {
        if (! static::feature('connected_accounts') || ! static::authInstalled()) {
            return false;
        }

        return count(static::socialProviders()) > 0;
    }

    /**
     * Active social providers from the devdojo/auth configuration.
     *
     * @return array<int, object{slug: string, name: string, svg: ?string}>
     */
    public static function socialProviders(): array
    {
        $providers = [];

        foreach ((array) config('devdojo.auth.providers', []) as $slug => $provider) {
            if (! empty($provider['active'])) {
                $providers[] = (object) [
                    'slug' => $slug,
                    'name' => $provider['name'] ?? str($slug)->headline()->toString(),
                    'svg' => $provider['svg'] ?? null,
                ];
            }
        }

        return $providers;
    }

    /**
     * Whether the active devices section can be shown. Session metadata is
     * only available when sessions are stored in the database.
     */
    public static function sessionsAvailable(): bool
    {
        return static::feature('sessions') && config('session.driver') === 'database';
    }

    /**
     * Whether the billing tab should be shown.
     */
    public static function billingTabAvailable(): bool
    {
        return static::feature('billing') && static::billingInstalled();
    }

    /**
     * The pages (tabs) of the account area, in display order.
     *
     * Memoized per request: the shell calls this several times per render
     * (mount, nav, active-page resolution), and recomputing would re-run
     * every translation and every registered page's 'when' gate — often a
     * permission check — each time. registerPage()/flushPages() invalidate.
     *
     * @return array<int, array{slug: string, label: string, icon: string, component: ?string, view: ?string, section: string, group: ?string}>
     */
    public static function pages(): array
    {
        $app = app();

        if (! $app->bound(static::PAGES_CACHE_KEY)) {
            $app->instance(static::PAGES_CACHE_KEY, static::resolvePages());
        }

        return $app->make(static::PAGES_CACHE_KEY);
    }

    /**
     * Compute the pages array from scratch.
     *
     * @return array<int, array{slug: string, label: string, icon: string, component: ?string, view: ?string, section: string, group: ?string}>
     */
    protected static function resolvePages(): array
    {
        $pages = [
            [
                'slug' => 'profile',
                'label' => __('accounts::ui.nav.profile'),
                'icon' => static::icon('user'),
                'component' => 'accounts.profile-details',
                'view' => null,
            ],
            [
                'slug' => 'security',
                'label' => __('accounts::ui.nav.security'),
                'icon' => static::icon('shield'),
                'component' => 'accounts.security',
                'view' => null,
            ],
        ];

        if (static::billingTabAvailable()) {
            $pages[] = [
                'slug' => 'billing',
                'label' => __('accounts::ui.nav.billing'),
                'icon' => static::icon('credit-card'),
                'component' => 'accounts.billing',
                'view' => null,
            ];
        }

        $custom = array_merge(
            (array) config('devdojo.accounts.custom_pages', []),
            static::$registeredPages,
        );

        foreach ($custom as $page) {
            if (isset($page['when']) && is_callable($page['when']) && ! call_user_func($page['when'])) {
                continue;
            }

            $pages[] = [
                'slug' => $page['slug'],
                'label' => $page['label'] ?? str($page['slug'])->headline()->toString(),
                'icon' => $page['icon'] ?? static::icon('square-plus'),
                'component' => $page['component'] ?? null,
                'view' => $page['view'] ?? null,
                'section' => $page['section'] ?? null,
                'group' => $page['group'] ?? null,
            ];
        }

        // Pages without a section share the default one (the top tab label).
        return array_map(fn (array $page) => array_merge($page, [
            'section' => $page['section'] ?? (config('devdojo.accounts.navigation.default_section') ?: __('accounts::ui.nav.default_section')),
            'group' => $page['group'] ?? null,
        ]), $pages);
    }

    /**
     * The distinct page sections (rendered as top tabs when there is more
     * than one), in the order their first page appears.
     *
     * @return array<int, string>
     */
    public static function sections(): array
    {
        return array_values(array_unique(array_column(static::pages(), 'section')));
    }

    /**
     * Resolve a page definition by slug.
     */
    public static function page(string $slug): ?array
    {
        foreach (static::pages() as $page) {
            if ($page['slug'] === $slug) {
                return $page;
            }
        }

        return null;
    }

    /**
     * The URL of the full-page account area, when routes are enabled.
     */
    public static function url(?string $tab = null): ?string
    {
        if (! Route::has('accounts.show')) {
            return null;
        }

        return route('accounts.show', array_filter(['tab' => $tab]));
    }

    /**
     * A built-in nav icon by name.
     */
    public static function icon(string $name): string
    {
        return match ($name) {
            'user' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M5 21a7 7 0 0 1 14 0"/></svg>',
            'shield' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l7 3v5c0 4.5-3 8.5-7 10-4-1.5-7-5.5-7-10V6l7-3z"/></svg>',
            'credit-card' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18"/></svg>',
            'square-plus' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="4" width="16" height="16" rx="2"/><path d="M12 9v6M9 12h6"/></svg>',
            default => '',
        };
    }
}
