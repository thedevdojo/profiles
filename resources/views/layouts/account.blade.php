@props([
    'title' => null,
])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full antialiased">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? __('profiles::ui.nav.title') }} · {{ config('app.name') }}</title>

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
    <main class="flex min-h-full flex-col items-center px-4 py-10 sm:py-16">
        <div class="w-full max-w-4xl">
            {{ $slot }}
        </div>
    </main>

    @livewireScripts
</body>
</html>
