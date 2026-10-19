<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>{{ $report::title() }}</title>
</head>
<body>
    @include('pdf._header')

    <h1>{{ $report::title() }}</h1>
    <div class="muted">{{ $report->periodLabel() }}</div>

    <h2>Synthèse</h2>
    <table class="data" style="width: 60%;">
        @foreach($data['summary'] as $label => $value)
            <tr>
                <td>{{ $label }}</td>
                <td class="right"><strong>{{ $value }}</strong></td>
            </tr>
        @endforeach
    </table>

    @foreach($data['tables'] as $table)
        <h2>{{ $table['title'] }}</h2>
        @if(empty($table['rows']))
            <p class="muted">{{ $table['empty'] ?? 'Aucune donnée sur la période.' }}</p>
        @else
            <table class="data">
                <thead>
                    <tr>
                        @foreach($table['headings'] as $heading)
                            <th class="{{ str_ends_with($heading, '(FCFA)') ? 'right' : '' }}">{{ $heading }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach($table['rows'] as $row)
                        <tr class="{{ ($row[0] ?? null) === 'Total' ? 'total' : '' }}">
                            @foreach($row as $index => $cell)
                                @php $isMoney = str_ends_with($table['headings'][$index] ?? '', '(FCFA)'); @endphp
                                <td class="{{ $isMoney ? 'right' : '' }} {{ $isMoney && is_numeric($cell) && $cell < 0 ? 'negative' : '' }}">
                                    {{ $isMoney && is_numeric($cell) ? number_format((float) $cell, 0, ',', ' ') : $cell }}
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    @endforeach
</body>
</html>
