@props(['user'])

@php
    $map = [
        'active' => ['badge-success badge-soft', 'Actif'],
        'pending' => ['badge-warning badge-soft', 'Invitation envoyée'],
        'expired' => ['badge-error badge-soft', 'Invitation expirée'],
        'deactivated' => ['badge-neutral badge-soft', 'Désactivé'],
    ];
    [$class, $label] = $map[$user->accountStatus()];
@endphp

<span {{ $attributes->merge(['class' => 'badge whitespace-nowrap '.$class]) }}>{{ $label }}</span>
