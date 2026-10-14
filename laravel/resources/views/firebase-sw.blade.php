/* Firebase Cloud Messaging service worker: shows QueueBreeze push notifications while the token page is closed. */
importScripts('https://www.gstatic.com/firebasejs/10.14.1/firebase-app-compat.js');
importScripts('https://www.gstatic.com/firebasejs/10.14.1/firebase-messaging-compat.js');

const config = @json($config);

if (config && config.projectId) {
    firebase.initializeApp(config);
    const messaging = firebase.messaging();

    messaging.onBackgroundMessage((payload) => {
        const notification = payload.notification || {};
        self.registration.showNotification(notification.title || 'QueueBreeze', {
            body: notification.body || '',
            icon: '/favicon.svg',
            tag: 'queuebreeze',
            renotify: true,
        });
    });
}

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    event.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true }).then((windows) => {
            const open = windows.find((w) => w.url.includes('/q/'));
            return open ? open.focus() : undefined;
        }),
    );
});
