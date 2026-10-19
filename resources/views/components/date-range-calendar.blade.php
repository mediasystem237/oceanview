{{-- Calendar grid. Must be placed inside an x-data="dateRangePicker(...)" scope. --}}
<div {{ $attributes->merge(['class' => 'select-none']) }}>
    <div class="flex items-center justify-between mb-3">
        <button type="button" class="btn btn-ghost btn-sm btn-circle" @click="shiftMonth(-1)" :disabled="! canGoBack" aria-label="{{ __('Mois précédent') }}">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" /></svg>
        </button>
        <span class="text-xs text-base-content/50 h-4" aria-live="polite">
            <span x-show="loading" class="loading loading-dots loading-xs" aria-label="{{ __('Chargement') }}"></span>
        </span>
        <button type="button" class="btn btn-ghost btn-sm btn-circle" @click="shiftMonth(1)" aria-label="{{ __('Mois suivant') }}">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" /></svg>
        </button>
    </div>

    <div class="grid gap-6" :class="monthsShown === 2 ? 'grid-cols-2' : 'grid-cols-1'">
        <template x-for="month in months" :key="month.key">
            <div>
                <div class="text-center font-semibold mb-2 text-base-content" x-text="month.label"></div>
                <div class="grid grid-cols-7 text-center text-[11px] uppercase tracking-wide text-base-content/50 mb-1" aria-hidden="true">
                    <template x-for="weekday in weekdays">
                        <div x-text="weekday"></div>
                    </template>
                </div>
                <div class="grid grid-cols-7 gap-1">
                    <template x-for="(key, index) in month.cells" :key="month.key + '-' + index">
                        <div>
                            <template x-if="key">
                                <button type="button"
                                        class="w-full h-11 sm:h-12 flex flex-col items-center justify-center rounded-xl text-sm transition-colors duration-200 disabled:cursor-not-allowed focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-primary"
                                        :class="dayClasses(key)"
                                        :disabled="isDisabled(key)"
                                        :aria-label="dayLabel(key)"
                                        :aria-pressed="(key === checkIn || key === checkOut) ? 'true' : 'false'"
                                        @click="pick(key)"
                                        @mouseenter="hovered = key"
                                        @focus="hovered = key">
                                    <span class="leading-none" x-text="dayNumber(key)"></span>
                                    <span class="text-[9px] leading-none mt-0.5 opacity-70" x-text="price(key)"></span>
                                </button>
                            </template>
                        </div>
                    </template>
                </div>
            </div>
        </template>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-2 mt-4 text-sm">
        <p class="text-base-content/70" aria-live="polite">
            <span x-show="! checkIn">{{ __('Choisissez votre date d\'arrivée') }}</span>
            <span x-show="choosingCheckOut" x-cloak>{{ __('Choisissez votre date de départ') }}</span>
            <span x-show="nights > 0" x-cloak>
                <span class="font-medium text-base-content" x-text="format(checkIn) + ' → ' + format(checkOut)"></span>
                · <span x-text="nights"></span> {{ __('nuit(s)') }}
            </span>
        </p>
        <button type="button" class="btn btn-ghost btn-xs" x-show="checkIn" x-cloak @click="clear()">{{ __('Effacer les dates') }}</button>
    </div>
</div>
