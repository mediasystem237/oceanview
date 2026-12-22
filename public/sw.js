// Service worker of the extranet: shows the notifications and opens the right page on tap.
// No caching on purpose: bookings and availability must always come from the server.
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (event) => event.waitUntil(self.clients.claim()));

self.addEventListener('push', (event) => {
    let data = {};
    try {
        data = event.data?.json() ?? {};
    } catch {
        data = {};
    }

    event.waitUntil(self.registration.showNotification(data.title || 'Ocean View', {
        body: data.body || '',
        icon: '/images/icons/icon-192.png',
        badge: '/images/icons/icon-192.png',
        data: { url: data.url || '/admin' },
    }));
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const url = new URL(event.notification.data?.url || '/admin', self.location.origin);
    if (url.origin !== self.location.origin) return;

    event.waitUntil((async () => {
        const windows = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
        const open = windows.find((client) => new URL(client.url).pathname.startsWith('/admin'));
        if (open) {
            await open.focus();
            return open.navigate(url.href).catch(() => self.clients.openWindow(url.href));
        }
        return self.clients.openWindow(url.href);
    })());
});
