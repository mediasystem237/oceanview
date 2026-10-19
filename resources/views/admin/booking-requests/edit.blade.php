<x-app-layout>
    <x-slot name="header">
        <div class="breadcrumbs text-sm py-0 mb-2">
            <ul>
                <li><a href="{{ route('admin.booking-requests.index') }}">Réservations</a></li>
                <li><a href="{{ route('admin.booking-requests.show', $booking) }}" class="font-mono">{{ $booking->reference }}</a></li>
                <li>Modifier</li>
            </ul>
        </div>
        <h2 class="font-semibold text-xl text-base-content">Modifier la réservation {{ $booking->reference }}</h2>
    </x-slot>

    <form method="POST" action="{{ route('admin.booking-requests.update-details', $booking) }}">
        @include('admin.booking-requests._form')
    </form>
</x-app-layout>
