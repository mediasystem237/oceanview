<x-public-layout :title="__('Gérer ma réservation')" :description="__('Retrouvez votre réservation Ocean View Kribi avec votre référence et votre email.')">
    <section class="max-w-md mx-auto px-6 py-16">
        <div class="text-center mb-8 fade-up">
            <div class="mx-auto w-14 h-14 rounded-full bg-primary/10 text-primary flex items-center justify-center mb-4">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="w-7 h-7" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 6v.75m0 3v.75m0 3v.75m0 3V18m-9-5.25h5.25M7.5 15h3M3.375 5.25c-.621 0-1.125.504-1.125 1.125v3.026a2.999 2.999 0 010 5.198v3.026c0 .621.504 1.125 1.125 1.125h17.25c.621 0 1.125-.504 1.125-1.125v-3.026a2.999 2.999 0 010-5.198V6.375c0-.621-.504-1.125-1.125-1.125H3.375z" /></svg>
            </div>
            <h1 class="text-2xl font-bold">{{ __('Gérer ma réservation') }}</h1>
            <p class="text-base-content/70 mt-2">{{ __('Indiquez la référence reçue par email (ex. OV-2610-0012) et l\'adresse email utilisée.') }}</p>
        </div>

        <form method="POST" action="{{ route('guest.lookup.submit') }}" class="rounded-2xl ring-1 ring-base-300 bg-base-100 shadow-sm p-6 space-y-2">
            @csrf
            <fieldset class="fieldset">
                <x-input-label for="reference" :value="__('Référence')" />
                <x-text-input id="reference" name="reference" type="text" :value="old('reference')" required autocomplete="off" class="uppercase font-mono" placeholder="OV-0000-0000" />
                <x-input-error :messages="$errors->get('reference')" />
            </fieldset>
            <fieldset class="fieldset">
                <x-input-label for="email" :value="__('Email')" />
                <x-text-input id="email" name="email" type="email" :value="old('email')" required autocomplete="email" />
                <x-input-error :messages="$errors->get('email')" />
            </fieldset>
            <button type="submit" class="btn btn-primary w-full rounded-full mt-2">{{ __('Retrouver ma réservation') }}</button>
        </form>

        <p class="text-center text-sm text-base-content/60 mt-6">
            {{ __('Référence perdue ?') }}
            <a href="https://wa.me/{{ config('hotel.whatsapp') }}" target="_blank" rel="noopener" class="link">{{ __('Écrivez-nous sur WhatsApp') }}</a>
        </p>
    </section>
</x-public-layout>
