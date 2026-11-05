/**
 * Extranet bell: unread notifications + today's to-dos, refreshed every minute
 * (and when the tab becomes visible again). No websocket needed for a small team.
 *
 * config: { summaryUrl, readAllUrl, csrf, unread, todo }
 */
export default (config) => ({
    open: false,
    loaded: false,
    error: false,
    unread: config.unread,
    todo: config.todo,
    items: [],
    tasks: [],
    timer: null,

    init() {
        this.timer = setInterval(() => this.refresh(), 60000);
        this.onVisible = () => { if (document.visibilityState === 'visible') this.refresh(); };
        document.addEventListener('visibilitychange', this.onVisible);
    },

    destroy() {
        clearInterval(this.timer);
        document.removeEventListener('visibilitychange', this.onVisible);
    },

    get badge() {
        const total = this.unread + this.todo;
        return total > 99 ? '99+' : total;
    },

    toggle() {
        this.open = !this.open;
        if (this.open) this.refresh();
    },

    async refresh() {
        try {
            const response = await fetch(config.summaryUrl, { headers: { Accept: 'application/json' } });
            if (response.status === 401) {
                window.location.reload(); // logged out for inactivity: show the login page
                return;
            }
            if (!response.ok) throw new Error(response.status);
            const data = await response.json();
            Object.assign(this, { unread: data.unread, todo: data.todo, items: data.items, tasks: data.tasks, loaded: true, error: false });
        } catch {
            this.error = true;
        }
    },

    async readAll() {
        try {
            const response = await fetch(config.readAllUrl, {
                method: 'POST',
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': config.csrf },
            });
            if (!response.ok) throw new Error(response.status);
            this.items = this.items.map((item) => ({ ...item, read: true }));
            this.unread = 0;
        } catch {
            this.error = true; // stale token or server error: show the real state instead of a fake "all read"
            await this.refresh();
        }
    },
});
