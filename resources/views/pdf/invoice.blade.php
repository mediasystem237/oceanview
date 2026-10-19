@php
    $money = fn ($value) => number_format((float) $value, 0, ',', ' ').' FCFA';
    $companyId = config('legal.company_id');
    $companyName = config('legal.company_name');
    $hasLegalIdentity = ! str_starts_with((string) $companyId, '[');
    $extrasByCategory = $booking->charges->groupBy('category');
    $balance = $booking->balance();
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>{{ $number }}</title>
</head>
<body>
    @include('pdf._header')

    <table style="width: 100%; margin-bottom: 6px;">
        <tr>
            <td style="vertical-align: top;">
                <h1>{{ $final ? 'Facture' : 'Facture proforma' }}</h1>
                <div class="muted">N° {{ $number }} — {{ now()->format('d/m/Y') }}</div>
                @unless($final)
                    <div class="accent" style="margin-top: 4px;">Document provisoire : la facture définitive est émise au départ.</div>
                @endunless
            </td>
            <td style="vertical-align: top; width: 45%;">
                <div style="border: 1px solid #e8dcc5; padding: 8px;">
                    <strong>{{ $booking->name }}</strong><br>
                    {{ $booking->phone }}@if($booking->email)<br>{{ $booking->email }}@endif
                    <br><span class="muted">Réservation {{ $booking->reference }}</span>
                </div>
            </td>
        </tr>
    </table>

    <h2>Séjour</h2>
    <div>
        {{ $booking->unit->getTranslation('name', 'fr') }} — du {{ $booking->check_in->format('d/m/Y') }} au {{ $booking->check_out->format('d/m/Y') }}
        ({{ $booking->nights() }} nuit(s), {{ $booking->guests }} personne(s))
    </div>

    <h2>Détail</h2>
    <table class="data">
        <thead>
            <tr>
                <th>Désignation</th>
                <th class="right" style="width: 10%;">Qté</th>
                <th class="right" style="width: 18%;">Prix unitaire</th>
                <th class="right" style="width: 18%;">Montant</th>
            </tr>
        </thead>
        <tbody>
            @foreach($accommodationLines as $line)
                <tr>
                    <td>{{ $line['label'] }}</td>
                    <td class="right">{{ $line['quantity'] }} nuit(s)</td>
                    <td class="right">{{ $line['price'] !== null ? $money($line['price']) : '—' }}</td>
                    <td class="right">{{ $money($line['amount']) }}</td>
                </tr>
            @endforeach
            @if($booking->discount_amount > 0)
                <tr>
                    <td>{{ $discountLabel }}</td>
                    <td></td>
                    <td></td>
                    <td class="right negative">− {{ $money($booking->discount_amount) }}</td>
                </tr>
            @endif
            <tr class="total">
                <td colspan="3">Sous-total hébergement</td>
                <td class="right">{{ $money($booking->accommodationDue()) }}</td>
            </tr>

            @foreach($extrasByCategory as $category => $charges)
                @foreach($charges as $charge)
                    <tr>
                        <td>{{ $charge->categoryLabel() }} — {{ $charge->description }} <span class="muted">({{ $charge->charged_on->format('d/m') }})</span></td>
                        <td class="right">{{ $charge->quantity }}</td>
                        <td class="right">{{ $money($charge->unit_price) }}</td>
                        <td class="right">{{ $money($charge->amount) }}</td>
                    </tr>
                @endforeach
            @endforeach
            @if($booking->charges->isNotEmpty())
                <tr class="total">
                    <td colspan="3">Sous-total extras</td>
                    <td class="right">{{ $money($booking->extrasTotal()) }}</td>
                </tr>
            @endif
        </tbody>
    </table>

    <table class="data" style="margin-top: 10px; width: 50%; margin-left: 50%;">
        <tr class="total"><td>Total</td><td class="right" style="font-size: 12px;">{{ $money($booking->amountDue()) }}</td></tr>
        @foreach($booking->payments as $payment)
            <tr>
                <td>{{ $payment->isRefund() ? 'Remboursement' : 'Réglé' }} le {{ $payment->paid_at->format('d/m/Y') }} ({{ $payment->methodLabel() }})</td>
                <td class="right {{ $payment->isRefund() ? '' : 'negative' }}">{{ $payment->isRefund() ? '+ ' : '− ' }}{{ $money($payment->amount) }}</td>
            </tr>
        @endforeach
        <tr class="total">
            <td>{{ $balance > 0 ? 'Reste à payer' : 'Soldé' }}</td>
            <td class="right">{{ $money(max(0, $balance)) }}</td>
        </tr>
    </table>

    <p style="margin-top: 24px;" class="muted">
        Montants en francs CFA (XAF).
        @if($hasLegalIdentity) {{ $companyName }} — {{ $companyId }}. @endif
        Merci pour votre séjour. — {{ config('hotel.name') }}
    </p>
</body>
</html>
