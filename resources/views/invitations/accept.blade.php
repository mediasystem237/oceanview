<x-guest-layout>
    <h2 class="text-lg font-medium mb-1">Activer votre compte</h2>
    <p class="text-sm text-base-content/70 mb-6">
        Bonjour {{ $user->name }}, choisissez un mot de passe pour accéder à l'administration {{ config('hotel.name') }}.
    </p>

    <form method="POST" action="{{ route('invitations.store', $token) }}" class="space-y-2">
        @csrf

        <fieldset class="fieldset">
            <x-input-label for="password" value="Mot de passe" />
            <x-text-input id="password" type="password" name="password" required autocomplete="new-password" autofocus />
            <x-input-error :messages="$errors->get('password')" />
        </fieldset>

        <fieldset class="fieldset">
            <x-input-label for="password_confirmation" value="Confirmer le mot de passe" />
            <x-text-input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" />
        </fieldset>

        <x-primary-button class="w-full mt-2">Activer mon compte</x-primary-button>
    </form>
</x-guest-layout>
