@props(['booking'])

@php
    $status = $booking->paymentStatus();
    $config = config("reservations.payment_statuses.{$status}");
@endphp

<span {{ $attributes->merge(['class' => 'badge whitespace-nowrap '.$config['badge']]) }}>{{ $config['label'] }}</span>
