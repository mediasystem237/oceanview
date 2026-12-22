<x-public-layout :title="__('Galerie')" :description="__('Photos de la résidence Ocean View Kribi : piscine, jardin, appartements et chambres.')">
    <section class="max-w-7xl mx-auto px-3 sm:px-6 py-8 sm:py-12" x-data="photoViewer">
        <h1 class="text-3xl font-bold mb-2">{{ __('Galerie') }}</h1>
        <p class="text-base-content/70 mb-4 sm:mb-6">{{ __('Un aperçu de la piscine, du jardin et des hébergements.') }}</p>

        @if(count($categories) > 1)
            {{-- One swipeable line on phones, kept at the top while scrolling through the photos --}}
            <div class="sticky top-0 z-20 -mx-3 sm:-mx-6 px-3 sm:px-6 py-2 mb-4 bg-base-100/95 backdrop-blur overflow-x-auto" role="group" aria-label="{{ __('Filtrer les photos') }}">
                <div class="flex gap-2 w-max">
                    <button type="button" class="btn rounded-full" :class="category === '' && 'btn-primary'" :aria-pressed="category === ''" @click="category = ''">
                        {{ __('Toutes') }} <span class="badge badge-sm">{{ $photos->count() }}</span>
                    </button>
                    @foreach($categories as $key => $label)
                        <button type="button" class="btn rounded-full whitespace-nowrap" :class="category === '{{ $key }}' && 'btn-primary'" :aria-pressed="category === '{{ $key }}'" @click="category = '{{ $key }}'">
                            {{ $label }} <span class="badge badge-sm">{{ $photos->where('category', $key)->count() }}</span>
                        </button>
                    @endforeach
                </div>
            </div>
        @endif

        @if($photos->isEmpty())
            <p class="text-base-content/70">{{ __('Les photos arrivent bientôt.') }}</p>
        @endif

        {{-- Fixed tile shape: nothing jumps while the photos load. The viewer shows the whole picture. --}}
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-2 sm:gap-4" x-ref="grid">
            @foreach($photos as $photo)
                <a
                    href="{{ $photo->url() }}"
                    data-caption="{{ $photo->localizedCaption() }}"
                    data-category="{{ $photo->category }}"
                    @if($photo->isVideo()) data-video data-poster="{{ $photo->thumb_path ? $photo->thumbUrl() : '' }}" @endif
                    class="relative block aspect-square sm:aspect-[4/3] overflow-hidden rounded-box bg-base-200"
                    x-show="category === '' || category === '{{ $photo->category }}'"
                    @click.prevent="open($el)"
                >
                    @if($photo->isVideo() && ! $photo->thumb_path)
                        <video src="{{ $photo->url() }}#t=0.5" preload="metadata" muted playsinline class="w-full h-full object-cover"></video>
                    @else
                        <img
                            src="{{ $photo->thumbUrl() }}"
                            alt="{{ $photo->localizedCaption() ?: config('hotel.name') }}"
                            loading="{{ $loop->index < 4 ? 'eager' : 'lazy' }}"
                            decoding="async"
                            class="w-full h-full object-cover"
                        >
                    @endif
                    @if($photo->isVideo())
                        <span class="absolute inset-0 flex items-center justify-center pointer-events-none">
                            <span class="rounded-full bg-neutral/70 text-neutral-content p-3">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-6 h-6" aria-hidden="true"><path fill-rule="evenodd" d="M4.5 5.653c0-1.427 1.529-2.33 2.779-1.643l11.54 6.347c1.295.712 1.295 2.573 0 3.286L7.28 19.99c-1.25.687-2.779-.217-2.779-1.643V5.653Z" clip-rule="evenodd" /></svg>
                            </span>
                            <span class="sr-only">{{ __('Vidéo') }}</span>
                        </span>
                    @endif
                    @if($photo->localizedCaption())
                        <span class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-neutral/80 to-transparent text-neutral-content text-sm px-3 pt-6 pb-2">{{ $photo->localizedCaption() }}</span>
                    @endif
                </a>
            @endforeach
        </div>

        {{-- Full screen at every size; <dialog> handles Escape and focus by itself --}}
        <dialog x-ref="viewer" class="modal" aria-label="{{ __('Photo agrandie') }}" @close="closed()" @keydown.arrow-left="step(-1)" @keydown.arrow-right="step(1)">
            <div class="modal-box flex flex-col w-screen max-w-none h-dvh max-h-none rounded-none p-0 bg-neutral text-neutral-content">
                <div class="flex items-center justify-between gap-2 px-3 py-2 pt-[max(0.5rem,env(safe-area-inset-top))]">
                    <span class="text-sm tabular-nums" x-text="`${index + 1} / ${total}`"></span>
                    <div class="flex items-center gap-1">
                        <span class="text-xs" x-show="copied" x-cloak role="status">{{ __('Lien copié') }}</span>
                        <button type="button" class="btn btn-ghost btn-circle" @click="share()" aria-label="{{ __('Partager la photo') }}">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="w-6 h-6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M7.217 10.907a2.25 2.25 0 100 2.186m0-2.186c.18.324.283.696.283 1.093s-.103.77-.283 1.093m0-2.186l9.566-5.314m-9.566 7.5l9.566 5.314m0 0a2.25 2.25 0 103.935 2.186 2.25 2.25 0 00-3.935-2.186zm0-12.814a2.25 2.25 0 103.933-2.185 2.25 2.25 0 00-3.933 2.185z" /></svg>
                        </button>
                        <button type="button" class="btn btn-ghost btn-circle" @click="close()" aria-label="{{ __('Fermer') }}">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-6 h-6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                        </button>
                    </div>
                </div>

                <div class="relative flex-1 min-h-0 flex items-center justify-center touch-pinch-zoom select-none" @touchstart.passive="touchStart($event)" @touchend.passive="touchEnd($event)">
                    <template x-if="!photo.video">
                        <img :src="photo.src || null" :alt="photo.caption" draggable="false" class="max-w-full max-h-full object-contain">
                    </template>
                    <template x-if="photo.video">
                        <video x-init="$el.muted = true" :src="photo.src" :poster="photo.poster || null" controls muted autoplay playsinline class="max-w-full max-h-full"></video>
                    </template>
                    <button type="button" class="btn btn-circle absolute left-2 top-1/2 -translate-y-1/2 opacity-80 hidden sm:inline-flex" @click="step(-1)" aria-label="{{ __('Précédente') }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-5 h-5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" /></svg>
                    </button>
                    <button type="button" class="btn btn-circle absolute right-2 top-1/2 -translate-y-1/2 opacity-80 hidden sm:inline-flex" @click="step(1)" aria-label="{{ __('Suivante') }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-5 h-5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" /></svg>
                    </button>
                </div>

                <div class="px-3 pt-2 pb-[max(0.75rem,env(safe-area-inset-bottom))] space-y-2">
                    <p class="text-center text-sm min-h-5" x-text="photo.caption"></p>
                    <div class="flex justify-center gap-2">
                        <a href="{{ route('units.index') }}" class="btn btn-accent flex-1 max-w-56">{{ __('Réserver') }}</a>
                        <a href="https://wa.me/{{ config('hotel.whatsapp') }}" target="_blank" rel="noopener" class="btn flex-1 max-w-56">WhatsApp</a>
                    </div>
                </div>
            </div>
        </dialog>

        {{-- Booking stays within thumb reach on phones --}}
        <div class="sm:hidden sticky bottom-0 z-20 -mx-3 mt-4 px-3 pt-2 pb-[max(0.5rem,env(safe-area-inset-bottom))] bg-base-100/95 backdrop-blur border-t border-base-300 flex gap-2">
            <a href="{{ route('units.index') }}" class="btn btn-accent flex-1">{{ __('Réserver') }}</a>
            <a href="https://wa.me/{{ config('hotel.whatsapp') }}" target="_blank" rel="noopener" class="btn btn-outline flex-1">WhatsApp</a>
        </div>
    </section>
</x-public-layout>
