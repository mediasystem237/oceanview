@props(['unit', 'quote' => null, 'query' => [], 'reason' => null])

@php
    $money = fn ($value) => number_format((float) $value, 0, ',', ' ').' FCFA';
    $photo = $unit->photos->first();
    $reasons = [
        'capacity' => __('Trop petit pour votre groupe'),
        'booked' => __('Complet à ces dates'),
        'min_nights' => __('Séjour minimum : :count nuit(s)', ['count' => $quote['min_nights'] ?? $unit->min_nights]),
    ];
@endphp

<a href="{{ route('units.show', [$unit] + $query) }}"
   {{ $attributes->merge(['class' => 'group card bg-base-100 rounded-2xl ring-1 ring-base-300/70 shadow-sm hover:shadow-xl hover:-translate-y-0.5 transition duration-300 overflow-hidden'.($reason ? ' opacity-75' : '')]) }}>
    <figure class="relative aspect-[4/3] overflow-hidden">
        <img src="{{ $photo ? asset('storage/'.($photo->thumb_path ?? $photo->path)) : asset('images/gallery/gallery-02.jpg') }}"
             alt="{{ $unit->name }}" loading="lazy"
             class="w-full h-full object-cover transition duration-700 group-hover:scale-105 {{ $reason ? 'grayscale-[40%]' : '' }}">
        <span class="badge badge-sm absolute top-3 left-3 bg-base-100/90 border-0 shadow-sm">{{ $unit->typeLabel() }}</span>
        @if($reason)
            <span class="badge badge-sm absolute top-3 right-3 bg-neutral/80 text-neutral-content border-0">{{ $reasons[$reason] }}</span>
        @elseif($quote && $quote['discount'] > 0)
            <span class="badge badge-sm badge-success absolute top-3 right-3 border-0">{{ __('Remise long séjour') }}</span>
        @endif
    </figure>
    <div class="card-body gap-1 p-5">
        <h3 class="card-title text-base">{{ $unit->name }}</h3>
        <p class="text-sm text-base-content/70">{{ __(':count personne(s) max', ['count' => $unit->capacity]) }}</p>

        @if($highlights = $unit->highlights())
            <div class="flex flex-wrap gap-1 mt-1">
                @foreach($highlights as $highlight)
                    <span class="badge badge-ghost badge-sm">{{ $highlight }}</span>
                @endforeach
            </div>
        @endif

        <div class="mt-3 flex items-end justify-between gap-2">
            @if($quote && ! $reason && $quote['total'] !== null)
                <div>
                    <p class="text-lg font-semibold text-primary leading-tight">{{ $money($quote['total']) }}</p>
                    <p class="text-xs text-base-content/60">{{ __('pour :count nuit(s)', ['count' => $quote['night_count']]) }}</p>
                </div>
            @elseif($unit->price_per_night)
                <p class="font-semibold text-primary">
                    <span class="text-xs font-normal text-base-content/60">{{ __('à partir de') }}</span>
                    {{ $money($unit->price_per_night) }} <span class="font-normal text-sm text-base-content/70">/ {{ __('nuit') }}</span>
                </p>
            @else
                <span></span>
            @endif
            <span class="btn btn-sm {{ $reason ? 'btn-ghost' : 'btn-primary' }} rounded-full">{{ $reason ? __('Voir les dates') : __('Voir') }}</span>
        </div>
    </div>
</a>
