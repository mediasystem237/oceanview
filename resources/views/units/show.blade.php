<x-public-layout
    :title="$unit->name"
    :description="strip_tags($unit->description) ?: null"
    :image="$unit->photos->first() ? asset('storage/'.$unit->photos->first()->path) : null"
>
    <section class="max-w-5xl mx-auto px-6 py-12">
        <div class="breadcrumbs text-sm mb-4">
            <ul>
                <li><a href="{{ route('units.index') }}">{{ __('Hébergements') }}</a></li>
                <li>{{ $unit->name }}</li>
            </ul>
        </div>

        @if($unit->photos->isNotEmpty())
            <div class="carousel w-full rounded-box mb-8 aspect-video">
                @foreach($unit->photos as $photo)
                    <div id="photo-{{ $photo->id }}" class="carousel-item w-full">
                        <img src="{{ asset('storage/'.$photo->path) }}" alt="{{ $unit->name }}" class="w-full object-cover">
                    </div>
                @endforeach
            </div>

            @if($unit->photos->count() > 1)
                <div class="flex justify-center gap-2 mb-10 -mt-4 flex-wrap">
                    @foreach($unit->photos as $photo)
                        <a href="#photo-{{ $photo->id }}" class="btn btn-xs btn-circle btn-outline">{{ $loop->iteration }}</a>
                    @endforeach
                </div>
            @endif
        @else
            <img src="{{ asset('images/gallery/gallery-02.jpg') }}" alt="{{ $unit->name }}" class="w-full aspect-video object-cover rounded-box mb-10">
        @endif

        <div class="grid lg:grid-cols-3 gap-10">
            <div class="lg:col-span-2">
                <div class="flex items-start justify-between gap-4 mb-4">
                    <h1 class="text-3xl font-bold">{{ $unit->name }}</h1>
                    <span class="badge badge-secondary">{{ $unit->typeLabel() }}</span>
                </div>

                <p class="text-base-content/70 mb-6">{{ __(':count personne(s) maximum', ['count' => $unit->capacity]) }}</p>

                @if($unit->description)
                    <div class="prose max-w-none">
                        {!! $unit->description !!}
                    </div>
                @endif

                @if($amenityGroups = $unit->groupedAmenities())
                    <h2 class="text-xl font-semibold mt-10 mb-4">{{ __('Équipements') }}</h2>
                    <div class="grid sm:grid-cols-2 gap-6">
                        @foreach($amenityGroups as $group)
                            <div>
                                <h3 class="text-sm font-semibold uppercase tracking-wider text-base-content/60 mb-2">{{ $group['label'] }}</h3>
                                <ul class="space-y-1.5">
                                    @foreach($group['items'] as $item)
                                        <li class="flex items-center gap-2">
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4 text-success shrink-0" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" /></svg>
                                            {{ $item }}
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endforeach
                    </div>
                @endif

                @if($services = config('hotel.services'))
                    <h2 class="text-xl font-semibold mt-10 mb-4">{{ __('Services de la résidence') }}</h2>
                    <x-hotel-services :services="$services" />
                @endif

                @if(config('hotel.cancellation_policy') || config('hotel.house_rules'))
                    <h2 class="text-xl font-semibold mt-10 mb-4">{{ __('Bon à savoir') }}</h2>
                    <x-booking-policies />
                @endif
            </div>

            <div>
                <div class="card bg-base-100 border border-base-300 sticky top-6">
                    <div class="card-body">
                        @if($unit->price_per_night)
                            <p class="text-2xl font-bold text-primary">
                                {{ number_format($unit->price_per_night, 0, ',', ' ') }} FCFA
                                <span class="text-sm font-normal text-base-content/70">/ {{ __('nuit') }}</span>
                            </p>
                        @endif
                        <a href="{{ route('booking-requests.create', $unit) }}" class="btn btn-accent w-full mt-2">{{ __('Demander à réserver') }}</a>
                        <a href="https://wa.me/{{ config('hotel.whatsapp') }}" target="_blank" rel="noopener" class="btn btn-outline w-full mt-2">
                            {{ __('Une question ? WhatsApp') }}
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>
</x-public-layout>
