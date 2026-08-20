/* ============================================================================
   ACAMMS - Dashboard JavaScript
   ============================================================================ */

let peakHoursChart = null;
let autoRefreshInterval = null;

document.addEventListener('DOMContentLoaded', () => {
    loadDashboard();
    setupAutoRefresh();
    setupSearchAndFilter();
});

// ============================================================================
// DASHBOARD LOADING
// ============================================================================

async function loadDashboard() {
    const dashboard = await apiCall('get-dashboard.php', 'GET');
    
    if (dashboard && dashboard.success) {
        updateDashboardUI(dashboard.data);
    } else {
        showError('Failed to load dashboard data');
    }
}

function updateDashboardUI(data) {
    if (!data) return;
    
    // Update counters
    updateCounters(data.occupancy);
    
    // Update active visitors table
    if (data.active_visitors) {
        updateVisitorsTable(data.active_visitors);
    }
    
    // Update recent activities
    if (data.recent_activities) {
        updateActivitiesTab(data.recent_activities);
    }
    
    // Update peak hours chart
    if (data.peak_hours) {
        updatePeakHoursChart(data.peak_hours);
    }
    
    // Update last update time
    updateLastUpdate();
}

function updateCounters(occupancy) {
    const counters = {
        'counter-visitors': occupancy.visitors_total_arrived,
        'counter-active': occupancy.visitors_currently_active,
        'counter-vehicles': occupancy.vehicles_total_entered,
        'counter-exits': occupancy.visitors_total_exited
    };
    
    Object.entries(counters).forEach(([id, value]) => {
        const element = document.getElementById(id);
        if (element) {
            element.textContent = value;
            
            // Add animation
            element.classList.add('update-animate');
            setTimeout(() => {
                element.classList.remove('update-animate');
            }, 500);
        }
    });
}

function updateVisitorsTable(visitors) {
    const tableBody = document.getElementById('visitors-table-body');
    if (!tableBody) return;
    
    if (!visitors || visitors.length === 0) {
        tableBody.innerHTML = '<tr><td colspan="7" class="text-center">No active visitors</td></tr>';
        return;
    }
    
    const rows = visitors.map(visitor => `
        <tr>
            <td><strong>${escapeHtml(visitor.reference)}</strong></td>
            <td>${escapeHtml(visitor.name)}</td>
            <td>${escapeHtml(visitor.company)}</td>
            <td>${escapeHtml(visitor.purpose)}</td>
            <td>${formatTime(visitor.arrival_time)}</td>
            <td>${visitor.duration_minutes} mins</td>
            <td>
                <div class="action-buttons">
                    <button class="btn btn-action btn-exit" onclick="openExitModal(${visitor.id}, '${escapeHtml(visitor.reference)}', '${escapeHtml(visitor.name)}')">
                        Exit
                    </button>
                </div>
            </td>
        </tr>
    `).join('');
    
    tableBody.innerHTML = rows;
}

function updateActivitiesTab(activities) {
    const container = document.getElementById('activities-container');
    if (!container) return;
    
    if (!activities || activities.length === 0) {
        container.innerHTML = '<p class="text-center">No recent activities</p>';
        return;
    }
    
    const html = activities.map(activity => `
        <div class="activity-item">
            <div class="activity-time">${formatTime(activity.timestamp)}</div>
            <div class="activity-content">
                <strong>${escapeHtml(activity.user || 'System')}</strong>
                <p>${escapeHtml(activity.action)}: ${escapeHtml(activity.description)}</p>
            </div>
            <div class="activity-status ${activity.status}">${activity.status}</div>
        </div>
    `).join('');
    
    container.innerHTML = html;
}

function updatePeakHoursChart(peakHours) {
    const ctx = document.getElementById('peakHoursChart');
    if (!ctx) return;
    
    const labels = peakHours.map(h => `${h.hour}:00`);
    const data = peakHours.map(h => h.count);
    
    // Destroy existing chart
    if (peakHoursChart) {
        peakHoursChart.destroy();
    }
    
    peakHoursChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Visitors per Hour',
                data: data,
                backgroundColor: 'rgba(139, 0, 0, 0.6)',
                borderColor: 'rgba(139, 0, 0, 1)',
                borderWidth: 2,
                borderRadius: 4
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
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1
                    }
                }
            }
        }
    });
}

function updateLastUpdate() {
    const element = document.getElementById('last-update');
    if (element) {
        const now = new Date();
        element.textContent = `Last updated: ${now.toLocaleTimeString()}`;
    }
}

// ============================================================================
// AUTO REFRESH
// ============================================================================

function setupAutoRefresh() {
    if (autoRefreshInterval) clearInterval(autoRefreshInterval);
    autoRefreshInterval = setInterval(loadDashboard, 30000); // 30 seconds
}

function stopAutoRefresh() {
    if (autoRefreshInterval) {
        clearInterval(autoRefreshInterval);
    }
}

function refreshDashboard() {
    loadDashboard();
}

// ============================================================================
// SEARCH & FILTER
// ============================================================================

function setupSearchAndFilter() {
    const searchInput = document.getElementById('search-input');
    if (searchInput) {
        searchInput.addEventListener('keypress', (e) => {
            if (e.key === 'Enter') {
                performSearch();
            }
        });
    }
}

async function performSearch() {
    const searchInput = document.getElementById('search-input');
    const filterStatus = document.getElementById('filter-status');
    
    if (!searchInput || !searchInput.value.trim()) {
        loadDashboard();
        return;
    }
    
    const query = searchInput.value.trim();
    const status = filterStatus ? filterStatus.value : '';
    
    const response = await apiCall(`get-visitors.php?q=${encodeURIComponent(query)}&type=search`, 'GET');
    
    if (response && response.success) {
        updateVisitorsTable(response.data.visitors);
    } else {
        showError('Search failed');
    }
}

// ============================================================================
// EXIT MODAL
// ============================================================================

function openExitModal(visitorId, reference, name) {
    const modal = document.getElementById('exit-modal');
    if (!modal) return;
    
    // Populate modal
    document.getElementById('exit-reference').textContent = reference;
    document.getElementById('exit-name').textContent = name;
    document.getElementById('exit-remarks').value = '';
    
    // Set form submission
    const form = document.getElementById('exit-form');
    form.onsubmit = async (e) => {
        e.preventDefault();
        
        const remarks = document.getElementById('exit-remarks').value;
        
        const response = await apiCall('mark-exit.php', 'POST', {
            visitor_id: visitorId,
            remarks: remarks
        });
        
        if (response && response.success) {
            showSuccess('Visitor exit recorded successfully');
            closeExitModal();
            loadDashboard();
        } else {
            showError(response?.message || 'Failed to record exit');
        }
    };
    
    // Show modal
    modal.classList.remove('hidden');
}

function closeExitModal() {
    const modal = document.getElementById('exit-modal');
    if (modal) {
        modal.classList.add('hidden');
    }
}

// Close modal when clicking outside
document.addEventListener('click', (e) => {
    const modal = document.getElementById('exit-modal');
    if (modal && !modal.classList.contains('hidden') && e.target === modal) {
        closeExitModal();
    }
});

// ============================================================================
// TAB SWITCHING
// ============================================================================

function switchTab(tabName) {
    // Hide all tabs
    document.querySelectorAll('.tab-content').forEach(tab => {
        tab.classList.remove('active');
    });
    
    // Remove active class from all buttons
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.classList.remove('active');
    });
    
    // Show selected tab
    const tab = document.getElementById(tabName);
    const btn = event ? event.target : null;
    
    if (tab) {
        tab.classList.add('active');
        if (btn) {
            btn.classList.add('active');
        }
    }
}

// ============================================================================
// PAGE NAVIGATION
// ============================================================================

function navigatePage(page) {
    const pageMap = {
        'dashboard': 'dashboard.html',
        'visitors': 'dashboard.html?tab=visitors',
        'analytics': 'analytics.html',
        'reports': 'reports.html',
        'users': 'users.html',
        'settings': 'settings.html'
    };
    
    if (pageMap[page]) {
        window.location.href = pageMap[page];
    }
}

// ============================================================================
// UTILITY FUNCTIONS
// ============================================================================

function escapeHtml(text) {
    if (!text) return '';
    const map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return text.replace(/[&<>"']/g, m => map[m]);
}

function formatTime(timestamp) {
    if (!timestamp) return '-';
    const date = new Date(timestamp);
    return date.toLocaleTimeString('en-US', {
        hour: '2-digit',
        minute: '2-digit',
        hour12: true
    });
}

// ============================================================================
// CSS FOR ANIMATIONS
// ============================================================================

const style = document.createElement('style');
style.textContent = `
    .counter-value.update-animate {
        animation: pulse 0.5s ease-in-out;
    }
    
    @keyframes pulse {
        0%, 100% { transform: scale(1); }
        50% { transform: scale(1.1); }
    }
    
    .update-animate {
        transition: transform 0.3s ease-in-out;
    }
`;
document.head.appendChild(style);

// Start loading dashboard on page ready
console.log('Dashboard JS loaded');