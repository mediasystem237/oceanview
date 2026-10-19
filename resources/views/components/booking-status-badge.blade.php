@props(['status'])

@php
    $config = config("reservations.statuses.{$status}", ['label' => $status, 'badge' => 'badge-ghost']);
@endphp

<span {{ $attributes->merge(['class' => 'badge whitespace-nowrap '.$config['badge']]) }}>{{ $config['label'] }}</span>
