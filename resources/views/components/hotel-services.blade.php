@props(['services' => []])

@php
    $locale = app()->getLocale();
    $labels = collect(config('amenities.services'))
        ->only($services)
        ->map(fn ($label) => $label[$locale] ?? $label['fr']);
@endphp

@if($labels->isNotEmpty())
    <ul {{ $attributes->merge(['class' => 'grid grid-cols-2 sm:grid-cols-3 gap-3']) }}>
        @foreach($labels as $key => $label)
            <li class="flex items-center gap-2 rounded-box border border-base-300 bg-base-100 px-3 py-2 text-sm">
                <x-amenity-icon :name="$key" class="w-5 h-5 shrink-0 text-accent" />
                {{ $label }}
            </li>
        @endforeach
    </ul>
@endif
