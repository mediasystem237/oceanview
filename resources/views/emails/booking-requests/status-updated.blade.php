@php
    $status = $bookingRequest->status;
    $due = $bookingRequest->amountDue();
    $money = fn ($value) => number_format((float) $value, 0, ',', ' ').' FCFA';
@endphp
<x-mail::message>
@if($status === \App\Models\BookingRequest::STATUS_CONFIRMED)
# Votre réservation est confirmée

Bonjour {{ $bookingRequest->name }},

Bonne nouvelle, votre réservation à {{ config('hotel.name') }} est confirmée.
@elseif($status === \App\Models\BookingRequest::STATUS_CANCELLED)
# Votre réservation est annulée

Bonjour {{ $bookingRequest->name }},

Nous vous confirmons l'annulation de votre réservation.
@if($bookingRequest->cancellation_reason)

Motif : {{ $bookingRequest->cancellation_reason }}
@endif
@else
# Votre demande de réservation

Bonjour {{ $bookingRequest->name }},

Nous sommes désolés, nous ne pouvons pas donner suite à votre demande pour ces dates.
@endif

<x-mail::panel>
**Référence :** {{ $bookingRequest->reference }}<br>
**Hébergement :** {{ $bookingRequest->unit->getTranslation('name', 'fr') }}<br>
**Dates :** du {{ $bookingRequest->check_in->format('d/m/Y') }} au {{ $bookingRequest->check_out->format('d/m/Y') }} ({{ $bookingRequest->nights() }} nuit(s))<br>
**Personnes :** {{ $bookingRequest->guests }}
@if($status === \App\Models\BookingRequest::STATUS_CONFIRMED && $due !== null)
<br>**Montant du séjour :** {{ $money($due) }}
@if($bookingRequest->deposit_amount > 0)
<br>**Acompte demandé :** {{ $money($bookingRequest->deposit_amount) }}
@endif
@endif
</x-mail::panel>

@if($status === \App\Models\BookingRequest::STATUS_CONFIRMED)
@if(config('hotel.cancellation_policy'))
**Conditions d'annulation**

{{ trim(preg_replace('/\s+/', ' ', strip_tags(str_replace(['</p>', '<br>', '</li>'], ["\n", "\n", "\n"], config('hotel.cancellation_policy'))))) }}

@endif
Pour toute question avant votre arrivée, contactez-nous sur WhatsApp au {{ config('hotel.phone_display') }}.
@else
N'hésitez pas à nous contacter sur WhatsApp pour d'autres dates disponibles.
@endif

{{ config('hotel.name') }}
</x-mail::message>
