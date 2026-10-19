@php
    $logoPath = public_path('images/logo.jpg');
    $logo = is_file($logoPath) ? 'data:image/jpeg;base64,'.base64_encode(file_get_contents($logoPath)) : null;
@endphp
<style>
    * { font-family: "DejaVu Sans", sans-serif; }
    body { color: #1e2a35; font-size: 10px; margin: 0; }
    .header { width: 100%; border-bottom: 3px solid #1b4965; padding-bottom: 8px; margin-bottom: 14px; }
    .header td { vertical-align: middle; }
    .brand { font-size: 16px; font-weight: bold; color: #1b4965; }
    .muted { color: #6b7280; }
    .accent { color: #dd7452; }
    h1 { font-size: 15px; margin: 0 0 2px; color: #1b4965; }
    h2 { font-size: 12px; margin: 16px 0 6px; color: #1b4965; }
    table.data { width: 100%; border-collapse: collapse; }
    table.data th { background: #1b4965; color: #fff; text-align: left; padding: 5px 6px; font-size: 9px; }
    table.data td { padding: 4px 6px; border-bottom: 1px solid #e8dcc5; font-size: 9px; }
    table.data tr:nth-child(even) td { background: #fcfaf5; }
    .right { text-align: right; }
    .negative { color: #dc2626; }
    .total td { font-weight: bold; background: #f3ecdf !important; }
    .footer { position: fixed; bottom: -10px; left: 0; right: 0; font-size: 8px; color: #6b7280; text-align: center; }
</style>
<table class="header">
    <tr>
        <td style="width: 60px;">
            @if($logo)<img src="{{ $logo }}" style="height: 44px;">@endif
        </td>
        <td>
            <div class="brand">{{ config('hotel.name') }}</div>
            <div class="muted">{{ config('hotel.address') }} · {{ config('hotel.phone_display') }} · {{ config('hotel.email') }}</div>
        </td>
        <td class="right muted">Édité le {{ now()->format('d/m/Y à H:i') }}<br>par {{ auth()->user()?->name }}</td>
    </tr>
</table>
<div class="footer">{{ config('hotel.name') }} — document généré depuis l'extranet</div>
