import { type FirebaseWebConfig } from '@/types';

export const pushSupported = () => typeof window !== 'undefined' && 'Notification' in window && 'serviceWorker' in navigator;

function xsrfToken(): string {
    const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/);
    return match ? decodeURIComponent(match[1]) : '';
}

/**
 * Asks for notification permission, registers the FCM service worker, and saves this browser's
 * push token against the patient's queue entry. Throws with a readable message on failure.
 */
export async function enablePush(config: FirebaseWebConfig, publicId: string): Promise<void> {
    const permission = await Notification.requestPermission();
    if (permission !== 'granted') {
        throw new Error('Notifications are blocked. Allow them in your browser settings to get alerts.');
    }

    const [{ initializeApp, getApps }, { getMessaging, getToken }] = await Promise.all([import('firebase/app'), import('firebase/messaging')]);
    const { vapidKey, ...appConfig } = config;
    const app = getApps()[0] ?? initializeApp(appConfig);
    const registration = await navigator.serviceWorker.register('/firebase-messaging-sw.js');
    const token = await getToken(getMessaging(app), { vapidKey, serviceWorkerRegistration: registration });

    const response = await fetch(`/q/${publicId}/push-token`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-XSRF-TOKEN': xsrfToken() },
        body: JSON.stringify({ token }),
    });
    if (!response.ok) {
        throw new Error('Could not save your notification settings. Please try again.');
    }
}

/** Shows push messages that arrive while the token page is open in the foreground. */
export async function listenForForegroundPush(config: FirebaseWebConfig, onMessage: (title: string, body: string) => void): Promise<() => void> {
    const [{ initializeApp, getApps }, messaging] = await Promise.all([import('firebase/app'), import('firebase/messaging')]);
    const { vapidKey: _vapidKey, ...appConfig } = config;
    const app = getApps()[0] ?? initializeApp(appConfig);

    return messaging.onMessage(messaging.getMessaging(app), (payload) => {
        onMessage(payload.notification?.title ?? 'QueueBreeze', payload.notification?.body ?? '');
    });
}
