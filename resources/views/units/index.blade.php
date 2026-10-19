<x-public-layout :title="__('Nos hébergements')" :description="__('Appartements et chambres meublés à Ocean View Kribi, résidence hôtelière avec restaurant, bar et piscine.')">
    @php
        $hasDates = (bool) $criteria['check_in'];
        $available = $results['available'];
        $unavailable = $results['unavailable'];
        $fmt = fn ($date) => \Carbon\Carbon::parse($date)->locale(app()->getLocale())->translatedFormat('j M');
    @endphp

    <section class="bg-gradient-to-b from-secondary/15 via-base-200/60 to-base-100">
        <div class="max-w-6xl mx-auto px-6 pt-12 pb-10">
            <h1 class="text-3xl sm:text-4xl font-bold mb-2 fade-up">{{ __('Nos hébergements') }}</h1>
            <p class="text-base-content/70 mb-6 max-w-2xl fade-up">{{ __('Appartements (salon, kitchenette, chambre) et chambres avec lit double, équipés pour un séjour confortable à Kribi.') }}</p>
            <x-search-bar :check-in="$criteria['check_in']" :check-out="$criteria['check_out']" :guests="$criteria['guests'] ?? 2" class="fade-up" />
        </div>
    </section>

    <section class="max-w-6xl mx-auto px-6 py-10">
        @if($hasDates)
            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 mb-8" aria-live="polite">
                <h2 class="text-xl font-semibold">
                    {{ trans_choice('{0} Aucun hébergement disponible|{1} 1 hébergement disponible|[2,*] :count hébergements disponibles', $available->count(), ['count' => $available->count()]) }}
                </h2>
                <span class="text-base-content/60">
                    {{ __('du :from au :to', ['from' => $fmt($criteria['check_in']), 'to' => $fmt($criteria['check_out'])]) }}
                    · {{ __(':count nuit(s)', ['count' => \Carbon\Carbon::parse($criteria['check_in'])->diffInDays($criteria['check_out'])]) }}
                    @if($criteria['guests']) · {{ __(':count voyageur(s)', ['count' => $criteria['guests']]) }} @endif
                </span>
                <a href="{{ route('units.index') }}" class="link link-hover text-sm ms-auto">{{ __('Effacer la recherche') }}</a>
            </div>
        @endif

        @if($available->isEmpty() && $unavailable->isEmpty())
            <div class="rounded-2xl bg-base-200/60 p-10 text-center">
                <p class="text-base-content/70">{{ __('Les hébergements seront bientôt disponibles en ligne. Contactez-nous directement sur WhatsApp en attendant.') }}</p>
            </div>
        @elseif($available->isEmpty())
            <div class="rounded-2xl bg-base-200/60 p-10 text-center mb-10">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="w-10 h-10 mx-auto text-primary/60 mb-3" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" /></svg>
                <p class="font-medium mb-1">{{ __('Tout est réservé pour ces dates.') }}</p>
                <p class="text-base-content/70 mb-5">{{ __('Essayez d\'autres dates, ou écrivez-nous : nous trouverons peut-être une solution.') }}</p>
                <a href="https://wa.me/{{ config('hotel.whatsapp') }}" target="_blank" rel="noopener" class="btn btn-accent btn-sm rounded-full">{{ __('Nous écrire sur WhatsApp') }}</a>
            </div>
        @else
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($available as $item)
                    <x-unit-card :unit="$item['unit']" :quote="$item['quote']" :query="$searchQuery" class="fade-up" />
                @endforeach
            </div>
        @endif

        @if($unavailable->isNotEmpty())
            <details class="mt-12 group" @if($available->isEmpty()) open @endif>
                <summary class="cursor-pointer list-none flex items-center gap-2 text-base-content/70 hover:text-base-content">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4 transition-transform group-open:rotate-90" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" /></svg>
                    {{ trans_choice('{1} 1 hébergement ne correspond pas à votre recherche|[2,*] :count hébergements ne correspondent pas à votre recherche', $unavailable->count(), ['count' => $unavailable->count()]) }}
                </summary>
                <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6 mt-6">
                    @foreach($unavailable as $item)
                        <x-unit-card :unit="$item['unit']" :quote="$item['quote']" :reason="$item['reason']" :query="array_filter(['personnes' => $criteria['guests']])" />
                    @endforeach
                </div>
            </details>
        @endif
    </section>
</x-public-layout>
