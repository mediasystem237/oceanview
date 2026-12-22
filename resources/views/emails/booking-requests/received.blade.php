@php
    $booking = $bookingRequest;
    $due = $booking->amountDue();
    $money = fn ($value) => number_format((float) $value, 0, ',', ' ').' FCFA';
@endphp
<x-mail::message>
# {{ __('Nous avons bien reçu votre demande') }}

{{ __('Bonjour :name,', ['name' => $booking->name]) }}

{{ __('Merci pour votre demande de réservation. Nous vérifions la disponibilité et revenons vers vous rapidement pour la confirmer. Aucun paiement n\'est demandé pour l\'instant.') }}

<x-mail::panel>
**{{ __('Référence') }} :** {{ $booking->reference }}<br>
**{{ __('Hébergement') }} :** {{ $booking->unit->getTranslation('name', $booking->locale ?: 'fr') }}<br>
**{{ __('Arrivée') }} :** {{ $booking->check_in->locale($booking->locale ?: 'fr')->translatedFormat('l j F Y') }}<br>
**{{ __('Départ') }} :** {{ $booking->check_out->locale($booking->locale ?: 'fr')->translatedFormat('l j F Y') }}<br>
**{{ __('Durée') }} :** {{ __(':count nuit(s)', ['count' => $booking->nights()]) }} · {{ __(':count voyageur(s)', ['count' => $booking->guests]) }}
@if($due !== null)
<br>**{{ __('Montant estimé') }} :** {{ $money($due) }}
@if($booking->deposit_amount > 0)
<br>**{{ __('Acompte demandé à la confirmation') }} :** {{ $money($booking->deposit_amount) }}
@endif
@endif
</x-mail::panel>

<x-mail::button :url="$booking->guestUrl()">
{{ __('Suivre ma réservation') }}
</x-mail::button>

**{{ __('Comment venir') }} :** {{ config('hotel.address') }}@if(config('hotel.map_url')) · [{{ __('Voir sur Google Maps') }}]({{ config('hotel.map_url') }})@endif

{{ __('Une question ? Écrivez-nous sur WhatsApp au :phone en indiquant votre référence.', ['phone' => config('hotel.phone_display')]) }}

{{ config('hotel.name') }}
</x-mail::message>
