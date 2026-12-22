@csrf
@if($unit->exists)
    @method('put')
@endif

@php
    $initialType = old('type', $unit->type ?? \App\Models\Unit::TYPE_APPARTEMENT);
    $initialAmenities = old('amenities', $unit->exists ? ($unit->amenities ?? []) : config('amenities.type_defaults.'.$initialType, []));
@endphp

<div class="grid lg:grid-cols-3 gap-6"
     x-data="{
        type: @js($initialType),
        amenities: @js(array_values($initialAmenities)),
        defaults: @js(config('amenities.type_defaults')),
        isNew: @js(! $unit->exists),
        applyDefaults() { this.amenities = [...(this.defaults[this.type] ?? [])] },
     }">
    <div class="lg:col-span-2 space-y-6">
        <div class="card bg-base-100 border border-base-300">
            <div class="card-body space-y-2">
                <div class="grid sm:grid-cols-2 gap-4">
                    <fieldset class="fieldset">
                        <x-input-label for="name_fr" value="Nom (français)" />
                        <x-text-input id="name_fr" name="name_fr" type="text" :value="old('name_fr', $unit->getTranslation('name', 'fr', false))" required />
                        <x-input-error :messages="$errors->get('name_fr')" />
                    </fieldset>

                    <fieldset class="fieldset">
                        <x-input-label for="name_en" value="Nom (anglais)" />
                        <x-text-input id="name_en" name="name_en" type="text" :value="old('name_en', $unit->getTranslation('name', 'en', false))" required />
                        <x-input-error :messages="$errors->get('name_en')" />
                    </fieldset>
                </div>

                <fieldset class="fieldset">
                    <x-input-label value="Description (français)" />
                    <x-rich-text-editor name="description_fr" :value="old('description_fr', $unit->getTranslation('description', 'fr', false))" placeholder="Décrivez cet hébergement en français…" />
                    <x-input-error :messages="$errors->get('description_fr')" />
                </fieldset>

                <fieldset class="fieldset">
                    <x-input-label value="Description (anglais)" />
                    <x-rich-text-editor name="description_en" :value="old('description_en', $unit->getTranslation('description', 'en', false))" placeholder="Describe this accommodation in English…" />
                    <x-input-error :messages="$errors->get('description_en')" />
                </fieldset>
            </div>
        </div>

        <div class="card bg-base-100 border border-base-300">
            <div class="card-body">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                    <div>
                        <h3 class="card-title text-base">Équipements</h3>
                        <p class="text-xs text-base-content/60">Cochez ce que comprend l'hébergement — affiché sur la fiche publique.</p>
                    </div>
                    <button type="button" class="btn btn-ghost btn-xs" @click="applyDefaults()">Rétablir les équipements par défaut du type</button>
                </div>

                <div class="grid sm:grid-cols-2 xl:grid-cols-4 gap-6">
                    @foreach(config('amenities.unit') as $group)
                        <fieldset class="fieldset content-start">
                            <legend class="fieldset-legend">{{ $group['label']['fr'] }}</legend>
                            @foreach($group['items'] as $key => $labels)
                                <label class="label gap-2 text-base-content">
                                    <input type="checkbox" name="amenities[]" value="{{ $key }}" x-model="amenities" class="checkbox checkbox-sm checkbox-primary">
                                    {{ $labels['fr'] }}
                                </label>
                            @endforeach
                        </fieldset>
                    @endforeach
                </div>
                <x-input-error :messages="$errors->get('amenities.*')" />
            </div>
        </div>

        <div class="card bg-base-100 border border-base-300">
            <div class="card-body space-y-3">
                <h3 class="card-title text-base">Photos</h3>

                @if($unit->exists && $unit->photos->isNotEmpty())
                    <div class="grid grid-cols-3 sm:grid-cols-4 gap-3">
                        @foreach($unit->photos as $photo)
                            <label class="relative cursor-pointer group">
                                <img src="{{ asset('storage/'.($photo->thumb_path ?? $photo->path)) }}" class="w-full aspect-square object-cover rounded-box">
                                <input type="checkbox" name="remove_photos[]" value="{{ $photo->id }}" class="checkbox checkbox-error checkbox-sm absolute top-2 right-2 bg-base-100">
                                <span class="absolute inset-0 rounded-box bg-error/0 group-has-checked:bg-error/40 pointer-events-none transition-colors"></span>
                            </label>
                        @endforeach
                    </div>
                    <p class="label">Cochez une photo pour la supprimer à l'enregistrement.</p>
                @endif

                <fieldset class="fieldset">
                    <x-input-label for="photos" value="Ajouter des photos" />
                    <input data-resize-photos id="photos" name="photos[]" type="file" accept="image/*" multiple class="file-input w-full">
                    <x-input-error :messages="$errors->get('photos.*')" />
                </fieldset>
            </div>
        </div>
    </div>

    <div class="space-y-6">
        <div class="card bg-base-100 border border-base-300">
            <div class="card-body space-y-2">
                <fieldset class="fieldset">
                    <x-input-label for="type" value="Type" />
                    <select id="type" name="type" class="select w-full" required x-model="type" @change="if (isNew) applyDefaults()">
                        @foreach(config('amenities.types') as $value => $labels)
                            <option value="{{ $value }}" @selected($initialType === $value)>{{ $labels['fr'] }}</option>
                        @endforeach
                    </select>
                    <p class="label" x-show="type === 'appartement'">Kitchenette, chambre, salon, toilettes visiteurs, salle de bain.</p>
                    <p class="label" x-show="type === 'chambre'">Pièce unique avec kitchenette, salle de bain et lit double.</p>
                    <x-input-error :messages="$errors->get('type')" />
                </fieldset>

                <fieldset class="fieldset">
                    <x-input-label for="capacity" value="Capacité (personnes)" />
                    <x-text-input id="capacity" name="capacity" type="number" min="1" max="20" :value="old('capacity', $unit->capacity ?? 2)" required />
                    <x-input-error :messages="$errors->get('capacity')" />
                </fieldset>

                <fieldset class="fieldset">
                    <x-input-label for="price_per_night" value="Prix par nuit (FCFA)" />
                    <x-text-input id="price_per_night" name="price_per_night" type="number" min="0" step="500" :value="old('price_per_night', $unit->price_per_night)" />
                    <x-input-error :messages="$errors->get('price_per_night')" />
                </fieldset>

                <fieldset class="fieldset">
                    <x-input-label for="weekend_price" value="Prix week-end (FCFA, optionnel)" />
                    <x-text-input id="weekend_price" name="weekend_price" type="number" min="0" step="500" :value="old('weekend_price', $unit->weekend_price)" />
                    <p class="label whitespace-normal">Nuits du vendredi et du samedi. Vide = prix normal.</p>
                    <x-input-error :messages="$errors->get('weekend_price')" />
                </fieldset>

                <fieldset class="fieldset">
                    <x-input-label for="min_nights" value="Séjour minimum (nuits)" />
                    <x-text-input id="min_nights" name="min_nights" type="number" min="1" max="60" :value="old('min_nights', $unit->min_nights ?? 1)" />
                    <p class="label whitespace-normal">Les saisons peuvent imposer davantage (voir Tarifs).</p>
                    <x-input-error :messages="$errors->get('min_nights')" />
                </fieldset>

                <label class="label gap-2">
                    <input type="checkbox" name="is_active" value="1" class="checkbox" @checked(old('is_active', $unit->is_active ?? true))>
                    Visible sur le site
                </label>
            </div>
        </div>

        <div class="flex gap-2">
            <button type="submit" class="btn btn-primary flex-1">{{ $unit->exists ? 'Enregistrer' : 'Créer' }}</button>
            <a href="{{ route('admin.units.index') }}" class="btn btn-outline">Annuler</a>
        </div>
    </div>
</div>
