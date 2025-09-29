<?php
require_once 'config/config.php';
require_once 'classes/User.php';
$user = new User($pdo);
if (!$user->isLoggedIn()) { header('Location: login.php'); exit; }
$currentUser = $user->getCurrentUser();
$displayName = $currentUser['first_name'] . ' ' . $currentUser['last_name'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Categories - Corporate Inventory System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/inventory.css" rel="stylesheet">
</head>
<body class="inventory-dashboard">
    <nav class="navbar navbar-expand-lg inventory-nav">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php"><i class="fas fa-boxes me-2"></i>Corporate Inventory System</a>
            <div class="collapse navbar-collapse">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item"><a class="nav-link" href="dashboard.php"><i class="fas fa-tachometer-alt me-1"></i>Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="products.php"><i class="fas fa-box me-1"></i>Products</a></li>
                    <li class="nav-item"><a class="nav-link active" href="categories.php"><i class="fas fa-tags me-1"></i>Categories</a></li>
                    <li class="nav-item"><a class="nav-link" href="suppliers.php"><i class="fas fa-truck me-1"></i>Suppliers</a></li>
                    <?php if ($user->isAdmin()): ?>
                    <li class="nav-item dropdown"><a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown"><i class="fas fa-cog me-1"></i>Admin</a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="admin-users.php"><i class="fas fa-users me-2"></i>User Management</a></li>
                            <li><a class="dropdown-item" href="admin-settings.php"><i class="fas fa-cogs me-2"></i>System Settings</a></li>
                        </ul></li>
                    <?php endif; ?>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown"><?php echo htmlspecialchars($displayName); ?>
                        <?php if ($user->isAdmin()): ?><span class="badge bg-warning text-dark ms-2">ADMIN</span><?php endif; ?></a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="dashboard.php">Dashboard</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="logout.php">Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
    <div class="container mt-4">
        <div class="text-center py-5">
            <i class="fas fa-tags fa-5x text-primary mb-4"></i>
            <h1 class="display-4">Categories Management</h1>
            <p class="lead text-muted">Coming Soon!</p>
            <a href="dashboard.php" class="btn btn-primary btn-lg"><i class="fas fa-arrow-left me-2"></i>Back to Dashboard</a>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>