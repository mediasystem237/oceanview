@props(['leisure' => []])

@php
    $locale = app()->getLocale();
    $labels = collect(config('amenities.leisure'))
        ->only($leisure)
        ->map(fn ($label) => $label[$locale] ?? $label['fr']);
@endphp

@if($labels->isNotEmpty())
    <section {{ $attributes }}>
        <h2 class="text-2xl font-semibold">{{ __('Loisirs') }}</h2>
        <p class="text-base-content/70 mt-1 mb-6">{{ __('Sans supplément pour les clients hébergés chez nous.') }}</p>
        <ul class="flex flex-wrap gap-3">
            @foreach($labels as $key => $label)
                <li class="flex items-center gap-2 rounded-box bg-primary/10 text-primary font-medium px-4 py-2 text-sm"><x-amenity-icon :name="$key" />{{ $label }}</li>
            @endforeach
        </ul>
    </section>
@endif
