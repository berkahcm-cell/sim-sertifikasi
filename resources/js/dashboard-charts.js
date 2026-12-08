import {
    ArcElement,
    BarController,
    BarElement,
    CategoryScale,
    Chart,
    DoughnutController,
    Filler,
    Legend,
    LineController,
    LineElement,
    LinearScale,
    PointElement,
    Tooltip,
} from 'chart.js';

Chart.register(
    ArcElement,
    BarController,
    BarElement,
    CategoryScale,
    DoughnutController,
    Filler,
    Legend,
    LineController,
    LineElement,
    LinearScale,
    PointElement,
    Tooltip,
);

window.Chart = Chart;

const palette = [
    '#1d4ed8',
    '#0ea5e9',
    '#10b981',
    '#f59e0b',
    '#ef4444',
    '#8b5cf6',
    '#14b8a6',
    '#64748b',
    '#ec4899',
    '#84cc16',
];

function withAlpha(hex, alpha) {
    const value = hex.replace('#', '');
    const bigint = parseInt(value, 16);
    const r = (bigint >> 16) & 255;
    const g = (bigint >> 8) & 255;
    const b = bigint & 255;

    return `rgba(${r}, ${g}, ${b}, ${alpha})`;
}

function hydrateDatasets(datasets, type) {
    return datasets.map((dataset, index) => {
        const color = dataset.color || palette[index % palette.length];

        if (type === 'doughnut') {
            return {
                label: dataset.label,
                data: dataset.data,
                backgroundColor: palette,
                borderColor: '#ffffff',
                borderWidth: 2,
                hoverOffset: 6,
            };
        }

        if (type === 'line') {
            return {
                label: dataset.label,
                data: dataset.data,
                borderColor: color,
                backgroundColor: withAlpha(color, 0.14),
                fill: dataset.fill ?? true,
                borderWidth: 2,
                tension: 0.35,
                pointRadius: 3,
                pointHoverRadius: 5,
            };
        }

        return {
            label: dataset.label,
            data: dataset.data,
            backgroundColor: withAlpha(color, 0.75),
            borderColor: color,
            borderWidth: 1,
            borderRadius: 6,
            maxBarThickness: 38,
        };
    });
}

function buildOptions(type) {
    const options = {
        responsive: true,
        maintainAspectRatio: false,
        interaction: {
            mode: type === 'doughnut' ? 'nearest' : 'index',
            intersect: false,
        },
        plugins: {
            legend: {
                position: 'bottom',
                labels: {
                    boxWidth: 12,
                    usePointStyle: true,
                    padding: 14,
                },
            },
            tooltip: {
                padding: 10,
            },
        },
    };

    if (type === 'doughnut') {
        options.cutout = '62%';
    } else {
        options.scales = {
            x: {
                grid: { display: false },
            },
            y: {
                beginAtZero: true,
                ticks: { precision: 0 },
                grid: { color: 'rgba(148, 163, 184, 0.18)' },
            },
        };
    }

    return options;
}

function initializeCharts() {
    document.querySelectorAll('canvas[data-dashboard-chart]').forEach((canvas) => {
        if (canvas.dataset.chartReady === '1') {
            return;
        }

        let labels;
        let datasets;

        try {
            labels = JSON.parse(canvas.dataset.chartLabels || '[]');
            datasets = JSON.parse(canvas.dataset.chartDatasets || '[]');
        } catch {
            return;
        }

        if (! Array.isArray(labels) || ! Array.isArray(datasets) || labels.length === 0) {
            return;
        }

        const type = canvas.dataset.chartType || 'line';

        new Chart(canvas, {
            type,
            data: {
                labels,
                datasets: hydrateDatasets(datasets, type),
            },
            options: buildOptions(type),
        });

        canvas.dataset.chartReady = '1';
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeCharts);
} else {
    initializeCharts();
}
