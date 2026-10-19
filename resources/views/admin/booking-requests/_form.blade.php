@php
    $isManager = auth()->user()->isManager();
    $value = fn (string $field, $default = null) => old($field, $booking->{$field} ?? $default);
    $dateValue = fn (string $field) => old($field, $booking->{$field}?->toDateString());
@endphp

@csrf
@if($booking->exists)
    @method('put')
@endif

@if ($errors->any())
    <div role="alert" class="alert alert-error mb-6">
        <ul class="list-disc list-inside text-sm">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="grid xl:grid-cols-3 gap-6"
     x-data="{
        unitId: @js((string) $value('unit_id', '')),
        checkIn: @js($dateValue('check_in') ?? ''),
        checkOut: @js($dateValue('check_out') ?? ''),
        total: @js($value('total_amount') !== null ? (float) $value('total_amount') : null),
        totalTouched: @js($booking->exists || old('total_amount') !== null),
        depositRate: {{ (int) (config('hotel.deposit_percentage') ?? 30) }},
        quote: null,
        get nights() {
            if (! this.checkIn || ! this.checkOut) return 0;
            const diff = (new Date(this.checkOut) - new Date(this.checkIn)) / 86400000;
            return diff > 0 ? Math.round(diff) : 0;
        },
        get suggested() { return this.quote?.subtotal_raw ?? 0 },
        async refresh() {
            this.quote = null;
            if (! this.unitId || this.nights < 1) return;
            const params = new URLSearchParams({ unit: this.unitId, arrivee: this.checkIn, depart: this.checkOut, except: @js((string) ($booking->id ?? '')) });
            const response = await fetch(@js(route('quote')) + '?' + params, { headers: { Accept: 'application/json' } });
            if (! response.ok) return;
            this.quote = await response.json();
            if (! this.totalTouched) this.total = this.quote.subtotal_raw || null;
        },
     }"
     x-init="refresh(); $watch('unitId', () => refresh()); $watch('checkIn', () => refresh()); $watch('checkOut', () => refresh())">

    <div class="xl:col-span-2 space-y-6">
        <div class="card bg-base-100 border border-base-300">
            <div class="card-body">
                <h3 class="card-title text-base">Séjour</h3>
                <div class="grid sm:grid-cols-2 gap-4">
                    <fieldset class="fieldset sm:col-span-2">
                        <x-input-label for="unit_id" value="Hébergement" />
                        <select id="unit_id" name="unit_id" class="select w-full" required x-model="unitId">
                            <option value="">Choisir…</option>
                            @foreach($units as $unit)
                                <option value="{{ $unit->id }}">{{ $unit->name }} — {{ $unit->typeLabel() }}, {{ $unit->capacity }} pers.{{ $unit->price_per_night ? ' — '.number_format($unit->price_per_night, 0, ',', ' ').' FCFA/nuit' : '' }}{{ $unit->is_active ? '' : ' (masqué)' }}</option>
                            @endforeach
                        </select>
                    </fieldset>
                    <fieldset class="fieldset">
                        <x-input-label for="check_in" value="Arrivée" />
                        <input id="check_in" name="check_in" type="date" class="input w-full" required x-model="checkIn">
                    </fieldset>
                    <fieldset class="fieldset">
                        <x-input-label for="check_out" value="Départ" />
                        <input id="check_out" name="check_out" type="date" class="input w-full" required x-model="checkOut">
                        <p class="label" x-show="nights > 0" x-text="nights + ' nuit(s)'"></p>
                    </fieldset>
                    <fieldset class="fieldset">
                        <x-input-label for="guests" value="Personnes" />
                        <x-text-input id="guests" name="guests" type="number" min="1" max="20" :value="$value('guests', 1)" required />
                    </fieldset>
                    <fieldset class="fieldset">
                        <x-input-label for="source" value="Source" />
                        <select id="source" name="source" class="select w-full" required>
                            @foreach(config('reservations.sources') as $key => $label)
                                <option value="{{ $key }}" @selected($value('source', 'phone') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </fieldset>
                    @unless($booking->exists)
                        <fieldset class="fieldset sm:col-span-2">
                            <legend class="fieldset-legend">Statut à la création</legend>
                            <div class="flex flex-wrap gap-4">
                                <label class="label gap-2 text-base-content">
                                    <input type="radio" name="status" value="confirmed" class="radio radio-sm" @checked($value('status', 'confirmed') === 'confirmed')>
                                    Confirmée (bloque le calendrier)
                                </label>
                                <label class="label gap-2 text-base-content">
                                    <input type="radio" name="status" value="pending" class="radio radio-sm" @checked($value('status') === 'pending')>
                                    En attente
                                </label>
                            </div>
                        </fieldset>
                    @endunless
                </div>
            </div>
        </div>

        <div class="card bg-base-100 border border-base-300">
            <div class="card-body">
                <h3 class="card-title text-base">Client</h3>
                <div class="grid sm:grid-cols-2 gap-4">
                    <fieldset class="fieldset">
                        <x-input-label for="name" value="Nom complet" />
                        <x-text-input id="name" name="name" type="text" :value="$value('name')" required />
                    </fieldset>
                    <fieldset class="fieldset">
                        <x-input-label for="phone" value="Téléphone / WhatsApp" />
                        <x-text-input id="phone" name="phone" type="tel" :value="$value('phone')" required />
                    </fieldset>
                    <fieldset class="fieldset sm:col-span-2">
                        <x-input-label for="email" value="Email (pour la confirmation)" />
                        <x-text-input id="email" name="email" type="email" :value="$value('email')" />
                    </fieldset>
                    <fieldset class="fieldset">
                        <x-input-label for="guest_nationality" value="Nationalité" />
                        <x-text-input id="guest_nationality" name="guest_nationality" type="text" :value="$value('guest_nationality')" />
                    </fieldset>
                    <div class="grid grid-cols-2 gap-3">
                        <fieldset class="fieldset">
                            <x-input-label for="guest_id_type" value="Pièce" />
                            <select id="guest_id_type" name="guest_id_type" class="select w-full">
                                <option value="">—</option>
                                @foreach(config('reservations.id_types') as $key => $label)
                                    <option value="{{ $key }}" @selected($value('guest_id_type') === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </fieldset>
                        <fieldset class="fieldset">
                            <x-input-label for="guest_id_number" value="Numéro" />
                            <x-text-input id="guest_id_number" name="guest_id_number" type="text" :value="$value('guest_id_number')" />
                        </fieldset>
                    </div>
                    <fieldset class="fieldset sm:col-span-2">
                        <x-input-label for="message" value="Demande particulière" />
                        <textarea id="message" name="message" rows="2" class="textarea w-full">{{ $value('message') }}</textarea>
                    </fieldset>
                </div>
            </div>
        </div>
    </div>

    <div class="space-y-6">
        <div class="card bg-base-100 border border-base-300">
            <div class="card-body">
                <h3 class="card-title text-base">Montants</h3>

                <div class="rounded-box bg-base-200 p-3 text-sm space-y-1" x-show="quote" x-cloak aria-live="polite">
                    <div class="text-xs uppercase tracking-wider text-base-content/60">Tarif calculé</div>
                    <template x-for="line in quote?.lines ?? []">
                        <div class="flex justify-between gap-2">
                            <span><span x-text="line.nights"></span> × <span x-text="line.label"></span></span>
                            <span class="whitespace-nowrap" x-text="line.amount ?? '—'"></span>
                        </div>
                    </template>
                    <div class="flex justify-between gap-2 text-success" x-show="quote?.discount">
                        <span x-text="quote?.discount_label"></span><span class="whitespace-nowrap" x-text="'− ' + quote?.discount"></span>
                    </div>
                    <div class="flex justify-between font-semibold border-t border-base-300 pt-1">
                        <span>Total</span><span x-text="quote?.total ?? 'Tarif manquant'"></span>
                    </div>
                    <p class="text-xs text-warning" x-show="quote && ! quote.meets_min_nights" x-text="'Séjour minimum : ' + quote?.min_nights + ' nuit(s) pour ces dates.'"></p>
                    <p class="text-xs text-error" x-show="quote && ! quote.available">Dates déjà réservées ou bloquées pour cet hébergement.</p>
                </div>

                @if($isManager)
                    <fieldset class="fieldset">
                        <x-input-label for="total_amount" value="Montant du séjour (FCFA)" />
                        <input id="total_amount" name="total_amount" type="number" min="0" step="1" class="input w-full"
                               x-model.number="total" @input="totalTouched = true">
                        <button type="button" class="btn btn-ghost btn-xs justify-start px-0" x-show="totalTouched && suggested > 0" @click="totalTouched = false; refresh()">Revenir au tarif calculé</button>
                    </fieldset>
                    <fieldset class="fieldset">
                        <x-input-label for="discount_amount" value="Remise (FCFA)" />
                        <x-text-input id="discount_amount" name="discount_amount" type="number" min="0" step="1" :value="(int) $value('discount_amount', 0)" />
                    </fieldset>
                @else
                    <p class="label">Le montant est calculé automatiquement ; seul un gérant peut le modifier ou accorder une remise.</p>
                @endif

                <fieldset class="fieldset">
                    <x-input-label for="deposit_amount" value="Acompte demandé (FCFA)" />
                    <input id="deposit_amount" name="deposit_amount" type="number" min="0" step="1" class="input w-full"
                           value="{{ $value('deposit_amount') !== null ? (int) $value('deposit_amount') : '' }}"
                           :placeholder="total ? Math.round(total * depositRate / 100 / 100) * 100 : ''">
                    <p class="label">Vide = {{ (int) (config('hotel.deposit_percentage') ?? 30) }} % du séjour.</p>
                </fieldset>
            </div>
        </div>

        <div class="flex gap-2">
            <button type="submit" class="btn btn-primary flex-1">{{ $booking->exists ? 'Enregistrer' : 'Créer la réservation' }}</button>
            <a href="{{ $booking->exists ? route('admin.booking-requests.show', $booking) : route('admin.booking-requests.index') }}" class="btn btn-outline">Annuler</a>
        </div>
    </div>
</div>
