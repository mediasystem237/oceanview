<x-guest-layout>
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-2">
        @csrf

        <fieldset class="fieldset">
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" />
        </fieldset>

        <fieldset class="fieldset">
            <x-input-label for="password" :value="__('Mot de passe')" />
            <x-text-input id="password" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" />
        </fieldset>

        <label class="label gap-2">
            <input id="remember_me" type="checkbox" name="remember" class="checkbox checkbox-sm">
            Se souvenir de moi
        </label>

        <div class="flex items-center justify-between mt-4">
            @if (Route::has('password.request'))
                <a class="link link-hover text-sm" href="{{ route('password.request') }}">
                    Mot de passe oublié ?
                </a>
            @endif

            <x-primary-button>
                Connexion
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
