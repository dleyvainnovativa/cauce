/**
 * Cauce · Web Push opt-in (spec §5.9)
 * Registers the service worker and, on an explicit user action, requests
 * permission and subscribes. Exposes window.cauceEnablePush() so a button
 * (e.g. in settings or the bell menu) can trigger the opt-in.
 */
const PUBLIC_KEY = document.querySelector('meta[name="vapid-key"]')?.content;

function urlBase64ToUint8Array(base64String) {
    const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
    const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
    const raw = atob(base64);
    return Uint8Array.from([...raw].map((c) => c.charCodeAt(0)));
}

async function registerWorker() {
    if (!('serviceWorker' in navigator)) return null;
    return navigator.serviceWorker.register('/sw.js');
}

window.cauceEnablePush = async function enablePush() {
    if (!('Notification' in window) || !('PushManager' in window) || !PUBLIC_KEY) {
        alert('Este navegador no admite notificaciones push, o faltan las llaves VAPID.');
        return false;
    }
    const permission = await Notification.requestPermission();
    if (permission !== 'granted') return false;

    const reg = await registerWorker();
    await navigator.serviceWorker.ready;

    const subscription = await reg.pushManager.subscribe({
        userVisibleOnly: true,
        applicationServerKey: urlBase64ToUint8Array(PUBLIC_KEY),
    });

    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
    await fetch('/push/suscribir', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
        body: JSON.stringify({
            endpoint: subscription.endpoint,
            keys: subscription.toJSON().keys,
            device_label: navigator.userAgent.slice(0, 120),
        }),
    });
    return true;
};

// Register the worker early so pushes can be received, without prompting.
if ('serviceWorker' in navigator) {
    registerWorker().catch(() => {});
}
