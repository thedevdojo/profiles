@props([
    'showName' => false,
    'mode' => 'page',
])

<livewire:profiles.user-button :show-name="$showName" :mode="$mode" />
