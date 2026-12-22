@props(['partners'])

@if($partners->isNotEmpty())
    <section {{ $attributes }}>
        <h2 class="text-2xl font-semibold mb-6 text-center">{{ __('Nos partenaires') }}</h2>
        <ul class="flex flex-wrap justify-center gap-4">
            @foreach($partners as $partner)
                <li class="w-36 sm:w-44">
                    <{{ $partner->url ? 'a' : 'div' }}
                        @if($partner->url) href="{{ $partner->url }}" target="_blank" rel="noopener" @endif
                        class="flex h-24 items-center justify-center rounded-box border border-base-300 bg-base-100 p-4 text-center"
                    >
                        @if($partner->logoUrl())
                            <img src="{{ $partner->logoUrl() }}" alt="{{ $partner->name }}" loading="lazy" decoding="async" class="max-h-full max-w-full object-contain mix-blend-multiply">
                        @else
                            <span class="font-semibold text-base-content/80">{{ $partner->name }}</span>
                        @endif
                    </{{ $partner->url ? 'a' : 'div' }}>
                </li>
            @endforeach
        </ul>
    </section>
@endif
