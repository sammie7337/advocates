/**
 * The Advocate's Hub - Advanced Filter & Search System
 * Version: 1.0.0
 * Author: Group 8 - CMT 209 Web Development
 * 
 * COMPLETE FILTERING FUNCTIONALITY
 * - Lawyer directory filters
 * - Case filters
 * - Appointment filters
 * - User filters
 * - Report filters
 * - Advanced search
 * - Multi-select filters
 * - Range filters
 * - Date range filters
 * - Saved filters
 */

// ============================================
// FILTER NAMESPACE & CONFIGURATION
// ============================================

const Filters = {
    config: {
        debounceTime: 300,
        minSearchLength: 2,
        maxSuggestions: 10,
        cacheResults: true,
        cacheDuration: 300000, // 5 minutes
        animateChanges: true,
        preserveScroll: true
    },
    
    state: {
        activeFilters: {},
        savedFilters: {},
        currentPreset: null,
        isFiltering: false,
        lastSearch: '',
        searchHistory: [],
        filterCounts: {},
        cache: new Map()
    },
    
    instances: new Map()
};

// ============================================
// FILTER INITIALIZATION
// ============================================

document.addEventListener('DOMContentLoaded', function() {
    Filters.init();
});

Filters.init = function() {
    console.log('Filter system initializing...');
    
    this.initLawyerFilters();
    this.initCaseFilters();
    this.initAppointmentFilters();
    this.initUserFilters();
    this.initReportFilters();
    this.initSearchSystem();
    this.initSavedFilters();
    this.initFilterPresets();
    this.initRangeSliders();
    this.initDateRangePickers();
    this.initMultiSelectFilters();
    this.initFilterCounters();
    this.initFilterReset();
    this.initFilterEvents();
    this.loadSavedFilters();
    
    console.log('Filter system initialized');
};

// ============================================
// LAWYER FILTERS
// ============================================

Filters.initLawyerFilters = function() {
    const filterContainer = document.querySelector('.lawyer-filters, .filters-sidebar');
    if (!filterContainer) return;
    
    // Specialization filter
    const specializationFilter = filterContainer.querySelector('[data-filter="specialization"]');
    if (specializationFilter) {
        specializationFilter.addEventListener('change', (e) => {
            this.setState('specialization', e.target.value);
            this.applyLawyerFilters();
        });
    }
    
    // Practice type filter
    const practiceTypeFilter = filterContainer.querySelector('[data-filter="practice_type"]');
    if (practiceTypeFilter) {
        practiceTypeFilter.addEventListener('change', (e) => {
            this.setState('practice_type', e.target.value);
            this.applyLawyerFilters();
        });
    }
    
    // Experience range filter
    const experienceFilter = filterContainer.querySelector('[data-filter="experience"]');
    if (experienceFilter) {
        experienceFilter.addEventListener('change', (e) => {
            this.setState('experience', e.target.value);
            this.applyLawyerFilters();
        });
    }
    
    // Hourly rate range
    const rateMin = filterContainer.querySelector('[data-filter="rate_min"]');
    const rateMax = filterContainer.querySelector('[data-filter="rate_max"]');
    
    if (rateMin) {
        rateMin.addEventListener('change', (e) => {
            this.setState('rate_min', e.target.value);
            this.applyLawyerFilters();
        });
    }
    
    if (rateMax) {
        rateMax.addEventListener('change', (e) => {
            this.setState('rate_max', e.target.value);
            this.applyLawyerFilters();
        });
    }
    
    // Rating filter
    const ratingFilter = filterContainer.querySelectorAll('[data-filter="rating"]');
    ratingFilter.forEach(filter => {
        filter.addEventListener('change', (e) => {
            this.setState('rating', e.target.value);
            this.applyLawyerFilters();
        });
    });
    
    // Availability filter
    const availabilityFilter = filterContainer.querySelector('[data-filter="availability"]');
    if (availabilityFilter) {
        availabilityFilter.addEventListener('change', (e) => {
            this.setState('availability', e.target.checked);
            this.applyLawyerFilters();
        });
    }
    
    // Languages filter
    const languagesFilter = filterContainer.querySelector('[data-filter="languages"]');
    if (languagesFilter) {
        languagesFilter.addEventListener('change', (e) => {
            this.setState('languages', Array.from(e.target.selectedOptions).map(opt => opt.value));
            this.applyLawyerFilters();
        });
    }
    
    // Sort order
    const sortFilter = filterContainer.querySelector('[data-filter="sort"]');
    if (sortFilter) {
        sortFilter.addEventListener('change', (e) => {
            this.setState('sort', e.target.value);
            this.applyLawyerFilters();
        });
    }
};

Filters.applyLawyerFilters = async function() {
    this.state.isFiltering = true;
    this.showLoadingState();
    
    try {
        const queryString = this.buildQueryString(this.state.activeFilters);
        const response = await fetch(`/advocates-hub/api/lawyers/filter.php?${queryString}`);
        const data = await response.json();
        
        if (data.success) {
            this.renderLawyerResults(data.lawyers);
            this.updatePagination(data.pagination);
            this.updateFilterCounts(data.counts);
            this.updateUrlParams(queryString);
        }
    } catch (error) {
        console.error('Failed to apply filters:', error);
        this.showError('Failed to filter lawyers. Please try again.');
    } finally {
        this.state.isFiltering = false;
        this.hideLoadingState();
    }
};

// ============================================
// CASE FILTERS
// ============================================

Filters.initCaseFilters = function() {
    const filterContainer = document.querySelector('.case-filters');
    if (!filterContainer) return;
    
    // Status filter
    const statusFilter = filterContainer.querySelector('[data-filter="case_status"]');
    if (statusFilter) {
        statusFilter.addEventListener('change', (e) => {
            this.setState('case_status', e.target.value);
            this.applyCaseFilters();
        });
    }
    
    // Case type filter
    const typeFilter = filterContainer.querySelector('[data-filter="case_type"]');
    if (typeFilter) {
        typeFilter.addEventListener('change', (e) => {
            this.setState('case_type', e.target.value);
            this.applyCaseFilters();
        });
    }
    
    // Date range filter
    const dateFrom = filterContainer.querySelector('[data-filter="date_from"]');
    const dateTo = filterContainer.querySelector('[data-filter="date_to"]');
    
    if (dateFrom) {
        dateFrom.addEventListener('change', (e) => {
            this.setState('date_from', e.target.value);
            this.applyCaseFilters();
        });
    }
    
    if (dateTo) {
        dateTo.addEventListener('change', (e) => {
            this.setState('date_to', e.target.value);
            this.applyCaseFilters();
        });
    }
    
    // Lawyer filter
    const lawyerFilter = filterContainer.querySelector('[data-filter="case_lawyer"]');
    if (lawyerFilter) {
        lawyerFilter.addEventListener('change', (e) => {
            this.setState('case_lawyer', e.target.value);
            this.applyCaseFilters();
        });
    }
    
    // Client filter
    const clientFilter = filterContainer.querySelector('[data-filter="case_client"]');
    if (clientFilter) {
        clientFilter.addEventListener('change', (e) => {
            this.setState('case_client', e.target.value);
            this.applyCaseFilters();
        });
    }
};

Filters.applyCaseFilters = async function() {
    this.state.isFiltering = true;
    
    try {
        const queryString = this.buildQueryString(this.state.activeFilters);
        const response = await fetch(`/advocates-hub/api/cases/filter.php?${queryString}`);
        const data = await response.json();
        
        if (data.success) {
            this.renderCaseResults(data.cases);
            this.updatePagination(data.pagination);
            this.updateFilterCounts(data.counts);
        }
    } catch (error) {
        console.error('Failed to apply case filters:', error);
    } finally {
        this.state.isFiltering = false;
    }
};

// ============================================
// APPOINTMENT FILTERS
// ============================================

Filters.initAppointmentFilters = function() {
    const filterContainer = document.querySelector('.appointment-filters');
    if (!filterContainer) return;
    
    // Status filter
    const statusFilter = filterContainer.querySelector('[data-filter="appointment_status"]');
    if (statusFilter) {
        statusFilter.addEventListener('change', (e) => {
            this.setState('appointment_status', e.target.value);
            this.applyAppointmentFilters();
        });
    }
    
    // Date range preset
    const datePreset = filterContainer.querySelector('[data-filter="date_preset"]');
    if (datePreset) {
        datePreset.addEventListener('change', (e) => {
            const preset = e.target.value;
            const dates = this.getDateRangeFromPreset(preset);
            
            this.setState('date_from', dates.from);
            this.setState('date_to', dates.to);
            this.applyAppointmentFilters();
        });
    }
    
    // Lawyer filter
    const lawyerFilter = filterContainer.querySelector('[data-filter="appointment_lawyer"]');
    if (lawyerFilter) {
        lawyerFilter.addEventListener('change', (e) => {
            this.setState('appointment_lawyer', e.target.value);
            this.applyAppointmentFilters();
        });
    }
    
    // Client filter
    const clientFilter = filterContainer.querySelector('[data-filter="appointment_client"]');
    if (clientFilter) {
        clientFilter.addEventListener('change', (e) => {
            this.setState('appointment_client', e.target.value);
            this.applyAppointmentFilters();
        });
    }
};

Filters.applyAppointmentFilters = async function() {
    try {
        const queryString = this.buildQueryString(this.state.activeFilters);
        const response = await fetch(`/advocates-hub/api/appointments/filter.php?${queryString}`);
        const data = await response.json();
        
        if (data.success) {
            this.renderAppointmentResults(data.appointments);
            this.updatePagination(data.pagination);
        }
    } catch (error) {
        console.error('Failed to apply appointment filters:', error);
    }
};

// ============================================
// USER FILTERS (ADMIN)
// ============================================

Filters.initUserFilters = function() {
    const filterContainer = document.querySelector('.user-filters');
    if (!filterContainer) return;
    
    // User type filter
    const typeFilter = filterContainer.querySelector('[data-filter="user_type"]');
    if (typeFilter) {
        typeFilter.addEventListener('change', (e) => {
            this.setState('user_type', e.target.value);
            this.applyUserFilters();
        });
    }
    
    // Status filter
    const statusFilter = filterContainer.querySelector('[data-filter="user_status"]');
    if (statusFilter) {
        statusFilter.addEventListener('change', (e) => {
            this.setState('user_status', e.target.value);
            this.applyUserFilters();
        });
    }
    
    // Registration date range
    const regDateFrom = filterContainer.querySelector('[data-filter="reg_date_from"]');
    const regDateTo = filterContainer.querySelector('[data-filter="reg_date_to"]');
    
    if (regDateFrom) {
        regDateFrom.addEventListener('change', (e) => {
            this.setState('reg_date_from', e.target.value);
            this.applyUserFilters();
        });
    }
    
    if (regDateTo) {
        regDateTo.addEventListener('change', (e) => {
            this.setState('reg_date_to', e.target.value);
            this.applyUserFilters();
        });
    }
    
    // Last login range
    const loginDateFrom = filterContainer.querySelector('[data-filter="login_date_from"]');
    const loginDateTo = filterContainer.querySelector('[data-filter="login_date_to"]');
    
    if (loginDateFrom) {
        loginDateFrom.addEventListener('change', (e) => {
            this.setState('login_date_from', e.target.value);
            this.applyUserFilters();
        });
    }
    
    if (loginDateTo) {
        loginDateTo.addEventListener('change', (e) => {
            this.setState('login_date_to', e.target.value);
            this.applyUserFilters();
        });
    }
};

Filters.applyUserFilters = async function() {
    try {
        const queryString = this.buildQueryString(this.state.activeFilters);
        const response = await fetch(`/advocates-hub/admin/ajax/filter-users.php?${queryString}`);
        const data = await response.json();
        
        if (data.success) {
            this.renderUserResults(data.users);
            this.updatePagination(data.pagination);
        }
    } catch (error) {
        console.error('Failed to apply user filters:', error);
    }
};

// ============================================
// REPORT FILTERS
// ============================================

Filters.initReportFilters = function() {
    const filterContainer = document.querySelector('.report-filters');
    if (!filterContainer) return;
    
    // Report type
    const reportType = filterContainer.querySelector('[data-filter="report_type"]');
    if (reportType) {
        reportType.addEventListener('change', (e) => {
            this.setState('report_type', e.target.value);
            this.applyReportFilters();
        });
    }
    
    // Date range preset
    const datePreset = filterContainer.querySelector('[data-filter="report_date_preset"]');
    if (datePreset) {
        datePreset.addEventListener('change', (e) => {
            const preset = e.target.value;
            const dates = this.getDateRangeFromPreset(preset);
            
            this.setState('date_from', dates.from);
            this.setState('date_to', dates.to);
            this.applyReportFilters();
        });
    }
    
    // Group by
    const groupBy = filterContainer.querySelector('[data-filter="group_by"]');
    if (groupBy) {
        groupBy.addEventListener('change', (e) => {
            this.setState('group_by', e.target.value);
            this.applyReportFilters();
        });
    }
    
    // Chart type
    const chartType = filterContainer.querySelector('[data-filter="chart_type"]');
    if (chartType) {
        chartType.addEventListener('change', (e) => {
            this.setState('chart_type', e.target.value);
            this.updateChartType(e.target.value);
        });
    }
};

Filters.applyReportFilters = async function() {
    try {
        const queryString = this.buildQueryString(this.state.activeFilters);
        const response = await fetch(`/advocates-hub/admin/ajax/generate-report.php?${queryString}`);
        const data = await response.json();
        
        if (data.success) {
            this.renderReportData(data.report);
            this.updateCharts(data.charts);
            this.updateSummaryStats(data.stats);
        }
    } catch (error) {
        console.error('Failed to apply report filters:', error);
    }
};

// ============================================
// ADVANCED SEARCH SYSTEM
// ============================================

Filters.initSearchSystem = function() {
    const searchInputs = document.querySelectorAll('[data-search]');
    
    searchInputs.forEach(input => {
        const target = input.dataset.search;
        const debouncedSearch = this.debounce(() => {
            this.performSearch(input.value, target);
        }, this.config.debounceTime);
        
        input.addEventListener('input', debouncedSearch);
        
        // Clear search
        const clearBtn = input.parentNode.querySelector('[data-clear-search]');
        if (clearBtn) {
            clearBtn.addEventListener('click', () => {
                input.value = '';
                this.performSearch('', target);
            });
        }
    });
    
    this.initSearchSuggestions();
};

Filters.performSearch = async function(query, target) {
    if (query.length < this.config.minSearchLength && query.length > 0) {
        return;
    }
    
    this.setState('search', query);
    
    try {
        const response = await fetch(`/advocates-hub/api/search.php?q=${encodeURIComponent(query)}&target=${target}`);
        const data = await response.json();
        
        if (data.success) {
            this.renderSearchResults(data.results, target);
            this.updateSearchHistory(query);
        }
    } catch (error) {
        console.error('Search failed:', error);
    }
};

Filters.initSearchSuggestions = function() {
    const searchInput = document.querySelector('[data-search-suggestions]');
    if (!searchInput) return;
    
    const suggestionsContainer = document.createElement('div');
    suggestionsContainer.className = 'search-suggestions';
    searchInput.parentNode.appendChild(suggestionsContainer);
    
    searchInput.addEventListener('input', this.debounce(async () => {
        const query = searchInput.value.trim();
        
        if (query.length < 2) {
            suggestionsContainer.innerHTML = '';
            suggestionsContainer.classList.remove('show');
            return;
        }
        
        try {
            const response = await fetch(`/advocates-hub/api/search/suggestions.php?q=${encodeURIComponent(query)}`);
            const data = await response.json();
            
            if (data.suggestions && data.suggestions.length > 0) {
                suggestionsContainer.innerHTML = data.suggestions.map(s => `
                    <div class="suggestion-item" data-value="${s.value}">
                        <i class="fas fa-${s.icon || 'search'}"></i>
                        <span>${s.text}</span>
                        <small>${s.category}</small>
                    </div>
                `).join('');
                
                suggestionsContainer.classList.add('show');
                
                // Click handler for suggestions
                suggestionsContainer.querySelectorAll('.suggestion-item').forEach(item => {
                    item.addEventListener('click', () => {
                        searchInput.value = item.dataset.value;
                        this.performSearch(item.dataset.value, 'all');
                        suggestionsContainer.classList.remove('show');
                    });
                });
            } else {
                suggestionsContainer.innerHTML = '<div class="no-suggestions">No suggestions found</div>';
                suggestionsContainer.classList.add('show');
            }
        } catch (error) {
            console.error('Failed to load suggestions:', error);
        }
    }, 300));
    
    // Hide suggestions on click outside
    document.addEventListener('click', (e) => {
        if (!searchInput.contains(e.target) && !suggestionsContainer.contains(e.target)) {
            suggestionsContainer.classList.remove('show');
        }
    });
};

// ============================================
// SAVED FILTERS & PRESETS
// ============================================

Filters.initSavedFilters = function() {
    const savedFiltersContainer = document.querySelector('[data-saved-filters]');
    if (!savedFiltersContainer) return;
    
    // Save current filter
    const saveBtn = document.querySelector('[data-save-filter]');
    if (saveBtn) {
        saveBtn.addEventListener('click', () => {
            this.saveCurrentFilter();
        });
    }
    
    // Load saved filters
    this.loadSavedFilters();
};

Filters.saveCurrentFilter = function() {
    const name = prompt('Enter a name for this filter:');
    if (!name) return;
    
    const filterData = {
        name: name,
        filters: { ...this.state.activeFilters },
        created: new Date().toISOString(),
        url: window.location.href
    };
    
    const savedFilters = JSON.parse(localStorage.getItem('advocates_hub_saved_filters') || '{}');
    savedFilters[name] = filterData;
    localStorage.setItem('advocates_hub_saved_filters', JSON.stringify(savedFilters));
    
    this.state.savedFilters = savedFilters;
    this.renderSavedFilters();
    
    App.showNotification('Filter saved successfully', 'success');
};

Filters.loadSavedFilters = function() {
    const saved = localStorage.getItem('advocates_hub_saved_filters');
    if (saved) {
        try {
            this.state.savedFilters = JSON.parse(saved);
            this.renderSavedFilters();
        } catch (e) {
            console.error('Failed to load saved filters:', e);
        }
    }
};

Filters.renderSavedFilters = function() {
    const container = document.querySelector('[data-saved-filters]');
    if (!container) return;
    
    const filters = Object.entries(this.state.savedFilters);
    
    if (filters.length === 0) {
        container.innerHTML = '<p class="text-muted">No saved filters</p>';
        return;
    }
    
    container.innerHTML = filters.map(([name, data]) => `
        <div class="saved-filter-item">
            <div class="filter-info">
                <i class="fas fa-filter"></i>
                <span>${name}</span>
                <small>${new Date(data.created).toLocaleDateString()}</small>
            </div>
            <div class="filter-actions">
                <button onclick="Filters.loadFilter('${name}')" class="btn btn-sm btn-outline" title="Load filter">
                    <i class="fas fa-upload"></i>
                </button>
                <button onclick="Filters.deleteFilter('${name}')" class="btn btn-sm btn-outline-danger" title="Delete filter">
                    <i class="fas fa-trash"></i>
                </button>
            </div>
        </div>
    `).join('');
};

Filters.loadFilter = function(name) {
    const filter = this.state.savedFilters[name];
    if (!filter) return;
    
    this.state.activeFilters = { ...filter.filters };
    this.applyAllFilters();
    
    App.showNotification(`Loaded filter: ${name}`, 'success');
};

Filters.deleteFilter = function(name) {
    if (confirm(`Delete filter "${name}"?`)) {
        delete this.state.savedFilters[name];
        localStorage.setItem('advocates_hub_saved_filters', JSON.stringify(this.state.savedFilters));
        this.renderSavedFilters();
        
        App.showNotification('Filter deleted', 'info');
    }
};

Filters.initFilterPresets = function() {
    const presetButtons = document.querySelectorAll('[data-filter-preset]');
    
    presetButtons.forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            const preset = btn.dataset.filterPreset;
            this.applyPreset(preset);
        });
    });
};

Filters.applyPreset = function(preset) {
    switch (preset) {
        case 'today':
            const today = new Date().toISOString().split('T')[0];
            this.setState('date_from', today);
            this.setState('date_to', today);
            break;
            
        case 'this_week':
            const dates = this.getDateRangeFromPreset('this_week');
            this.setState('date_from', dates.from);
            this.setState('date_to', dates.to);
            break;
            
        case 'this_month':
            const monthDates = this.getDateRangeFromPreset('this_month');
            this.setState('date_from', monthDates.from);
            this.setState('date_to', monthDates.to);
            break;
            
        case 'last_month':
            const lastMonthDates = this.getDateRangeFromPreset('last_month');
            this.setState('date_from', lastMonthDates.from);
            this.setState('date_to', lastMonthDates.to);
            break;
            
        case 'pending_verification':
            this.setState('verification_status', 'pending');
            this.setState('user_type', 'lawyer');
            break;
            
        case 'active_cases':
            this.setState('case_status', 'active');
            break;
            
        case 'high_rating':
            this.setState('min_rating', 4.5);
            this.setState('sort', 'rating_desc');
            break;
    }
    
    this.applyAllFilters();
};

// ============================================
// RANGE SLIDERS
// ============================================

Filters.initRangeSliders = function() {
    const rangeSliders = document.querySelectorAll('[data-range-slider]');
    
    rangeSliders.forEach(slider => {
        const minInput = document.querySelector(slider.dataset.minTarget);
        const maxInput = document.querySelector(slider.dataset.maxTarget);
        const minDisplay = document.querySelector(slider.dataset.minDisplay);
        const maxDisplay = document.querySelector(slider.dataset.maxDisplay);
        
        const updateDisplay = () => {
            if (minDisplay) minDisplay.textContent = minInput.value;
            if (maxDisplay) maxDisplay.textContent = maxInput.value;
        };
        
        if (minInput) {
            minInput.addEventListener('input', updateDisplay);
            minInput.addEventListener('change', () => {
                this.setState(slider.dataset.filterMin, minInput.value);
                this.applyCurrentFilters();
            });
        }
        
        if (maxInput) {
            maxInput.addEventListener('input', updateDisplay);
            maxInput.addEventListener('change', () => {
                this.setState(slider.dataset.filterMax, maxInput.value);
                this.applyCurrentFilters();
            });
        }
        
        updateDisplay();
    });
};

// ============================================
// DATE RANGE PICKERS
// ============================================

Filters.initDateRangePickers = function() {
    const dateRanges = document.querySelectorAll('[data-date-range]');
    
    dateRanges.forEach(range => {
        const fromInput = range.querySelector('[data-date-from]');
        const toInput = range.querySelector('[data-date-to]');
        const presetSelect = range.querySelector('[data-date-preset]');
        
        if (fromInput && toInput) {
            fromInput.addEventListener('change', () => {
                toInput.min = fromInput.value;
                this.setState('date_from', fromInput.value);
                this.applyCurrentFilters();
            });
            
            toInput.addEventListener('change', () => {
                fromInput.max = toInput.value;
                this.setState('date_to', toInput.value);
                this.applyCurrentFilters();
            });
        }
        
        if (presetSelect) {
            presetSelect.addEventListener('change', () => {
                const preset = presetSelect.value;
                const dates = this.getDateRangeFromPreset(preset);
                
                if (fromInput) {
                    fromInput.value = dates.from;
                    this.setState('date_from', dates.from);
                }
                
                if (toInput) {
                    toInput.value = dates.to;
                    this.setState('date_to', dates.to);
                }
                
                this.applyCurrentFilters();
            });
        }
    });
};

Filters.getDateRangeFromPreset = function(preset) {
    const now = new Date();
    const today = now.toISOString().split('T')[0];
    
    switch (preset) {
        case 'today':
            return { from: today, to: today };
            
        case 'yesterday':
            const yesterday = new Date(now);
            yesterday.setDate(yesterday.getDate() - 1);
            const yDate = yesterday.toISOString().split('T')[0];
            return { from: yDate, to: yDate };
            
        case 'this_week':
            const startOfWeek = new Date(now);
            startOfWeek.setDate(now.getDate() - now.getDay() + 1);
            const endOfWeek = new Date(now);
            endOfWeek.setDate(startOfWeek.getDate() + 6);
            return {
                from: startOfWeek.toISOString().split('T')[0],
                to: endOfWeek.toISOString().split('T')[0]
            };
            
        case 'last_week':
            const lastWeekStart = new Date(now);
            lastWeekStart.setDate(now.getDate() - now.getDay() - 6);
            const lastWeekEnd = new Date(lastWeekStart);
            lastWeekEnd.setDate(lastWeekStart.getDate() + 6);
            return {
                from: lastWeekStart.toISOString().split('T')[0],
                to: lastWeekEnd.toISOString().split('T')[0]
            };
            
        case 'this_month':
            const monthStart = new Date(now.getFullYear(), now.getMonth(), 1);
            const monthEnd = new Date(now.getFullYear(), now.getMonth() + 1, 0);
            return {
                from: monthStart.toISOString().split('T')[0],
                to: monthEnd.toISOString().split('T')[0]
            };
            
        case 'last_month':
            const lastMonthStart = new Date(now.getFullYear(), now.getMonth() - 1, 1);
            const lastMonthEnd = new Date(now.getFullYear(), now.getMonth(), 0);
            return {
                from: lastMonthStart.toISOString().split('T')[0],
                to: lastMonthEnd.toISOString().split('T')[0]
            };
            
        case 'last_30_days':
            const thirtyDaysAgo = new Date(now);
            thirtyDaysAgo.setDate(now.getDate() - 30);
            return {
                from: thirtyDaysAgo.toISOString().split('T')[0],
                to: today
            };
            
        case 'last_90_days':
            const ninetyDaysAgo = new Date(now);
            ninetyDaysAgo.setDate(now.getDate() - 90);
            return {
                from: ninetyDaysAgo.toISOString().split('T')[0],
                to: today
            };
            
        case 'this_year':
            const yearStart = new Date(now.getFullYear(), 0, 1);
            const yearEnd = new Date(now.getFullYear(), 11, 31);
            return {
                from: yearStart.toISOString().split('T')[0],
                to: yearEnd.toISOString().split('T')[0]
            };
            
        default:
            return { from: '', to: '' };
    }
};

// ============================================
// MULTI-SELECT FILTERS
// ============================================

Filters.initMultiSelectFilters = function() {
    const multiSelects = document.querySelectorAll('[data-multiselect-filter]');
    
    multiSelects.forEach(select => {
        const filterKey = select.dataset.multiselectFilter;
        const selectedValues = new Set();
        
        select.addEventListener('change', (e) => {
            const options = Array.from(select.selectedOptions).map(opt => opt.value);
            
            if (options.length === 0) {
                this.removeState(filterKey);
            } else {
                this.setState(filterKey, options);
            }
            
            this.applyCurrentFilters();
        });
        
        // Add select all / deselect all functionality
        const selectAllBtn = select.parentNode.querySelector('[data-select-all]');
        if (selectAllBtn) {
            selectAllBtn.addEventListener('click', () => {
                Array.from(select.options).forEach(opt => opt.selected = true);
                select.dispatchEvent(new Event('change'));
            });
        }
        
        const deselectAllBtn = select.parentNode.querySelector('[data-deselect-all]');
        if (deselectAllBtn) {
            deselectAllBtn.addEventListener('click', () => {
                Array.from(select.options).forEach(opt => opt.selected = false);
                select.dispatchEvent(new Event('change'));
            });
        }
    });
};

// ============================================
// FILTER COUNTERS
// ============================================

Filters.initFilterCounters = function() {
    this.updateFilterCounters();
    
    // Listen for filter changes
    document.addEventListener('filter:change', () => {
        this.updateFilterCounters();
    });
};

Filters.updateFilterCounters = function() {
    const activeCount = Object.keys(this.state.activeFilters).length;
    const counterElements = document.querySelectorAll('[data-filter-count]');
    
    counterElements.forEach(counter => {
        if (activeCount > 0) {
            counter.textContent = activeCount;
            counter.style.display = 'inline';
        } else {
            counter.style.display = 'none';
        }
    });
};

// ============================================
// FILTER RESET
// ============================================

Filters.initFilterReset = function() {
    const resetButtons = document.querySelectorAll('[data-reset-filters]');
    
    resetButtons.forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            this.resetAllFilters();
        });
    });
};

Filters.resetAllFilters = function() {
    this.state.activeFilters = {};
    
    // Reset all filter inputs
    document.querySelectorAll('[data-filter]').forEach(input => {
        if (input.type === 'checkbox' || input.type === 'radio') {
            input.checked = false;
        } else if (input.tagName === 'SELECT') {
            input.selectedIndex = 0;
        } else {
            input.value = '';
        }
    });
    
    // Reset range sliders
    document.querySelectorAll('[data-range-slider]').forEach(slider => {
        const minInput = document.querySelector(slider.dataset.minTarget);
        const maxInput = document.querySelector(slider.dataset.maxTarget);
        
        if (minInput) minInput.value = minInput.min || '';
        if (maxInput) maxInput.value = maxInput.max || '';
    });
    
    // Reset date pickers
    document.querySelectorAll('[data-date-from], [data-date-to]').forEach(input => {
        input.value = '';
    });
    
    this.applyAllFilters();
    
    App.showNotification('All filters have been reset', 'info');
};

// ============================================
// FILTER EVENTS
// ============================================

Filters.initFilterEvents = function() {
    // Custom event for filter changes
    const filterEvent = new CustomEvent('filter:change', {
        detail: { filters: this.state.activeFilters }
    });
    
    document.dispatchEvent(filterEvent);
};

Filters.setState = function(key, value) {
    if (value === null || value === undefined || value === '') {
        delete this.state.activeFilters[key];
    } else {
        this.state.activeFilters[key] = value;
    }
    
    // Dispatch change event
    const event = new CustomEvent('filter:change', {
        detail: { key, value, filters: this.state.activeFilters }
    });
    document.dispatchEvent(event);
    
    this.updateFilterCounters();
};

Filters.removeState = function(key) {
    delete this.state.activeFilters[key];
    
    const event = new CustomEvent('filter:change', {
        detail: { key, filters: this.state.activeFilters }
    });
    document.dispatchEvent(event);
    
    this.updateFilterCounters();
};

Filters.applyCurrentFilters = function() {
    const currentPath = window.location.pathname;
    
    if (currentPath.includes('lawyers.php')) {
        this.applyLawyerFilters();
    } else if (currentPath.includes('cases.php')) {
        this.applyCaseFilters();
    } else if (currentPath.includes('appointments.php')) {
        this.applyAppointmentFilters();
    } else if (currentPath.includes('users.php')) {
        this.applyUserFilters();
    } else if (currentPath.includes('reports.php')) {
        this.applyReportFilters();
    }
};

Filters.applyAllFilters = function() {
    this.applyCurrentFilters();
};

// ============================================
// UTILITY FUNCTIONS
// ============================================

Filters.buildQueryString = function(filters) {
    const params = new URLSearchParams();
    
    Object.entries(filters).forEach(([key, value]) => {
        if (Array.isArray(value)) {
            value.forEach(v => params.append(`${key}[]`, v));
        } else {
            params.set(key, value);
        }
    });
    
    return params.toString();
};

Filters.updateUrlParams = function(queryString) {
    if (this.config.preserveScroll) {
        const scrollPos = window.scrollY;
        history.pushState({ scrollPos }, '', `${window.location.pathname}?${queryString}`);
        window.scrollTo(0, scrollPos);
    } else {
        history.pushState({}, '', `${window.location.pathname}?${queryString}`);
    }
};

Filters.showLoadingState = function() {
    const resultsContainer = document.querySelector('.results-container, .lawyers-grid, .cases-table');
    if (resultsContainer) {
        resultsContainer.classList.add('loading');
    }
};

Filters.hideLoadingState = function() {
    const resultsContainer = document.querySelector('.results-container, .lawyers-grid, .cases-table');
    if (resultsContainer) {
        resultsContainer.classList.remove('loading');
    }
};

Filters.showError = function(message) {
    App.showNotification(message, 'error');
};

Filters.debounce = function(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
};

Filters.throttle = function(func, limit) {
    let inThrottle;
    return function(...args) {
        if (!inThrottle) {
            func.apply(this, args);
            inThrottle = true;
            setTimeout(() => inThrottle = false, limit);
        }
    };
};

// ============================================
// RENDER FUNCTIONS
// ============================================

Filters.renderLawyerResults = function(lawyers) {
    const container = document.querySelector('.lawyers-grid, .results-grid');
    if (!container) return;
    
    if (lawyers.length === 0) {
        container.innerHTML = `
            <div class="no-results">
                <i class="fas fa-user-tie fa-4x"></i>
                <h3>No Lawyers Found</h3>
                <p>Try adjusting your filters or search criteria</p>
                <button onclick="Filters.resetAllFilters()" class="btn btn-primary">
                    <i class="fas fa-times-circle"></i> Clear Filters
                </button>
            </div>
        `;
        return;
    }
    
    container.innerHTML = lawyers.map(lawyer => `
        <div class="lawyer-card" data-lawyer-id="${lawyer.id}">
            <div class="lawyer-card-header">
                <div class="lawyer-avatar">
                    <img src="${lawyer.avatar || '/advocates-hub/assets/images/default-avatar.jpg'}" 
                         alt="${lawyer.full_name}"
                         loading="lazy">
                </div>
                <div class="lawyer-info">
                    <h3><a href="/advocates-hub/profile.php?id=${lawyer.id}">${lawyer.full_name}</a></h3>
                    <p class="specialization">${lawyer.specialization_text}</p>
                    <span class="practice-badge ${lawyer.practice_type}">${lawyer.practice_type_text}</span>
                </div>
            </div>
            <div class="lawyer-card-body">
                <div class="rating">
                    ${this.generateStars(lawyer.rating)}
                    <span class="rating-value">${lawyer.rating.toFixed(1)}</span>
                    <span class="review-count">(${lawyer.review_count} reviews)</span>
                </div>
                <div class="experience">
                    <i class="fas fa-briefcase"></i> ${lawyer.experience_years} years experience
                </div>
                <div class="hourly-rate">
                    <i class="fas fa-tag"></i> $${lawyer.hourly_rate.toFixed(2)}/hour
                </div>
                <p class="bio">${lawyer.bio_preview || lawyer.bio.substring(0, 100) + '...'}</p>
            </div>
            <div class="lawyer-card-footer">
                <a href="/advocates-hub/profile.php?id=${lawyer.id}" class="btn btn-outline btn-sm">
                    View Profile
                </a>
                <button onclick="App.openBookingModal(${lawyer.id})" class="btn btn-primary btn-sm">
                    Book Consultation
                </button>
            </div>
        </div>
    `).join('');
    
    // Add animation if enabled
    if (this.config.animateChanges) {
        container.querySelectorAll('.lawyer-card').forEach((card, index) => {
            card.style.animation = `fadeInUp 0.3s ease forwards ${index * 0.05}s`;
        });
    }
};

Filters.renderCaseResults = function(cases) {
    const container = document.querySelector('.cases-table tbody, .cases-list');
    if (!container) return;
    
    if (cases.length === 0) {
        container.innerHTML = `
            <tr class="no-results">
                <td colspan="8" class="text-center py-5">
                    <i class="fas fa-briefcase fa-4x"></i>
                    <h3>No Cases Found</h3>
                    <p>Try adjusting your filters</p>
                </td>
            </tr>
        `;
        return;
    }
    
    container.innerHTML = cases.map(case_ => `
        <tr data-case-id="${case_.id}">
            <td><span class="case-number">${case_.case_number}</span></td>
            <td>
                <div class="case-title">
                    <strong>${this.escapeHtml(case_.title)}</strong>
                    <small>${this.escapeHtml(case_.client_name)}</small>
                </div>
            </td>
            <td>${this.escapeHtml(case_.lawyer_name)}</td>
            <td><span class="badge badge-info">${case_.case_type}</span></td>
            <td>${case_.filed_date}</td>
            <td>
                <span class="badge badge-${case_.status}">${case_.status}</span>
            </td>
            <td>
                <div class="action-buttons">
                    <a href="/advocates-hub/case-details.php?id=${case_.id}" class="btn btn-sm btn-outline">
                        <i class="fas fa-eye"></i>
                    </a>
                </div>
            </td>
        </tr>
    `).join('');
};

Filters.renderAppointmentResults = function(appointments) {
    const container = document.querySelector('.appointments-table tbody, .appointments-list');
    if (!container) return;
    
    if (appointments.length === 0) {
        container.innerHTML = `
            <tr class="no-results">
                <td colspan="7" class="text-center py-5">
                    <i class="fas fa-calendar-times fa-4x"></i>
                    <h3>No Appointments Found</h3>
                    <p>Try adjusting your filters</p>
                </td>
            </tr>
        `;
        return;
    }
    
    container.innerHTML = appointments.map(apt => `
        <tr data-appointment-id="${apt.id}">
            <td>${new Date(apt.appointment_date).toLocaleDateString()}</td>
            <td>${new Date(apt.appointment_date).toLocaleTimeString()}</td>
            <td>${this.escapeHtml(apt.client_name)}</td>
            <td>${this.escapeHtml(apt.lawyer_name)}</td>
            <td>${apt.duration_minutes} min</td>
            <td>
                <span class="badge badge-${apt.status}">${apt.status}</span>
            </td>
            <td>
                <div class="action-buttons">
                    <button onclick="App.viewAppointment(${apt.id})" class="btn btn-sm btn-outline">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
            </td>
        </tr>
    `).join('');
};

Filters.renderUserResults = function(users) {
    const container = document.querySelector('.users-table tbody');
    if (!container) return;
    
    if (users.length === 0) {
        container.innerHTML = `
            <tr class="no-results">
                <td colspan="7" class="text-center py-5">
                    <i class="fas fa-users fa-4x"></i>
                    <h3>No Users Found</h3>
                    <p>Try adjusting your filters</p>
                </td>
            </tr>
        `;
        return;
    }
    
    container.innerHTML = users.map(user => `
        <tr data-user-id="${user.id}">
            <td>
                <div class="user-info">
                    <div class="user-avatar">
                        <img src="${user.avatar || '/advocates-hub/assets/images/default-avatar.jpg'}" 
                             alt="${user.full_name}">
                    </div>
                    <div class="user-details">
                        <span class="user-name">${this.escapeHtml(user.full_name)}</span>
                        <span class="user-email">${this.escapeHtml(user.email)}</span>
                    </div>
                </div>
            </td>
            <td>${this.escapeHtml(user.username)}</td>
            <td><span class="badge badge-${user.user_type}">${user.user_type}</span></td>
            <td>${new Date(user.created_at).toLocaleDateString()}</td>
            <td>${user.last_login ? new Date(user.last_login).toLocaleDateString() : 'Never'}</td>
            <td>
                <span class="badge badge-${user.is_active ? 'success' : 'danger'}">
                    ${user.is_active ? 'Active' : 'Inactive'}
                </span>
            </td>
            <td>
                <div class="action-buttons">
                    <button onclick="Admin.editUser(${user.id})" class="btn btn-sm btn-outline">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button onclick="Admin.toggleUserStatus(${user.id})" class="btn btn-sm btn-outline-${user.is_active ? 'warning' : 'success'}">
                        <i class="fas fa-${user.is_active ? 'ban' : 'check'}"></i>
                    </button>
                </div>
            </td>
        </tr>
    `).join('');
};

Filters.updatePagination = function(pagination) {
    const container = document.querySelector('.pagination-container');
    if (!container) return;
    
    if (!pagination || pagination.total_pages <= 1) {
        container.innerHTML = '';
        return;
    }
    
    let html = '<ul class="pagination">';
    
    // Previous button
    html += `<li class="page-item ${pagination.current_page === 1 ? 'disabled' : ''}">
        <button class="page-link" data-page="${pagination.current_page - 1}">
            <i class="fas fa-chevron-left"></i>
        </button>
    </li>`;
    
    // Page numbers
    for (let i = 1; i <= pagination.total_pages; i++) {
        if (i === 1 || i === pagination.total_pages || 
            (i >= pagination.current_page - 2 && i <= pagination.current_page + 2)) {
            html += `<li class="page-item ${i === pagination.current_page ? 'active' : ''}">
                <button class="page-link" data-page="${i}">${i}</button>
            </li>`;
        } else if (i === pagination.current_page - 3 || i === pagination.current_page + 3) {
            html += '<li class="page-item disabled"><span class="page-link">...</span></li>';
        }
    }
    
    // Next button
    html += `<li class="page-item ${pagination.current_page === pagination.total_pages ? 'disabled' : ''}">
        <button class="page-link" data-page="${pagination.current_page + 1}">
            <i class="fas fa-chevron-right"></i>
        </button>
    </li>`;
    
    html += '</ul>';
    
    container.innerHTML = html;
    
    // Add event listeners
    container.querySelectorAll('.page-link[data-page]').forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            const page = parseInt(btn.dataset.page);
            if (!isNaN(page)) {
                this.setState('page', page);
                this.applyCurrentFilters();
                
                // Scroll to top of results
                if (this.config.preserveScroll) {
                    document.querySelector('.results-container')?.scrollIntoView({ behavior: 'smooth' });
                }
            }
        });
    });
};

Filters.updateFilterCounts = function(counts) {
    if (!counts) return;
    
    Object.entries(counts).forEach(([filter, count]) => {
        const element = document.querySelector(`[data-filter-count="${filter}"]`);
        if (element) {
            element.textContent = `(${count})`;
        }
    });
};

Filters.updateCharts = function(chartData) {
    if (window.Admin && Admin.updateCharts) {
        Admin.updateCharts(chartData);
    }
};

Filters.updateSummaryStats = function(stats) {
    Object.entries(stats).forEach(([key, value]) => {
        const element = document.querySelector(`[data-stat="${key}"]`);
        if (element) {
            element.textContent = value;
        }
    });
};

Filters.generateStars = function(rating) {
    let stars = '';
    for (let i = 1; i <= 5; i++) {
        if (i <= Math.floor(rating)) {
            stars += '<i class="fas fa-star active"></i>';
        } else if (i - 0.5 <= rating) {
            stars += '<i class="fas fa-star-half-alt active"></i>';
        } else {
            stars += '<i class="far fa-star"></i>';
        }
    }
    return stars;
};

Filters.escapeHtml = function(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
};

Filters.updateSearchHistory = function(query) {
    if (!query || query.length < 2) return;
    
    this.state.searchHistory = [
        query,
        ...this.state.searchHistory.filter(q => q !== query)
    ].slice(0, 10);
    
    localStorage.setItem('advocates_hub_search_history', JSON.stringify(this.state.searchHistory));
};

// ============================================
// EXPORT FILTERS TO GLOBAL SCOPE
// ============================================

window.Filters = Filters;