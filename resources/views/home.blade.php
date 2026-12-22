<x-public-layout>
    <section class="relative h-[70vh] min-h-[420px] w-full">
        <x-hero-slideshow
            :images="\App\Models\HotelSetting::heroImageUrls(config('hotel.hero_images'))"
            :interval="config('hotel.hero_interval_seconds')"
            :alt="config('hotel.name')"
        />

        <div class="absolute inset-0 z-10 flex items-end pointer-events-none">
            <div class="max-w-6xl mx-auto px-6 pb-20 w-full text-neutral-content pointer-events-auto fade-up">
                <h1 class="text-3xl sm:text-5xl font-bold max-w-2xl">
                    {{ \App\Support\SiteText::get('hero_title') }}
                </h1>
                <p class="mt-4 max-w-xl text-base sm:text-lg opacity-90">
                    {{ \App\Support\SiteText::get('hero_subtitle') }}
                </p>
                <div class="mt-6 flex flex-wrap gap-3">
                    <a href="{{ route('units.index') }}" class="btn btn-accent">{{ __('Voir les hébergements') }}</a>
                    <a href="https://wa.me/{{ config('hotel.whatsapp') }}" target="_blank" rel="noopener" class="btn btn-outline btn-neutral bg-base-100/10 border-base-100/40 text-neutral-content hover:bg-base-100/20">
                        {{ __('Nous écrire sur WhatsApp') }}
                    </a>
                </div>
            </div>
        </div>
    </section>

    <div class="relative z-30 -mt-10 max-w-5xl mx-auto px-4 sm:px-6">
        <x-search-bar />
    </div>

    <section class="max-w-7xl mx-auto px-6 py-16">
        <div class="grid sm:grid-cols-3 gap-8 text-center">
            <div>
                <div class="mx-auto w-12 h-12 flex items-center justify-center rounded-full bg-primary/10 text-primary mb-3">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="w-6 h-6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5l3-1.5 3 1.5 3-1.5 3 1.5 3-1.5 3 1.5M3 12l3-1.5 3 1.5 3-1.5 3 1.5 3-1.5 3 1.5" /></svg>
                </div>
                <h3 class="font-semibold">{{ __('Piscine & jardin') }}</h3>
                <p class="text-sm text-base-content/70 mt-1">{{ __('Un espace extérieur calme avec piscine et terrasse pour se détendre.') }}</p>
            </div>
            <div>
                <div class="mx-auto w-12 h-12 flex items-center justify-center rounded-full bg-primary/10 text-primary mb-3">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="w-6 h-6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 9.75L12 4l9 5.75M4.5 10.5V19a1 1 0 001 1h4v-5h5v5h4a1 1 0 001-1v-8.5" /></svg>
                </div>
                <h3 class="font-semibold">{{ __('Appartements & chambres') }}</h3>
                <p class="text-sm text-base-content/70 mt-1">{{ __('Appartements avec salon et kitchenette, chambres avec lit double — pour les séjours courts ou prolongés.') }}</p>
            </div>
            <div>
                <div class="mx-auto w-12 h-12 flex items-center justify-center rounded-full bg-primary/10 text-primary mb-3">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="w-6 h-6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l5.447 2.724A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7" /></svg>
                </div>
                <h3 class="font-semibold">{{ __('Proche des plages') }}</h3>
                <p class="text-sm text-base-content/70 mt-1">{{ __('À quelques minutes des plages et des chutes de la Lobé.') }}</p>
            </div>
        </div>
    </section>

    @if(config('hotel.services'))
        <section class="max-w-7xl mx-auto px-6 pb-16">
            <h2 class="text-2xl font-semibold mb-6">{{ __('Avantages et services') }}</h2>
            <x-hotel-services :services="config('hotel.services')" class="lg:grid-cols-4" />
        </section>
    @endif

    <x-hotel-leisure :leisure="config('hotel.leisure')" class="max-w-7xl mx-auto px-6 pb-16" />

    @if($units->isNotEmpty())
        <section class="bg-base-200 py-16">
            <div class="max-w-7xl mx-auto px-6">
                <div class="flex items-end justify-between mb-8">
                    <h2 class="text-2xl font-semibold">{{ __('Nos hébergements') }}</h2>
                    <a href="{{ route('units.index') }}" class="link link-hover text-sm">{{ __('Tout voir') }}</a>
                </div>

                <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach($units as $unit)
                        <x-unit-card :unit="$unit" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section class="max-w-7xl mx-auto px-6 py-16 text-center">
        <h2 class="text-2xl font-semibold mb-3">{{ __('Prêt à réserver votre séjour ?') }}</h2>
        <p class="text-base-content/70 mb-6 max-w-xl mx-auto">{{ __('Envoyez-nous une demande de réservation en ligne, nous vous confirmons la disponibilité rapidement.') }}</p>
        <a href="{{ route('units.index') }}" class="btn btn-accent btn-lg">{{ __('Voir les disponibilités') }}</a>
    </section>

    <x-slot:before-footer>
        <x-partners :partners="$partners" />
    </x-slot:before-footer>
</x-public-layout>
