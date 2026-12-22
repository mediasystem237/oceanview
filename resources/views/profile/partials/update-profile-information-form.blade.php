<section>
    <header>
        <h2 class="text-lg font-medium">Informations du profil</h2>
        <p class="mt-1 text-sm text-base-content/70">Nom et adresse email de votre compte.</p>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" class="mt-6 space-y-2">
        @csrf
        @method('patch')

        <fieldset class="fieldset">
            <x-input-label for="name" :value="__('Nom')" />
            <x-text-input id="name" name="name" type="text" :value="old('name', $user->name)" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" />
        </fieldset>

        <fieldset class="fieldset">
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" name="email" type="email" :value="old('email', $user->email)" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" />

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <p class="label">
                    Votre adresse email n'est pas vérifiée.
                    <button form="send-verification" class="link">Renvoyer l'email de vérification.</button>
                </p>

                @if (session('status') === 'verification-link-sent')
                    <p class="label text-success">Un nouveau lien de vérification a été envoyé.</p>
                @endif
            @endif
        </fieldset>

        <fieldset class="fieldset">
            <x-input-label for="current_password" value="Mot de passe actuel" />
            <x-text-input id="current_password" name="current_password" type="password" autocomplete="current-password" />
            <p class="label">Nécessaire seulement si vous changez l'adresse email.</p>
            <x-input-error :messages="$errors->get('current_password')" />
        </fieldset>

        <div class="flex items-center gap-4">
            <x-primary-button>Enregistrer</x-primary-button>

            @if (session('status') === 'profile-updated')
                <span class="text-sm text-success">Enregistré.</span>
            @endif
        </div>
    </form>
</section>
