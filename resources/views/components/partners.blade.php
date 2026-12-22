{{-- Full-width band above the footer, always on two lines (swipeable on small screens) --}}
@props(['partners'])

@if($partners->isNotEmpty())
    <section {{ $attributes->merge(['class' => 'w-full bg-base-200 border-t border-base-300 pt-8 pb-6']) }}>
        <h2 class="text-xl font-semibold mb-4 text-center">{{ __('Nos partenaires') }}</h2>
        <ul class="grid grid-rows-2 grid-flow-col auto-cols-[8.5rem] lg:auto-cols-fr gap-2 sm:gap-3 overflow-x-auto px-3 sm:px-6 pb-2">
            @foreach($partners as $partner)
                <li>
                    <{{ $partner->url ? 'a' : 'div' }}
                        @if($partner->url) href="{{ $partner->url }}" target="_blank" rel="noopener" @endif
                        class="flex h-20 items-center justify-center rounded-box border border-base-300 bg-base-100 p-3 text-center"
                    >
                        @if($partner->logoUrl())
                            <img src="{{ $partner->logoUrl() }}" alt="{{ $partner->name }}" loading="lazy" decoding="async" class="max-h-full max-w-full object-contain mix-blend-multiply">
                        @else
                            <span class="text-sm font-semibold text-base-content/80">{{ $partner->name }}</span>
                        @endif
                    </{{ $partner->url ? 'a' : 'div' }}>
                </li>
            @endforeach
        </ul>
    </section>
@endif
