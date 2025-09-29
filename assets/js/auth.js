/**
 * Corporate Authentication System - JavaScript
 * Version 1.0.0
 * Client-side validation, AJAX handling, and user interactions
 */

class AuthSystem {
    constructor() {
        this.initializeEventListeners();
        this.initializePasswordStrengthChecker();
        this.initializeFormValidation();
    }

    /**
     * Initialize all event listeners
     */
    initializeEventListeners() {
        // Login form submission
        const loginForm = document.getElementById('loginForm');
        if (loginForm) {
            loginForm.addEventListener('submit', (e) => this.handleLogin(e));
        }

        // Registration form submission
        const registerForm = document.getElementById('registerForm');
        if (registerForm) {
            registerForm.addEventListener('submit', (e) => this.handleRegister(e));
        }

        // Password visibility toggles
        document.querySelectorAll('.password-toggle').forEach(toggle => {
            toggle.addEventListener('click', (e) => this.togglePasswordVisibility(e));
        });

        // Real-time validation
        document.querySelectorAll('.form-input').forEach(input => {
            input.addEventListener('blur', (e) => this.validateField(e.target));
            input.addEventListener('input', (e) => this.clearFieldErrors(e.target));
        });
    }

    /**
     * Initialize password strength checker
     */
    initializePasswordStrengthChecker() {
        const passwordInput = document.getElementById('password');
        const confirmPasswordInput = document.getElementById('confirm_password');
        
        if (passwordInput) {
            passwordInput.addEventListener('input', (e) => {
                this.checkPasswordStrength(e.target.value);
                if (confirmPasswordInput && confirmPasswordInput.value) {
                    this.validatePasswordMatch();
                }
            });
        }

        if (confirmPasswordInput) {
            confirmPasswordInput.addEventListener('input', () => {
                this.validatePasswordMatch();
            });
        }
    }

    /**
     * Initialize form validation
     */
    initializeFormValidation() {
        // Add required field indicators
        document.querySelectorAll('input[required]').forEach(input => {
            const label = document.querySelector(`label[for="${input.id}"]`);
            if (label && !label.querySelector('.required-indicator')) {
                const indicator = document.createElement('span');
                indicator.className = 'required-indicator text-error';
                indicator.textContent = ' *';
                label.appendChild(indicator);
            }
        });
    }

    /**
     * Handle login form submission
     */
    async handleLogin(event) {
        event.preventDefault();
        
        const form = event.target;
        const submitBtn = form.querySelector('button[type="submit"]');
        const formData = new FormData(form);

        // Validate form before submission
        if (!this.validateLoginForm(form)) {
            return;
        }

        try {
            this.setLoadingState(submitBtn, true);
            this.clearFormErrors(form);

            const response = await fetch('ajax/login.php', {
                method: 'POST',
                body: formData
            });

            const result = await response.json();

            if (result.success) {
                this.showAlert('success', result.message);
                setTimeout(() => {
                    window.location.href = result.redirect || 'dashboard.php';
                }, 1000);
            } else {
                this.showAlert('error', result.message);
                
                // Show specific field errors if provided
                if (result.errors) {
                    this.displayFieldErrors(result.errors);
                }
            }
        } catch (error) {
            console.error('Login error:', error);
            this.showAlert('error', 'An unexpected error occurred. Please try again.');
        } finally {
            this.setLoadingState(submitBtn, false);
        }
    }

    /**
     * Handle registration form submission
     */
    async handleRegister(event) {
        event.preventDefault();
        
        const form = event.target;
        const submitBtn = form.querySelector('button[type="submit"]');
        const formData = new FormData(form);

        // Validate form before submission
        if (!this.validateRegisterForm(form)) {
            return;
        }

        try {
            this.setLoadingState(submitBtn, true);
            this.clearFormErrors(form);

            const response = await fetch('ajax/register.php', {
                method: 'POST',
                body: formData
            });

            const result = await response.json();

            if (result.success) {
                this.showAlert('success', result.message);
                setTimeout(() => {
                    window.location.href = 'login.php';
                }, 2000);
            } else {
                this.showAlert('error', result.message);
                
                // Show specific field errors if provided
                if (result.errors) {
                    this.displayFieldErrors(result.errors);
                }
            }
        } catch (error) {
            console.error('Registration error:', error);
            this.showAlert('error', 'An unexpected error occurred. Please try again.');
        } finally {
            this.setLoadingState(submitBtn, false);
        }
    }

    /**
     * Validate login form
     */
    validateLoginForm(form) {
        const email = form.querySelector('#email');
        const password = form.querySelector('#password');
        let isValid = true;

        // Email validation
        if (!email.value.trim()) {
            this.showFieldError(email, 'Email is required');
            isValid = false;
        } else if (!this.isValidEmail(email.value)) {
            this.showFieldError(email, 'Please enter a valid email address');
            isValid = false;
        }

        // Password validation
        if (!password.value.trim()) {
            this.showFieldError(password, 'Password is required');
            isValid = false;
        }

        return isValid;
    }

    /**
     * Validate registration form
     */
    validateRegisterForm(form) {
        const firstName = form.querySelector('#first_name');
        const lastName = form.querySelector('#last_name');
        const email = form.querySelector('#email');
        const password = form.querySelector('#password');
        const confirmPassword = form.querySelector('#confirm_password');
        let isValid = true;

        // First name validation
        if (!firstName.value.trim() || firstName.value.trim().length < 2) {
            this.showFieldError(firstName, 'First name must be at least 2 characters long');
            isValid = false;
        }

        // Last name validation
        if (!lastName.value.trim() || lastName.value.trim().length < 2) {
            this.showFieldError(lastName, 'Last name must be at least 2 characters long');
            isValid = false;
        }

        // Email validation
        if (!email.value.trim()) {
            this.showFieldError(email, 'Email is required');
            isValid = false;
        } else if (!this.isValidEmail(email.value)) {
            this.showFieldError(email, 'Please enter a valid email address');
            isValid = false;
        }

        // Password validation
        if (!password.value.trim()) {
            this.showFieldError(password, 'Password is required');
            isValid = false;
        } else if (password.value.length < 8) {
            this.showFieldError(password, 'Password must be at least 8 characters long');
            isValid = false;
        } else if (!this.isStrongPassword(password.value)) {
            this.showFieldError(password, 'Password must contain uppercase, lowercase, number, and special character');
            isValid = false;
        }

        // Confirm password validation
        if (password.value !== confirmPassword.value) {
            this.showFieldError(confirmPassword, 'Passwords do not match');
            isValid = false;
        }

        return isValid;
    }

    /**
     * Validate individual field
     */
    validateField(field) {
        this.clearFieldErrors(field);
        
        const fieldType = field.type;
        const fieldValue = field.value.trim();
        const fieldName = field.name;

        // Skip validation for empty non-required fields
        if (!fieldValue && !field.required) {
            return true;
        }

        switch (fieldName) {
            case 'email':
                if (!this.isValidEmail(fieldValue)) {
                    this.showFieldError(field, 'Please enter a valid email address');
                    return false;
                }
                break;
            
            case 'first_name':
            case 'last_name':
                if (fieldValue.length < 2) {
                    this.showFieldError(field, `${fieldName.replace('_', ' ')} must be at least 2 characters long`);
                    return false;
                }
                break;
                
            case 'password':
                if (fieldValue.length < 8) {
                    this.showFieldError(field, 'Password must be at least 8 characters long');
                    return false;
                } else if (!this.isStrongPassword(fieldValue)) {
                    this.showFieldError(field, 'Password must contain uppercase, lowercase, number, and special character');
                    return false;
                }
                break;
        }

        this.showFieldSuccess(field);
        return true;
    }

    /**
     * Check password strength
     */
    checkPasswordStrength(password) {
        const strengthIndicator = document.getElementById('password-strength');
        if (!strengthIndicator) return;

        if (!password) {
            strengthIndicator.style.display = 'none';
            return;
        }

        strengthIndicator.style.display = 'block';
        
        const strength = this.calculatePasswordStrength(password);
        
        strengthIndicator.className = 'password-strength';
        
        if (strength.score < 3) {
            strengthIndicator.classList.add('weak');
            strengthIndicator.textContent = `Weak: ${strength.feedback}`;
        } else if (strength.score < 5) {
            strengthIndicator.classList.add('medium');
            strengthIndicator.textContent = `Medium: ${strength.feedback}`;
        } else {
            strengthIndicator.classList.add('strong');
            strengthIndicator.textContent = 'Strong: Your password is secure';
        }
    }

    /**
     * Calculate password strength
     */
    calculatePasswordStrength(password) {
        let score = 0;
        let feedback = [];

        // Length check
        if (password.length >= 8) score++;
        else feedback.push('at least 8 characters');

        // Uppercase check
        if (/[A-Z]/.test(password)) score++;
        else feedback.push('an uppercase letter');

        // Lowercase check
        if (/[a-z]/.test(password)) score++;
        else feedback.push('a lowercase letter');

        // Number check
        if (/\d/.test(password)) score++;
        else feedback.push('a number');

        // Special character check
        if (/[@$!%*?&]/.test(password)) score++;
        else feedback.push('a special character');

        // Additional length bonus
        if (password.length >= 12) score++;

        const feedbackText = feedback.length > 0 ? 
            `Missing: ${feedback.join(', ')}` : 
            'All requirements met';

        return { score, feedback: feedbackText };
    }

    /**
     * Validate password match
     */
    validatePasswordMatch() {
        const password = document.getElementById('password');
        const confirmPassword = document.getElementById('confirm_password');
        
        if (!password || !confirmPassword) return;

        this.clearFieldErrors(confirmPassword);

        if (confirmPassword.value && password.value !== confirmPassword.value) {
            this.showFieldError(confirmPassword, 'Passwords do not match');
        } else if (confirmPassword.value) {
            this.showFieldSuccess(confirmPassword);
        }
    }

    /**
     * Toggle password visibility
     */
    togglePasswordVisibility(event) {
        event.preventDefault();
        const toggle = event.target;
        const passwordField = document.getElementById(toggle.dataset.target);
        
        if (passwordField.type === 'password') {
            passwordField.type = 'text';
            toggle.textContent = '👁️‍🗨️';
            toggle.title = 'Hide password';
        } else {
            passwordField.type = 'password';
            toggle.textContent = '👁️';
            toggle.title = 'Show password';
        }
    }

    /**
     * Show field error
     */
    showFieldError(field, message) {
        field.classList.remove('success');
        field.classList.add('error');
        
        // Remove existing error message
        const existingError = field.parentNode.querySelector('.form-error');
        if (existingError) {
            existingError.remove();
        }
        
        // Add new error message
        const errorElement = document.createElement('div');
        errorElement.className = 'form-error';
        errorElement.innerHTML = `<span>⚠️</span> ${message}`;
        field.parentNode.appendChild(errorElement);
    }

    /**
     * Show field success
     */
    showFieldSuccess(field) {
        field.classList.remove('error');
        field.classList.add('success');
        this.clearFieldErrors(field);
        
        // Add success indicator
        const existingSuccess = field.parentNode.querySelector('.form-success');
        if (!existingSuccess) {
            const successElement = document.createElement('div');
            successElement.className = 'form-success';
            successElement.innerHTML = `<span>✓</span> Valid`;
            field.parentNode.appendChild(successElement);
        }
    }

    /**
     * Clear field errors
     */
    clearFieldErrors(field) {
        field.classList.remove('error', 'success');
        
        const errorElement = field.parentNode.querySelector('.form-error');
        const successElement = field.parentNode.querySelector('.form-success');
        
        if (errorElement) errorElement.remove();
        if (successElement) successElement.remove();
    }

    /**
     * Clear all form errors
     */
    clearFormErrors(form) {
        form.querySelectorAll('.form-error, .form-success').forEach(el => el.remove());
        form.querySelectorAll('.form-input').forEach(input => {
            input.classList.remove('error', 'success');
        });
    }

    /**
     * Display field errors from server response
     */
    displayFieldErrors(errors) {
        Object.keys(errors).forEach(fieldName => {
            const field = document.querySelector(`[name="${fieldName}"]`);
            if (field) {
                this.showFieldError(field, errors[fieldName]);
            }
        });
    }

    /**
     * Show alert message
     */
    showAlert(type, message) {
        // Remove existing alerts
        document.querySelectorAll('.alert').forEach(alert => alert.remove());
        
        const alertElement = document.createElement('div');
        alertElement.className = `alert alert-${type} fade-in`;
        
        const icon = type === 'success' ? '✓' : 
                    type === 'error' ? '⚠️' : 
                    type === 'warning' ? '⚠️' : 'ℹ️';
        
        alertElement.innerHTML = `<span>${icon}</span> ${message}`;
        
        // Insert at the top of the auth card
        const authCard = document.querySelector('.auth-card');
        const firstChild = authCard.firstElementChild;
        authCard.insertBefore(alertElement, firstChild);
        
        // Auto-remove after 5 seconds for success messages
        if (type === 'success') {
            setTimeout(() => {
                if (alertElement.parentNode) {
                    alertElement.remove();
                }
            }, 5000);
        }
    }

    /**
     * Set loading state for button
     */
    setLoadingState(button, isLoading) {
        if (isLoading) {
            button.disabled = true;
            button.classList.add('btn-loading');
            button.dataset.originalText = button.textContent;
            button.textContent = 'Please wait...';
        } else {
            button.disabled = false;
            button.classList.remove('btn-loading');
            button.textContent = button.dataset.originalText || button.textContent;
        }
    }

    /**
     * Validate email format
     */
    isValidEmail(email) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(email);
    }

    /**
     * Check if password is strong
     */
    isStrongPassword(password) {
        // At least 8 characters, 1 uppercase, 1 lowercase, 1 number, 1 special character
        const strongRegex = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]/;
        return strongRegex.test(password) && password.length >= 8;
    }

    /**
     * Handle logout
     */
    async logout() {
        try {
            const response = await fetch('ajax/logout.php', {
                method: 'POST'
            });

            const result = await response.json();

            if (result.success) {
                window.location.href = 'login.php';
            } else {
                this.showAlert('error', result.message || 'Logout failed');
            }
        } catch (error) {
            console.error('Logout error:', error);
            // Force redirect even if AJAX fails
            window.location.href = 'login.php';
        }
    }

    /**
     * Check session status (for auto-logout)
     */
    async checkSession() {
        try {
            const response = await fetch('ajax/check-session.php');
            const result = await response.json();

            if (!result.valid) {
                this.showAlert('warning', 'Your session has expired. Please log in again.');
                setTimeout(() => {
                    window.location.href = 'login.php';
                }, 2000);
            }
        } catch (error) {
            console.error('Session check error:', error);
        }
    }
}

// Utility functions
const AuthUtils = {
    /**
     * Format date for display
     */
    formatDate(dateString) {
        const date = new Date(dateString);
        return date.toLocaleDateString('en-US', {
            year: 'numeric',
            month: 'long',
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
    },

    /**
     * Copy text to clipboard
     */
    async copyToClipboard(text) {
        try {
            await navigator.clipboard.writeText(text);
            return true;
        } catch (error) {
            // Fallback for older browsers
            const textArea = document.createElement('textarea');
            textArea.value = text;
            document.body.appendChild(textArea);
            textArea.select();
            const result = document.execCommand('copy');
            document.body.removeChild(textArea);
            return result;
        }
    },

    /**
     * Generate secure random password
     */
    generatePassword(length = 12) {
        const charset = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789@$!%*?&';
        let password = '';
        
        // Ensure at least one character from each required set
        password += 'ABCDEFGHIJKLMNOPQRSTUVWXYZ'[Math.floor(Math.random() * 26)]; // Uppercase
        password += 'abcdefghijklmnopqrstuvwxyz'[Math.floor(Math.random() * 26)]; // Lowercase
        password += '0123456789'[Math.floor(Math.random() * 10)]; // Number
        password += '@$!%*?&'[Math.floor(Math.random() * 7)]; // Special
        
        // Fill the rest randomly
        for (let i = password.length; i < length; i++) {
            password += charset[Math.floor(Math.random() * charset.length)];
        }
        
        // Shuffle the password
        return password.split('').sort(() => Math.random() - 0.5).join('');
    }
};

// Initialize the authentication system when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    window.authSystem = new AuthSystem();
    
    // Set up periodic session checking for authenticated pages
    if (document.body.classList.contains('authenticated')) {
        setInterval(() => {
            window.authSystem.checkSession();
        }, 300000); // Check every 5 minutes
    }
});

// Global logout function for logout buttons
window.logout = () => {
    if (window.authSystem) {
        window.authSystem.logout();
    }
};