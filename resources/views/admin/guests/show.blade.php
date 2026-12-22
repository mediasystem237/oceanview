<x-app-layout>
    @php
        $money = fn ($value) => number_format((float) $value, 0, ',', ' ').' FCFA';
        $isManager = auth()->user()->isManager();
        $stats = [
            ['label' => 'Séjours effectués', 'value' => $guest->stayCount()],
            ['label' => 'Nuits', 'value' => $guest->nightCount()],
            ['label' => 'Montant réglé', 'value' => $money($guest->totalSpent())],
            ['label' => 'No-shows', 'value' => $guest->noShowCount(), 'alert' => $guest->noShowCount() > 0],
            ['label' => 'Annulations client', 'value' => $guest->guestCancellationCount()],
        ];
    @endphp

    <x-slot name="header">
        <div class="breadcrumbs text-sm py-0 mb-2">
            <ul>
                <li><a href="{{ route('admin.guests.index') }}">Fichier clients</a></li>
                <li>{{ $guest->name }}</li>
            </ul>
        </div>
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="font-semibold text-2xl text-base-content">{{ $guest->name }}</h2>
                    <x-guest-badges :guest="$guest" />
                </div>
                <p class="text-sm text-base-content/60 mt-1">Client depuis {{ $guest->created_at->locale('fr')->translatedFormat('F Y') }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.booking-requests.create', array_filter(['name' => $guest->name, 'phone' => $guest->phone, 'email' => $guest->email])) }}" class="btn btn-sm btn-accent">Nouvelle réservation</a>
                @if($guest->phone)
                    <a href="https://wa.me/{{ preg_replace('/\D/', '', $guest->phone) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline">WhatsApp</a>
                @endif
            </div>
        </div>
    </x-slot>

    @if($guest->isBlacklisted())
        <div role="alert" class="alert alert-error mb-6">
            <span><strong>Liste noire</strong> — {{ $guest->flag_reason }}. Vérifiez avant de confirmer une nouvelle réservation.</span>
        </div>
    @elseif($guest->flag === 'watch')
        <div role="alert" class="alert alert-warning mb-6"><span><strong>À surveiller</strong> — {{ $guest->flag_reason }}</span></div>
    @endif

    <div class="stats stats-vertical sm:stats-horizontal w-full bg-base-100 border border-base-300 mb-6">
        @foreach($stats as $stat)
            <div class="stat">
                <div class="stat-title">{{ $stat['label'] }}</div>
                <div class="stat-value text-2xl {{ ! empty($stat['alert']) ? 'text-error' : '' }}">{{ $stat['value'] }}</div>
            </div>
        @endforeach
    </div>

    <div class="grid xl:grid-cols-3 gap-6">
        <div class="xl:col-span-2 space-y-6">
            <div class="card bg-base-100 border border-base-300">
                <div class="card-body">
                    <h3 class="card-title text-base">Réservations</h3>
                    <div class="overflow-x-auto">
                        <table class="table table-sm">
                            <thead>
                                <tr><th>Réf.</th><th>Hébergement</th><th>Séjour</th><th>Statut</th><th class="text-right">Dû</th><th class="text-right">Réglé</th></tr>
                            </thead>
                            <tbody>
                                @foreach($guest->bookingRequests as $booking)
                                    <tr class="hover:bg-base-200/50">
                                        <td><a href="{{ route('admin.booking-requests.show', $booking) }}" class="link link-hover font-mono">{{ $booking->reference }}</a></td>
                                        <td>{{ $booking->unit->name }}</td>
                                        <td class="whitespace-nowrap">{{ $booking->check_in->format('d/m/Y') }} → {{ $booking->check_out->format('d/m/Y') }} <span class="text-base-content/50">({{ $booking->nights() }} n.)</span></td>
                                        <td><x-booking-status-badge :status="$booking->status" class="badge-sm" /></td>
                                        <td class="text-right tabular-nums whitespace-nowrap">{{ $booking->amountDue() !== null ? $money($booking->amountDue()) : '—' }}</td>
                                        <td class="text-right tabular-nums whitespace-nowrap">{{ $money($booking->amountPaid()) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card bg-base-100 border border-base-300">
                <div class="card-body">
                    <h3 class="card-title text-base">Préférences et notes</h3>
                    <p class="text-sm text-base-content/60 -mt-1">Visible par toute l'équipe : habitudes, préférences (étage, vue, régime alimentaire), remarques utiles pour le prochain séjour.</p>
                    <form method="POST" action="{{ route('admin.guests.update', $guest) }}" class="space-y-3">
                        @csrf
                        @method('patch')
                        <x-rich-text-editor name="notes" :value="old('notes', $guest->notes)" placeholder="Ex. : préfère le studio côté mer, arrive souvent tard, allergique aux fruits de mer…" />
                        <x-input-error :messages="$errors->get('notes')" />
                        <button type="submit" class="btn btn-sm btn-primary">Enregistrer les notes</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="space-y-6">
            <div class="card bg-base-100 border border-base-300">
                <div class="card-body">
                    <h3 class="card-title text-base">Identité et contact</h3>
                    <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-2 text-sm">
                        <dt class="text-base-content/60">Téléphone</dt><dd>{{ $guest->phone ?: '—' }}</dd>
                        <dt class="text-base-content/60">Email</dt><dd class="break-all">{{ $guest->email ?: '—' }}</dd>
                        <dt class="text-base-content/60">Nationalité</dt><dd>{{ $guest->nationality ?: '—' }}</dd>
                        <dt class="text-base-content/60">Pièce</dt>
                        <dd>
                            @if($guest->id_number)
                                {{ config("reservations.id_types.{$guest->id_type}") }} n° {{ $guest->id_number }}
                            @else
                                <span class="text-base-content/50">Non renseignée</span>
                            @endif
                        </dd>
                    </dl>
                    <p class="text-xs text-base-content/50 mt-2">Mis à jour automatiquement depuis la dernière réservation.</p>
                </div>
            </div>

            @if($isManager)
                <div class="card bg-base-100 border border-base-300">
                    <div class="card-body">
                        <h3 class="card-title text-base">Signalement</h3>
                        <form method="POST" action="{{ route('admin.guests.update', $guest) }}" class="space-y-3" x-data="{ flag: @js(old('flag', $guest->flag ?? '')) }">
                            @csrf
                            @method('patch')
                            <fieldset class="fieldset">
                                <legend class="fieldset-legend">Statut du client</legend>
                                <label class="label gap-2 text-base-content"><input type="radio" name="flag" value="" class="radio radio-sm" x-model="flag"> Aucun</label>
                                @foreach(config('reservations.guest_flags') as $key => $flag)
                                    <label class="label gap-2 text-base-content"><input type="radio" name="flag" value="{{ $key }}" class="radio radio-sm" x-model="flag"> {{ $flag['label'] }}</label>
                                @endforeach
                            </fieldset>
                            <fieldset class="fieldset" x-show="flag !== ''" x-cloak>
                                <legend class="fieldset-legend">Raison</legend>
                                <input type="text" name="flag_reason" maxlength="255" class="input w-full" value="{{ old('flag_reason', $guest->flag_reason) }}" placeholder="Ex. : no-show sans prévenir, dégâts non réglés, client régulier…">
                                <x-input-error :messages="$errors->get('flag_reason')" />
                            </fieldset>
                            <button type="submit" class="btn btn-sm btn-outline w-full">Enregistrer le signalement</button>
                        </form>
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
