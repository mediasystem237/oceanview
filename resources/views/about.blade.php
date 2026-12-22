@php use App\Support\SiteText; @endphp

<x-public-layout :title="__('À propos')" :description="__('Découvrez Ocean View Kribi, résidence hôtelière avec restaurant, bar et piscine à Kribi, Cameroun.')" :image="$heroImage">
    <section class="relative h-[50vh] min-h-[320px] w-full overflow-hidden">
        <img src="{{ $heroImage }}" alt="" fetchpriority="high" class="absolute inset-0 w-full h-full object-cover">
        <div class="absolute inset-0 bg-gradient-to-t from-neutral/80 via-neutral/30 to-transparent"></div>
        <div class="absolute inset-0 flex items-end">
            <div class="max-w-6xl mx-auto px-6 pb-12 w-full text-neutral-content fade-up">
                <h1 class="text-3xl sm:text-5xl font-bold">{{ SiteText::get('about_title') }}</h1>
                <p class="mt-3 text-base sm:text-xl opacity-90">{{ SiteText::get('about_subtitle') }}</p>
            </div>
        </div>
    </section>

    <div class="max-w-6xl mx-auto px-6 py-14 space-y-16">
        <section class="grid lg:grid-cols-2 gap-10 items-center">
            {{-- Purified when saved --}}
            <div class="prose max-w-none">{!! SiteText::get('about_body') !!}</div>
            <img src="{{ asset('images/gallery/gallery-04.jpg') }}" alt="{{ config('hotel.name') }}" loading="lazy" class="w-full aspect-[4/3] object-cover rounded-box">
        </section>

        @if(config('hotel.services'))
            <section>
                <h2 class="text-2xl font-semibold mb-6">{{ __('Avantages et services') }}</h2>
                <x-hotel-services :services="config('hotel.services')" class="lg:grid-cols-4" />
            </section>
        @endif

        <x-hotel-leisure :leisure="config('hotel.leisure')" />

        <section class="grid lg:grid-cols-2 gap-10">
            <div>
                <h2 class="text-2xl font-semibold mb-4">{{ __('Nous trouver') }}</h2>
                <x-contact-details />
                <div class="mt-6 flex flex-wrap gap-3">
                    <a href="{{ route('units.index') }}" class="btn btn-accent">{{ __('Voir les hébergements') }}</a>
                    <a href="https://wa.me/{{ config('hotel.whatsapp') }}" target="_blank" rel="noopener" class="btn btn-outline">{{ __('Nous écrire sur WhatsApp') }}</a>
                </div>
            </div>
            <x-location-card />
        </section>
    </div>

    <x-slot:before-footer>
        <x-partners :partners="$partners" />
    </x-slot:before-footer>
</x-public-layout>
