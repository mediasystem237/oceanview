<x-app-layout>
    @php
        $money = fn ($value) => number_format((float) $value, 0, ',', ' ').' FCFA';
        $isManager = auth()->user()->isManager();
    @endphp

    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-2">
            <div>
                <h2 class="font-semibold text-2xl text-base-content">Bonjour, {{ auth()->user()->name }}</h2>
                <p class="text-sm text-base-content/60">{{ ucfirst(now()->locale('fr')->translatedFormat('l j F Y')) }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                @if($pendingCount > 0)
                    <a href="{{ route('admin.booking-requests.index', ['status' => 'pending']) }}" class="btn btn-accent btn-sm">{{ $pendingCount }} demande(s) à traiter</a>
                @endif
                <a href="{{ route('admin.booking-requests.create') }}" class="btn btn-primary btn-sm">Nouvelle réservation</a>
            </div>
        </div>
    </x-slot>

    <div class="grid sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
        <a href="{{ route('admin.booking-requests.index', ['status' => 'pending']) }}" class="stat bg-base-100 border border-base-300 rounded-box hover:border-warning transition-colors">
            <div class="stat-title">En attente</div>
            <div class="stat-value text-warning">{{ $pendingCount }}</div>
            <div class="stat-desc">demandes à confirmer</div>
        </a>
        <div class="stat bg-base-100 border border-base-300 rounded-box">
            <div class="stat-title">Arrivées du jour</div>
            <div class="stat-value text-primary">{{ $arrivalsToday->count() }}</div>
            <div class="stat-desc">dont {{ $arrivalsToday->filter(fn ($b) => $b->check_in->isBefore(today()))->count() }} en retard</div>
        </div>
        <div class="stat bg-base-100 border border-base-300 rounded-box">
            <div class="stat-title">Départs du jour</div>
            <div class="stat-value">{{ $departuresToday->count() }}</div>
            <div class="stat-desc">clients à libérer</div>
        </div>
        <a href="{{ route('admin.booking-requests.index', ['status' => 'checked_in']) }}" class="stat bg-base-100 border border-base-300 rounded-box hover:border-success transition-colors">
            <div class="stat-title">En séjour</div>
            <div class="stat-value text-success">{{ $inHouseCount }}</div>
            <div class="stat-desc">sur {{ $unitsCount }} hébergement(s) actif(s)</div>
        </a>
    </div>

    @if($isManager && $outstandingCount > 0)
        <a href="{{ route('admin.booking-requests.index', ['payment' => 'unpaid']) }}" role="alert" class="alert alert-warning mb-6">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="w-6 h-6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0zm3 0h.008v.008H18V10.5zm-12 0h.008v.008H6V10.5z" /></svg>
            <span><strong>{{ $money($outstandingTotal) }}</strong> restent à encaisser sur {{ $outstandingCount }} réservation(s).</span>
        </a>
    @endif

    <div class="grid xl:grid-cols-3 gap-6">
        <div class="xl:col-span-2 space-y-6">
            <div class="card bg-base-100 border border-base-300">
                <div class="card-body">
                    <h3 class="card-title text-base">Aujourd'hui</h3>
                    <div class="grid md:grid-cols-2 gap-6">
                        <div>
                            <h4 class="text-xs uppercase tracking-wider text-base-content/60 mb-2">Arrivées</h4>
                            @forelse($arrivalsToday as $booking)
                                @php $late = $booking->check_in->isBefore(today()); @endphp
                                <a href="{{ route('admin.booking-requests.show', $booking) }}" class="flex items-center justify-between gap-2 rounded-box p-2 hover:bg-base-200 {{ $late ? 'bg-warning/10' : '' }}">
                                    <div class="min-w-0">
                                        <div class="font-medium truncate">{{ $booking->name }}</div>
                                        <div class="text-xs text-base-content/60 truncate">{{ $booking->unit->name }} · {{ $booking->nights() }} nuit(s)
                                            @if($late)<span class="text-warning font-medium"> · attendu le {{ $booking->check_in->format('d/m') }}</span>@endif
                                        </div>
                                    </div>
                                    <x-payment-status-badge :booking="$booking" class="badge-sm" />
                                </a>
                            @empty
                                <p class="text-sm text-base-content/60">Aucune arrivée prévue.</p>
                            @endforelse
                        </div>
                        <div>
                            <h4 class="text-xs uppercase tracking-wider text-base-content/60 mb-2">Départs</h4>
                            @forelse($departuresToday as $booking)
                                <a href="{{ route('admin.booking-requests.show', $booking) }}" class="flex items-center justify-between gap-2 rounded-box p-2 hover:bg-base-200">
                                    <div class="min-w-0">
                                        <div class="font-medium truncate">{{ $booking->name }}</div>
                                        <div class="text-xs text-base-content/60 truncate">{{ $booking->unit->name }}</div>
                                    </div>
                                    @if(($balance = $booking->balance()) > 0)
                                        <span class="text-xs text-error whitespace-nowrap">reste {{ $money($balance) }}</span>
                                    @else
                                        <x-payment-status-badge :booking="$booking" class="badge-sm" />
                                    @endif
                                </a>
                            @empty
                                <p class="text-sm text-base-content/60">Aucun départ prévu.</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>

            <div class="card bg-base-100 border border-base-300">
                <div class="card-body">
                    <div class="flex items-center justify-between mb-2">
                        <h3 class="card-title text-base">Dernières réservations</h3>
                        <a href="{{ route('admin.booking-requests.index') }}" class="link link-hover text-sm">Tout voir</a>
                    </div>

                    @if($recentRequests->isEmpty())
                        <p class="text-sm text-base-content/70 py-6 text-center">Aucune réservation pour le moment.</p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Client</th>
                                        <th>Hébergement</th>
                                        <th>Séjour</th>
                                        <th>Statut</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($recentRequests as $booking)
                                        <tr class="hover:bg-base-200">
                                            <td>
                                                <a href="{{ route('admin.booking-requests.show', $booking) }}" class="font-medium link link-hover">{{ $booking->name }}</a>
                                                <div class="text-xs text-base-content/60"><span class="font-mono">{{ $booking->reference }}</span> · {{ $booking->created_at->locale('fr')->diffForHumans() }}</div>
                                            </td>
                                            <td>{{ $booking->unit->name }}</td>
                                            <td class="whitespace-nowrap">{{ $booking->check_in->format('d/m') }} → {{ $booking->check_out->format('d/m/Y') }}</td>
                                            <td><x-booking-status-badge :status="$booking->status" class="badge-sm" /></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="space-y-6">
            <div class="card bg-base-100 border border-base-300">
                <div class="card-body">
                    <h3 class="card-title text-base mb-2">Arrivées des 7 prochains jours</h3>

                    @if($upcomingArrivals->isEmpty())
                        <p class="text-sm text-base-content/70">Aucune arrivée prévue.</p>
                    @else
                        <ul class="space-y-3">
                            @foreach($upcomingArrivals as $arrival)
                                <li>
                                    <a href="{{ route('admin.booking-requests.show', $arrival) }}" class="flex items-center gap-3 rounded-box hover:bg-base-200 p-1">
                                        <div class="text-center rounded-box bg-primary/10 text-primary px-2 py-1 min-w-12">
                                            <div class="text-lg font-bold leading-none">{{ $arrival->check_in->format('d') }}</div>
                                            <div class="text-xs uppercase">{{ $arrival->check_in->locale('fr')->translatedFormat('M') }}</div>
                                        </div>
                                        <div class="min-w-0">
                                            <div class="font-medium truncate">{{ $arrival->name }}</div>
                                            <div class="text-xs text-base-content/60 truncate">{{ $arrival->unit->name }} · {{ $arrival->nights() }} nuit(s) · {{ $arrival->guests }} pers.</div>
                                        </div>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>

            <div class="card bg-base-100 border border-base-300">
                <div class="card-body">
                    <h3 class="card-title text-base mb-2">Actions rapides</h3>
                    <div class="grid gap-2">
                        <a href="{{ route('admin.booking-requests.create') }}" class="btn btn-outline btn-sm justify-start">Saisir une réservation</a>
                        <a href="{{ route('admin.availability') }}" class="btn btn-outline btn-sm justify-start">Voir les disponibilités</a>
                        <a href="{{ route('admin.reports.index') }}" class="btn btn-outline btn-sm justify-start">{{ $isManager ? 'Rapports et exports' : 'Registre des séjours' }}</a>
                        @if($isManager)
                            <a href="{{ route('admin.units.create') }}" class="btn btn-outline btn-sm justify-start">Ajouter un hébergement</a>
                            <a href="{{ route('admin.settings.edit') }}" class="btn btn-outline btn-sm justify-start">Paramètres et conditions</a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
