import {
    Chart,
    BarController,
    BarElement,
    LineController,
    LineElement,
    PointElement,
    CategoryScale,
    LinearScale,
    Tooltip,
    Legend,
    Filler,
} from 'chart.js';

Chart.register(
    BarController,
    BarElement,
    LineController,
    LineElement,
    PointElement,
    CategoryScale,
    LinearScale,
    Tooltip,
    Legend,
    Filler,
);

function token(name) {
    return getComputedStyle(document.documentElement).getPropertyValue(name).trim();
}

function stackedConfig(rows) {
    return {
        type: 'bar',
        data: {
            labels: rows.map((row) => row.label),
            datasets: [
                { label: 'Médico', data: rows.map((row) => row.doctor), backgroundColor: token('--green-600'), stack: 'total' },
                { label: 'Clínica', data: rows.map((row) => row.clinic), backgroundColor: token('--clay-500'), stack: 'total' },
                { label: 'Referido', data: rows.map((row) => row.referral), backgroundColor: token('--grey'), stack: 'total' },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                x: { stacked: true },
                y: { stacked: true, beginAtZero: true },
            },
        },
    };
}

function lineConfig(rows) {
    return {
        type: 'line',
        data: {
            labels: rows.map((row) => row.label),
            datasets: [{
                label: 'Ingresos (Bs)',
                data: rows.map((row) => row.amount),
                borderColor: token('--green-600'),
                backgroundColor: token('--green-100'),
                tension: 0.3,
                fill: true,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: { y: { beginAtZero: true } },
        },
    };
}

/**
 * Creates, updates, or (if the canvas element was replaced by a Livewire
 * SPA navigation) recreates a Chart.js instance bound to `canvasId`.
 */
function upsertChart(existing, canvasId, config) {
    const canvas = document.getElementById(canvasId);

    if (!canvas) {
        existing?.destroy();
        return null;
    }

    if (existing && existing.canvas === canvas) {
        existing.data = config.data;
        existing.options = config.options;
        existing.update();
        return existing;
    }

    existing?.destroy();

    return new Chart(canvas, config);
}

let charts = {
    consultations: null,
    studies: null,
    study: null,
};

document.addEventListener('livewire:init', () => {
    Livewire.on('financials-chart-updated', ({ consultations, studies, study }) => {
        charts.consultations = upsertChart(charts.consultations, 'financials-consultations-chart', stackedConfig(consultations ?? []));
        charts.studies = upsertChart(charts.studies, 'financials-studies-chart', stackedConfig(studies ?? []));
        charts.study = upsertChart(charts.study, 'financials-study-chart', lineConfig(study ?? []));
    });
});

// Belt-and-suspenders: proactively tear down on SPA navigation so no
// Chart.js instance is left holding a reference to a detached canvas.
document.addEventListener('livewire:navigating', () => {
    Object.values(charts).forEach((chart) => chart?.destroy());
    charts = { consultations: null, studies: null, study: null };
});
