<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-semibold text-2xl text-base-content">Journal des connexions</h2>
            <p class="text-sm text-base-content/60 mt-0.5">
                Connexions, échecs et blocages de l'extranet, conservés {{ config('security.login_events_retention_days') }} jours.
                Déconnexion automatique après {{ config('security.idle_timeout_minutes') }} min d'inactivité.
            </p>
        </div>
    </x-slot>

    <div class="stats stats-vertical sm:stats-horizontal w-full bg-base-100 border border-base-300 mb-6">
        <div class="stat">
            <div class="stat-title">Connexions (7 j)</div>
            <div class="stat-value text-2xl">{{ $summary['logins'] }}</div>
            <div class="stat-desc">depuis {{ $summary['ips'] }} adresse(s) IP</div>
        </div>
        <div class="stat">
            <div class="stat-title">Échecs (7 j)</div>
            <div class="stat-value text-2xl {{ $summary['failed'] > 10 ? 'text-warning' : '' }}">{{ $summary['failed'] }}</div>
            <div class="stat-desc">mot de passe erroné ou compte inconnu</div>
        </div>
        <div class="stat">
            <div class="stat-title">Blocages (7 j)</div>
            <div class="stat-value text-2xl {{ $summary['lockouts'] > 0 ? 'text-error' : '' }}">{{ $summary['lockouts'] }}</div>
            <div class="stat-desc">5 essais ratés : connexion suspendue 1 min</div>
        </div>
    </div>

    <form method="GET" class="flex flex-wrap items-end gap-3 mb-4">
        <fieldset class="fieldset py-0">
            <legend class="fieldset-legend pt-0">Événement</legend>
            <select name="type" class="select" data-autosubmit>
                <option value="">Tous</option>
                @foreach(\App\Models\LoginEvent::TYPES as $key => $type)
                    <option value="{{ $key }}" @selected(($filters['type'] ?? '') === $key)>{{ $type['label'] }}</option>
                @endforeach
            </select>
        </fieldset>
        <fieldset class="fieldset py-0">
            <legend class="fieldset-legend pt-0">Utilisateur</legend>
            <select name="user" class="select" data-autosubmit>
                <option value="">Tous</option>
                @foreach($users as $user)
                    <option value="{{ $user->id }}" @selected((int) ($filters['user'] ?? 0) === $user->id)>{{ $user->name }}</option>
                @endforeach
            </select>
        </fieldset>
        <label class="label gap-2 text-base-content pb-2">
            <input type="checkbox" name="alerts" value="1" class="toggle toggle-sm toggle-warning" data-autosubmit @checked($filters['alerts'] ?? false)>
            Seulement les alertes
        </label>
        <noscript><button type="submit" class="btn btn-sm">Filtrer</button></noscript>
    </form>

    <div class="card bg-base-100 border border-base-300">
        @if($events->isEmpty())
            <div class="card-body text-center text-sm text-base-content/60 py-12">Aucun événement pour ces filtres.</div>
        @else
            <div class="overflow-x-auto">
                <table class="table table-sm">
                    <thead>
                        <tr><th>Date</th><th>Événement</th><th>Compte</th><th>Adresse IP</th><th>Appareil</th></tr>
                    </thead>
                    <tbody>
                        @foreach($events as $event)
                            <tr>
                                <td class="whitespace-nowrap tabular-nums">{{ $event->created_at->format('d/m/Y H:i') }}</td>
                                <td><span class="badge badge-sm {{ $event->typeBadge() }} whitespace-nowrap">{{ $event->typeLabel() }}</span></td>
                                <td>
                                    @if($event->user)
                                        <span class="font-medium">{{ $event->user->name }}</span>
                                    @endif
                                    <div class="text-xs text-base-content/60 break-all">{{ $event->email }}</div>
                                </td>
                                <td class="font-mono text-xs">{{ $event->ip_address }}</td>
                                <td class="text-xs text-base-content/70" title="{{ $event->user_agent }}">{{ $event->device() }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="mt-4">{{ $events->links() }}</div>
</x-app-layout>
