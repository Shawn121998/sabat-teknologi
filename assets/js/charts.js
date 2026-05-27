document.addEventListener('DOMContentLoaded', function () {
    function buildChart(canvasId, chartType, labelText) {
        var canvas = document.getElementById(canvasId);
        if (!canvas) {
            return;
        }

        var labels = JSON.parse(canvas.dataset.labels || '[]');
        var values = JSON.parse(canvas.dataset.values || '[]');
        var ctx = canvas.getContext('2d');

        new Chart(ctx, {
            type: chartType,
            data: {
                labels: labels,
                datasets: [{
                    label: labelText,
                    data: values,
                    backgroundColor: [
                        '#6366f1',
                        '#22c55e',
                        '#f59e0b',
                        '#14b8a6',
                        '#fb7185',
                        '#38bdf8'
                    ],
                    borderWidth: 0,
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { color: '#e2e8f0' }
                    }
                },
                scales: {
                    x: { ticks: { color: '#cbd5e1' }, grid: { color: 'rgba(148, 163, 184, 0.12)' } },
                    y: { ticks: { color: '#cbd5e1' }, grid: { color: 'rgba(148, 163, 184, 0.12)' } }
                }
            }
        });
    }

    buildChart('browserChart', 'doughnut', 'Browser Usage');
    buildChart('scoreChart', 'bar', 'Awareness Score Distribution');
});
