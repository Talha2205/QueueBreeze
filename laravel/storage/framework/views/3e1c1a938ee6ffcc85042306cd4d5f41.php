/*
 * Firebase Cloud Messaging service worker. QueueCinch sends "notification" messages, which the
 * Firebase SDK displays by itself while the token page is closed, so no background-message handler
 * is registered here (one would show every alert twice).
 */
importScripts('https://www.gstatic.com/firebasejs/10.14.1/firebase-app-compat.js');
importScripts('https://www.gstatic.com/firebasejs/10.14.1/firebase-messaging-compat.js');

const config = <?php echo json_encode($config, 15, 512) ?>;

if (config && config.projectId) {
    firebase.initializeApp(config);
    firebase.messaging();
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
<?php /**PATH /home/talha/QueueBreeze/laravel/resources/views/firebase-sw.blade.php ENDPATH**/ ?>