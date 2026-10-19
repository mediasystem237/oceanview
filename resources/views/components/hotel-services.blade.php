@props(['services' => []])

@php
    $locale = app()->getLocale();
    $labels = collect(config('amenities.services'))
        ->only($services)
        ->map(fn ($label) => $label[$locale] ?? $label['fr']);
@endphp

@if($labels->isNotEmpty())
    <ul {{ $attributes->merge(['class' => 'grid grid-cols-2 sm:grid-cols-3 gap-3']) }}>
        @foreach($labels as $label)
            <li class="flex items-center gap-2 rounded-box border border-base-300 bg-base-100 px-3 py-2 text-sm">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4 text-accent shrink-0" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" /></svg>
                {{ $label }}
            </li>
        @endforeach
    </ul>
@endif
