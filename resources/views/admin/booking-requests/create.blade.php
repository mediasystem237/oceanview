<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-base-content">Nouvelle réservation</h2>
        <p class="text-sm text-base-content/60">Réservation reçue par téléphone, WhatsApp, sur place ou via une autre plateforme.</p>
    </x-slot>

    <form method="POST" action="{{ route('admin.booking-requests.store') }}">
        @include('admin.booking-requests._form')
    </form>
</x-app-layout>
