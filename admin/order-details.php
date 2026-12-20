<?php
// Require admin authentication
require_once 'admin_config.php';
$admin_id = requireAdmin();

// Get order ID
$order_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (!$order_id) {
    header('Location: orders.php');
    exit;
}

$conn = createConnection();

// Get order details
$order_query = "SELECT o.*, u.first_name, u.last_name, u.email, u.phone, u.address 
                FROM orders o 
                JOIN users u ON o.buyer_id = u.id 
                WHERE o.id = ?";
$order_stmt = mysqli_prepare($conn, $order_query);
mysqli_stmt_bind_param($order_stmt, 'i', $order_id);
mysqli_stmt_execute($order_stmt);
$order_result = mysqli_stmt_get_result($order_stmt);
$order = mysqli_fetch_assoc($order_result);

if (!$order) {
    header('Location: orders.php');
    exit;
}

// Get order items
$items_query = "SELECT oi.*, p.name as product_name, p.image, u.first_name as seller_first, u.last_name as seller_last 
                FROM order_items oi 
                JOIN products p ON oi.product_id = p.id 
                JOIN users u ON p.user_id = u.id 
                WHERE oi.order_id = ?";
$items_stmt = mysqli_prepare($conn, $items_query);
mysqli_stmt_bind_param($items_stmt, 'i', $order_id);
mysqli_stmt_execute($items_stmt);
$items_result = mysqli_stmt_get_result($items_stmt);
$order_items = mysqli_fetch_all($items_result, MYSQLI_ASSOC);

// Get status history (check if table exists first)
$status_history = [];
$check_table = mysqli_query($conn, "SHOW TABLES LIKE 'order_status_logs'");
if (mysqli_num_rows($check_table) > 0) {
    $history_query = "SELECT osl.*, u.first_name, u.last_name 
                      FROM order_status_logs osl 
                      LEFT JOIN users u ON osl.changed_by = u.id 
                      WHERE osl.order_id = ? 
                      ORDER BY osl.changed_at DESC";
    $history_stmt = mysqli_prepare($conn, $history_query);
    mysqli_stmt_bind_param($history_stmt, 'i', $order_id);
    mysqli_stmt_execute($history_stmt);
    $history_result = mysqli_stmt_get_result($history_stmt);
    $status_history = mysqli_fetch_all($history_result, MYSQLI_ASSOC);
}

closeConnection($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order #<?php echo $order_id; ?> - Farm2Door Admin</title>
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
        
        .btn-back {
            background: #6b7280;
            color: white;
            padding: 8px 16px;
            border: none;
            border-radius: 6px;
            text-decoration: none;
            font-size: 14px;
        }
        
        .order-details-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 24px;
            margin-bottom: 24px;
        }
        
        .card {
            background: white;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            padding: 24px;
        }
        
        .card-title {
            font-size: 18px;
            font-weight: 600;
            color: #111827;
            margin: 0 0 16px 0;
            padding-bottom: 8px;
            border-bottom: 1px solid #e5e7eb;
        }
        
        .order-info {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }
        
        .info-group {
            margin-bottom: 16px;
        }
        
        .info-label {
            font-weight: 500;
            color: #374151;
            margin-bottom: 4px;
        }
        
        .info-value {
            color: #111827;
        }
        
        .status-badge {
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 500;
            display: inline-block;
        }
        
        .status-pending { background: #fef3c7; color: #92400e; }
        .status-processing { background: #dbeafe; color: #1e40af; }
        .status-shipped { background: #e0e7ff; color: #5b21b6; }
        .status-delivered { background: #d1fae5; color: #065f46; }
        .status-cancelled { background: #fee2e2; color: #991b1b; }
        
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 16px;
        }
        
        .items-table th,
        .items-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #f3f4f6;
        }
        
        .items-table th {
            background: #f9fafb;
            font-weight: 600;
            color: #374151;
        }
        
        .product-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .product-image {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 6px;
            background: #f3f4f6;
        }
        
        .product-details h4 {
            margin: 0 0 4px 0;
            font-size: 14px;
            color: #111827;
        }
        
        .product-details p {
            margin: 0;
            font-size: 12px;
            color: #6b7280;
        }
        
        .status-history {
            margin-top: 20px;
        }
        
        .history-item {
            padding: 12px;
            border-left: 3px solid #e5e7eb;
            margin-bottom: 12px;
            background: #f9fafb;
            border-radius: 0 6px 6px 0;
        }
        
        .history-item.current {
            border-left-color: #22c55e;
            background: #f0fdf4;
        }
        
        .history-date {
            font-size: 12px;
            color: #6b7280;
            margin-bottom: 4px;
        }
        
        .history-change {
            font-weight: 500;
            color: #111827;
        }
        
        .history-user {
            font-size: 12px;
            color: #6b7280;
            margin-top: 4px;
        }
        
        .action-buttons {
            display: flex;
            gap: 8px;
            margin-top: 20px;
        }
        
        .btn-update {
            background: #f59e0b;
            color: white;
            padding: 8px 16px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
        }
        
        .btn-cancel {
            background: #ef4444;
            color: white;
            padding: 8px 16px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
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
                <a href="orders.php" class="nav-item active">🛒 Orders</a>
                <a href="transactions.php" class="nav-item">💳 Transactions</a>
                <a href="reports.php" class="nav-item">📈 Reports</a>
                <a href="admins.php" class="nav-item">🔐 Admin Users</a>
                <a href="settings.php" class="nav-item">⚙️ Settings</a>
            </nav>
            
            <a href="logout.php" class="logout-btn">Sign Out</a>
        </div>
        
        <!-- Main Content -->
        <div class="admin-content">
            <div class="admin-header">
                <h1 class="page-title">Order #<?php echo $order_id; ?></h1>
                <a href="orders.php" class="btn-back">← Back to Orders</a>
            </div>
            
            <div class="order-details-grid">
                <!-- Order Items -->
                <div class="card">
                    <h2 class="card-title">Order Items</h2>
                    <table class="items-table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Seller</th>
                                <th>Quantity</th>
                                <th>Unit Price</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($order_items as $item): ?>
                                <tr>
                                    <td>
                                        <div class="product-info">
                                            <?php 
                                            // Handle both single image and JSON array of images
                                            $product_image = '';
                                            if (!empty($item['image'])) {
                                                if (is_string($item['image']) && strpos($item['image'], '[') === 0) {
                                                    // JSON array of images
                                                    $images = json_decode($item['image'], true);
                                                    $product_image = !empty($images) ? $images[0] : '';
                                                } else {
                                                    // Single image path
                                                    $product_image = $item['image'];
                                                }
                                            }
                                            ?>
                                            <?php if (!empty($product_image)): ?>
                                                <img src="../<?php echo htmlspecialchars($product_image); ?>" 
                                                     alt="Product" class="product-image">
                                            <?php else: ?>
                                                <div class="product-image"></div>
                                            <?php endif; ?>
                                            <div class="product-details">
                                                <h4><?php echo htmlspecialchars($item['product_name']); ?></h4>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?php echo htmlspecialchars($item['seller_first'] . ' ' . $item['seller_last']); ?></td>
                                    <td><?php echo $item['quantity']; ?></td>
                                    <td>₵<?php echo number_format($item['unit_price'] ?? 0, 2); ?></td>
                                    <td><strong>₵<?php echo number_format($item['total_price'] ?? 0, 2); ?></strong></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr style="border-top: 2px solid #e5e7eb;">
                                <td colspan="4" style="text-align: right; font-weight: 600;">Order Total:</td>
                                <td style="font-weight: 700; font-size: 16px;">₵<?php echo number_format($order['total_price'] ?? 0, 2); ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                
                <!-- Order Information -->
                <div style="gap: 24px; display: flex; flex-direction: column;">
                    <div class="card">
                        <h2 class="card-title">Order Information</h2>
                        <div class="order-info">
                            <div class="info-group">
                                <div class="info-label">Order Status</div>
                                <div class="info-value">
                                    <span class="status-badge status-<?php echo $order['status']; ?>">
                                        <?php echo ucfirst($order['status'] ?? 'unknown'); ?>
                                    </span>
                                </div>
                            </div>
                            
                            <div class="info-group">
                                <div class="info-label">Order Date</div>
                                <div class="info-value"><?php echo date('M j, Y g:i A', strtotime($order['created_at'])); ?></div>
                            </div>
                            
                            <?php if (isset($order['payment_method'])): ?>
                            <div class="info-group">
                                <div class="info-label">Payment Method</div>
                                <div class="info-value"><?php echo ucfirst($order['payment_method'] ?? 'unknown'); ?></div>
                            </div>
                            <?php endif; ?>
                            
                            <?php if (isset($order['payment_status'])): ?>
                            <div class="info-group">
                                <div class="info-label">Payment Status</div>
                                <div class="info-value">
                                    <span class="status-badge status-<?php echo $order['payment_status']; ?>">
                                        <?php echo ucfirst($order['payment_status'] ?? 'unknown'); ?>
                                    </span>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="action-buttons">
                            <button class="btn-update" onclick="updateOrderStatus(<?php echo $order_id; ?>, '<?php echo $order['status']; ?>')">
                                Update Status
                            </button>
                            <?php if ($order['status'] !== 'cancelled' && $order['status'] !== 'delivered'): ?>
                                <button class="btn-cancel" onclick="cancelOrder(<?php echo $order_id; ?>)">
                                    Cancel Order
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="card">
                        <h2 class="card-title">Customer Information</h2>
                        <div class="info-group">
                            <div class="info-label">Name</div>
                            <div class="info-value"><?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?></div>
                        </div>
                        
                        <div class="info-group">
                            <div class="info-label">Email</div>
                            <div class="info-value"><?php echo htmlspecialchars($order['email']); ?></div>
                        </div>
                        
                        <div class="info-group">
                            <div class="info-label">Phone</div>
                            <div class="info-value"><?php echo htmlspecialchars($order['phone'] ?? 'N/A'); ?></div>
                        </div>
                        
                        <div class="info-group">
                            <div class="info-label">Delivery Address</div>
                            <div class="info-value"><?php echo htmlspecialchars($order['delivery_address'] ?? $order['address'] ?? 'N/A'); ?></div>
                        </div>
                    </div>
                    
                    <?php 
                    $conn_check = createConnection();
                    $table_exists = mysqli_num_rows(mysqli_query($conn_check, "SHOW TABLES LIKE 'order_status_logs'")) > 0;
                    closeConnection($conn_check);
                    ?>
                    
                    <?php if (!empty($status_history)): ?>
                    <div class="card">
                        <h2 class="card-title">Status History</h2>
                        <div class="status-history">
                            <?php foreach ($status_history as $index => $history): ?>
                                <div class="history-item <?php echo $index === 0 ? 'current' : ''; ?>">
                                    <div class="history-date"><?php echo date('M j, Y g:i A', strtotime($history['changed_at'])); ?></div>
                                    <div class="history-change">
                                        Status changed from <strong><?php echo ucfirst($history['old_status'] ?? 'unknown'); ?></strong> 
                                        to <strong><?php echo ucfirst($history['new_status'] ?? 'unknown'); ?></strong>
                                    </div>
                                    <div class="history-user">
                                        By: <?php echo htmlspecialchars(($history['first_name'] ?? 'System') . ' ' . ($history['last_name'] ?? '')); ?>
                                    </div>
                                    <?php if (!empty($history['notes'])): ?>
                                        <div style="margin-top: 4px; font-size: 12px; color: #6b7280;">
                                            Note: <?php echo htmlspecialchars($history['notes']); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php elseif (!$table_exists): ?>
                    <div class="card">
                        <h2 class="card-title">Status History</h2>
                        <div style="padding: 20px; text-align: center; color: #6b7280;">
                            <p>📝 Status history tracking is not enabled.</p>
                            <p><small>Run the database updates SQL file to enable order status logging.</small></p>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        function updateOrderStatus(orderId, currentStatus) {
            const statuses = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];
            const statusNames = ['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled'];
            
            const newStatus = prompt(`Update order status:\n\nCurrent: ${currentStatus}\n\nEnter new status (pending, processing, shipped, delivered, cancelled):`, currentStatus);
            
            if (newStatus && newStatus !== currentStatus && statuses.includes(newStatus.toLowerCase())) {
                const formData = new FormData();
                formData.append('action', 'update_status');
                formData.append('order_id', orderId);
                formData.append('new_status', newStatus.toLowerCase());
                
                fetch('order_actions.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Order status updated successfully!');
                        location.reload();
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    alert('Error: ' + error.message);
                });
            }
        }
        
        function cancelOrder(orderId) {
            const reason = prompt('Please provide a reason for cancelling this order:');
            
            if (reason && reason.trim() !== '') {
                const formData = new FormData();
                formData.append('action', 'cancel_order');
                formData.append('order_id', orderId);
                formData.append('reason', reason);
                
                fetch('order_actions.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Order cancelled successfully!');
                        location.reload();
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    alert('Error: ' + error.message);
                });
            }
        }
    </script>
</body>
</html>
