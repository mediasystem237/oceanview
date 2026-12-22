<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-2xl text-base-content">Partenaires</h2>
        <p class="text-sm text-base-content/60 mt-0.5">Affichés sur l'accueil et la page À propos. Sans logo, le nom est affiché à la place.</p>
    </x-slot>

    @if ($errors->any())
        <div role="alert" class="alert alert-error mb-6"><span>{{ $errors->first() }}</span></div>
    @endif

    <form method="POST" action="{{ route('admin.partners.store') }}" enctype="multipart/form-data" class="card bg-base-100 border border-base-300 mb-6">
        @csrf
        <div class="card-body">
            <h3 class="font-semibold text-base">Ajouter un partenaire</h3>
            <div class="grid md:grid-cols-3 gap-4">
                <fieldset class="fieldset">
                    <x-input-label for="name" value="Nom" />
                    <x-text-input id="name" name="name" type="text" maxlength="100" :value="old('name')" required />
                </fieldset>
                <fieldset class="fieldset">
                    <x-input-label for="url" value="Site web (optionnel)" />
                    <x-text-input id="url" name="url" type="url" placeholder="https://..." :value="old('url')" />
                </fieldset>
                <fieldset class="fieldset">
                    <x-input-label for="logo" value="Logo (optionnel)" />
                    <input id="logo" name="logo" type="file" accept="image/jpeg,image/png,image/webp" class="file-input w-full">
                    <p class="label whitespace-normal">JPG, PNG ou WebP, 5 Mo maximum, de préférence sur fond blanc.</p>
                </fieldset>
            </div>
            <div><button type="submit" class="btn btn-primary">Ajouter</button></div>
        </div>
    </form>

    @if($partners->isEmpty())
        <div class="card bg-base-100 border border-base-300"><div class="card-body text-center text-base-content/60">Aucun partenaire.</div></div>
    @else
        <form method="POST" action="{{ route('admin.partners.update') }}" enctype="multipart/form-data" x-data="sortableList">
            @csrf
            @method('put')

            <p class="text-sm text-base-content/60 mb-3">Glissez un logo pour changer l'ordre (ou utilisez les flèches), puis enregistrez.</p>

            <div class="grid sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4 gap-4" @dragover.prevent="dragOver($event)" @drop.prevent>
                @foreach($partners as $partner)
                    <div data-sortable-item class="card card-sm bg-base-100 border border-base-300 has-[.checkbox-error:checked]:border-error has-[.checkbox-error:checked]:bg-error/10" :class="dragged === $el && 'opacity-50'">
                        <figure draggable="true" class="cursor-grab h-24 p-3 border-b border-base-300" @dragstart="dragStart($event)" @dragend="dragEnd()">
                            @if($partner->logoUrl())
                                <img src="{{ $partner->logoUrl() }}" alt="{{ $partner->name }}" draggable="false" loading="lazy" class="max-h-full max-w-full object-contain">
                            @else
                                <span class="badge badge-warning badge-soft">Logo à ajouter</span>
                            @endif
                        </figure>
                        <div class="card-body">
                            <div class="flex items-center justify-between gap-2">
                                <x-sortable-buttons label="{{ $partner->name }}" />
                                <label class="label text-error text-sm">
                                    <input type="checkbox" name="remove[]" value="{{ $partner->id }}" class="checkbox checkbox-error checkbox-sm">
                                    Supprimer
                                </label>
                            </div>
                            <input name="partners[{{ $partner->id }}][name]" type="text" maxlength="100" required class="input input-sm w-full" aria-label="Nom" value="{{ old("partners.{$partner->id}.name", $partner->name) }}">
                            <input name="partners[{{ $partner->id }}][url]" type="url" class="input input-sm w-full" placeholder="https://... (optionnel)" aria-label="Site web" value="{{ old("partners.{$partner->id}.url", $partner->url) }}">
                            <input name="partners[{{ $partner->id }}][logo]" type="file" accept="image/jpeg,image/png,image/webp" class="file-input file-input-sm w-full" aria-label="Remplacer le logo">
                            <label class="label text-sm">
                                <input type="checkbox" name="partners[{{ $partner->id }}][is_active]" value="1" class="toggle toggle-sm toggle-primary" @checked($partner->is_active)>
                                Visible sur le site
                            </label>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="sticky bottom-0 z-30 -mx-6 px-6 py-3 mt-6 bg-base-100/95 backdrop-blur border-t border-base-300 flex justify-end">
                <button type="submit" class="btn btn-primary">Enregistrer les partenaires</button>
            </div>
        </form>
    @endif
</x-app-layout>
