// Stay date picker: arrival then departure, with optional live availability
// and night prices. Dates are plain 'YYYY-MM-DD' strings handled in UTC so the
// visitor's time zone can never shift a day.

const pad = (n) => String(n).padStart(2, '0');
const toKey = (date) => `${date.getUTCFullYear()}-${pad(date.getUTCMonth() + 1)}-${pad(date.getUTCDate())}`;
const fromKey = (key) => {
    const [y, m, d] = key.split('-').map(Number);
    return new Date(Date.UTC(y, m - 1, d));
};
const addDays = (key, days) => {
    const date = fromKey(key);
    date.setUTCDate(date.getUTCDate() + days);
    return toKey(date);
};
const todayKey = () => {
    const now = new Date();
    return toKey(new Date(Date.UTC(now.getFullYear(), now.getMonth(), now.getDate())));
};

export default function dateRangePicker(config = {}) {
    const locale = document.documentElement.lang || 'fr';

    return {
        checkIn: config.checkIn || '',
        checkOut: config.checkOut || '',
        availabilityUrl: config.availabilityUrl || null,
        popover: config.popover ?? false,
        labels: { unavailable: 'indisponible', arrival: 'arrivée', departure: 'départ', ...(config.labels || {}) },
        open: false,
        hovered: null,
        monthsShown: 1,
        cursor: '',
        days: {},
        loadedRanges: new Set(),
        loading: false,
        message: '',

        init() {
            const start = this.checkIn || todayKey();
            this.cursor = start.slice(0, 8) + '01';
            const media = window.matchMedia('(min-width: 768px)');
            this.monthsShown = media.matches ? 2 : 1;
            media.addEventListener('change', (e) => { this.monthsShown = e.matches ? 2 : 1; this.load(); });
            this.load();
        },

        // ---- Navigation -----------------------------------------------------

        get canGoBack() {
            return this.cursor > todayKey().slice(0, 8) + '01';
        },

        shiftMonth(step) {
            const date = fromKey(this.cursor);
            date.setUTCMonth(date.getUTCMonth() + step);
            this.cursor = toKey(date);
            this.load();
        },

        get months() {
            const result = [];
            for (let i = 0; i < this.monthsShown; i++) {
                const first = fromKey(this.cursor);
                first.setUTCMonth(first.getUTCMonth() + i);
                const label = new Intl.DateTimeFormat(locale, { month: 'long', year: 'numeric', timeZone: 'UTC' }).format(first);
                // Weeks start on Monday.
                const offset = (first.getUTCDay() + 6) % 7;
                const daysInMonth = new Date(Date.UTC(first.getUTCFullYear(), first.getUTCMonth() + 1, 0)).getUTCDate();
                const cells = Array.from({ length: offset }, () => null);
                for (let d = 1; d <= daysInMonth; d++) {
                    cells.push(`${first.getUTCFullYear()}-${pad(first.getUTCMonth() + 1)}-${pad(d)}`);
                }
                result.push({ key: toKey(first), label: label.charAt(0).toUpperCase() + label.slice(1), cells });
            }
            return result;
        },

        get weekdays() {
            const monday = fromKey('2024-01-01');
            return Array.from({ length: 7 }, (_, i) => {
                const day = new Date(monday);
                day.setUTCDate(monday.getUTCDate() + i);
                return new Intl.DateTimeFormat(locale, { weekday: 'short', timeZone: 'UTC' }).format(day).replace('.', '');
            });
        },

        // ---- Availability ---------------------------------------------------

        async load() {
            if (! this.availabilityUrl) return;
            const from = this.cursor;
            const lastMonth = fromKey(this.cursor);
            lastMonth.setUTCMonth(lastMonth.getUTCMonth() + this.monthsShown);
            const to = toKey(lastMonth);
            const rangeKey = `${from}:${to}`;
            if (this.loadedRanges.has(rangeKey)) return;

            this.loading = true;
            try {
                const url = new URL(this.availabilityUrl, window.location.origin);
                url.searchParams.set('debut', from);
                url.searchParams.set('fin', to);
                const response = await fetch(url, { headers: { Accept: 'application/json' } });
                if (response.ok) {
                    const data = await response.json();
                    this.days = { ...this.days, ...data.days };
                    this.loadedRanges.add(rangeKey);
                }
            } finally {
                this.loading = false;
            }
        },

        isFreeNight(key) {
            if (key < todayKey()) return false;
            if (! this.availabilityUrl) return true;
            return this.days[key]?.free !== false;
        },

        /** Last possible departure after the chosen arrival (first booked night). */
        get latestCheckOut() {
            if (! this.checkIn || ! this.availabilityUrl) return null;
            let key = this.checkIn;
            for (let i = 0; i < 120; i++) {
                key = addDays(key, 1);
                if (this.days[key] && this.days[key].free === false) return key;
            }
            return null;
        },

        get choosingCheckOut() {
            return this.checkIn && ! this.checkOut;
        },

        isDisabled(key) {
            if (! key || key < todayKey()) return true;
            if (this.choosingCheckOut && key > this.checkIn) {
                const limit = this.latestCheckOut;
                return limit !== null && key > limit;
            }
            return ! this.isFreeNight(key);
        },

        // ---- Selection ------------------------------------------------------

        pick(key) {
            if (this.isDisabled(key)) return;
            this.message = '';

            if (this.choosingCheckOut && key > this.checkIn) {
                this.checkOut = key;
                this.hovered = null;
                this.$dispatch('dates-selected', { checkIn: this.checkIn, checkOut: this.checkOut });
                if (this.popover) this.open = false;
                return;
            }

            this.checkIn = key;
            this.checkOut = '';
        },

        clear() {
            this.checkIn = '';
            this.checkOut = '';
            this.message = '';
            this.$dispatch('dates-selected', { checkIn: '', checkOut: '' });
        },

        get nights() {
            if (! this.checkIn || ! this.checkOut) return 0;
            return Math.round((fromKey(this.checkOut) - fromKey(this.checkIn)) / 86400000);
        },

        // ---- Display --------------------------------------------------------

        dayNumber(key) {
            return Number(key.slice(8));
        },

        price(key) {
            const price = this.days[key]?.price;
            if (! price || ! this.isFreeNight(key)) return '';
            return price >= 1000 ? `${Math.round(price / 100) / 10}k` : String(price);
        },

        format(key, withYear = false) {
            if (! key) return '';
            const options = { weekday: 'short', day: 'numeric', month: 'short', timeZone: 'UTC' };
            if (withYear) options.year = 'numeric';
            return new Intl.DateTimeFormat(locale, options).format(fromKey(key));
        },

        stateOf(key) {
            const end = this.checkOut || (this.choosingCheckOut ? this.hovered : null);
            return {
                start: key === this.checkIn,
                end: key === this.checkOut,
                inRange: this.checkIn && end && key > this.checkIn && key < end,
                today: key === todayKey(),
                disabled: this.isDisabled(key),
                booked: this.availabilityUrl && key >= todayKey() && this.days[key]?.free === false,
            };
        },

        dayClasses(key) {
            const state = this.stateOf(key);
            const classes = [];
            if (state.start || state.end) classes.push('bg-primary text-primary-content font-semibold shadow-sm');
            else if (state.inRange) classes.push('bg-primary/10 text-primary');
            else if (state.booked) classes.push('text-base-content/30 line-through');
            else if (state.disabled) classes.push('text-base-content/25');
            else classes.push('hover:bg-secondary/20');
            if (state.today && ! state.start && ! state.end) classes.push('ring-1 ring-accent');
            return classes.join(' ');
        },

        dayLabel(key) {
            const state = this.stateOf(key);
            let label = this.format(key, true);
            if (state.booked) label += ` — ${this.labels.unavailable}`;
            if (state.start) label += ` — ${this.labels.arrival}`;
            if (state.end) label += ` — ${this.labels.departure}`;
            return label;
        },
    };
}
