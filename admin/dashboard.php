<?php
// Require admin authentication
require_once 'admin_config.php';
$admin_id = requireAdmin();

// Get dashboard data
$stats = getPlatformStats();
$pending_products_count = getPendingProductsCount();

// Get recent activity
$conn = createConnection();

// Get recent users (last 5)
$recent_users_query = "SELECT id, first_name, last_name, email, user_type, created_at FROM users WHERE user_type != 'admin' ORDER BY created_at DESC LIMIT 5";
$recent_users_result = mysqli_query($conn, $recent_users_query);
$recent_users = mysqli_fetch_all($recent_users_result, MYSQLI_ASSOC);

// Get recent orders (last 5)
$recent_orders_query = "SELECT o.*, u.first_name, u.last_name FROM orders o JOIN users u ON o.buyer_id = u.id ORDER BY o.created_at DESC LIMIT 5";
$recent_orders_result = mysqli_query($conn, $recent_orders_query);
$recent_orders = mysqli_fetch_all($recent_orders_result, MYSQLI_ASSOC);

// Get pending products (for quick overview)
$pending_products_query = "SELECT p.*, u.first_name, u.last_name FROM products p JOIN users u ON p.user_id = u.id WHERE p.approval_status = 'pending' ORDER BY p.created_at DESC LIMIT 8";
$pending_products_result = mysqli_query($conn, $pending_products_query);
$pending_products = mysqli_fetch_all($pending_products_result, MYSQLI_ASSOC);

closeConnection($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Farm2Door</title>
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
        
        .nav-item .badge {
            background: #ef4444;
            color: white;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 12px;
            margin-left: auto;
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
        
        .admin-user {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .admin-avatar {
            width: 40px;
            height: 40px;
            background: #22c55e;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            color: white;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 24px;
            margin-bottom: 32px;
        }
        
        .stat-card {
            background: white;
            padding: 24px;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }
        
        .stat-value {
            font-size: 32px;
            font-weight: 700;
            color: #111827;
            margin: 0 0 4px 0;
        }
        
        .stat-label {
            color: #6b7280;
            font-size: 14px;
            margin: 0;
        }
        
        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            margin-bottom: 16px;
        }
        
        .pending-products-section {
            background: white;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            margin-bottom: 24px;
        }
        
        .section-header {
            padding: 24px 24px 0 24px;
            border-bottom: 1px solid #e5e7eb;
            margin-bottom: 0;
        }
        
        .section-title {
            font-size: 20px;
            font-weight: 600;
            color: #111827;
            margin: 0 0 16px 0;
        }
        
        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 16px;
            padding: 24px;
        }
        
        .product-card {
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 16px;
            background: #f9fafb;
        }
        
        .product-name {
            font-weight: 600;
            color: #111827;
            margin: 0 0 8px 0;
        }
        
        .product-meta {
            font-size: 14px;
            color: #6b7280;
            margin-bottom: 12px;
        }
        
        .product-actions {
            display: flex;
            gap: 8px;
        }
        
        .btn-approve {
            background: #22c55e;
            color: white;
            padding: 8px 16px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
        }
        
        .btn-reject {
            background: #ef4444;
            color: white;
            padding: 8px 16px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
        }
        
        .btn-view {
            background: #6b7280;
            color: white;
            padding: 8px 16px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
        }
        
        .activity-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
        }
        
        .activity-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }
        
        .activity-list {
            padding: 0;
        }
        
        .activity-item {
            padding: 16px 24px;
            border-bottom: 1px solid #f3f4f6;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .activity-item:last-child {
            border-bottom: none;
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
                <a href="dashboard.php" class="nav-item active">📊 Dashboard</a>
                <a href="products.php" class="nav-item">
                    📦 Products 
                    <?php if ($pending_products_count > 0): ?>
                        <span class="badge"><?php echo $pending_products_count; ?></span>
                    <?php endif; ?>
                </a>
                <a href="users.php" class="nav-item">👥 Users</a>
                <a href="orders.php" class="nav-item">🛒 Orders</a>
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
                <h1 class="page-title">Dashboard</h1>
                <div class="admin-user">
                    <div class="admin-avatar">
                        <?php echo strtoupper(substr($_SESSION['admin_name'], 0, 1)); ?>
                    </div>
                    <span><?php echo htmlspecialchars($_SESSION['admin_name']); ?></span>
                </div>
            </div>
            
            <!-- Statistics Grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon" style="background: #e0f2fe; color: #0369a1;">👥</div>
                    <div class="stat-value"><?php echo number_format($stats['total_users']); ?></div>
                    <div class="stat-label">Total Users</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background: #f0fdf4; color: #22c55e;">📦</div>
                    <div class="stat-value"><?php echo number_format($stats['total_products']); ?></div>
                    <div class="stat-label">Approved Products</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background: #fef3c7; color: #f59e0b;">⏳</div>
                    <div class="stat-value"><?php echo number_format($stats['pending_products']); ?></div>
                    <div class="stat-label">Pending Approval</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background: #fce7f3; color: #ec4899;">🛒</div>
                    <div class="stat-value"><?php echo number_format($stats['total_orders']); ?></div>
                    <div class="stat-label">Total Orders</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background: #ecfdf5; color: #10b981;">💰</div>
                    <div class="stat-value">₵<?php echo number_format($stats['total_revenue'], 2); ?></div>
                    <div class="stat-label">Total Revenue</div>
                </div>
            </div>
            
            <!-- Pending Products Section -->
            <?php if (count($pending_products) > 0): ?>
            <div class="pending-products-section">
                <div class="section-header">
                    <h2 class="section-title">Products Awaiting Approval (<?php echo count($pending_products); ?>)</h2>
                </div>
                <div class="products-grid">
                    <?php foreach ($pending_products as $product): ?>
                        <div class="product-card">
                            <h3 class="product-name"><?php echo htmlspecialchars($product['name']); ?></h3>
                            <div class="product-meta">
                                By: <?php echo htmlspecialchars($product['first_name'] . ' ' . $product['last_name']); ?><br>
                                Price: ₵<?php echo number_format($product['price'], 2); ?><br>
                                Submitted: <?php echo date('M j, Y', strtotime($product['created_at'])); ?>
                            </div>
                            <div class="product-actions">
                                <button class="btn-approve" onclick="approveProduct(<?php echo $product['id']; ?>)">Approve</button>
                                <button class="btn-reject" onclick="rejectProduct(<?php echo $product['id']; ?>)">Reject</button>
                                <button class="btn-view" onclick="viewProduct(<?php echo $product['id']; ?>)">View</button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <?php if (count($pending_products) >= 8): ?>
                    <div style="padding: 0 24px 24px 24px; text-align: center;">
                        <a href="products.php?status=pending" style="color: #22c55e; text-decoration: none; font-weight: 500;">View All Pending Products →</a>
                    </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            
            <!-- Recent Activity -->
            <div class="activity-grid">
                <!-- Recent Users -->
                <div class="activity-card">
                    <div class="section-header">
                        <h2 class="section-title">Recent Users</h2>
                    </div>
                    <div class="activity-list">
                        <?php foreach ($recent_users as $user): ?>
                            <div class="activity-item">
                                <div>
                                    <strong><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></strong><br>
                                    <small style="color: #6b7280;"><?php echo ucfirst($user['user_type']); ?> • <?php echo date('M j, Y', strtotime($user['created_at'])); ?></small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <!-- Recent Orders -->
                <div class="activity-card">
                    <div class="section-header">
                        <h2 class="section-title">Recent Orders</h2>
                    </div>
                    <div class="activity-list">
                        <?php foreach ($recent_orders as $order): ?>
                            <div class="activity-item">
                                <div>
                                    <strong>Order #<?php echo $order['id']; ?></strong><br>
                                    <small style="color: #6b7280;"><?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?> • ₵<?php echo number_format($order['total_price'], 2); ?></small>
                                </div>
                                <span style="background: <?php echo $order['status'] === 'delivered' ? '#22c55e' : ($order['status'] === 'cancelled' ? '#ef4444' : '#f59e0b'); ?>; color: white; padding: 4px 8px; border-radius: 4px; font-size: 12px;">
                                    <?php echo ucfirst($order['status']); ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        function approveProduct(productId) {
            if (confirm('Are you sure you want to approve this product?')) {
                const notes = prompt('Add approval notes (optional):');
                
                const formData = new FormData();
                formData.append('action', 'approve');
                formData.append('product_id', productId);
                formData.append('notes', notes || '');
                
                fetch('product_actions.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Product approved successfully!');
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
        
        function rejectProduct(productId) {
            const reason = prompt('Please provide a reason for rejection:');
            
            if (reason && reason.trim() !== '') {
                const formData = new FormData();
                formData.append('action', 'reject');
                formData.append('product_id', productId);
                formData.append('notes', reason);
                
                fetch('product_actions.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Product rejected successfully!');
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
        
        function viewProduct(productId) {
            window.open('view-product.php?id=' + productId, '_blank');
        }
    </script>
</body>
</html>
