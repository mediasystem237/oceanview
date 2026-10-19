<x-public-layout :title="__('Mentions légales et confidentialité')" :description="__('Mentions légales et politique de confidentialité du site Ocean View Kribi.')">
    <section class="max-w-3xl mx-auto px-6 py-12">
        <h1 class="text-3xl font-bold mb-8">{{ __('Mentions légales et confidentialité') }}</h1>

        <div class="prose max-w-none">
            @include(app()->getLocale() === 'en' ? 'legal.partials.en' : 'legal.partials.fr', [
                'hotel' => config('hotel'),
                'legal' => config('legal'),
                'updated' => config('legal.updated_at'),
            ])
        </div>
    </section>
</x-public-layout>
