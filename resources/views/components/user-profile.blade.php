@props([
    'tab' => null,
    'mode' => 'inline',
    'open' => false,
])

@if ($mode === 'modal')
    <x-accounts::user-profile-modal :tab="$tab" :open="$open" />
@else
    <livewire:accounts.user-profile :tab="$tab ?? 'profile'" />
@endif
