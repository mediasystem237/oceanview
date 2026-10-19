@php
    $money = fn ($value) => number_format((float) $value, 0, ',', ' ').' FCFA';
    $isRefund = $payment->isRefund();
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>{{ $payment->receiptNumber() }}</title>
</head>
<body>
    @include('pdf._header')

    <h1>{{ $isRefund ? 'Reçu de remboursement' : 'Reçu de paiement' }}</h1>
    <div class="muted">N° {{ $payment->receiptNumber() }} — {{ $payment->paid_at->format('d/m/Y') }}</div>

    <h2>Client</h2>
    <table class="data">
        <tr><td style="width: 40%;">Nom</td><td>{{ $booking->name }}</td></tr>
        <tr><td>Téléphone</td><td>{{ $booking->phone }}</td></tr>
        <tr><td>Réservation</td><td>{{ $booking->reference }}</td></tr>
        <tr><td>Hébergement</td><td>{{ $booking->unit->getTranslation('name', 'fr') }}</td></tr>
        <tr><td>Séjour</td><td>du {{ $booking->check_in->format('d/m/Y') }} au {{ $booking->check_out->format('d/m/Y') }} ({{ $booking->nights() }} nuit(s))</td></tr>
    </table>

    <h2>{{ $isRefund ? 'Remboursement' : 'Paiement' }}</h2>
    <table class="data">
        <tr><td style="width: 40%;">Montant</td><td><strong style="font-size: 13px;">{{ $money($payment->amount) }}</strong></td></tr>
        <tr><td>Mode</td><td>{{ $payment->methodLabel() }}</td></tr>
        @if($payment->reference)
            <tr><td>Référence transaction</td><td>{{ $payment->reference }}</td></tr>
        @endif
        <tr><td>Reçu par</td><td>{{ $payment->receiver?->name }}</td></tr>
    </table>

    <h2>Situation du séjour</h2>
    <table class="data">
        <tr><td style="width: 40%;">Total dû</td><td class="right">{{ $booking->amountDue() !== null ? $money($booking->amountDue()) : '—' }}</td></tr>
        <tr><td>Total encaissé (net)</td><td class="right">{{ $money($booking->amountPaid()) }}</td></tr>
        <tr class="total"><td>Solde restant</td><td class="right">{{ $booking->balance() !== null ? $money(max(0, $booking->balance())) : '—' }}</td></tr>
    </table>

    <p style="margin-top: 30px;" class="muted">Merci pour votre confiance. — {{ config('hotel.name') }}</p>
</body>
</html>
