<?php
// Require admin authentication
require_once 'admin_config.php';
$admin_id = requireAdmin();

// Get pagination parameters
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$per_page = 20;
$offset = ($page - 1) * $per_page;

// Get filter parameters
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$method_filter = isset($_GET['method']) ? $_GET['method'] : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

$conn = createConnection();

// Check if transactions table exists, if not show message to run database updates
$check_table = mysqli_query($conn, "SHOW TABLES LIKE 'transactions'");
if (mysqli_num_rows($check_table) == 0) {
    $show_setup_message = true;
    // Initialize empty arrays and default stats
    $transactions = [];
    $total_transactions = 0;
    $total_pages = 0;
    $stats = [
        'total_transactions' => 0,
        'successful_transactions' => 0,
        'failed_transactions' => 0,
        'pending_transactions' => 0,
        'total_revenue' => 0,
        'payment_methods_used' => 0
    ];
} else {
    $show_setup_message = false;
    
    // Build query with filters
    $where_conditions = [];
    $params = [];
    $types = '';
    
    if (!empty($status_filter)) {
        $where_conditions[] = "t.status = ?";
        $params[] = $status_filter;
        $types .= 's';
    }
    
    // Skip payment method filter since column doesn't exist in current table
    /*if (!empty($method_filter)) {
        $where_conditions[] = "t.payment_method = ?";
        $params[] = $method_filter;
        $types .= 's';
    }*/
    
    if (!empty($search)) {
        $where_conditions[] = "(t.reference LIKE ? OR o.id LIKE ?)";
        $search_param = '%' . $search . '%';
        $params[] = $search_param;
        $params[] = $search_param;
        $types .= 'ss';
    }
    
    $where_clause = '';
    if (!empty($where_conditions)) {
        $where_clause = 'WHERE ' . implode(' AND ', $where_conditions);
    }
    
    // Get total count for pagination
    $count_query = "SELECT COUNT(*) as total FROM transactions t 
                    JOIN orders o ON t.order_id = o.id 
                    $where_clause";
    
    if (!empty($params)) {
        $count_stmt = mysqli_prepare($conn, $count_query);
        mysqli_stmt_bind_param($count_stmt, $types, ...$params);
        mysqli_stmt_execute($count_stmt);
        $count_result = mysqli_stmt_get_result($count_stmt);
    } else {
        $count_result = mysqli_query($conn, $count_query);
    }
    
    $total_transactions = mysqli_fetch_assoc($count_result)['total'];
    $total_pages = ceil($total_transactions / $per_page);
    
    // Get transactions with pagination
    $transactions_query = "SELECT t.*, o.buyer_id, u.first_name, u.last_name
                           FROM transactions t 
                           JOIN orders o ON t.order_id = o.id 
                           JOIN users u ON o.buyer_id = u.id
                           $where_clause
                           ORDER BY t.created_at DESC 
                           LIMIT ? OFFSET ?";
    
    // Add pagination parameters
    $params[] = $per_page;
    $params[] = $offset;
    $types .= 'ii';
    
    if (!empty($where_conditions)) {
        $transactions_stmt = mysqli_prepare($conn, $transactions_query);
        mysqli_stmt_bind_param($transactions_stmt, $types, ...$params);
        mysqli_stmt_execute($transactions_stmt);
        $transactions_result = mysqli_stmt_get_result($transactions_stmt);
    } else {
        // Simple query without filters
        $transactions_query = "SELECT t.*, o.buyer_id, u.first_name, u.last_name
                               FROM transactions t 
                               JOIN orders o ON t.order_id = o.id 
                               JOIN users u ON o.buyer_id = u.id
                               ORDER BY t.created_at DESC 
                               LIMIT $per_page OFFSET $offset";
        $transactions_result = mysqli_query($conn, $transactions_query);
    }
    
    $transactions = mysqli_fetch_all($transactions_result, MYSQLI_ASSOC);
    
    // Get transaction statistics (check table and columns exist)
    $table_check_again = mysqli_query($conn, "SHOW TABLES LIKE 'transactions'");
    $has_required_columns = false;
    
    if (mysqli_num_rows($table_check_again) > 0) {
        // Check if required columns exist (use existing table structure)
        $column_checks = [
            mysqli_query($conn, "SHOW COLUMNS FROM transactions LIKE 'reference'"),
            mysqli_query($conn, "SHOW COLUMNS FROM transactions LIKE 'status'"),
            mysqli_query($conn, "SHOW COLUMNS FROM transactions LIKE 'amount'")
        ];
        
        $has_required_columns = true;
        foreach ($column_checks as $check) {
            if (mysqli_num_rows($check) == 0) {
                $has_required_columns = false;
                break;
            }
        }
    }
    
    if ($has_required_columns) {
        $stats_query = "SELECT 
                            COUNT(*) as total_transactions,
                            SUM(CASE WHEN status = 'success' THEN 1 ELSE 0 END) as successful_transactions,
                            SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed_transactions,
                            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_transactions,
                            SUM(CASE WHEN status = 'success' THEN amount ELSE 0 END) as total_revenue,
                            1 as payment_methods_used
                        FROM transactions";
        $stats_result = mysqli_query($conn, $stats_query);
        $stats = mysqli_fetch_assoc($stats_result);
    } else {
        // Table doesn't exist or missing required columns, use default stats and show setup message
        $show_setup_message = true;
        $transactions = [];
        $total_transactions = 0;
        $total_pages = 0;
        $stats = [
            'total_transactions' => 0,
            'successful_transactions' => 0,
            'failed_transactions' => 0,
            'pending_transactions' => 0,
            'total_revenue' => 0,
            'payment_methods_used' => 0
        ];
    }
}

closeConnection($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transactions - Farm2Door Admin</title>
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
        
        .setup-message {
            background: #fef3c7;
            border: 1px solid #f59e0b;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 24px;
            text-align: center;
        }
        
        .setup-message h3 {
            color: #92400e;
            margin: 0 0 12px 0;
        }
        
        .setup-message p {
            color: #78350f;
            margin: 0 0 16px 0;
        }
        
        .setup-message code {
            background: #fffbeb;
            padding: 2px 6px;
            border-radius: 4px;
            font-family: monospace;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            text-align: center;
        }
        
        .stat-value {
            font-size: 24px;
            font-weight: 700;
            color: #111827;
            margin: 0 0 4px 0;
        }
        
        .stat-label {
            color: #6b7280;
            font-size: 14px;
            margin: 0;
        }
        
        .filters-section {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            margin-bottom: 24px;
        }
        
        .filters-row {
            display: flex;
            gap: 16px;
            align-items: end;
            flex-wrap: wrap;
        }
        
        .filter-group {
            flex: 1;
            min-width: 150px;
        }
        
        .filter-group label {
            display: block;
            font-weight: 500;
            color: #374151;
            margin-bottom: 4px;
        }
        
        .filter-group select,
        .filter-group input {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 14px;
        }
        
        .btn-filter {
            background: #22c55e;
            color: white;
            padding: 8px 16px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            height: fit-content;
        }
        
        .btn-clear {
            background: #6b7280;
            color: white;
            padding: 8px 16px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            height: fit-content;
        }
        
        .transactions-table {
            background: white;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }
        
        .table-container {
            overflow-x: auto;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #f3f4f6;
        }
        
        th {
            background: #f9fafb;
            font-weight: 600;
            color: #374151;
        }
        
        tr:hover {
            background: #f9fafb;
        }
        
        .status-badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .status-success { background: #d1fae5; color: #065f46; }
        .status-failed { background: #fee2e2; color: #991b1b; }
        .status-pending { background: #fef3c7; color: #92400e; }
        .status-cancelled { background: #f3f4f6; color: #374151; }
        
        .method-badge {
            background: #e0f2fe;
            color: #0369a1;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
            margin-top: 20px;
            padding: 20px;
        }
        
        .pagination a,
        .pagination span {
            padding: 8px 12px;
            border: 1px solid #d1d5db;
            border-radius: 4px;
            text-decoration: none;
            color: #374151;
        }
        
        .pagination .current {
            background: #22c55e;
            color: white;
            border-color: #22c55e;
        }
        
        .pagination a:hover {
            background: #f3f4f6;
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
                <a href="orders.php" class="nav-item">🛒 Orders</a>
                <a href="transactions.php" class="nav-item active">💳 Transactions</a>
                <a href="reports.php" class="nav-item">📈 Reports</a>
                <a href="admins.php" class="nav-item">🔐 Admin Users</a>
                <a href="settings.php" class="nav-item">⚙️ Settings</a>
            </nav>
            
            <a href="logout.php" class="logout-btn">Sign Out</a>
        </div>
        
        <!-- Main Content -->
        <div class="admin-content">
            <div class="admin-header">
                <h1 class="page-title">Transactions</h1>
            </div>
            
            <?php if ($show_setup_message): ?>
                <!-- Setup Message -->
                <div class="setup-message">
                    <h3>⚠️ Database Setup Required</h3>
                    <p>The transactions table doesn't exist yet. Please run the database updates to enable transaction tracking:</p>
                    <p>Execute the SQL file: <code>admin/database_updates_orders.sql</code></p>
                    <p>This will create the necessary tables for transaction management and order tracking.</p>
                </div>
            <?php else: ?>
                
                <!-- Statistics -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-value"><?php echo number_format($stats['total_transactions']); ?></div>
                        <div class="stat-label">Total Transactions</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value"><?php echo number_format($stats['successful_transactions']); ?></div>
                        <div class="stat-label">Successful</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value"><?php echo number_format($stats['failed_transactions']); ?></div>
                        <div class="stat-label">Failed</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value"><?php echo number_format($stats['pending_transactions']); ?></div>
                        <div class="stat-label">Pending</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value">₵<?php echo number_format($stats['total_revenue'], 2); ?></div>
                        <div class="stat-label">Total Revenue</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value"><?php echo number_format($stats['payment_methods_used']); ?></div>
                        <div class="stat-label">Payment Methods</div>
                    </div>
                </div>
                
                <!-- Filters -->
                <div class="filters-section">
                    <form method="GET" class="filters-row">
                        <div class="filter-group">
                            <label for="status">Status Filter</label>
                            <select name="status" id="status">
                                <option value="">All Statuses</option>
                                <option value="success" <?php echo $status_filter === 'success' ? 'selected' : ''; ?>>Success</option>
                                <option value="failed" <?php echo $status_filter === 'failed' ? 'selected' : ''; ?>>Failed</option>
                                <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="cancelled" <?php echo $status_filter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                            </select>
                        </div>
                        <div class="filter-group">
                            <label for="method">Payment Method</label>
                            <select name="method" id="method">
                                <option value="">All Methods</option>
                                <option value="paystack" <?php echo $method_filter === 'paystack' ? 'selected' : ''; ?>>Paystack</option>
                                <option value="momo" <?php echo $method_filter === 'momo' ? 'selected' : ''; ?>>Mobile Money</option>
                                <option value="card" <?php echo $method_filter === 'card' ? 'selected' : ''; ?>>Card</option>
                                <option value="cash" <?php echo $method_filter === 'cash' ? 'selected' : ''; ?>>Cash</option>
                            </select>
                        </div>
                        <div class="filter-group">
                            <label for="search">Search</label>
                            <input type="text" name="search" id="search" placeholder="Transaction ref or order ID..." value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                        <div>
                            <button type="submit" class="btn-filter">Filter</button>
                            <a href="transactions.php" class="btn-clear">Clear</a>
                        </div>
                    </form>
                </div>
                
                <!-- Transactions Table -->
                <div class="transactions-table">
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>Transaction ID</th>
                                    <th>Order ID</th>
                                    <th>Customer</th>
                                    <th>Amount</th>
                                    <th>Method</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($transactions)): ?>
                                    <tr>
                                        <td colspan="7" style="text-align: center; padding: 40px; color: #6b7280;">
                                            No transactions found matching your criteria.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($transactions as $transaction): ?>
                                        <tr>
                                            <td><code><?php echo htmlspecialchars($transaction['reference']); ?></code></td>
                                            <td><strong>#<?php echo $transaction['order_id']; ?></strong></td>
                                            <td><?php echo htmlspecialchars($transaction['first_name'] . ' ' . $transaction['last_name']); ?></td>
                                            <td><strong>₵<?php echo number_format($transaction['amount'], 2); ?></strong></td>
                                            <td>
                                                <span class="method-badge">
                                                    Paystack
                                                </span>
                                            </td>
                                            <td>
                                                <span class="status-badge status-<?php echo $transaction['status']; ?>">
                                                    <?php echo ucfirst($transaction['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <small><?php echo date('M j, Y', strtotime($transaction['created_at'])); ?><br>
                                                <?php echo date('g:i A', strtotime($transaction['created_at'])); ?></small>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Pagination -->
                    <?php if (!$show_setup_message && $total_pages > 1): ?>
                        <div class="pagination">
                            <?php if ($page > 1): ?>
                                <a href="?page=<?php echo $page - 1; ?><?php echo !empty($status_filter) ? '&status=' . urlencode($status_filter) : ''; ?><?php echo !empty($method_filter) ? '&method=' . urlencode($method_filter) : ''; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>">← Previous</a>
                            <?php endif; ?>
                            
                            <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                                <?php if ($i == $page): ?>
                                    <span class="current"><?php echo $i; ?></span>
                                <?php else: ?>
                                    <a href="?page=<?php echo $i; ?><?php echo !empty($status_filter) ? '&status=' . urlencode($status_filter) : ''; ?><?php echo !empty($method_filter) ? '&method=' . urlencode($method_filter) : ''; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>"><?php echo $i; ?></a>
                                <?php endif; ?>
                            <?php endfor; ?>
                            
                            <?php if ($page < $total_pages): ?>
                                <a href="?page=<?php echo $page + 1; ?><?php echo !empty($status_filter) ? '&status=' . urlencode($status_filter) : ''; ?><?php echo !empty($method_filter) ? '&method=' . urlencode($method_filter) : ''; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>">Next →</a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
                
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
