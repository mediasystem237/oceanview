<x-public-layout :title="__('Galerie')" :description="__('Photos de la résidence Ocean View Kribi : piscine, jardin, appartements et chambres.')">
    <section class="max-w-7xl mx-auto px-6 py-12">
        <h1 class="text-3xl font-bold mb-2">{{ __('Galerie') }}</h1>
        <p class="text-base-content/70 mb-10">{{ __('Un aperçu de la piscine, du jardin et des hébergements.') }}</p>

        <div class="columns-2 sm:columns-3 lg:columns-4 gap-4 space-y-4">
            @for ($i = 1; $i <= 43; $i++)
                @continue(in_array($i, config('hotel.gallery_excluded', []), true))
                <img
                    src="{{ \App\Support\Gallery::thumb($i) }}"
                    alt="Ocean View Kribi"
                    loading="lazy"
                    decoding="async"
                    class="w-full rounded-box break-inside-avoid bg-base-200"
                >
            @endfor
        </div>
    </section>
</x-public-layout>
