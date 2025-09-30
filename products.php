<?php
/**
 * Products Management Page
 * Inventory System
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

$message = '';
$messageType = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    // CSRF protection
    if (!$user->verifyCSRFToken($_POST['_token'] ?? '')) {
        $message = 'Invalid security token';
        $messageType = 'danger';
    } else {
        switch ($action) {
            case 'add_product':
                try {
                    $sql = "INSERT INTO products (name, sku, description, category_id, supplier_id, cost_price, selling_price, min_stock_level, current_stock, unit, created_by, created_at) 
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([
                        $_POST['name'],
                        $_POST['sku'],
                        $_POST['description'],
                        $_POST['category_id'] ?: null,
                        $_POST['supplier_id'] ?: null,
                        $_POST['cost_price'],
                        $_POST['selling_price'],
                        $_POST['min_stock_level'],
                        $_POST['current_stock'],
                        $_POST['unit'],
                        $currentUser['id']
                    ]);
                    $message = 'Product added successfully';
                    $messageType = 'success';
                } catch (PDOException $e) {
                    $message = 'Error adding product: ' . $e->getMessage();
                    $messageType = 'danger';
                }
                break;
                
            case 'edit_product':
                try {
                    $sql = "UPDATE products SET name = ?, sku = ?, description = ?, category_id = ?, supplier_id = ?, cost_price = ?, selling_price = ?, min_stock_level = ?, current_stock = ?, unit = ?, updated_at = NOW() WHERE id = ?";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([
                        $_POST['name'],
                        $_POST['sku'],
                        $_POST['description'],
                        $_POST['category_id'] ?: null,
                        $_POST['supplier_id'] ?: null,
                        $_POST['cost_price'],
                        $_POST['selling_price'],
                        $_POST['min_stock_level'],
                        $_POST['current_stock'],
                        $_POST['unit'],
                        $_POST['product_id']
                    ]);
                    $message = 'Product updated successfully';
                    $messageType = 'success';
                } catch (PDOException $e) {
                    $message = 'Error updating product: ' . $e->getMessage();
                    $messageType = 'danger';
                }
                break;
                
            case 'delete_product':
                try {
                    $sql = "UPDATE products SET is_active = 0 WHERE id = ?";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([$_POST['product_id']]);
                    $message = 'Product deleted successfully';
                    $messageType = 'success';
                } catch (PDOException $e) {
                    $message = 'Error deleting product: ' . $e->getMessage();
                    $messageType = 'danger';
                }
                break;
                
            case 'stock_adjustment':
                try {
                    // Add stock movement record
                    $sql = "INSERT INTO stock_movements (product_id, movement_type, quantity, reference_number, notes, created_by, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([
                        $_POST['product_id'],
                        $_POST['movement_type'],
                        $_POST['quantity'],
                        $_POST['reference_number'] ?: null,
                        $_POST['notes'] ?: null,
                        $currentUser['id']
                    ]);
                    
                    // Update product stock
                    $multiplier = $_POST['movement_type'] === 'OUT' ? -1 : 1;
                    if ($_POST['movement_type'] === 'ADJUSTMENT') {
                        $sql = "UPDATE products SET current_stock = ? WHERE id = ?";
                        $stmt = $pdo->prepare($sql);
                        $stmt->execute([$_POST['quantity'], $_POST['product_id']]);
                    } else {
                        $sql = "UPDATE products SET current_stock = current_stock + ? WHERE id = ?";
                        $stmt = $pdo->prepare($sql);
                        $stmt->execute([$_POST['quantity'] * $multiplier, $_POST['product_id']]);
                    }
                    
                    $message = 'Stock updated successfully';
                    $messageType = 'success';
                } catch (PDOException $e) {
                    $message = 'Error updating stock: ' . $e->getMessage();
                    $messageType = 'danger';
                }
                break;
        }
    }
}

// Get products (simplified - no server-side filtering since DataTables handles it)
try {
    $sql = "SELECT p.*, c.name as category_name, s.name as supplier_name 
            FROM products p 
            LEFT JOIN categories c ON p.category_id = c.id 
            LEFT JOIN suppliers s ON p.supplier_id = s.id 
            WHERE p.is_active = 1 
            ORDER BY p.name";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $products = $stmt->fetchAll();
} catch (PDOException $e) {
    $products = [];
    $message = 'Error loading products: ' . $e->getMessage();
    $messageType = 'danger';
}

// Get CSRF token
$csrfToken = $user->generateCSRFToken();

// Helper functions
function formatCurrency($amount) {
    return '$' . number_format($amount, 2);
}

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
    <title>Products - Inventory System</title>
    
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
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php">
                            <i class="fas fa-tachometer-alt me-1"></i>Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="products.php">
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

    <!-- Page Header -->
    <div class="page-header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1 class="page-title">Products Management</h1>
                    <p class="page-subtitle">Manage your inventory products and track stock levels</p>
                </div>
                <div class="col-md-4 text-md-end">
                    <button class="btn btn-primary btn-lg" onclick="showAddProductModal()">
                        <i class="fas fa-plus me-2"></i>Add New Product
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container mt-4">
        <div class="row">
            <div class="col-12">

                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $messageType; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <!-- Products Table -->
                <div class="data-table-container fade-in">
                    <div class="table-header">
                        <h2 class="table-title">
                            <i class="fas fa-box text-primary me-2"></i>Product Catalog (<?php echo count($products); ?> items)
                        </h2>
                        <div class="d-flex gap-3 align-items-center">
                            <div class="btn-group" role="group">
                                <button type="button" class="btn btn-outline-primary btn-sm active" onclick="filterProducts('all')">All</button>
                                <button type="button" class="btn btn-outline-success btn-sm" onclick="filterProducts('in-stock')">In Stock</button>
                                <button type="button" class="btn btn-outline-warning btn-sm" onclick="filterProducts('low-stock')">Low Stock</button>
                                <button type="button" class="btn btn-outline-danger btn-sm" onclick="filterProducts('out-of-stock')">Out of Stock</button>
                            </div>
                        </div>
                    </div>
                    <div class="table-responsive">
                            <table id="productsTable" class="inventory-table">
                                <thead>
                                    <tr>
                                        <th>Product</th>
                                        <th>SKU</th>
                                        <th>Category</th>
                                        <th>Supplier</th>
                                        <th>Current Stock</th>
                                        <th>Min Level</th>
                                        <th>Cost Price</th>
                                        <th>Selling Price</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($products)): ?>
                                        <tr>
                                            <td colspan="10" class="text-center">No products found matching your criteria.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($products as $product): 
                                            $stockStatus = getStockStatus($product['current_stock'], $product['min_stock_level']);
                                        ?>
                                            <tr class="product-row" data-stock-status="<?php echo $stockStatus['status']; ?>">
                                                <td>
                                                    <div class="product-info">
                                                        <strong><?php echo htmlspecialchars($product['name']); ?></strong>
                                                        <?php if ($product['description']): ?>
                                                            <br><small class="text-muted"><?php echo htmlspecialchars($product['description']); ?></small>
                                                        <?php endif; ?>
                                                        <br><small class="text-muted">Unit: <?php echo htmlspecialchars($product['unit']); ?></small>
                                                    </div>
                                                </td>
                                                <td><code><?php echo htmlspecialchars($product['sku']); ?></code></td>
                                                <td><?php echo htmlspecialchars($product['category_name'] ?? 'Uncategorized'); ?></td>
                                                <td><?php echo htmlspecialchars($product['supplier_name'] ?? 'No Supplier'); ?></td>
                                                <td class="text-center"><?php echo number_format($product['current_stock']); ?></td>
                                                <td class="text-center"><?php echo number_format($product['min_stock_level']); ?></td>
                                                <td><?php echo formatCurrency($product['cost_price']); ?></td>
                                                <td><?php echo formatCurrency($product['selling_price']); ?></td>
                                                <td><span class="badge <?php echo $stockStatus['class']; ?>"><?php echo $stockStatus['label']; ?></span></td>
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
                                                        <button class="btn btn-sm btn-secondary" onclick="adjustStock(<?php echo $product['id']; ?>, 'ADJUSTMENT')" title="Stock Adjustment">
                                                            <i class="fas fa-cogs"></i>
                                                        </button>
                                                        <?php if ($user->isAdmin()): ?>
                                                        <button class="btn btn-sm btn-danger" onclick="deleteProduct(<?php echo $product['id']; ?>)" title="Delete Product">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                        <?php endif; ?>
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
            </div>
        </div>
    </div>

    <!-- Add Product Modal -->
    <div id="addProductModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-plus"></i> Add New Product</h3>
                <span class="close" onclick="closeModal('addProductModal')">&times;</span>
            </div>
            <form method="POST" class="modal-body">
                <input type="hidden" name="_token" value="<?php echo $csrfToken; ?>">
                <input type="hidden" name="action" value="add_product">
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="add_name">Product Name *</label>
                        <input type="text" id="add_name" name="name" required class="form-control">
                    </div>
                    <div class="form-group">
                        <label for="add_sku">SKU *</label>
                        <input type="text" id="add_sku" name="sku" required class="form-control">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="add_description">Description</label>
                    <textarea id="add_description" name="description" class="form-control" rows="3"></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="add_category">Category</label>
                        <select id="add_category" name="category_id" class="form-control">
                            <option value="">Select Category</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?php echo $category['id']; ?>"><?php echo htmlspecialchars($category['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="add_supplier">Supplier</label>
                        <select id="add_supplier" name="supplier_id" class="form-control">
                            <option value="">Select Supplier</option>
                            <?php foreach ($suppliers as $supplier): ?>
                                <option value="<?php echo $supplier['id']; ?>"><?php echo htmlspecialchars($supplier['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="add_cost_price">Cost Price *</label>
                        <input type="number" id="add_cost_price" name="cost_price" step="0.01" min="0" required class="form-control">
                    </div>
                    <div class="form-group">
                        <label for="add_selling_price">Selling Price *</label>
                        <input type="number" id="add_selling_price" name="selling_price" step="0.01" min="0" required class="form-control">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="add_current_stock">Initial Stock *</label>
                        <input type="number" id="add_current_stock" name="current_stock" min="0" required class="form-control">
                    </div>
                    <div class="form-group">
                        <label for="add_min_stock">Minimum Stock Level *</label>
                        <input type="number" id="add_min_stock" name="min_stock_level" min="0" required class="form-control">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="add_unit">Unit *</label>
                    <input type="text" id="add_unit" name="unit" required class="form-control" placeholder="e.g., pieces, kg, liters">
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('addProductModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Add Product</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Product Modal -->
    <div id="editProductModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-edit"></i> Edit Product</h3>
                <span class="close" onclick="closeModal('editProductModal')">&times;</span>
            </div>
            <form method="POST" class="modal-body">
                <input type="hidden" name="_token" value="<?php echo $csrfToken; ?>">
                <input type="hidden" name="action" value="edit_product">
                <input type="hidden" id="edit_product_id" name="product_id">
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_name">Product Name *</label>
                        <input type="text" id="edit_name" name="name" required class="form-control">
                    </div>
                    <div class="form-group">
                        <label for="edit_sku">SKU *</label>
                        <input type="text" id="edit_sku" name="sku" required class="form-control">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="edit_description">Description</label>
                    <textarea id="edit_description" name="description" class="form-control" rows="3"></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_category">Category</label>
                        <select id="edit_category" name="category_id" class="form-control">
                            <option value="">Select Category</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?php echo $category['id']; ?>"><?php echo htmlspecialchars($category['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="edit_supplier">Supplier</label>
                        <select id="edit_supplier" name="supplier_id" class="form-control">
                            <option value="">Select Supplier</option>
                            <?php foreach ($suppliers as $supplier): ?>
                                <option value="<?php echo $supplier['id']; ?>"><?php echo htmlspecialchars($supplier['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_cost_price">Cost Price *</label>
                        <input type="number" id="edit_cost_price" name="cost_price" step="0.01" min="0" required class="form-control">
                    </div>
                    <div class="form-group">
                        <label for="edit_selling_price">Selling Price *</label>
                        <input type="number" id="edit_selling_price" name="selling_price" step="0.01" min="0" required class="form-control">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_current_stock">Current Stock *</label>
                        <input type="number" id="edit_current_stock" name="current_stock" min="0" required class="form-control">
                    </div>
                    <div class="form-group">
                        <label for="edit_min_stock">Minimum Stock Level *</label>
                        <input type="number" id="edit_min_stock" name="min_stock_level" min="0" required class="form-control">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="edit_unit">Unit *</label>
                    <input type="text" id="edit_unit" name="unit" required class="form-control">
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('editProductModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update Product</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Stock Adjustment Modal -->
    <div id="stockModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-cog"></i> <span id="stockModalTitle">Adjust Stock</span></h3>
                <span class="close" onclick="closeModal('stockModal')">&times;</span>
            </div>
            <form method="POST" class="modal-body">
                <input type="hidden" name="_token" value="<?php echo $csrfToken; ?>">
                <input type="hidden" name="action" value="stock_adjustment">
                <input type="hidden" id="stock_product_id" name="product_id">
                <input type="hidden" id="stock_movement_type" name="movement_type">
                
                <div id="stockProductInfo" class="mb-3"></div>
                
                <div class="form-group">
                    <label for="stock_quantity">Quantity *</label>
                    <input type="number" id="stock_quantity" name="quantity" min="1" required class="form-control">
                </div>
                
                <div class="form-group">
                    <label for="stock_reference">Reference Number</label>
                    <input type="text" id="stock_reference" name="reference_number" class="form-control" placeholder="PO-001, INV-123, etc.">
                </div>
                
                <div class="form-group">
                    <label for="stock_notes">Notes</label>
                    <textarea id="stock_notes" name="notes" class="form-control" rows="3" placeholder="Additional notes about this stock movement"></textarea>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('stockModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> <span id="stockSubmitText">Update Stock</span></button>
                </div>
            </form>
        </div>
    </div>

    <!-- Product View Modal -->
    <div id="viewProductModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-eye"></i> Product Details</h3>
                <span class="close" onclick="closeModal('viewProductModal')">&times;</span>
            </div>
            <div class="modal-body" id="productViewContent">
                <!-- Product details will be loaded here -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('viewProductModal')">Close</button>
            </div>
        </div>
    </div>

    <script>
        // Products data for JavaScript
        const products = <?php echo json_encode($products); ?>;
        
        function showAddProductModal() {
            document.getElementById('addProductModal').style.display = 'block';
        }
        
        function editProduct(productId) {
            const product = products.find(p => p.id == productId);
            if (!product) return;
            
            document.getElementById('edit_product_id').value = product.id;
            document.getElementById('edit_name').value = product.name;
            document.getElementById('edit_sku').value = product.sku;
            document.getElementById('edit_description').value = product.description || '';
            document.getElementById('edit_category').value = product.category_id || '';
            document.getElementById('edit_supplier').value = product.supplier_id || '';
            document.getElementById('edit_cost_price').value = product.cost_price;
            document.getElementById('edit_selling_price').value = product.selling_price;
            document.getElementById('edit_current_stock').value = product.current_stock;
            document.getElementById('edit_min_stock').value = product.min_stock_level;
            document.getElementById('edit_unit').value = product.unit;
            
            document.getElementById('editProductModal').style.display = 'block';
        }
        
        function adjustStock(productId, movementType) {
            const product = products.find(p => p.id == productId);
            if (!product) return;
            
            document.getElementById('stock_product_id').value = productId;
            document.getElementById('stock_movement_type').value = movementType;
            
            let title, submitText, quantityLabel;
            switch(movementType) {
                case 'IN':
                    title = 'Add Stock';
                    submitText = 'Add Stock';
                    quantityLabel = 'Quantity to Add';
                    break;
                case 'OUT':
                    title = 'Remove Stock';
                    submitText = 'Remove Stock';
                    quantityLabel = 'Quantity to Remove';
                    break;
                case 'ADJUSTMENT':
                    title = 'Adjust Stock';
                    submitText = 'Set Stock';
                    quantityLabel = 'New Stock Level';
                    break;
            }
            
            document.getElementById('stockModalTitle').textContent = title;
            document.getElementById('stockSubmitText').textContent = submitText;
            document.querySelector('#stock_quantity').previousElementSibling.textContent = quantityLabel + ' *';
            
            document.getElementById('stockProductInfo').innerHTML = `
                <div class="product-summary">
                    <strong>${product.name}</strong> (${product.sku})<br>
                    <small>Current Stock: ${product.current_stock} ${product.unit}</small>
                </div>
            `;
            
            // Clear form
            document.getElementById('stock_quantity').value = '';
            document.getElementById('stock_reference').value = '';
            document.getElementById('stock_notes').value = '';
            
            document.getElementById('stockModal').style.display = 'block';
        }
        
        function viewProduct(productId) {
            const product = products.find(p => p.id == productId);
            if (!product) return;
            
            const stockStatus = product.current_stock <= 0 ? 'Out of Stock' : 
                              (product.current_stock <= product.min_stock_level ? 'Low Stock' : 'In Stock');
            const stockClass = product.current_stock <= 0 ? 'badge-danger' : 
                              (product.current_stock <= product.min_stock_level ? 'badge-warning' : 'badge-success');
            
            document.getElementById('productViewContent').innerHTML = `
                <div class="product-details">
                    <div class="detail-row">
                        <strong>Product Name:</strong> ${product.name}
                    </div>
                    <div class="detail-row">
                        <strong>SKU:</strong> <code>${product.sku}</code>
                    </div>
                    ${product.description ? `<div class="detail-row"><strong>Description:</strong> ${product.description}</div>` : ''}
                    <div class="detail-row">
                        <strong>Category:</strong> ${product.category_name || 'Uncategorized'}
                    </div>
                    <div class="detail-row">
                        <strong>Supplier:</strong> ${product.supplier_name || 'No Supplier'}
                    </div>
                    <div class="detail-row">
                        <strong>Cost Price:</strong> $${parseFloat(product.cost_price).toFixed(2)}
                    </div>
                    <div class="detail-row">
                        <strong>Selling Price:</strong> $${parseFloat(product.selling_price).toFixed(2)}
                    </div>
                    <div class="detail-row">
                        <strong>Current Stock:</strong> ${product.current_stock} ${product.unit}
                    </div>
                    <div class="detail-row">
                        <strong>Minimum Stock Level:</strong> ${product.min_stock_level} ${product.unit}
                    </div>
                    <div class="detail-row">
                        <strong>Unit:</strong> ${product.unit}
                    </div>
                    <div class="detail-row">
                        <strong>Status:</strong> <span class="badge ${stockClass}">${stockStatus}</span>
                    </div>
                    <div class="detail-row">
                        <strong>Created:</strong> ${new Date(product.created_at).toLocaleDateString()}
                    </div>
                    ${product.updated_at ? `<div class="detail-row"><strong>Last Updated:</strong> ${new Date(product.updated_at).toLocaleDateString()}</div>` : ''}
                </div>
            `;
            
            document.getElementById('viewProductModal').style.display = 'block';
        }
        
        function deleteProduct(productId) {
            const product = products.find(p => p.id == productId);
            if (!product) return;
            
            if (confirm(`Are you sure you want to delete "${product.name}"?\n\nThis action cannot be undone.`)) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.style.display = 'none';
                
                form.innerHTML = `
                    <input type="hidden" name="_token" value="<?php echo $csrfToken; ?>">
                    <input type="hidden" name="action" value="delete_product">
                    <input type="hidden" name="product_id" value="${productId}">
                `;
                
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        function filterProducts(status) {
            const rows = document.querySelectorAll('.product-row');
            const buttons = document.querySelectorAll('.btn-group button');
            
            // Update active button
            buttons.forEach(btn => btn.classList.remove('active'));
            event.target.classList.add('active');
            
            // Show/hide rows
            rows.forEach(row => {
                if (status === 'all' || row.dataset.stockStatus === status) {
                    row.style.display = 'table-row';
                } else {
                    row.style.display = 'none';
                }
            });
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modals = document.querySelectorAll('.modal');
            modals.forEach(modal => {
                if (event.target === modal) {
                    modal.style.display = 'none';
                }
            });
        }
    </script>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>
    <script src="assets/js/notifications.js"></script>
    <script src="assets/js/products.js"></script>
    
    <script>
        // Initialize DataTables
        $(document).ready(function() {
            $('#productsTable').DataTable({
                responsive: true,
                pageLength: 15,
                lengthMenu: [[10, 15, 25, 50, 100], [10, 15, 25, 50, 100]],
                order: [[0, 'asc']], // Order by Product name
                language: {
                    search: "Search products:",
                    lengthMenu: "Show _MENU_ products",
                    info: "Showing _START_ to _END_ of _TOTAL_ products",
                    paginate: {
                        first: "First",
                        last: "Last",
                        next: "Next",
                        previous: "Previous"
                    }
                },
                columnDefs: [
                    { targets: [9], orderable: false }, // Actions column
                    { targets: [4, 5], className: "text-center" }, // Stock columns
                    { targets: [6, 7], className: "text-end" } // Price columns
                ],
                dom: '<"row"<"col-sm-6"l><"col-sm-6"f>><"row"<"col-sm-12"t>><"row"<"col-sm-5"i><"col-sm-7"p>>'
            });
        });
        
        // Setup "not available yet" notifications for navigation
        document.addEventListener('DOMContentLoaded', function() {
            const notReadyLinks = ['categories.php', 'suppliers.php', 'reports.php'];
            notReadyLinks.forEach(link => {
                const elements = document.querySelectorAll(`a[href="${link}"]`);
                elements.forEach(el => {
                    el.addEventListener('click', function(e) {
                        e.preventDefault();
                        alert('This feature is not yet available.');
                    });
                });
            });
        });
        
        // Ensure navbar displays correctly on desktop
        document.addEventListener('DOMContentLoaded', function() {
            const navbar = document.querySelector('.navbar-collapse');
            if (navbar && window.innerWidth >= 768) {
                navbar.classList.add('show');
                navbar.style.display = 'flex';
            }
        });
        
        // Handle window resize
        window.addEventListener('resize', function() {
            const navbar = document.querySelector('.navbar-collapse');
            if (navbar) {
                if (window.innerWidth >= 768) {
                    navbar.classList.add('show');
                    navbar.style.display = 'flex';
                } else {
                    navbar.classList.remove('show');
                    navbar.style.display = '';
                }
            }
        });
    </script>
</body>
</html>
