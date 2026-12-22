<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-2xl text-base-content">Galerie</h2>
        <p class="text-sm text-base-content/60 mt-0.5">Photos de la page <a href="{{ route('gallery') }}" target="_blank" rel="noopener" class="link">Galerie</a> du site, dans l'ordre d'affichage.</p>
    </x-slot>

    @if ($errors->any())
        <div role="alert" class="alert alert-error mb-6"><span>{{ $errors->first() }}</span></div>
    @endif

    <form method="POST" action="{{ route('admin.gallery.store') }}" enctype="multipart/form-data" class="card bg-base-100 border border-base-300 mb-6">
        @csrf
        <div class="card-body">
            <h3 class="font-semibold text-base">Ajouter des photos ou des vidéos</h3>
            <div class="flex flex-wrap items-end gap-4">
                <fieldset class="fieldset flex-1 min-w-64">
                    <x-input-label for="new_photos" value="Photos ou vidéos" />
                    <input data-resize-photos id="new_photos" name="new_photos[]" type="file" accept="image/jpeg,image/png,image/webp,video/mp4,video/webm" multiple required class="file-input w-full">
                </fieldset>
                <fieldset class="fieldset w-full sm:w-56">
                    <x-input-label for="new_category" value="Catégorie" />
                    <select id="new_category" name="new_category" class="select w-full">
                        <option value="">Sans catégorie</option>
                        @foreach($categories as $key => $label)
                            <option value="{{ $key }}" @selected(old('new_category') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </fieldset>
                <button type="submit" class="btn btn-primary mb-1">Ajouter</button>
            </div>
            <p class="text-xs text-base-content/60">JPG, PNG, WebP, MP4 ou WebM, 20 Mo maximum par fichier, 20 fichiers par envoi. Les photos sont compressées automatiquement, pas les vidéos.</p>
        </div>
    </form>

    @if($photos->isEmpty())
        <div class="card bg-base-100 border border-base-300"><div class="card-body text-center text-base-content/60">Aucune photo dans la galerie.</div></div>
    @else
        <form method="POST" action="{{ route('admin.gallery.update') }}" x-data="sortableList">
            @csrf
            @method('put')

            <p class="text-sm text-base-content/60 mb-3">{{ $photos->count() }} photo(s). Glissez une image pour la déplacer (ou utilisez les flèches), cochez « Supprimer » pour la retirer, puis enregistrez.</p>

            <div class="grid sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4 gap-4" @dragover.prevent="dragOver($event)" @drop.prevent>
                @foreach($photos as $photo)
                    <div data-sortable-item class="card card-sm bg-base-100 border border-base-300 has-checked:border-error has-checked:bg-error/10" :class="dragged === $el && 'opacity-50'">
                        <figure draggable="true" class="cursor-grab bg-base-200" @dragstart="dragStart($event)" @dragend="dragEnd()">
                            @if($photo->isVideo())
                                <video src="{{ $photo->url() }}#t=0.5" @if($photo->thumb_path) poster="{{ $photo->thumbUrl() }}" @endif preload="metadata" controls muted playsinline class="w-full aspect-video object-contain"></video>
                            @else
                                <img src="{{ $photo->thumbUrl() }}" alt="{{ $photo->caption }}" draggable="false" loading="lazy" class="w-full aspect-video object-contain">
                            @endif
                        </figure>
                        <div class="card-body">
                            <div class="flex items-center justify-between gap-2">
                                <x-sortable-buttons label="la photo {{ $loop->iteration }}" />
                                <label class="label text-error text-sm">
                                    <input type="checkbox" name="remove[]" value="{{ $photo->id }}" class="checkbox checkbox-error checkbox-sm">
                                    Supprimer
                                </label>
                            </div>
                            <select name="photos[{{ $photo->id }}][category]" class="select select-sm w-full" aria-label="Catégorie">
                                <option value="">Sans catégorie</option>
                                @foreach($categories as $key => $label)
                                    <option value="{{ $key }}" @selected(old("photos.{$photo->id}.category", $photo->category) === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <input name="photos[{{ $photo->id }}][caption]" type="text" maxlength="150" class="input input-sm w-full" placeholder="Légende (optionnel)" aria-label="Légende" value="{{ old("photos.{$photo->id}.caption", $photo->caption) }}">
                            <input name="photos[{{ $photo->id }}][caption_en]" type="text" maxlength="150" class="input input-sm w-full" placeholder="Légende en anglais (optionnel)" aria-label="Légende en anglais" value="{{ old("photos.{$photo->id}.caption_en", $photo->caption_en) }}">
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="sticky bottom-0 z-30 -mx-6 px-6 py-3 mt-6 bg-base-100/95 backdrop-blur border-t border-base-300 flex flex-wrap items-center justify-between gap-3">
                <p class="text-xs text-base-content/60">Une photo supprimée ne peut pas être récupérée.</p>
                <button type="submit" class="btn btn-primary">Enregistrer la galerie</button>
            </div>
        </form>
    @endif
</x-app-layout>
