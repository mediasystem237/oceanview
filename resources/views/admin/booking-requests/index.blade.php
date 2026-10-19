<x-app-layout>
    @php
        $money = fn ($value) => $value === null ? '—' : number_format((float) $value, 0, ',', ' ');
        $baseQuery = collect($filters)->except(['status', 'page'])->filter()->all();
    @endphp

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-semibold text-xl text-base-content">Réservations</h2>
                <p class="text-sm text-base-content/60">{{ $bookingRequests->total() }} résultat(s)</p>
            </div>
            <a href="{{ route('admin.booking-requests.create') }}" class="btn btn-primary btn-sm">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
                Nouvelle réservation
            </a>
        </div>
    </x-slot>

    <div class="overflow-x-auto mb-4">
        <div role="tablist" class="tabs tabs-box w-max">
            <a role="tab" href="{{ route('admin.booking-requests.index', $baseQuery) }}" class="tab {{ is_null($status) ? 'tab-active' : '' }}">
                Toutes <span class="badge badge-sm ms-1">{{ $statusCounts->sum() }}</span>
            </a>
            @foreach(config('reservations.statuses') as $key => $config)
                <a role="tab" href="{{ route('admin.booking-requests.index', $baseQuery + ['status' => $key]) }}" class="tab {{ $status === $key ? 'tab-active' : '' }}">
                    {{ $config['label'] }}
                    @if($statusCounts[$key] ?? 0)
                        <span class="badge badge-sm ms-1 {{ $key === 'pending' ? 'badge-accent' : '' }}">{{ $statusCounts[$key] }}</span>
                    @endif
                </a>
            @endforeach
        </div>
    </div>

    <form method="GET" action="{{ route('admin.booking-requests.index') }}" class="card bg-base-100 border border-base-300 mb-4">
        <div class="card-body p-4 grid sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
            @if($status)
                <input type="hidden" name="status" value="{{ $status }}">
            @endif

            <fieldset class="fieldset lg:col-span-2 py-0">
                <legend class="fieldset-legend pt-0">Recherche</legend>
                <label class="input input-sm w-full">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4 opacity-50" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" /></svg>
                    <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Nom, référence, téléphone, email" aria-label="Recherche">
                </label>
            </fieldset>

            <fieldset class="fieldset py-0">
                <legend class="fieldset-legend pt-0">Hébergement</legend>
                <select name="unit" class="select select-sm w-full" aria-label="Hébergement">
                    <option value="">Tous</option>
                    @foreach($units as $unit)
                        <option value="{{ $unit->id }}" @selected(($filters['unit'] ?? null) == $unit->id)>{{ $unit->name }}</option>
                    @endforeach
                </select>
            </fieldset>

            <fieldset class="fieldset py-0">
                <legend class="fieldset-legend pt-0">Paiement</legend>
                <select name="payment" class="select select-sm w-full" aria-label="Paiement">
                    <option value="">Tous</option>
                    @foreach(['unpaid', 'partial', 'paid'] as $key)
                        <option value="{{ $key }}" @selected(($filters['payment'] ?? null) === $key)>{{ config("reservations.payment_statuses.{$key}.label") }}</option>
                    @endforeach
                </select>
            </fieldset>

            <fieldset class="fieldset py-0">
                <legend class="fieldset-legend pt-0">Séjour du</legend>
                <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="input input-sm w-full" aria-label="Séjour du">
            </fieldset>

            <fieldset class="fieldset py-0">
                <legend class="fieldset-legend pt-0">au</legend>
                <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="input input-sm w-full" aria-label="au">
            </fieldset>

            <fieldset class="fieldset py-0">
                <legend class="fieldset-legend pt-0">Source</legend>
                <select name="source" class="select select-sm w-full" aria-label="Source">
                    <option value="">Toutes</option>
                    @foreach(config('reservations.sources') as $key => $label)
                        <option value="{{ $key }}" @selected(($filters['source'] ?? null) === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </fieldset>

            <div class="flex gap-2 lg:col-span-5 lg:justify-end">
                <a href="{{ route('admin.booking-requests.index') }}" class="btn btn-ghost btn-sm">Réinitialiser</a>
                <button type="submit" class="btn btn-primary btn-sm">Filtrer</button>
            </div>
        </div>
    </form>

    @if($bookingRequests->isEmpty())
        <div class="card bg-base-100 border border-base-300">
            <div class="card-body items-center text-center py-12 text-base-content/70">
                Aucune réservation ne correspond à ces critères.
            </div>
        </div>
    @else
        <div class="overflow-x-auto bg-base-100 border border-base-300 rounded-box">
            <table class="table table-sm">
                <thead>
                    <tr>
                        <th>Réservation</th>
                        <th>Client</th>
                        <th>Hébergement</th>
                        <th>Séjour</th>
                        <th class="text-right">Montant</th>
                        <th>Paiement</th>
                        <th>Statut</th>
                        <th class="text-right"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($bookingRequests as $booking)
                        <tr class="hover:bg-base-200">
                            <td>
                                <a href="{{ route('admin.booking-requests.show', $booking) }}" class="link link-hover font-mono font-semibold">{{ $booking->reference }}</a>
                                <div class="text-xs text-base-content/60">{{ $booking->sourceLabel() }} · {{ $booking->created_at->diffForHumans() }}</div>
                            </td>
                            <td>
                                <div class="font-medium">{{ $booking->name }} <x-guest-badges :guest="$booking->guest" /></div>
                                <div class="text-xs text-base-content/60">{{ $booking->phone }}</div>
                            </td>
                            <td>{{ $booking->unit->name }}</td>
                            <td class="whitespace-nowrap">
                                {{ $booking->check_in->format('d/m') }} → {{ $booking->check_out->format('d/m/Y') }}
                                <div class="text-xs text-base-content/60">{{ $booking->nights() }} nuit(s) · {{ $booking->guests }} pers.</div>
                            </td>
                            <td class="text-right whitespace-nowrap">
                                {{ $money($booking->amountDue()) }}
                                @if(($balance = $booking->balance()) > 0)
                                    <div class="text-xs text-error">reste {{ $money($balance) }}</div>
                                @endif
                            </td>
                            <td><x-payment-status-badge :booking="$booking" class="badge-sm" /></td>
                            <td><x-booking-status-badge :status="$booking->status" class="badge-sm" /></td>
                            <td>
                                <div class="flex justify-end gap-1">
                                    @if($booking->status === \App\Models\BookingRequest::STATUS_PENDING)
                                        <form method="POST" action="{{ route('admin.booking-requests.update', $booking) }}">
                                            @csrf
                                            @method('patch')
                                            <input type="hidden" name="status" value="confirmed">
                                            <button type="submit" class="btn btn-xs btn-success">Confirmer</button>
                                        </form>
                                    @endif
                                    <a href="{{ route('admin.booking-requests.show', $booking) }}" class="btn btn-xs btn-ghost">Ouvrir</a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-6">
            {{ $bookingRequests->links() }}
        </div>
    @endif
</x-app-layout>
