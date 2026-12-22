@php
    $phone = config('hotel.phone_display');
    $coordinates = config('hotel.coordinates');

    // The four ways to reach the hotel, as large tap targets for phones.
    $actions = array_filter([
        ['label' => 'WhatsApp', 'value' => __('Réponse la plus rapide'), 'url' => 'https://wa.me/'.config('hotel.whatsapp'), 'blank' => true,
            'icon' => 'M8.625 12a.375.375 0 11-.75 0 .375.375 0 01.75 0zm4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zM21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 01-2.555-.337A5.972 5.972 0 015.41 20.97a5.969 5.969 0 01-.474-.065 4.48 4.48 0 00.978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25z'],
        $phone ? ['label' => __('Appeler'), 'value' => $phone, 'url' => 'tel:'.preg_replace('/[^+\d]/', '', $phone), 'blank' => false,
            'icon' => 'M2.25 6.75c0 8.284 6.716 15 15 15h1.5a2.25 2.25 0 002.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106a1.125 1.125 0 00-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 01-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97a1.125 1.125 0 00.417-1.173L6.963 3.102a1.125 1.125 0 00-1.091-.852H4.5A2.25 2.25 0 002.25 4.5v2.25z'] : null,
        config('hotel.email') ? ['label' => 'Email', 'value' => config('hotel.email'), 'url' => 'mailto:'.config('hotel.email'), 'blank' => false,
            'icon' => 'M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75'] : null,
        $coordinates ? ['label' => __('Itinéraire'), 'value' => __('Ouvrir dans Google Maps'), 'url' => 'https://www.google.com/maps/dir/?api=1&destination='.urlencode($coordinates), 'blank' => true,
            'icon' => 'M9 6.75V15m6-6v8.25m.503 3.498l4.875-2.437c.381-.19.622-.58.622-1.006V4.82c0-.836-.88-1.38-1.628-1.006l-3.869 1.934c-.317.159-.69.159-1.006 0L9.503 3.252a1.125 1.125 0 00-1.006 0L3.622 5.689C3.24 5.88 3 6.27 3 6.695V19.18c0 .836.88 1.38 1.628 1.006l3.869-1.934c.317-.159.69-.159 1.006 0l4.994 2.497c.317.158.69.158 1.006 0z'] : null,
    ]);
@endphp

<x-public-layout :title="__('Contact')" :description="__('Contactez Ocean View Kribi par email, téléphone ou WhatsApp.')">
    <section class="max-w-6xl mx-auto px-4 sm:px-6 py-10 sm:py-12">
        <h1 class="text-3xl sm:text-4xl font-bold mb-2">{{ __('Contactez-nous') }}</h1>
        <p class="text-base-content/70 mb-8">{{ __('Une question sur un hébergement, des dates ou un groupe ? Écrivez-nous ou appelez-nous.') }}</p>

        <ul class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mb-10">
            @foreach($actions as $action)
                <li>
                    <a href="{{ $action['url'] }}" @if($action['blank']) target="_blank" rel="noopener" @endif class="card card-sm h-full bg-base-100 border border-base-300 hover:border-primary hover:shadow-md transition">
                        <span class="card-body items-center text-center">
                            <span class="flex w-12 h-12 items-center justify-center rounded-full bg-primary/10 text-primary">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="w-6 h-6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $action['icon'] }}" /></svg>
                            </span>
                            <span class="font-semibold">{{ $action['label'] }}</span>
                            <span class="text-xs text-base-content/60 break-all">{{ $action['value'] }}</span>
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>

        <div class="grid lg:grid-cols-2 gap-6 items-start">
            <div class="card bg-base-100 border border-base-300">
                <div class="card-body">
                    <h2 class="card-title text-base">{{ __('Envoyer un message') }}</h2>

                    @if (session('status'))
                        <div role="alert" class="alert alert-success">
                            <span>{{ session('status') }}</span>
                        </div>
                    @endif

                    @if ($errors->any())
                        <div role="alert" class="alert alert-error">
                            <ul class="list-disc list-inside text-sm">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('contact.store') }}" class="space-y-2">
                        @csrf
                        <div class="hidden" aria-hidden="true">
                            <label for="website">{{ __('Laisser vide') }}</label>
                            <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
                        </div>

                        <div class="grid sm:grid-cols-2 gap-x-4">
                            <fieldset class="fieldset">
                                <x-input-label for="name" :value="__('Nom')" />
                                <x-text-input id="name" type="text" name="name" autocomplete="name" :value="old('name')" required />
                            </fieldset>
                            <fieldset class="fieldset">
                                <x-input-label for="email" value="Email" />
                                <x-text-input id="email" type="email" name="email" autocomplete="email" :value="old('email')" required />
                            </fieldset>
                        </div>

                        <fieldset class="fieldset">
                            <x-input-label for="message" value="Message" />
                            <textarea id="message" name="message" class="textarea w-full" rows="6" required>{{ old('message') }}</textarea>
                        </fieldset>

                        <button type="submit" class="btn btn-primary w-full mt-2">{{ __('Envoyer') }}</button>
                        <p class="text-xs text-base-content/60 text-center">{{ __('Vos données servent uniquement à vous répondre.') }} <a href="{{ route('legal') }}" class="link">{{ __('Confidentialité') }}</a></p>
                    </form>
                </div>
            </div>

            <div class="space-y-4">
                <x-location-card :title="__('Nous trouver')" />
                @if(config('hotel.phone_secondary'))
                    <p class="text-sm text-base-content/70">{{ __('Second numéro') }} : <a class="link" href="tel:{{ preg_replace('/[^+\d]/', '', config('hotel.phone_secondary')) }}">{{ config('hotel.phone_secondary') }}</a></p>
                @endif
            </div>
        </div>
    </section>
</x-public-layout>
