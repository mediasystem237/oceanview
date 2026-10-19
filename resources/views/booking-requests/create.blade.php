<x-public-layout :title="__('Réserver')" :description="__('Demande de réservation pour :name', ['name' => $unit->name])">
    <section class="max-w-2xl mx-auto px-6 py-12">
        <div class="breadcrumbs text-sm mb-4">
            <ul>
                <li><a href="{{ route('units.index') }}">{{ __('Hébergements') }}</a></li>
                <li><a href="{{ route('units.show', $unit) }}">{{ $unit->name }}</a></li>
                <li>{{ __('Réservation') }}</li>
            </ul>
        </div>

        <h1 class="text-2xl font-bold mb-1">{{ __('Demande de réservation') }}</h1>
        <p class="text-base-content/70 mb-8">{{ $unit->name }} — {{ __(':count personne(s) max', ['count' => $unit->capacity]) }}</p>

        @if ($errors->any())
            <div class="alert alert-error mb-6">
                <ul class="list-disc list-inside text-sm">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('booking-requests.store') }}" class="space-y-2"
              x-data="{
                  checkIn: @js(old('check_in', '')),
                  checkOut: @js(old('check_out', '')),
                  price: {{ (float) ($unit->price_per_night ?? 0) }},
                  depositRate: {{ (int) (config('hotel.deposit_percentage') ?? 30) }},
                  get nights() {
                      if (! this.checkIn || ! this.checkOut) return 0;
                      const diff = (new Date(this.checkOut) - new Date(this.checkIn)) / 86400000;
                      return diff > 0 ? Math.round(diff) : 0;
                  },
                  money(value) { return new Intl.NumberFormat('{{ app()->getLocale() === 'en' ? 'en-US' : 'fr-FR' }}').format(Math.round(value)) + ' FCFA' },
              }">
            @csrf
            <input type="hidden" name="unit_id" value="{{ $unit->id }}">
            <div class="hidden" aria-hidden="true">
                <label for="website">{{ __('Laisser vide') }}</label>
                <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
            </div>

            <div class="grid sm:grid-cols-2 gap-4">
                <fieldset class="fieldset">
                    <x-input-label for="check_in" :value="__('Arrivée')" />
                    <x-text-input id="check_in" type="date" name="check_in" x-model="checkIn" min="{{ now()->toDateString() }}" required />
                </fieldset>

                <fieldset class="fieldset">
                    <x-input-label for="check_out" :value="__('Départ')" />
                    <x-text-input id="check_out" type="date" name="check_out" x-model="checkOut" min="{{ now()->addDay()->toDateString() }}" required />
                </fieldset>
            </div>

            @if($unit->price_per_night)
                <div class="rounded-box bg-base-200 p-4 text-sm" x-show="nights > 0" x-cloak>
                    <div class="flex justify-between">
                        <span x-text="money(price) + ' × ' + nights + ' {{ __('nuit(s)') }}'"></span>
                        <span class="font-semibold" x-text="money(price * nights)"></span>
                    </div>
                    <div class="flex justify-between text-base-content/70 mt-1" x-show="depositRate > 0">
                        <span x-text="'{{ __('Acompte demandé à la confirmation') }} (' + depositRate + ' %)'"></span>
                        <span x-text="money(Math.round(price * nights * depositRate / 100 / 100) * 100)"></span>
                    </div>
                    <p class="text-xs text-base-content/60 mt-2">{{ __("Montant indicatif, confirmé par l'établissement avec la disponibilité.") }}</p>
                </div>
            @endif

            <fieldset class="fieldset">
                <x-input-label for="guests" :value="__('Nombre de personnes')" />
                <x-text-input id="guests" type="number" name="guests" min="1" max="{{ $unit->capacity }}" :value="old('guests', 1)" required />
            </fieldset>

            <fieldset class="fieldset">
                <x-input-label for="name" :value="__('Nom complet')" />
                <x-text-input id="name" type="text" name="name" :value="old('name')" required autocomplete="name" />
            </fieldset>

            <div class="grid sm:grid-cols-2 gap-4">
                <fieldset class="fieldset">
                    <x-input-label for="email" value="Email" />
                    <x-text-input id="email" type="email" name="email" :value="old('email')" required autocomplete="email" />
                </fieldset>

                <fieldset class="fieldset">
                    <x-input-label for="phone" :value="__('Téléphone (WhatsApp de préférence)')" />
                    <x-text-input id="phone" type="tel" name="phone" :value="old('phone')" required autocomplete="tel" />
                </fieldset>
            </div>

            <fieldset class="fieldset">
                <x-input-label for="message" :value="__('Message (optionnel)')" />
                <textarea id="message" name="message" class="textarea w-full" rows="4">{{ old('message') }}</textarea>
            </fieldset>

            @if(config('hotel.cancellation_policy') || config('hotel.house_rules'))
                <x-booking-policies class="mt-4" />
                <label class="label gap-2 text-base-content mt-2 whitespace-normal">
                    <input type="checkbox" name="accept_policies" value="1" class="checkbox checkbox-sm checkbox-primary" required @checked(old('accept_policies'))>
                    {{ __("J'ai lu et j'accepte les conditions d'annulation et le règlement intérieur.") }}
                </label>
            @endif

            <button type="submit" class="btn btn-accent w-full mt-4">{{ __('Envoyer la demande') }}</button>
            <p class="text-xs text-base-content/60 text-center">{{ __("Cette demande n'est pas un paiement — nous confirmons la disponibilité avant tout engagement.") }}
                {{ __('Vos données servent uniquement à traiter votre demande.') }} <a href="{{ route('legal') }}" class="link">{{ __('Confidentialité') }}</a></p>
        </form>
    </section>
</x-public-layout>
