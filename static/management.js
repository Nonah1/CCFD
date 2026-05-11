// static/management.js - Using Chart.js for convenience with custom styling
document.addEventListener('DOMContentLoaded', function () {
    // Get the dynamic data passed from PHP
    const rawData = document.getElementById('chartData');
    if (!rawData) return;
    const chartData = JSON.parse(rawData.textContent);

    const brandColors = ['#2c3e50', '#34495e', '#5dade2', '#76d7c4', '#f1c40f', '#e74c3c'];

    // 1. Merchant Category Donut Chart
    const ctxCategory = document.getElementById('categoryChart').getContext('2d');
    new Chart(ctxCategory, {
        type: 'doughnut',
        data: {
            labels: chartData.categoryLabels,
            datasets: [{
                data: chartData.categoryData,
                backgroundColor: brandColors,
                borderWidth: 2,
                borderColor: '#ffffff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '60%',
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        color: '#2c3e50',
                        font: { size: 12, weight: 'bold' }
                    }
                }
            }
        }
    });

    // 2. Fraud Over Time Bar Chart
    const ctxHour = document.getElementById('hourChart').getContext('2d');
    // Format the hour labels (0-23 to 00:00, etc)
    const formattedLabels = chartData.hourLabels.map(h => (h < 10 ? '0' : '') + h + ':00');

    new Chart(ctxHour, {
        type: 'bar',
        data: {
            labels: formattedLabels,
            datasets: [{
                label: 'Fraud Count',
                data: chartData.hourData,
                backgroundColor: '#e74c3c',
                borderRadius: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { stepSize: 1, color: '#7f8c8d' },
                    grid: { color: '#f1f1f1' }
                },
                x: {
                    ticks: {
                        color: '#7f8c8d',
                        callback: function(val, index) {
                            // Only show every 4th label to avoid crowding
                            return index % 4 === 0 ? this.getLabelForValue(val) : '';
                        }
                    },
                    grid: { display: false }
                }
            },
            plugins: {
                legend: { display: false }
            }
        }
    });
});
