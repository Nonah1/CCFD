// static/dashboard.js
document.addEventListener('DOMContentLoaded', function () {
    // 1. Dashboard Charts (Management)
    const rawData = document.getElementById('chartData');
    if (rawData) {
        const chartData = JSON.parse(rawData.textContent);
        const brandColors = ['#2c3e50', '#34495e', '#5dade2', '#76d7c4', '#f1c40f', '#e74c3c'];

        const ctxCategory = document.getElementById('categoryChart')?.getContext('2d');
        if (ctxCategory) {
            new Chart(ctxCategory, {
                type: 'doughnut',
                data: {
                    labels: chartData.categoryLabels,
                    datasets: [{ data: chartData.categoryData, backgroundColor: brandColors }]
                },
                options: { responsive: true, maintainAspectRatio: false, cutout: '60%' }
            });
        }

        const ctxHour = document.getElementById('hourChart')?.getContext('2d');
        if (ctxHour) {
            new Chart(ctxHour, {
                type: 'bar',
                data: {
                    labels: chartData.hourLabels.map(h => (h < 10 ? '0' : '') + h + ':00'),
                    datasets: [{ label: 'Fraud Count', data: chartData.hourData, backgroundColor: '#e74c3c' }]
                },
                options: { responsive: true, maintainAspectRatio: false }
            });
        }
    }

    // 2. Smart Auto-refresh for Live Feed (Investigations)
    if (document.querySelector('.live-feed-box')) {
        setInterval(function() {
            // ONLY refresh if the user is NOT typing in an input or select box
            const activeEl = document.activeElement;
            const isTyping = activeEl && (activeEl.tagName === 'INPUT' || activeEl.tagName === 'SELECT' || activeEl.tagName === 'TEXTAREA');
            
            if (!isTyping) {
                window.location.reload();
            }
        }, 10000);
    }
});
