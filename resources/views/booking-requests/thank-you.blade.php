<x-public-layout :title="__('Demande envoyée')">
    <section class="max-w-xl mx-auto px-6 py-24 text-center">
        <div class="mx-auto w-16 h-16 rounded-full bg-success/10 text-success flex items-center justify-center mb-6">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-8 h-8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
            </svg>
        </div>
        <h1 class="text-2xl font-bold mb-3">{{ __('Votre demande a bien été envoyée') }}</h1>
        @if(session('bookingReference'))
            <p class="mb-3">{{ __('Référence') }} : <span class="font-mono font-semibold">{{ session('bookingReference') }}</span></p>
        @endif
        <p class="text-base-content/70 mb-8">
            {{ __('Nous revenons vers vous rapidement par email pour confirmer la disponibilité. Pour une réponse plus rapide, vous pouvez aussi nous écrire directement sur WhatsApp.') }}
        </p>
        <x-location-card :title="__('Comment venir')" class="text-left mb-8" />
        <div class="flex items-center justify-center gap-3 flex-wrap">
            @if(session('bookingUrl'))
                <a href="{{ session('bookingUrl') }}" class="btn btn-primary">{{ __('Suivre ma réservation') }}</a>
            @endif
            <a href="https://wa.me/{{ config('hotel.whatsapp') }}" target="_blank" rel="noopener" class="btn btn-accent">{{ __('Nous écrire sur WhatsApp') }}</a>
            <a href="{{ route('home') }}" class="btn btn-outline">{{ __("Retour à l'accueil") }}</a>
        </div>
    </section>
</x-public-layout>
