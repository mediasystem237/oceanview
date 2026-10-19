<x-mail::message>
# Vous êtes invité(e)

Bonjour {{ $user->name }},

Vous avez été invité(e) à rejoindre l'espace d'administration de **{{ config('hotel.name') }}** en tant que **{{ $user->roleLabel() }}**.

Cliquez sur le bouton ci-dessous pour choisir votre mot de passe et activer votre compte.

<x-mail::button :url="$acceptUrl">
Activer mon compte
</x-mail::button>

Ce lien expire dans 7 jours. Si vous ne vous attendiez pas à cette invitation, vous pouvez ignorer cet email.

{{ config('hotel.name') }}
</x-mail::message>
