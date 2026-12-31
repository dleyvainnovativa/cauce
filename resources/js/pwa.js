/**
 * Cauce · PWA install flow (spec §7)
 * Captures the browser's install prompt and wires an optional
 * "Instalar app" button (shown only when the app is installable).
 */
let deferredPrompt = null;

window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault();
    deferredPrompt = e;
    document.getElementById('install-app')?.style.setProperty('display', 'flex');
});

window.cauceCanInstall = () => deferredPrompt !== null;

window.cauceInstall = async () => {
    if (!deferredPrompt) return false;
    deferredPrompt.prompt();
    const { outcome } = await deferredPrompt.userChoice;
    deferredPrompt = null;
    return outcome === 'accepted';
};

window.addEventListener('appinstalled', () => {
    deferredPrompt = null;
    document.getElementById('install-app')?.style.setProperty('display', 'none');
});

document.addEventListener('DOMContentLoaded', () => {
    const btn = document.getElementById('install-app');
    if (btn) btn.addEventListener('click', () => window.cauceInstall());
});
