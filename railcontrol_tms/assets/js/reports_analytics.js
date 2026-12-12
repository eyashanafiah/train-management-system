(function () {
    'use strict';

    const data = window.member7ChartData;
    if (!data || typeof Chart === 'undefined') return;

    Chart.defaults.font.family = "'DM Sans', sans-serif";
    Chart.defaults.color = '#748296';
    Chart.defaults.plugins.legend.labels.usePointStyle = true;
    Chart.defaults.plugins.legend.labels.boxWidth = 9;

    function renderDoughnut(id, labels, values) {
        const canvas = document.getElementById(id);
        if (!canvas) return;
        new Chart(canvas, {
            type: 'doughnut',
            data: {
                labels: labels,
                datasets: [{ data: values, backgroundColor: ['#d9534f', '#e5a32c', '#19b6ad', '#4f83cc'], borderWidth: 0, hoverOffset: 5 }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '66%',
                plugins: { legend: { position: 'bottom' } }
            }
        });
    }

    function renderBar(id, labels, values, label, horizontal) {
        const canvas = document.getElementById(id);
        if (!canvas) return;
        new Chart(canvas, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{ label: label, data: values, backgroundColor: '#19b6ad', borderRadius: 6, maxBarThickness: 42 }]
            },
            options: {
                indexAxis: horizontal ? 'y' : 'x',
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { beginAtZero: true, grid: { display: !horizontal }, ticks: { precision: 0 } },
                    y: { beginAtZero: true, grid: { display: horizontal }, ticks: { precision: 0 } }
                }
            }
        });
    }

    renderDoughnut('priorityChart', data.priorityLabels || [], data.priorityValues || []);
    renderDoughnut('conditionChart', data.conditionLabels || [], data.conditionValues || []);
    renderBar('statusChart', data.statusLabels || [], data.statusValues || [], 'Issues', true);
    renderBar('monthlyChart', data.monthLabels || [], data.monthValues || [], 'Reports', false);
})();
