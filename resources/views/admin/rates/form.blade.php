<x-app-layout>
    <x-slot name="header">
        <div class="breadcrumbs text-sm py-0 mb-2">
            <ul>
                <li><a href="{{ route('admin.rates.index') }}">Tarifs</a></li>
                <li>{{ $period->exists ? $period->name : 'Nouvelle période' }}</li>
            </ul>
        </div>
        <h2 class="font-semibold text-xl text-base-content">{{ $period->exists ? 'Modifier la période' : 'Nouvelle période tarifaire' }}</h2>
    </x-slot>

    <form method="POST" action="{{ $period->exists ? route('admin.rates.update', $period) : route('admin.rates.store') }}" class="max-w-2xl"
          x-data="{ mode: @js(old('mode', $period->mode)) }">
        @csrf
        @if($period->exists)
            @method('put')
        @endif

        <div class="card bg-base-100 border border-base-300">
            <div class="card-body space-y-2">
                <fieldset class="fieldset">
                    <x-input-label for="name" value="Nom de la période" />
                    <x-text-input id="name" name="name" type="text" maxlength="100" placeholder="Ex. : Fêtes de fin d'année, Haute saison été" :value="old('name', $period->name)" required />
                    <x-input-error :messages="$errors->get('name')" />
                </fieldset>

                <div class="grid sm:grid-cols-2 gap-4">
                    <fieldset class="fieldset">
                        <x-input-label for="start_date" value="Première nuit" />
                        <x-text-input id="start_date" name="start_date" type="date" :value="old('start_date', $period->start_date?->toDateString())" required />
                        <x-input-error :messages="$errors->get('start_date')" />
                    </fieldset>
                    <fieldset class="fieldset">
                        <x-input-label for="end_date" value="Dernière nuit" />
                        <x-text-input id="end_date" name="end_date" type="date" :value="old('end_date', $period->end_date?->toDateString())" required />
                        <p class="label whitespace-normal">Ex. : du 20/12 au 02/01 pour un départ le 03/01.</p>
                        <x-input-error :messages="$errors->get('end_date')" />
                    </fieldset>
                </div>

                <fieldset class="fieldset">
                    <x-input-label for="unit_id" value="S'applique à" />
                    <select id="unit_id" name="unit_id" class="select w-full">
                        <option value="">Tous les hébergements</option>
                        @foreach($units as $unit)
                            <option value="{{ $unit->id }}" @selected((string) old('unit_id', $period->unit_id) === (string) $unit->id)>{{ $unit->name }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('unit_id')" />
                </fieldset>

                <fieldset class="fieldset">
                    <legend class="fieldset-legend">Règle de prix</legend>
                    <div class="grid sm:grid-cols-2 gap-3">
                        <label class="cursor-pointer rounded-box border-2 border-base-300 p-3 has-checked:border-primary has-checked:bg-primary/5">
                            <span class="flex items-center gap-2 font-medium">
                                <input type="radio" name="mode" value="percent" class="radio radio-primary radio-sm" x-model="mode"> Ajustement en %
                            </span>
                            <span class="text-xs text-base-content/60">Ex. : +25 % en haute saison, −15 % en basse saison. S'applique sur le prix normal ou week-end.</span>
                        </label>
                        <label class="cursor-pointer rounded-box border-2 border-base-300 p-3 has-checked:border-primary has-checked:bg-primary/5">
                            <span class="flex items-center gap-2 font-medium">
                                <input type="radio" name="mode" value="fixed" class="radio radio-primary radio-sm" x-model="mode"> Prix fixe par nuit
                            </span>
                            <span class="text-xs text-base-content/60">Remplace le prix de l'hébergement choisi pour ces nuits.</span>
                        </label>
                    </div>
                </fieldset>

                <div class="grid sm:grid-cols-2 gap-4">
                    <fieldset class="fieldset">
                        <legend class="fieldset-legend" x-text="mode === 'fixed' ? 'Prix par nuit (FCFA)' : 'Ajustement (%)'">Valeur</legend>
                        <input type="number" name="value" class="input w-full" step="any" required value="{{ old('value', $period->value !== null ? (float) $period->value : '') }}"
                               :placeholder="mode === 'fixed' ? '35000' : '25 ou -15'">
                        <x-input-error :messages="$errors->get('value')" />
                    </fieldset>
                    <fieldset class="fieldset">
                        <x-input-label for="min_nights" value="Séjour minimum (optionnel)" />
                        <x-text-input id="min_nights" name="min_nights" type="number" min="1" max="60" :value="old('min_nights', $period->min_nights)" placeholder="Ex. : 3" />
                        <x-input-error :messages="$errors->get('min_nights')" />
                    </fieldset>
                </div>

                <label class="label gap-2 text-base-content">
                    <input type="checkbox" name="is_active" value="1" class="toggle toggle-primary toggle-sm" @checked(old('is_active', $period->is_active))>
                    Période active
                </label>

                <div class="flex gap-2 pt-2">
                    <button type="submit" class="btn btn-primary">{{ $period->exists ? 'Enregistrer' : 'Créer la période' }}</button>
                    <a href="{{ route('admin.rates.index') }}" class="btn btn-ghost">Annuler</a>
                </div>
            </div>
        </div>
    </form>
</x-app-layout>
