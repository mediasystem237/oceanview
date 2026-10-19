<?php

namespace App\Reports;

use App\Models\BookingRequest;
use App\Models\Unit;
use Carbon\CarbonImmutable;

class OccupancyReport extends Report
{
    public static function key(): string
    {
        return 'occupation';
    }

    public static function title(): string
    {
        return 'Occupation';
    }

    public static function description(): string
    {
        return 'Taux d\'occupation, nuitées vendues, prix moyen et durée de séjour.';
    }

    public function build(): array
    {
        $from = $this->from->toDateString();
        $to = $this->toExclusive();

        $units = Unit::orderBy('type')->orderBy('id')->get();
        $stays = BookingRequest::with(['payments'])->occupied()->overlapping($from, $to)->get();
        $days = $this->days();

        $unitRows = $units->map(function (Unit $unit) use ($stays, $from, $to, $days) {
            $unitStays = $stays->where('unit_id', $unit->id);
            $sold = $unitStays->sum(fn ($b) => $b->nightsWithin($from, $to));
            $revenue = $unitStays->sum(fn ($b) => $this->proratedRevenue($b, $from, $to));

            return [
                $unit->getTranslation('name', 'fr'),
                $unit->typeLabel('fr'),
                $days,
                $sold,
                self::percent($days ? $sold / $days : 0),
                round($revenue),
                $sold ? round($revenue / $sold) : 0,
            ];
        });

        $available = $days * $units->count();
        $sold = $unitRows->sum(fn ($row) => $row[3]);
        $revenue = $unitRows->sum(fn ($row) => $row[5]);
        $arrivals = $stays->filter(fn ($b) => $b->check_in->betweenIncluded($this->from, $this->to));

        $unitRows->push(['Total', '', $available, $sold, self::percent($available ? $sold / $available : 0), $revenue, $sold ? round($revenue / $sold) : 0]);

        return [
            'summary' => [
                'Taux d\'occupation' => self::percent($available ? $sold / $available : 0),
                'Nuitées vendues' => $sold.' / '.$available,
                'Chiffre d\'affaires hébergement' => self::money($revenue),
                'Prix moyen par nuit (ADR)' => self::money($sold ? $revenue / $sold : 0),
                'Revenu par unité disponible (RevPAR)' => self::money($available ? $revenue / $available : 0),
                'Arrivées sur la période' => $arrivals->count(),
                'Durée moyenne de séjour' => number_format((float) ($arrivals->avg(fn ($b) => $b->nights()) ?? 0), 1, ',', ' ').' nuit(s)',
            ],
            'tables' => [
                [
                    'title' => 'Par hébergement',
                    'headings' => ['Hébergement', 'Type', 'Nuits disponibles', 'Nuits vendues', 'Occupation', 'Chiffre d\'affaires (FCFA)', 'Prix moyen / nuit (FCFA)'],
                    'rows' => $unitRows->all(),
                ],
                [
                    'title' => 'Par mois',
                    'headings' => ['Mois', 'Nuits disponibles', 'Nuits vendues', 'Occupation', 'Chiffre d\'affaires (FCFA)'],
                    'rows' => $this->monthlyRows($stays, $units->count()),
                ],
            ],
        ];
    }

    private function monthlyRows($stays, int $unitCount): array
    {
        $rows = [];
        $cursor = $this->from->startOfMonth();

        while ($cursor->lte($this->to)) {
            $start = CarbonImmutable::parse(max($cursor->toDateString(), $this->from->toDateString()));
            $end = CarbonImmutable::parse(min($cursor->endOfMonth()->toDateString(), $this->to->toDateString()));
            $windowFrom = $start->toDateString();
            $windowTo = $end->addDay()->toDateString();

            $available = ((int) $start->diffInDays($end) + 1) * $unitCount;
            $sold = $stays->sum(fn ($b) => $b->nightsWithin($windowFrom, $windowTo));
            $revenue = $stays->sum(fn ($b) => $this->proratedRevenue($b, $windowFrom, $windowTo));

            $rows[] = [
                ucfirst($cursor->locale('fr')->translatedFormat('F Y')),
                $available,
                $sold,
                self::percent($available ? $sold / $available : 0),
                round($revenue),
            ];

            $cursor = $cursor->addMonth()->startOfMonth();
        }

        return $rows;
    }
}
