/**
 * The Advocate's Hub - Admin Panel JavaScript
 * Version: 1.0.0
 * Author: Group 8 - CMT 209 Web Development
 */

// ============================================
// ADMIN NAMESPACE
// ============================================

const Admin = {
    config: {
        apiUrl: '/advocates-hub/api',
        debug: true,
        refreshInterval: 30000 // 30 seconds
    },
    
    state: {
        currentView: 'dashboard',
        selectedItems: [],
        filters: {},
        charts: {}
    },
    
    cache: {
        stats: null,
        lastRefresh: null
    }
};

// Initialize on DOM ready
document.addEventListener('DOMContentLoaded', function() {
    Admin.init();
});

// ============================================
// ADMIN INITIALIZATION
// ============================================

Admin.init = function() {
    this.initSidebar();
    this.initCharts();
    this.initDataTables();
    this.initAdvancedFilters();
    this.initBulkActions();
    this.initExport();
    this.initImport();
    this.initVerification();
    this.initNotifications();
    this.initRealTimeUpdates();
    this.initKeyboardShortcuts();
    this.initTour();
    
    if (this.config.debug) {
        console.log('Admin panel initialized successfully');
    }
};

// ============================================
// SIDEBAR
// ============================================

Admin.initSidebar = function() {
    const sidebar = document.querySelector('.admin-sidebar');
    const toggleBtn = document.querySelector('.sidebar-toggle');
    const overlay = document.querySelector('.sidebar-overlay');
    
    if (!sidebar) return;
    
    // Toggle sidebar
    if (toggleBtn) {
        toggleBtn.addEventListener('click', () => {
            sidebar.classList.toggle('collapsed');
            localStorage.setItem('sidebar_collapsed', sidebar.classList.contains('collapsed'));
        });
    }
    
    // Restore sidebar state
    const isCollapsed = localStorage.getItem('sidebar_collapsed') === 'true';
    if (isCollapsed) {
        sidebar.classList.add('collapsed');
    }
    
    // Mobile sidebar
    if (window.innerWidth <= 992) {
        sidebar.classList.remove('collapsed');
        sidebar.classList.add('mobile-hidden');
    }
    
    // Active menu item
    const currentPath = window.location.pathname;
    const menuLinks = sidebar.querySelectorAll('a');
    
    menuLinks.forEach(link => {
        if (link.getAttribute('href') === currentPath.split('/').pop()) {
            link.closest('li').classList.add('active');
        }
    });
};

// ============================================
// ADVANCED DATA TABLES
// ============================================

Admin.initDataTables = function() {
    const tables = document.querySelectorAll('.admin-table[data-datatable]');
    
    tables.forEach(table => {
        const options = {
            pageLength: parseInt(table.dataset.pageLength || 20),
            ordering: true,
            searching: true,
            info: true,
            responsive: true,
            language: {
                search: '<i class="fas fa-search"></i>',
                searchPlaceholder: 'Search...',
                lengthMenu: 'Show _MENU_ entries',
                info: 'Showing _START_ to _END_ of _TOTAL_ entries',
                infoEmpty: 'Showing 0 to 0 of 0 entries',
                infoFiltered: '(filtered from _MAX_ total entries)',
                zeroRecords: 'No matching records found',
                paginate: {
                    first: '<i class="fas fa-angle-double-left"></i>',
                    previous: '<i class="fas fa-angle-left"></i>',
                    next: '<i class="fas fa-angle-right"></i>',
                    last: '<i class="fas fa-angle-double-right"></i>'
                }
            }
        };
        
        // Initialize DataTable if available
        if (typeof $.fn !== 'undefined' && $.fn.DataTable) {
            $(table).DataTable(options);
        } else {
            // Fallback to custom table functionality
            this.initCustomTable(table);
        }
    });
};

Admin.initCustomTable = function(table) {
    // Add search input
    const searchContainer = document.createElement('div');
    searchContainer.className = 'table-search';
    searchContainer.innerHTML = `
        <div class="input-group">
            <i class="fas fa-search"></i>
            <input type="text" class="form-control" placeholder="Search...">
        </div>
    `;
    
    table.parentNode.insertBefore(searchContainer, table);
    
    const searchInput = searchContainer.querySelector('input');
    searchInput.addEventListener('input', debounce(function() {
        const searchTerm = this.value.toLowerCase();
        const rows = table.querySelectorAll('tbody tr');
        
        rows.forEach(row => {
            let match = false;
            const cells = row.querySelectorAll('td');
            
            cells.forEach(cell => {
                if (cell.textContent.toLowerCase().includes(searchTerm)) {
                    match = true;
                }
            });
            
            row.style.display = match ? '' : 'none';
        });
        
        // Update info
        const visibleRows = Array.from(rows).filter(row => row.style.display !== 'none');
        const infoElement = table.parentNode.querySelector('.table-info');
        
        if (infoElement) {
            infoElement.innerHTML = `Showing ${visibleRows.length} of ${rows.length} entries`;
        }
    }, 300));
    
    // Add page length selector
    const lengthContainer = document.createElement('div');
    lengthContainer.className = 'table-length';
    lengthContainer.innerHTML = `
        <label>
            Show 
            <select class="form-control form-control-sm">
                <option value="10">10</option>
                <option value="25" selected>25</option>
                <option value="50">50</option>
                <option value="100">100</option>
            </select>
            entries
        </label>
    `;
    
    table.parentNode.insertBefore(lengthContainer, table);
    
    // Add pagination
    this.initCustomPagination(table);
};

Admin.initCustomPagination = function(table) {
    const rowsPerPage = 25;
    let currentPage = 1;
    
    const paginate = () => {
        const rows = Array.from(table.querySelectorAll('tbody tr'));
        const totalPages = Math.ceil(rows.length / rowsPerPage);
        
        // Hide all rows
        rows.forEach(row => row.style.display = 'none');
        
        // Show current page rows
        const start = (currentPage - 1) * rowsPerPage;
        const end = start + rowsPerPage;
        
        rows.slice(start, end).forEach(row => row.style.display = '');
        
        // Update pagination UI
        this.renderPagination(table, currentPage, totalPages, (page) => {
            currentPage = page;
            paginate();
        });
    };
    
    paginate();
};

Admin.renderPagination = function(table, currentPage, totalPages, callback) {
    let paginationContainer = table.parentNode.querySelector('.custom-pagination');
    
    if (!paginationContainer) {
        paginationContainer = document.createElement('div');
        paginationContainer.className = 'custom-pagination';
        table.parentNode.appendChild(paginationContainer);
    }
    
    let html = '<ul class="pagination">';
    
    // Previous button
    html += `<li class="page-item ${currentPage === 1 ? 'disabled' : ''}">
        <button class="page-link" data-page="${currentPage - 1}">
            <i class="fas fa-chevron-left"></i>
        </button>
    </li>`;
    
    // Page numbers
    for (let i = 1; i <= totalPages; i++) {
        if (i === 1 || i === totalPages || (i >= currentPage - 2 && i <= currentPage + 2)) {
            html += `<li class="page-item ${i === currentPage ? 'active' : ''}">
                <button class="page-link" data-page="${i}">${i}</button>
            </li>`;
        } else if (i === currentPage - 3 || i === currentPage + 3) {
            html += '<li class="page-item disabled"><span class="page-link">...</span></li>';
        }
    }
    
    // Next button
    html += `<li class="page-item ${currentPage === totalPages ? 'disabled' : ''}">
        <button class="page-link" data-page="${currentPage + 1}">
            <i class="fas fa-chevron-right"></i>
        </button>
    </li>`;
    
    html += '</ul>';
    paginationContainer.innerHTML = html;
    
    // Add event listeners
    paginationContainer.querySelectorAll('.page-link[data-page]').forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            const page = parseInt(btn.dataset.page);
            if (!isNaN(page) && page >= 1 && page <= totalPages) {
                callback(page);
            }
        });
    });
};

// ============================================
// ADVANCED FILTERS
// ============================================

Admin.initAdvancedFilters = function() {
    const filterForm = document.querySelector('.advanced-filters form');
    if (!filterForm) return;
    
    // Date range picker
    const dateRangeInputs = filterForm.querySelectorAll('.date-range input[type="date"]');
    if (dateRangeInputs.length === 2) {
        const [startDate, endDate] = dateRangeInputs;
        
        startDate.addEventListener('change', () => {
            endDate.min = startDate.value;
        });
        
        endDate.addEventListener('change', () => {
            startDate.max = endDate.value;
        });
    }
    
    // Save filter preferences
    const saveFilterBtn = filterForm.querySelector('[data-save-filter]');
    if (saveFilterBtn) {
        saveFilterBtn.addEventListener('click', () => {
            const filterData = new FormData(filterForm);
            const filters = {};
            
            filterData.forEach((value, key) => {
                if (value) filters[key] = value;
            });
            
            const filterName = prompt('Enter a name for this filter:');
            if (filterName) {
                const savedFilters = JSON.parse(localStorage.getItem('saved_filters') || '{}');
                savedFilters[filterName] = filters;
                localStorage.setItem('saved_filters', JSON.stringify(savedFilters));
                
                App.showNotification('Filter saved successfully', 'success');
            }
        });
    }
    
    // Load saved filters
    const loadFilterSelect = filterForm.querySelector('[data-load-filter]');
    if (loadFilterSelect) {
        const savedFilters = JSON.parse(localStorage.getItem('saved_filters') || '{}');
        
        Object.keys(savedFilters).forEach(name => {
            const option = document.createElement('option');
            option.value = name;
            option.textContent = name;
            loadFilterSelect.appendChild(option);
        });
        
        loadFilterSelect.addEventListener('change', () => {
            const filterName = loadFilterSelect.value;
            const filters = savedFilters[filterName];
            
            if (filters) {
                Object.keys(filters).forEach(key => {
                    const input = filterForm.querySelector(`[name="${key}"]`);
                    if (input) {
                        input.value = filters[key];
                    }
                });
                
                filterForm.submit();
            }
        });
    }
};

// ============================================
// BULK ACTIONS
// ============================================

Admin.initBulkActions = function() {
    const bulkCheckbox = document.querySelector('[data-bulk-toggle]');
    const itemCheckboxes = document.querySelectorAll('[data-bulk-item]');
    const bulkActions = document.querySelector('.bulk-actions');
    
    if (!bulkCheckbox || !itemCheckboxes.length) return;
    
    // Toggle all checkboxes
    bulkCheckbox.addEventListener('change', () => {
        itemCheckboxes.forEach(cb => {
            cb.checked = bulkCheckbox.checked;
        });
        
        this.updateBulkActions(bulkActions, itemCheckboxes);
    });
    
    // Individual checkboxes
    itemCheckboxes.forEach(cb => {
        cb.addEventListener('change', () => {
            const allChecked = Array.from(itemCheckboxes).every(c => c.checked);
            const someChecked = Array.from(itemCheckboxes).some(c => c.checked);
            
            bulkCheckbox.checked = allChecked;
            bulkCheckbox.indeterminate = someChecked && !allChecked;
            
            this.updateBulkActions(bulkActions, itemCheckboxes);
        });
    });
    
    // Bulk action buttons
    const actionButtons = document.querySelectorAll('[data-bulk-action]');
    
    actionButtons.forEach(btn => {
        btn.addEventListener('click', () => {
            const selectedIds = Array.from(itemCheckboxes)
                .filter(cb => cb.checked)
                .map(cb => cb.value);
            
            if (selectedIds.length === 0) {
                App.showNotification('Please select items to perform this action', 'warning');
                return;
            }
            
            const action = btn.dataset.bulkAction;
            const confirmMessage = btn.dataset.confirm || `Are you sure you want to ${action} ${selectedIds.length} items?`;
            
            if (confirm(confirmMessage)) {
                this.executeBulkAction(action, selectedIds);
            }
        });
    });
};

Admin.updateBulkActions = function(container, checkboxes) {
    if (!container) return;
    
    const selectedCount = Array.from(checkboxes).filter(cb => cb.checked).length;
    
    if (selectedCount > 0) {
        container.classList.add('show');
        container.querySelector('.selected-count').textContent = selectedCount;
    } else {
        container.classList.remove('show');
    }
};

Admin.executeBulkAction = async function(action, ids) {
    try {
        const response = await fetch(`${this.config.apiUrl}/admin/bulk-action.php`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': App.config.csrfToken
            },
            body: JSON.stringify({ action, ids })
        });
        
        const data = await response.json();
        
        if (data.success) {
            App.showNotification(data.message, 'success');
            setTimeout(() => location.reload(), 1500);
        } else {
            App.showNotification(data.error || 'Failed to perform action', 'error');
        }
    } catch (error) {
        console.error('Bulk action error:', error);
        App.showNotification('Failed to perform action', 'error');
    }
};

// ============================================
// EXPORT FUNCTIONALITY
// ============================================

Admin.initExport = function() {
    const exportButtons = document.querySelectorAll('[data-export]');
    
    exportButtons.forEach(btn => {
        btn.addEventListener('click', async () => {
            const format = btn.dataset.export;
            const type = btn.dataset.type || 'data';
            const filters = this.getCurrentFilters();
            
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Exporting...';
            
            try {
                const response = await fetch(`${this.config.apiUrl}/export.php`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': App.config.csrfToken
                    },
                    body: JSON.stringify({ format, type, filters })
                });
                
                if (!response.ok) throw new Error('Export failed');
                
                // Download file
                const blob = await response.blob();
                const url = window.URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = `export_${type}_${new Date().toISOString().split('T')[0]}.${format}`;
                document.body.appendChild(a);
                a.click();
                document.body.removeChild(a);
                window.URL.revokeObjectURL(url);
                
                App.showNotification('Export completed successfully', 'success');
            } catch (error) {
                console.error('Export error:', error);
                App.showNotification('Failed to export data', 'error');
            } finally {
                btn.disabled = false;
                btn.innerHTML = btn.dataset.originalText || 'Export';
            }
        });
    });
};

Admin.getCurrentFilters = function() {
    const filters = {};
    const urlParams = new URLSearchParams(window.location.search);
    
    for (const [key, value] of urlParams) {
        filters[key] = value;
    }
    
    return filters;
};

// ============================================
// IMPORT FUNCTIONALITY
// ============================================

Admin.initImport = function() {
    const importBtn = document.querySelector('[data-import]');
    const importModal = document.getElementById('importModal');
    
    if (!importBtn || !importModal) return;
    
    importBtn.addEventListener('click', () => {
        App.openModal('importModal');
    });
    
    const fileInput = importModal.querySelector('input[type="file"]');
    const uploadArea = importModal.querySelector('.upload-area');
    
    if (uploadArea && fileInput) {
        uploadArea.addEventListener('click', () => fileInput.click());
        
        uploadArea.addEventListener('dragover', (e) => {
            e.preventDefault();
            uploadArea.classList.add('dragover');
        });
        
        uploadArea.addEventListener('dragleave', () => {
            uploadArea.classList.remove('dragover');
        });
        
        uploadArea.addEventListener('drop', (e) => {
            e.preventDefault();
            uploadArea.classList.remove('dragover');
            
            const files = e.dataTransfer.files;
            if (files.length) {
                fileInput.files = files;
                this.handleImportFile(fileInput);
            }
        });
        
        fileInput.addEventListener('change', () => {
            this.handleImportFile(fileInput);
        });
    }
    
    const importForm = importModal.querySelector('form');
    if (importForm) {
        importForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const formData = new FormData(importForm);
            const submitBtn = importForm.querySelector('[type="submit"]');
            
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Importing...';
            
            try {
                const response = await fetch(`${this.config.apiUrl}/import.php`, {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                
                if (data.success) {
                    App.showNotification(data.message, 'success');
                    setTimeout(() => location.reload(), 1500);
                } else {
                    App.showNotification(data.error || 'Import failed', 'error');
                }
            } catch (error) {
                console.error('Import error:', error);
                App.showNotification('Failed to import data', 'error');
            } finally {
                submitBtn.disabled = false;
                submitBtn.innerHTML = 'Import';
                App.closeModal('importModal');
            }
        });
    }
};

Admin.handleImportFile = function(input) {
    const fileInfo = document.querySelector('.file-info');
    const uploadArea = document.querySelector('.upload-area');
    
    if (input.files.length) {
        const file = input.files[0];
        
        if (fileInfo) {
            fileInfo.style.display = 'block';
            fileInfo.querySelector('.file-name').textContent = file.name;
            fileInfo.querySelector('.file-size').textContent = App.formatFileSize(file.size);
        }
        
        if (uploadArea) {
            uploadArea.style.display = 'none';
        }
    }
};

// ============================================
// LAWYER VERIFICATION
// ============================================

Admin.initVerification = function() {
    const verifyButtons = document.querySelectorAll('[data-verify]');
    
    verifyButtons.forEach(btn => {
        btn.addEventListener('click', () => {
            const lawyerId = btn.dataset.verify;
            this.verifyLawyer(lawyerId);
        });
    });
    
    const rejectButtons = document.querySelectorAll('[data-reject]');
    
    rejectButtons.forEach(btn => {
        btn.addEventListener('click', () => {
            const lawyerId = btn.dataset.reject;
            this.showRejectModal(lawyerId);
        });
    });
};

Admin.verifyLawyer = function(lawyerId) {
    Swal.fire({
        title: 'Verify Lawyer?',
        text: 'This lawyer will be able to accept appointments and cases immediately.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#28a745',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Yes, verify'
    }).then((result) => {
        if (result.isConfirmed) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="action" value="verify_lawyer">
                <input type="hidden" name="lawyer_id" value="${lawyerId}">
            `;
            document.body.appendChild(form);
            form.submit();
        }
    });
};

Admin.showRejectModal = function(lawyerId) {
    Swal.fire({
        title: 'Reject Lawyer Application',
        input: 'textarea',
        inputLabel: 'Reason for rejection',
        inputPlaceholder: 'Enter the reason for rejection...',
        inputAttributes: {
            'aria-label': 'Enter the reason for rejection'
        },
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Reject Application',
        preConfirm: (reason) => {
            if (!reason) {
                Swal.showValidationMessage('Please provide a reason');
                return false;
            }
            
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="action" value="reject_lawyer">
                <input type="hidden" name="lawyer_id" value="${lawyerId}">
                <input type="hidden" name="reason" value="${reason}">
            `;
            document.body.appendChild(form);
            form.submit();
        }
    });
};

// ============================================
// NOTIFICATIONS
// ============================================

Admin.initNotifications = function() {
    const notificationsBtn = document.getElementById('notificationsBtn');
    const notificationsMenu = document.getElementById('notificationsMenu');
    
    if (!notificationsBtn || !notificationsMenu) return;
    
    notificationsBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        notificationsMenu.classList.toggle('show');
        this.loadNotifications();
    });
    
    // Close on click outside
    document.addEventListener('click', (e) => {
        if (!notificationsBtn.contains(e.target) && !notificationsMenu.contains(e.target)) {
            notificationsMenu.classList.remove('show');
        }
    });
};

Admin.loadNotifications = async function() {
    const list = document.getElementById('notificationsList');
    if (!list) return;
    
    try {
        const response = await fetch(`${this.config.apiUrl}/notifications/list.php?limit=10`);
        const data = await response.json();
        
        if (data.success) {
            if (data.data.length > 0) {
                list.innerHTML = data.data.map(notif => `
                    <div class="notification-item ${notif.is_read ? '' : 'unread'}" onclick="Admin.markNotificationRead(${notif.id})">
                        <div class="notification-icon ${notif.type}">
                            <i class="fas fa-${Admin.getNotificationIcon(notif.type)}"></i>
                        </div>
                        <div class="notification-content">
                            <h4>${App.escapeHtml(notif.title)}</h4>
                            <p>${App.escapeHtml(notif.message)}</p>
                            <span class="time">${notif.time_ago}</span>
                        </div>
                    </div>
                `).join('');
            } else {
                list.innerHTML = '<div class="empty-state"><i class="fas fa-bell-slash"></i><p>No notifications</p></div>';
            }
            
            // Update badge
            const badge = notificationsBtn.querySelector('.badge');
            if (badge) {
                if (data.unread_count > 0) {
                    badge.textContent = data.unread_count;
                    badge.style.display = 'inline';
                } else {
                    badge.style.display = 'none';
                }
            }
        }
    } catch (error) {
        console.error('Failed to load notifications:', error);
    }
};

Admin.getNotificationIcon = function(type) {
    const icons = {
        'appointment': 'calendar-check',
        'case': 'briefcase',
        'review': 'star',
        'message': 'envelope',
        'system': 'cog',
        'user': 'user'
    };
    return icons[type] || 'bell';
};

Admin.markNotificationRead = async function(id) {
    try {
        const response = await fetch(`${this.config.apiUrl}/notifications/mark-read.php`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': App.config.csrfToken
            },
            body: JSON.stringify({ id })
        });
        
        const data = await response.json();
        
        if (data.success) {
            this.loadNotifications();
        }
    } catch (error) {
        console.error('Failed to mark notification as read:', error);
    }
};

Admin.markAllNotificationsRead = async function() {
    try {
        const response = await fetch(`${this.config.apiUrl}/notifications/mark-all-read.php`, {
            method: 'POST',
            headers: {
                'X-CSRF-Token': App.config.csrfToken
            }
        });
        
        const data = await response.json();
        
        if (data.success) {
            this.loadNotifications();
            App.showNotification('All notifications marked as read', 'success');
        }
    } catch (error) {
        console.error('Failed to mark all notifications as read:', error);
    }
};

// ============================================
// REAL-TIME UPDATES
// ============================================

Admin.initRealTimeUpdates = function() {
    // Start polling for updates
    setInterval(() => {
        this.refreshStats();
    }, this.config.refreshInterval);
    
    // WebSocket connection (optional)
    this.initWebSocket();
};

Admin.refreshStats = async function() {
    const statsContainers = document.querySelectorAll('[data-realtime-stats]');
    
    if (statsContainers.length === 0) return;
    
    try {
        const response = await fetch(`${this.config.apiUrl}/admin/stats.php`);
        const data = await response.json();
        
        if (data.success) {
            statsContainers.forEach(container => {
                const statKey = container.dataset.realtimeStats;
                if (data[statKey] !== undefined) {
                    container.textContent = data[statKey];
                    
                    // Add highlight animation
                    container.classList.add('highlight');
                    setTimeout(() => container.classList.remove('highlight'), 1000);
                }
            });
        }
        
        this.cache.stats = data;
        this.cache.lastRefresh = new Date();
    } catch (error) {
        console.error('Failed to refresh stats:', error);
    }
};

Admin.initWebSocket = function() {
    if (!window.WebSocket) return;
    
    const ws = new WebSocket(`ws://${window.location.host}/ws`);
    
    ws.onopen = () => {
        console.log('WebSocket connected');
        ws.send(JSON.stringify({ type: 'subscribe', channel: 'admin' }));
    };
    
    ws.onmessage = (event) => {
        const data = JSON.parse(event.data);
        
        switch (data.type) {
            case 'notification':
                this.showNotification(data.message);
                this.loadNotifications();
                break;
                
            case 'stats_update':
                this.updateStats(data.stats);
                break;
                
            case 'new_user':
                this.handleNewUser(data.user);
                break;
        }
    };
    
    ws.onclose = () => {
        console.log('WebSocket disconnected');
        // Attempt to reconnect after 5 seconds
        setTimeout(() => this.initWebSocket(), 5000);
    };
};

Admin.showNotification = function(notification) {
    const toast = document.createElement('div');
    toast.className = 'toast-notification';
    toast.innerHTML = `
        <div class="toast-icon"><i class="fas fa-${notification.icon || 'info-circle'}"></i></div>
        <div class="toast-content">
            <h4>${notification.title}</h4>
            <p>${notification.message}</p>
        </div>
        <button class="toast-close">&times;</button>
    `;
    
    document.body.appendChild(toast);
    
    setTimeout(() => toast.classList.add('show'), 10);
    
    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => toast.remove(), 300);
    }, 5000);
    
    toast.querySelector('.toast-close').addEventListener('click', () => {
        toast.classList.remove('show');
        setTimeout(() => toast.remove(), 300);
    });
};

Admin.updateStats = function(stats) {
    Object.keys(stats).forEach(key => {
        const element = document.querySelector(`[data-stat="${key}"]`);
        if (element) {
            element.textContent = stats[key];
        }
    });
};

Admin.handleNewUser = function(user) {
    const recentUsers = document.querySelector('.recent-users-list');
    if (!recentUsers) return;
    
    const userHtml = `
        <div class="recent-user-item new blink">
            <div class="user-avatar">
                <img src="${user.avatar || '/advocates-hub/assets/images/default-avatar.jpg'}" alt="${user.name}">
            </div>
            <div class="user-info">
                <h4>${user.name}</h4>
                <span class="user-email">${user.email}</span>
            </div>
            <span class="badge badge-${user.type}">${user.type}</span>
        </div>
    `;
    
    recentUsers.insertAdjacentHTML('afterbegin', userHtml);
    
    setTimeout(() => {
        recentUsers.querySelector('.new')?.classList.remove('blink');
    }, 2000);
};

// ============================================
// KEYBOARD SHORTCUTS
// ============================================

Admin.initKeyboardShortcuts = function() {
    document.addEventListener('keydown', (e) => {
        // Alt + D - Dashboard
        if (e.altKey && e.key === 'd') {
            e.preventDefault();
            window.location.href = 'index.php';
        }
        
        // Alt + U - Users
        if (e.altKey && e.key === 'u') {
            e.preventDefault();
            window.location.href = 'users.php';
        }
        
        // Alt + L - Lawyers
        if (e.altKey && e.key === 'l') {
            e.preventDefault();
            window.location.href = 'lawyers.php';
        }
        
        // Alt + C - Cases
        if (e.altKey && e.key === 'c') {
            e.preventDefault();
            window.location.href = 'cases.php';
        }
        
        // Alt + A - Appointments
        if (e.altKey && e.key === 'a') {
            e.preventDefault();
            window.location.href = 'appointments.php';
        }
        
        // Alt + R - Reports
        if (e.altKey && e.key === 'r') {
            e.preventDefault();
            window.location.href = 'reports.php';
        }
        
        // Alt + S - Settings
        if (e.altKey && e.key === 's') {
            e.preventDefault();
            window.location.href = 'settings.php';
        }
        
        // Alt + / - Show shortcuts
        if (e.altKey && e.key === '/') {
            e.preventDefault();
            this.showKeyboardShortcuts();
        }
    });
};

Admin.showKeyboardShortcuts = function() {
    Swal.fire({
        title: 'Keyboard Shortcuts',
        html: `
            <div style="text-align: left;">
                <p><kbd>Alt + D</kbd> - Dashboard</p>
                <p><kbd>Alt + U</kbd> - Users</p>
                <p><kbd>Alt + L</kbd> - Lawyers</p>
                <p><kbd>Alt + C</kbd> - Cases</p>
                <p><kbd>Alt + A</kbd> - Appointments</p>
                <p><kbd>Alt + R</kbd> - Reports</p>
                <p><kbd>Alt + S</kbd> - Settings</p>
                <p><kbd>Alt + /</kbd> - Show this help</p>
            </div>
        `,
        icon: 'info',
        confirmButtonText: 'Got it'
    });
};

// ============================================
// ADMIN TOUR
// ============================================

Admin.initTour = function() {
    const tourCompleted = localStorage.getItem('admin_tour_completed');
    
    if (!tourCompleted && document.querySelector('.admin-dashboard')) {
        setTimeout(() => this.startTour(), 1000);
    }
};

Admin.startTour = function() {
    const steps = [
        {
            element: '.admin-sidebar',
            title: 'Admin Navigation',
            content: 'Use the sidebar to navigate between different management sections.',
            position: 'right'
        },
        {
            element: '.stats-grid',
            title: 'Dashboard Statistics',
            content: 'View key metrics and platform performance at a glance.',
            position: 'bottom'
        },
        {
            element: '.charts-row',
            title: 'Analytics Charts',
            content: 'Visualize data trends and monitor platform growth.',
            position: 'top'
        },
        {
            element: '.pending-verifications',
            title: 'Pending Verifications',
            content: 'Review and verify new lawyer applications.',
            position: 'left'
        },
        {
            element: '.quick-actions',
            title: 'Quick Actions',
            content: 'Access common tasks and operations quickly.',
            position: 'left'
        }
    ];
    
    let currentStep = 0;
    
    const showStep = (index) => {
        if (index >= steps.length) {
            localStorage.setItem('admin_tour_completed', 'true');
            return;
        }
        
        const step = steps[index];
        const element = document.querySelector(step.element);
        
        if (!element) {
            showStep(index + 1);
            return;
        }
        
        // Highlight element
        element.classList.add('tour-highlight');
        
        // Create tour popup
        const popup = document.createElement('div');
        popup.className = 'tour-popup';
        popup.innerHTML = `
            <div class="tour-popup-arrow" style="--position: ${step.position}"></div>
            <h3>${step.title}</h3>
            <p>${step.content}</p>
            <div class="tour-progress">${index + 1}/${steps.length}</div>
            <div class="tour-buttons">
                ${index > 0 ? '<button class="btn btn-outline btn-sm" id="tourPrev">Previous</button>' : ''}
                ${index < steps.length - 1 ? 
                    '<button class="btn btn-primary btn-sm" id="tourNext">Next</button>' : 
                    '<button class="btn btn-success btn-sm" id="tourEnd">Finish</button>'
                }
            </div>
        `;
        
        // Position popup
        const rect = element.getBoundingClientRect();
        switch (step.position) {
            case 'top':
                popup.style.bottom = window.innerHeight - rect.top + 20 + 'px';
                popup.style.left = rect.left + rect.width / 2 + 'px';
                popup.style.transform = 'translateX(-50%)';
                break;
            case 'bottom':
                popup.style.top = rect.bottom + 20 + 'px';
                popup.style.left = rect.left + rect.width / 2 + 'px';
                popup.style.transform = 'translateX(-50%)';
                break;
            case 'left':
                popup.style.top = rect.top + rect.height / 2 + 'px';
                popup.style.right = window.innerWidth - rect.left + 20 + 'px';
                popup.style.transform = 'translateY(-50%)';
                break;
            case 'right':
                popup.style.top = rect.top + rect.height / 2 + 'px';
                popup.style.left = rect.right + 20 + 'px';
                popup.style.transform = 'translateY(-50%)';
                break;
        }
        
        document.body.appendChild(popup);
        
        // Add overlay
        const overlay = document.createElement('div');
        overlay.className = 'tour-overlay';
        document.body.appendChild(overlay);
        
        // Event listeners
        const cleanup = () => {
            element.classList.remove('tour-highlight');
            popup.remove();
            overlay.remove();
        };
        
        const nextBtn = document.getElementById('tourNext');
        const prevBtn = document.getElementById('tourPrev');
        const endBtn = document.getElementById('tourEnd');
        
        if (nextBtn) {
            nextBtn.addEventListener('click', () => {
                cleanup();
                showStep(index + 1);
            });
        }
        
        if (prevBtn) {
            prevBtn.addEventListener('click', () => {
                cleanup();
                showStep(index - 1);
            });
        }
        
        if (endBtn) {
            endBtn.addEventListener('click', () => {
                cleanup();
                localStorage.setItem('admin_tour_completed', 'true');
            });
        }
        
        overlay.addEventListener('click', cleanup);
    };
    
    showStep(0);
};

// ============================================
// CHARTS
// ============================================

Admin.initCharts = function() {
    this.initDashboardChart();
    this.initUserChart();
    this.initCaseChart();
    this.initRevenueChart();
};

Admin.initDashboardChart = function() {
    const ctx = document.getElementById('dashboardChart');
    if (!ctx) return;
    
    this.state.charts.dashboard = new Chart(ctx, {
        type: 'line',
        data: {
            labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
            datasets: [{
                label: 'Users',
                data: [65, 78, 90, 105, 120, 145, 160, 175, 190, 210, 235, 260],
                borderColor: '#1a365d',
                backgroundColor: 'rgba(26, 54, 93, 0.1)',
                tension: 0.4,
                fill: true
            }, {
                label: 'Cases',
                data: [45, 52, 68, 82, 95, 110, 125, 140, 155, 170, 190, 215],
                borderColor: '#2d6a4f',
                backgroundColor: 'rgba(45, 106, 79, 0.1)',
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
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
};

Admin.initUserChart = function() {
    const ctx = document.getElementById('userChart');
    if (!ctx) return;
    
    this.state.charts.users = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: ['Clients', 'Lawyers', 'Admins'],
            datasets: [{
                label: 'Total Users',
                data: [1245, 189, 5],
                backgroundColor: ['#1a365d', '#2d6a4f', '#d4af37']
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            }
        }
    });
};

Admin.initCaseChart = function() {
    const ctx = document.getElementById('caseChart');
    if (!ctx) return;
    
    this.state.charts.cases = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Active', 'Pending', 'Won', 'Lost', 'Closed'],
            datasets: [{
                data: [245, 123, 432, 78, 156],
                backgroundColor: ['#2d6a4f', '#ffc107', '#28a745', '#dc3545', '#6c757d']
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
};

Admin.initRevenueChart = function() {
    const ctx = document.getElementById('revenueChart');
    if (!ctx) return;
    
    this.state.charts.revenue = new Chart(ctx, {
        type: 'line',
        data: {
            labels: ['Week 1', 'Week 2', 'Week 3', 'Week 4'],
            datasets: [{
                label: 'Revenue ($)',
                data: [2500, 3200, 2800, 4100],
                borderColor: '#d4af37',
                backgroundColor: 'rgba(212, 175, 55, 0.1)',
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return '$' + value;
                        }
                    }
                }
            }
        }
    });
};