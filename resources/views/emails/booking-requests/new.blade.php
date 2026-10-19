<x-mail::message>
# Nouvelle demande de réservation

Une nouvelle demande vient d'arriver sur le site Ocean View Kribi.

<x-mail::panel>
**Hébergement :** {{ $bookingRequest->unit->getTranslation('name', 'fr') }}
**Dates :** du {{ $bookingRequest->check_in->format('d/m/Y') }} au {{ $bookingRequest->check_out->format('d/m/Y') }} ({{ $bookingRequest->nights() }} nuit(s))
**Personnes :** {{ $bookingRequest->guests }}
**Client :** {{ $bookingRequest->name }}
**Email :** {{ $bookingRequest->email }}
**Téléphone :** {{ $bookingRequest->phone }}
@if($bookingRequest->message)
**Message :** {{ $bookingRequest->message }}
@endif
</x-mail::panel>

<x-mail::button :url="route('admin.booking-requests.index')">
Voir les demandes
</x-mail::button>

Vous pouvez aussi contacter directement le client sur WhatsApp : https://wa.me/{{ preg_replace('/\D/', '', $bookingRequest->phone) }}

Ocean View Kribi
</x-mail::message>
