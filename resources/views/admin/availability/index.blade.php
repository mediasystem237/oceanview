<x-app-layout>
    @php
        $days = $grid['days'];
        $prev = $start->subDays($span)->toDateString();
        $next = $start->addDays($span)->toDateString();
        $short = fn ($price) => $price >= 1000 ? rtrim(rtrim(number_format($price / 1000, 1, ',', ''), '0'), ',').'k' : (string) (int) $price;
        $full = fn ($price) => number_format((float) $price, 0, ',', ' ').' FCFA';
        $barClasses = [
            'booked' => 'bg-primary text-primary-content hover:brightness-110',
            'blocked' => 'cell-blocked text-base-content/80 border border-base-300',
            'pending' => 'bg-base-300/70 text-base-content border border-dashed border-warning',
        ];
        $columnTint = fn (array $d) => $d['today'] ? 'bg-accent/10' : ($d['weekend'] ? 'bg-base-200/70' : '');
        $config = [
            'dates' => array_column($days, 'date'),
            'createUrl' => route('admin.booking-requests.create'),
            'blockUrl' => route('admin.units.blocked-dates.store', '__UNIT__'),
        ];
    @endphp

    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h2 class="font-semibold text-2xl text-base-content">Disponibilités</h2>
                <p class="text-sm text-base-content/60 mt-0.5">
                    Du {{ $days[0]['day']->locale('fr')->translatedFormat('j F') }} au {{ end($days)['day']->locale('fr')->translatedFormat('j F Y') }}
                    · glissez sur des cases libres pour bloquer ou réserver
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2" x-data @click="if ($event.target.closest('a')) $dispatch('grid-loading')">
                <div class="join">
                    <a href="{{ route('admin.availability', ['debut' => $prev, 'jours' => $span]) }}" class="btn btn-sm join-item" aria-label="Période précédente">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="w-4 h-4" aria-hidden="true"><path fill-rule="evenodd" d="M12.79 5.23a.75.75 0 01-.02 1.06L8.832 10l3.938 3.71a.75.75 0 11-1.04 1.08l-4.5-4.25a.75.75 0 010-1.08l4.5-4.25a.75.75 0 011.06.02z" clip-rule="evenodd" /></svg>
                    </a>
                    <a href="{{ route('admin.availability', ['jours' => $span]) }}" class="btn btn-sm join-item">Aujourd'hui</a>
                    <a href="{{ route('admin.availability', ['debut' => $next, 'jours' => $span]) }}" class="btn btn-sm join-item" aria-label="Période suivante">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="w-4 h-4" aria-hidden="true"><path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 01.02-1.06L11.168 10 7.23 6.29a.75.75 0 111.04-1.08l4.5 4.25a.75.75 0 010 1.08l-4.5 4.25a.75.75 0 01-1.06-.02z" clip-rule="evenodd" /></svg>
                    </a>
                </div>
                <div class="join" role="group" aria-label="Durée affichée">
                    @foreach([14, 30] as $option)
                        <a href="{{ route('admin.availability', ['debut' => $start->toDateString(), 'jours' => $option]) }}"
                           @if($span === $option) aria-current="true" @endif
                           class="btn btn-sm join-item {{ $span === $option ? 'btn-primary' : '' }}">{{ $option }} jours</a>
                    @endforeach
                </div>
                <a href="{{ route('admin.booking-requests.create') }}" class="btn btn-sm btn-accent">Nouvelle réservation</a>
            </div>
        </div>
    </x-slot>

    @if ($errors->any())
        <div role="alert" class="alert alert-error mb-4"><span>{{ $errors->first() }}</span></div>
    @endif

    <div class="flex flex-wrap items-center gap-x-5 gap-y-2 text-xs text-base-content/70 mb-3">
        <span class="flex items-center gap-1.5"><span class="w-6 h-3 rounded-full bg-primary"></span> Réservé</span>
        <span class="flex items-center gap-1.5"><span class="w-6 h-3 rounded-full bg-base-300/70 border border-dashed border-warning"></span> En attente (ne bloque pas)</span>
        <span class="flex items-center gap-1.5"><span class="w-6 h-3 rounded-full cell-blocked border border-base-300"></span> Bloqué</span>
        <span class="flex items-center gap-1.5"><span class="text-[11px] font-medium text-base-content/60">25k</span> Prix de la nuit libre</span>
        <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-sm bg-accent/20"></span> Aujourd'hui</span>
    </div>

    @if($units->isEmpty())
        <div class="card bg-base-100 border border-base-300">
            <div class="card-body items-center text-center py-16">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-12 h-12 text-base-content/30" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" /></svg>
                <h3 class="font-semibold mt-2">Aucun hébergement</h3>
                <p class="text-sm text-base-content/60">Créez vos appartements et chambres pour voir leur calendrier ici.</p>
                @if(auth()->user()->isManager())
                    <a href="{{ route('admin.units.create') }}" class="btn btn-primary btn-sm mt-3">Ajouter un hébergement</a>
                @endif
            </div>
        </div>
    @else
        <div x-data="availabilityGrid(@js($config))" @grid-loading.window="loading = true" class="relative">
            <div class="bg-base-100 border border-base-300 rounded-box overflow-hidden">
                <div class="overflow-x-auto overscroll-x-contain">
                    <div class="avail-grid text-sm select-none" style="--days: {{ $span }}">

                        {{-- Header --}}
                        <div class="sticky left-0 z-20 bg-base-100 border-b border-r border-base-300 px-3 flex items-end pb-2 text-xs font-semibold text-base-content/60 uppercase tracking-wide">Hébergement</div>
                        <div class="avail-days border-b border-base-300">
                            @foreach($days as $d)
                                <div class="text-center py-2 border-l border-base-200 first:border-l-0 {{ $columnTint($d) }}">
                                    <div class="text-[10px] uppercase tracking-wide {{ $d['today'] ? 'text-accent font-semibold' : 'text-base-content/50' }}">{{ $d['day']->locale('fr')->translatedFormat('D') }}</div>
                                    <div class="mt-0.5 mx-auto w-7 h-7 leading-7 rounded-full text-sm {{ $d['today'] ? 'bg-accent text-accent-content font-semibold' : 'font-medium' }}">{{ $d['day']->format('j') }}</div>
                                    <div class="text-[10px] h-3 text-base-content/50">
                                        @if($loop->first || $d['day']->day === 1){{ $d['day']->locale('fr')->translatedFormat('M') }}@endif
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        {{-- One row per unit --}}
                        @foreach($grid['rows'] as $row)
                            @php $unit = $row['unit']; @endphp
                            <div class="sticky left-0 z-20 bg-base-100 border-b border-r border-base-300 px-3 flex flex-col justify-center min-w-0">
                                <a href="{{ route('admin.units.calendar', $unit) }}" class="link link-hover font-medium truncate" title="{{ $unit->name }}">{{ $unit->name }}</a>
                                <span class="text-[11px] text-base-content/60 truncate">
                                    {{ $unit->typeLabel() }} · {{ $unit->capacity }} pers.@unless($unit->is_active) · <span class="text-warning">masqué</span>@endunless
                                </span>
                            </div>

                            <div class="relative avail-row border-b border-base-300" style="--lanes: {{ $row['lanes'] }}">
                                {{-- Nights: free ones are clickable / draggable --}}
                                <div class="avail-days absolute inset-0">
                                    @foreach($row['nights'] as $i => $night)
                                        @php $d = $days[$i]; @endphp
                                        @if($night['taken'])
                                            <div class="border-l border-base-200 first:border-l-0 {{ $columnTint($d) }}"></div>
                                        @else
                                            <button type="button"
                                                    class="border-l border-base-200 first:border-l-0 flex items-end justify-center pb-1 text-[11px] text-base-content/50 hover:bg-secondary/15 focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-primary cursor-cell {{ $columnTint($d) }}"
                                                    :class="isSelected({{ $unit->id }}, {{ $i }}) && '!bg-secondary/30 text-base-content'"
                                                    @pointerdown="startDrag($event, {{ $unit->id }}, @js($unit->name), {{ $i }})"
                                                    @pointerenter="extendDrag({{ $unit->id }}, {{ $i }}, true)"
                                                    @click="keySelect($event, {{ $unit->id }}, @js($unit->name), {{ $i }})"
                                                    aria-label="{{ $unit->name }}, nuit du {{ $d['day']->locale('fr')->translatedFormat('j F') }}, libre{{ $night['price'] ? ', '.$full($night['price']) : '' }}"
                                                    @if($night['price']) title="{{ $full($night['price']) }} / nuit" @endif>
                                                @if($night['price']){{ $short($night['price']) }}@endif
                                            </button>
                                        @endif
                                    @endforeach
                                </div>

                                {{-- One continuous bar per stay, block or pending request --}}
                                @foreach($row['bars'] as $bar)
                                    <a href="{{ $bar['url'] }}"
                                       class="avail-bar z-10 rounded-full px-2.5 flex items-center gap-1 text-xs font-medium overflow-hidden shadow-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary {{ $barClasses[$bar['kind']] }} {{ $bar['clipped_start'] ? 'clip-start' : '' }} {{ $bar['clipped_end'] ? 'clip-end' : '' }}"
                                       style="--l: {{ $bar['left'] }}; --r: {{ $bar['right'] }}; --lane: {{ $bar['lane'] }}"
                                       aria-label="{{ $bar['name'] }}, {{ $bar['dates'] }}, {{ $bar['nights'] }} nuit(s), {{ mb_strtolower($bar['status']) }}"
                                       data-tip="{{ json_encode([
                                           'name' => $bar['name'],
                                           'dates' => $bar['dates'],
                                           'nights' => $bar['nights'],
                                           'phone' => $bar['phone'],
                                           'source' => $bar['source'],
                                           'status' => $bar['status'],
                                           'kind' => $bar['kind'],
                                           'url' => $bar['url'],
                                       ]) }}"
                                       @mouseenter="if (!touch) showTip($el)" @mouseleave="if (!touch) hideTip()"
                                       @focus="showTip($el)" @blur="hideTip()"
                                       @click="tapBar($event, $el)"
                                       @pointerenter="extendDrag({{ $unit->id }}, -1, false)">
                                        @if($bar['clipped_start'])<span aria-hidden="true" class="shrink-0 opacity-70">&larr;</span>@endif
                                        <span class="truncate">{{ $bar['label'] }}</span>
                                        @if($bar['clipped_end'])<span aria-hidden="true" class="shrink-0 opacity-70 ms-auto">&rarr;</span>@endif
                                    </a>
                                @endforeach
                            </div>
                        @endforeach

                        {{-- Totals --}}
                        <div class="sticky left-0 z-20 bg-base-200 border-r border-base-300 px-3 py-2 text-xs font-semibold" title="Hébergements sans réservation confirmée ni blocage">Libres</div>
                        <div class="avail-days bg-base-200">
                            @foreach($grid['totals'] as $i => $total)
                                <div class="text-center py-2 text-xs font-semibold border-l border-base-300/60 first:border-l-0 {{ $total['free'] === 0 ? 'text-error' : 'text-success' }} {{ $days[$i]['today'] ? 'bg-accent/10' : '' }}"
                                     title="{{ $total['free'] }} / {{ count($grid['rows']) }} libre(s)">{{ $total['free'] }}</div>
                            @endforeach
                        </div>
                        @if($grid['has_pending'])
                            <div class="sticky left-0 z-20 bg-base-200 border-t border-r border-base-300 px-3 py-2 text-xs font-semibold text-warning">En attente</div>
                            <div class="avail-days bg-base-200 border-t border-base-300">
                                @foreach($grid['totals'] as $i => $total)
                                    <div class="text-center py-2 text-xs font-medium text-base-content/70 border-l border-base-300/60 first:border-l-0 {{ $days[$i]['today'] ? 'bg-accent/10' : '' }}">{{ $total['pending'] ?: '' }}</div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Loading skeleton while the next period loads --}}
            <div x-show="loading" x-cloak class="absolute inset-0 z-30 bg-base-100/85 rounded-box p-4 space-y-3" aria-live="polite">
                <span class="sr-only">Chargement…</span>
                @foreach($grid['rows'] as $row)
                    <div class="flex gap-3"><div class="skeleton h-9 w-36 shrink-0"></div><div class="skeleton h-9 flex-1"></div></div>
                @endforeach
            </div>

            {{-- Bar details --}}
            <template x-if="tip">
                <div class="fixed z-50 w-[260px] rounded-box bg-neutral text-neutral-content shadow-xl p-3 text-sm"
                     :class="touch ? '' : 'pointer-events-none'"
                     :style="`left: ${tip.x}px; top: ${tip.y}px; ${tip.above ? 'transform: translateY(-100%)' : ''}`"
                     role="tooltip" @click.outside="if (touch) hideTip()">
                    <div class="font-semibold truncate" x-text="tip.data.name"></div>
                    <div class="text-xs opacity-80 mt-0.5" x-text="`${tip.data.dates} · ${tip.data.nights} nuit(s)`"></div>
                    <dl class="mt-2 grid grid-cols-[auto_1fr] gap-x-3 gap-y-0.5 text-xs">
                        <dt class="opacity-60">Statut</dt><dd x-text="tip.data.status"></dd>
                        <template x-if="tip.data.phone"><dt class="opacity-60">Tél.</dt></template>
                        <template x-if="tip.data.phone"><dd x-text="tip.data.phone"></dd></template>
                        <template x-if="tip.data.source"><dt class="opacity-60">Source</dt></template>
                        <template x-if="tip.data.source"><dd x-text="tip.data.source"></dd></template>
                    </dl>
                    <a x-show="touch" :href="tip.data.url" class="btn btn-sm btn-accent w-full mt-3"
                       x-text="tip.data.kind === 'blocked' ? 'Gérer les blocages' : 'Ouvrir la réservation'"></a>
                    <p x-show="!touch" class="text-[11px] opacity-60 mt-2">Cliquez pour ouvrir</p>
                </div>
            </template>

            {{-- Chosen range: block it or create a booking --}}
            <dialog x-ref="rangeDialog" class="modal" @close="selection = null">
                <div class="modal-box max-w-md">
                    <h3 class="font-semibold text-lg" x-text="selection ? selection.unitName : ''"></h3>
                    <p class="text-sm text-base-content/60 mt-0.5" x-text="rangeLabel"></p>

                    <template x-if="selection">
                        <fieldset class="fieldset mt-3">
                            <legend class="fieldset-legend">Nombre de nuits</legend>
                            <input type="number" min="1" max="90" class="input w-32" x-model.number="selection.nights">
                        </fieldset>
                    </template>

                    <div class="grid sm:grid-cols-2 gap-3 mt-4">
                        <a :href="createHref" class="btn btn-primary">Créer une réservation</a>
                        <button type="button" class="btn btn-outline" @click="$refs.blockForm.classList.toggle('hidden'); $nextTick(() => $refs.blockReason.focus())">Bloquer ces dates</button>
                    </div>

                    <form x-ref="blockForm" method="POST" :action="blockAction" class="hidden mt-4 space-y-3 border-t border-base-300 pt-4">
                        @csrf
                        <input type="hidden" name="start_date" :value="checkIn">
                        <input type="hidden" name="end_date" :value="checkOut">
                        <fieldset class="fieldset">
                            <legend class="fieldset-legend">Motif (facultatif)</legend>
                            <input x-ref="blockReason" type="text" name="reason" maxlength="255" class="input w-full" placeholder="Travaux, usage personnel, réservé hors site…">
                        </fieldset>
                        <button type="submit" class="btn btn-neutral w-full">Confirmer le blocage</button>
                    </form>

                    <div class="modal-action">
                        <button type="button" class="btn btn-ghost" @click="closeDialog()">Fermer</button>
                    </div>
                </div>
                <form method="dialog" class="modal-backdrop"><button aria-label="Fermer">Fermer</button></form>
            </dialog>
        </div>

        <p class="text-xs text-base-content/60 mt-3">
            Une barre couvre les nuits du séjour : arrivée l'après-midi, départ le matin (le jour du départ redevient libre).
            Les demandes en attente n'enlèvent pas l'hébergement des « Libres » tant qu'elles ne sont pas confirmées.
        </p>
    @endif
</x-app-layout>
