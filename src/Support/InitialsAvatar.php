<?php

namespace Devdojo\Accounts\Support;

/**
 * Generates a crisp SVG initials avatar as a data URI — deterministic per
 * name, rendered locally, no external avatar services.
 */
class InitialsAvatar
{
    protected const PALETTE = [
        ['#6366F1', '#4F46E5'], // indigo
        ['#0EA5E9', '#0284C7'], // sky
        ['#10B981', '#059669'], // emerald
        ['#F59E0B', '#D97706'], // amber
        ['#EF4444', '#DC2626'], // red
        ['#8B5CF6', '#7C3AED'], // violet
        ['#EC4899', '#DB2777'], // pink
        ['#14B8A6', '#0D9488'], // teal
    ];

    public static function generate(?string $name): string
    {
        $name = trim($name ?? '') ?: '?';
        $initials = static::initials($name);
        [$from, $to] = static::PALETTE[abs(crc32($name)) % count(static::PALETTE)];

        $svg = <<<SVG
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64">
            <defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="{$from}"/><stop offset="100%" stop-color="{$to}"/></linearGradient></defs>
            <rect width="64" height="64" fill="url(#g)"/>
            <text x="32" y="34" dominant-baseline="central" text-anchor="middle" font-family="ui-sans-serif, system-ui, -apple-system, sans-serif" font-size="24" font-weight="600" fill="#ffffff">{$initials}</text>
        </svg>
        SVG;

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    public static function initials(string $name): string
    {
        $words = preg_split('/[\s\-_.@]+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        $initials = collect($words)
            ->map(fn ($word) => mb_substr($word, 0, 1))
            ->take(2)
            ->implode('');

        return htmlspecialchars(mb_strtoupper($initials ?: '?'), ENT_QUOTES);
    }
}
