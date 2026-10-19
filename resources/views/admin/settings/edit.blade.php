<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-base-content">Paramètres de l'hôtel</h2>
    </x-slot>

    <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="max-w-3xl space-y-6">
        @csrf
        @method('put')

        <div class="card bg-base-100 border border-base-300">
            <div class="card-body space-y-3">
                <div>
                    <h3 class="card-title text-base">Bannière d'accueil</h3>
                    <p class="text-xs text-base-content/60">Les images défilent automatiquement toutes les {{ config('hotel.hero_interval_seconds') }} secondes en haut de la page d'accueil. Préférez des photos en paysage (plage, piscine, vue mer).</p>
                </div>

                @if(! empty($settings->hero_images))
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        @foreach($settings->hero_images as $path)
                            <label class="relative cursor-pointer group">
                                <img src="{{ asset('storage/'.$path) }}" alt="" class="w-full aspect-video object-cover rounded-box">
                                <input type="checkbox" name="remove_hero_images[]" value="{{ $path }}" class="checkbox checkbox-error checkbox-sm absolute top-2 right-2 bg-base-100" aria-label="Retirer cette image">
                                <span class="absolute inset-0 rounded-box bg-error/0 group-has-checked:bg-error/40 pointer-events-none transition-colors"></span>
                            </label>
                        @endforeach
                    </div>
                    <p class="label">Cochez une image pour la retirer à l'enregistrement.</p>
                @else
                    <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 opacity-70">
                        @foreach(\App\Models\HotelSetting::heroImageUrls([]) as $url)
                            <img src="{{ $url }}" alt="" class="w-full aspect-video object-cover rounded-box">
                        @endforeach
                    </div>
                    <p class="label">Images par défaut actuellement affichées. Ajoutez les vôtres pour les remplacer.</p>
                @endif

                <fieldset class="fieldset">
                    <x-input-label for="new_hero_images" value="Ajouter des images" />
                    <input id="new_hero_images" name="new_hero_images[]" type="file" accept="image/*" multiple class="file-input w-full">
                    <x-input-error :messages="array_merge($errors->get('new_hero_images'), $errors->get('new_hero_images.*'))" />
                </fieldset>
            </div>
        </div>

        <div class="card bg-base-100 border border-base-300">
            <div class="card-body space-y-3">
                <div>
                    <h3 class="card-title text-base">Conditions de réservation</h3>
                    <p class="text-xs text-base-content/60">Affichées sur chaque fiche d'hébergement, acceptées par le client avant d'envoyer sa demande et rappelées dans l'email de confirmation.</p>
                </div>

                <fieldset class="fieldset max-w-xs">
                    <x-input-label for="deposit_percentage" value="Acompte demandé (% du séjour)" />
                    <x-text-input id="deposit_percentage" name="deposit_percentage" type="number" min="0" max="100" :value="old('deposit_percentage', $settings->deposit_percentage ?? 30)" />
                    <p class="label">Pré-rempli sur chaque réservation, modifiable au cas par cas.</p>
                    <x-input-error :messages="$errors->get('deposit_percentage')" />
                </fieldset>

                <fieldset class="fieldset">
                    <x-input-label value="Conditions d'annulation" />
                    <x-rich-text-editor name="cancellation_policy" :value="old('cancellation_policy', $settings->cancellation_policy)" placeholder="Ex. : annulation gratuite jusqu'à 72 h avant l'arrivée ; au-delà, l'acompte est conservé…" />
                    <x-input-error :messages="$errors->get('cancellation_policy')" />
                </fieldset>

                <fieldset class="fieldset">
                    <x-input-label value="Instructions de paiement" />
                    <x-rich-text-editor name="payment_instructions" :value="old('payment_instructions', $settings->payment_instructions)" placeholder="Ex. : acompte par MTN MoMo au 6XX XX XX XX (nom du titulaire) ou Orange Money au 6XX XX XX XX ; indiquez votre référence de réservation en motif." />
                    <p class="label whitespace-normal">Montrées au client dans l'email de confirmation et sur sa page « Gérer ma réservation ».</p>
                    <x-input-error :messages="$errors->get('payment_instructions')" />
                </fieldset>

                <fieldset class="fieldset">
                    <x-input-label value="Règlement intérieur" />
                    <x-rich-text-editor name="house_rules" :value="old('house_rules', $settings->house_rules)" placeholder="Ex. : arrivée à partir de 14 h, départ avant 12 h, pièce d'identité exigée à l'arrivée…" />
                    <x-input-error :messages="$errors->get('house_rules')" />
                </fieldset>
            </div>
        </div>

        <div class="card bg-base-100 border border-base-300">
            <div class="card-body space-y-2">
                <div class="grid sm:grid-cols-2 gap-4">
                    <fieldset class="fieldset">
                        <x-input-label for="name" value="Nom de l'établissement" />
                        <x-text-input id="name" name="name" type="text" :value="old('name', $settings->name)" required />
                        <x-input-error :messages="$errors->get('name')" />
                    </fieldset>

                    <fieldset class="fieldset">
                        <x-input-label for="tagline" value="Accroche" />
                        <x-text-input id="tagline" name="tagline" type="text" :value="old('tagline', $settings->tagline)" />
                        <x-input-error :messages="$errors->get('tagline')" />
                    </fieldset>
                </div>

                <div class="grid sm:grid-cols-2 gap-4">
                    <fieldset class="fieldset">
                        <x-input-label for="whatsapp" value="Numéro WhatsApp (format international, sans +)" />
                        <x-text-input id="whatsapp" name="whatsapp" type="text" placeholder="237655000000" :value="old('whatsapp', $settings->whatsapp)" />
                        <x-input-error :messages="$errors->get('whatsapp')" />
                    </fieldset>

                    <fieldset class="fieldset">
                        <x-input-label for="phone_display" value="Téléphone affiché" />
                        <x-text-input id="phone_display" name="phone_display" type="text" placeholder="+237 6XX XXX XXX" :value="old('phone_display', $settings->phone_display)" />
                        <x-input-error :messages="$errors->get('phone_display')" />
                    </fieldset>
                </div>

                <div class="grid sm:grid-cols-2 gap-4">
                    <fieldset class="fieldset">
                        <x-input-label for="email" value="Email affiché sur le site" />
                        <x-text-input id="email" name="email" type="email" :value="old('email', $settings->email)" />
                        <x-input-error :messages="$errors->get('email')" />
                    </fieldset>

                    <fieldset class="fieldset">
                        <x-input-label for="admin_notification_email" value="Email de réception des demandes" />
                        <x-text-input id="admin_notification_email" name="admin_notification_email" type="email" :value="old('admin_notification_email', $settings->admin_notification_email)" />
                        <p class="label">C'est à cette adresse qu'arrivent les nouvelles demandes de réservation et les messages de contact.</p>
                        <x-input-error :messages="$errors->get('admin_notification_email')" />
                    </fieldset>
                </div>

                <fieldset class="fieldset">
                    <x-input-label for="address" value="Adresse" />
                    <x-text-input id="address" name="address" type="text" :value="old('address', $settings->address)" />
                    <x-input-error :messages="$errors->get('address')" />
                </fieldset>

                <fieldset class="fieldset">
                    <x-input-label for="instagram_url" value="Lien Instagram (optionnel)" />
                    <x-text-input id="instagram_url" name="instagram_url" type="url" placeholder="https://instagram.com/..." :value="old('instagram_url', $settings->instagram_url)" />
                    <x-input-error :messages="$errors->get('instagram_url')" />
                </fieldset>

                <fieldset class="fieldset">
                    <x-input-label for="google_maps_embed_url" value="Lien d'intégration Google Maps (optionnel)" />
                    <x-text-input id="google_maps_embed_url" name="google_maps_embed_url" type="url" placeholder="https://www.google.com/maps/embed?..." :value="old('google_maps_embed_url', $settings->google_maps_embed_url)" />
                    <x-input-error :messages="$errors->get('google_maps_embed_url')" />
                </fieldset>

                <fieldset class="fieldset">
                    <legend class="fieldset-legend">Services de la résidence</legend>
                    <p class="label mb-1">Affichés sur l'accueil et sur chaque fiche d'hébergement.</p>
                    <div class="grid sm:grid-cols-2 gap-x-6">
                        @foreach(config('amenities.services') as $key => $labels)
                            <label class="label gap-2 text-base-content">
                                <input type="checkbox" name="services[]" value="{{ $key }}" class="checkbox checkbox-sm checkbox-primary"
                                       @checked(in_array($key, old('services', $settings->services ?? []), true))>
                                {{ $labels['fr'] }}
                            </label>
                        @endforeach
                    </div>
                    <x-input-error :messages="$errors->get('services.*')" />
                </fieldset>

                <button type="submit" class="btn btn-primary mt-2">Enregistrer</button>
            </div>
        </div>
    </form>
</x-app-layout>
