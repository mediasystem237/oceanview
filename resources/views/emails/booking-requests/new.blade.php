@php
    $due = $bookingRequest->amountDue();
@endphp
<x-mail::message>
# Nouvelle demande de réservation

Une nouvelle demande vient d'arriver sur le site.

@php $guest = $bookingRequest->guest; @endphp
@if($guest?->isAtRisk())
**Attention, client signalé :** {{ $guest->flagLabel() ?? 'no-show(s) par le passé' }}{{ $guest->flag_reason ? ' — '.$guest->flag_reason : '' }}{{ $guest->noShowCount() ? ' ('.$guest->noShowCount().' no-show)' : '' }}.
@elseif($guest?->isLoyal())
Client fidèle : {{ $guest->stayCount() }} séjours déjà effectués.
@endif

<x-mail::panel>
**Référence :** {{ $bookingRequest->reference }}<br>
**Hébergement :** {{ $bookingRequest->unit->getTranslation('name', 'fr') }}<br>
**Dates :** du {{ $bookingRequest->check_in->format('d/m/Y') }} au {{ $bookingRequest->check_out->format('d/m/Y') }} ({{ $bookingRequest->nights() }} nuit(s))<br>
**Personnes :** {{ $bookingRequest->guests }}<br>
**Montant estimé :** {{ $due !== null ? number_format($due, 0, ',', ' ').' FCFA' : 'tarif à définir' }}<br>
**Client :** {{ $bookingRequest->name }}<br>
**Email :** {{ $bookingRequest->email }}<br>
**Téléphone :** {{ $bookingRequest->phone }}
@if($bookingRequest->message)
<br>**Message :** {{ $bookingRequest->message }}
@endif
</x-mail::panel>

<x-mail::button :url="route('admin.booking-requests.show', $bookingRequest)">
Traiter la demande
</x-mail::button>

Contacter le client sur WhatsApp : https://wa.me/{{ preg_replace('/\D/', '', $bookingRequest->phone) }}

{{ config('hotel.name') }}
</x-mail::message>
