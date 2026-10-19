<x-app-layout>
    @php $isSelf = $user->is(auth()->user()); @endphp

    <x-slot name="header">
        <div class="breadcrumbs text-sm py-0 mb-2">
            <ul>
                <li><a href="{{ route('admin.users.index') }}">Équipe</a></li>
                <li>{{ $user->name }}</li>
            </ul>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <div class="avatar avatar-placeholder">
                <div class="w-12 rounded-full {{ $user->isManager() ? 'bg-primary text-primary-content' : 'bg-base-300 text-base-content' }}">
                    <span class="font-semibold">{{ $user->initials() }}</span>
                </div>
            </div>
            <div>
                <h2 class="font-semibold text-xl text-base-content">{{ $user->name }}</h2>
                <div class="flex items-center gap-2 mt-1">
                    <span class="badge {{ config("roles.roles.{$user->role}.badge") }}">{{ $user->roleLabel() }}</span>
                    <x-account-status-badge :user="$user" />
                </div>
            </div>
        </div>
    </x-slot>

    <div class="grid xl:grid-cols-3 gap-6">
        <form method="POST" action="{{ route('admin.users.update', $user) }}" class="xl:col-span-2">
            @include('admin.users._form')
        </form>

        <div class="space-y-6">
            <div class="card bg-base-100 border border-base-300">
                <div class="card-body">
                    <h3 class="card-title text-base">Compte</h3>
                    <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-2 text-sm">
                        <dt class="text-base-content/60">Créé le</dt>
                        <dd>{{ $user->created_at->format('d/m/Y') }}</dd>
                        @if($user->inviter)
                            <dt class="text-base-content/60">Invité par</dt>
                            <dd>{{ $user->inviter->name }}</dd>
                        @endif
                        @if($user->invitation_accepted_at)
                            <dt class="text-base-content/60">Activé le</dt>
                            <dd>{{ $user->invitation_accepted_at->format('d/m/Y') }}</dd>
                        @endif
                        <dt class="text-base-content/60">Dernière connexion</dt>
                        <dd>{{ $user->last_login_at ? $user->last_login_at->format('d/m/Y à H:i') : 'Jamais' }}</dd>
                        @if($user->isDeactivated())
                            <dt class="text-base-content/60">Désactivé le</dt>
                            <dd class="text-warning">{{ $user->deactivated_at->format('d/m/Y') }}</dd>
                        @endif
                        <dt class="text-base-content/60">Activité</dt>
                        <dd>{{ $user->created_reservations_count }} réservation(s) saisie(s) · {{ $user->received_payments_count }} encaissement(s)</dd>
                    </dl>
                </div>
            </div>

            @unless($isSelf)
                <div class="card bg-base-100 border border-base-300">
                    <div class="card-body space-y-3">
                        <h3 class="card-title text-base">Actions</h3>

                        @if($user->isPendingInvitation())
                            <form method="POST" action="{{ route('admin.users.resend-invitation', $user) }}">
                                @csrf
                                <button type="submit" class="btn btn-outline btn-sm w-full">Générer un nouveau lien d'invitation</button>
                            </form>
                        @endif

                        @if($user->isDeactivated())
                            <form method="POST" action="{{ route('admin.users.reactivate', $user) }}">
                                @csrf
                                <button type="submit" class="btn btn-success btn-sm w-full">Réactiver le compte</button>
                            </form>
                        @elseif(! $user->isPendingInvitation())
                            <form method="POST" action="{{ route('admin.users.deactivate', $user) }}" onsubmit="return confirm('Désactiver ce compte ? La personne ne pourra plus se connecter ; son historique est conservé.')">
                                @csrf
                                <button type="submit" class="btn btn-warning btn-outline btn-sm w-full">Désactiver le compte</button>
                            </form>
                            <p class="text-xs text-base-content/60">À utiliser quand un employé quitte l'établissement : ses réservations et encaissements restent attribués à son nom.</p>
                        @endif

                        <form method="POST" action="{{ route('admin.users.destroy', $user) }}" onsubmit="return confirm('Supprimer définitivement ce compte ?')">
                            @csrf
                            @method('delete')
                            <button type="submit" class="btn btn-error btn-ghost btn-sm w-full">{{ $user->isPendingInvitation() ? 'Annuler l\'invitation' : 'Supprimer le compte' }}</button>
                        </form>
                    </div>
                </div>
            @endunless
        </div>
    </div>
</x-app-layout>
