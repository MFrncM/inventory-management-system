<?php
/**
 * Inventory Dashboard
 * Professional inventory management system
 * 
 * @author Inventory System
 * @version 1.0.0
 */

require_once 'config/config.php';
require_once 'classes/User.php';

// Initialize User class
$user = new User($pdo);

// Check if user is logged in
if (!$user->isLoggedIn()) {
    header('Location: login.php');
    exit;
}

// Get current user data
$currentUser = $user->getCurrentUser();
if (!$currentUser) {
    $user->logout();
    header('Location: login.php');
    exit;
}

$displayName = $currentUser['first_name'] . ' ' . $currentUser['last_name'];

// Get inventory statistics
try {
    // Total products
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM products WHERE is_active = 1");
    $totalProducts = $stmt->fetch()['count'];
    
    // Total categories
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM categories WHERE is_active = 1");
    $totalCategories = $stmt->fetch()['count'];
    
    // Total suppliers
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM suppliers WHERE is_active = 1");
    $totalSuppliers = $stmt->fetch()['count'];
    
    // Low stock items
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM products WHERE current_stock <= min_stock_level AND is_active = 1");
    $lowStockItems = $stmt->fetch()['count'];
    
    // Total stock value
    $stmt = $pdo->query("SELECT SUM(current_stock * cost_price) as total FROM products WHERE is_active = 1");
    $totalStockValue = $stmt->fetch()['total'] ?? 0;
    
    // Recent stock movements (last 7 days)
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM stock_movements WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
    $recentMovements = $stmt->fetch()['count'];
    
    // Get recent products
    $stmt = $pdo->prepare("
        SELECT p.*, c.name as category_name, s.name as supplier_name 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        LEFT JOIN suppliers s ON p.supplier_id = s.id 
        WHERE p.is_active = 1 
        ORDER BY p.created_at DESC 
        LIMIT 5
    ");
    $stmt->execute();
    $recentProducts = $stmt->fetchAll();
    
    // Get low stock products
    $stmt = $pdo->prepare("
        SELECT p.*, c.name as category_name, s.name as supplier_name 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        LEFT JOIN suppliers s ON p.supplier_id = s.id 
        WHERE p.current_stock <= p.min_stock_level AND p.is_active = 1 
        ORDER BY (p.min_stock_level - p.current_stock) DESC 
        LIMIT 5
    ");
    $stmt->execute();
    $lowStockProducts = $stmt->fetchAll();
    
    // Get recent stock movements
    $stmt = $pdo->prepare("
        SELECT sm.*, p.name as product_name, p.sku, u.first_name, u.last_name 
        FROM stock_movements sm 
        LEFT JOIN products p ON sm.product_id = p.id 
        LEFT JOIN users u ON sm.created_by = u.id 
        ORDER BY sm.created_at DESC 
        LIMIT 10
    ");
    $stmt->execute();
    $recentStockMovements = $stmt->fetchAll();
    
} catch (PDOException $e) {
    error_log("Dashboard query error: " . $e->getMessage());
    // Set default values on error
    $totalProducts = 0;
    $totalCategories = 0;
    $totalSuppliers = 0;
    $lowStockItems = 0;
    $totalStockValue = 0;
    $recentMovements = 0;
    $recentProducts = [];
    $lowStockProducts = [];
    $recentStockMovements = [];
}

// Helper function to format currency
function formatCurrency($amount) {
    return '$' . number_format($amount, 2);
}

// Helper function to get stock status
function getStockStatus($current, $min) {
    if ($current <= 0) return ['status' => 'out-of-stock', 'label' => 'Out of Stock', 'class' => 'badge-danger'];
    if ($current <= $min) return ['status' => 'low-stock', 'label' => 'Low Stock', 'class' => 'badge-warning'];
    return ['status' => 'in-stock', 'label' => 'In Stock', 'class' => 'badge-success'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory Dashboard - <?php echo APP_NAME; ?></title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Stylesheets -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="assets/css/inventory-professional.css" rel="stylesheet">
    <link href="assets/css/datatables-custom.css" rel="stylesheet">
</head>
<body class="inventory-dashboard">
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg inventory-nav">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">
                <i class="fas fa-boxes me-2"></i>Inventory System
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="dashboard.php">
                            <i class="fas fa-tachometer-alt me-1"></i>Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="products.php">
                            <i class="fas fa-box me-1"></i>Products
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="categories.php">
                            <i class="fas fa-tags me-1"></i>Categories
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="suppliers.php">
                            <i class="fas fa-truck me-1"></i>Suppliers
                        </a>
                    </li>
                    <?php if ($user->isAdmin()): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="adminDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-cog me-1"></i>Admin
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="admin-users.php">
                                <i class="fas fa-users me-2"></i>User Management
                            </a></li>
                            <li><a class="dropdown-item" href="admin-settings.php">
                                <i class="fas fa-cogs me-2"></i>System Settings
                            </a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="reports.php">
                                <i class="fas fa-chart-bar me-2"></i>Reports
                            </a></li>
                        </ul>
                    </li>
                    <?php endif; ?>
                </ul>
                
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" role="button" data-bs-toggle="dropdown">
                            <div class="user-avatar me-2" style="width: 32px; height: 32px; background: rgba(255,255,255,0.2); border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                <i class="fas fa-user" style="font-size: 14px;"></i>
                            </div>
                            <span><?php echo htmlspecialchars($displayName); ?></span>
                            <?php if ($user->isAdmin()): ?>
                            <span class="badge bg-warning text-dark ms-2">ADMIN</span>
                            <?php endif; ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li class="dropdown-header">
                                <div class="fw-bold"><?php echo htmlspecialchars($displayName); ?></div>
                                <small class="text-muted"><?php echo htmlspecialchars($currentUser['email']); ?></small>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="edit-profile.php"><i class="fas fa-user-edit me-2"></i>Edit Profile</a></li>
                            <li><a class="dropdown-item" href="change-password.php"><i class="fas fa-key me-2"></i>Change Password</a></li>
                            <li><a class="dropdown-item" href="account-activity.php"><i class="fas fa-history me-2"></i>Account Activity</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Dashboard Header -->
    <div class="dashboard-header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1 class="dashboard-title fade-in">Welcome back, <?php echo htmlspecialchars($currentUser['first_name']); ?>!</h1>
                    <p class="dashboard-subtitle">Here's an overview of your inventory system</p>
                </div>
                <div class="col-md-4 text-md-end">
                    <div class="quick-actions-grid">
                        <a href="products.php?action=add" class="btn btn-primary btn-lg">
                            <i class="fas fa-plus me-2"></i>Add Product
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Dashboard Content -->
    <div class="container">
        <!-- Statistics Cards -->
        <div class="stats-grid fade-in">
            <div class="stat-card">
                <div class="stat-card-header">
                    <div class="stat-icon primary">
                        <i class="fas fa-box"></i>
                    </div>
                </div>
                <div class="stat-value"><?php echo number_format($totalProducts); ?></div>
                <div class="stat-label">Total Products</div>
                <div class="stat-change positive">
                    <i class="fas fa-arrow-up"></i> Active inventory items
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-card-header">
                    <div class="stat-icon success">
                        <i class="fas fa-dollar-sign"></i>
                    </div>
                </div>
                <div class="stat-value"><?php echo formatCurrency($totalStockValue); ?></div>
                <div class="stat-label">Total Stock Value</div>
                <div class="stat-change positive">
                    <i class="fas fa-chart-up"></i> Current inventory worth
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-card-header">
                    <div class="stat-icon <?php echo $lowStockItems > 0 ? 'warning' : 'success'; ?>">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                </div>
                <div class="stat-value"><?php echo number_format($lowStockItems); ?></div>
                <div class="stat-label">Low Stock Alerts</div>
                <div class="stat-change <?php echo $lowStockItems > 0 ? 'negative' : 'positive'; ?>">
                    <i class="fas fa-<?php echo $lowStockItems > 0 ? 'exclamation' : 'check'; ?>"></i> 
                    <?php echo $lowStockItems > 0 ? 'Requires attention' : 'All good'; ?>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-card-header">
                    <div class="stat-icon primary">
                        <i class="fas fa-exchange-alt"></i>
                    </div>
                </div>
                <div class="stat-value"><?php echo number_format($recentMovements); ?></div>
                <div class="stat-label">Recent Movements</div>
                <div class="stat-change positive">
                    <i class="fas fa-calendar"></i> Last 7 days
                </div>
            </div>
        </div>

        <!-- Low Stock Alerts -->
        <?php if (!empty($lowStockProducts)): ?>
        <div class="data-table-container slide-up">
            <div class="table-header">
                <h2 class="table-title">
                    <i class="fas fa-exclamation-triangle text-warning me-2"></i>Low Stock Alerts
                </h2>
                <a href="products.php?filter=low_stock" class="btn btn-outline-primary btn-sm">View All</a>
            </div>
            <div class="table-responsive">
                <table id="lowStockTable" class="inventory-table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>SKU</th>
                            <th>Category</th>
                            <th>Current Stock</th>
                            <th>Min Level</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($lowStockProducts as $product): ?>
                        <?php $status = getStockStatus($product['current_stock'], $product['min_stock_level']); ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($product['name']); ?></strong><br>
                                <small class="text-muted"><?php echo htmlspecialchars($product['supplier_name'] ?? 'No supplier'); ?></small>
                            </td>
                            <td><code><?php echo htmlspecialchars($product['sku']); ?></code></td>
                            <td><?php echo htmlspecialchars($product['category_name'] ?? 'Uncategorized'); ?></td>
                            <td>
                                <span class="stock-status">
                                    <span class="stock-indicator <?php echo $status['status']; ?>"></span>
                                    <?php echo number_format($product['current_stock']); ?> <?php echo htmlspecialchars($product['unit']); ?>
                                </span>
                            </td>
                            <td><?php echo number_format($product['min_stock_level']); ?> <?php echo htmlspecialchars($product['unit']); ?></td>
                            <td><span class="badge <?php echo $status['class']; ?>"><?php echo $status['label']; ?></span></td>
                            <td>
                                <div class="action-buttons">
                                    <button class="btn btn-sm btn-info" onclick="viewProduct(<?php echo $product['id']; ?>)" title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button class="btn btn-sm btn-primary" onclick="editProduct(<?php echo $product['id']; ?>)" title="Edit Product">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn btn-sm btn-success" onclick="adjustStock(<?php echo $product['id']; ?>)" title="Stock In">
                                        <i class="fas fa-plus"></i>
                                    </button>
                                    <button class="btn btn-sm btn-warning" onclick="adjustStock(<?php echo $product['id']; ?>, 'OUT')" title="Stock Out">
                                        <i class="fas fa-minus"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

        <!-- Recent Products -->
        <div class="data-table-container slide-up">
            <div class="table-header">
                <h2 class="table-title">
                    <i class="fas fa-box text-primary me-2"></i>Recent Products
                </h2>
                <a href="products.php" class="btn btn-outline-primary btn-sm">View All Products</a>
            </div>
            <div class="table-responsive">
                <table id="recentProductsTable" class="inventory-table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>SKU</th>
                            <th>Category</th>
                            <th>Stock</th>
                            <th>Cost Price</th>
                            <th>Selling Price</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recentProducts)): ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">
                                <i class="fas fa-box-open fa-2x mb-3"></i><br>
                                No products found. <a href="products.php?action=add">Add your first product</a>
                            </td>
                        </tr>
                        <?php else: ?>
                        <?php foreach ($recentProducts as $product): ?>
                        <?php $status = getStockStatus($product['current_stock'], $product['min_stock_level']); ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($product['name']); ?></strong><br>
                                <small class="text-muted"><?php echo htmlspecialchars($product['supplier_name'] ?? 'No supplier'); ?></small>
                            </td>
                            <td><code><?php echo htmlspecialchars($product['sku']); ?></code></td>
                            <td><?php echo htmlspecialchars($product['category_name'] ?? 'Uncategorized'); ?></td>
                            <td>
                                <span class="stock-status">
                                    <span class="stock-indicator <?php echo $status['status']; ?>"></span>
                                    <?php echo number_format($product['current_stock']); ?> <?php echo htmlspecialchars($product['unit']); ?>
                                </span>
                            </td>
                            <td><?php echo formatCurrency($product['cost_price']); ?></td>
                            <td><?php echo formatCurrency($product['selling_price']); ?></td>
                            <td><span class="badge <?php echo $status['class']; ?>"><?php echo $status['label']; ?></span></td>
                            <td>
                                <div class="action-buttons">
                                    <button class="btn btn-sm btn-info" onclick="viewProduct(<?php echo $product['id']; ?>)" title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button class="btn btn-sm btn-primary" onclick="editProduct(<?php echo $product['id']; ?>)" title="Edit Product">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn btn-sm btn-success" onclick="adjustStock(<?php echo $product['id']; ?>)" title="Stock In">
                                        <i class="fas fa-plus"></i>
                                    </button>
                                    <button class="btn btn-sm btn-warning" onclick="adjustStock(<?php echo $product['id']; ?>, 'OUT')" title="Stock Out">
                                        <i class="fas fa-minus"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Recent Stock Movements -->
        <div class="data-table-container slide-up">
            <div class="table-header">
                <h2 class="table-title">
                    <i class="fas fa-exchange-alt text-info me-2"></i>Recent Stock Movements
                </h2>
                <a href="stock_movements.php" class="btn btn-outline-primary btn-sm">View All</a>
            </div>
            <div class="table-responsive">
                <table id="stockMovementsTable" class="inventory-table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Type</th>
                            <th>Quantity</th>
                            <th>Reference</th>
                            <th>By</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recentStockMovements)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                <i class="fas fa-exchange-alt fa-2x mb-3"></i><br>
                                No stock movements recorded yet
                            </td>
                        </tr>
                        <?php else: ?>
                        <?php foreach ($recentStockMovements as $movement): ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($movement['product_name']); ?></strong><br>
                                <small class="text-muted"><?php echo htmlspecialchars($movement['sku']); ?></small>
                            </td>
                            <td>
                                <?php 
                                $typeClass = $movement['movement_type'] === 'IN' ? 'success' : ($movement['movement_type'] === 'OUT' ? 'danger' : 'warning');
                                $typeIcon = $movement['movement_type'] === 'IN' ? 'arrow-up' : ($movement['movement_type'] === 'OUT' ? 'arrow-down' : 'edit');
                                ?>
                                <span class="badge badge-<?php echo $typeClass; ?>">
                                    <i class="fas fa-<?php echo $typeIcon; ?> me-1"></i><?php echo $movement['movement_type']; ?>
                                </span>
                            </td>
                            <td><?php echo number_format($movement['quantity']); ?></td>
                            <td><?php echo htmlspecialchars($movement['reference_number'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars(($movement['first_name'] ?? '') . ' ' . ($movement['last_name'] ?? '') ?: 'System'); ?></td>
                            <td><?php echo date('M j, Y g:i A', strtotime($movement['created_at'])); ?></td>
                            <td>
                                <div class="action-buttons">
                                    <button class="btn btn-sm btn-outline-secondary stock-movement-view" data-id="<?php echo $movement['id'] ?? 0; ?>" title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-primary stock-movement-note" data-id="<?php echo $movement['id'] ?? 0; ?>" title="Add Note">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>
    <script src="assets/js/notifications.js"></script>
    <script src="assets/js/products.js"></script>
    
    <script>
        // Auto-refresh dashboard data every 5 minutes
        setInterval(function() {
            // You can add AJAX calls here to refresh statistics
            console.log('Dashboard data refresh would go here');
        }, 300000);
        
        // Initialize tooltips
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
        
        // Initialize DataTables
        $(document).ready(function() {
            // Configuration for DataTables
            var dataTableConfig = {
                responsive: true,
                pageLength: 10,
                lengthMenu: [[5, 10, 25, 50], [5, 10, 25, 50]],
                order: [],
                language: {
                    search: "Search:",
                    lengthMenu: "Show _MENU_ entries",
                    info: "Showing _START_ to _END_ of _TOTAL_ entries",
                    paginate: {
                        first: "First",
                        last: "Last",
                        next: "Next",
                        previous: "Previous"
                    }
                },
                dom: '<"row"<"col-sm-6"l><"col-sm-6"f>><"row"<"col-sm-12"t>><"row"<"col-sm-5"i><"col-sm-7"p>>'
            };
            
            // Initialize tables if they exist
            if ($('#lowStockTable').length) {
                $('#lowStockTable').DataTable({
                    ...dataTableConfig,
                    columnDefs: [
                        { targets: [6], orderable: false } // Actions column
                    ]
                });
            }
            
            if ($('#recentProductsTable').length) {
                $('#recentProductsTable').DataTable({
                    ...dataTableConfig,
                    columnDefs: [
                        { targets: [7], orderable: false } // Actions column
                    ]
                });
            }
            
            if ($('#stockMovementsTable').length) {
                $('#stockMovementsTable').DataTable({
                    ...dataTableConfig,
                    order: [[5, 'desc']], // Order by Date desc
                    columnDefs: [
                        { targets: [6], orderable: false } // Actions column
                    ]
                });
            }
        });
        
        // Setup "not available yet" notifications for various elements
        // Navigation links that don't have pages yet
        makeNavNotReady('a[href="categories.php"]', 'Categories');
        makeNavNotReady('a[href="suppliers.php"]', 'Suppliers');
        makeNavNotReady('a[href="reports.php"]', 'Reports');
        makeNavNotReady('a[href="stock_movements.php"]', 'Stock Movements');
        
        // Stock management buttons (these would normally open modals)
        makeButtonNotReady('a[href^="stock.php"]', 'Stock Management');
        
        // Stock movement action buttons
        makeButtonNotReady('.stock-movement-view', 'Stock Movement Details');
        makeButtonNotReady('.stock-movement-note', 'Movement Notes');
        makeButtonNotReady('.stock-movement-reverse', 'Movement Reversal');
        
        // Add some demo notifications for development
        setTimeout(() => {
            // Only show this demo on first load
            if (!sessionStorage.getItem('notificationDemo')) {
                notify.success('Notification system is active! 🎉');
                sessionStorage.setItem('notificationDemo', 'shown');
            }
        }, 1000);
    </script>
</body>
</html>
