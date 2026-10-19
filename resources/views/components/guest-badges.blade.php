@props(['guest'])

{{-- Flag, loyalty and no-show history of a guest, shown next to their name. --}}
@if($guest)
    @php
        $stays = $guest->stayCount();
        $noShows = $guest->noShowCount();
    @endphp
    <span {{ $attributes->merge(['class' => 'inline-flex flex-wrap items-center gap-1 align-middle']) }}>
        @if($guest->flag)
            <span class="badge badge-sm {{ $guest->flagBadge() }}" @if($guest->flag_reason) title="{{ $guest->flag_reason }}" @endif>{{ $guest->flagLabel() }}</span>
        @endif
        @if($guest->isLoyal())
            <span class="badge badge-sm badge-success badge-soft" title="{{ $stays }} séjours effectués">Fidèle · {{ $stays }}</span>
        @endif
        @if($noShows > 0)
            <span class="badge badge-sm badge-error badge-outline" title="Ne s'est pas présenté {{ $noShows }} fois">No-show × {{ $noShows }}</span>
        @endif
    </span>
@endif
