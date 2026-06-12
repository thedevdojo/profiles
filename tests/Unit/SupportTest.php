<?php

use Devdojo\Accounts\Support\Device;
use Devdojo\Accounts\Support\InitialsAvatar;

it('parses a macOS Chrome user agent', function () {
    $device = Device::parse('Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36');

    expect($device->browser)->toBe('Chrome');
    expect($device->platform)->toBe('macOS');
    expect($device->mobile)->toBeFalse();
});

it('parses an iPhone Safari user agent', function () {
    $device = Device::parse('Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1');

    expect($device->browser)->toBe('Safari');
    expect($device->platform)->toBe('iOS');
    expect($device->mobile)->toBeTrue();
});

it('handles a null user agent', function () {
    $device = Device::parse(null);

    expect($device->browser)->toBe('Unknown');
    expect($device->platform)->toBe('Unknown');
});

it('builds initials from a full name', function () {
    expect(InitialsAvatar::initials('Tony Stark'))->toBe('TS');
    expect(InitialsAvatar::initials('cher'))->toBe('C');
    expect(InitialsAvatar::initials(''))->toBe('?');
});

it('generates a deterministic svg data uri', function () {
    $a = InitialsAvatar::generate('Tony Stark');
    $b = InitialsAvatar::generate('Tony Stark');

    expect($a)->toBe($b);
    expect($a)->toStartWith('data:image/svg+xml;base64,');
    expect(base64_decode(substr($a, 26)))->toContain('TS');
});
