/**
 * Cauce · workflow template builder
 * SortableJS drag-and-drop reordering of steps (spec §5.3), persisted to
 * the backend. Loaded only on the builder page.
 */
import Sortable from 'sortablejs';

(() => {
    const list = document.getElementById('step-list');
    if (!list) return;

    const url = list.dataset.reorderUrl;
    const csrf = list.dataset.csrf;

    Sortable.create(list, {
        handle: '.drag-handle',
        animation: 150,
        ghostClass: 'step-dragging',
        onEnd: async () => {
            const order = Array.from(list.querySelectorAll('.step-card'))
                .map((el) => Number(el.dataset.stepId));
            try {
                const res = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                        Accept: 'application/json',
                    },
                    body: JSON.stringify({ order }),
                });
                if (!res.ok) throw new Error(`HTTP ${res.status}`);
                // Renumber the visible position labels without a full reload.
                list.querySelectorAll('.step-card strong').forEach((el, i) => {
                    el.textContent = el.textContent.replace(/^\d+\./, `${i + 1}.`);
                });
            } catch (e) {
                console.error('[builder] no se pudo guardar el orden', e);
                window.location.reload(); // fall back to server truth
            }
        },
    });
})();
