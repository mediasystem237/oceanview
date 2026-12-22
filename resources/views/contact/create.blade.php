<x-public-layout :title="__('Contact')" :description="__('Contactez Ocean View Kribi par email, téléphone ou WhatsApp.')">
    <section class="max-w-5xl mx-auto px-6 py-12 grid lg:grid-cols-2 gap-10">
        <div>
            <h1 class="text-3xl font-bold mb-6">Contact</h1>

            <x-contact-details class="space-y-4 mb-8" />

            <a href="https://wa.me/{{ config('hotel.whatsapp') }}" target="_blank" rel="noopener" class="btn btn-accent">{{ __('Discuter sur WhatsApp') }}</a>
        </div>

        <div class="card bg-base-100 border border-base-300">
            <div class="card-body">
                @if (session('status'))
                    <div class="alert alert-success mb-4">
                        <span>{{ session('status') }}</span>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-error mb-4">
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

                    <fieldset class="fieldset">
                        <x-input-label for="name" :value="__('Nom')" />
                        <x-text-input id="name" type="text" name="name" :value="old('name')" required />
                    </fieldset>

                    <fieldset class="fieldset">
                        <x-input-label for="email" value="Email" />
                        <x-text-input id="email" type="email" name="email" :value="old('email')" required />
                    </fieldset>

                    <fieldset class="fieldset">
                        <x-input-label for="message" value="Message" />
                        <textarea id="message" name="message" class="textarea w-full" rows="5" required>{{ old('message') }}</textarea>
                    </fieldset>

                    <button type="submit" class="btn btn-primary w-full mt-2">{{ __('Envoyer') }}</button>
                    <p class="text-xs text-base-content/60 text-center">{{ __('Vos données servent uniquement à vous répondre.') }} <a href="{{ route('legal') }}" class="link">{{ __('Confidentialité') }}</a></p>
                </form>
            </div>
        </div>
    </section>
</x-public-layout>
