<x-public-layout :title="__('Nos hébergements')" :description="__('Appartements et chambres meublés à Ocean View Kribi, résidence hôtelière avec restaurant, bar et piscine.')">
    <section class="max-w-7xl mx-auto px-6 py-12">
        <h1 class="text-3xl font-bold mb-2">{{ __('Nos hébergements') }}</h1>
        <p class="text-base-content/70 mb-10 max-w-2xl">{{ __('Appartements (salon, kitchenette, chambre) et chambres avec lit double, équipés pour un séjour confortable à Kribi.') }}</p>

        @if($units->isEmpty())
            <div class="alert">
                <span>{{ __('Les hébergements seront bientôt disponibles en ligne. Contactez-nous directement sur WhatsApp en attendant.') }}</span>
            </div>
        @else
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($units as $unit)
                    <x-unit-card :unit="$unit" />
                @endforeach
            </div>
        @endif
    </section>
</x-public-layout>
