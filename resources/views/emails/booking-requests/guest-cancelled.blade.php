@php
    $booking = $bookingRequest;
    $paid = $booking->amountPaid();
@endphp
<x-mail::message>
# Annulation en ligne par le client

**{{ $booking->name }}** vient d'annuler sa réservation depuis le site.

<x-mail::panel>
**Référence :** {{ $booking->reference }}<br>
**Hébergement :** {{ $booking->unit->getTranslation('name', 'fr') }}<br>
**Séjour prévu :** du {{ $booking->check_in->format('d/m/Y') }} au {{ $booking->check_out->format('d/m/Y') }}<br>
**Motif :** {{ $booking->cancellation_reason }}<br>
**Téléphone :** {{ $booking->phone }}
@if($paid > 0)
<br>**Déjà encaissé :** {{ number_format($paid, 0, ',', ' ') }} FCFA — à rembourser ou non selon vos conditions d'annulation.
@endif
</x-mail::panel>

Les dates sont de nouveau disponibles à la réservation.

<x-mail::button :url="route('admin.booking-requests.show', $booking)">
Voir la réservation
</x-mail::button>

{{ config('hotel.name') }}
</x-mail::message>
