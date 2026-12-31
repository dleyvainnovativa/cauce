/**
 * Cauce · reports charts (spec §5.12)
 * Renders the report charts with Chart.js from the JSON embedded by the
 * Blade view. Loaded only on the reports page.
 */
import Chart from 'chart.js/auto';

(() => {
    const el = document.getElementById('report-charts');
    if (!el) return;
    let data;
    try { data = JSON.parse(el.textContent); } catch (_) { return; }

    const GREEN = '#207457';
    const AMBER = '#a66c14';
    const INK = '#24352e';
    const GRID = '#eef1ed';

    Chart.defaults.font.family = 'Arial, "Segoe UI", sans-serif';
    Chart.defaults.color = '#627568';

    const steps = document.getElementById('chart-steps');
    if (steps && data.steps?.labels?.length) {
        new Chart(steps, {
            type: 'bar',
            data: {
                labels: data.steps.labels,
                datasets: [
                    { label: 'Real', data: data.steps.actual, backgroundColor: AMBER },
                    { label: 'Esperado', data: data.steps.expected, backgroundColor: GREEN },
                ],
            },
            options: {
                responsive: true,
                scales: { y: { beginAtZero: true, grid: { color: GRID }, title: { display: true, text: 'Horas hábiles' } }, x: { grid: { display: false } } },
                plugins: { legend: { position: 'bottom' } },
            },
        });
    }

    const trend = document.getElementById('chart-trend');
    if (trend && data.trend?.labels?.length) {
        new Chart(trend, {
            type: 'line',
            data: {
                labels: data.trend.labels,
                datasets: [{ label: 'Concluidos', data: data.trend.data, borderColor: GREEN, backgroundColor: 'rgba(32,116,87,.12)', fill: true, tension: 0.3 }],
            },
            options: { responsive: true, scales: { y: { beginAtZero: true, grid: { color: GRID }, ticks: { precision: 0 } }, x: { grid: { display: false } } }, plugins: { legend: { display: false } } },
        });
    }

    const overdue = document.getElementById('chart-overdue-dept');
    if (overdue && data.overdueDept?.labels?.length) {
        new Chart(overdue, {
            type: 'bar',
            data: { labels: data.overdueDept.labels, datasets: [{ label: 'Vencidos', data: data.overdueDept.data, backgroundColor: '#b83938' }] },
            options: { indexAxis: 'y', responsive: true, scales: { x: { beginAtZero: true, grid: { color: GRID }, ticks: { precision: 0 } }, y: { grid: { display: false } } }, plugins: { legend: { display: false } } },
        });
    }
})();
