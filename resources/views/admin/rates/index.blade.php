<x-app-layout>
    @php
        $money = fn ($value) => $value === null ? '—' : number_format((float) $value, 0, ',', ' ').' FCFA';
        $today = today();
    @endphp

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-semibold text-xl text-base-content">Tarifs</h2>
                <p class="text-sm text-base-content/60">Prix de base, saisons, week-ends et remises longs séjours. Le prix d'un séjour est calculé nuit par nuit.</p>
            </div>
            <a href="{{ route('admin.rates.create') }}" class="btn btn-primary btn-sm">Nouvelle période tarifaire</a>
        </div>
    </x-slot>

    <div class="grid xl:grid-cols-3 gap-6">
        <div class="xl:col-span-2 space-y-6">
            <div class="card bg-base-100 border border-base-300">
                <div class="card-body">
                    <h3 class="card-title text-base">Prix de base</h3>
                    <div class="overflow-x-auto">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Hébergement</th>
                                    <th class="text-right">Nuit</th>
                                    <th class="text-right">Week-end (ven., sam.)</th>
                                    <th class="text-center">Minimum</th>
                                    <th><span class="sr-only">Actions</span></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($units as $unit)
                                    <tr>
                                        <td>
                                            <div class="font-medium">{{ $unit->name }}</div>
                                            <div class="text-xs text-base-content/60">{{ $unit->typeLabel() }}@unless($unit->is_active) · masqué @endunless</div>
                                        </td>
                                        <td class="text-right whitespace-nowrap">{{ $money($unit->price_per_night) }}</td>
                                        <td class="text-right whitespace-nowrap">{{ $unit->weekend_price ? $money($unit->weekend_price) : '= nuit' }}</td>
                                        <td class="text-center">{{ $unit->min_nights }} nuit(s)</td>
                                        <td class="text-right"><a href="{{ route('admin.units.edit', $unit) }}" class="btn btn-ghost btn-xs">Modifier</a></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card bg-base-100 border border-base-300">
                <div class="card-body">
                    <h3 class="card-title text-base">Périodes tarifaires</h3>
                    <p class="text-sm text-base-content/60 mb-2">Haute saison, fêtes, vacances scolaires… Une période propre à un hébergement l'emporte sur une période « tous hébergements ».</p>

                    @if($periods->isEmpty())
                        <p class="text-sm text-base-content/60 py-4">Aucune période : les prix de base s'appliquent toute l'année.</p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Période</th>
                                        <th>Nuits concernées</th>
                                        <th>S'applique à</th>
                                        <th>Règle</th>
                                        <th class="text-center">Minimum</th>
                                        <th>État</th>
                                        <th><span class="sr-only">Actions</span></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($periods as $period)
                                        @php $past = $period->end_date->lt($today); @endphp
                                        <tr class="{{ ! $period->is_active || $past ? 'opacity-60' : '' }}">
                                            <td class="font-medium">{{ $period->name }}</td>
                                            <td class="whitespace-nowrap">{{ $period->start_date->format('d/m/Y') }} → {{ $period->end_date->format('d/m/Y') }}</td>
                                            <td>{{ $period->unit?->name ?? 'Tous les hébergements' }}</td>
                                            <td class="whitespace-nowrap">
                                                <span class="badge badge-soft {{ $period->mode === 'fixed' || (float) $period->value >= 0 ? 'badge-accent' : 'badge-success' }}">{{ $period->ruleLabel() }}</span>
                                            </td>
                                            <td class="text-center">{{ $period->min_nights ? $period->min_nights.' nuit(s)' : '—' }}</td>
                                            <td>
                                                @if(! $period->is_active)
                                                    <span class="badge badge-ghost badge-sm">Désactivée</span>
                                                @elseif($past)
                                                    <span class="badge badge-ghost badge-sm">Terminée</span>
                                                @elseif($period->start_date->lte($today))
                                                    <span class="badge badge-success badge-sm">En cours</span>
                                                @else
                                                    <span class="badge badge-info badge-soft badge-sm">À venir</span>
                                                @endif
                                            </td>
                                            <td>
                                                <div class="flex justify-end gap-1">
                                                    <a href="{{ route('admin.rates.edit', $period) }}" class="btn btn-ghost btn-xs">Modifier</a>
                                                    <form method="POST" action="{{ route('admin.rates.destroy', $period) }}" onsubmit="return confirm('Supprimer cette période ? Les réservations déjà enregistrées gardent leur prix.')">
                                                        @csrf
                                                        @method('delete')
                                                        <button type="submit" class="btn btn-ghost btn-xs text-error">Supprimer</button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="space-y-6">
            <div class="card bg-base-100 border border-base-300"
                 x-data="{
                    unit: @js((string) ($units->first()?->id ?? '')),
                    arrivee: @js(today()->addDays(7)->toDateString()),
                    depart: @js(today()->addDays(10)->toDateString()),
                    quote: null, error: null, loading: false,
                    async simulate() {
                        if (! this.unit || ! this.arrivee || ! this.depart) return;
                        this.loading = true; this.error = null;
                        try {
                            const params = new URLSearchParams({ unit: this.unit, arrivee: this.arrivee, depart: this.depart });
                            const response = await fetch(@js(route('quote')) + '?' + params, { headers: { Accept: 'application/json' } });
                            const data = await response.json();
                            if (! response.ok) { this.error = data.message ?? 'Dates invalides.'; this.quote = null; }
                            else { this.quote = data; }
                        } catch (e) { this.error = 'Simulation impossible.'; }
                        this.loading = false;
                    },
                 }"
                 x-init="simulate()">
                <div class="card-body">
                    <h3 class="card-title text-base">Simulateur</h3>
                    <p class="text-xs text-base-content/60 mb-1">Vérifiez le prix qu'obtiendra un client.</p>

                    <select x-model="unit" @change="simulate()" class="select select-sm w-full" aria-label="Hébergement">
                        @foreach($units as $unit)
                            <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                        @endforeach
                    </select>
                    <div class="grid grid-cols-2 gap-2">
                        <input type="date" x-model="arrivee" @change="simulate()" class="input input-sm" aria-label="Arrivée">
                        <input type="date" x-model="depart" @change="simulate()" class="input input-sm" aria-label="Départ">
                    </div>

                    <div class="mt-2 text-sm" aria-live="polite">
                        <template x-if="loading"><span class="loading loading-dots loading-sm"></span></template>
                        <template x-if="error"><p class="text-error" x-text="error"></p></template>
                        <template x-if="quote && ! loading">
                            <div class="space-y-1">
                                <template x-for="line in quote.lines">
                                    <div class="flex justify-between gap-2">
                                        <span><span x-text="line.nights"></span> × <span x-text="line.label"></span> <span class="text-base-content/50" x-text="'(' + (line.price ?? '—') + ')'"></span></span>
                                        <span class="whitespace-nowrap" x-text="line.amount ?? '—'"></span>
                                    </div>
                                </template>
                                <template x-if="quote.discount">
                                    <div class="flex justify-between gap-2 text-success">
                                        <span x-text="quote.discount_label"></span><span class="whitespace-nowrap" x-text="'− ' + quote.discount"></span>
                                    </div>
                                </template>
                                <div class="flex justify-between font-semibold border-t border-base-300 pt-1">
                                    <span>Total</span><span x-text="quote.total ?? 'Tarif manquant'"></span>
                                </div>
                                <p class="text-xs text-base-content/60">Acompte : <span x-text="quote.deposit ?? '—'"></span></p>
                                <p class="text-xs text-warning" x-show="! quote.meets_min_nights" x-text="'Minimum ' + quote.min_nights + ' nuit(s) pour ces dates.'"></p>
                                <p class="text-xs" :class="quote.available ? 'text-success' : 'text-error'" x-text="quote.available ? 'Disponible' : 'Indisponible (réservé ou bloqué)'"></p>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            <form method="POST" action="{{ route('admin.rates.long-stay') }}" class="card bg-base-100 border border-base-300">
                @csrf
                @method('put')
                <div class="card-body">
                    <h3 class="card-title text-base">Remises longs séjours</h3>
                    <p class="text-xs text-base-content/60 mb-2">Appliquées automatiquement sur le total. 0 % = pas de remise.</p>

                    <div class="grid grid-cols-2 gap-3">
                        <fieldset class="fieldset py-0">
                            <legend class="fieldset-legend">À partir de (nuits)</legend>
                            <input type="number" name="long_stay_nights" min="2" max="365" class="input input-sm" value="{{ old('long_stay_nights', $settings->long_stay_nights) }}">
                        </fieldset>
                        <fieldset class="fieldset py-0">
                            <legend class="fieldset-legend">Remise (%)</legend>
                            <input type="number" name="long_stay_discount" min="0" max="90" class="input input-sm" value="{{ old('long_stay_discount', $settings->long_stay_discount) }}">
                        </fieldset>
                        <fieldset class="fieldset py-0">
                            <legend class="fieldset-legend">À partir de (nuits)</legend>
                            <input type="number" name="monthly_stay_nights" min="2" max="365" class="input input-sm" value="{{ old('monthly_stay_nights', $settings->monthly_stay_nights) }}">
                        </fieldset>
                        <fieldset class="fieldset py-0">
                            <legend class="fieldset-legend">Remise (%)</legend>
                            <input type="number" name="monthly_stay_discount" min="0" max="90" class="input input-sm" value="{{ old('monthly_stay_discount', $settings->monthly_stay_discount) }}">
                        </fieldset>
                    </div>
                    <x-input-error :messages="$errors->get('monthly_stay_nights')" />
                    <button type="submit" class="btn btn-primary btn-sm mt-3">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
