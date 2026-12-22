{{-- Where the hotel is: map, address and one-tap directions --}}
@props(['map' => true, 'title' => null])

@php
    $coordinates = config('hotel.coordinates');
    $directions = $coordinates ? 'https://www.google.com/maps/dir/?api=1&destination='.urlencode($coordinates) : config('hotel.map_url');
@endphp

<div {{ $attributes->merge(['class' => 'card bg-base-100 border border-base-300 overflow-hidden']) }}>
    @if($map && config('hotel.google_maps_embed_url'))
        {{-- The map cannot be dragged, so the name stays exactly on the point; a tap opens Google Maps --}}
        <div class="relative h-64 sm:h-80 overflow-hidden border-b border-base-300">
            <iframe src="{{ config('hotel.google_maps_embed_url') }}" title="{{ __('Carte de situation') }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" tabindex="-1" class="w-full h-full pointer-events-none"></iframe>
            {{-- Our own pin, tip on the centre of the map (the hotel): it covers Google's and carries the name --}}
            <span class="pointer-events-none absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-full flex flex-col items-center">
                <span class="badge badge-primary badge-lg whitespace-nowrap font-semibold shadow-lg">{{ config('hotel.name') }}</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 32" class="w-9 h-12 -mt-0.5 drop-shadow-md text-primary" aria-hidden="true"><path fill="currentColor" stroke="white" stroke-width="1.5" d="M12 1C5.9 1 1 5.800 1 11.800 1 19.600 12 31.500 12 31.500S23 19.600 23 11.800C23 5.800 18.100 1 12 1Z"/><circle cx="12" cy="11.800" r="4.200" fill="white"/></svg>
            </span>
            <a href="{{ config('hotel.map_url') ?: $directions }}" target="_blank" rel="noopener" class="absolute inset-0" aria-label="{{ __('Voir sur Google Maps') }} : {{ config('hotel.name') }}"></a>
        </div>
    @endif
    <div class="card-body gap-3">
        @if($title)<h2 class="card-title text-base">{{ $title }}</h2>@endif
        <p class="flex items-start gap-2 text-sm">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="w-5 h-5 shrink-0 text-primary" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" /></svg>
            <span>{{ config('hotel.address') }}</span>
        </p>
        <div class="flex flex-wrap gap-2">
            @if($directions)
                <a href="{{ $directions }}" target="_blank" rel="noopener" class="btn btn-primary btn-sm">{{ __('Itinéraire') }}</a>
            @endif
            @if(config('hotel.map_url'))
                <a href="{{ config('hotel.map_url') }}" target="_blank" rel="noopener" class="btn btn-outline btn-sm">{{ __('Voir sur Google Maps') }}</a>
            @endif
        </div>
    </div>
</div>
