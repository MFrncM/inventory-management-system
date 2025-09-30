/**
 * Product Management JavaScript
 * Handles all product-related actions and interactions
 */

// View Product Details - Corporate Modal
function viewProduct(productId) {
    console.log('Viewing product ID:', productId);
    
    // Show loading state
    showNotification('Loading product details...', 'info');
    
    // In a real corporate system, fetch data via AJAX
    setTimeout(() => {
        // This simulates an AJAX call - replace with real fetch
        const modal = document.getElementById('viewProductModal');
        if (modal) {
            modal.style.display = 'block';
            modal.classList.add('fade-in');
        } else {
            // Fallback if modal doesn't exist
            window.location.href = `products.php?action=view&id=${productId}`;
        }
    }, 300);
    
    // Real implementation would be:
    // fetch(`ajax/get-product.php?id=${productId}`)
    //     .then(response => response.json())
    //     .then(data => {
    //         populateViewModal(data);
    //         showModal('viewProductModal');
    //     })
    //     .catch(error => showNotification('Error loading product details', 'danger'));
}

// Edit Product - Corporate Modal System
function editProduct(productId) {
    console.log('Editing product ID:', productId);
    
    // Show loading notification
    showNotification('Loading product for editing...', 'info');
    
    // In corporate environment, this would check user permissions first
    if (!checkEditPermissions()) {
        showNotification('You do not have permission to edit products', 'warning');
        return;
    }
    
    // Load existing product data and show edit modal
    setTimeout(() => {
        const modal = document.getElementById('editProductModal');
        if (modal) {
            // Pre-populate the form with existing data
            loadProductDataIntoForm(productId);
            modal.style.display = 'block';
            modal.classList.add('fade-in');
        } else {
            // Fallback to page navigation
            window.location.href = `products.php?action=edit&id=${productId}`;
        }
    }, 200);
    
    // Real corporate implementation:
    // fetch(`ajax/get-product.php?id=${productId}`, {
    //     headers: { 'Authorization': `Bearer ${getAuthToken()}` }
    // })
    // .then(response => {
    //     if (!response.ok) throw new Error('Access denied');
    //     return response.json();
    // })
    // .then(data => {
    //     populateEditForm(data);
    //     showModal('editProductModal');
    // })
    // .catch(error => {
    //     showNotification(`Error: ${error.message}`, 'danger');
    // });
}

// Corporate Stock Movement System
function adjustStock(productId, movementType = 'IN') {
    console.log(`Initiating stock movement - Product: ${productId}, Type: ${movementType}`);
    
    // Check permissions first
    if (!checkStockPermissions(movementType)) {
        showNotification('Insufficient permissions for this stock operation', 'warning');
        return;
    }
    
    // Open professional stock movement modal
    openStockMovementModal(productId, movementType);
}

// Open Stock Movement Modal with Corporate Workflow
function openStockMovementModal(productId, movementType) {
    const modal = document.getElementById('stockMovementModal');
    if (!modal) {
        // Fallback to existing stock modal or create one
        showStockAdjustmentForm(productId, movementType);
        return;
    }
    
    // Set modal title and configuration based on movement type
    const modalTitle = document.getElementById('stockModalTitle');
    const submitBtn = document.getElementById('stockSubmitBtn');
    const quantityLabel = document.getElementById('quantityLabel');
    
    let title, buttonText, buttonClass, icon;
    
    switch(movementType) {
        case 'IN':
            title = 'Stock Inbound Transaction';
            buttonText = 'Process Inbound';
            buttonClass = 'btn-success';
            icon = 'fa-plus';
            break;
        case 'OUT':
            title = 'Stock Outbound Transaction';
            buttonText = 'Process Outbound';
            buttonClass = 'btn-warning';
            icon = 'fa-minus';
            break;
        case 'ADJUSTMENT':
            title = 'Inventory Adjustment';
            buttonText = 'Apply Adjustment';
            buttonClass = 'btn-secondary';
            icon = 'fa-cogs';
            break;
    }
    
    // Update modal elements
    if (modalTitle) modalTitle.innerHTML = `<i class="fas ${icon} me-2"></i>${title}`;
    if (submitBtn) {
        submitBtn.textContent = buttonText;
        submitBtn.className = `btn ${buttonClass}`;
    }
    
    // Load product information
    loadProductInfoForStock(productId);
    
    // Show modal with professional styling
    modal.style.display = 'block';
    modal.classList.add('fade-in');
    
    // Focus on quantity input
    const quantityInput = document.getElementById('stock_quantity');
    if (quantityInput) {
        setTimeout(() => quantityInput.focus(), 300);
    }
}

// Duplicate Product
function duplicateProduct(productId) {
    console.log('Duplicating product ID:', productId);
    
    const confirmDuplicate = confirm('Are you sure you want to duplicate this product?\n\nThis will create a new product with the same details but a different SKU.');
    
    if (confirmDuplicate) {
        // In a real system, make an AJAX call to duplicate the product
        alert(`Product ${productId} has been duplicated!\n\n(In a real system, this would create a copy via AJAX and refresh the table)`);
        
        // Example AJAX call:
        // fetch('ajax/duplicate-product.php', {
        //     method: 'POST',
        //     headers: { 'Content-Type': 'application/json' },
        //     body: JSON.stringify({ productId })
        // }).then(() => location.reload());
    }
}

// Corporate Product Deactivation System (Admin Only)
function deleteProduct(productId) {
    console.log('Initiating product deactivation for ID:', productId);
    
    // Check administrative privileges
    if (!checkAdminPermissions()) {
        showNotification('Access Denied: Administrator privileges required', 'danger');
        return;
    }
    
    // Corporate policy: Don't actually delete, deactivate instead
    showProductDeactivationModal(productId);
}

// Show Professional Deactivation Modal
function showProductDeactivationModal(productId) {
    // Create or show deactivation modal
    let modal = document.getElementById('productDeactivationModal');
    
    if (!modal) {
        // Create modal dynamically for corporate workflow
        modal = createDeactivationModal();
        document.body.appendChild(modal);
    }
    
    // Load product information for review
    loadProductForDeactivation(productId);
    
    // Show modal
    modal.style.display = 'block';
    modal.classList.add('fade-in');
    
    // Focus on reason field
    const reasonField = document.getElementById('deactivation_reason');
    if (reasonField) {
        setTimeout(() => reasonField.focus(), 300);
    }
}

// Process Corporate Deactivation
function processProductDeactivation(productId, reason, requiresApproval = true) {
    if (!reason || reason.trim().length < 10) {
        showNotification('Please provide a detailed reason (minimum 10 characters)', 'warning');
        return false;
    }
    
    const deactivationData = {
        productId: productId,
        reason: reason.trim(),
        requestedBy: getCurrentUser(),
        timestamp: new Date().toISOString(),
        requiresApproval: requiresApproval,
        action: 'deactivate' // Corporate policy: deactivate, don't delete
    };
    
    // Show processing state
    showNotification('Processing deactivation request...', 'info');
    
    // In corporate environment, this would go through approval workflow
    setTimeout(() => {
        if (requiresApproval) {
            showNotification('Deactivation request submitted for approval', 'success');
        } else {
            showNotification('Product successfully deactivated', 'success');
            // Update UI to show deactivated state
            updateProductRowState(productId, 'deactivated');
        }
        closeModal('productDeactivationModal');
    }, 1500);
    
    // Real corporate implementation:
    // return fetch('ajax/deactivate-product.php', {
    //     method: 'POST',
    //     headers: {
    //         'Content-Type': 'application/json',
    //         'Authorization': `Bearer ${getAuthToken()}`,
    //         'X-CSRF-Token': getCSRFToken()
    //     },
    //     body: JSON.stringify(deactivationData)
    // })
    // .then(response => {
    //     if (!response.ok) throw new Error('Deactivation failed');
    //     return response.json();
    // })
    // .then(result => {
    //     if (result.requiresApproval) {
    //         showNotification('Request submitted for approval', 'info');
    //     } else {
    //         showNotification('Product deactivated successfully', 'success');
    //         updateUIAfterDeactivation(productId);
    //     }
    // })
    // .catch(error => {
    //     showNotification(`Error: ${error.message}`, 'danger');
    // });
}

// Show Add Product Modal
function showAddProductModal() {
    const modal = document.getElementById('addProductModal');
    if (modal) {
        modal.style.display = 'block';
        modal.classList.add('fade-in');
    }
}

// Close Modal
function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.style.display = 'none';
        modal.classList.remove('fade-in');
    }
}

// Initialize product management features
document.addEventListener('DOMContentLoaded', function() {
    console.log('Product management JavaScript loaded');
    
    // Add click handlers for modal backgrounds
    const modals = document.querySelectorAll('.modal');
    modals.forEach(modal => {
        modal.addEventListener('click', function(e) {
            if (e.target === modal) {
                closeModal(modal.id);
            }
        });
    });
    
    // Add ESC key handler for modals
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            const openModals = document.querySelectorAll('.modal[style*="block"]');
            openModals.forEach(modal => {
                closeModal(modal.id);
            });
        }
    });
    
    // Add hover effects to action buttons
    const actionButtons = document.querySelectorAll('.action-buttons .btn');
    actionButtons.forEach(button => {
        button.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-2px)';
        });
        
        button.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
        });
    });
});

// Utility function to format currency
function formatCurrency(amount) {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD'
    }).format(amount);
}

// Corporate Utility Functions

// Permission Check Functions
function checkEditPermissions() {
    // In corporate environment, check user roles and permissions
    const userRole = getCurrentUserRole();
    const allowedRoles = ['admin', 'inventory_manager', 'product_editor'];
    return allowedRoles.includes(userRole);
}

function checkStockPermissions(movementType) {
    const userRole = getCurrentUserRole();
    
    switch(movementType) {
        case 'IN':
            return ['admin', 'inventory_manager', 'stock_clerk', 'receiving'].includes(userRole);
        case 'OUT':
            return ['admin', 'inventory_manager', 'stock_clerk', 'fulfillment'].includes(userRole);
        case 'ADJUSTMENT':
            return ['admin', 'inventory_manager'].includes(userRole);
        default:
            return false;
    }
}

function checkAdminPermissions() {
    const userRole = getCurrentUserRole();
    return userRole === 'admin' || userRole === 'super_admin';
}

function getCurrentUserRole() {
    // In real implementation, this would come from server session
    return document.body.dataset.userRole || 'user';
}

function getCurrentUser() {
    // Get current user info from session/DOM
    return document.body.dataset.currentUser || 'system';
}

function getAuthToken() {
    // Get authentication token for API calls
    return localStorage.getItem('auth_token') || sessionStorage.getItem('auth_token');
}

function getCSRFToken() {
    // Get CSRF token for secure requests
    const token = document.querySelector('meta[name="csrf-token"]');
    return token ? token.getAttribute('content') : '';
}

// Corporate Modal Management
function showModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.style.display = 'block';
        modal.classList.add('fade-in');
        document.body.classList.add('modal-open');
    }
}

function hideModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.style.display = 'none';
        modal.classList.remove('fade-in');
        document.body.classList.remove('modal-open');
    }
}

// Corporate Data Loading Functions
function loadProductDataIntoForm(productId) {
    // This would load product data via AJAX in real implementation
    showNotification('Loading product data...', 'info');
    
    // Simulate API call
    setTimeout(() => {
        showNotification('Product data loaded', 'success');
    }, 800);
}

function loadProductInfoForStock(productId) {
    // Load product info for stock movement modal
    const productInfo = document.getElementById('stockProductInfo');
    if (productInfo) {
        productInfo.innerHTML = `
            <div class="product-summary">
                <h6>Product Information</h6>
                <p><strong>ID:</strong> ${productId}</p>
                <p><strong>Loading details...</strong></p>
            </div>
        `;
    }
}

function loadProductForDeactivation(productId) {
    // Load product details for deactivation review
    const productReview = document.getElementById('deactivationProductReview');
    if (productReview) {
        productReview.innerHTML = `
            <div class="alert alert-warning">
                <h6>Product to be Deactivated</h6>
                <p><strong>Product ID:</strong> ${productId}</p>
                <p class="mb-0">Loading product details...</p>
            </div>
        `;
    }
}

// Corporate UI Update Functions
function updateProductRowState(productId, state) {
    const row = document.querySelector(`tr[data-product-id="${productId}"]`);
    if (row) {
        row.classList.add('table-warning');
        row.style.opacity = '0.7';
        
        const statusCell = row.querySelector('.badge');
        if (statusCell) {
            statusCell.className = 'badge bg-secondary';
            statusCell.textContent = 'Deactivated';
        }
    }
}

// Enhanced Notification System for Corporate Use
function showNotification(message, type = 'info', persistent = false) {
    const notification = document.createElement('div');
    const typeMap = {
        'info': 'alert-info',
        'success': 'alert-success', 
        'warning': 'alert-warning',
        'danger': 'alert-danger'
    };
    
    notification.className = `alert ${typeMap[type]} alert-dismissible fade show position-fixed`;
    notification.style.cssText = `
        top: 20px; 
        right: 20px; 
        z-index: 9999; 
        min-width: 350px;
        max-width: 500px;
        box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        border: none;
        border-radius: 8px;
    `;
    
    const icon = {
        'info': 'fa-info-circle',
        'success': 'fa-check-circle',
        'warning': 'fa-exclamation-triangle', 
        'danger': 'fa-times-circle'
    }[type];
    
    notification.innerHTML = `
        <i class="fas ${icon} me-2"></i>
        <strong>System:</strong> ${message}
        <button type="button" class="btn-close" onclick="this.parentElement.remove()"></button>
    `;
    
    document.body.appendChild(notification);
    
    // Auto-remove unless persistent
    if (!persistent) {
        setTimeout(() => {
            if (notification.parentElement) {
                notification.classList.add('fade-out');
                setTimeout(() => notification.remove(), 300);
            }
        }, type === 'danger' ? 8000 : 5000);
    }
}
