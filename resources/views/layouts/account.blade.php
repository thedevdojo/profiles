@props([
    'title' => null,
])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full antialiased">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? __('accounts::ui.nav.title') }} · {{ config('app.name') }}</title>

    <style>[x-cloak] { display: none !important; }</style>

    @php
        $hasVite = is_file(public_path('hot')) || is_file(public_path('build/manifest.json'));
    @endphp

    @if ($hasVite)
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif

    @livewireStyles
</head>
<body class="h-full bg-zinc-50 text-zinc-950 dark:bg-zinc-950 dark:text-white">
    <main class="h-dvh p-2 sm:p-6">
        <div class="mx-auto h-full w-full max-w-6xl">
            {{ $slot }}
        </div>
    </main>

    @livewireScripts
</body>
</html>
