// Analytics Page JavaScript - Chart.js Integration

let analyticsCharts = {
    visitorTrend: null,
    peakHours: null,
    purpose: null,
    vehicle: null
};

document.addEventListener('DOMContentLoaded', function() {
    initializeAnalytics();
    setupDateFilters();
});

// Initialize analytics page
function initializeAnalytics() {
    loadAnalytics();
}

// Setup date filter
function setupDateFilters() {
    const dateFrom = document.getElementById('date-from');
    const dateTo = document.getElementById('date-to');

    // Set default dates (last 30 days)
    const today = new Date();
    const thirtyDaysAgo = new Date(today.getTime() - (30 * 24 * 60 * 60 * 1000));

    dateFrom.valueAsDate = thirtyDaysAgo;
    dateTo.valueAsDate = today;
}

// Load analytics data
async function loadAnalytics() {
    const dateFrom = document.getElementById('date-from').value;
    const dateTo = document.getElementById('date-to').value;

    try {
        const response = await apiCall('api/get-analytics.php', 'GET', {
            from: dateFrom,
            to: dateTo,
            metric: 'all'
        });

        if (response.success) {
            renderAnalyticsCharts(response.data);
            updateStatistics(response.data);
            updateCompaniesTable(response.data.companies);
        } else {
            showError(response.message || 'Failed to load analytics');
        }
    } catch (error) {
        showError('Error loading analytics: ' + error.message);
    }
}

// Render all analytics charts
function renderAnalyticsCharts(data) {
    // Visitor Trend Chart
    renderVisitorTrendChart(data.daily);

    // Peak Hours Chart
    renderPeakHoursChart(data.hourly);

    // Purpose Distribution Chart
    renderPurposeChart(data.purpose);

    // Vehicle Types Chart
    renderVehicleChart(data.vehicle_type);
}

// Render visitor trend chart
function renderVisitorTrendChart(dailyData) {
    const ctx = document.getElementById('visitorTrendChart');
    if (!ctx) return;

    if (analyticsCharts.visitorTrend) {
        analyticsCharts.visitorTrend.destroy();
    }

    analyticsCharts.visitorTrend = new Chart(ctx, {
        type: 'line',
        data: {
            labels: dailyData.labels || [],
            datasets: [{
                label: 'Daily Visitors',
                data: dailyData.data || [],
                borderColor: '#8B0000',
                backgroundColor: 'rgba(139, 0, 0, 0.1)',
                borderWidth: 2,
                fill: true,
                tension: 0.3
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: true,
                    position: 'top'
                }
            },
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });
}

// Render peak hours chart
function renderPeakHoursChart(hourlyData) {
    const ctx = document.getElementById('peakHoursChart');
    if (!ctx) return;

    if (analyticsCharts.peakHours) {
        analyticsCharts.peakHours.destroy();
    }

    analyticsCharts.peakHours = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: hourlyData.labels || [],
            datasets: [{
                label: 'Visitors per Hour',
                data: hourlyData.data || [],
                backgroundColor: '#8B0000',
                borderColor: '#8B0000',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            indexAxis: 'x',
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });
}

// Render purpose distribution chart
function renderPurposeChart(purposeData) {
    const ctx = document.getElementById('purposeChart');
    if (!ctx) return;

    if (analyticsCharts.purpose) {
        analyticsCharts.purpose.destroy();
    }

    const colors = [
        '#8B0000',
        '#27AE60',
        '#3498db',
        '#f39c12',
        '#e74c3c',
        '#9b59b6',
        '#1abc9c',
        '#34495e'
    ];

    analyticsCharts.purpose = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: purposeData.labels || [],
            datasets: [{
                data: purposeData.data || [],
                backgroundColor: colors.slice(0, purposeData.labels.length)
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
}

// Render vehicle types chart
function renderVehicleChart(vehicleData) {
    const ctx = document.getElementById('vehicleChart');
    if (!ctx) return;

    if (analyticsCharts.vehicle) {
        analyticsCharts.vehicle.destroy();
    }

    analyticsCharts.vehicle = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: vehicleData.labels || [],
            datasets: [{
                label: 'Vehicles',
                data: vehicleData.data || [],
                backgroundColor: '#27AE60',
                borderColor: '#27AE60',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            indexAxis: 'y',
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                x: {
                    beginAtZero: true
                }
            }
        }
    });
}

// Update statistics summary
function updateStatistics(data) {
    document.getElementById('stat-total').textContent = data.total_visitors || '0';
    document.getElementById('stat-duration').textContent = data.avg_duration || '0m';
    document.getElementById('stat-companies').textContent = data.unique_companies || '0';
    document.getElementById('stat-peak').textContent = data.peak_hour || '-';
}

// Update companies table
function updateCompaniesTable(companiesData) {
    const tbody = document.getElementById('companies-tbody');
    if (!tbody) return;

    if (!companiesData || companiesData.length === 0) {
        tbody.innerHTML = '<tr><td colspan="3" class="text-center">No data available</td></tr>';
        return;
    }

    tbody.innerHTML = companiesData.map(company => `
        <tr>
            <td>${escapeHtml(company.name)}</td>
            <td>${company.visits}</td>
            <td>${company.percentage}%</td>
        </tr>
    `).join('');
}

// Utility function to escape HTML
function escapeHtml(text) {
    const map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return text.replace(/[&<>"']/g, m => map[m]);
}