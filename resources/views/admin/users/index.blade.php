<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-semibold text-xl text-base-content">Équipe</h2>
                <p class="text-sm text-base-content/60">Invitez vos collaborateurs et choisissez ce que chacun peut faire.</p>
            </div>
            <a href="{{ route('admin.users.create') }}" class="btn btn-primary btn-sm">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7.5v3m0 0v3m0-3h3m-3 0h-3m-2.25-4.125a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zM4 19.235v-.11a6.375 6.375 0 0112.75 0v.109A12.318 12.318 0 0110.374 21c-2.331 0-4.512-.645-6.374-1.766z" /></svg>
                Inviter un utilisateur
            </a>
        </div>
    </x-slot>

    @if($invitation = session('invitation'))
        <div class="card bg-base-100 border-2 border-accent mb-6" x-data="{ copied: false }">
            <div class="card-body">
                <h3 class="card-title text-base">Lien d'invitation pour {{ $invitation['name'] }}</h3>
                <p class="text-sm text-base-content/70">
                    @if($invitation['mailed'])
                        Un email a été envoyé. Vous pouvez aussi transmettre ce lien directement (WhatsApp, SMS…).
                    @else
                        L'email n'a pas pu être envoyé (messagerie non configurée) : transmettez ce lien vous-même.
                    @endif
                    Valable jusqu'au {{ $invitation['expires'] }}, utilisable une seule fois.
                </p>
                <div class="join w-full mt-2">
                    <input type="text" readonly value="{{ $invitation['url'] }}" class="input join-item w-full font-mono text-xs" aria-label="Lien d'invitation" x-ref="link" @focus="$event.target.select()">
                    <button type="button" class="btn join-item btn-primary" @click="navigator.clipboard.writeText($refs.link.value).then(() => { copied = true; setTimeout(() => copied = false, 2000) })">
                        <span x-show="! copied">Copier</span>
                        <span x-show="copied" x-cloak>Copié</span>
                    </button>
                    <a class="btn join-item" target="_blank" rel="noopener"
                       href="https://wa.me/?text={{ rawurlencode('Bonjour '.$invitation['name'].', voici votre invitation à l\'extranet '.config('hotel.name').' : '.$invitation['url']) }}">WhatsApp</a>
                </div>
            </div>
        </div>
    @endif

    <div class="grid grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
        @foreach([
            ['Gérants actifs', $stats['managers'], 'text-primary', ['role' => 'manager', 'statut' => 'active']],
            ['Staff actifs', $stats['staff'], 'text-secondary', ['role' => 'staff', 'statut' => 'active']],
            ['Invitations en attente', $stats['pending'], 'text-warning', ['statut' => 'pending']],
            ['Comptes désactivés', $stats['deactivated'], 'text-base-content/60', ['statut' => 'deactivated']],
        ] as [$label, $value, $color, $query])
            <a href="{{ route('admin.users.index', $query) }}" class="stat bg-base-100 border border-base-300 rounded-box hover:border-primary transition-colors py-3">
                <div class="stat-title">{{ $label }}</div>
                <div class="stat-value text-2xl {{ $color }}">{{ $value }}</div>
            </a>
        @endforeach
    </div>

    <div class="flex flex-wrap items-center gap-2 mb-3">
        <span class="text-sm text-base-content/60">Filtrer :</span>
        <a href="{{ route('admin.users.index') }}" class="btn btn-xs {{ empty(array_filter($filters)) ? 'btn-primary' : 'btn-ghost' }}">Tous</a>
        @foreach(config('roles.roles') as $key => $role)
            <a href="{{ route('admin.users.index', ['role' => $key]) }}" class="btn btn-xs {{ ($filters['role'] ?? null) === $key ? 'btn-primary' : 'btn-ghost' }}">{{ $role['label'] }}</a>
        @endforeach
    </div>

    <div class="overflow-x-auto bg-base-100 border border-base-300 rounded-box mb-8">
        <table class="table">
            <thead>
                <tr>
                    <th>Utilisateur</th>
                    <th>Rôle</th>
                    <th>Statut</th>
                    <th>Dernière connexion</th>
                    <th class="text-center">Activité</th>
                    <th class="text-right"><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $user)
                    @php $isSelf = $user->is(auth()->user()); @endphp
                    <tr class="{{ $user->isDeactivated() ? 'opacity-60' : '' }}">
                        <td>
                            <div class="flex items-center gap-3">
                                <div class="avatar avatar-placeholder">
                                    <div class="w-10 rounded-full {{ $user->isManager() ? 'bg-primary text-primary-content' : 'bg-base-300 text-base-content' }}">
                                        <span class="text-sm font-semibold">{{ $user->initials() }}</span>
                                    </div>
                                </div>
                                <div class="min-w-0">
                                    <div class="font-medium">{{ $user->name }} @if($isSelf)<span class="badge badge-xs badge-outline ms-1">vous</span>@endif</div>
                                    <div class="text-xs text-base-content/60 truncate">{{ $user->email }}</div>
                                    @if($user->inviter)
                                        <div class="text-xs text-base-content/50">Invité par {{ $user->inviter->name }}</div>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td><span class="badge {{ config("roles.roles.{$user->role}.badge") }}">{{ $user->roleLabel() }}</span></td>
                        <td>
                            <x-account-status-badge :user="$user" />
                            @if($user->accountStatus() === 'pending')
                                <div class="text-xs text-base-content/50 mt-1">expire le {{ $user->invitation_expires_at->format('d/m') }}</div>
                            @endif
                        </td>
                        <td class="text-sm whitespace-nowrap">
                            {{ $user->last_login_at ? $user->last_login_at->locale('fr')->diffForHumans() : '—' }}
                        </td>
                        <td class="text-center text-xs text-base-content/70 whitespace-nowrap">
                            <span title="Réservations saisies">{{ $user->created_reservations_count }} rés.</span> ·
                            <span title="Encaissements enregistrés">{{ $user->received_payments_count }} enc.</span>
                        </td>
                        <td>
                            <div class="flex justify-end">
                                <div class="dropdown dropdown-end">
                                    <div tabindex="0" role="button" class="btn btn-ghost btn-sm btn-square" aria-label="Actions pour {{ $user->name }}">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-5 h-5" aria-hidden="true"><path d="M12 6.75a1.5 1.5 0 110-3 1.5 1.5 0 010 3zm0 6.75a1.5 1.5 0 110-3 1.5 1.5 0 010 3zm0 6.75a1.5 1.5 0 110-3 1.5 1.5 0 010 3z" /></svg>
                                    </div>
                                    <ul tabindex="0" class="dropdown-content menu bg-base-100 rounded-box z-20 w-60 p-2 shadow-lg border border-base-300">
                                        <li><a href="{{ route('admin.users.edit', $user) }}">Modifier / changer le rôle</a></li>
                                        @if($user->isPendingInvitation())
                                            <li>
                                                <form method="POST" action="{{ route('admin.users.resend-invitation', $user) }}">
                                                    @csrf
                                                    <button type="submit" class="w-full text-left">Nouveau lien d'invitation</button>
                                                </form>
                                            </li>
                                        @endif
                                        @unless($isSelf)
                                            @if($user->isDeactivated())
                                                <li>
                                                    <form method="POST" action="{{ route('admin.users.reactivate', $user) }}">
                                                        @csrf
                                                        <button type="submit" class="w-full text-left">Réactiver le compte</button>
                                                    </form>
                                                </li>
                                            @elseif(! $user->isPendingInvitation())
                                                <li>
                                                    <form method="POST" action="{{ route('admin.users.deactivate', $user) }}" onsubmit="return confirm('Désactiver {{ addslashes($user->name) }} ? Il ne pourra plus se connecter ; son historique est conservé.')">
                                                        @csrf
                                                        <button type="submit" class="w-full text-left text-warning">Désactiver le compte</button>
                                                    </form>
                                                </li>
                                            @endif
                                            <li>
                                                <form method="POST" action="{{ route('admin.users.destroy', $user) }}" onsubmit="return confirm('Supprimer définitivement {{ addslashes($user->name) }} ?')">
                                                    @csrf
                                                    @method('delete')
                                                    <button type="submit" class="w-full text-left text-error">{{ $user->isPendingInvitation() ? 'Annuler l\'invitation' : 'Supprimer' }}</button>
                                                </form>
                                            </li>
                                        @endunless
                                    </ul>
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-base-content/60 py-8">Aucun utilisateur pour ce filtre.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="card bg-base-100 border border-base-300">
        <div class="card-body">
            <h3 class="card-title text-base">Rôles et permissions</h3>
            <p class="text-sm text-base-content/60 mb-2">Ce que chaque rôle peut faire dans l'extranet.</p>
            <x-role-permissions />
        </div>
    </div>
</x-app-layout>
