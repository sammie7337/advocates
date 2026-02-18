/**
 * The Advocate's Hub - Form Validation System
 * Version: 1.0.0
 * Author: Group 8 - CMT 209 Web Development
 * 
 * COMPLETE VALIDATION FUNCTIONALITY
 * - Form validation
 * - Input validation
 * - Real-time validation
 * - Password strength
 * - Email validation
 * - Phone validation
 * - Date validation
 * - File validation
 * - Custom validation rules
 * - Error messages
 */

// ============================================
// VALIDATION NAMESPACE & CONFIGURATION
// ============================================

const Validator = {
    config: {
        validateOnBlur: true,
        validateOnInput: true,
        validateOnSubmit: true,
        showErrors: true,
        focusFirstError: true,
        errorClass: 'is-invalid',
        successClass: 'is-valid',
        errorMessageClass: 'error-message',
        debounceTime: 300
    },
    
    rules: {
        required: {
            validate: (value) => value !== null && value !== undefined && value.toString().trim() !== '',
            message: 'This field is required'
        },
        email: {
            validate: (value) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value),
            message: 'Please enter a valid email address'
        },
        phone: {
            validate: (value) => /^[+]?[(]?[0-9]{1,4}[)]?[-\s.]?[0-9]{1,4}[-\s.]?[0-9]{1,6}$/.test(value),
            message: 'Please enter a valid phone number'
        },
        password: {
            validate: (value) => value.length >= 6,
            message: 'Password must be at least 6 characters'
        },
        password_confirm: {
            validate: (value, formData) => value === formData.password,
            message: 'Passwords do not match'
        },
        minLength: {
            validate: (value, params) => value.length >= params.min,
            message: (params) => `Must be at least ${params.min} characters`
        },
        maxLength: {
            validate: (value, params) => value.length <= params.max,
            message: (params) => `Must be no more than ${params.max} characters`
        },
        min: {
            validate: (value, params) => parseFloat(value) >= params.min,
            message: (params) => `Must be at least ${params.min}`
        },
        max: {
            validate: (value, params) => parseFloat(value) <= params.max,
            message: (params) => `Must be no more than ${params.max}`
        },
        numeric: {
            validate: (value) => !isNaN(parseFloat(value)) && isFinite(value),
            message: 'Must be a valid number'
        },
        integer: {
            validate: (value) => Number.isInteger(parseFloat(value)),
            message: 'Must be a whole number'
        },
        url: {
            validate: (value) => /^(https?:\/\/)?([\da-z.-]+)\.([a-z.]{2,6})([/\w .-]*)*\/?$/.test(value),
            message: 'Please enter a valid URL'
        },
        date: {
            validate: (value) => !isNaN(Date.parse(value)),
            message: 'Please enter a valid date'
        },
        futureDate: {
            validate: (value) => new Date(value) > new Date(),
            message: 'Date must be in the future'
        },
        pastDate: {
            validate: (value) => new Date(value) < new Date(),
            message: 'Date must be in the past'
        },
        fileSize: {
            validate: (value, params) => !value || value.size <= params.maxSize,
            message: (params) => `File size must be less than ${params.maxSize / 1024 / 1024}MB`
        },
        fileType: {
            validate: (value, params) => {
                if (!value) return true;
                const ext = '.' + value.name.split('.').pop().toLowerCase();
                return params.types.includes(ext);
            },
            message: (params) => `Allowed file types: ${params.types.join(', ')}`
        },
        username: {
            validate: (value) => /^[a-zA-Z0-9_]{3,20}$/.test(value),
            message: 'Username must be 3-20 characters and can only contain letters, numbers, and underscores'
        },
        fullName: {
            validate: (value) => /^[a-zA-Z\s]{2,50}$/.test(value),
            message: 'Please enter a valid name'
        },
        licenseNumber: {
            validate: (value) => /^[A-Z0-9-]{5,20}$/i.test(value),
            message: 'Please enter a valid license number'
        },
        caseNumber: {
            validate: (value) => /^CASE-\d{4}-\d{4}$/.test(value),
            message: 'Case number must be in format: CASE-YYYY-XXXX'
        }
    },
    
    state: {
        forms: new Map(),
        errors: new Map(),
        isValid: true
    }
};

// ============================================
// VALIDATION INITIALIZATION
// ============================================

document.addEventListener('DOMContentLoaded', function() {
    Validator.init();
});

Validator.init = function() {
    console.log('Validation system initializing...');
    
    this.initFormValidation();
    this.initInputValidation();
    this.initPasswordStrength();
    this.initLiveValidation();
    this.initCustomValidators();
    
    console.log('Validation system initialized');
};

// ============================================
// FORM VALIDATION
// ============================================

Validator.initFormValidation = function() {
    const forms = document.querySelectorAll('form[data-validate]');
    
    forms.forEach(form => {
        this.setupForm(form);
    });
};

Validator.setupForm = function(form) {
    const formId = form.id || `form-${Math.random().toString(36).substr(2, 9)}`;
    
    // Store form configuration
    this.state.forms.set(formId, {
        element: form,
        fields: new Map(),
        isValid: true
    });
    
    // Set up submit handler
    form.addEventListener('submit', (e) => {
        if (!this.validateForm(form)) {
            e.preventDefault();
            e.stopPropagation();
            
            if (this.config.focusFirstError) {
                this.focusFirstError(form);
            }
        }
    });
    
    // Initialize fields
    const inputs = form.querySelectorAll('input, select, textarea');
    inputs.forEach(input => {
        this.setupField(input, formId);
    });
};

Validator.setupField = function(field, formId) {
    const rules = this.getFieldRules(field);
    if (rules.length === 0) return;
    
    const fieldId = field.id || field.name || `field-${Math.random().toString(36).substr(2, 9)}`;
    
    // Store field configuration
    const formConfig = this.state.forms.get(formId);
    formConfig.fields.set(fieldId, {
        element: field,
        rules: rules,
        isValid: true
    });
    
    // Add blur validation
    if (this.config.validateOnBlur) {
        field.addEventListener('blur', () => {
            this.validateField(field, true);
        });
    }
    
    // Add input validation
    if (this.config.validateOnInput) {
        const debouncedValidate = this.debounce(() => {
            this.validateField(field, false);
        }, this.config.debounceTime);
        
        field.addEventListener('input', debouncedValidate);
    }
    
    // Special handling for specific field types
    if (field.type === 'email') {
        field.setAttribute('pattern', '[^@\\s]+@[^@\\s]+\\.[^@\\s]+');
    }
    
    if (field.type === 'tel') {
        field.addEventListener('input', this.formatPhoneNumber.bind(this));
    }
    
    if (field.type === 'file') {
        field.addEventListener('change', () => {
            this.validateField(field, true);
        });
    }
};

Validator.getFieldRules = function(field) {
    const rules = [];
    const dataset = field.dataset;
    
    // Check for validation rules in data attributes
    Object.keys(dataset).forEach(key => {
        if (key.startsWith('validate')) {
            const ruleName = key.replace('validate', '').toLowerCase();
            if (this.rules[ruleName]) {
                let params = dataset[key];
                try {
                    params = params ? JSON.parse(params) : {};
                } catch (e) {
                    params = { [ruleName]: params };
                }
                rules.push({
                    name: ruleName,
                    rule: this.rules[ruleName],
                    params: params
                });
            }
        }
    });
    
    // Check for built-in HTML5 validation
    if (field.required) {
        rules.push({
            name: 'required',
            rule: this.rules.required,
            params: {}
        });
    }
    
    if (field.type === 'email') {
        rules.push({
            name: 'email',
            rule: this.rules.email,
            params: {}
        });
    }
    
    if (field.minLength) {
        rules.push({
            name: 'minLength',
            rule: this.rules.minLength,
            params: { min: field.minLength }
        });
    }
    
    if (field.maxLength) {
        rules.push({
            name: 'maxLength',
            rule: this.rules.maxLength,
            params: { max: field.maxLength }
        });
    }
    
    if (field.min) {
        rules.push({
            name: 'min',
            rule: this.rules.min,
            params: { min: parseFloat(field.min) }
        });
    }
    
    if (field.max) {
        rules.push({
            name: 'max',
            rule: this.rules.max,
            params: { max: parseFloat(field.max) }
        });
    }
    
    if (field.pattern) {
        rules.push({
            name: 'pattern',
            rule: {
                validate: (value) => new RegExp(field.pattern).test(value),
                message: field.title || 'Please match the requested format'
            },
            params: {}
        });
    }
    
    return rules;
};

// ============================================
// FIELD VALIDATION
// ============================================

Validator.validateForm = function(form) {
    let isFormValid = true;
    const inputs = form.querySelectorAll('input, select, textarea');
    
    inputs.forEach(input => {
        if (!this.validateField(input, true)) {
            isFormValid = false;
        }
    });
    
    return isFormValid;
};

Validator.validateField = function(field, showError = true) {
    const formId = field.closest('form')?.id;
    if (!formId) return true;
    
    const formConfig = this.state.forms.get(formId);
    if (!formConfig) return true;
    
    let fieldId = null;
    let fieldConfig = null;
    
    // Find field config
    for (const [id, config] of formConfig.fields) {
        if (config.element === field) {
            fieldId = id;
            fieldConfig = config;
            break;
        }
    }
    
    if (!fieldConfig) return true;
    
    const value = this.getFieldValue(field);
    const errors = [];
    
    // Validate each rule
    fieldConfig.rules.forEach(ruleConfig => {
        const isValid = ruleConfig.rule.validate(value, this.getFormData(field.form), ruleConfig.params);
        
        if (!isValid) {
            let message = ruleConfig.rule.message;
            if (typeof message === 'function') {
                message = message(ruleConfig.params);
            }
            errors.push(message);
        }
    });
    
    const isValid = errors.length === 0;
    fieldConfig.isValid = isValid;
    
    // Update UI
    if (this.config.showErrors) {
        this.updateFieldUI(field, isValid, errors);
    }
    
    return isValid;
};

Validator.getFieldValue = function(field) {
    if (field.type === 'checkbox') {
        return field.checked;
    } else if (field.type === 'file') {
        return field.files[0];
    } else if (field.tagName === 'SELECT' && field.multiple) {
        return Array.from(field.selectedOptions).map(opt => opt.value);
    } else {
        return field.value;
    }
};

Validator.getFormData = function(form) {
    const formData = new FormData(form);
    const data = {};
    
    for (const [key, value] of formData.entries()) {
        data[key] = value;
    }
    
    return data;
};

// ============================================
// UI UPDATES
// ============================================

Validator.updateFieldUI = function(field, isValid, errors) {
    // Remove existing error messages
    const existingError = field.parentNode.querySelector(`.${this.config.errorMessageClass}`);
    if (existingError) {
        existingError.remove();
    }
    
    // Update field classes
    field.classList.remove(this.config.errorClass, this.config.successClass);
    
    if (isValid) {
        if (field.value) {
            field.classList.add(this.config.successClass);
        }
    } else {
        field.classList.add(this.config.errorClass);
        
        // Add error message
        if (errors.length > 0) {
            const errorDiv = document.createElement('div');
            errorDiv.className = this.config.errorMessageClass;
            errorDiv.innerHTML = errors.map(error => 
                `<i class="fas fa-exclamation-circle"></i> ${error}`
            ).join('<br>');
            
            field.parentNode.appendChild(errorDiv);
        }
    }
};

Validator.focusFirstError = function(form) {
    const firstError = form.querySelector(`.${this.config.errorClass}`);
    if (firstError) {
        firstError.focus();
        firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
};

// ============================================
// PASSWORD STRENGTH
// ============================================

Validator.initPasswordStrength = function() {
    const passwordInputs = document.querySelectorAll('input[type="password"][data-strength]');
    
    passwordInputs.forEach(input => {
        const meter = document.createElement('div');
        meter.className = 'password-strength-meter';
        meter.innerHTML = `
            <div class="strength-bars">
                <span class="bar"></span>
                <span class="bar"></span>
                <span class="bar"></span>
                <span class="bar"></span>
            </div>
            <div class="strength-text"></div>
        `;
        
        input.parentNode.appendChild(meter);
        
        input.addEventListener('input', () => {
            this.updatePasswordStrength(input, meter);
        });
    });
};

Validator.updatePasswordStrength = function(input, meter) {
    const password = input.value;
    let strength = 0;
    
    // Length check
    if (password.length >= 8) strength++;
    if (password.length >= 12) strength++;
    
    // Character variety
    if (/[a-z]/.test(password)) strength++;
    if (/[A-Z]/.test(password)) strength++;
    if (/[0-9]/.test(password)) strength++;
    if (/[^a-zA-Z0-9]/.test(password)) strength++;
    
    // Cap at 4
    strength = Math.min(strength, 4);
    
    const bars = meter.querySelectorAll('.bar');
    const text = meter.querySelector('.strength-text');
    
    const strengthLevels = ['Weak', 'Fair', 'Good', 'Strong', 'Very Strong'];
    const strengthColors = ['#dc3545', '#ff6b6b', '#ffc107', '#17a2b8', '#28a745'];
    
    bars.forEach((bar, index) => {
        if (index < strength) {
            bar.style.backgroundColor = strengthColors[strength];
            bar.style.width = '100%';
        } else {
            bar.style.backgroundColor = '#e9ecef';
            bar.style.width = '100%';
        }
    });
    
    text.textContent = strengthLevels[strength];
    text.style.color = strengthColors[strength];
};

// ============================================
// LIVE VALIDATION
// ============================================

Validator.initLiveValidation = function() {
    // Email validation
    document.querySelectorAll('input[type="email"]').forEach(input => {
        input.addEventListener('blur', () => {
            if (input.value && !this.rules.email.validate(input.value)) {
                this.showCustomError(input, 'Please enter a valid email address');
            }
        });
    });
    
    // Phone validation
    document.querySelectorAll('input[type="tel"]').forEach(input => {
        input.addEventListener('blur', () => {
            if (input.value && !this.rules.phone.validate(input.value)) {
                this.showCustomError(input, 'Please enter a valid phone number');
            }
        });
    });
    
    // Password confirmation
    const passwordConfirm = document.querySelector('[data-validate="password_confirm"]');
    if (passwordConfirm) {
        const password = document.querySelector('[name="password"]');
        
        if (password) {
            password.addEventListener('input', () => {
                if (passwordConfirm.value) {
                    this.validateField(passwordConfirm, true);
                }
            });
            
            passwordConfirm.addEventListener('input', () => {
                this.validateField(passwordConfirm, true);
            });
        }
    }
    
    // Username validation
    document.querySelectorAll('[data-validate="username"]').forEach(input => {
        input.addEventListener('blur', () => {
            if (input.value && !this.rules.username.validate(input.value)) {
                this.showCustomError(input, this.rules.username.message);
            }
        });
    });
};

// ============================================
// CUSTOM VALIDATORS
// ============================================

Validator.initCustomValidators = function() {
    // License number validator
    this.addCustomRule('license', {
        validate: (value) => /^[A-Z]{3}-\d{4}-\d{4}$/.test(value),
        message: 'License number must be in format: ABC-1234-5678'
    });
    
    // Kenyan phone number
    this.addCustomRule('kenyan_phone', {
        validate: (value) => /^(?:\+254|0)[17]\d{8}$/.test(value),
        message: 'Please enter a valid Kenyan phone number'
    });
    
    // Kenyan ID number
    this.addCustomRule('kenyan_id', {
        validate: (value) => /^\d{7,8}$/.test(value),
        message: 'Please enter a valid Kenyan ID number'
    });
    
    // KRA PIN
    this.addCustomRule('kra_pin', {
        validate: (value) => /^[A-Z]\d{9}[A-Z]$/.test(value),
        message: 'Please enter a valid KRA PIN'
    });
    
    // Strong password
    this.addCustomRule('strong_password', {
        validate: (value) => {
            return /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/.test(value);
        },
        message: 'Password must contain at least 8 characters, one uppercase, one lowercase, one number and one special character'
    });
};

Validator.addCustomRule = function(name, rule) {
    this.rules[name] = rule;
};

// ============================================
// UTILITY FUNCTIONS
// ============================================

Validator.formatPhoneNumber = function(e) {
    let value = e.target.value.replace(/\D/g, '');
    
    if (value.length > 0) {
        if (value.length <= 3) {
            value = value;
        } else if (value.length <= 6) {
            value = value.slice(0, 3) + '-' + value.slice(3);
        } else {
            value = value.slice(0, 3) + '-' + value.slice(3, 6) + '-' + value.slice(6, 10);
        }
    }
    
    e.target.value = value;
};

Validator.showCustomError = function(field, message) {
    field.classList.add(this.config.errorClass);
    
    const existingError = field.parentNode.querySelector(`.${this.config.errorMessageClass}`);
    if (existingError) {
        existingError.innerHTML = `<i class="fas fa-exclamation-circle"></i> ${message}`;
    } else {
        const errorDiv = document.createElement('div');
        errorDiv.className = this.config.errorMessageClass;
        errorDiv.innerHTML = `<i class="fas fa-exclamation-circle"></i> ${message}`;
        field.parentNode.appendChild(errorDiv);
    }
};

Validator.clearErrors = function(field) {
    field.classList.remove(this.config.errorClass, this.config.successClass);
    
    const error = field.parentNode.querySelector(`.${this.config.errorMessageClass}`);
    if (error) {
        error.remove();
    }
};

Validator.debounce = function(func, wait) {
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

// ============================================
// EXPORT VALIDATOR TO GLOBAL SCOPE
// ============================================

window.Validator = Validator;