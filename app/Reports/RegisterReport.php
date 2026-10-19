<?php

namespace App\Reports;

use App\Models\BookingRequest;

class RegisterReport extends Report
{
    public static function key(): string
    {
        return 'registre';
    }

    public static function title(): string
    {
        return 'Registre des séjours';
    }

    public static function description(): string
    {
        return 'Clients effectivement hébergés (fiche de police) : identité, arrivée, départ.';
    }

    public static function managerOnly(): bool
    {
        return false;
    }

    public function build(): array
    {
        $from = $this->from->toDateString();
        $to = $this->toExclusive();

        $stays = BookingRequest::with('unit')
            ->whereIn('status', [BookingRequest::STATUS_CHECKED_IN, BookingRequest::STATUS_CHECKED_OUT])
            ->overlapping($from, $to)
            ->orderBy('checked_in_at')
            ->get();

        $missingId = $stays->filter(fn ($b) => blank($b->guest_id_number))->count();

        return [
            'summary' => [
                'Séjours' => $stays->count(),
                'Personnes hébergées' => $stays->sum('guests'),
                'Nuitées sur la période' => $stays->sum(fn ($b) => $b->nightsWithin($from, $to)),
                'Toujours présents' => $stays->where('status', BookingRequest::STATUS_CHECKED_IN)->count(),
                'Pièce d\'identité manquante' => $missingId,
            ],
            'tables' => [
                [
                    'title' => 'Registre',
                    'headings' => ['Réservation', 'Nom', 'Nationalité', 'Pièce', 'Numéro', 'Téléphone', 'Hébergement', 'Pers.', 'Arrivée', 'Départ', 'Nuits'],
                    'rows' => $stays->map(fn (BookingRequest $b) => [
                        $b->reference,
                        $b->name,
                        $b->guest_nationality ?? '',
                        $b->guest_id_type ? config("reservations.id_types.{$b->guest_id_type}") : '',
                        $b->guest_id_number ?? '',
                        $b->phone,
                        $b->unit->getTranslation('name', 'fr'),
                        $b->guests,
                        ($b->checked_in_at ?? $b->check_in)->format('d/m/Y H:i'),
                        $b->checked_out_at ? $b->checked_out_at->format('d/m/Y H:i') : $b->check_out->format('d/m/Y').' (prévu)',
                        $b->nights(),
                    ])->values()->all(),
                    'empty' => 'Aucun séjour enregistré sur la période.',
                ],
            ],
        ];
    }
}
