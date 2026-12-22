<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * Prices are set and paid in FCFA (XAF). Foreign visitors can see the equivalent in
 * euros or US dollars:
 * - EUR: fixed legal parity of the CFA franc, 1 EUR = 655.957 XAF, so the amount is exact;
 * - USD: floating, rate entered by the manager in the settings (shown with its date).
 */
final class Currency
{
    public const XAF = 'XAF';
    public const EUR = 'EUR';
    public const USD = 'USD';

    /** Official, fixed since 1999 (BEAC / French Treasury guarantee). */
    public const EUR_PARITY = 655.957;

    public const SESSION_KEY = 'currency';

    /** Currencies the visitor can pick (USD only once the manager has set a rate). */
    public static function available(): array
    {
        return array_values(array_filter([self::XAF, self::EUR, self::usdRate() ? self::USD : null]));
    }

    public static function selected(): string
    {
        $chosen = session(self::SESSION_KEY);

        return in_array($chosen, self::available(), true) ? $chosen : self::XAF;
    }

    public static function usdRate(): ?float
    {
        $rate = (float) config('hotel.usd_rate');

        return $rate > 0 ? $rate : null;
    }

    public static function usdRateDate(): ?Carbon
    {
        $date = config('hotel.usd_rate_updated_at');

        return $date ? Carbon::parse($date) : null;
    }

    /** Amount in the target currency, rounded to the cent (null if not convertible). */
    public static function convert(float $xaf, string $to): ?float
    {
        return match ($to) {
            self::EUR => round($xaf / self::EUR_PARITY, 2),
            self::USD => self::usdRate() ? round($xaf / self::usdRate(), 2) : null,
            default => round($xaf),
        };
    }

    public static function format(float $amount, string $currency, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        if ($currency === self::XAF) {
            return number_format($amount, 0, ',', ' ').' FCFA';
        }

        $symbol = $currency === self::EUR ? '€' : '$';

        return $locale === 'fr'
            ? number_format($amount, 2, ',', ' ').' '.$symbol
            : $symbol.number_format($amount, 2, '.', ',');
    }

    /** "45,73 €" (exact) or "≈ $50.12" (USD, indicative), in the visitor's currency; null when FCFA is selected. */
    public static function secondary(?float $xaf, ?string $currency = null): ?string
    {
        $currency ??= self::selected();
        if ($xaf === null || $currency === self::XAF) {
            return null;
        }

        $converted = self::convert($xaf, $currency);
        if ($converted === null) {
            return null;
        }

        return ($currency === self::USD ? '≈ ' : '').self::format($converted, $currency);
    }

    /** Short explanation shown near converted prices. */
    public static function note(?string $currency = null): ?string
    {
        $currency ??= self::selected();

        return match ($currency) {
            self::EUR => __('Paiement en FCFA. Montant en euros exact à la parité fixe 1 € = 655,957 FCFA.'),
            self::USD => __('Paiement en FCFA. Montant en dollars indicatif, au taux de 1 $ = :rate FCFA du :date.', [
                'rate' => number_format((float) self::usdRate(), 2, ',', ' '),
                'date' => self::usdRateDate()?->format('d/m/Y') ?? '—',
            ]),
            default => null,
        };
    }
}
