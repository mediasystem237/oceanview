<x-public-layout :title="__('À propos')" :description="__('Découvrez Ocean View Kribi, résidence hôtelière avec restaurant, bar et piscine à Kribi, Cameroun.')">
    <section class="max-w-4xl mx-auto px-6 py-12">
        <h1 class="text-3xl font-bold mb-6">{{ __("À propos d'Ocean View Kribi") }}</h1>

        <div class="prose max-w-none mb-10">
            <p>
                {{ __("Niché à Kribi, Ocean View Kribi est une résidence hôtelière qui propose des appartements et chambres meublés dans un cadre calme, avec restaurant, bar, piscine et jardin tropical. Pensé pour les séjours d'affaires comme pour les vacances en famille, l'établissement offre un accès facile aux plages et sites touristiques de Kribi.") }}
            </p>
        </div>

        <img src="{{ asset('images/gallery/gallery-02.jpg') }}" alt="Ocean View Kribi" class="w-full aspect-video object-cover rounded-box mb-10">

        @if(config('hotel.services'))
            <h2 class="text-xl font-semibold mb-4">{{ __('Services de la résidence') }}</h2>
            <x-hotel-services :services="config('hotel.services')" class="mb-10" />
        @endif

        <div class="grid sm:grid-cols-2 gap-8">
            <div>
                <h2 class="text-xl font-semibold mb-2">{{ __('Adresse') }}</h2>
                <p class="text-base-content/70">{{ config('hotel.address') }}</p>
            </div>
            <div>
                <h2 class="text-xl font-semibold mb-2">Contact</h2>
                <p class="text-base-content/70">{{ config('hotel.phone_display') }}</p>
                <p class="text-base-content/70">{{ config('hotel.email') }}</p>
            </div>
        </div>
    </section>
</x-public-layout>
