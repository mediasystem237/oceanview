<?php

namespace App\Reports;

use App\Models\BookingRequest;
use Carbon\CarbonImmutable;

/**
 * A report is computed once into a neutral structure (summary + tables)
 * that the HTML page, the Excel export and the PDF export all render.
 * Money cells are raw numbers in columns whose heading ends with "(FCFA)".
 */
abstract class Report
{
    /** Period is [from, to] inclusive, as chosen by the user. */
    public function __construct(
        protected CarbonImmutable $from,
        protected CarbonImmutable $to,
    ) {
    }

    abstract public static function key(): string;

    abstract public static function title(): string;

    abstract public static function description(): string;

    public static function managerOnly(): bool
    {
        return true;
    }

    /**
     * @return array{
     *     summary: array<string, string|int|float>,
     *     tables: array<int, array{title: string, headings: array<int, string>, rows: array<int, array<int, mixed>>, empty?: string}>
     * }
     */
    abstract public function build(): array;

    public function from(): CarbonImmutable
    {
        return $this->from;
    }

    public function to(): CarbonImmutable
    {
        return $this->to;
    }

    public function periodLabel(): string
    {
        return 'Du '.$this->from->format('d/m/Y').' au '.$this->to->format('d/m/Y');
    }

    /** Exclusive upper bound for [from, to) date comparisons on stays. */
    protected function toExclusive(): string
    {
        return $this->to->addDay()->toDateString();
    }

    protected function days(): int
    {
        return (int) $this->from->diffInDays($this->to) + 1;
    }

    /** Share of the accommodation price (extras excluded) that belongs to the given window. */
    protected function proratedRevenue(BookingRequest $booking, string $from, string $to): float
    {
        $due = $booking->accommodationDue();
        $nights = $booking->nights();

        if (! $due || $nights === 0) {
            return 0.0;
        }

        return $due * $booking->nightsWithin($from, $to) / $nights;
    }

    protected static function percent(float $value): string
    {
        return number_format($value * 100, 1, ',', ' ').' %';
    }

    protected static function money(float $value): string
    {
        return number_format($value, 0, ',', ' ').' FCFA';
    }
}
