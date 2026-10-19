<x-app-layout>
    @php
        $money = fn ($value) => $value === null ? '—' : number_format((float) $value, 0, ',', ' ').' FCFA';
        $due = $booking->amountDue();
        $paid = $booking->amountPaid();
        $balance = $booking->balance();
        $progress = $due ? min(100, max(0, round($paid / $due * 100))) : 0;
        $isManager = auth()->user()->isManager();
        $transitions = $booking->allowedTransitions();
        $billable = in_array($booking->status, \App\Models\BookingRequest::OCCUPIED_STATUSES, true);
        $buttonStyles = [
            'confirmed' => 'btn-success',
            'checked_in' => 'btn-primary',
            'checked_out' => 'btn-primary',
            'refused' => 'btn-ghost',
            'cancelled' => 'btn-error btn-outline',
            'no_show' => 'btn-error btn-outline',
        ];
    @endphp

    <x-slot name="header">
        <div class="breadcrumbs text-sm py-0 mb-2">
            <ul>
                <li><a href="{{ route('admin.booking-requests.index') }}">Réservations</a></li>
                <li class="font-mono">{{ $booking->reference }}</li>
            </ul>
        </div>

        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="font-semibold text-2xl text-base-content">{{ $booking->name }}</h2>
                    <x-booking-status-badge :status="$booking->status" />
                    <x-payment-status-badge :booking="$booking" />
                    <x-guest-badges :guest="$booking->guest" />
                </div>
                <p class="text-sm text-base-content/60 mt-1">
                    <span class="font-mono">{{ $booking->reference }}</span> · {{ $booking->sourceLabel() }} · créée {{ $booking->created_at->locale('fr')->diffForHumans() }}
                    @if($booking->creator) par {{ $booking->creator->name }} @endif
                </p>
            </div>

            <div class="flex flex-wrap gap-2">
                @foreach($transitions as $target)
                    @if($target === 'cancelled')
                        <button type="button" class="btn btn-sm {{ $buttonStyles[$target] }}" onclick="document.getElementById('cancel-modal').showModal()">
                            {{ config('reservations.transition_labels.cancelled') }}
                        </button>
                    @elseif($target === 'checked_in')
                        <button type="button" class="btn btn-sm {{ $buttonStyles[$target] }}" onclick="document.getElementById('checkin-modal').showModal()">
                            {{ config('reservations.transition_labels.checked_in') }}
                        </button>
                    @else
                        <form method="POST" action="{{ route('admin.booking-requests.update', $booking) }}"
                              @if($target === 'no_show') onsubmit="return confirm('Déclarer ce client en no-show ? Cette action est définitive.')" @endif>
                            @csrf
                            @method('patch')
                            <input type="hidden" name="status" value="{{ $target }}">
                            <button type="submit" class="btn btn-sm {{ $buttonStyles[$target] }}">{{ config("reservations.transition_labels.{$target}") }}</button>
                        </form>
                    @endif
                @endforeach

                @if($booking->isActive())
                    <a href="{{ route('admin.booking-requests.edit', $booking) }}" class="btn btn-sm btn-outline">Modifier</a>
                @endif
                @if($billable && $due !== null)
                    <a href="{{ route('admin.invoices.show', $booking) }}" class="btn btn-sm btn-outline">
                        {{ $booking->status === 'checked_out' ? 'Facture' : 'Facture proforma' }}
                    </a>
                @endif
                @if($booking->phone)
                    <a href="https://wa.me/{{ preg_replace('/\D/', '', $booking->phone) }}" target="_blank" rel="noopener" class="btn btn-sm btn-ghost">WhatsApp</a>
                @endif
            </div>
        </div>
    </x-slot>

    @if ($errors->any())
        <div role="alert" class="alert alert-error mb-6">
            <ul class="list-disc list-inside text-sm">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if($booking->guest?->isAtRisk() && $booking->isActive())
        <div role="alert" class="alert {{ $booking->guest->isBlacklisted() ? 'alert-error' : 'alert-warning' }} mb-6">
            <span>
                <strong>Client signalé.</strong>
                @if($booking->guest->flag) {{ $booking->guest->flagLabel() }}{{ $booking->guest->flag_reason ? ' : '.$booking->guest->flag_reason : '' }}. @endif
                @if($booking->guest->noShowCount() > 0) {{ $booking->guest->noShowCount() }} no-show(s) par le passé. @endif
                Envisagez un acompte avant de confirmer.
            </span>
            <a href="{{ route('admin.guests.show', $booking->guest) }}" class="btn btn-sm">Voir la fiche</a>
        </div>
    @endif

    <div class="grid xl:grid-cols-3 gap-6">
        <div class="xl:col-span-2 space-y-6">
            <div class="grid md:grid-cols-2 gap-6">
                <div class="card bg-base-100 border border-base-300">
                    <div class="card-body">
                        <h3 class="card-title text-base">Séjour</h3>
                        <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-2 text-sm">
                            <dt class="text-base-content/60">Hébergement</dt>
                            <dd><a href="{{ route('admin.units.calendar', $booking->unit) }}" class="link link-hover">{{ $booking->unit->name }}</a> <span class="text-base-content/60">· {{ $booking->unit->typeLabel() }}</span></dd>
                            <dt class="text-base-content/60">Arrivée</dt>
                            <dd>{{ $booking->check_in->locale('fr')->translatedFormat('l j F Y') }}
                                @if($booking->checked_in_at) <span class="text-success">· arrivé le {{ $booking->checked_in_at->format('d/m à H:i') }}</span> @endif
                            </dd>
                            <dt class="text-base-content/60">Départ</dt>
                            <dd>{{ $booking->check_out->locale('fr')->translatedFormat('l j F Y') }}
                                @if($booking->checked_out_at) <span class="text-base-content/70">· parti le {{ $booking->checked_out_at->format('d/m à H:i') }}</span> @endif
                            </dd>
                            <dt class="text-base-content/60">Durée</dt>
                            <dd>{{ $booking->nights() }} nuit(s) · {{ $booking->guests }} personne(s)</dd>
                            @if($booking->status === 'cancelled')
                                <dt class="text-base-content/60">Annulation</dt>
                                <dd class="text-error">{{ config("reservations.cancelled_by.{$booking->cancelled_by}") }} le {{ $booking->cancelled_at?->format('d/m/Y') }} — {{ $booking->cancellation_reason }}</dd>
                            @endif
                            @if($booking->status === 'no_show')
                                <dt class="text-base-content/60">No-show</dt>
                                <dd class="text-error">déclaré le {{ $booking->no_show_at?->format('d/m/Y à H:i') }}</dd>
                            @endif
                        </dl>
                        @if($booking->message)
                            <div class="mt-3 rounded-box bg-base-200 p-3 text-sm">
                                <div class="text-xs text-base-content/60 mb-1">Message du client</div>
                                {{ $booking->message }}
                            </div>
                        @endif
                    </div>
                </div>

                <div class="card bg-base-100 border border-base-300">
                    <div class="card-body">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="card-title text-base">Client</h3>
                            @if($booking->guest)
                                <a href="{{ route('admin.guests.show', $booking->guest) }}" class="link link-hover text-sm">
                                    Fiche client · {{ $booking->guest->bookingRequests->count() }} réservation(s)
                                </a>
                            @endif
                        </div>
                        <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-2 text-sm">
                            <dt class="text-base-content/60">Nom</dt>
                            <dd>{{ $booking->name }}</dd>
                            <dt class="text-base-content/60">Téléphone</dt>
                            <dd>{{ $booking->phone }}</dd>
                            <dt class="text-base-content/60">Email</dt>
                            <dd class="break-all">{{ $booking->email ?: '—' }}</dd>
                            <dt class="text-base-content/60">Nationalité</dt>
                            <dd>{{ $booking->guest_nationality ?: '—' }}</dd>
                            <dt class="text-base-content/60">Pièce d'identité</dt>
                            <dd>
                                @if($booking->guest_id_number)
                                    {{ config("reservations.id_types.{$booking->guest_id_type}") }} n° {{ $booking->guest_id_number }}
                                @else
                                    <span class="text-warning">Non renseignée</span>
                                @endif
                            </dd>
                        </dl>
                    </div>
                </div>
            </div>

            <div class="card bg-base-100 border border-base-300">
                <div class="card-body">
                    <h3 class="card-title text-base">Notes et incidents</h3>

                    <form method="POST" action="{{ route('admin.notes.store', $booking) }}" class="space-y-3" x-data="{ type: @js(old('type', 'note')) }">
                        @csrf
                        <div class="flex flex-wrap items-end gap-3">
                            <div class="join">
                                @foreach(config('reservations.note_types') as $key => $label)
                                    <input class="join-item btn btn-sm" type="radio" name="type" value="{{ $key }}" aria-label="{{ $label }}" x-model="type">
                                @endforeach
                            </div>
                            <select name="category" class="select select-sm w-56" x-show="type === 'incident'" x-cloak aria-label="Catégorie d'incident">
                                <option value="">Catégorie…</option>
                                @foreach(config('reservations.incident_categories') as $key => $label)
                                    <option value="{{ $key }}" @selected(old('category') === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <x-rich-text-editor name="body" :value="old('body', '')" placeholder="Ex. : client arrivé tard, demande un lit bébé ; ou détail d'un incident…" />
                        <button type="submit" class="btn btn-sm btn-primary">Enregistrer</button>
                    </form>

                    @if($booking->notes->isNotEmpty())
                        <ul class="mt-6 space-y-4">
                            @foreach($booking->notes as $note)
                                <li class="rounded-box border p-4 {{ $note->isIncident() ? 'border-error/40 bg-error/5' : 'border-base-300' }}">
                                    <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                                        <div class="flex items-center gap-2 text-sm">
                                            @if($note->isIncident())
                                                <span class="badge badge-error badge-sm">Incident · {{ $note->categoryLabel() }}</span>
                                            @else
                                                <span class="badge badge-ghost badge-sm">Note</span>
                                            @endif
                                            <span class="text-base-content/60">{{ $note->author?->name ?? 'Système' }} · {{ $note->created_at->format('d/m/Y H:i') }}</span>
                                        </div>
                                        @if($isManager || $note->user_id === auth()->id())
                                            <form method="POST" action="{{ route('admin.notes.destroy', [$booking, $note]) }}" onsubmit="return confirm('Supprimer cette note ?')">
                                                @csrf
                                                @method('delete')
                                                <button type="submit" class="btn btn-ghost btn-xs" aria-label="Supprimer la note">Supprimer</button>
                                            </form>
                                        @endif
                                    </div>
                                    <div class="prose prose-sm max-w-none">{!! $note->body !!}</div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>

            <div class="card bg-base-100 border border-base-300">
                <div class="card-body">
                    <h3 class="card-title text-base">Historique</h3>
                    <ul class="timeline timeline-vertical timeline-compact">
                        @foreach($booking->statusChanges as $change)
                            <li>
                                @unless($loop->first)<hr>@endunless
                                <div class="timeline-middle">
                                    <span class="block w-2.5 h-2.5 rounded-full {{ $loop->first ? 'bg-accent' : 'bg-base-300' }}"></span>
                                </div>
                                <div class="timeline-end mb-4 text-sm">
                                    <div>
                                        @if($change->from_status !== $change->to_status)
                                            <x-booking-status-badge :status="$change->to_status" class="badge-sm" />
                                        @endif
                                        {{ $change->note }}
                                    </div>
                                    <div class="text-xs text-base-content/60">{{ $change->created_at->format('d/m/Y H:i') }} · {{ $change->user?->name ?? 'Site web' }}</div>
                                </div>
                                @unless($loop->last)<hr>@endunless
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>

        <div class="space-y-6">
            <div class="card bg-base-100 border border-base-300">
                <div class="card-body">
                    <h3 class="card-title text-base">Montants</h3>
                    <dl class="space-y-1.5 text-sm">
                        <div class="flex justify-between"><dt class="text-base-content/60">Séjour</dt><dd>{{ $money($booking->total_amount) }}</dd></div>
                        @if($booking->discount_amount > 0)
                            <div class="flex justify-between"><dt class="text-base-content/60">Remise</dt><dd>− {{ $money($booking->discount_amount) }}</dd></div>
                        @endif
                        @if($booking->extrasTotal() > 0)
                            <div class="flex justify-between"><dt class="text-base-content/60">Extras</dt><dd>+ {{ $money($booking->extrasTotal()) }}</dd></div>
                        @endif
                        <div class="flex justify-between font-semibold"><dt>Total dû</dt><dd>{{ $money($due) }}</dd></div>
                        <div class="flex justify-between"><dt class="text-base-content/60">Acompte demandé</dt><dd>{{ $money($booking->deposit_amount) }}</dd></div>
                        <div class="flex justify-between"><dt class="text-base-content/60">Encaissé</dt><dd class="text-success">{{ $money($paid) }}</dd></div>
                        <div class="flex justify-between text-base font-semibold border-t border-base-300 pt-2 mt-2">
                            <dt>Solde</dt>
                            <dd class="{{ ($balance ?? 0) > 0 ? 'text-error' : 'text-success' }}">{{ $money($balance) }}</dd>
                        </div>
                    </dl>
                    @if($due)
                        <progress class="progress progress-success w-full mt-2" value="{{ $progress }}" max="100" aria-label="Part encaissée : {{ $progress }} %"></progress>
                    @endif
                    @if($due === null)
                        <div role="alert" class="alert alert-warning text-sm mt-2"><span>Aucun tarif défini : renseignez le montant via « Modifier ».</span></div>
                    @endif
                </div>
            </div>

            @if($billable)
                <div class="card bg-base-100 border border-base-300">
                    <div class="card-body">
                        <h3 class="card-title text-base">Extras du séjour</h3>

                        @if($booking->charges->isEmpty())
                            <p class="text-sm text-base-content/60">Aucun extra (restaurant, bar, blanchisserie…).</p>
                        @else
                            <ul class="divide-y divide-base-200">
                                @foreach($booking->charges as $charge)
                                    <li class="py-2 flex items-start justify-between gap-2 text-sm">
                                        <div class="min-w-0">
                                            <div class="font-medium">{{ $money($charge->amount) }} <span class="font-normal text-base-content/70">· {{ $charge->description }}</span></div>
                                            <div class="text-xs text-base-content/60">
                                                {{ $charge->charged_on->format('d/m/Y') }} · {{ $charge->categoryLabel() }}
                                                @if($charge->quantity > 1) · {{ $charge->quantity }} × {{ $money($charge->unit_price) }} @endif
                                                · {{ $charge->author?->name }}
                                            </div>
                                        </div>
                                        @if($isManager)
                                            <form method="POST" action="{{ route('admin.charges.destroy', [$booking, $charge]) }}" onsubmit="return confirm('Supprimer cet extra ? L\'opération sera tracée dans l\'historique.')">
                                                @csrf
                                                @method('delete')
                                                <button type="submit" class="btn btn-ghost btn-xs text-error" aria-label="Supprimer l'extra {{ $charge->description }}">Suppr.</button>
                                            </form>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        @endif

                        <form method="POST" action="{{ route('admin.charges.store', $booking) }}" class="mt-4 space-y-2 border-t border-base-300 pt-4">
                            @csrf
                            <div class="grid grid-cols-2 gap-2">
                                <fieldset class="fieldset py-0">
                                    <legend class="fieldset-legend pt-0">Catégorie</legend>
                                    <select name="category" class="select select-sm w-full" required>
                                        @foreach(config('reservations.charge_categories') as $key => $label)
                                            <option value="{{ $key }}" @selected(old('category') === $key)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </fieldset>
                                <fieldset class="fieldset py-0">
                                    <legend class="fieldset-legend pt-0">Date</legend>
                                    <input type="date" name="charged_on" required max="{{ now()->toDateString() }}" class="input input-sm w-full" value="{{ old('charged_on', now()->toDateString()) }}">
                                </fieldset>
                            </div>
                            <fieldset class="fieldset py-0">
                                <legend class="fieldset-legend pt-0">Désignation</legend>
                                <input type="text" name="description" required maxlength="255" class="input input-sm w-full" placeholder="Ex. : dîner 2 couverts, 3 bières…" value="{{ old('description') }}">
                            </fieldset>
                            <div class="grid grid-cols-[5rem_1fr] gap-2">
                                <fieldset class="fieldset py-0">
                                    <legend class="fieldset-legend pt-0">Qté</legend>
                                    <input type="number" name="quantity" min="1" max="999" step="1" required class="input input-sm w-full" value="{{ old('quantity', 1) }}">
                                </fieldset>
                                <fieldset class="fieldset py-0">
                                    <legend class="fieldset-legend pt-0">Prix unitaire (FCFA)</legend>
                                    <input type="number" name="unit_price" min="1" step="1" required class="input input-sm w-full" value="{{ old('unit_price') }}">
                                </fieldset>
                            </div>
                            <button type="submit" class="btn btn-sm btn-outline w-full">Ajouter l'extra</button>
                        </form>
                    </div>
                </div>
            @endif

            <div class="card bg-base-100 border border-base-300">
                <div class="card-body">
                    <h3 class="card-title text-base">Encaissements</h3>

                    @if($booking->payments->isEmpty())
                        <p class="text-sm text-base-content/60">Aucun encaissement.</p>
                    @else
                        <ul class="divide-y divide-base-200">
                            @foreach($booking->payments as $payment)
                                <li class="py-2 flex items-start justify-between gap-2 text-sm">
                                    <div class="min-w-0">
                                        <div class="font-medium {{ $payment->isRefund() ? 'text-error' : '' }}">
                                            {{ $payment->isRefund() ? '− ' : '' }}{{ $money($payment->amount) }}
                                        </div>
                                        <div class="text-xs text-base-content/60">
                                            {{ $payment->paid_at->format('d/m/Y') }} · {{ $payment->methodLabel() }}{{ $payment->isRefund() ? ' · remboursement' : '' }}
                                            @if($payment->reference) · {{ $payment->reference }} @endif
                                        </div>
                                        <div class="text-xs text-base-content/50">{{ $payment->receiptNumber() }} · {{ $payment->receiver?->name }}</div>
                                    </div>
                                    <div class="flex gap-1 shrink-0">
                                        <a href="{{ route('admin.payments.receipt', [$booking, $payment]) }}" class="btn btn-ghost btn-xs" aria-label="Télécharger le reçu {{ $payment->receiptNumber() }}">Reçu</a>
                                        @if($isManager)
                                            <form method="POST" action="{{ route('admin.payments.destroy', [$booking, $payment]) }}" onsubmit="return confirm('Supprimer cet encaissement ? L\'opération sera tracée dans l\'historique.')">
                                                @csrf
                                                @method('delete')
                                                <button type="submit" class="btn btn-ghost btn-xs text-error" aria-label="Supprimer l'encaissement">Suppr.</button>
                                            </form>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    @unless(in_array($booking->status, ['refused'], true))
                        <form method="POST" action="{{ route('admin.payments.store', $booking) }}" class="mt-4 space-y-2 border-t border-base-300 pt-4">
                            @csrf
                            @if($isManager)
                                <div class="join w-full">
                                    <input class="join-item btn btn-sm flex-1" type="radio" name="type" value="payment" aria-label="Encaissement" @checked(old('type', 'payment') === 'payment')>
                                    <input class="join-item btn btn-sm flex-1" type="radio" name="type" value="refund" aria-label="Remboursement" @checked(old('type') === 'refund')>
                                </div>
                            @else
                                <input type="hidden" name="type" value="payment">
                            @endif

                            <div class="grid grid-cols-2 gap-2">
                                <fieldset class="fieldset py-0">
                                    <legend class="fieldset-legend pt-0">Montant (FCFA)</legend>
                                    <input type="number" name="amount" min="1" step="1" required class="input input-sm w-full"
                                           value="{{ old('amount', ($balance ?? 0) > 0 ? (int) $balance : '') }}">
                                </fieldset>
                                <fieldset class="fieldset py-0">
                                    <legend class="fieldset-legend pt-0">Date</legend>
                                    <input type="date" name="paid_at" required max="{{ now()->toDateString() }}" class="input input-sm w-full" value="{{ old('paid_at', now()->toDateString()) }}">
                                </fieldset>
                            </div>
                            <fieldset class="fieldset py-0">
                                <legend class="fieldset-legend pt-0">Mode</legend>
                                <select name="method" class="select select-sm w-full" required>
                                    @foreach(config('reservations.payment_methods') as $key => $label)
                                        <option value="{{ $key }}" @selected(old('method') === $key)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </fieldset>
                            <fieldset class="fieldset py-0">
                                <legend class="fieldset-legend pt-0">Référence transaction (optionnel)</legend>
                                <input type="text" name="reference" maxlength="100" class="input input-sm w-full" placeholder="ID MoMo / OM, n° de virement…" value="{{ old('reference') }}">
                            </fieldset>
                            <button type="submit" class="btn btn-sm btn-primary w-full">Enregistrer l'encaissement</button>
                        </form>
                    @endunless
                </div>
            </div>
        </div>
    </div>

    <dialog id="cancel-modal" class="modal">
        <div class="modal-box">
            <h3 class="font-semibold text-lg mb-4">Annuler la réservation {{ $booking->reference }}</h3>
            <form method="POST" action="{{ route('admin.booking-requests.update', $booking) }}" class="space-y-3">
                @csrf
                @method('patch')
                <input type="hidden" name="status" value="cancelled">
                <fieldset class="fieldset">
                    <legend class="fieldset-legend">Qui annule ?</legend>
                    @foreach(config('reservations.cancelled_by') as $key => $label)
                        <label class="label gap-2 text-base-content">
                            <input type="radio" name="cancelled_by" value="{{ $key }}" class="radio radio-sm" required @checked($loop->first)>
                            {{ $label }}
                        </label>
                    @endforeach
                </fieldset>
                <fieldset class="fieldset">
                    <legend class="fieldset-legend">Motif</legend>
                    <input type="text" name="cancellation_reason" class="input w-full" required maxlength="255" placeholder="Ex. : changement de programme, voyage reporté…">
                </fieldset>
                @if($paid > 0)
                    <div role="alert" class="alert alert-info text-sm"><span>{{ $money($paid) }} ont été encaissés. Selon vos conditions d'annulation, enregistrez ensuite un remboursement si nécessaire.</span></div>
                @endif
                <div class="modal-action">
                    <button type="button" class="btn btn-ghost" onclick="this.closest('dialog').close()">Retour</button>
                    <button type="submit" class="btn btn-error">Confirmer l'annulation</button>
                </div>
            </form>
        </div>
        <form method="dialog" class="modal-backdrop"><button aria-label="Fermer">Fermer</button></form>
    </dialog>

    <dialog id="checkin-modal" class="modal">
        <div class="modal-box">
            <h3 class="font-semibold text-lg mb-1">Arrivée de {{ $booking->name }}</h3>
            <p class="text-sm text-base-content/60 mb-4">Complétez l'identité pour le registre des séjours.</p>
            <form method="POST" action="{{ route('admin.booking-requests.update', $booking) }}" class="space-y-3">
                @csrf
                @method('patch')
                <input type="hidden" name="status" value="checked_in">
                <fieldset class="fieldset">
                    <legend class="fieldset-legend">Nationalité</legend>
                    <input type="text" name="guest_nationality" class="input w-full" value="{{ $booking->guest_nationality ?? 'Camerounaise' }}" maxlength="100">
                </fieldset>
                <div class="grid grid-cols-2 gap-3">
                    <fieldset class="fieldset">
                        <legend class="fieldset-legend">Pièce</legend>
                        <select name="guest_id_type" class="select w-full">
                            @foreach(config('reservations.id_types') as $key => $label)
                                <option value="{{ $key }}" @selected($booking->guest_id_type === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </fieldset>
                    <fieldset class="fieldset">
                        <legend class="fieldset-legend">Numéro</legend>
                        <input type="text" name="guest_id_number" class="input w-full" value="{{ $booking->guest_id_number }}" maxlength="100">
                    </fieldset>
                </div>
                @if(($balance ?? 0) > 0)
                    <div role="alert" class="alert alert-warning text-sm"><span>Solde restant : {{ $money($balance) }}. Pensez à l'encaisser.</span></div>
                @endif
                <div class="modal-action">
                    <button type="button" class="btn btn-ghost" onclick="this.closest('dialog').close()">Retour</button>
                    <button type="submit" class="btn btn-primary">Enregistrer l'arrivée</button>
                </div>
            </form>
        </div>
        <form method="dialog" class="modal-backdrop"><button aria-label="Fermer">Fermer</button></form>
    </dialog>
</x-app-layout>
