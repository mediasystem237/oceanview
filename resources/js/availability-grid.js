/**
 * Extranet availability grid: drag over free nights to block them or create a
 * booking, hover (or tap on touch screens) a bar for its details.
 *
 * config: { dates: ['2026-10-19', ...], createUrl, blockUrl (with __UNIT__) }
 */
export default (config) => ({
    dates: config.dates,
    selection: null, // { unit, unitName, from: night index, nights }
    dragging: false,
    tip: null, // { data, x, y, el }
    loading: false,
    touch: window.matchMedia('(hover: none)').matches,

    init() {
        this.onPointerUp = () => this.endDrag();
        // On touch screens a pointer that turns into a scroll is cancelled: no dialog then.
        this.onPointerCancel = () => { this.dragging = false; this.selection = null; };
        window.addEventListener('pointerup', this.onPointerUp);
        window.addEventListener('pointercancel', this.onPointerCancel);
        // Coming back with the browser "back" button must not leave the skeleton on.
        window.addEventListener('pageshow', () => { this.loading = false; });
    },

    destroy() {
        window.removeEventListener('pointerup', this.onPointerUp);
        window.removeEventListener('pointercancel', this.onPointerCancel);
    },

    // ---- Selection --------------------------------------------------------

    startDrag(event, unit, unitName, index) {
        if (event.button !== 0) return;
        event.preventDefault();
        this.hideTip();
        this.dragging = true;
        this.selection = { unit, unitName, from: index, nights: 1 };
    },

    extendDrag(unit, index, free) {
        if (!this.dragging || !this.selection || this.selection.unit !== unit) return;
        // Never stretch a selection across a sold or blocked night.
        if (!free) {
            this.dragging = false;
            this.openDialog();
            return;
        }
        if (index >= this.selection.from) this.selection.nights = index - this.selection.from + 1;
    },

    endDrag() {
        if (!this.dragging) return;
        this.dragging = false;
        this.openDialog();
    },

    /** Keyboard (Enter / Space) on a free night: select that single night. */
    keySelect(event, unit, unitName, index) {
        if (event.detail !== 0) return; // a real click is handled by the pointer events
        this.selection = { unit, unitName, from: index, nights: 1 };
        this.openDialog();
    },

    isSelected(unit, index) {
        const s = this.selection;
        return s !== null && s.unit === unit && index >= s.from && index < s.from + s.nights;
    },

    openDialog() {
        this.$refs.rangeDialog.showModal();
    },

    closeDialog() {
        this.$refs.rangeDialog.close();
        this.selection = null;
    },

    get checkIn() {
        return this.selection ? this.dates[this.selection.from] : '';
    },

    /** Departure = the morning after the last night (may fall after the displayed window). */
    get checkOut() {
        if (!this.selection) return '';
        const departure = new Date(this.checkIn + 'T00:00:00Z');
        departure.setUTCDate(departure.getUTCDate() + Math.max(1, Number(this.selection.nights) || 1));
        return departure.toISOString().slice(0, 10);
    },

    get rangeLabel() {
        if (!this.selection) return '';
        const fmt = (iso) => new Date(iso + 'T00:00:00Z').toLocaleDateString('fr-FR', { day: 'numeric', month: 'long', timeZone: 'UTC' });
        return `du ${fmt(this.checkIn)} au ${fmt(this.checkOut)}`;
    },

    get createHref() {
        if (!this.selection) return config.createUrl;
        const params = new URLSearchParams({ unit: this.selection.unit, check_in: this.checkIn, check_out: this.checkOut });
        return `${config.createUrl}?${params}`;
    },

    get blockAction() {
        return this.selection ? config.blockUrl.replace('__UNIT__', this.selection.unit) : '';
    },

    // ---- Tooltip ----------------------------------------------------------

    showTip(el) {
        if (this.dragging) return;
        const rect = el.getBoundingClientRect();
        const width = 260;
        const x = Math.min(Math.max(8, rect.left), window.innerWidth - width - 8);
        const below = rect.bottom + 8;
        const y = below + 170 > window.innerHeight ? rect.top - 8 : below;
        this.tip = { data: JSON.parse(el.dataset.tip), x, y, above: y !== below, el };
    },

    hideTip() {
        this.tip = null;
    },

    /** Touch screens: the first tap shows the details, the link inside opens the booking. */
    tapBar(event, el) {
        if (!this.touch) return;
        if (this.tip && this.tip.el === el) return;
        event.preventDefault();
        this.showTip(el);
    },
});
