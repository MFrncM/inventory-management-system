/**
 * Notification System for Corporate Inventory System
 * Provides toast notifications and alerts for various system messages
 */

class NotificationSystem {
    constructor() {
        this.createToastContainer();
    }

    // Create toast container if it doesn't exist
    createToastContainer() {
        if (!document.getElementById('toast-container')) {
            const container = document.createElement('div');
            container.id = 'toast-container';
            container.className = 'toast-container position-fixed top-0 end-0 p-3';
            container.style.zIndex = '9999';
            document.body.appendChild(container);
        }
    }

    // Show a toast notification
    showToast(message, type = 'info', duration = 4000) {
        const toastId = 'toast-' + Date.now();
        const iconMap = {
            'success': 'fa-check-circle',
            'error': 'fa-exclamation-circle',
            'warning': 'fa-exclamation-triangle',
            'info': 'fa-info-circle'
        };

        const colorMap = {
            'success': 'text-bg-success',
            'error': 'text-bg-danger',
            'warning': 'text-bg-warning',
            'info': 'text-bg-primary'
        };

        const toast = document.createElement('div');
        toast.id = toastId;
        toast.className = `toast align-items-center ${colorMap[type]} border-0`;
        toast.setAttribute('role', 'alert');
        toast.innerHTML = `
            <div class="d-flex">
                <div class="toast-body">
                    <i class="fas ${iconMap[type]} me-2"></i>
                    ${message}
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>
        `;

        document.getElementById('toast-container').appendChild(toast);
        
        const bsToast = new bootstrap.Toast(toast, {
            autohide: duration > 0,
            delay: duration
        });
        
        bsToast.show();

        // Remove toast element after it's hidden
        toast.addEventListener('hidden.bs.toast', () => {
            toast.remove();
        });

        return bsToast;
    }

    // Show success notification
    success(message, duration = 4000) {
        return this.showToast(message, 'success', duration);
    }

    // Show error notification
    error(message, duration = 5000) {
        return this.showToast(message, 'error', duration);
    }

    // Show warning notification
    warning(message, duration = 4500) {
        return this.showToast(message, 'warning', duration);
    }

    // Show info notification
    info(message, duration = 4000) {
        return this.showToast(message, 'info', duration);
    }

    // Show "not available yet" message
    notAvailable(featureName = 'This feature') {
        const messages = [
            `${featureName} is not available yet. We're working on it!`,
            `${featureName} is coming soon. Stay tuned!`,
            `${featureName} is under development. Check back later!`,
            `${featureName} will be available in a future update.`,
            `We're still building ${featureName}. Thanks for your patience!`
        ];
        
        const randomMessage = messages[Math.floor(Math.random() * messages.length)];
        return this.info(randomMessage, 3500);
    }

    // Show confirmation dialog with custom styling
    confirm(message, title = 'Confirmation', onConfirm = null, onCancel = null) {
        return new Promise((resolve) => {
            // Create modal backdrop
            const backdrop = document.createElement('div');
            backdrop.className = 'modal-backdrop fade show';
            backdrop.style.zIndex = '1050';
            
            // Create modal
            const modal = document.createElement('div');
            modal.className = 'modal fade show';
            modal.style.display = 'block';
            modal.style.zIndex = '1055';
            modal.innerHTML = `
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">
                                <i class="fas fa-question-circle text-primary me-2"></i>
                                ${title}
                            </h5>
                        </div>
                        <div class="modal-body">
                            <p class="mb-0">${message}</p>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-action="cancel">
                                <i class="fas fa-times me-1"></i>Cancel
                            </button>
                            <button type="button" class="btn btn-primary" data-action="confirm">
                                <i class="fas fa-check me-1"></i>Confirm
                            </button>
                        </div>
                    </div>
                </div>
            `;

            document.body.appendChild(backdrop);
            document.body.appendChild(modal);

            // Handle button clicks
            modal.addEventListener('click', (e) => {
                if (e.target.hasAttribute('data-action')) {
                    const action = e.target.getAttribute('data-action');
                    const result = action === 'confirm';
                    
                    // Execute callbacks
                    if (result && onConfirm) onConfirm();
                    if (!result && onCancel) onCancel();
                    
                    // Clean up
                    backdrop.remove();
                    modal.remove();
                    
                    resolve(result);
                }
            });

            // Handle backdrop click
            backdrop.addEventListener('click', () => {
                if (onCancel) onCancel();
                backdrop.remove();
                modal.remove();
                resolve(false);
            });
        });
    }
}

// Create global notification instance
window.notify = new NotificationSystem();

// Convenience functions for common "not available" scenarios
window.featureNotReady = (featureName) => {
    notify.notAvailable(featureName);
};

window.pageNotReady = (pageName) => {
    notify.notAvailable(`The ${pageName} page`);
};

window.actionNotReady = (actionName) => {
    notify.notAvailable(`${actionName} functionality`);
};

// Function to disable buttons and add not ready functionality
window.makeButtonNotReady = (buttonSelector, featureName) => {
    const buttons = document.querySelectorAll(buttonSelector);
    buttons.forEach(button => {
        // Store original onclick if it exists
        const originalOnClick = button.onclick;
        
        // Replace with not ready function
        button.onclick = function(e) {
            e.preventDefault();
            e.stopPropagation();
            featureNotReady(featureName || 'This feature');
            return false;
        };
        
        // Add visual indicator
        button.classList.add('btn-not-ready');
        button.style.opacity = '0.7';
        button.title = `${featureName || 'This feature'} is not available yet`;
    });
};

// Function to disable navigation links
window.makeNavNotReady = (linkSelector, pageName) => {
    const links = document.querySelectorAll(linkSelector);
    links.forEach(link => {
        const originalHref = link.href;
        link.href = '#';
        link.onclick = function(e) {
            e.preventDefault();
            pageNotReady(pageName || 'This page');
            return false;
        };
        
        // Add visual indicator
        link.style.opacity = '0.7';
        link.title = `${pageName || 'This page'} is not available yet`;
    });
};

// Auto-initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    // Add some default styles for not-ready elements
    const style = document.createElement('style');
    style.textContent = `
        .btn-not-ready::after {
            content: " 🚧";
            font-size: 0.8em;
            opacity: 0.6;
        }
        
        .nav-not-ready {
            opacity: 0.7 !important;
            cursor: not-allowed !important;
        }
        
        .nav-not-ready::after {
            content: " (Soon)";
            font-size: 0.7em;
            opacity: 0.6;
            font-weight: normal;
        }
    `;
    document.head.appendChild(style);
});