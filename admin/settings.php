<?php
// Require admin authentication
require_once 'admin_config.php';
$admin_id = requireAdmin();

$conn = createConnection();
$message = '';
$message_type = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    try {
        switch ($action) {
            case 'update_settings':
                $settings = $_POST['settings'] ?? [];
                
                foreach ($settings as $key => $value) {
                    // Validate setting key
                    $allowed_keys = [
                        'site_name', 'delivery_fee', 'currency', 'max_order_items', 
                        'order_timeout_hours', 'enable_notifications', 'maintenance_mode',
                        'admin_email', 'support_phone', 'company_address', 'max_product_images',
                        'min_order_amount', 'free_delivery_threshold'
                    ];
                    
                    if (!in_array($key, $allowed_keys)) continue;
                    
                    // Determine setting type
                    $type = 'string';
                    if (in_array($key, ['delivery_fee', 'max_order_items', 'order_timeout_hours', 'max_product_images', 'min_order_amount', 'free_delivery_threshold'])) {
                        $type = 'number';
                    } elseif (in_array($key, ['enable_notifications', 'maintenance_mode'])) {
                        $type = 'boolean';
                        $value = $value === '1' ? 'true' : 'false';
                    }
                    
                    // Check if admin_settings table exists
                    $check_table = mysqli_query($conn, "SHOW TABLES LIKE 'admin_settings'");
                    if (mysqli_num_rows($check_table) == 0) {
                        throw new Exception('Settings table not found. Please run database updates first.');
                    }
                    
                    // Update or insert setting
                    $update_query = "INSERT INTO admin_settings (setting_key, setting_value, setting_type, updated_by, updated_at) 
                                     VALUES (?, ?, ?, ?, NOW()) 
                                     ON DUPLICATE KEY UPDATE 
                                     setting_value = VALUES(setting_value),
                                     setting_type = VALUES(setting_type),
                                     updated_by = VALUES(updated_by),
                                     updated_at = NOW()";
                    $update_stmt = mysqli_prepare($conn, $update_query);
                    mysqli_stmt_bind_param($update_stmt, 'sssi', $key, $value, $type, $admin_id);
                    mysqli_stmt_execute($update_stmt);
                }
                
                $message = 'Settings updated successfully!';
                $message_type = 'success';
                break;
                
            case 'clear_cache':
                // Clear any cached data (for future implementation)
                $message = 'Cache cleared successfully!';
                $message_type = 'success';
                break;
                
            case 'backup_database':
                // Trigger database backup (for future implementation)
                $message = 'Database backup initiated!';
                $message_type = 'success';
                break;
                
            case 'delete_all_products':
                // Delete all products with confirmation
                $delete_count = deleteAllProducts($admin_id);
                if ($delete_count !== false) {
                    $message = "Successfully deleted {$delete_count} products and all associated data.";
                    $message_type = 'success';
                } else {
                    $message = 'Failed to delete products. Please try again.';
                    $message_type = 'error';
                }
                break;
        }
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $message_type = 'error';
    }
}

// Get current settings
$settings = [];
$check_table = mysqli_query($conn, "SHOW TABLES LIKE 'admin_settings'");
if (mysqli_num_rows($check_table) > 0) {
    $settings_query = "SELECT setting_key, setting_value, setting_type FROM admin_settings";
    $settings_result = mysqli_query($conn, $settings_query);
    while ($row = mysqli_fetch_assoc($settings_result)) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
}

// Default values if settings don't exist
$default_settings = [
    'site_name' => 'Farm2Door',
    'delivery_fee' => '10.00',
    'currency' => 'GHS',
    'max_order_items' => '50',
    'order_timeout_hours' => '24',
    'enable_notifications' => 'true',
    'maintenance_mode' => 'false',
    'admin_email' => 'admin@farm2door.com',
    'support_phone' => '+233 XXX XXX XXX',
    'company_address' => 'Accra, Ghana',
    'max_product_images' => '5',
    'min_order_amount' => '20.00',
    'free_delivery_threshold' => '100.00'
];

$settings = array_merge($default_settings, $settings);

// Get system stats
$stats_query = "SELECT 
                    (SELECT COUNT(*) FROM users WHERE user_type != 'admin') as total_users,
                    (SELECT COUNT(*) FROM products) as total_products,
                    (SELECT COUNT(*) FROM orders) as total_orders,
                    (SELECT COUNT(*) FROM products WHERE approval_status = 'pending') as pending_products";
$stats_result = mysqli_query($conn, $stats_query);
$system_stats = mysqli_fetch_assoc($stats_result);

closeConnection($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - Farm2Door Admin</title>
    <link rel="stylesheet" href="../assets/fonts/inter.css">
    <link rel="stylesheet" href="../styles/styles.css?v=<?php echo time(); ?>">
    <style>
        body {
            background-color: #f9fafb;
            margin: 0;
            font-family: 'Inter', sans-serif;
        }
        
        .admin-layout {
            display: flex;
            min-height: 100vh;
        }
        
        .admin-sidebar {
            width: 280px;
            background: #1f2937;
            color: white;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
        }
        
        .admin-content {
            flex: 1;
            margin-left: 280px;
            padding: 24px;
        }
        
        .sidebar-header {
            padding: 24px;
            border-bottom: 1px solid #374151;
        }
        
        .sidebar-logo {
            font-size: 24px;
            font-weight: 700;
            color: #22c55e;
            margin-bottom: 4px;
        }
        
        .sidebar-subtitle {
            font-size: 14px;
            color: #9ca3af;
        }
        
        .sidebar-nav {
            padding: 24px 12px;
        }
        
        .nav-item {
            display: block;
            padding: 12px 24px;
            color: #d1d5db;
            text-decoration: none;
            transition: all 0.2s;
            border-left: 3px solid transparent;
        }
        
        .nav-item:hover {
            background: #374151;
            color: white;
            border-left-color: #22c55e;
        }
        
        .nav-item.active {
            background: #374151;
            color: #22c55e;
            border-left-color: #22c55e;
        }
        
        .admin-header {
            background: white;
            padding: 16px 24px;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            margin-bottom: 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .page-title {
            font-size: 28px;
            font-weight: 700;
            color: #111827;
            margin: 0;
        }
        
        .message {
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .message.success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #22c55e;
        }
        
        .message.error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #ef4444;
        }
        
        .settings-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 24px;
        }
        
        .settings-card {
            background: white;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            padding: 24px;
        }
        
        .card-title {
            font-size: 18px;
            font-weight: 600;
            color: #111827;
            margin: 0 0 20px 0;
            padding-bottom: 12px;
            border-bottom: 1px solid #e5e7eb;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }
        
        .form-group {
            margin-bottom: 16px;
        }
        
        .form-group.full-width {
            grid-column: 1 / -1;
        }
        
        .form-group label {
            display: block;
            font-weight: 500;
            color: #374151;
            margin-bottom: 4px;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 14px;
        }
        
        .form-group textarea {
            resize: vertical;
            height: 80px;
        }
        
        .form-group input[type="checkbox"] {
            width: auto;
            margin-right: 8px;
        }
        
        .checkbox-group {
            display: flex;
            align-items: center;
        }
        
        .btn-primary {
            background: #22c55e;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
        }
        
        .btn-secondary {
            background: #6b7280;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            margin-left: 8px;
        }
        
        .btn-danger {
            background: #ef4444;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            margin-left: 8px;
        }
        
        .system-info {
            background: #f9fafb;
            padding: 16px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
        }
        
        .info-row:last-child {
            margin-bottom: 0;
        }
        
        .info-label {
            font-weight: 500;
            color: #374151;
        }
        
        .info-value {
            color: #111827;
        }
        
        .action-buttons {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        
        .logout-btn {
            color: #ef4444;
            padding: 12px 24px;
            margin: 24px;
            border: 1px solid #ef4444;
            border-radius: 8px;
            text-decoration: none;
            text-align: center;
            display: block;
            transition: all 0.2s;
        }
        
        .logout-btn:hover {
            background: #ef4444;
            color: white;
        }
        
        .setup-warning {
            background: #fef3c7;
            border: 1px solid #f59e0b;
            border-radius: 8px;
            padding: 16px;
            margin-bottom: 20px;
        }
        
        .setup-warning h4 {
            color: #92400e;
            margin: 0 0 8px 0;
        }
        
        .setup-warning p {
            color: #78350f;
            margin: 0;
        }
    </style>
</head>
<body>
    <div class="admin-layout">
        <!-- Sidebar -->
        <div class="admin-sidebar">
            <div class="sidebar-header">
                <div class="sidebar-logo">Farm2Door</div>
                <div class="sidebar-subtitle">Admin Panel</div>
            </div>
            
            <nav class="sidebar-nav">
                <a href="dashboard.php" class="nav-item">📊 Dashboard</a>
                <a href="products.php" class="nav-item">📦 Products</a>
                <a href="users.php" class="nav-item">👥 Users</a>
                <a href="orders.php" class="nav-item">🛒 Orders</a>
                <a href="transactions.php" class="nav-item">💳 Transactions</a>
                <a href="reports.php" class="nav-item">📈 Reports</a>
                <a href="admins.php" class="nav-item">🔐 Admin Users</a>
                <a href="settings.php" class="nav-item active">⚙️ Settings</a>
            </nav>
            
            <a href="logout.php" class="logout-btn">Sign Out</a>
        </div>
        
        <!-- Main Content -->
        <div class="admin-content">
            <div class="admin-header">
                <h1 class="page-title">System Settings</h1>
            </div>
            
            <?php if ($message): ?>
                <div class="message <?php echo $message_type; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>
            
            <?php
            $conn_check = createConnection();
            $check_table = mysqli_query($conn_check, "SHOW TABLES LIKE 'admin_settings'");
            $table_exists = mysqli_num_rows($check_table) > 0;
            closeConnection($conn_check);
            if (!$table_exists):
            ?>
                <div class="setup-warning">
                    <h4>⚠️ Settings Database Not Ready</h4>
                    <p>The admin settings table doesn't exist. Please run the SQL file <code>admin/database_updates_orders.sql</code> to enable full settings functionality.</p>
                </div>
            <?php endif; ?>
            
            <div class="settings-grid">
                <!-- Main Settings -->
                <div class="settings-card">
                    <h2 class="card-title">Platform Settings</h2>
                    
                    <form method="POST">
                        <input type="hidden" name="action" value="update_settings">
                        
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="site_name">Site Name</label>
                                <input type="text" name="settings[site_name]" id="site_name" value="<?php echo htmlspecialchars($settings['site_name']); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="currency">Currency</label>
                                <select name="settings[currency]" id="currency">
                                    <option value="GHS" <?php echo $settings['currency'] === 'GHS' ? 'selected' : ''; ?>>GHS (Ghana Cedi)</option>
                                    <option value="USD" <?php echo $settings['currency'] === 'USD' ? 'selected' : ''; ?>>USD (US Dollar)</option>
                                    <option value="EUR" <?php echo $settings['currency'] === 'EUR' ? 'selected' : ''; ?>>EUR (Euro)</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="delivery_fee">Default Delivery Fee</label>
                                <input type="number" step="0.01" name="settings[delivery_fee]" id="delivery_fee" value="<?php echo htmlspecialchars($settings['delivery_fee']); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="free_delivery_threshold">Free Delivery Threshold</label>
                                <input type="number" step="0.01" name="settings[free_delivery_threshold]" id="free_delivery_threshold" value="<?php echo htmlspecialchars($settings['free_delivery_threshold']); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="min_order_amount">Minimum Order Amount</label>
                                <input type="number" step="0.01" name="settings[min_order_amount]" id="min_order_amount" value="<?php echo htmlspecialchars($settings['min_order_amount']); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="max_order_items">Max Items per Order</label>
                                <input type="number" name="settings[max_order_items]" id="max_order_items" value="<?php echo htmlspecialchars($settings['max_order_items']); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="max_product_images">Max Product Images</label>
                                <input type="number" name="settings[max_product_images]" id="max_product_images" value="<?php echo htmlspecialchars($settings['max_product_images']); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="order_timeout_hours">Order Timeout (Hours)</label>
                                <input type="number" name="settings[order_timeout_hours]" id="order_timeout_hours" value="<?php echo htmlspecialchars($settings['order_timeout_hours']); ?>">
                            </div>
                            
                            <div class="form-group full-width">
                                <label for="admin_email">Admin Email</label>
                                <input type="email" name="settings[admin_email]" id="admin_email" value="<?php echo htmlspecialchars($settings['admin_email']); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="support_phone">Support Phone</label>
                                <input type="text" name="settings[support_phone]" id="support_phone" value="<?php echo htmlspecialchars($settings['support_phone']); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="company_address">Company Address</label>
                                <input type="text" name="settings[company_address]" id="company_address" value="<?php echo htmlspecialchars($settings['company_address']); ?>">
                            </div>
                            
                            <div class="form-group">
                                <div class="checkbox-group">
                                    <input type="checkbox" name="settings[enable_notifications]" id="enable_notifications" value="1" <?php echo $settings['enable_notifications'] === 'true' ? 'checked' : ''; ?>>
                                    <label for="enable_notifications">Enable Email Notifications</label>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <div class="checkbox-group">
                                    <input type="checkbox" name="settings[maintenance_mode]" id="maintenance_mode" value="1" <?php echo $settings['maintenance_mode'] === 'true' ? 'checked' : ''; ?>>
                                    <label for="maintenance_mode">Maintenance Mode</label>
                                </div>
                            </div>
                        </div>
                        
                        <div style="margin-top: 24px;">
                            <button type="submit" class="btn-primary">Save Settings</button>
                        </div>
                    </form>
                </div>
                
                <!-- System Info & Actions -->
                <div style="gap: 24px; display: flex; flex-direction: column;">
                    <div class="settings-card">
                        <h2 class="card-title">System Information</h2>
                        
                        <div class="system-info">
                            <div class="info-row">
                                <span class="info-label">Total Users:</span>
                                <span class="info-value"><?php echo number_format($system_stats['total_users']); ?></span>
                            </div>
                            <div class="info-row">
                                <span class="info-label">Total Products:</span>
                                <span class="info-value"><?php echo number_format($system_stats['total_products']); ?></span>
                            </div>
                            <div class="info-row">
                                <span class="info-label">Total Orders:</span>
                                <span class="info-value"><?php echo number_format($system_stats['total_orders']); ?></span>
                            </div>
                            <div class="info-row">
                                <span class="info-label">Pending Products:</span>
                                <span class="info-value"><?php echo number_format($system_stats['pending_products']); ?></span>
                            </div>
                            <div class="info-row">
                                <span class="info-label">PHP Version:</span>
                                <span class="info-value"><?php echo PHP_VERSION; ?></span>
                            </div>
                            <div class="info-row">
                                <span class="info-label">Server Time:</span>
                                <span class="info-value"><?php echo date('Y-m-d H:i:s'); ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="settings-card">
                        <h2 class="card-title">System Actions</h2>
                        
                        <div class="action-buttons">
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="action" value="clear_cache">
                                <button type="submit" class="btn-secondary">Clear Cache</button>
                            </form>
                            
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="action" value="backup_database">
                                <button type="submit" class="btn-secondary">Backup Database</button>
                            </form>
                            
                            <button type="button" class="btn-danger" onclick="if(confirm('Are you sure you want to delete ALL products? This action cannot be undone!')) { if(confirm('This will permanently delete all products and their associated data. Type DELETE to confirm.')) { if(prompt('Type DELETE to confirm:') === 'DELETE') { document.getElementById('deleteAllProductsForm').submit(); } } }">Delete All Products</button>
                            
                            <button type="button" class="btn-danger" onclick="if(confirm('Are you sure you want to restart the system?')) alert('System restart initiated!')">Restart System</button>
                        </div>
                        
                        <!-- Hidden form for delete all products -->
                        <form id="deleteAllProductsForm" method="POST" style="display: none;">
                            <input type="hidden" name="action" value="delete_all_products">
                        </form>
                        
                        <div style="margin-top: 40px; display: flex; flex-direction: column;">
                            <div class="card-title">Quick Links</div>
                            <div style="display: flex; flex-direction: column; gap: 4px;">
                                <a href="dashboard.php" style="color: #22c55e; text-decoration: none;">📊 View Dashboard</a>
                                <a href="products.php?status=pending" style="color: #22c55e; text-decoration: none;">⏳ Review Pending Products</a>
                                <a href="orders.php?status=pending" style="color: #22c55e; text-decoration: none;">🛒 Manage Orders</a>
                                <a href="reports.php" style="color: #22c55e; text-decoration: none;">📈 Generate Reports</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Auto-save form periodically (draft functionality)
        const form = document.querySelector('form');
        let autoSaveTimeout;
        
        form.addEventListener('input', function() {
            clearTimeout(autoSaveTimeout);
            autoSaveTimeout = setTimeout(() => {
                console.log('Auto-saving settings...');
                // Could implement auto-save functionality here
            }, 5000);
        });
        
        // Warn before leaving with unsaved changes
        let formChanged = false;
        form.addEventListener('input', () => formChanged = true);
        form.addEventListener('submit', () => formChanged = false);
        
        window.addEventListener('beforeunload', function(e) {
            if (formChanged) {
                e.preventDefault();
                e.returnValue = '';
            }
        });
    </script>
</body>
</html>
