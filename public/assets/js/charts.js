document.addEventListener('DOMContentLoaded', function () {
    if (!window.Chart) {
        return;
    }
    document.querySelectorAll('canvas[data-chart-type]').forEach(function (canvas) {
        var type = canvas.getAttribute('data-chart-type') || 'bar';
        var labels = JSON.parse(canvas.getAttribute('data-chart-labels') || '[]');
        var values = JSON.parse(canvas.getAttribute('data-chart-values') || '[]');
        var label = canvas.getAttribute('data-chart-label') || 'Jumlah';
        if (!Array.isArray(labels) || labels.length === 0) {
            return;
        }
        var palette = ['#103C30', '#24634D', '#3D7E66', '#6BA18C', '#9EC2B3', '#CBDED6'];
        new window.Chart(canvas, {
            type: type,
            data: {
                labels: labels,
                datasets: [{
                    label: label,
                    data: values,
                    backgroundColor: type === 'doughnut' ? palette : '#103C30',
                    borderColor: '#103C30',
                    borderRadius: type === 'bar' ? 6 : 0,
                    tension: 0.25
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: type === 'doughnut', position: 'bottom' }
                },
                scales: type === 'doughnut' ? {} : {
                    y: { beginAtZero: true, ticks: { precision: 0 } }
                }
            }
        });
    });
});
