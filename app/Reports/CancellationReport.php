<?php

namespace App\Reports;

use App\Models\BookingRequest;

class CancellationReport extends Report
{
    public static function key(): string
    {
        return 'annulations';
    }

    public static function title(): string
    {
        return 'No-shows et annulations';
    }

    public static function description(): string
    {
        return 'Volumes, taux, montants non perçus et motifs.';
    }

    public function build(): array
    {
        $from = $this->from->startOfDay();
        $to = $this->to->endOfDay();

        $lost = BookingRequest::with(['unit', 'payments'])
            ->where(fn ($q) => $q
                ->where(fn ($c) => $c->where('status', BookingRequest::STATUS_CANCELLED)->whereBetween('cancelled_at', [$from, $to]))
                ->orWhere(fn ($n) => $n->where('status', BookingRequest::STATUS_NO_SHOW)->whereBetween('no_show_at', [$from, $to])))
            ->orderBy('check_in')
            ->get();

        $cancelled = $lost->where('status', BookingRequest::STATUS_CANCELLED);
        $noShows = $lost->where('status', BookingRequest::STATUS_NO_SHOW);

        $expectedArrivals = BookingRequest::whereBetween('check_in', [$this->from->toDateString(), $this->to->toDateString()])
            ->whereNotIn('status', [BookingRequest::STATUS_REFUSED, BookingRequest::STATUS_PENDING])
            ->count();

        $notCollected = $lost->sum(fn ($b) => max(0, ($b->amountDue() ?? 0) - $b->amountPaid()));
        $kept = $lost->sum(fn ($b) => $b->amountPaid());

        $reasons = $cancelled
            ->groupBy(fn ($b) => trim((string) $b->cancellation_reason) ?: 'Non précisé')
            ->map(fn ($group, $reason) => [$reason, $group->count(), $group->sum(fn ($b) => $b->amountDue() ?? 0)])
            ->sortByDesc(fn ($row) => $row[1])
            ->values();

        return [
            'summary' => [
                'Annulations' => $cancelled->count(),
                'dont à la demande du client' => $cancelled->where('cancelled_by', 'guest')->count(),
                'dont par l\'établissement' => $cancelled->where('cancelled_by', 'hotel')->count(),
                'No-shows' => $noShows->count(),
                'Taux de no-show' => self::percent($expectedArrivals ? $noShows->count() / $expectedArrivals : 0),
                'Taux d\'annulation' => self::percent($expectedArrivals ? $cancelled->count() / $expectedArrivals : 0),
                'Montant non perçu' => self::money($notCollected),
                'Acomptes conservés (net)' => self::money($kept),
            ],
            'tables' => [
                [
                    'title' => 'Détail',
                    'headings' => ['Réservation', 'Client', 'Téléphone', 'Hébergement', 'Arrivée prévue', 'Statut', 'Date', 'Par', 'Motif', 'Dû (FCFA)', 'Conservé (FCFA)'],
                    'rows' => $lost->map(fn (BookingRequest $b) => [
                        $b->reference,
                        $b->name,
                        $b->phone,
                        $b->unit->getTranslation('name', 'fr'),
                        $b->check_in->format('d/m/Y'),
                        $b->statusLabel(),
                        ($b->cancelled_at ?? $b->no_show_at)?->format('d/m/Y') ?? '',
                        $b->cancelled_by ? config("reservations.cancelled_by.{$b->cancelled_by}") : '',
                        $b->cancellation_reason ?? '',
                        $b->amountDue() ?? 0,
                        $b->amountPaid(),
                    ])->values()->all(),
                    'empty' => 'Aucune annulation ni no-show sur la période.',
                ],
                [
                    'title' => 'Motifs d\'annulation',
                    'headings' => ['Motif', 'Nombre', 'Montant concerné (FCFA)'],
                    'rows' => $reasons->all(),
                    'empty' => 'Aucune annulation sur la période.',
                ],
            ],
        ];
    }
}
