<x-guest-layout>
    <p class="mb-4 text-sm text-base-content/70">
        Merci de vérifier votre adresse email en cliquant sur le lien que nous venons de vous envoyer. Si vous ne l'avez pas reçu, nous pouvons vous en renvoyer un.
    </p>

    @if (session('status') == 'verification-link-sent')
        <div class="alert alert-success text-sm mb-4">
            <span>Un nouveau lien de vérification a été envoyé à votre adresse email.</span>
        </div>
    @endif

    <div class="mt-4 flex items-center justify-between">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <x-primary-button>
                Renvoyer l'email de vérification
            </x-primary-button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="link link-hover text-sm">
                Déconnexion
            </button>
        </form>
    </div>
</x-guest-layout>
