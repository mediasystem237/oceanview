@php $prefs = $user->notification_prefs ?? []; @endphp

<section class="space-y-4">
    <header>
        <h2 class="text-lg font-medium">Notifications</h2>
        <p class="text-sm text-base-content/60">Recevez les alertes sur votre téléphone ou votre ordinateur, même quand l'extranet est fermé.</p>
    </header>

    @if(config('webpush.public_key'))
        <div class="rounded-box border border-base-300 p-4 space-y-3"
             x-data="pushToggle(@js([
                 'publicKey' => config('webpush.public_key'),
                 'subscribeUrl' => route('admin.push.subscribe'),
                 'testUrl' => route('admin.push.test'),
                 'csrf' => csrf_token(),
             ]))">
            <p class="text-sm font-medium" x-show="state === 'on'" x-cloak>Activées sur cet appareil.</p>
            <p class="text-sm" x-show="state === 'off'" x-cloak>Pas encore activées sur cet appareil.</p>
            <p class="text-sm text-warning" x-show="state === 'blocked'" x-cloak>Vous avez bloqué les notifications : autorisez-les dans les réglages du navigateur pour ce site, puis rechargez la page.</p>
            <p class="text-sm" x-show="state === 'ios'" x-cloak>Sur iPhone : dans Safari, touchez Partager puis « Sur l'écran d'accueil », ouvrez Ocean View depuis cette icône et revenez ici.</p>
            <p class="text-sm" x-show="state === 'unsupported'" x-cloak>Ce navigateur ne permet pas les notifications (le site doit être en HTTPS).</p>

            <div class="flex flex-wrap gap-2">
                <button type="button" class="btn btn-primary btn-sm" x-show="state === 'off'" x-cloak @click="enable()" :disabled="busy">Activer sur cet appareil</button>
                <button type="button" class="btn btn-outline btn-sm" x-show="state === 'on'" x-cloak @click="test()" :disabled="busy">Envoyer un test</button>
                <button type="button" class="btn btn-ghost btn-sm" x-show="state === 'on'" x-cloak @click="disable()" :disabled="busy">Désactiver</button>
                <span class="loading loading-spinner loading-sm" x-show="busy" x-cloak></span>
            </div>
            <p class="text-sm text-base-content/70" x-show="message" x-text="message" role="status" x-cloak></p>
        </div>
    @else
        <p class="text-sm text-warning">Les notifications push ne sont pas encore configurées sur le serveur.</p>
    @endif

    <form method="POST" action="{{ route('admin.push.preferences') }}" class="space-y-2">
        @csrf
        @method('put')
        <h3 class="text-sm font-semibold">Alertes envoyées sur mes appareils</h3>
        @foreach(config('webpush.types') as $type => $label)
            @continue($type === 'security' && ! $user->isManager())
            <label class="label text-sm justify-start gap-3">
                <input type="checkbox" name="types[]" value="{{ $type }}" class="toggle toggle-sm toggle-primary" @checked($prefs[$type] ?? true)>
                {{ $label }}
            </label>
        @endforeach
        <button type="submit" class="btn btn-primary btn-sm mt-2">Enregistrer</button>
    </form>
</section>
