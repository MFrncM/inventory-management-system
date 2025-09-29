<?php
/**
 * Notification System Test Page
 * Demonstrates all notification features and "not available yet" functionality
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notification System Test - Corporate Inventory</title>
    
    <!-- Stylesheets -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/inventory.css" rel="stylesheet">
</head>
<body class="inventory-dashboard">
    <div class="container mt-4">
        <h1 class="mb-4">
            <i class="fas fa-bell text-primary me-2"></i>
            Notification System Test Page
        </h1>
        
        <div class="alert alert-info">
            <i class="fas fa-info-circle me-2"></i>
            This page demonstrates all notification features including toast notifications and "not available yet" functionality.
        </div>
        
        <!-- Toast Notification Tests -->
        <div class="card mb-4">
            <div class="card-header">
                <h3><i class="fas fa-comment-dots me-2"></i>Toast Notifications</h3>
            </div>
            <div class="card-body">
                <p>Test different types of notifications:</p>
                <div class="row">
                    <div class="col-md-3 mb-2">
                        <button class="btn btn-success w-100" onclick="notify.success('Success! Everything worked perfectly! 🎉')">
                            <i class="fas fa-check-circle me-1"></i>Success
                        </button>
                    </div>
                    <div class="col-md-3 mb-2">
                        <button class="btn btn-danger w-100" onclick="notify.error('Error! Something went wrong! ❌')">
                            <i class="fas fa-exclamation-circle me-1"></i>Error
                        </button>
                    </div>
                    <div class="col-md-3 mb-2">
                        <button class="btn btn-warning w-100" onclick="notify.warning('Warning! Please be careful! ⚠️')">
                            <i class="fas fa-exclamation-triangle me-1"></i>Warning
                        </button>
                    </div>
                    <div class="col-md-3 mb-2">
                        <button class="btn btn-info w-100" onclick="notify.info('Info: Here is some information! ℹ️')">
                            <i class="fas fa-info-circle me-1"></i>Info
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- "Not Available Yet" Tests -->
        <div class="card mb-4">
            <div class="card-header">
                <h3><i class="fas fa-construction me-2"></i>"Not Available Yet" Features</h3>
            </div>
            <div class="card-body">
                <p>These elements will show "not available yet" notifications:</p>
                
                <!-- Navigation-style links -->
                <div class="mb-3">
                    <h5>Navigation Links:</h5>
                    <a href="reports.php" class="btn btn-outline-primary me-2">Reports Page</a>
                    <a href="analytics.php" class="btn btn-outline-primary me-2">Analytics Page</a>
                    <a href="settings.php" class="btn btn-outline-primary me-2">Settings Page</a>
                </div>

                <!-- Feature buttons -->
                <div class="mb-3">
                    <h5>Feature Buttons:</h5>
                    <button class="btn btn-secondary me-2" id="exportBtn">
                        <i class="fas fa-download me-1"></i>Export Data
                    </button>
                    <button class="btn btn-secondary me-2" id="importBtn">
                        <i class="fas fa-upload me-1"></i>Import Data
                    </button>
                    <button class="btn btn-secondary me-2" id="backupBtn">
                        <i class="fas fa-database me-1"></i>Backup System
                    </button>
                    <button class="btn btn-secondary me-2" id="advancedBtn">
                        <i class="fas fa-cogs me-1"></i>Advanced Settings
                    </button>
                </div>

                <!-- Action buttons -->
                <div class="mb-3">
                    <h5>Action Buttons:</h5>
                    <button class="btn btn-outline-success me-2" id="generateReportBtn">
                        <i class="fas fa-chart-bar me-1"></i>Generate Report
                    </button>
                    <button class="btn btn-outline-warning me-2" id="syncDataBtn">
                        <i class="fas fa-sync me-1"></i>Sync Data
                    </button>
                    <button class="btn btn-outline-info me-2" id="auditLogBtn">
                        <i class="fas fa-clipboard-list me-1"></i>Audit Log
                    </button>
                </div>
            </div>
        </div>

        <!-- Confirmation Dialog Test -->
        <div class="card mb-4">
            <div class="card-header">
                <h3><i class="fas fa-question-circle me-2"></i>Confirmation Dialogs</h3>
            </div>
            <div class="card-body">
                <p>Test custom confirmation dialogs:</p>
                <button class="btn btn-primary me-2" onclick="testConfirmation()">
                    <i class="fas fa-trash me-1"></i>Delete Something
                </button>
                <button class="btn btn-warning me-2" onclick="testAsyncConfirmation()">
                    <i class="fas fa-exclamation me-1"></i>Async Confirmation
                </button>
            </div>
        </div>

        <!-- Manual Notification Tests -->
        <div class="card mb-4">
            <div class="card-header">
                <h3><i class="fas fa-tools me-2"></i>Manual Tests</h3>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4 mb-2">
                        <button class="btn btn-light w-100" onclick="featureNotReady('Custom Feature')">
                            Test Feature Not Ready
                        </button>
                    </div>
                    <div class="col-md-4 mb-2">
                        <button class="btn btn-light w-100" onclick="pageNotReady('Settings')">
                            Test Page Not Ready
                        </button>
                    </div>
                    <div class="col-md-4 mb-2">
                        <button class="btn btn-light w-100" onclick="actionNotReady('File Upload')">
                            Test Action Not Ready
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="alert alert-success">
            <h5><i class="fas fa-clipboard-check me-2"></i>Test Checklist:</h5>
            <ul class="mb-0">
                <li>✅ Click colored buttons to test toast notifications</li>
                <li>✅ Click navigation links to see "not available" messages</li>
                <li>✅ Try feature buttons for different "not ready" notifications</li>
                <li>✅ Test confirmation dialogs</li>
                <li>✅ Notice visual indicators (🚧) on disabled buttons</li>
                <li>✅ Check toast positioning and auto-dismiss</li>
            </ul>
        </div>

        <div class="text-center mt-4">
            <a href="dashboard.php" class="btn btn-primary">
                <i class="fas fa-arrow-left me-1"></i>Back to Dashboard
            </a>
            <a href="test-datatables.php" class="btn btn-outline-primary ms-2">
                <i class="fas fa-table me-1"></i>Test DataTables
            </a>
            <a href="test-stock-movements.php" class="btn btn-outline-info ms-2">
                <i class="fas fa-exchange-alt me-1"></i>Test Stock Movements
            </a>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/notifications.js"></script>
    
    <script>
        // Setup "not available yet" notifications when page loads
        document.addEventListener('DOMContentLoaded', function() {
            // Navigation links
            makeNavNotReady('a[href="reports.php"]', 'Reports');
            makeNavNotReady('a[href="analytics.php"]', 'Analytics');
            makeNavNotReady('a[href="settings.php"]', 'Settings');
            
            // Feature buttons
            makeButtonNotReady('#exportBtn', 'Data Export');
            makeButtonNotReady('#importBtn', 'Data Import');
            makeButtonNotReady('#backupBtn', 'System Backup');
            makeButtonNotReady('#advancedBtn', 'Advanced Settings');
            
            // Action buttons
            makeButtonNotReady('#generateReportBtn', 'Report Generation');
            makeButtonNotReady('#syncDataBtn', 'Data Synchronization');
            makeButtonNotReady('#auditLogBtn', 'Audit Logging');
            
            // Welcome notification
            setTimeout(() => {
                notify.info('Welcome to the Notification System Test! 🎯');
            }, 500);
        });

        // Test confirmation dialog
        async function testConfirmation() {
            const result = await notify.confirm(
                'Are you sure you want to delete this item? This action cannot be undone.',
                'Confirm Deletion'
            );
            
            if (result) {
                notify.success('Item deleted successfully! (Just kidding, this is a test)');
            } else {
                notify.info('Deletion cancelled by user.');
            }
        }

        // Test async confirmation
        async function testAsyncConfirmation() {
            notify.confirm(
                'This is an async confirmation. Do you want to proceed?',
                'Async Test',
                () => notify.success('You clicked Confirm! 👍'),
                () => notify.warning('You clicked Cancel! 👎')
            );
        }
    </script>
</body>
</html>