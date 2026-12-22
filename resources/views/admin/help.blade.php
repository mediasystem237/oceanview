@php
    $isManager = auth()->user()->isManager();

    // Each guide: title => numbered steps. Button names are written exactly as on screen.
    $guides = [
        'Se connecter' => [
            'Ouvrez l\'adresse du site suivie de /login et saisissez votre email et votre mot de passe.',
            'Mot de passe oublié : lien sur la page de connexion, un email vous est envoyé.',
            'Après '.config('security.idle_timeout_minutes').' minutes sans activité, vous êtes déconnecté. Sur un appareil partagé, utilisez toujours « Déconnexion » (votre nom, en haut à droite).',
        ],
        'Chaque matin' => [
            'Ouvrez « Tableau de bord » : arrivées, départs et demandes en attente.',
            'La cloche en haut à droite rassemble les alertes et les tâches du jour.',
            'Un montant en rouge à côté d\'un départ est à encaisser avant que le client parte.',
        ],
        'Répondre à une demande' => [
            'Ouvrez la demande depuis la cloche ou depuis « Réservations ».',
            'Vérifiez les dates et appelez le client ou écrivez-lui avec le bouton « WhatsApp ».',
            'Appuyez sur « Confirmer » (le client reçoit un email) ou sur « Refuser ».',
        ],
        'Saisir une réservation (téléphone, sur place)' => [
            '« Nouvelle réservation ».',
            'Choisissez l\'hébergement, les dates, le nombre de personnes et la source.',
            'Saisissez au moins le nom et le téléphone du client, puis enregistrez.',
        ],
        'Arrivée du client' => [
            'Ouvrez la réservation et appuyez sur « Enregistrer l\'arrivée ».',
            'Saisissez la nationalité, le type et le numéro de la pièce d\'identité : ils figurent au registre des séjours.',
        ],
        'Encaisser et donner un reçu' => [
            'Dans la réservation, partie « Encaissements » : montant, date, moyen de paiement (espèces, MoMo, Orange Money...).',
            'Enregistrez, puis téléchargez le reçu avec le lien à côté de la ligne.',
            'Les consommations (restaurant, bar, blanchisserie...) s\'ajoutent dans « Extras du séjour » avant le départ.',
        ],
        'Départ du client' => [
            'Vérifiez le solde dans « Montants » et encaissez ce qui reste.',
            'Appuyez sur « Enregistrer le départ », puis imprimez la facture si le client la demande.',
        ],
        'Annulation ou client absent' => [
            '« Annuler » : indiquez qui annule et le motif.',
            '« Marquer no-show » si le client confirmé n\'est pas venu.',
        ],
        'Voir ce qui est libre et bloquer des dates' => [
            '« Disponibilités » : une ligne par hébergement.',
            'Touchez une nuit libre, choisissez le nombre de nuits, puis « Créer une réservation » ou « Bloquer ces dates » (travaux, usage privé).',
        ],
        'Recevoir les alertes sur votre téléphone' => [
            'Votre nom en haut à droite > « Mon profil » > « Notifications ».',
            'iPhone : dans Safari, Partager > « Sur l\'écran d\'accueil », puis ouvrez Ocean View depuis cette icône.',
            'Appuyez sur « Activer sur cet appareil » et acceptez. Une notification de test arrive.',
        ],
    ];

    $managerGuides = [
        'Ajouter un membre de l\'équipe' => [
            '« Utilisateurs » > inviter : nom, email et rôle (Staff / Réception ou Gérant).',
            'La personne reçoit un email pour choisir son mot de passe (lien valable 7 jours).',
            'Quelqu\'un quitte l\'équipe : désactivez son compte. Ne partagez jamais un compte à plusieurs.',
        ],
        'Modifier le site' => [
            '« Galerie » : ajouter des photos (même depuis le téléphone), les classer, les déplacer, les supprimer, puis « Enregistrer la galerie ».',
            '« Partenaires » : noms, logos et ordre.',
            '« Paramètres » : coordonnées, texte d\'accueil, page À propos, services, conditions et instructions de paiement.',
            '« Hébergements » et « Tarifs » : fiches, photos et prix.',
        ],
    ];
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 class="font-semibold text-2xl text-base-content">Guide d'utilisation</h2>
                <p class="text-sm text-base-content/60">{{ $isManager ? 'Gérant' : 'Réception' }} : les gestes du quotidien, étape par étape.</p>
            </div>
            <button type="button" class="btn btn-outline btn-sm print:hidden" data-print>Imprimer</button>
        </div>
    </x-slot>

    <div class="max-w-3xl space-y-4">
        @foreach($isManager ? $guides + $managerGuides : $guides as $title => $steps)
            <section class="card bg-base-100 border border-base-300 print:break-inside-avoid">
                <div class="card-body">
                    <h3 class="card-title text-base">{{ $title }}</h3>
                    <ol class="list-decimal ps-5 space-y-1 text-sm">
                        @foreach($steps as $step)
                            <li>{{ $step }}</li>
                        @endforeach
                    </ol>
                </div>
            </section>
        @endforeach

        @unless($isManager)
            <p class="text-sm text-base-content/70">Remises, remboursements, tarifs et réglages du site : demandez au gérant.</p>
        @endunless
    </div>
</x-app-layout>
