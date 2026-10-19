<x-app-layout>
    @php
        $cellClasses = [
            'booked' => 'bg-primary text-primary-content',
            'pending' => 'bg-warning/30 text-base-content',
            'blocked' => 'cell-blocked text-base-content/70',
            'free' => 'bg-success/10',
        ];
        $prev = $start->subDays($span)->toDateString();
        $next = $start->addDays($span)->toDateString();
        $today = now()->startOfDay();
    @endphp

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-semibold text-xl text-base-content">Disponibilités</h2>
                <p class="text-sm text-base-content/60">
                    Du {{ $days->first()->locale('fr')->translatedFormat('j F') }} au {{ $days->last()->locale('fr')->translatedFormat('j F Y') }}
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <div class="join">
                    <a href="{{ route('admin.availability', ['debut' => $prev, 'jours' => $span]) }}" class="btn btn-sm join-item" aria-label="Période précédente">«</a>
                    <a href="{{ route('admin.availability', ['jours' => $span]) }}" class="btn btn-sm join-item">Aujourd'hui</a>
                    <a href="{{ route('admin.availability', ['debut' => $next, 'jours' => $span]) }}" class="btn btn-sm join-item" aria-label="Période suivante">»</a>
                </div>
                <div class="join">
                    @foreach([14, 30] as $option)
                        <a href="{{ route('admin.availability', ['debut' => $start->toDateString(), 'jours' => $option]) }}"
                           class="btn btn-sm join-item {{ $span === $option ? 'btn-primary' : '' }}">{{ $option }} j</a>
                    @endforeach
                </div>
            </div>
        </div>
    </x-slot>

    <div class="flex flex-wrap gap-4 text-xs mb-4">
        <span class="flex items-center gap-1.5"><span class="w-4 h-4 rounded bg-success/10 border border-base-300"></span> Libre (prix de la nuit en milliers de FCFA)</span>
        <span class="flex items-center gap-1.5"><span class="w-4 h-4 rounded bg-primary"></span> Réservé (confirmé)</span>
        <span class="flex items-center gap-1.5"><span class="w-4 h-4 rounded bg-warning/30 border border-base-300"></span> Demande en attente</span>
        <span class="flex items-center gap-1.5"><span class="w-4 h-4 rounded cell-blocked border border-base-300"></span> Bloqué</span>
    </div>

    @if($units->isEmpty())
        <div class="alert"><span>Aucun hébergement pour le moment.</span></div>
    @else
        <div class="overflow-x-auto bg-base-100 border border-base-300 rounded-box">
            <table class="table table-xs border-separate border-spacing-0">
                <thead>
                    <tr>
                        <th class="sticky left-0 z-10 bg-base-100 min-w-48 border-b border-r border-base-300">Hébergement</th>
                        @foreach($days as $day)
                            <th class="text-center min-w-12 border-b border-base-300 font-normal {{ $day->isWeekend() ? 'bg-base-200' : '' }} {{ $day->isSameDay($today) ? 'text-accent font-semibold' : '' }}">
                                <div class="text-[10px] uppercase">{{ $day->locale('fr')->translatedFormat('D') }}</div>
                                <div class="text-sm">{{ $day->format('j') }}</div>
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach($units as $unit)
                        <tr>
                            <th class="sticky left-0 z-10 bg-base-100 border-b border-r border-base-300 font-normal">
                                <a href="{{ route('admin.units.calendar', $unit) }}" class="link link-hover font-medium">{{ $unit->name }}</a>
                                <div class="text-[11px] text-base-content/60">
                                    {{ $unit->typeLabel() }} · {{ $unit->capacity }} pers.
                                    @unless($unit->is_active) · <span class="text-warning">masqué</span> @endunless
                                </div>
                            </th>
                            @foreach($grid[$unit->id] as $cell)
                                <td class="h-12 p-0.5 border-b border-base-300">
                                    <div class="h-full w-full rounded px-1 flex items-center overflow-hidden {{ $cellClasses[$cell['state']] }}"
                                         @if($cell['label']) title="{{ $cell['label'] }}" @endif>
                                        @if($cell['starts'])
                                            <span class="text-[10px] font-medium truncate">{{ $cell['label'] }}</span>
                                        @elseif($cell['state'] === 'free' && $cell['price'])
                                            <span class="text-[10px] text-base-content/60 w-full text-center" title="{{ number_format($cell['price'], 0, ',', ' ') }} FCFA">{{ $cell['price'] >= 1000 ? round($cell['price'] / 1000, 1).'k' : (int) $cell['price'] }}</span>
                                        @endif
                                    </div>
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <th class="sticky left-0 z-10 bg-base-200 border-r border-base-300">Libres</th>
                        @foreach($days as $index => $day)
                            @php $free = $grid->filter(fn ($row) => $row[$index]['state'] === 'free')->count(); @endphp
                            <td class="text-center bg-base-200 font-semibold {{ $free === 0 ? 'text-error' : 'text-success' }}">{{ $free }}</td>
                        @endforeach
                    </tr>
                </tfoot>
            </table>
        </div>

        <p class="text-xs text-base-content/60 mt-3">
            Cliquez sur un hébergement pour bloquer des dates. Les demandes en attente ne bloquent pas le calendrier tant qu'elles ne sont pas confirmées.
        </p>
    @endif
</x-app-layout>
