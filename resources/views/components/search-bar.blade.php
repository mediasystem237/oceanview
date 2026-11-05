@props(['checkIn' => null, 'checkOut' => null, 'guests' => 2])

<form method="GET" action="{{ route('units.index') }}" role="search" aria-label="{{ __('Rechercher un hébergement') }}"
      x-data="dateRangePicker({ checkIn: @js($checkIn), checkOut: @js($checkOut), popover: true, labels: @js(['unavailable' => __('indisponible'), 'arrival' => __('arrivée'), 'departure' => __('départ')]) })"
      @keydown.escape.window="open = false"
      @click.outside="open = false"
      {{ $attributes->merge(['class' => 'relative z-30 w-full rounded-2xl bg-base-100/95 backdrop-blur shadow-xl ring-1 ring-base-300/60 p-2 text-base-content']) }}>
    <input type="hidden" name="arrivee" :value="checkIn">
    <input type="hidden" name="depart" :value="checkOut">

    <div class="grid gap-2 md:grid-cols-[minmax(0,2fr)_minmax(0,1fr)_auto] items-stretch">
        <button type="button" @click="open = ! open" :aria-expanded="open"
                class="flex items-center gap-3 rounded-xl px-4 py-3 text-left transition-colors hover:bg-base-200 focus-visible:outline-2 focus-visible:outline-primary">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="w-6 h-6 text-primary shrink-0" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" /></svg>
            <span class="min-w-0">
                <span class="block text-[11px] uppercase tracking-wider text-base-content/50">{{ __('Arrivée — Départ') }}</span>
                <span class="block font-medium truncate" x-show="checkIn" x-text="format(checkIn) + ' → ' + (checkOut ? format(checkOut) : '…')"></span>
                <span class="block text-base-content/60 truncate" x-show="! checkIn">{{ __('Choisir vos dates') }}</span>
            </span>
        </button>

        <div class="flex items-center justify-between gap-3 rounded-xl px-4 py-3 hover:bg-base-200 transition-colors" x-data="{ guests: {{ max(1, min(20, (int) $guests)) }} }">
            <input type="hidden" name="personnes" :value="guests">
            <span class="flex items-center gap-3 min-w-0">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="w-6 h-6 text-primary shrink-0" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0112.75 0zM15.75 8.25a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z" /></svg>
                <span>
                    <span class="block text-[11px] uppercase tracking-wider text-base-content/50">{{ __('Voyageurs') }}</span>
                    <span class="block font-medium" x-text="guests"></span>
                </span>
            </span>
            <span class="join">
                <button type="button" class="btn btn-sm btn-circle btn-ghost join-item" @click="guests = Math.max(1, guests - 1)" :disabled="guests <= 1" aria-label="{{ __('Un voyageur de moins') }}">−</button>
                <button type="button" class="btn btn-sm btn-circle btn-ghost join-item" @click="guests = Math.min(20, guests + 1)" :disabled="guests >= 20" aria-label="{{ __('Un voyageur de plus') }}">+</button>
            </span>
        </div>

        <button type="submit" class="btn btn-accent h-auto min-h-12 rounded-xl px-6 text-base">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-5 h-5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" /></svg>
            {{ __('Rechercher') }}
        </button>
    </div>

    <div x-show="open" x-cloak
         x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
         class="absolute left-0 right-0 md:right-auto md:w-[680px] top-full mt-2 z-40 rounded-2xl bg-base-100 shadow-2xl ring-1 ring-base-300 p-5">
        <x-date-range-calendar />
        <div class="flex justify-end mt-3">
            <button type="button" class="btn btn-sm btn-primary" @click="open = false">{{ __('Valider') }}</button>
        </div>
    </div>
</form>
