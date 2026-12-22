@props(['name'])

{{-- Falls back to a check mark for a key without its own icon --}}
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" {{ $attributes->merge(['class' => 'w-5 h-5 shrink-0']) }} aria-hidden="true">{!! config('amenity_icons')[$name] ?? '<path d="M4.5 12.75l6 6 9-13.5" />' !!}</svg>
