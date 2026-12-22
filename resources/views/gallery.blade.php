<x-public-layout :title="__('Galerie')" :description="__('Photos de la résidence Ocean View Kribi : piscine, jardin, appartements et chambres.')">
    <section
        class="max-w-7xl mx-auto px-6 py-12"
        x-data="{
            category: '',
            photo: { src: '', caption: '' },
            open(link) {
                this.photo = { src: link.href, caption: link.dataset.caption };
                this.$refs.viewer.showModal();
            },
            step(direction) {
                const links = [...this.$refs.grid.querySelectorAll('a')].filter((link) => link.offsetParent);
                const index = links.findIndex((link) => link.href === this.photo.src);
                const link = links[(index + direction + links.length) % links.length];
                this.photo = { src: link.href, caption: link.dataset.caption };
            },
        }"
    >
        <h1 class="text-3xl font-bold mb-2">{{ __('Galerie') }}</h1>
        <p class="text-base-content/70 mb-6">{{ __('Un aperçu de la piscine, du jardin et des hébergements.') }}</p>

        @if(count($categories) > 1)
            <div class="flex flex-wrap gap-2 mb-8" role="group" aria-label="{{ __('Filtrer les photos') }}">
                <button type="button" class="btn btn-sm" :class="category === '' && 'btn-primary'" :aria-pressed="category === ''" @click="category = ''">{{ __('Toutes') }}</button>
                @foreach($categories as $key => $label)
                    <button type="button" class="btn btn-sm" :class="category === '{{ $key }}' && 'btn-primary'" :aria-pressed="category === '{{ $key }}'" @click="category = '{{ $key }}'">{{ $label }}</button>
                @endforeach
            </div>
        @endif

        @if($photos->isEmpty())
            <p class="text-base-content/70">{{ __('Les photos arrivent bientôt.') }}</p>
        @endif

        <div class="columns-2 sm:columns-3 lg:columns-4 gap-4" x-ref="grid">
            @foreach($photos as $photo)
                <a
                    href="{{ $photo->url() }}"
                    data-caption="{{ $photo->localizedCaption() }}"
                    class="block mb-4 break-inside-avoid"
                    x-show="category === '' || category === '{{ $photo->category }}'"
                    @click.prevent="open($el)"
                >
                    <img
                        src="{{ $photo->thumbUrl() }}"
                        alt="{{ $photo->localizedCaption() ?: config('hotel.name') }}"
                        loading="lazy"
                        decoding="async"
                        class="w-full rounded-box bg-base-200"
                    >
                    @if($photo->localizedCaption())
                        <span class="block text-sm text-base-content/70 mt-1">{{ $photo->localizedCaption() }}</span>
                    @endif
                </a>
            @endforeach
        </div>

        {{-- <dialog> closes on Escape and keeps the focus inside by itself --}}
        <dialog x-ref="viewer" class="modal" aria-label="{{ __('Photo agrandie') }}" @keydown.arrow-left="step(-1)" @keydown.arrow-right="step(1)">
            <div class="modal-box max-w-5xl p-3">
                <img :src="photo.src || null" :alt="photo.caption" class="w-full max-h-[75vh] object-contain">
                <div class="flex items-center justify-between gap-3 mt-3">
                    <button type="button" class="btn btn-sm" @click="step(-1)">{{ __('Précédente') }}</button>
                    <p class="text-sm text-center" x-text="photo.caption"></p>
                    <div class="flex gap-2">
                        <button type="button" class="btn btn-sm" @click="step(1)">{{ __('Suivante') }}</button>
                        <button type="button" class="btn btn-sm btn-primary" @click="$refs.viewer.close()">{{ __('Fermer') }}</button>
                    </div>
                </div>
            </div>
            <form method="dialog" class="modal-backdrop"><button>{{ __('Fermer') }}</button></form>
        </dialog>
    </section>
</x-public-layout>
