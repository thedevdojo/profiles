@props([
    'user',
    'size' => 'md',
])

@php
    $sizes = [
        'sm' => 'size-7',
        'md' => 'size-9',
        'lg' => 'size-14',
        'xl' => 'size-16',
    ];

    $url = method_exists($user, 'profileAvatarUrl')
        ? $user->profileAvatarUrl()
        : \Devdojo\Accounts\Support\InitialsAvatar::generate($user->name ?? $user->email ?? '?');
@endphp

<img
    src="{{ $url }}"
    alt="{{ $user->name ?? '' }}"
    draggable="false"
    {{ $attributes->class(['ac-avatar shrink-0 rounded-full object-cover bg-zinc-100 dark:bg-zinc-800', $sizes[$size] ?? $sizes['md']]) }}
/>
