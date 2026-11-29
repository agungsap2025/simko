import './bootstrap';
import Chart from 'chart.js/auto';

function renderCharts() {
    document.querySelectorAll('[data-simko-chart]').forEach(canvas => {
        if (Chart.getChart(canvas)) return;
        const data = JSON.parse(canvas.dataset.simkoChart);
        const measure = canvas.dataset.chartMeasure || '';
        const numericValues = data.datasets.flatMap(dataset => dataset.data).filter(value => value !== null);
        const integers = numericValues.every(Number.isInteger);
        new Chart(canvas, {
            type: canvas.dataset.chartType || 'bar',
            data,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { display: data.datasets.length > 1, position: 'bottom', labels: { boxWidth: 10, padding: 14 } },
                    tooltip: {
                        callbacks: {
                            label(context) {
                                const value = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 6 }).format(context.parsed.y);
                                return `${context.dataset.label}: ${value}${measure ? ` ${measure}` : ''}`;
                            },
                            afterLabel(context) {
                                const status = context.dataset.validationStatuses?.[context.dataIndex];
                                return status ? (status === 'approved' ? 'Disahkan' : 'Belum disahkan') : '';
                            },
                        },
                    },
                },
                scales: {
                    x: { grid: { display: false }, ticks: { font: { size: 11 }, maxRotation: 45, minRotation: 0 } },
                    y: { beginAtZero: true, title: { display: Boolean(measure), text: measure }, ticks: integers ? { precision: 0 } : {}, grid: { color: '#eef2f7' } },
                },
            },
        });
    });
}
document.addEventListener('DOMContentLoaded', renderCharts);
document.addEventListener('livewire:navigated', renderCharts);

document.addEventListener('livewire:navigating', () => {
    document.querySelectorAll('[data-simko-chart]').forEach(canvas => Chart.getChart(canvas)?.destroy());
});
