import Chart from 'chart.js/auto';

function renderCharts() {
    document.querySelectorAll('canvas[data-chart]:not([data-ready])').forEach((canvas) => {
        const source = document.getElementById(canvas.dataset.chart);

        if (!source) {
            return;
        }

        const payload = JSON.parse(source.textContent);
        const type = canvas.dataset.type;
        const config = {
            type,
            data: {
                labels: payload.labels,
                datasets: [{
                    label: canvas.dataset.title,
                    data: payload.values,
                }],
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { display: type === 'pie' },
                },
            },
        };

        if (type !== 'pie') {
            config.options.scales = { y: { beginAtZero: true } };
        }

        new Chart(canvas, config);
        canvas.dataset.ready = '1';
    });
}

document.addEventListener('DOMContentLoaded', renderCharts);
document.addEventListener('livewire:navigated', renderCharts);
