/* ============================================================================
   ACAMMS - Main Application JavaScript
   Global Functions and Initialization
   ============================================================================ */

// Configuration
const APP_CONFIG = {
    API_BASE: '',
    AUTO_REFRESH_INTERVAL: 30000, // 30 seconds
    SESSION_TIMEOUT: 1800000, // 30 minutes
};

// Application State
const appState = {
    user: null,
    isAuthenticated: false,
    csrfToken: null,
    lastUpdate: null,
};

// ============================================================================
// INITIALIZATION
// ============================================================================

document.addEventListener('DOMContentLoaded', () => {
    initializeApp();
    setupEventListeners();
    checkAuthentication();
    setCurrentDate();
});

function initializeApp() {
    console.log('ACAMMS v1.0.0 Initializing...');
    
    // Load user session from storage
    const storedUser = sessionStorage.getItem('username');
    const storedRole = sessionStorage.getItem('role');
    const storedToken = sessionStorage.getItem('csrf_token');
    
    if (storedUser && storedRole) {
        appState.user = {
            username: storedUser,
            role: storedRole,
            id: sessionStorage.getItem('user_id')
        };
        appState.isAuthenticated = true;
        appState.csrfToken = storedToken;
    }
    
    // Update UI based on authentication
    updateAuthUI();
}

function setupEventListeners() {
    // Navigation hamburger menu
    const hamburger = document.querySelector('.hamburger');
    const navMenu = document.querySelector('.nav-menu');
    
    if (hamburger && navMenu) {
        hamburger.addEventListener('click', () => {
            navMenu.classList.toggle('active');
        });
        
        // Close menu on link click
        document.querySelectorAll('.nav-link').forEach(link => {
            link.addEventListener('click', () => {
                navMenu.classList.remove('active');
            });
        });
    }

    // User menu toggle
    const userMenuToggle = document.getElementById('user-menu-toggle');
    const userMenu = document.getElementById('user-menu');
    
    if (userMenuToggle && userMenu) {
        userMenuToggle.addEventListener('click', () => {
            userMenu.classList.toggle('hidden');
        });
        
        // Close menu when clicking outside
        document.addEventListener('click', (e) => {
            if (!userMenuToggle.contains(e.target) && !userMenu.contains(e.target)) {
                userMenu.classList.add('hidden');
            }
        });
    }
}

function checkAuthentication() {
    const currentPage = window.location.pathname;
    const isAuthPage = currentPage.includes('login.html') || currentPage.includes('index.html') || 
                       currentPage.includes('request-access.html') || currentPage.includes('review.html') ||
                       currentPage.includes('access-policy.html') || currentPage.includes('about.html') ||
                       currentPage.includes('services.html');
    
    if (!isAuthPage && !appState.isAuthenticated) {
        // Redirect to login if not authenticated
        if (!currentPage.includes('login.html')) {
            console.log('Redirecting to login...');
            // Optionally redirect - comment out for now to allow public pages
            // window.location.href = 'login.html';
        }
    }
    
    // Refresh dashboard if on dashboard page
    if (currentPage.includes('dashboard.html') && appState.isAuthenticated) {
        setInterval(refreshDashboard, APP_CONFIG.AUTO_REFRESH_INTERVAL);
    }
}

function updateAuthUI() {
    if (appState.isAuthenticated && appState.user) {
        const userName = document.getElementById('user-name');
        if (userName) {
            userName.textContent = appState.user.username;
        }
        
        // Show admin-only sections
        if (appState.user.role === 'administrator' || appState.user.role === 'managing_director') {
            const usersLink = document.getElementById('users-link');
            const settingsLink = document.getElementById('settings-link');
            if (usersLink) usersLink.style.display = 'flex';
            if (settingsLink) settingsLink.style.display = 'flex';
        }
    }
}

function setCurrentDate() {
    const dateElements = document.querySelectorAll('[data-today]');
    const today = new Date().toISOString().split('T')[0];
    dateElements.forEach(el => {
        el.textContent = today;
    });
    
    const visitDateInput = document.getElementById('visit_date');
    if (visitDateInput) {
        visitDateInput.value = today;
        visitDateInput.min = today;
    }
}

// ============================================================================
// API FUNCTIONS
// ============================================================================

async function apiCall(endpoint, method = 'GET', data = null) {
    const options = {
        method,
        headers: {
            'Content-Type': 'application/json',
        }
    };
    
    // Add CSRF token if available
    if (appState.csrfToken && method !== 'GET') {
        options.headers['X-CSRF-Token'] = appState.csrfToken;
    }
    
    // Add request body for POST/PUT
    if (data) {
        options.body = JSON.stringify({
            ...data,
            csrf_token: appState.csrfToken
        });
    }
    
    try {
        const response = await fetch(endpoint, options);
        const result = await response.json();
        
        if (!response.ok && response.status === 401) {
            // Session expired
            sessionStorage.clear();
            appState.isAuthenticated = false;
            window.location.href = 'login.html';
            return null;
        }
        
        return result;
    } catch (error) {
        console.error('API Error:', error);
        showError('An error occurred. Please try again.');
        return null;
    }
}

// ============================================================================
// UI UTILITIES
// ============================================================================

function showError(message) {
    const errorDiv = document.getElementById('error-message');
    if (errorDiv) {
        errorDiv.textContent = message;
        errorDiv.classList.remove('hidden');
        
        // Auto-hide after 5 seconds
        setTimeout(() => {
            errorDiv.classList.add('hidden');
        }, 5000);
    } else {
        alert(message);
    }
}

function showSuccess(message) {
    const successDiv = document.getElementById('success-message');
    if (successDiv) {
        successDiv.textContent = message;
        successDiv.classList.remove('hidden');
        
        // Auto-hide after 5 seconds
        setTimeout(() => {
            successDiv.classList.add('hidden');
        }, 5000);
    }
}

function formatTime(timestamp) {
    const date = new Date(timestamp);
    return date.toLocaleTimeString('en-US', {
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit'
    });
}

function formatDate(timestamp) {
    const date = new Date(timestamp);
    return date.toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric'
    });
}

function getTimeDifference(timestamp) {
    const now = new Date();
    const past = new Date(timestamp);
    const diffMs = now - past;
    const diffMins = Math.floor(diffMs / 60000);
    
    if (diffMins < 1) return 'Just now';
    if (diffMins < 60) return `${diffMins} min ago`;
    
    const diffHours = Math.floor(diffMins / 60);
    if (diffHours < 24) return `${diffHours} hours ago`;
    
    const diffDays = Math.floor(diffHours / 24);
    return `${diffDays} days ago`;
}

// ============================================================================
// FORM UTILITIES
// ============================================================================

function validateEmail(email) {
    const regex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return regex.test(email);
}

function validatePhone(phone) {
    const regex = /^[\+]?[(]?[0-9]{1,4}[)]?[-\s\.]?[(]?[0-9]{1,4}[)]?[-\s\.]?[0-9]{1,9}$/;
    return regex.test(phone);
}

function formatPhoneNumber(phone) {
    return phone.replace(/[^\d+]/g, '');
}

function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(() => {
        showSuccess('Copied to clipboard!');
    }).catch(() => {
        // Fallback for older browsers
        const textarea = document.createElement('textarea');
        textarea.value = text;
        document.body.appendChild(textarea);
        textarea.select();
        document.execCommand('copy');
        document.body.removeChild(textarea);
        showSuccess('Copied to clipboard!');
    });
}

// ============================================================================
// NAVIGATION & PAGE SWITCHING
// ============================================================================

function navigatePage(page) {
    const dashboardPages = ['dashboard', 'visitors', 'analytics', 'reports', 'users', 'settings'];
    
    if (dashboardPages.includes(page)) {
        switch(page) {
            case 'dashboard':
                window.location.href = 'dashboard.html';
                break;
            case 'visitors':
                // Load visitors page
                console.log('Loading visitors page');
                break;
            case 'analytics':
                window.location.href = 'analytics.html';
                break;
            case 'reports':
                window.location.href = 'reports.html';
                break;
            case 'users':
                window.location.href = 'users.html';
                break;
            case 'settings':
                window.location.href = 'settings.html';
                break;
        }
    }
}

function logout() {
    sessionStorage.clear();
    appState.isAuthenticated = false;
    window.location.href = 'index.html';
}

function editProfile() {
    alert('Profile editing feature coming soon');
}

function changePassword() {
    alert('Change password feature coming soon');
}

// ============================================================================
// DASHBOARD FUNCTIONS
// ============================================================================

async function refreshDashboard() {
    const response = await apiCall('get-dashboard.php', 'GET');
    
    if (response && response.success) {
        updateDashboard(response.data);
        updateLastUpdate();
    }
}

function updateDashboard(data) {
    if (!data) return;
    
    // Update counters
    const counterVisitors = document.getElementById('counter-visitors');
    const counterActive = document.getElementById('counter-active');
    const counterVehicles = document.getElementById('counter-vehicles');
    const counterExits = document.getElementById('counter-exits');
    
    if (counterVisitors) counterVisitors.textContent = data.occupancy.visitors_total_arrived;
    if (counterActive) counterActive.textContent = data.occupancy.visitors_currently_active;
    if (counterVehicles) counterVehicles.textContent = data.occupancy.vehicles_total_entered;
    if (counterExits) counterExits.textContent = data.occupancy.visitors_total_exited;
    
    // Update visitors table
    updateVisitorsTable(data.active_visitors);
    
    // Update activities
    updateActivities(data.recent_activities);
}

function updateVisitorsTable(visitors) {
    const tableBody = document.getElementById('visitors-table-body');
    if (!tableBody || !visitors) return;
    
    if (visitors.length === 0) {
        tableBody.innerHTML = '<tr><td colspan="7" class="text-center">No active visitors</td></tr>';
        return;
    }
    
    tableBody.innerHTML = visitors.map(v => `
        <tr>
            <td><strong>${v.reference}</strong></td>
            <td>${v.name}</td>
            <td>${v.company}</td>
            <td>${v.purpose}</td>
            <td>${formatTime(v.arrival_time)}</td>
            <td>${v.duration_minutes} mins</td>
            <td>
                <div class="action-buttons">
                    <button class="btn btn-action btn-exit btn-small" onclick="markVisitorExit('${v.id}', '${v.reference}')">Exit</button>
                </div>
            </td>
        </tr>
    `).join('');
}

function updateActivities(activities) {
    const container = document.getElementById('activities-container');
    if (!container || !activities) return;
    
    if (activities.length === 0) {
        container.innerHTML = '<p class="text-center">No recent activities</p>';
        return;
    }
    
    container.innerHTML = activities.map(a => `
        <div class="activity-item">
            <div class="activity-time">${formatTime(a.timestamp)}</div>
            <div class="activity-content">
                <strong>${a.user || 'System'}</strong>
                <p>${a.action}: ${a.description}</p>
            </div>
            <div class="activity-status ${a.status}">${a.status}</div>
        </div>
    `).join('');
}

function updateLastUpdate() {
    const lastUpdateEl = document.getElementById('last-update');
    if (lastUpdateEl) {
        const now = new Date();
        lastUpdateEl.textContent = 'Last updated: ' + now.toLocaleTimeString();
    }
}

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
    if (tab) {
        tab.classList.add('active');
        event.target.classList.add('active');
    }
}

function markVisitorExit(visitorId, reference) {
    const modal = document.getElementById('exit-modal');
    if (modal) {
        document.getElementById('exit-reference').textContent = reference;
        modal.classList.remove('hidden');
        
        const form = document.getElementById('exit-form');
        form.onsubmit = async (e) => {
            e.preventDefault();
            const remarks = document.getElementById('exit-remarks').value;
            
            const response = await apiCall('mark-exit.php', 'POST', {
                visitor_id: visitorId,
                remarks: remarks
            });
            
            if (response && response.success) {
                showSuccess('Exit recorded successfully');
                closeExitModal();
                refreshDashboard();
            } else {
                showError('Failed to record exit');
            }
        };
    }
}

function closeExitModal() {
    const modal = document.getElementById('exit-modal');
    if (modal) {
        modal.classList.add('hidden');
    }
}

// ============================================================================
// PRINT & DOWNLOAD
// ============================================================================

function printReference() {
    window.print();
}

function downloadPass() {
    const reference = document.getElementById('ref-number').textContent;
    const element = document.getElementById('success-message');
    
    if (element) {
        const opt = {
            margin: 10,
            filename: 'visitor-pass-' + reference + '.pdf',
            image: { type: 'png', quality: 0.98 },
            html2canvas: { scale: 2 },
            jsPDF: { orientation: 'portrait', unit: 'mm', format: 'a5' }
        };
        
        // Note: This would require html2pdf library
        console.log('Download pass:', reference);
        showSuccess('Pass download feature coming soon');
    }
}

// ============================================================================
// EXPORT FUNCTIONS
// ============================================================================

function exportToCSV(data, filename = 'export.csv') {
    let csv = '';
    const keys = Object.keys(data[0]);
    
    csv += keys.join(',') + '\n';
    data.forEach(row => {
        csv += keys.map(key => {
            const value = row[key];
            return typeof value === 'string' && value.includes(',') 
                ? `"${value}"` 
                : value;
        }).join(',') + '\n';
    });
    
    downloadFile(csv, filename, 'text/csv');
}

function downloadFile(content, filename, type) {
    const blob = new Blob([content], { type });
    const url = window.URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = filename;
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    window.URL.revokeObjectURL(url);
}

// ============================================================================
// GLOBAL ERROR HANDLING
// ============================================================================

window.addEventListener('error', (event) => {
    console.error('Global error:', event.error);
});

window.addEventListener('unhandledrejection', (event) => {
    console.error('Unhandled promise rejection:', event.reason);
});

// Log app readiness
console.log('ACAMMS App Ready');