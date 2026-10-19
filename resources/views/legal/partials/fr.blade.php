<h2>Éditeur du site</h2>
<p>
    {{ $hotel['name'] }} — {{ $hotel['address'] }}<br>
    Exploitant : {{ $legal['company_name'] }} — {{ $legal['company_id'] }}<br>
    Responsable de la publication : {{ $legal['publisher'] }}<br>
    Contact : {{ $hotel['email'] }} — {{ $hotel['phone_display'] }}
</p>

<h2>Hébergement</h2>
<p>{{ $legal['host'] }}</p>

<h2>Conception</h2>
<p>{{ $legal['designer'] }}</p>

<h2>Données personnelles</h2>

<h3>Données collectées</h3>
<ul>
    <li><strong>Demande de réservation</strong> : nom, email, téléphone, dates, nombre de personnes, message éventuel.</li>
    <li><strong>Formulaire de contact</strong> : nom, email, message.</li>
    <li><strong>À l'arrivée dans l'établissement</strong> : nationalité, type et numéro de pièce d'identité, pour la tenue du registre des voyageurs.</li>
</ul>

<h3>Utilisation</h3>
<p>
    Ces données servent uniquement à traiter votre demande, gérer votre séjour, vous contacter à son sujet
    (email, téléphone, WhatsApp), tenir la comptabilité de l'établissement et respecter ses obligations légales.
    Elles ne sont ni vendues ni cédées à des tiers et ne sont pas utilisées à des fins publicitaires.
</p>

<h3>Accès aux données</h3>
<p>Seul le personnel autorisé de l'établissement y a accès, au moyen de comptes personnels protégés par mot de passe.</p>

<h3>Durée de conservation</h3>
<p>
    Les demandes de réservation non abouties sont conservées au plus un an. Les données des séjours et des paiements
    sont conservées pendant la durée requise par les obligations légales et comptables applicables.
</p>

<h3>Vos droits</h3>
<p>
    Conformément à la réglementation camerounaise en vigueur sur la protection des données personnelles, vous pouvez
    demander l'accès à vos données, leur rectification ou leur suppression (dans la limite des obligations légales de
    conservation) en écrivant à {{ $hotel['email'] }}.
</p>

<h3>Cookies</h3>
<p>
    Le site utilise uniquement des cookies techniques indispensables à son fonctionnement (session, sécurité des formulaires,
    choix de la langue). Aucun cookie publicitaire ni outil de mesure d'audience n'est utilisé.
</p>

<p class="text-sm text-base-content/60">Dernière mise à jour : {{ $updated }}</p>
