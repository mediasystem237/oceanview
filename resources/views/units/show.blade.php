<x-public-layout
    :title="$unit->name"
    :description="strip_tags($unit->description) ?: null"
    :image="$unit->photos->first() ? asset('storage/'.$unit->photos->first()->path) : null"
>
    @php
        $photos = $unit->photos;
        $photoUrl = fn ($photo, $thumb = false) => asset('storage/'.($thumb ? ($photo->thumb_path ?? $photo->path) : $photo->path));
        $pickerLabels = ['unavailable' => __('indisponible'), 'arrival' => __('arrivée'), 'departure' => __('départ')];
    @endphp

    <section class="max-w-6xl mx-auto px-6 pt-8 pb-28 lg:pb-16"
             x-data="dateRangePicker({ checkIn: @js($criteria['check_in']), checkOut: @js($criteria['check_out']), availabilityUrl: @js(route('units.availability', $unit)), labels: @js($pickerLabels) })">
        <div class="breadcrumbs text-sm mb-4">
            <ul>
                <li><a href="{{ route('units.index') }}">{{ __('Hébergements') }}</a></li>
                <li>{{ $unit->name }}</li>
            </ul>
        </div>

        <div class="flex flex-wrap items-end justify-between gap-3 mb-5 fade-up">
            <div>
                <span class="badge badge-secondary badge-soft mb-2">{{ $unit->typeLabel() }}</span>
                <h1 class="text-3xl sm:text-4xl font-bold">{{ $unit->name }}</h1>
                <p class="text-base-content/70 mt-1">{{ __(':count personne(s) maximum', ['count' => $unit->capacity]) }}@if($unit->min_nights > 1) · {{ __('séjour minimum :count nuits', ['count' => $unit->min_nights]) }}@endif</p>
                <p class="text-sm mt-1"><a href="#emplacement" class="link link-hover text-primary">{{ config('hotel.address') }} · {{ __('Voir la carte') }}</a></p>
            </div>
        </div>

        {{-- Photo mosaic --}}
        @if($photos->isNotEmpty())
            <div class="grid grid-cols-4 grid-rows-2 gap-2 rounded-2xl overflow-hidden h-64 sm:h-96 mb-10 fade-up">
                @foreach($photos->take(3) as $photo)
                    <button type="button" data-open-dialog="photos-dialog"
                            class="relative overflow-hidden group focus-visible:outline-2 focus-visible:outline-primary {{ $loop->first ? ($photos->count() > 1 ? 'col-span-4 sm:col-span-3 row-span-2' : 'col-span-4 row-span-2') : 'hidden sm:block col-span-1 row-span-1' }}"
                            aria-label="{{ __('Voir toutes les photos') }}">
                        <img src="{{ $loop->first ? $photoUrl($photo) : $photoUrl($photo, true) }}" alt="{{ $unit->name }}"
                             class="w-full h-full object-cover transition duration-700 group-hover:scale-105" @unless($loop->first) loading="lazy" @endunless>
                        @if($loop->last && $photos->count() > 3)
                            <span class="absolute inset-0 bg-neutral/50 text-neutral-content flex items-center justify-center font-medium">+{{ $photos->count() - 3 }}</span>
                        @endif
                    </button>
                @endforeach
            </div>

            <dialog id="photos-dialog" class="modal">
                <div class="modal-box max-w-5xl p-3">
                    <div class="carousel w-full rounded-xl">
                        @foreach($photos as $photo)
                            <div id="photo-{{ $photo->id }}" class="carousel-item relative w-full">
                                <img src="{{ $photoUrl($photo) }}" alt="{{ $unit->name }} — {{ $loop->iteration }}/{{ $photos->count() }}" class="w-full max-h-[75vh] object-contain bg-neutral" loading="lazy">
                                <div class="absolute left-3 right-3 top-1/2 flex -translate-y-1/2 justify-between">
                                    <a href="#photo-{{ $photos[$loop->index === 0 ? $photos->count() - 1 : $loop->index - 1]->id }}" class="btn btn-circle btn-sm" aria-label="{{ __('Photo précédente') }}">‹</a>
                                    <a href="#photo-{{ $photos[($loop->index + 1) % $photos->count()]->id }}" class="btn btn-circle btn-sm" aria-label="{{ __('Photo suivante') }}">›</a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="modal-action mt-3">
                        <form method="dialog"><button class="btn btn-sm">{{ __('Fermer') }}</button></form>
                    </div>
                </div>
                <form method="dialog" class="modal-backdrop"><button aria-label="{{ __('Fermer') }}">{{ __('Fermer') }}</button></form>
            </dialog>
        @else
            <img src="{{ asset('images/gallery/gallery-02.jpg') }}" alt="{{ $unit->name }}" class="w-full h-64 sm:h-96 object-cover rounded-2xl mb-10">
        @endif

        <div class="grid lg:grid-cols-3 gap-10">
            <div class="lg:col-span-2 space-y-12">
                @if($unit->description)
                    <div class="prose max-w-none">
                        {!! $unit->description !!}
                    </div>
                @endif

                @if($amenityGroups = $unit->groupedAmenities())
                    <div>
                        <h2 class="text-xl font-semibold mb-4">{{ __('Équipements') }}</h2>
                        <div class="grid sm:grid-cols-2 gap-6">
                            @foreach($amenityGroups as $group)
                                <div>
                                    <h3 class="text-xs font-semibold uppercase tracking-wider text-base-content/50 mb-2">{{ $group['label'] }}</h3>
                                    <ul class="space-y-1.5">
                                        @foreach($group['items'] as $item)
                                            <li class="flex items-center gap-2">
                                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4 text-success shrink-0" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" /></svg>
                                                {{ $item }}
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div id="disponibilites" class="scroll-mt-24">
                    <h2 class="text-xl font-semibold mb-1">{{ __('Disponibilités et prix') }}</h2>
                    <p class="text-sm text-base-content/60 mb-4">{{ __('Les nuits barrées sont déjà réservées. Le prix indiqué sous chaque date est celui de la nuit.') }}</p>
                    <div class="rounded-2xl ring-1 ring-base-300 bg-base-100 p-4 sm:p-6">
                        <x-date-range-calendar />
                    </div>
                </div>

                @if($services = config('hotel.services'))
                    <div>
                        <h2 class="text-xl font-semibold mb-4">{{ __('Services de la résidence') }}</h2>
                        <x-hotel-services :services="$services" />
                    </div>
                @endif

                <div id="emplacement" class="scroll-mt-24">
                    <h2 class="text-xl font-semibold mb-4">{{ __('Emplacement') }}</h2>
                    <x-location-card />
                </div>

                @if(config('hotel.cancellation_policy') || config('hotel.house_rules'))
                    <div>
                        <h2 class="text-xl font-semibold mb-4">{{ __('Bon à savoir') }}</h2>
                        <x-booking-policies />
                    </div>
                @endif
            </div>

            {{-- Booking widget --}}
            <div x-data="{
                    guests: {{ max(1, min($unit->capacity, (int) ($criteria['guests'] ?? 1))) }},
                    quote: null,
                    loading: false,
                    async refresh(arrival, departure) {
                        this.quote = null;
                        if (! arrival || ! departure) return;
                        this.loading = true;
                        const params = new URLSearchParams({ unit: {{ $unit->id }}, arrivee: arrival, depart: departure });
                        const response = await fetch(@js(route('quote')) + '?' + params, { headers: { Accept: 'application/json' } });
                        this.quote = response.ok ? await response.json() : null;
                        this.loading = false;
                    },
                    get canBook() { return this.quote && this.quote.available && this.quote.meets_min_nights },
                    get bookingUrl() {
                        const params = new URLSearchParams({ arrivee: checkIn, depart: checkOut, personnes: this.guests });
                        return @js(route('booking-requests.create', $unit)) + '?' + params;
                    },
                 }"
                 x-init="refresh(checkIn, checkOut)"
                 @dates-selected.window="refresh($event.detail.checkIn, $event.detail.checkOut)">
                <div class="card bg-base-100 rounded-2xl ring-1 ring-base-300 shadow-lg lg:sticky lg:top-24">
                    <div class="card-body gap-3">
                        @if($unit->price_per_night)
                            <p class="text-sm text-base-content/60">
                                {{ __('à partir de') }}
                                <x-price :amount="$unit->price_per_night" :suffix="'/ '.__('nuit')" class="text-2xl font-bold text-primary" />
                            </p>
                        @endif

                        <a href="#disponibilites" class="grid grid-cols-2 rounded-xl ring-1 ring-base-300 overflow-hidden text-left hover:ring-primary transition">
                            <span class="p-3 border-r border-base-300">
                                <span class="block text-[11px] uppercase tracking-wider text-base-content/50">{{ __('Arrivée') }}</span>
                                <span class="block font-medium" x-text="checkIn ? format(checkIn) : '—'"></span>
                            </span>
                            <span class="p-3">
                                <span class="block text-[11px] uppercase tracking-wider text-base-content/50">{{ __('Départ') }}</span>
                                <span class="block font-medium" x-text="checkOut ? format(checkOut) : '—'"></span>
                            </span>
                        </a>

                        <div class="flex items-center justify-between rounded-xl ring-1 ring-base-300 px-3 py-2">
                            <span>
                                <span class="block text-[11px] uppercase tracking-wider text-base-content/50">{{ __('Voyageurs') }}</span>
                                <span class="font-medium" x-text="guests"></span>
                                <span class="text-xs text-base-content/50">/ {{ $unit->capacity }} max</span>
                            </span>
                            <span class="join">
                                <button type="button" class="btn btn-sm btn-circle btn-ghost join-item" @click="guests = Math.max(1, guests - 1)" :disabled="guests <= 1" aria-label="{{ __('Un voyageur de moins') }}">−</button>
                                <button type="button" class="btn btn-sm btn-circle btn-ghost join-item" @click="guests = Math.min({{ $unit->capacity }}, guests + 1)" :disabled="guests >= {{ $unit->capacity }}" aria-label="{{ __('Un voyageur de plus') }}">+</button>
                            </span>
                        </div>

                        <div aria-live="polite" class="text-sm">
                            <p x-show="! checkOut" class="text-base-content/60">{{ __('Choisissez vos dates dans le calendrier pour voir le prix exact.') }}</p>
                            <span x-show="loading" class="loading loading-dots loading-sm"></span>
                            <template x-if="quote && ! loading">
                                <div class="space-y-1.5">
                                    <template x-for="line in quote.lines">
                                        <div class="flex justify-between gap-2 text-base-content/80">
                                            <span><span x-text="line.nights"></span> × <span x-text="line.label"></span></span>
                                            <span class="whitespace-nowrap" x-text="line.amount ?? '—'"></span>
                                        </div>
                                    </template>
                                    <div class="flex justify-between gap-2 text-success" x-show="quote.discount">
                                        <span x-text="quote.discount_label"></span>
                                        <span class="whitespace-nowrap" x-text="'− ' + quote.discount"></span>
                                    </div>
                                    <div class="flex justify-between gap-2 font-semibold text-base border-t border-base-300 pt-2">
                                        <span>{{ __('Total') }}</span><span x-text="quote.total ?? @js(__('Sur demande'))"></span>
                                    </div>
                                    <p class="text-xs text-base-content/60 text-right" x-show="quote.total_alt" x-text="quote.total_alt" :title="quote.currency_note"></p>
                                    <p class="text-xs text-base-content/60" x-show="quote.deposit">{{ __('Acompte à la confirmation :') }} <span x-text="quote.deposit"></span></p>
                                    <p class="text-xs text-warning" x-show="! quote.meets_min_nights" x-text="@js(__('Séjour minimum pour ces dates :')) + ' ' + quote.min_nights + ' ' + @js(__('nuit(s)'))"></p>
                                    <p class="text-xs text-error" x-show="! quote.available">{{ __('Ces dates ne sont plus disponibles.') }}</p>
                                </div>
                            </template>
                        </div>

                        <a :href="canBook ? bookingUrl : '#disponibilites'"
                           class="btn btn-accent w-full rounded-full"
                           :class="{ 'btn-disabled': checkOut && ! canBook && ! loading }"
                           x-text="canBook ? @js(__('Demander à réserver')) : @js(__('Choisir mes dates'))">{{ __('Choisir mes dates') }}</a>
                        <p class="text-xs text-center text-base-content/60">{{ __('Aucun paiement en ligne : nous confirmons d\'abord la disponibilité.') }}</p>

                        <a href="https://wa.me/{{ config('hotel.whatsapp') }}" target="_blank" rel="noopener" class="btn btn-ghost btn-sm w-full">
                            {{ __('Une question ? WhatsApp') }}
                        </a>
                    </div>
                </div>

                {{-- Mobile booking bar --}}
                <div class="lg:hidden fixed inset-x-0 bottom-0 z-40 bg-base-100/95 backdrop-blur border-t border-base-300 px-4 pt-3 flex items-center justify-between gap-3"
                     style="padding-bottom: calc(0.75rem + env(safe-area-inset-bottom, 0px))">
                    <div class="min-w-0 text-sm">
                        <template x-if="quote && quote.total">
                            <div><span class="font-semibold text-primary" x-text="quote.total"></span>
                                <span class="block text-xs text-base-content/60" x-text="format(checkIn) + ' → ' + format(checkOut)"></span></div>
                        </template>
                        <template x-if="! (quote && quote.total)">
                            <span class="text-base-content/70">{{ __('Choisissez vos dates') }}</span>
                        </template>
                    </div>
                    <a :href="canBook ? bookingUrl : '#disponibilites'" class="btn btn-accent rounded-full shrink-0"
                       x-text="canBook ? @js(__('Réserver')) : @js(__('Dates'))">{{ __('Dates') }}</a>
                </div>
            </div>
        </div>
    </section>
</x-public-layout>
