/**
 * "Enable notifications on this device" button of the profile page.
 * config: { publicKey, subscribeUrl, testUrl, csrf }
 */
export default (config) => ({
    state: 'loading', // unsupported | ios | blocked | off | on | loading
    busy: false,
    message: '',

    async init() {
        if (!('serviceWorker' in navigator) || !('PushManager' in window) || !window.isSecureContext) {
            // iPhone only offers notifications once the site is added to the home screen.
            this.state = /iPhone|iPad/.test(navigator.userAgent) ? 'ios' : 'unsupported';
            return;
        }
        try {
            const registration = await navigator.serviceWorker.register('/sw.js');
            const subscription = await registration.pushManager.getSubscription();
            if (Notification.permission === 'denied') this.state = 'blocked';
            else this.state = subscription ? 'on' : 'off';
        } catch {
            this.state = 'unsupported';
        }
    },

    async enable() {
        await this.run(async () => {
            if ((await Notification.requestPermission()) !== 'granted') {
                this.state = Notification.permission === 'denied' ? 'blocked' : 'off';
                return;
            }
            const registration = await navigator.serviceWorker.ready;
            const subscription = await registration.pushManager.subscribe({
                userVisibleOnly: true,
                applicationServerKey: toBytes(config.publicKey),
            });
            const json = subscription.toJSON();
            await this.call(config.subscribeUrl, 'POST', {
                endpoint: json.endpoint,
                public_key: json.keys.p256dh,
                auth_token: json.keys.auth,
            });
            this.state = 'on';
            await this.sendTest();
        });
    },

    async disable() {
        await this.run(async () => {
            const registration = await navigator.serviceWorker.ready;
            const subscription = await registration.pushManager.getSubscription();
            if (subscription) {
                await this.call(config.subscribeUrl, 'DELETE', { endpoint: subscription.endpoint });
                await subscription.unsubscribe();
            }
            this.state = 'off';
        });
    },

    async test() {
        await this.run(() => this.sendTest());
    },

    async sendTest() {
        const { sent } = await this.call(config.testUrl, 'POST');
        this.message = sent ? 'Notification de test envoyée.' : 'Le test n\'a pas pu être envoyé : désactivez puis réactivez.';
    },

    async run(action) {
        this.busy = true;
        this.message = '';
        try {
            await action();
        } catch {
            this.message = 'Action impossible pour le moment. Réessayez.';
        } finally {
            this.busy = false;
        }
    },

    async call(url, method, body = {}) {
        const response = await fetch(url, {
            method,
            headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': config.csrf },
            body: JSON.stringify(body),
        });
        if (!response.ok) throw new Error(response.status);
        return response.json();
    },
});

/** The browser wants the public key as bytes, not as URL-safe base64. */
function toBytes(base64) {
    const padded = (base64 + '='.repeat((4 - (base64.length % 4)) % 4)).replace(/-/g, '+').replace(/_/g, '/');
    return Uint8Array.from(atob(padded), (char) => char.charCodeAt(0));
}
