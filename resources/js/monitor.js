/**
 * Cauce · television monitor JS (spec §5.11)
 *
 *  - Live clock (ticks locally between polls — cosmetic only).
 *  - AJAX polling of /monitor/datos; the server is the authoritative
 *    source of deadline status.
 *  - Auto-pagination / rotation when a group has more items than fit.
 *  - Full-screen + per-screen theme toggle (default comes from settings).
 *  - Stale-data indicator + automatic recovery from transient failures.
 *
 * No framework — this must run unattended on a TV for days.
 * (The stylesheet is loaded by the Blade layout via @vite.)
 */
import '@fontsource/inter/400.css';
import '@fontsource/inter/500.css';
import '@fontsource/inter/600.css';
import '@fontsource/inter/700.css';
import '@fortawesome/fontawesome-free/css/all.min.css';

(() => {
    const body = document.body;
    if (!body.classList.contains('monitor')) return;

    const endpoint = body.dataset.endpoint;
    const intervalMs = (parseInt(body.dataset.interval, 10) || 45) * 1000;
    const pageSize = parseInt(body.dataset.pageSize, 10) || 4;
    const rotateMs = (parseInt(body.dataset.rotate, 10) || 10) * 1000;
    const STALE_AFTER = intervalMs * 3;

    const clockEl = document.querySelector('[data-clock]');
    const syncEl = document.querySelector('[data-sync]');
    let lastSuccess = Date.now();

    let data = { stats: [], vencidos: [], porVencer: [], vencidosTotal: 0, porVencerTotal: 0 };
    const pageIndex = { vencidos: 0, porVencer: 0 };

    // --- Per-screen theme (persists for this display only) ------------
    const THEME_KEY = 'cauce_monitor_theme';
    const storedTheme = (() => { try { return localStorage.getItem(THEME_KEY); } catch (_) { return null; } })();
    if (storedTheme) body.dataset.theme = storedTheme;

    document.querySelector('[data-theme-toggle]')?.addEventListener('click', () => {
        const next = body.dataset.theme === 'dark' ? 'light' : 'dark';
        body.dataset.theme = next;
        try { localStorage.setItem(THEME_KEY, next); } catch (_) { /* ignore */ }
    });

    document.querySelector('[data-fullscreen]')?.addEventListener('click', () => {
        if (document.fullscreenElement) document.exitFullscreen?.();
        else document.documentElement.requestFullscreen?.();
    });

    // --- Clock + staleness -------------------------------------------
    const pad = (n) => String(n).padStart(2, '0');
    function tick() {
        if (clockEl) {
            const d = new Date();
            clockEl.textContent = `${pad(d.getHours())}:${pad(d.getMinutes())}`;
        }
        body.classList.toggle('is-stale', Date.now() - lastSuccess > STALE_AFTER);
    }
    setInterval(tick, 1000);
    tick();

    // --- Rendering ----------------------------------------------------
    const esc = (s) => String(s).replace(/[&<>"]/g, (c) => (
        { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]
    ));

    function itemHtml(x, restante) {
        return `<article class="item">
            <div>
                <div class="folio">${esc(x.folio)}</div>
                <h3>${esc(x.paso)}</h3>
                <div class="department">${esc(x.departamento)}</div>
            </div>
            <div class="deadline"><strong>${esc(x.plazo)}</strong><small>${restante}</small></div>
        </article>`;
    }

    const emptyHtml = (msg) => `<article class="item empty"><div><h3>${msg}</h3><div class="department">Todo en orden</div></div></article>`;

    function renderGroup(groupEl, key, list, total, restante) {
        if (!groupEl) return;
        const pageCount = Math.max(1, Math.ceil(list.length / pageSize));
        const page = pageIndex[key] % pageCount;
        const start = page * pageSize;
        const slice = list.slice(start, start + pageSize);

        groupEl.querySelectorAll('.item').forEach((n) => n.remove());
        const note = groupEl.querySelector('.group-note');
        const html = slice.length ? slice.map((x) => itemHtml(x, restante)).join('') : emptyHtml('Sin pendientes');
        note.insertAdjacentHTML('beforebegin', html);

        const b = note.querySelector('b');
        if (b) {
            b.textContent = total
                ? `${start + 1}\u2013${Math.min(start + pageSize, list.length)} de ${total}`
                : '0 de 0';
        }
    }

    function render() {
        data.stats.forEach((s) => {
            const el = document.querySelector(`[data-stat="${s.key}"]`);
            if (el) el.textContent = s.value;
        });
        const vc = document.querySelector('[data-count="vencidos"]');
        const pc = document.querySelector('[data-count="porvencer"]');
        if (vc) vc.textContent = `${data.vencidosTotal} expedientes`;
        if (pc) pc.textContent = `${data.porVencerTotal} expedientes`;

        const [redGroup, yellowGroup] = document.querySelectorAll('.board .group');
        renderGroup(redGroup, 'vencidos', data.vencidos, data.vencidosTotal, 'Tiempo excedido');
        renderGroup(yellowGroup, 'porVencer', data.porVencer, data.porVencerTotal, 'Tiempo restante');

        if (syncEl && data.sync) syncEl.textContent = data.sync;
    }

    // Rotate the visible page of each group on its own cadence.
    setInterval(() => {
        pageIndex.vencidos += 1;
        pageIndex.porVencer += 1;
        render();
    }, rotateMs);

    // --- Polling with graceful recovery ------------------------------
    async function poll() {
        try {
            const res = await fetch(endpoint, { headers: { Accept: 'application/json' }, cache: 'no-store' });
            if (!res.ok) throw new Error(`HTTP ${res.status}`);
            data = await res.json();
            lastSuccess = Date.now();
            body.classList.remove('is-stale');
            render();
        } catch (e) {
            // Keep showing the last good board; the stale flag covers UX.
            console.warn('[monitor] actualización fallida, se reintentará', e);
        }
    }

    setInterval(poll, intervalMs);
    poll();
})();
