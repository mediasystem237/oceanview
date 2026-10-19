<?php

namespace App\Reports;

use App\Models\BookingCharge;
use App\Models\BookingRequest;
use App\Models\Payment;

class FinancialReport extends Report
{
    public static function key(): string
    {
        return 'financier';
    }

    public static function title(): string
    {
        return 'Financier';
    }

    public static function description(): string
    {
        return 'Encaissements par mode de paiement, remboursements, extras et reste à encaisser.';
    }

    public function build(): array
    {
        $payments = Payment::with(['bookingRequest', 'receiver'])
            ->whereBetween('paid_at', [$this->from->toDateString(), $this->to->toDateString()])
            ->orderBy('paid_at')
            ->orderBy('id')
            ->get();

        $received = (float) $payments->where('type', Payment::TYPE_PAYMENT)->sum('amount');
        $refunded = (float) $payments->where('type', Payment::TYPE_REFUND)->sum('amount');

        $byMethod = collect(config('reservations.payment_methods'))->map(function ($label, $method) use ($payments) {
            $methodPayments = $payments->where('method', $method);
            $in = (float) $methodPayments->where('type', Payment::TYPE_PAYMENT)->sum('amount');
            $out = (float) $methodPayments->where('type', Payment::TYPE_REFUND)->sum('amount');

            return [$label, $methodPayments->count(), $in, $out, $in - $out];
        })->filter(fn ($row) => $row[1] > 0)->values();

        $byMethod->push(['Total', $payments->count(), $received, $refunded, $received - $refunded]);

        $outstanding = BookingRequest::with(['unit', 'payments'])
            ->occupied()
            ->where('check_in', '<=', $this->to->toDateString())
            ->orderBy('check_in')
            ->get()
            ->filter(fn (BookingRequest $b) => ($b->balance() ?? 0) > 0);

        $from = $this->from->toDateString();
        $to = $this->toExclusive();
        $revenue = BookingRequest::occupied()->overlapping($from, $to)->get()
            ->sum(fn ($b) => $this->proratedRevenue($b, $from, $to));

        $charges = BookingCharge::whereBetween('charged_on', [$this->from->toDateString(), $this->to->toDateString()])
            ->whereHas('bookingRequest', fn ($q) => $q->occupied())
            ->get();
        $extras = (float) $charges->sum('amount');
        $byCategory = collect(config('reservations.charge_categories'))
            ->map(fn ($label, $category) => [$label, $charges->where('category', $category)->count(), (float) $charges->where('category', $category)->sum('amount')])
            ->filter(fn ($row) => $row[1] > 0)
            ->values();
        if ($byCategory->isNotEmpty()) {
            $byCategory->push(['Total', $charges->count(), $extras]);
        }

        return [
            'summary' => [
                'Encaissé' => self::money($received),
                'Remboursé' => self::money($refunded),
                'Encaissement net' => self::money($received - $refunded),
                'Chiffre d\'affaires hébergement de la période' => self::money($revenue),
                'Extras facturés sur la période' => self::money($extras),
                'Reste à encaisser' => self::money($outstanding->sum(fn ($b) => $b->balance())),
                'Réservations avec solde dû' => $outstanding->count(),
            ],
            'tables' => [
                [
                    'title' => 'Encaissements par mode de paiement',
                    'headings' => ['Mode de paiement', 'Opérations', 'Encaissé (FCFA)', 'Remboursé (FCFA)', 'Net (FCFA)'],
                    'rows' => $byMethod->all(),
                    'empty' => 'Aucun encaissement sur la période.',
                ],
                [
                    'title' => 'Détail des encaissements',
                    'headings' => ['Date', 'Reçu', 'Réservation', 'Client', 'Mode', 'Référence transaction', 'Saisi par', 'Montant (FCFA)'],
                    'rows' => $payments->map(fn (Payment $p) => [
                        $p->paid_at->format('d/m/Y'),
                        $p->receiptNumber(),
                        $p->bookingRequest->reference,
                        $p->bookingRequest->name,
                        $p->methodLabel().($p->isRefund() ? ' (remboursement)' : ''),
                        $p->reference ?? '',
                        $p->receiver?->name ?? '',
                        $p->signedAmount(),
                    ])->all(),
                    'empty' => 'Aucun encaissement sur la période.',
                ],
                [
                    'title' => 'Extras par catégorie',
                    'headings' => ['Catégorie', 'Lignes', 'Montant (FCFA)'],
                    'rows' => $byCategory->all(),
                    'empty' => 'Aucun extra facturé sur la période.',
                ],
                [
                    'title' => 'Reste à encaisser',
                    'headings' => ['Réservation', 'Client', 'Téléphone', 'Hébergement', 'Arrivée', 'Départ', 'Statut', 'Dû (FCFA)', 'Payé (FCFA)', 'Solde (FCFA)'],
                    'rows' => $outstanding->map(fn (BookingRequest $b) => [
                        $b->reference,
                        $b->name,
                        $b->phone,
                        $b->unit->getTranslation('name', 'fr'),
                        $b->check_in->format('d/m/Y'),
                        $b->check_out->format('d/m/Y'),
                        $b->statusLabel(),
                        $b->amountDue(),
                        $b->amountPaid(),
                        $b->balance(),
                    ])->values()->all(),
                    'empty' => 'Aucun solde dû.',
                ],
            ],
        ];
    }
}
