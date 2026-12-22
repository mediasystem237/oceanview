<x-app-layout>
    @php
        $sections = [
            'etablissement' => 'Établissement',
            'coordonnees' => 'Coordonnées',
            'banniere' => 'Bannière d\'accueil',
            'a-propos' => 'Page À propos',
            'services' => 'Avantages et loisirs',
            'reservations' => 'Réservations et acompte',
            'devises' => 'Devises (visiteurs étrangers)',
            'conditions' => 'Conditions et règlement',
            'paiement' => 'Instructions de paiement',
        ];
    @endphp

    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 class="font-semibold text-2xl text-base-content">Paramètres de l'établissement</h2>
                <p class="text-sm text-base-content/60 mt-0.5">Ces informations apparaissent sur le site, dans les emails et sur les documents (reçus, factures).</p>
            </div>
        </div>
    </x-slot>

    @if ($errors->any())
        <div role="alert" class="alert alert-error mb-6">
            <span>Certains champs sont à corriger : {{ $errors->count() }} erreur(s), signalée(s) sous les champs concernés.</span>
        </div>
    @endif

    <div class="grid lg:grid-cols-[15rem_minmax(0,1fr)] gap-6 items-start"
         x-data="{
            active: 'etablissement',
            init() {
                const observer = new IntersectionObserver((entries) => {
                    entries.forEach((entry) => { if (entry.isIntersecting) this.active = entry.target.id; });
                }, { rootMargin: '-25% 0px -65% 0px' });
                this.$el.querySelectorAll('section[id]').forEach((section) => observer.observe(section));
            },
         }">

        {{-- Section index: vertical on desktop, scrollable tabs on mobile --}}
        <nav aria-label="Sections des paramètres" class="lg:sticky lg:top-24 -mx-6 px-6 lg:mx-0 lg:px-0 overflow-x-auto">
            <ul class="menu menu-horizontal lg:menu-vertical flex-nowrap lg:w-full bg-base-100 border border-base-300 rounded-box p-2 gap-0.5">
                @foreach($sections as $id => $label)
                    <li>
                        <a href="#{{ $id }}" class="whitespace-nowrap" :class="active === '{{ $id }}' && 'menu-active'" @click="active = '{{ $id }}'">{{ $label }}</a>
                    </li>
                @endforeach
            </ul>
        </nav>

        <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="min-w-0 space-y-6">
            @csrf
            @method('put')

            <section id="etablissement" class="card bg-base-100 border border-base-300 scroll-mt-24">
                <div class="card-body grid xl:grid-cols-[18rem_minmax(0,1fr)] gap-x-10 gap-y-4">
                    <div>
                        <h3 class="font-semibold text-base">Établissement</h3>
                        <p class="text-sm text-base-content/60 mt-1">Le nom et l'accroche affichés en haut du site, dans le titre des pages et sur les documents.</p>
                    </div>
                    <div class="grid md:grid-cols-2 gap-x-6 gap-y-2 min-w-0">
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
                        <fieldset class="fieldset md:col-span-2">
                            <x-input-label for="address" value="Adresse" />
                            <x-text-input id="address" name="address" type="text" :value="old('address', $settings->address)" />
                            <x-input-error :messages="$errors->get('address')" />
                        </fieldset>
                        <fieldset class="fieldset">
                            <x-input-label for="coordinates" value="Position GPS (itinéraire)" />
                            <x-text-input id="coordinates" name="coordinates" type="text" placeholder="2.9045622,9.9026639" :value="old('coordinates', $settings->coordinates)" />
                            <p class="label whitespace-normal">Latitude,longitude. Sur Google Maps, un clic droit sur le lieu les affiche.</p>
                            <x-input-error :messages="$errors->get('coordinates')" />
                        </fieldset>
                        <fieldset class="fieldset">
                            <x-input-label for="map_url" value="Lien de la fiche Google Maps" />
                            <x-text-input id="map_url" name="map_url" type="url" placeholder="https://maps.google.com/..." :value="old('map_url', $settings->map_url)" />
                            <x-input-error :messages="$errors->get('map_url')" />
                        </fieldset>
                        <fieldset class="fieldset md:col-span-2">
                            <x-input-label for="google_maps_embed_url" value="Lien d'intégration Google Maps (optionnel)" />
                            <x-text-input id="google_maps_embed_url" name="google_maps_embed_url" type="url" placeholder="https://www.google.com/maps/embed?..." :value="old('google_maps_embed_url', $settings->google_maps_embed_url)" />
                            <p class="label whitespace-normal">Dans Google Maps : Partager, puis « Intégrer une carte », copiez uniquement l'adresse qui suit src=.</p>
                            <x-input-error :messages="$errors->get('google_maps_embed_url')" />
                        </fieldset>
                    </div>
                </div>
            </section>

            <section id="coordonnees" class="card bg-base-100 border border-base-300 scroll-mt-24">
                <div class="card-body grid xl:grid-cols-[18rem_minmax(0,1fr)] gap-x-10 gap-y-4">
                    <div>
                        <h3 class="font-semibold text-base">Coordonnées</h3>
                        <p class="text-sm text-base-content/60 mt-1">Comment les clients vous joignent, et où arrivent les nouvelles demandes.</p>
                    </div>
                    <div class="grid md:grid-cols-2 gap-x-6 gap-y-2 min-w-0">
                        <fieldset class="fieldset">
                            <x-input-label for="whatsapp" value="Numéro WhatsApp" />
                            <x-text-input id="whatsapp" name="whatsapp" type="text" inputmode="numeric" placeholder="237655000000" :value="old('whatsapp', $settings->whatsapp)" />
                            <p class="label whitespace-normal">Format international, sans « + » ni espaces.</p>
                            <x-input-error :messages="$errors->get('whatsapp')" />
                        </fieldset>
                        <fieldset class="fieldset">
                            <x-input-label for="phone_display" value="Téléphone affiché" />
                            <x-text-input id="phone_display" name="phone_display" type="text" placeholder="+237 6XX XXX XXX" :value="old('phone_display', $settings->phone_display)" />
                            <x-input-error :messages="$errors->get('phone_display')" />
                        </fieldset>
                        <fieldset class="fieldset">
                            <x-input-label for="phone_secondary" value="Second téléphone (optionnel)" />
                            <x-text-input id="phone_secondary" name="phone_secondary" type="text" placeholder="+237 6XX XXX XXX" :value="old('phone_secondary', $settings->phone_secondary)" />
                            <x-input-error :messages="$errors->get('phone_secondary')" />
                        </fieldset>
                        <fieldset class="fieldset">
                            <x-input-label for="email" value="Email affiché sur le site" />
                            <x-text-input id="email" name="email" type="email" :value="old('email', $settings->email)" />
                            <x-input-error :messages="$errors->get('email')" />
                        </fieldset>
                        <fieldset class="fieldset">
                            <x-input-label for="admin_notification_email" value="Email de réception des demandes" />
                            <x-text-input id="admin_notification_email" name="admin_notification_email" type="email" :value="old('admin_notification_email', $settings->admin_notification_email)" />
                            <p class="label whitespace-normal">Nouvelles demandes de réservation, annulations en ligne et messages de contact.</p>
                            <x-input-error :messages="$errors->get('admin_notification_email')" />
                        </fieldset>
                        <fieldset class="fieldset md:col-span-2">
                            <x-input-label for="instagram_url" value="Lien Instagram (optionnel)" />
                            <x-text-input id="instagram_url" name="instagram_url" type="url" placeholder="https://instagram.com/..." :value="old('instagram_url', $settings->instagram_url)" />
                            <x-input-error :messages="$errors->get('instagram_url')" />
                        </fieldset>
                    </div>
                </div>
            </section>

            <section id="banniere" class="card bg-base-100 border border-base-300 scroll-mt-24">
                <div class="card-body grid xl:grid-cols-[18rem_minmax(0,1fr)] gap-x-10 gap-y-4">
                    <div>
                        <h3 class="font-semibold text-base">Bannière d'accueil</h3>
                        <p class="text-sm text-base-content/60 mt-1">Les images défilent toutes les {{ config('hotel.hero_interval_seconds') }} secondes en haut de l'accueil. Préférez des photos en paysage (plage, piscine, vue mer) : elles sont redimensionnées et compressées automatiquement.</p>
                    </div>
                    <div class="space-y-3 min-w-0">
                        <x-site-text-fields field="hero_title" label="Titre" :settings="$settings" />
                        <x-site-text-fields field="hero_subtitle" label="Texte sous le titre" :settings="$settings" />

                        @if(! empty($settings->hero_images))
                            <div class="grid grid-cols-2 sm:grid-cols-3 2xl:grid-cols-5 gap-3">
                                @foreach($settings->hero_images as $path)
                                    <label class="relative cursor-pointer group">
                                        <img src="{{ asset('storage/'.$path) }}" alt="" class="w-full aspect-video object-cover rounded-box">
                                        <input type="checkbox" name="remove_hero_images[]" value="{{ $path }}" class="checkbox checkbox-error checkbox-sm absolute top-2 right-2 bg-base-100" aria-label="Retirer cette image">
                                        <span class="absolute inset-0 rounded-box bg-error/0 group-has-checked:bg-error/40 pointer-events-none transition-colors"></span>
                                    </label>
                                @endforeach
                            </div>
                            <p class="text-xs text-base-content/60">Cochez une image pour la retirer à l'enregistrement.</p>
                        @else
                            <div class="grid grid-cols-2 sm:grid-cols-3 2xl:grid-cols-5 gap-3 opacity-70">
                                @foreach(\App\Models\HotelSetting::heroImageUrls([]) as $url)
                                    <img src="{{ $url }}" alt="" class="w-full aspect-video object-cover rounded-box">
                                @endforeach
                            </div>
                            <p class="text-xs text-base-content/60">Images par défaut actuellement affichées. Ajoutez les vôtres pour les remplacer.</p>
                        @endif

                        <fieldset class="fieldset">
                            <x-input-label for="new_hero_images" value="Ajouter des images" />
                            <input data-resize-photos id="new_hero_images" name="new_hero_images[]" type="file" accept="image/jpeg,image/png,image/webp" multiple class="file-input w-full max-w-lg">
                            <p class="label whitespace-normal">JPG, PNG ou WebP, 10 Mo maximum par image, 10 images par envoi.</p>
                            <x-input-error :messages="array_merge($errors->get('new_hero_images'), $errors->get('new_hero_images.*'))" />
                        </fieldset>
                    </div>
                </div>
            </section>

            <section id="a-propos" class="card bg-base-100 border border-base-300 scroll-mt-24">
                <div class="card-body grid xl:grid-cols-[18rem_minmax(0,1fr)] gap-x-10 gap-y-4">
                    <div>
                        <h3 class="font-semibold text-base">Page À propos</h3>
                        <p class="text-sm text-base-content/60 mt-1">Grande image, titre et présentation de la page <a href="{{ route('about') }}" target="_blank" rel="noopener" class="link">À propos</a>. Si l'anglais est vide, le texte français est affiché.</p>
                    </div>
                    <div class="space-y-3 min-w-0">
                        <x-site-text-fields field="about_title" label="Titre" :settings="$settings" />
                        <x-site-text-fields field="about_subtitle" label="Slogan sous le titre" :settings="$settings" />
                        <x-site-text-fields field="about_body" label="Présentation" :settings="$settings" />

                        <fieldset class="fieldset">
                            <x-input-label for="new_about_image" value="Grande image" />
                            <img src="{{ \App\Support\PublicImage::url($settings->about_image ?: config('hotel.default_about_image')) }}" alt="" class="w-full max-w-lg aspect-video object-cover rounded-box">
                            <input data-resize-photos id="new_about_image" name="new_about_image" type="file" accept="image/jpeg,image/png,image/webp" class="file-input w-full max-w-lg">
                            <p class="label whitespace-normal">JPG, PNG ou WebP, 10 Mo maximum. Préférez une photo en paysage.</p>
                            @if($settings->about_image)
                                <label class="label"><input type="checkbox" name="remove_about_image" value="1" class="checkbox checkbox-sm"> Revenir à l'image par défaut</label>
                            @endif
                            <x-input-error :messages="$errors->get('new_about_image')" />
                        </fieldset>
                    </div>
                </div>
            </section>

            <section id="services" class="card bg-base-100 border border-base-300 scroll-mt-24">
                <div class="card-body grid xl:grid-cols-[18rem_minmax(0,1fr)] gap-x-10 gap-y-4">
                    <div>
                        <h3 class="font-semibold text-base">Avantages et services</h3>
                        <p class="text-sm text-base-content/60 mt-1">Affichés sur l'accueil, la page À propos et chaque fiche d'hébergement. Les loisirs sont annoncés sans supplément pour les clients hébergés.</p>
                    </div>
                    <div class="min-w-0">
                        <div class="grid sm:grid-cols-2 2xl:grid-cols-3 gap-2">
                            @foreach(config('amenities.services') as $key => $labels)
                                <label class="flex items-center gap-3 rounded-field border border-base-300 px-3 py-2.5 cursor-pointer hover:bg-base-200/60 has-checked:border-primary has-checked:bg-primary/5">
                                    <input type="checkbox" name="services[]" value="{{ $key }}" class="checkbox checkbox-sm checkbox-primary"
                                           @checked(in_array($key, old('services', $settings->services ?? []), true))>
                                    <span class="text-sm">{{ $labels['fr'] }}</span>
                                </label>
                            @endforeach
                        </div>
                        <x-input-error :messages="$errors->get('services.*')" />

                        <h4 class="font-semibold text-sm mt-6 mb-2">Loisirs</h4>
                        <div class="grid sm:grid-cols-2 2xl:grid-cols-3 gap-2">
                            @foreach(config('amenities.leisure') as $key => $labels)
                                <label class="flex items-center gap-3 rounded-field border border-base-300 px-3 py-2.5 cursor-pointer hover:bg-base-200/60 has-checked:border-primary has-checked:bg-primary/5">
                                    <input type="checkbox" name="leisure[]" value="{{ $key }}" class="checkbox checkbox-sm checkbox-primary"
                                           @checked(in_array($key, old('leisure', $settings->leisure ?? []), true))>
                                    <span class="text-sm">{{ $labels['fr'] }}</span>
                                </label>
                            @endforeach
                        </div>
                        <x-input-error :messages="$errors->get('leisure.*')" />
                    </div>
                </div>
            </section>

            <section id="reservations" class="card bg-base-100 border border-base-300 scroll-mt-24">
                <div class="card-body grid xl:grid-cols-[18rem_minmax(0,1fr)] gap-x-10 gap-y-4">
                    <div>
                        <h3 class="font-semibold text-base">Réservations et acompte</h3>
                        <p class="text-sm text-base-content/60 mt-1">Pré-rempli sur chaque nouvelle réservation, modifiable au cas par cas. Les tarifs et remises long séjour se règlent dans <a href="{{ route('admin.rates.index') }}" class="link">Tarifs</a>.</p>
                    </div>
                    <div class="min-w-0">
                        <fieldset class="fieldset max-w-xs">
                            <x-input-label for="deposit_percentage" value="Acompte demandé" />
                            <label class="input w-full">
                                <input id="deposit_percentage" name="deposit_percentage" type="number" min="0" max="100" value="{{ old('deposit_percentage', $settings->deposit_percentage ?? 30) }}">
                                <span class="text-base-content/60">% du séjour</span>
                            </label>
                            <x-input-error :messages="$errors->get('deposit_percentage')" />
                        </fieldset>
                    </div>
                </div>
            </section>

            <section id="devises" class="card bg-base-100 border border-base-300 scroll-mt-24">
                <div class="card-body grid xl:grid-cols-[18rem_minmax(0,1fr)] gap-x-10 gap-y-4">
                    <div>
                        <h3 class="font-semibold text-base">Devises (visiteurs étrangers)</h3>
                        <p class="text-sm text-base-content/60 mt-1">Les prix restent fixés et payés en FCFA. Le visiteur peut afficher l'équivalent en euros ou en dollars avec le sélecteur du site.</p>
                    </div>
                    <div class="grid md:grid-cols-2 gap-x-6 gap-y-2 min-w-0">
                        <fieldset class="fieldset">
                            <legend class="fieldset-legend">Euro</legend>
                            <div class="input w-full bg-base-200 text-base-content/70">1 € = 655,957 FCFA</div>
                            <p class="label whitespace-normal">Parité fixe et officielle du franc CFA : les montants en euros sont exacts, rien à régler.</p>
                        </fieldset>
                        <fieldset class="fieldset">
                            <x-input-label for="usd_rate" value="Dollar américain" />
                            <label class="input w-full">
                                <span class="text-base-content/60">1 $ =</span>
                                <input id="usd_rate" name="usd_rate" type="number" min="100" max="2000" step="0.01" value="{{ old('usd_rate', $settings->usd_rate !== null ? rtrim(rtrim((string) $settings->usd_rate, '0'), '.') : '') }}" placeholder="ex. 600">
                                <span class="text-base-content/60">FCFA</span>
                            </label>
                            <p class="label whitespace-normal">
                                Le dollar varie : mettez ce taux à jour régulièrement (celui de votre banque ou de votre opérateur Mobile Money).
                                @if($settings->usd_rate_updated_at) Dernière mise à jour : {{ $settings->usd_rate_updated_at->format('d/m/Y') }}. @endif
                                Laissez vide pour ne pas proposer les dollars.
                            </p>
                            <x-input-error :messages="$errors->get('usd_rate')" />
                        </fieldset>
                    </div>
                </div>
            </section>

            <section id="conditions" class="card bg-base-100 border border-base-300 scroll-mt-24">
                <div class="card-body grid xl:grid-cols-[18rem_minmax(0,1fr)] gap-x-10 gap-y-4">
                    <div>
                        <h3 class="font-semibold text-base">Conditions et règlement</h3>
                        <p class="text-sm text-base-content/60 mt-1">Affichés sur chaque fiche d'hébergement, acceptés par le client avant d'envoyer sa demande et rappelés dans l'email de confirmation.</p>
                    </div>
                    <div class="space-y-4 min-w-0">
                        <fieldset class="fieldset">
                            <x-input-label value="Conditions d'annulation" />
                            <x-rich-text-editor name="cancellation_policy" :value="old('cancellation_policy', $settings->cancellation_policy)" placeholder="Ex. : annulation gratuite jusqu'à 72 h avant l'arrivée ; au-delà, l'acompte est conservé…" />
                            <x-input-error :messages="$errors->get('cancellation_policy')" />
                        </fieldset>
                        <fieldset class="fieldset">
                            <x-input-label value="Règlement intérieur" />
                            <x-rich-text-editor name="house_rules" :value="old('house_rules', $settings->house_rules)" placeholder="Ex. : arrivée à partir de 14 h, départ avant 12 h, pièce d'identité exigée à l'arrivée…" />
                            <x-input-error :messages="$errors->get('house_rules')" />
                        </fieldset>
                    </div>
                </div>
            </section>

            <section id="paiement" class="card bg-base-100 border border-base-300 scroll-mt-24">
                <div class="card-body grid xl:grid-cols-[18rem_minmax(0,1fr)] gap-x-10 gap-y-4">
                    <div>
                        <h3 class="font-semibold text-base">Instructions de paiement</h3>
                        <p class="text-sm text-base-content/60 mt-1">Montrées au client dans l'email de confirmation et sur sa page « Gérer ma réservation ». Pas de paiement en ligne : indiquez vos numéros MoMo / Orange Money ou vos coordonnées bancaires.</p>
                    </div>
                    <fieldset class="fieldset min-w-0">
                        <x-input-label value="Comment régler l'acompte et le solde" />
                        <x-rich-text-editor name="payment_instructions" :value="old('payment_instructions', $settings->payment_instructions)" placeholder="Ex. : acompte par MTN MoMo au 6XX XX XX XX (nom du titulaire) ou Orange Money au 6XX XX XX XX ; indiquez votre référence de réservation en motif." />
                        <x-input-error :messages="$errors->get('payment_instructions')" />
                    </fieldset>
                </div>
            </section>

            {{-- Save bar stays reachable while scrolling a long form --}}
            <div class="sticky bottom-0 z-30 -mx-6 px-6 py-3 bg-base-100/95 backdrop-blur border-t border-base-300 flex flex-wrap items-center justify-between gap-3">
                <p class="text-xs text-base-content/60">Les modifications sont visibles sur le site dès l'enregistrement.</p>
                <button type="submit" class="btn btn-primary">Enregistrer les modifications</button>
            </div>
        </form>
    </div>
</x-app-layout>
