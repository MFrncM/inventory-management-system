<?php
/**
 * DataTables Test Page
 * Test implementation to verify DataTables functionality
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DataTables Test - Corporate Inventory System</title>
    
    <!-- Stylesheets -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="assets/css/inventory.css" rel="stylesheet">
    <link href="assets/css/datatables-custom.css" rel="stylesheet">
</head>
<body class="inventory-dashboard">
    <div class="container mt-4">
        <h1 class="mb-4">DataTables Test Page</h1>
        
        <div class="alert alert-info">
            <i class="fas fa-info-circle me-2"></i>
            This page tests the DataTables implementation. If you can see search, sorting, and pagination controls working properly, the integration is successful.
        </div>
        
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-table me-2"></i>Sample Data Table</h3>
            </div>
            <div class="card-content">
                <div class="table-responsive">
                    <table id="testTable" class="inventory-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Created Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php for($i = 1; $i <= 25; $i++): ?>
                            <tr>
                                <td><?php echo $i; ?></td>
                                <td>User <?php echo $i; ?></td>
                                <td>user<?php echo $i; ?>@example.com</td>
                                <td>
                                    <?php if($i % 5 == 0): ?>
                                    <span class="badge badge-warning">Admin</span>
                                    <?php else: ?>
                                    <span class="badge badge-primary">User</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if($i % 3 == 0): ?>
                                    <span class="badge badge-danger">Inactive</span>
                                    <?php else: ?>
                                    <span class="badge badge-success">Active</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo date('M j, Y', strtotime('-' . rand(0, 365) . ' days')); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-sm btn-outline-danger">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endfor; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <div class="alert alert-success mt-4">
            <h5><i class="fas fa-check-circle me-2"></i>Features to Test:</h5>
            <ul class="mb-0">
                <li><strong>Search:</strong> Use the search box to filter rows</li>
                <li><strong>Sorting:</strong> Click on column headers to sort</li>
                <li><strong>Pagination:</strong> Navigate through pages using the controls at the bottom</li>
                <li><strong>Entries per page:</strong> Change how many rows are displayed</li>
                <li><strong>Responsive:</strong> Resize the window to test mobile responsiveness</li>
            </ul>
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
            $('#testTable').DataTable({
                responsive: true,
                pageLength: 10,
                lengthMenu: [[5, 10, 15, 25], [5, 10, 15, 25]],
                order: [[0, 'asc']],
                language: {
                    search: "Search test data:",
                    lengthMenu: "Show _MENU_ entries",
                    info: "Showing _START_ to _END_ of _TOTAL_ entries",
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
            
            // Setup "not available yet" notifications for test buttons
            makeButtonNotReady('button.btn-outline-primary', 'Edit User');
            makeButtonNotReady('button.btn-outline-danger', 'Delete User');
            
            // Demo notification after DataTable loads
            setTimeout(() => {
                notify.info('This is a test page showing DataTables + Notification system! 🧪');
            }, 1000);
        });
    </script>
</body>
</html>