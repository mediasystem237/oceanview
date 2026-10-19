<x-app-layout>
    @php
        $money = fn ($value) => number_format((float) $value, 0, ',', ' ').' FCFA';
        $flagFilters = ['' => 'Tous'] + ['loyal' => 'Fidèles', 'at_risk' => 'À risque']
            + collect(config('reservations.guest_flags'))->map(fn ($f) => $f['label'])->all();
    @endphp

    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 class="font-semibold text-2xl text-base-content">Fichier clients</h2>
                <p class="text-sm text-base-content/60 mt-0.5">
                    {{ $totals['all'] }} client(s) · {{ $totals['flagged'] }} signalé(s) · regroupés automatiquement par téléphone, puis par email
                </p>
            </div>
        </div>
    </x-slot>

    <form method="GET" class="flex flex-wrap items-end gap-3 mb-4">
        <fieldset class="fieldset py-0 grow max-w-md">
            <legend class="fieldset-legend pt-0">Rechercher</legend>
            <label class="input w-full">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="w-4 h-4 opacity-50" aria-hidden="true"><path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 100 11 5.5 5.5 0 000-11zM2 9a7 7 0 1112.452 4.391l3.328 3.329a.75.75 0 11-1.06 1.06l-3.329-3.328A7 7 0 012 9z" clip-rule="evenodd" /></svg>
                <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Nom, téléphone ou email">
            </label>
        </fieldset>
        <fieldset class="fieldset py-0">
            <legend class="fieldset-legend pt-0">Trier par</legend>
            <select name="sort" class="select" onchange="this.form.submit()">
                @foreach($sorts as $key => $label)
                    <option value="{{ $key }}" @selected($sort === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </fieldset>
        <input type="hidden" name="flag" value="{{ $filters['flag'] ?? '' }}">
        <button type="submit" class="btn btn-primary">Rechercher</button>
    </form>

    <div class="tabs tabs-box w-fit mb-4 overflow-x-auto max-w-full flex-nowrap">
        @foreach($flagFilters as $key => $label)
            <a href="{{ route('admin.guests.index', array_filter(['flag' => $key, 'q' => $filters['q'] ?? null, 'sort' => $sort])) }}"
               class="tab whitespace-nowrap {{ ($filters['flag'] ?? '') === $key ? 'tab-active' : '' }}">{{ $label }}</a>
        @endforeach
    </div>

    <div class="card bg-base-100 border border-base-300">
        @if($guests->isEmpty())
            <div class="card-body items-center text-center py-14">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-12 h-12 text-base-content/30" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0112.75 0zM15.75 8.25a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z" /></svg>
                <p class="text-sm text-base-content/60 mt-2">Aucun client ne correspond. Les fiches se créent automatiquement à chaque réservation.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Client</th>
                            <th>Contact</th>
                            <th class="text-right">Séjours</th>
                            <th class="text-right">Nuits</th>
                            <th class="text-right">Réglé</th>
                            <th>Dernier séjour</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($guests as $guest)
                            <tr class="hover:bg-base-200/50">
                                <td>
                                    <a href="{{ route('admin.guests.show', $guest) }}" class="font-medium link link-hover">{{ $guest->name }}</a>
                                    <div class="mt-0.5"><x-guest-badges :guest="$guest" /></div>
                                </td>
                                <td class="text-sm">
                                    <div>{{ $guest->phone ?: '—' }}</div>
                                    <div class="text-xs text-base-content/60 break-all">{{ $guest->email }}</div>
                                </td>
                                <td class="text-right tabular-nums">{{ $guest->stayCount() }}<span class="text-base-content/50"> / {{ $guest->bookingRequests->count() }}</span></td>
                                <td class="text-right tabular-nums">{{ $guest->nightCount() }}</td>
                                <td class="text-right tabular-nums whitespace-nowrap">{{ $money($guest->totalSpent()) }}</td>
                                <td class="whitespace-nowrap text-sm">{{ $guest->lastStayDate()?->format('d/m/Y') ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="mt-4">{{ $guests->links() }}</div>
    <p class="text-xs text-base-content/60 mt-2">Séjours : effectués / réservations au total (annulations et demandes comprises).</p>
</x-app-layout>
