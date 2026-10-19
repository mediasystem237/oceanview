<x-guest-layout>
    <form method="POST" action="{{ route('password.store') }}" class="space-y-2">
        @csrf

        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <fieldset class="fieldset">
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" type="email" name="email" :value="old('email', $request->email)" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" />
        </fieldset>

        <fieldset class="fieldset">
            <x-input-label for="password" :value="__('Nouveau mot de passe')" />
            <x-text-input id="password" type="password" name="password" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" />
        </fieldset>

        <fieldset class="fieldset">
            <x-input-label for="password_confirmation" :value="__('Confirmer le mot de passe')" />
            <x-text-input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" />
        </fieldset>

        <div class="flex items-center justify-end mt-4">
            <x-primary-button>
                Réinitialiser le mot de passe
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
