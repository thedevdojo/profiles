<?php

namespace Devdojo\Accounts\Support;

/**
 * A tiny, dependency-free user-agent parser. It only needs to answer the
 * questions the Active Devices list asks: which browser, which platform,
 * and is it a mobile device.
 */
class Device
{
    public function __construct(
        public readonly string $browser,
        public readonly string $platform,
        public readonly bool $mobile,
    ) {}

    public static function parse(?string $userAgent): static
    {
        $ua = $userAgent ?? '';

        return new static(
            browser: static::browser($ua),
            platform: static::platform($ua),
            mobile: static::isMobile($ua),
        );
    }

    public function label(): string
    {
        if ($this->browser === 'Unknown' && $this->platform === 'Unknown') {
            return __('accounts::ui.security.sessions.unknown_device');
        }

        return trim("{$this->browser} · {$this->platform}", ' ·');
    }

    protected static function browser(string $ua): string
    {
        return match (true) {
            str_contains($ua, 'Edg/') || str_contains($ua, 'Edge/') => 'Microsoft Edge',
            str_contains($ua, 'OPR/') || str_contains($ua, 'Opera') => 'Opera',
            str_contains($ua, 'SamsungBrowser') => 'Samsung Internet',
            str_contains($ua, 'Brave') => 'Brave',
            str_contains($ua, 'Arc/') => 'Arc',
            str_contains($ua, 'Firefox/') => 'Firefox',
            str_contains($ua, 'CriOS') => 'Chrome',
            str_contains($ua, 'Chrome/') => 'Chrome',
            str_contains($ua, 'Safari/') && str_contains($ua, 'Version/') => 'Safari',
            default => 'Unknown',
        };
    }

    protected static function platform(string $ua): string
    {
        return match (true) {
            str_contains($ua, 'iPhone') => 'iOS',
            str_contains($ua, 'iPad') => 'iPadOS',
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Mac OS X') || str_contains($ua, 'Macintosh') => 'macOS',
            str_contains($ua, 'CrOS') => 'ChromeOS',
            str_contains($ua, 'Linux') => 'Linux',
            default => 'Unknown',
        };
    }

    protected static function isMobile(string $ua): bool
    {
        return (bool) preg_match('/iPhone|Android.+Mobile|Windows Phone|webOS|BlackBerry/i', $ua);
    }
}
