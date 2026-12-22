<x-public-layout :title="__('Réserver')" :description="__('Demande de réservation pour :name', ['name' => $unit->name])">
    @php
        $photo = $unit->photos->first();
        $pickerLabels = ['unavailable' => __('indisponible'), 'arrival' => __('arrivée'), 'departure' => __('départ')];
    @endphp

    <section class="max-w-5xl mx-auto px-6 py-10">
        <div class="breadcrumbs text-sm mb-4">
            <ul>
                <li><a href="{{ route('units.index') }}">{{ __('Hébergements') }}</a></li>
                <li><a href="{{ route('units.show', $unit) }}">{{ $unit->name }}</a></li>
                <li>{{ __('Réservation') }}</li>
            </ul>
        </div>

        <h1 class="text-2xl sm:text-3xl font-bold mb-1 fade-up">{{ __('Demande de réservation') }}</h1>
        <p class="text-base-content/70 mb-8">{{ __('Quelques informations et c\'est envoyé. Nous confirmons la disponibilité rapidement.') }}</p>

        @if ($errors->any())
            <div role="alert" class="alert alert-error mb-6">
                <ul class="list-disc list-inside text-sm">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('booking-requests.store') }}" class="grid lg:grid-cols-5 gap-8"
              x-data="dateRangePicker({
                  checkIn: @js(old('check_in', $criteria['check_in'])),
                  checkOut: @js(old('check_out', $criteria['check_out'])),
                  availabilityUrl: @js(route('units.availability', $unit)),
                  popover: true,
                  labels: @js($pickerLabels),
              })"
              @keydown.escape.window="open = false">
            @csrf
            <input type="hidden" name="unit_id" value="{{ $unit->id }}">
            <input type="hidden" name="check_in" :value="checkIn">
            <input type="hidden" name="check_out" :value="checkOut">
            <div class="hidden" aria-hidden="true">
                <label for="website">{{ __('Laisser vide') }}</label>
                <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
            </div>

            <div class="lg:col-span-3 space-y-6">
                <div class="rounded-2xl ring-1 ring-base-300 bg-base-100 p-5">
                    <h2 class="font-semibold mb-3">{{ __('Votre séjour') }}</h2>
                    <div class="relative" @click.outside="open = false">
                        <button type="button" @click="open = ! open" :aria-expanded="open"
                                class="grid grid-cols-2 w-full rounded-xl ring-1 ring-base-300 overflow-hidden text-left hover:ring-primary transition focus-visible:outline-2 focus-visible:outline-primary">
                            <span class="p-3 border-r border-base-300">
                                <span class="block text-[11px] uppercase tracking-wider text-base-content/50">{{ __('Arrivée') }}</span>
                                <span class="block font-medium" x-text="checkIn ? format(checkIn, true) : @js(__('Choisir'))"></span>
                            </span>
                            <span class="p-3">
                                <span class="block text-[11px] uppercase tracking-wider text-base-content/50">{{ __('Départ') }}</span>
                                <span class="block font-medium" x-text="checkOut ? format(checkOut, true) : @js(__('Choisir'))"></span>
                            </span>
                        </button>
                        <div x-show="open" x-cloak x-transition.opacity
                             class="absolute left-0 right-0 sm:right-auto sm:w-[680px] max-w-[calc(100vw-3rem)] top-full mt-2 z-40 rounded-2xl bg-base-100 shadow-2xl ring-1 ring-base-300 p-5">
                            <x-date-range-calendar />
                            <div class="flex justify-end mt-3">
                                <button type="button" class="btn btn-sm btn-primary" @click="open = false">{{ __('Valider') }}</button>
                            </div>
                        </div>
                    </div>

                    <fieldset class="fieldset mt-3">
                        <x-input-label for="guests" :value="__('Nombre de personnes')" />
                        <select id="guests" name="guests" class="select w-full" required>
                            @for($i = 1; $i <= $unit->capacity; $i++)
                                <option value="{{ $i }}" @selected((int) old('guests', $criteria['guests'] ?? 1) === $i)>{{ $i }}</option>
                            @endfor
                        </select>
                    </fieldset>
                </div>

                <div class="rounded-2xl ring-1 ring-base-300 bg-base-100 p-5">
                    <h2 class="font-semibold mb-1">{{ __('Vos coordonnées') }}</h2>
                    <fieldset class="fieldset">
                        <x-input-label for="name" :value="__('Nom complet')" />
                        <x-text-input id="name" type="text" name="name" :value="old('name')" required autocomplete="name" />
                    </fieldset>

                    <div class="grid sm:grid-cols-2 gap-4">
                        <fieldset class="fieldset">
                            <x-input-label for="email" :value="__('Email')" />
                            <x-text-input id="email" type="email" name="email" :value="old('email')" required autocomplete="email" />
                        </fieldset>

                        <fieldset class="fieldset">
                            <x-input-label for="phone" :value="__('Téléphone (WhatsApp de préférence)')" />
                            <x-text-input id="phone" type="tel" name="phone" :value="old('phone')" required autocomplete="tel" />
                        </fieldset>
                    </div>

                    <fieldset class="fieldset">
                        <x-input-label for="message" :value="__('Message (optionnel)')" />
                        <textarea id="message" name="message" class="textarea w-full" rows="3" placeholder="{{ __('Heure d\'arrivée, demande particulière…') }}">{{ old('message') }}</textarea>
                    </fieldset>
                </div>

                @if(config('hotel.cancellation_policy') || config('hotel.house_rules'))
                    <div>
                        <x-booking-policies />
                        <label class="label gap-2 text-base-content mt-3 whitespace-normal">
                            <input type="checkbox" name="accept_policies" value="1" class="checkbox checkbox-sm checkbox-primary" required @checked(old('accept_policies'))>
                            {{ __("J'ai lu et j'accepte les conditions d'annulation et le règlement intérieur.") }}
                        </label>
                    </div>
                @endif
            </div>

            {{-- Summary --}}
            <aside class="lg:col-span-2"
                   x-data="{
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
                   }"
                   x-init="refresh(checkIn, checkOut)"
                   @dates-selected.window="refresh($event.detail.checkIn, $event.detail.checkOut)">
                <div class="rounded-2xl ring-1 ring-base-300 bg-base-100 shadow-lg overflow-hidden lg:sticky lg:top-24">
                    <div class="flex gap-4 p-4 border-b border-base-300">
                        <img src="{{ $photo ? asset('storage/'.($photo->thumb_path ?? $photo->path)) : asset('images/gallery/gallery-02.jpg') }}" alt="" class="w-24 h-20 object-cover rounded-xl">
                        <div class="min-w-0">
                            <span class="badge badge-secondary badge-soft badge-sm">{{ $unit->typeLabel() }}</span>
                            <p class="font-semibold mt-1 truncate">{{ $unit->name }}</p>
                            <p class="text-xs text-base-content/60">{{ __(':count personne(s) max', ['count' => $unit->capacity]) }}</p>
                        </div>
                    </div>

                    <div class="p-4 text-sm space-y-2" aria-live="polite">
                        <p x-show="! checkOut" class="text-base-content/60">{{ __('Choisissez vos dates pour voir le prix exact.') }}</p>
                        <span x-show="loading" class="loading loading-dots loading-sm"></span>
                        <template x-if="quote && ! loading">
                            <div class="space-y-1.5">
                                <p class="text-base-content/70"><span x-text="format(checkIn) + ' → ' + format(checkOut)"></span> · <span x-text="quote.nights"></span> {{ __('nuit(s)') }}</p>
                                <template x-for="line in quote.lines">
                                    <div class="flex justify-between gap-2">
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
                                <p class="text-xs text-base-content/60" x-show="quote.deposit">{{ __('Acompte à la confirmation :') }} <span x-text="quote.deposit"></span></p>
                                <p class="text-xs text-warning" x-show="! quote.meets_min_nights" x-text="@js(__('Séjour minimum pour ces dates :')) + ' ' + quote.min_nights + ' ' + @js(__('nuit(s)'))"></p>
                                <p class="text-xs text-error" x-show="! quote.available">{{ __('Ces dates ne sont plus disponibles.') }}</p>
                            </div>
                        </template>
                    </div>

                    <div class="p-4 pt-0">
                        <button type="submit" class="btn btn-accent w-full rounded-full" :disabled="! checkIn || ! checkOut">{{ __('Envoyer la demande') }}</button>
                        <p class="text-xs text-base-content/60 text-center mt-3">{{ __("Cette demande n'est pas un paiement — nous confirmons la disponibilité avant tout engagement.") }}
                            {{ __('Vos données servent uniquement à traiter votre demande.') }} <a href="{{ route('legal') }}" class="link">{{ __('Confidentialité') }}</a></p>
                    </div>
                </div>
                <x-location-card :map="false" :title="__('Emplacement')" class="mt-4" />
            </aside>
        </form>
    </section>
</x-public-layout>
