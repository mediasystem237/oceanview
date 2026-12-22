@php
    $booking = $bookingRequest;
    $status = $booking->status;
    $locale = $booking->locale ?: 'fr';
    $due = $booking->amountDue();
    $money = fn ($value) => number_format((float) $value, 0, ',', ' ').' FCFA';
    $plain = fn (?string $html) => trim(preg_replace("/\n{3,}/", "\n\n", strip_tags(str_replace(['</p>', '<br>', '<br/>', '</li>'], ["\n\n", "\n", "\n", "\n"], (string) $html))));
@endphp
<x-mail::message>
@if($status === \App\Models\BookingRequest::STATUS_CONFIRMED)
# {{ __('Votre réservation est confirmée') }}

{{ __('Bonjour :name,', ['name' => $booking->name]) }}

{{ __('Bonne nouvelle : votre réservation à :hotel est confirmée.', ['hotel' => config('hotel.name')]) }}
@elseif($status === \App\Models\BookingRequest::STATUS_CANCELLED)
# {{ __('Votre réservation est annulée') }}

{{ __('Bonjour :name,', ['name' => $booking->name]) }}

{{ __('Nous vous confirmons l\'annulation de votre réservation.') }}
@else
# {{ __('Votre demande de réservation') }}

{{ __('Bonjour :name,', ['name' => $booking->name]) }}

{{ __('Nous sommes désolés, nous ne pouvons pas donner suite à votre demande pour ces dates.') }}
@endif

<x-mail::panel>
**{{ __('Référence') }} :** {{ $booking->reference }}<br>
**{{ __('Hébergement') }} :** {{ $booking->unit->getTranslation('name', $locale) }}<br>
**{{ __('Dates') }} :** {{ $booking->check_in->locale($locale)->translatedFormat('j M Y') }} → {{ $booking->check_out->locale($locale)->translatedFormat('j M Y') }} ({{ __(':count nuit(s)', ['count' => $booking->nights()]) }})<br>
**{{ __('Voyageurs') }} :** {{ $booking->guests }}
@if($status === \App\Models\BookingRequest::STATUS_CONFIRMED && $due !== null)
<br>**{{ __('Montant du séjour') }} :** {{ $money($due) }}
@if($booking->deposit_amount > 0)
<br>**{{ __('Acompte demandé') }} :** {{ $money($booking->deposit_amount) }}
@endif
@endif
</x-mail::panel>

@if($status === \App\Models\BookingRequest::STATUS_CONFIRMED)
@if(config('hotel.payment_instructions'))
**{{ __('Comment régler l\'acompte') }}**

{{ $plain(config('hotel.payment_instructions')) }}

@endif
@if(config('hotel.cancellation_policy'))
**{{ __('Conditions d\'annulation') }}**

{{ $plain(config('hotel.cancellation_policy')) }}

@endif
<x-mail::button :url="$booking->guestUrl()">
{{ __('Voir ma réservation') }}
</x-mail::button>

**{{ __('Comment venir') }} :** {{ config('hotel.address') }}@if(config('hotel.map_url')) · [{{ __('Voir sur Google Maps') }}]({{ config('hotel.map_url') }})@endif

{{ __('Pour toute question avant votre arrivée, écrivez-nous sur WhatsApp au :phone.', ['phone' => config('hotel.phone_display')]) }}
@elseif($status === \App\Models\BookingRequest::STATUS_CANCELLED)
{{ __('Si un remboursement est prévu par nos conditions, nous vous contacterons pour l\'organiser.') }}
@else
{{ __('N\'hésitez pas à nous contacter sur WhatsApp pour d\'autres dates disponibles.') }}
@endif

{{ config('hotel.name') }}
</x-mail::message>
