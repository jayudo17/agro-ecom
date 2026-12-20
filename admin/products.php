<?php
// Require admin authentication
require_once 'admin_config.php';
$admin_id = requireAdmin();

// Get filter parameters
$status_filter = $_GET['status'] ?? 'all';
$search = $_GET['search'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$per_page = 20;
$offset = ($page - 1) * $per_page;

// Build query
$conn = createConnection();

$where_conditions = [];
$params = [];
$param_types = '';

if ($status_filter !== 'all') {
    $where_conditions[] = "p.approval_status = ?";
    $params[] = $status_filter;
    $param_types .= 's';
}

if (!empty($search)) {
    $where_conditions[] = "(p.name LIKE ? OR p.description LIKE ? OR CONCAT(u.first_name, ' ', u.last_name) LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $param_types .= 'sss';
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Get total count
$count_query = "SELECT COUNT(*) as total FROM products p JOIN users u ON p.user_id = u.id $where_clause";
if (!empty($params)) {
    $count_stmt = mysqli_prepare($conn, $count_query);
    mysqli_stmt_bind_param($count_stmt, $param_types, ...$params);
    mysqli_stmt_execute($count_stmt);
    $count_result = mysqli_stmt_get_result($count_stmt);
    $total_products = mysqli_fetch_assoc($count_result)['total'];
    mysqli_stmt_close($count_stmt);
} else {
    $total_products = mysqli_fetch_assoc(mysqli_query($conn, $count_query))['total'];
}

$total_pages = ceil($total_products / $per_page);

// Get products
$products_query = "SELECT p.*, u.first_name, u.last_name, u.email,
                          admin_u.first_name as admin_first_name, admin_u.last_name as admin_last_name
                   FROM products p 
                   JOIN users u ON p.user_id = u.id 
                   LEFT JOIN users admin_u ON p.approved_by = admin_u.id
                   $where_clause
                   ORDER BY p.created_at DESC 
                   LIMIT ? OFFSET ?";

$params[] = $per_page;
$params[] = $offset;
$param_types .= 'ii';

$products_stmt = mysqli_prepare($conn, $products_query);
mysqli_stmt_bind_param($products_stmt, $param_types, ...$params);
mysqli_stmt_execute($products_stmt);
$products_result = mysqli_stmt_get_result($products_stmt);
$products = mysqli_fetch_all($products_result, MYSQLI_ASSOC);
mysqli_stmt_close($products_stmt);

closeConnection($conn);

// Get status counts for tabs
$conn = createConnection();
$status_counts = [];
$status_query = "SELECT approval_status, COUNT(*) as count FROM products GROUP BY approval_status";
$status_result = mysqli_query($conn, $status_query);
while ($row = mysqli_fetch_assoc($status_result)) {
    $status_counts[$row['approval_status']] = $row['count'];
}
$status_counts['all'] = array_sum($status_counts);
closeConnection($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product Management - Farm2Door Admin</title>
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
            color: #efefefff;
        }
        
        .sidebar-nav {
            padding: 24px 12px;
        }
        
        .nav-item {
            display: block;
            padding: 12px 24px;
            color: #ffffffff;
            text-decoration: none;
            transition: all 0.2s;
            border-left: 3px solid transparent;
        }
        
        .nav-item:hover {
            background: #374151;
            color: white;
            border-left-color: #00ff5eff;
        }
        
        .nav-item.active {
            background: #374151;
            color: #00ff5eff;
            border-left-color: #00ff5eff;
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
        
        .filters-section {
            background: white;
            padding: 24px;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            margin-bottom: 24px;
        }
        
        .status-tabs {
            display: flex;
            gap: 8px;
            margin-bottom: 16px;
            flex-wrap: wrap;
        }
        
        .status-tab {
            padding: 8px 16px;
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            text-decoration: none;
            color: #6b7280;
            font-size: 14px;
            transition: all 0.2s;
        }
        
        .status-tab.active {
            background: #22c55e;
            color: white;
            border-color: #22c55e;
        }
        
        .status-tab:hover {
            border-color: #22c55e;
            color: #22c55e;
        }
        
        .search-form {
            display: flex;
            gap: 12px;
            align-items: center;
        }
        
        .search-input {
            flex: 1;
            max-width: 300px;
            padding: 10px 12px;
            border: 1px solid #e5e7eb;
            border-radius: 6px;
        }
        
        .search-btn {
            padding: 10px 20px;
            background: #22c55e;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
        }
        
        .products-section {
            background: white;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }
        
        .products-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .products-table th {
            padding: 16px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
            font-weight: 600;
            color: #374151;
            background: #f9fafb;
        }
        
        .products-table td {
            padding: 16px;
            border-bottom: 1px solid #f3f4f6;
            vertical-align: top;
        }
        
        .product-info {
            display: flex;
            gap: 12px;
            align-items: flex-start;
        }
        
        .product-image {
            width: 60px;
            height: 60px;
            border-radius: 6px;
            object-fit: cover;
            background: #f3f4f6;
        }
        
        .product-details h4 {
            margin: 0 0 4px 0;
            font-weight: 600;
            color: #111827;
        }
        
        .product-meta {
            font-size: 14px;
            color: #6b7280;
            margin: 0;
        }
        
        .status-badge {
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .status-pending {
            background: #fef3c7;
            color: #92400e;
        }
        
        .status-approved {
            background: #d1fae5;
            color: #065f46;
        }
        
        .status-rejected {
            background: #fee2e2;
            color: #991b1b;
        }
        
        .action-buttons {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        
        .btn {
            padding: 6px 12px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        
        .btn-approve {
            background: #22c55e;
            color: white;
        }
        
        .btn-reject {
            background: #ef4444;
            color: white;
        }
        
        .btn-view {
            background: #6b7280;
            color: white;
        }
        
        .pagination {
            padding: 20px;
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
        }
        
        .pagination a {
            padding: 8px 12px;
            border: 1px solid #e5e7eb;
            border-radius: 4px;
            text-decoration: none;
            color: #6b7280;
        }
        
        .pagination a.active {
            background: #22c55e;
            color: white;
            border-color: #22c55e;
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
        
        .empty-state {
            text-align: center;
            padding: 48px 24px;
            color: #6b7280;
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
                <a href="products.php" class="nav-item active">📦 Products</a>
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
                <h1 class="page-title">Product Management</h1>
            </div>
            
            <!-- Filters Section -->
            <div class="filters-section">
                <div class="status-tabs">
                    <a href="?status=all&search=<?php echo urlencode($search); ?>" 
                       class="status-tab <?php echo $status_filter === 'all' ? 'active' : ''; ?>">
                        All Products (<?php echo $status_counts['all'] ?? 0; ?>)
                    </a>
                    <a href="?status=pending&search=<?php echo urlencode($search); ?>" 
                       class="status-tab <?php echo $status_filter === 'pending' ? 'active' : ''; ?>">
                        Pending (<?php echo $status_counts['pending'] ?? 0; ?>)
                    </a>
                    <a href="?status=approved&search=<?php echo urlencode($search); ?>" 
                       class="status-tab <?php echo $status_filter === 'approved' ? 'active' : ''; ?>">
                        Approved (<?php echo $status_counts['approved'] ?? 0; ?>)
                    </a>
                    <a href="?status=rejected&search=<?php echo urlencode($search); ?>" 
                       class="status-tab <?php echo $status_filter === 'rejected' ? 'active' : ''; ?>">
                        Rejected (<?php echo $status_counts['rejected'] ?? 0; ?>)
                    </a>
                </div>
                
                <form method="GET" class="search-form">
                    <input type="hidden" name="status" value="<?php echo htmlspecialchars($status_filter); ?>">
                    <input 
                        type="text" 
                        name="search" 
                        placeholder="Search products or sellers..." 
                        value="<?php echo htmlspecialchars($search); ?>"
                        class="search-input"
                    >
                    <button type="submit" class="search-btn">Search</button>
                </form>
            </div>
            
            <!-- Products Section -->
            <div class="products-section">
                <?php if (count($products) > 0): ?>
                    <table class="products-table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Seller</th>
                                <th>Price</th>
                                <th>Status</th>
                                <th>Submitted</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($products as $product): 
                                // Get first image
                                $images = !empty($product['image']) ? json_decode($product['image'], true) : [];
                                $first_image = is_array($images) && !empty($images) ? $images[0] : null;
                            ?>
                                <tr>
                                    <td>
                                        <div class="product-info">
                                            <?php if ($first_image && file_exists("../$first_image")): ?>
                                                <img src="../<?php echo htmlspecialchars($first_image); ?>" 
                                                     alt="Product" class="product-image">
                                            <?php else: ?>
                                                <div class="product-image" style="background: #e5e7eb; display: flex; align-items: center; justify-content: center; color: #9ca3af;">
                                                    📦
                                                </div>
                                            <?php endif; ?>
                                            <div class="product-details">
                                                <h4><?php echo htmlspecialchars($product['name']); ?></h4>
                                                <p class="product-meta">
                                                    <?php echo htmlspecialchars(substr($product['description'], 0, 80)) . (strlen($product['description']) > 80 ? '...' : ''); ?>
                                                </p>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($product['first_name'] . ' ' . $product['last_name']); ?></strong><br>
                                        <small style="color: #6b7280;"><?php echo htmlspecialchars($product['email']); ?></small>
                                    </td>
                                    <td>
                                        <strong>₵<?php echo number_format($product['price'], 2); ?></strong><br>
                                        <small style="color: #6b7280;">Qty: <?php echo $product['quantity']; ?></small>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?php echo $product['approval_status']; ?>">
                                            <?php echo ucfirst($product['approval_status']); ?>
                                        </span>
                                        <?php if ($product['approved_by']): ?>
                                            <br><small style="color: #6b7280;">
                                                by <?php echo htmlspecialchars($product['admin_first_name'] . ' ' . $product['admin_last_name']); ?>
                                            </small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php echo date('M j, Y', strtotime($product['created_at'])); ?><br>
                                        <small style="color: #6b7280;"><?php echo date('g:i A', strtotime($product['created_at'])); ?></small>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <?php if ($product['approval_status'] === 'pending'): ?>
                                                <button class="btn btn-approve" onclick="approveProduct(<?php echo $product['id']; ?>)">
                                                    ✓ Approve
                                                </button>
                                                <button class="btn btn-reject" onclick="rejectProduct(<?php echo $product['id']; ?>)">
                                                    ✗ Reject
                                                </button>
                                            <?php endif; ?>
                                            <a href="view-product.php?id=<?php echo $product['id']; ?>" class="btn btn-view" target="_blank">
                                                👁 View
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    
                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                        <div class="pagination">
                            <?php if ($page > 1): ?>
                                <a href="?status=<?php echo urlencode($status_filter); ?>&search=<?php echo urlencode($search); ?>&page=<?php echo $page - 1; ?>">« Previous</a>
                            <?php endif; ?>
                            
                            <?php
                            $start_page = max(1, $page - 2);
                            $end_page = min($total_pages, $page + 2);
                            
                            for ($i = $start_page; $i <= $end_page; $i++): ?>
                                <a href="?status=<?php echo urlencode($status_filter); ?>&search=<?php echo urlencode($search); ?>&page=<?php echo $i; ?>"
                                   class="<?php echo $i === $page ? 'active' : ''; ?>">
                                    <?php echo $i; ?>
                                </a>
                            <?php endfor; ?>
                            
                            <?php if ($page < $total_pages): ?>
                                <a href="?status=<?php echo urlencode($status_filter); ?>&search=<?php echo urlencode($search); ?>&page=<?php echo $page + 1; ?>">Next »</a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                    
                <?php else: ?>
                    <div class="empty-state">
                        <p>No products found.</p>
                    </div>
                <?php endif; ?>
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
    </script>
</body>
</html>
