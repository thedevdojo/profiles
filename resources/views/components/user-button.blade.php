@props([
    'showName' => false,
    'mode' => 'page',
])

<livewire:accounts.user-button :show-name="$showName" :mode="$mode" />
