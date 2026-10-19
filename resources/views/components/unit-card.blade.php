@props(['unit'])

<a href="{{ route('units.show', $unit) }}" class="card bg-base-100 border border-base-300 hover:shadow-lg transition-shadow">
    <figure class="aspect-[4/3] overflow-hidden">
        @if($unit->photos->isNotEmpty())
            <img src="{{ asset('storage/'.$unit->photos->first()->path) }}" alt="{{ $unit->name }}" class="w-full h-full object-cover">
        @else
            <img src="{{ asset('images/gallery/gallery-02.jpg') }}" alt="{{ $unit->name }}" class="w-full h-full object-cover">
        @endif
    </figure>
    <div class="card-body">
        <div class="flex items-start justify-between gap-2">
            <h3 class="card-title text-base">{{ $unit->name }}</h3>
            <span class="badge badge-secondary badge-sm shrink-0">
                {{ $unit->typeLabel() }}
            </span>
        </div>
        <p class="text-sm text-base-content/70">{{ __(':count personne(s) max', ['count' => $unit->capacity]) }}</p>
        @if($highlights = $unit->highlights())
            <div class="flex flex-wrap gap-1 mt-1">
                @foreach($highlights as $highlight)
                    <span class="badge badge-ghost badge-sm">{{ $highlight }}</span>
                @endforeach
            </div>
        @endif
        @if($unit->price_per_night)
            <p class="font-semibold text-primary mt-1">{{ number_format($unit->price_per_night, 0, ',', ' ') }} FCFA <span class="font-normal text-sm text-base-content/70">/ {{ __('nuit') }}</span></p>
        @endif
    </div>
</a>
