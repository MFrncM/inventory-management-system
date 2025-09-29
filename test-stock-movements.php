<?php
/**
 * Stock Movements Test Page
 * Demonstrates stock movement notifications and actions
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stock Movements Test - Corporate Inventory</title>
    
    <!-- Stylesheets -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="assets/css/inventory.css" rel="stylesheet">
    <link href="assets/css/datatables-custom.css" rel="stylesheet">
</head>
<body class="inventory-dashboard">
    <div class="container mt-4">
        <h1 class="mb-4">
            <i class="fas fa-exchange-alt text-info me-2"></i>
            Stock Movements Test Page
        </h1>
        
        <div class="alert alert-info">
            <i class="fas fa-info-circle me-2"></i>
            This page demonstrates stock movement notifications and action buttons. All buttons will show "not available yet" messages.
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
                        <!-- Sample stock movements -->
                        <tr>
                            <td>
                                <strong>Laptop Computer</strong><br>
                                <small class="text-muted">SKU-001</small>
                            </td>
                            <td>
                                <span class="badge badge-success">
                                    <i class="fas fa-arrow-up me-1"></i>IN
                                </span>
                            </td>
                            <td>5</td>
                            <td>PO-2024-001</td>
                            <td>John Doe</td>
                            <td>Jan 15, 2024 at 2:30 PM</td>
                            <td>
                                <div class="action-buttons">
                                    <button class="btn btn-sm btn-outline-info stock-movement-view" data-id="1" title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-secondary stock-movement-note" data-id="1" title="Add Note">
                                        <i class="fas fa-sticky-note"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-warning stock-movement-reverse" data-id="1" title="Reverse Movement">
                                        <i class="fas fa-undo"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <strong>Office Chair</strong><br>
                                <small class="text-muted">SKU-002</small>
                            </td>
                            <td>
                                <span class="badge badge-danger">
                                    <i class="fas fa-arrow-down me-1"></i>OUT
                                </span>
                            </td>
                            <td>2</td>
                            <td>SO-2024-001</td>
                            <td>Jane Smith</td>
                            <td>Jan 14, 2024 at 10:15 AM</td>
                            <td>
                                <div class="action-buttons">
                                    <button class="btn btn-sm btn-outline-info stock-movement-view" data-id="2" title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-secondary stock-movement-note" data-id="2" title="Add Note">
                                        <i class="fas fa-sticky-note"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-warning stock-movement-reverse" data-id="2" title="Reverse Movement">
                                        <i class="fas fa-undo"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <strong>Desk Lamp</strong><br>
                                <small class="text-muted">SKU-003</small>
                            </td>
                            <td>
                                <span class="badge badge-warning">
                                    <i class="fas fa-edit me-1"></i>ADJUSTMENT
                                </span>
                            </td>
                            <td>10</td>
                            <td>ADJ-2024-001</td>
                            <td>System</td>
                            <td>Jan 13, 2024 at 9:00 AM</td>
                            <td>
                                <div class="action-buttons">
                                    <button class="btn btn-sm btn-outline-info stock-movement-view" data-id="3" title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-secondary stock-movement-note" data-id="3" title="Add Note">
                                        <i class="fas fa-sticky-note"></i>
                                    </button>
                                    <!-- No reverse button for adjustments -->
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <strong>Wireless Mouse</strong><br>
                                <small class="text-muted">SKU-004</small>
                            </td>
                            <td>
                                <span class="badge badge-success">
                                    <i class="fas fa-arrow-up me-1"></i>IN
                                </span>
                            </td>
                            <td>25</td>
                            <td>PO-2024-002</td>
                            <td>Mike Wilson</td>
                            <td>Jan 12, 2024 at 4:45 PM</td>
                            <td>
                                <div class="action-buttons">
                                    <button class="btn btn-sm btn-outline-info stock-movement-view" data-id="4" title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-secondary stock-movement-note" data-id="4" title="Add Note">
                                        <i class="fas fa-sticky-note"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-warning stock-movement-reverse" data-id="4" title="Reverse Movement">
                                        <i class="fas fa-undo"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <strong>Monitor Stand</strong><br>
                                <small class="text-muted">SKU-005</small>
                            </td>
                            <td>
                                <span class="badge badge-danger">
                                    <i class="fas fa-arrow-down me-1"></i>OUT
                                </span>
                            </td>
                            <td>1</td>
                            <td>SO-2024-002</td>
                            <td>Sarah Connor</td>
                            <td>Jan 11, 2024 at 11:20 AM</td>
                            <td>
                                <div class="action-buttons">
                                    <button class="btn btn-sm btn-outline-info stock-movement-view" data-id="5" title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-secondary stock-movement-note" data-id="5" title="Add Note">
                                        <i class="fas fa-sticky-note"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-warning stock-movement-reverse" data-id="5" title="Reverse Movement">
                                        <i class="fas fa-undo"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
        
        <div class="alert alert-success mt-4">
            <h5><i class="fas fa-clipboard-check me-2"></i>Test Actions:</h5>
            <ul class="mb-0">
                <li>✅ Click "View All" button to test stock movements page notification</li>
                <li>✅ Click <i class="fas fa-eye"></i> buttons to test "View Details" functionality</li>
                <li>✅ Click <i class="fas fa-sticky-note"></i> buttons to test "Add Note" functionality</li>
                <li>✅ Click <i class="fas fa-undo"></i> buttons to test "Reverse Movement" functionality</li>
                <li>✅ Notice that ADJUSTMENT movements don't have reverse buttons</li>
                <li>✅ Test DataTables search, sorting, and pagination</li>
            </ul>
        </div>

        <div class="text-center mt-4">
            <a href="dashboard.php" class="btn btn-primary">
                <i class="fas fa-arrow-left me-1"></i>Back to Dashboard
            </a>
            <a href="test-notifications.php" class="btn btn-outline-primary ms-2">
                <i class="fas fa-bell me-1"></i>Test All Notifications
            </a>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>
    <script src="assets/js/notifications.js"></script>
    
    <script>
        $(document).ready(function() {
            // Initialize DataTables for stock movements
            $('#stockMovementsTable').DataTable({
                responsive: true,
                pageLength: 10,
                lengthMenu: [[5, 10, 15, 25], [5, 10, 15, 25]],
                order: [[5, 'desc']], // Order by Date desc
                language: {
                    search: "Search movements:",
                    lengthMenu: "Show _MENU_ movements",
                    info: "Showing _START_ to _END_ of _TOTAL_ movements",
                    paginate: {
                        first: "First",
                        last: "Last",
                        next: "Next",
                        previous: "Previous"
                    }
                },
                columnDefs: [
                    { targets: [6], orderable: false } // Actions column
                ],
                dom: '<"row"<"col-sm-6"l><"col-sm-6"f>><"row"<"col-sm-12"t>><"row"<"col-sm-5"i><"col-sm-7"p>>'
            });
            
            // Setup "not available yet" notifications
            makeNavNotReady('a[href="stock_movements.php"]', 'Stock Movements');
            makeButtonNotReady('.stock-movement-view', 'Stock Movement Details');
            makeButtonNotReady('.stock-movement-note', 'Movement Notes');
            makeButtonNotReady('.stock-movement-reverse', 'Movement Reversal');
            
            // Welcome notification
            setTimeout(() => {
                notify.info('Stock Movement actions are ready for testing! 📦');
            }, 1000);
        });
    </script>
</body>
</html>