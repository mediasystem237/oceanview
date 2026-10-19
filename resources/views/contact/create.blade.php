<x-public-layout :title="__('Contact')" :description="__('Contactez Ocean View Kribi par email, téléphone ou WhatsApp.')">
    <section class="max-w-5xl mx-auto px-6 py-12 grid lg:grid-cols-2 gap-10">
        <div>
            <h1 class="text-3xl font-bold mb-6">Contact</h1>

            <ul class="space-y-4 mb-8">
                <li class="flex items-start gap-3">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="w-6 h-6 text-primary shrink-0"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" /></svg>
                    <span>{{ config('hotel.address') }}</span>
                </li>
                <li class="flex items-start gap-3">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="w-6 h-6 text-primary shrink-0"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h1.5a2.25 2.25 0 002.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106a1.125 1.125 0 00-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 01-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97a1.125 1.125 0 00.417-1.173L6.963 3.102a1.125 1.125 0 00-1.091-.852H4.5A2.25 2.25 0 002.25 4.5v2.25z" /></svg>
                    <span>{{ config('hotel.phone_display') }}</span>
                </li>
                <li class="flex items-start gap-3">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="w-6 h-6 text-primary shrink-0"><path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75" /></svg>
                    <span>{{ config('hotel.email') }}</span>
                </li>
            </ul>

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
