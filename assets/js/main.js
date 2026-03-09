/* ========================================
   Main JavaScript Functions
   ======================================== */

// Format bytes to human readable format
function formatBytes(bytes) {
    if (bytes === 0) return '0 B';
    const k = 1024;
    const sizes = ['B', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}

// Format number with thousand separator
function formatNumber(num) {
    return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
}

// Show loading spinner
function showLoading(elementId) {
    const element = document.getElementById(elementId);
    if (element) {
        element.innerHTML = '<div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div>';
    }
}

// Check SNMP and fetch data
function fetchMonitoringData(apId) {
    const url = '/api/snmp_fetch.php?id_ap=' + apId;
    
    fetch(url)
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                updateMonitoringDisplay(data.data);
            } else {
                console.error('Error:', data.message);
            }
        })
        .catch(error => console.error('Fetch error:', error));
}

// Update monitoring display
function updateMonitoringDisplay(data) {
    // Update status
    const statusBadge = document.getElementById('status-' + data.id_ap);
    if (statusBadge) {
        statusBadge.innerHTML = '<span class="status-indicator ' + (data.status_ap === 'Online' ? 'online' : 'offline') + '"></span>' + data.status_ap;
    }
    
    // Update traffic in
    const trafficInElement = document.getElementById('traffic-in-' + data.id_ap);
    if (trafficInElement) {
        trafficInElement.textContent = formatBytes(data.trafik_in);
    }
    
    // Update traffic out
    const trafficOutElement = document.getElementById('traffic-out-' + data.id_ap);
    if (trafficOutElement) {
        trafficOutElement.textContent = formatBytes(data.trafik_out);
    }
    
    // Update user count
    const userElement = document.getElementById('users-' + data.id_ap);
    if (userElement) {
        userElement.textContent = formatNumber(data.jumlah_user) + ' user(s)';
    }
}

// Refresh all monitoring data
function refreshAllData() {
    const refreshBtn = document.querySelector('.btn-refresh');
    if (refreshBtn) {
        refreshBtn.disabled = true;
        const originalText = refreshBtn.innerHTML;
        refreshBtn.innerHTML = '<i class="bi bi-arrow-clockwise"></i> Refreshing...';
        
        setTimeout(() => {
            location.reload();
        }, 1000);
    }
}

// Confirm delete action
function confirmDelete(message) {
    return confirm(message || 'Apakah Anda yakin ingin menghapus data ini?');
}

// Initialize tooltips
function initializeTooltips() {
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
}

// Initialize popovers
function initializePopovers() {
    const popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
    popoverTriggerList.map(function (popoverTriggerEl) {
        return new bootstrap.Popover(popoverTriggerEl);
    });
}

// Setup chart default options
Chart.defaults.font.family = "'Segoe UI', Tahoma, Geneva, Verdana, sans-serif";
Chart.defaults.plugins.legend.display = true;
Chart.defaults.plugins.legend.position = 'top';
Chart.defaults.plugins.tooltip.backgroundColor = 'rgba(0, 0, 0, 0.8)';
Chart.defaults.plugins.tooltip.borderColor = '#ddd';
Chart.defaults.plugins.tooltip.borderWidth = 1;

// Create line chart for traffic (upload/download)
function createTrafficChart(canvasId, labels, dataIn, dataOut) {
    const ctx = document.getElementById(canvasId);
    if (!ctx) return null;

    return new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'Download (In)',
                    data: dataIn,
                    borderColor: '#667eea',
                    backgroundColor: 'rgba(102, 126, 234, 0.1)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.4,
                    pointBackgroundColor: '#667eea',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6
                },
                {
                    label: 'Upload (Out)',
                    data: dataOut,
                    borderColor: '#f5803e',
                    backgroundColor: 'rgba(245, 128, 62, 0.1)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.4,
                    pointBackgroundColor: '#f5803e',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: true,
                    labels: {
                        usePointStyle: true,
                        padding: 20
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return value + ' MB';
                        }
                    }
                }
            }
        }
    });
}

// Create bar chart for multiple AP status
function createStatusChart(canvasId, labels, onlineData, offlineData) {
    const ctx = document.getElementById(canvasId);
    if (!ctx) return null;

    return new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Online',
                data: onlineData,
                backgroundColor: '#28a745'
            }, {
                label: 'Offline',
                data: offlineData,
                backgroundColor: '#dc3545'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            indexAxis: 'y',
            plugins: {
                legend: {
                    display: true
                }
            },
            scales: {
                x: {
                    stacked: true
                },
                y: {
                    stacked: true
                }
            }
        }
    });
}

// Real-time clock
function updateClock() {
    const now = new Date();
    const timeString = now.toLocaleTimeString('id-ID');
    const dateString = now.toLocaleDateString('id-ID', {
        weekday: 'long',
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    });
    
    const clockElement = document.getElementById('clock');
    if (clockElement) {
        clockElement.textContent = dateString + ' ' + timeString;
    }
}

// Initialize on document ready
document.addEventListener('DOMContentLoaded', function() {
    initializeTooltips();
    initializePopovers();
    updateClock();
    setInterval(updateClock, 1000);
});
