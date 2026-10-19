<x-app-layout>
    @php
        $period = ['du' => $report->from()->toDateString(), 'au' => $report->to()->toDateString()];
        $presets = [
            'Ce mois' => [now()->startOfMonth(), now()->endOfMonth()],
            'Mois dernier' => [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()],
            '30 derniers jours' => [now()->subDays(29), now()],
            'Cette année' => [now()->startOfYear(), now()],
        ];
    @endphp

    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 class="font-semibold text-xl text-base-content">Rapports</h2>
                <p class="text-sm text-base-content/60">{{ $report::description() }}</p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('admin.reports.export', [$report::key(), 'xlsx'] + $period) }}" class="btn btn-sm btn-outline">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="w-4 h-4" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" /></svg>
                    Excel
                </a>
                <a href="{{ route('admin.reports.export', [$report::key(), 'pdf'] + $period) }}" class="btn btn-sm btn-primary">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="w-4 h-4" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" /></svg>
                    PDF
                </a>
            </div>
        </div>
    </x-slot>

    <div class="overflow-x-auto mb-4">
        <div role="tablist" class="tabs tabs-border w-max">
            @foreach($reports as $class)
                <a role="tab" href="{{ route('admin.reports.show', [$class::key()] + $period) }}" class="tab {{ $class::key() === $report::key() ? 'tab-active' : '' }}">{{ $class::title() }}</a>
            @endforeach
        </div>
    </div>

    <form method="GET" action="{{ route('admin.reports.show', $report::key()) }}" class="card bg-base-100 border border-base-300 mb-6">
        <div class="card-body p-4 flex flex-wrap items-end gap-3">
            <fieldset class="fieldset py-0">
                <legend class="fieldset-legend pt-0">Du</legend>
                <input type="date" name="du" value="{{ $period['du'] }}" class="input input-sm" required>
            </fieldset>
            <fieldset class="fieldset py-0">
                <legend class="fieldset-legend pt-0">Au</legend>
                <input type="date" name="au" value="{{ $period['au'] }}" class="input input-sm" required>
            </fieldset>
            <button type="submit" class="btn btn-sm btn-primary">Afficher</button>
            <div class="flex flex-wrap gap-1 ms-auto">
                @foreach($presets as $label => [$presetFrom, $presetTo])
                    <a href="{{ route('admin.reports.show', [$report::key(), 'du' => $presetFrom->toDateString(), 'au' => $presetTo->toDateString()]) }}" class="btn btn-ghost btn-xs">{{ $label }}</a>
                @endforeach
            </div>
        </div>
    </form>

    <h3 class="text-lg font-semibold mb-3">{{ $report::title() }} <span class="text-base-content/60 font-normal text-sm">— {{ $report->periodLabel() }}</span></h3>

    <div class="grid sm:grid-cols-2 xl:grid-cols-4 gap-3 mb-6">
        @foreach($data['summary'] as $label => $value)
            <div class="stat bg-base-100 border border-base-300 rounded-box py-3">
                <div class="stat-title text-xs whitespace-normal">{{ $label }}</div>
                <div class="stat-value text-xl">{{ $value }}</div>
            </div>
        @endforeach
    </div>

    <div class="space-y-6">
        @foreach($data['tables'] as $table)
            <div class="card bg-base-100 border border-base-300">
                <div class="card-body">
                    <h4 class="card-title text-base">{{ $table['title'] }}</h4>
                    @if(empty($table['rows']))
                        <p class="text-sm text-base-content/60">{{ $table['empty'] ?? 'Aucune donnée sur la période.' }}</p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="table table-sm table-zebra">
                                <thead>
                                    <tr>
                                        @foreach($table['headings'] as $heading)
                                            <th class="{{ str_ends_with($heading, '(FCFA)') ? 'text-right' : '' }}">{{ str_replace(' (FCFA)', '', $heading) }}</th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($table['rows'] as $row)
                                        <tr class="{{ ($row[0] ?? null) === 'Total' ? 'font-semibold' : '' }}">
                                            @foreach($row as $index => $cell)
                                                @php $isMoney = str_ends_with($table['headings'][$index] ?? '', '(FCFA)'); @endphp
                                                <td class="{{ $isMoney ? 'text-right whitespace-nowrap' : '' }} {{ $isMoney && is_numeric($cell) && $cell < 0 ? 'text-error' : '' }}">
                                                    {{ $isMoney && is_numeric($cell) ? number_format((float) $cell, 0, ',', ' ') : $cell }}
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
</x-app-layout>
