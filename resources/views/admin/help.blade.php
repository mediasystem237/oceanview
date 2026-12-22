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
    <div class="w-full max-w-screen-2xl mx-auto space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 class="font-semibold text-2xl">Guide d'utilisation</h2>
                <p class="text-sm text-base-content/60">{{ $isManager ? 'Gérant' : 'Réception' }} · les tâches se cochent toutes seules quand le travail est fait dans l'extranet.</p>
            </div>
            <button type="button" class="btn btn-outline btn-sm print:hidden" data-print>Imprimer</button>
        </div>

        <div class="grid gap-6 lg:grid-cols-3 items-start">
            <x-checklist title="Aujourd'hui" :subtitle="ucfirst(now()->locale('fr')->translatedFormat('l j F, H \h i'))" :tasks="$today" />
            <x-checklist title="Semaine et mois" subtitle="Repart à zéro chaque lundi (tarifs : chaque mois)" :tasks="$week" />
            <x-checklist title="Premiers pas" subtitle="À faire une fois, à la prise de poste" :tasks="$firstSteps" />
        </div>

        <section class="card bg-base-100 border border-base-300 print:break-inside-avoid">
            <div class="card-body">
                <h3 class="card-title text-base">Quand ouvrir l'extranet</h3>
                <div class="grid gap-4 md:grid-cols-3">
                    @foreach([
                        ['07 h - 09 h', 'Matin', 'Arrivées et départs du jour, demandes reçues pendant la nuit. Un résumé arrive sur les téléphones à 7 h.'],
                        ['12 h - 14 h', 'Midi', 'Départs enregistrés, soldes encaissés, hébergements libérés. Répondre aux demandes en attente.'],
                        ['17 h - 20 h', 'Soir', 'Arrivées enregistrées, encaissements saisis, rien en attente pour la nuit.'],
                    ] as [$hours, $moment, $what])
                        <div class="rounded-box bg-secondary/30 p-4">
                            <div class="text-lg font-bold">{{ $hours }}</div>
                            <div class="text-sm font-medium text-primary">{{ $moment }}</div>
                            <p class="text-sm text-base-content/70 mt-1">{{ $what }}</p>
                        </div>
                    @endforeach
                </div>
                <p class="text-sm text-base-content/60">Au minimum trois ouvertures par jour. Une demande doit avoir une réponse en moins de 2 heures : une relance est envoyée sinon.</p>
            </div>
        </section>

        @if($team !== null)
            <section class="card bg-base-100 border border-base-300">
                <div class="card-body">
                    <h3 class="card-title text-base">Suivi de l'équipe, 7 derniers jours</h3>
                    <p class="text-sm text-base-content/60">Une ouverture = une heure de la journée où la personne a consulté l'extranet. Prévenez l'équipe que ce suivi existe ; il est effacé après 90 jours.</p>
                    <div class="overflow-x-auto">
                        <table class="table table-sm">
                            <thead><tr><th>Personne</th><th>Jours ouverts</th><th>Matin</th><th>Après-midi</th><th>Soir</th><th>Dernière ouverture</th></tr></thead>
                            <tbody>
                                @foreach($team as $member)
                                    <tr>
                                        <td><div class="font-medium">{{ $member['name'] }}</div><div class="text-xs text-base-content/60">{{ $member['role'] }}</div></td>
                                        <td>
                                            <div class="flex gap-1" role="img" aria-label="{{ count(array_filter($member['days'])) }} jour(s) sur 7">
                                                @foreach($member['days'] as $day => $opened)
                                                    <span title="{{ \Illuminate\Support\Carbon::parse($day)->format('d/m') }}" class="w-4 h-4 rounded {{ $opened ? 'bg-primary' : 'bg-base-300' }}"></span>
                                                @endforeach
                                            </div>
                                        </td>
                                        <td>{{ $member['morning'] }}</td>
                                        <td>{{ $member['afternoon'] }}</td>
                                        <td>{{ $member['evening'] }}</td>
                                        <td class="whitespace-nowrap">{{ $member['last'] ?? 'Aucune' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        @endif

        <div>
            <h3 class="font-semibold text-lg mb-3">Comment faire</h3>
            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3 items-start">
                @foreach($isManager ? $guides + $managerGuides : $guides as $title => $steps)
                    <section class="card bg-base-100 border border-base-300 print:break-inside-avoid">
                        <div class="card-body">
                            <h4 class="card-title text-base">{{ $title }}</h4>
                            <ol class="space-y-2 text-sm">
                                @foreach($steps as $step)
                                    <li class="flex gap-2">
                                        <span class="flex w-5 h-5 shrink-0 items-center justify-center rounded-full bg-secondary text-secondary-content text-xs font-semibold">{{ $loop->iteration }}</span>
                                        <span>{{ $step }}</span>
                                    </li>
                                @endforeach
                            </ol>
                        </div>
                    </section>
                @endforeach
            </div>
        </div>

        @unless($isManager)
            <p class="text-sm text-base-content/70">Remises, remboursements, tarifs et réglages du site : demandez au gérant.</p>
        @endunless
    </div>
</x-app-layout>
