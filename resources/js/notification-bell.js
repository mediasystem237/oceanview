/**
 * Extranet bell: unread notifications + today's to-dos, refreshed every minute
 * (and when the tab becomes visible again). No websocket needed for a small team.
 *
 * config: { summaryUrl, readAllUrl, clearUrl, csrf, unread, todo }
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

    readAll() {
        return this.send(config.readAllUrl, 'POST');
    },

    markRead(item) {
        return this.send(item.readUrl, 'POST');
    },

    remove(item) {
        return this.send(item.deleteUrl, 'DELETE');
    },

    clearAll() {
        if (window.confirm('Effacer toutes vos notifications ?')) return this.send(config.clearUrl, 'DELETE');
    },

    /** Then reload the list, so the screen shows what the server really holds, success or not. */
    async send(url, method) {
        let failed = false;
        try {
            const response = await fetch(url, {
                method,
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': config.csrf },
            });
            failed = !response.ok;
        } catch {
            failed = true;
        }
        await this.refresh();
        if (failed) this.error = true;
    },
});
