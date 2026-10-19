<x-guest-layout>
    <p class="mb-4 text-sm text-base-content/70">
        Mot de passe oublié ? Indiquez votre email, nous vous enverrons un lien de réinitialisation.
    </p>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <fieldset class="fieldset">
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autofocus />
            <x-input-error :messages="$errors->get('email')" />
        </fieldset>

        <div class="flex items-center justify-end mt-4">
            <x-primary-button>
                Envoyer le lien
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
