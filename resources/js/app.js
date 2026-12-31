/**
 * Notaría 36 · app chrome JS
 * Alpine for small interactions + the responsive navigation drawer.
 * Bootstrap JS is imported à la carte.
 */
// Modern font (Inter) + FontAwesome icons, bundled by Vite.
import '@fontsource/inter/400.css';
import '@fontsource/inter/500.css';
import '@fontsource/inter/600.css';
import '@fontsource/inter/700.css';
import '@fortawesome/fontawesome-free/css/all.min.css';

import Alpine from 'alpinejs';
import 'bootstrap/js/dist/dropdown';

window.Alpine = Alpine;
Alpine.start();

// --- Off-canvas navigation drawer --------------------------------
(() => {
    const drawer = document.getElementById('mobile-sidebar');
    const trigger = document.getElementById('menu-toggle');
    const close = document.getElementById('drawer-close');
    const overlay = document.getElementById('drawer-backdrop');
    const main = document.querySelector('main');
    if (!drawer || !trigger) return;

    const mobile = window.matchMedia('(max-width: 900px)');

    function setDrawer(open, restoreFocus = false) {
        const active = Boolean(open && mobile.matches);
        drawer.dataset.open = String(active);
        overlay.dataset.open = String(active);
        trigger.setAttribute('aria-expanded', String(active));
        drawer.inert = mobile.matches && !active;
        main.inert = active;
        document.body.classList.toggle('drawer-open', active);
        if (active) {
            drawer.setAttribute('role', 'dialog');
            drawer.setAttribute('aria-modal', 'true');
            close.focus();
        } else {
            drawer.removeAttribute('role');
            drawer.removeAttribute('aria-modal');
            if (restoreFocus && mobile.matches) trigger.focus();
        }
    }

    trigger.addEventListener('click', () => setDrawer(true));
    close.addEventListener('click', () => setDrawer(false, true));
    overlay.addEventListener('click', () => setDrawer(false, true));
    document.addEventListener('keydown', (event) => {
        if (drawer.dataset.open !== 'true') return;
        if (event.key === 'Escape') setDrawer(false, true);
        if (event.key === 'Tab') { event.preventDefault(); close.focus(); }
    });
    mobile.addEventListener('change', () => setDrawer(false));
    setDrawer(false);
})();
