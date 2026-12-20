<?php
// Require admin authentication
require_once 'admin_config.php';
$admin_id = requireAdmin();

$success_message = '';
$error_message = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'suspend_user':
                $user_id = intval($_POST['user_id']);
                $reason = trim($_POST['reason']);
                
                if ($user_id > 0 && !empty($reason)) {
                    if (suspendUser($user_id, $admin_id, $reason)) {
                        $success_message = "User suspended successfully.";
                    } else {
                        $error_message = "Failed to suspend user.";
                    }
                } else {
                    $error_message = "Invalid user ID or empty reason.";
                }
                break;
                
            case 'unsuspend_user':
                $user_id = intval($_POST['user_id']);
                
                if ($user_id > 0) {
                    if (unsuspendUser($user_id)) {
                        $success_message = "User unsuspended successfully.";
                    } else {
                        $error_message = "Failed to unsuspend user.";
                    }
                } else {
                    $error_message = "Invalid user ID.";
                }
                break;
        }
    }
}

// Get filter parameters
$user_type_filter = $_GET['user_type'] ?? 'all';
$status_filter = $_GET['status'] ?? 'all';
$search = $_GET['search'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$per_page = 20;
$offset = ($page - 1) * $per_page;

// Build query
$conn = createConnection();

// Check if is_suspended column exists
$column_check = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'is_suspended'");
$has_suspension_column = mysqli_num_rows($column_check) > 0;

$where_conditions = ["u.user_type != 'admin'"];
$params = [];
$param_types = '';

if ($user_type_filter !== 'all') {
    $where_conditions[] = "u.user_type = ?";
    $params[] = $user_type_filter;
    $param_types .= 's';
}

if ($has_suspension_column) {
    if ($status_filter === 'suspended') {
        $where_conditions[] = "u.is_suspended = 1";
    } elseif ($status_filter === 'active') {
        $where_conditions[] = "u.is_suspended = 0 AND u.is_active = 1";
    } elseif ($status_filter === 'inactive') {
        $where_conditions[] = "u.is_active = 0";
    }
} else {
    if ($status_filter === 'active') {
        $where_conditions[] = "u.is_active = 1";
    } elseif ($status_filter === 'inactive') {
        $where_conditions[] = "u.is_active = 0";
    }
}

if (!empty($search)) {
    $where_conditions[] = "(u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $param_types .= 'sss';
}

$where_clause = "WHERE " . implode(" AND ", $where_conditions);

// Get total count
$count_query = "SELECT COUNT(*) as total FROM users u $where_clause";
if (!empty($params)) {
    $count_stmt = mysqli_prepare($conn, $count_query);
    mysqli_stmt_bind_param($count_stmt, $param_types, ...$params);
    mysqli_stmt_execute($count_stmt);
    $count_result = mysqli_stmt_get_result($count_stmt);
    $total_users = mysqli_fetch_assoc($count_result)['total'];
    mysqli_stmt_close($count_stmt);
} else {
    $total_users = mysqli_fetch_assoc(mysqli_query($conn, $count_query))['total'];
}

$total_pages = ceil($total_users / $per_page);

// Get users
if ($has_suspension_column) {
    $users_query = "SELECT u.*, suspended_by_user.first_name as suspended_by_name 
                    FROM users u 
                    LEFT JOIN users suspended_by_user ON u.suspended_by = suspended_by_user.id 
                    $where_clause
                    ORDER BY u.created_at DESC 
                    LIMIT ? OFFSET ?";
} else {
    $users_query = "SELECT u.*, '' as suspended_by_name, 0 as is_suspended, NULL as suspension_reason, NULL as suspended_at, NULL as suspended_by
                    FROM users u 
                    $where_clause
                    ORDER BY u.created_at DESC 
                    LIMIT ? OFFSET ?";
}

$params[] = $per_page;
$params[] = $offset;
$param_types .= 'ii';

$users_stmt = mysqli_prepare($conn, $users_query);
mysqli_stmt_bind_param($users_stmt, $param_types, ...$params);
mysqli_stmt_execute($users_stmt);
$users_result = mysqli_stmt_get_result($users_stmt);
$users = mysqli_fetch_all($users_result, MYSQLI_ASSOC);
mysqli_stmt_close($users_stmt);

// Get user statistics
if ($has_suspension_column) {
    $stats_query = "SELECT 
        COUNT(*) as total_users,
        SUM(CASE WHEN user_type = 'buyer' THEN 1 ELSE 0 END) as buyers,
        SUM(CASE WHEN user_type = 'seller' THEN 1 ELSE 0 END) as sellers,
        SUM(CASE WHEN is_suspended = 1 THEN 1 ELSE 0 END) as suspended_users
        FROM users WHERE user_type != 'admin'";
} else {
    $stats_query = "SELECT 
        COUNT(*) as total_users,
        SUM(CASE WHEN user_type = 'buyer' THEN 1 ELSE 0 END) as buyers,
        SUM(CASE WHEN user_type = 'seller' THEN 1 ELSE 0 END) as sellers,
        0 as suspended_users
        FROM users WHERE user_type != 'admin'";
}
$stats_result = mysqli_query($conn, $stats_query);
$user_stats = mysqli_fetch_assoc($stats_result);

closeConnection($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - Farm2Door Admin</title>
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
            margin-bottom: 4px;
        }
        
        .stat-label {
            color: #6b7280;
            font-size: 14px;
        }
        
        .filters-section {
            background: white;
            padding: 24px;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            margin-bottom: 24px;
        }
        
        .filter-tabs {
            display: flex;
            gap: 8px;
            margin-bottom: 16px;
            flex-wrap: wrap;
        }
        
        .filter-tab {
            padding: 8px 16px;
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            text-decoration: none;
            color: #6b7280;
            font-size: 14px;
            transition: all 0.2s;
        }
        
        .filter-tab.active {
            background: #22c55e;
            color: white;
            border-color: #22c55e;
        }
        
        .search-form {
            display: flex;
            gap: 12px;
            align-items: center;
            flex-wrap: wrap;
        }
        
        .search-input {
            flex: 1;
            min-width: 200px;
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
        
        .users-section {
            background: white;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }
        
        .users-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .users-table th {
            padding: 16px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
            font-weight: 600;
            color: #374151;
            background: #f9fafb;
        }
        
        .users-table td {
            padding: 16px;
            border-bottom: 1px solid #f3f4f6;
            vertical-align: top;
        }
        
        .status-badge {
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .status-active {
            background: #d1fae5;
            color: #065f46;
        }
        
        .status-suspended {
            background: #fee2e2;
            color: #991b1b;
        }
        
        .status-inactive {
            background: #f3f4f6;
            color: #6b7280;
        }
        
        .user-type-badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .user-type-buyer {
            background: #dbeafe;
            color: #1e40af;
        }
        
        .user-type-seller {
            background: #fef3c7;
            color: #92400e;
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
        
        .btn-suspend {
            background: #ef4444;
            color: white;
        }
        
        .btn-unsuspend {
            background: #22c55e;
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
        
        .message {
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 16px;
        }
        
        .message.success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }
        
        .message.error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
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
                <a href="products.php" class="nav-item">📦 Products</a>
                <a href="users.php" class="nav-item active">👥 Users</a>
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
                <h1 class="page-title">User Management</h1>
            </div>
            
            <?php if (!empty($success_message)): ?>
                <div class="message success">
                    <?php echo htmlspecialchars($success_message); ?>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($error_message)): ?>
                <div class="message error">
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>
            
            <!-- User Statistics -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-value"><?php echo number_format($user_stats['total_users']); ?></div>
                    <div class="stat-label">Total Users</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?php echo number_format($user_stats['buyers']); ?></div>
                    <div class="stat-label">Buyers</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?php echo number_format($user_stats['sellers']); ?></div>
                    <div class="stat-label">Sellers</div>
                </div>
                <?php if ($has_suspension_column): ?>
                    <div class="stat-card">
                        <div class="stat-value"><?php echo number_format($user_stats['suspended_users']); ?></div>
                        <div class="stat-label">Suspended</div>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Filters Section -->
            <div class="filters-section">
                <div class="filter-tabs">
                    <a href="?user_type=all&status=<?php echo urlencode($status_filter); ?>&search=<?php echo urlencode($search); ?>" 
                       class="filter-tab <?php echo $user_type_filter === 'all' ? 'active' : ''; ?>">
                        All Users
                    </a>
                    <a href="?user_type=buyer&status=<?php echo urlencode($status_filter); ?>&search=<?php echo urlencode($search); ?>" 
                       class="filter-tab <?php echo $user_type_filter === 'buyer' ? 'active' : ''; ?>">
                        Buyers
                    </a>
                    <a href="?user_type=seller&status=<?php echo urlencode($status_filter); ?>&search=<?php echo urlencode($search); ?>" 
                       class="filter-tab <?php echo $user_type_filter === 'seller' ? 'active' : ''; ?>">
                        Sellers
                    </a>
                    <a href="?user_type=<?php echo urlencode($user_type_filter); ?>&status=active&search=<?php echo urlencode($search); ?>" 
                       class="filter-tab <?php echo $status_filter === 'active' ? 'active' : ''; ?>">
                        Active
                    </a>
                    <?php if ($has_suspension_column): ?>
                        <a href="?user_type=<?php echo urlencode($user_type_filter); ?>&status=suspended&search=<?php echo urlencode($search); ?>" 
                           class="filter-tab <?php echo $status_filter === 'suspended' ? 'active' : ''; ?>">
                            Suspended
                        </a>
                    <?php endif; ?>
                </div>
                
                <form method="GET" class="search-form">
                    <input type="hidden" name="user_type" value="<?php echo htmlspecialchars($user_type_filter); ?>">
                    <input type="hidden" name="status" value="<?php echo htmlspecialchars($status_filter); ?>">
                    <input 
                        type="text" 
                        name="search" 
                        placeholder="Search users..." 
                        value="<?php echo htmlspecialchars($search); ?>"
                        class="search-input"
                    >
                    <button type="submit" class="search-btn">Search</button>
                </form>
            </div>
            
            <!-- Users Section -->
            <div class="users-section">
                <?php if (count($users) > 0): ?>
                    <table class="users-table">
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Type</th>
                                <th>Contact</th>
                                <th>Location</th>
                                <th>Status</th>
                                <th>Joined</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td>
                                        <div>
                                            <strong><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></strong>
                                            <?php if (!empty($user['description'])): ?>
                                                <br><small style="color: #6b7280;"><?php echo htmlspecialchars(substr($user['description'], 0, 60)) . (strlen($user['description']) > 60 ? '...' : ''); ?></small>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="user-type-badge user-type-<?php echo $user['user_type']; ?>">
                                            <?php echo ucfirst($user['user_type']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div>
                                            <?php echo htmlspecialchars($user['email']); ?><br>
                                            <small style="color: #6b7280;"><?php echo htmlspecialchars($user['phone']); ?></small>
                                        </div>
                                    </td>
                                    <td>
                                        <small><?php echo htmlspecialchars($user['city'] . ', ' . $user['region']); ?></small>
                                    </td>
                                    <td>
                                        <?php if ($has_suspension_column && $user['is_suspended']): ?>
                                            <span class="status-badge status-suspended">Suspended</span>
                                            <?php if ($user['suspended_by_name']): ?>
                                                <br><small style="color: #6b7280;">by <?php echo htmlspecialchars($user['suspended_by_name']); ?></small>
                                            <?php endif; ?>
                                            <?php if ($user['suspension_reason']): ?>
                                                <br><small style="color: #ef4444;" title="<?php echo htmlspecialchars($user['suspension_reason']); ?>">
                                                    <?php echo htmlspecialchars(substr($user['suspension_reason'], 0, 30)) . (strlen($user['suspension_reason']) > 30 ? '...' : ''); ?>
                                                </small>
                                            <?php endif; ?>
                                        <?php elseif ($user['is_active']): ?>
                                            <span class="status-badge status-active">Active</span>
                                        <?php else: ?>
                                            <span class="status-badge status-inactive">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php echo date('M j, Y', strtotime($user['created_at'])); ?><br>
                                        <small style="color: #6b7280;"><?php echo date('g:i A', strtotime($user['created_at'])); ?></small>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <?php if ($has_suspension_column): ?>
                                                <?php if ($user['is_suspended']): ?>
                                                    <button class="btn btn-unsuspend" onclick="unsuspendUser(<?php echo $user['id']; ?>)">
                                                        ✓ Unsuspend
                                                    </button>
                                                <?php else: ?>
                                                    <button class="btn btn-suspend" onclick="suspendUser(<?php echo $user['id']; ?>)">
                                                        ⏸ Suspend
                                                    </button>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span class="text-muted">No suspension features</span>
                                            <?php endif; ?>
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
                                <a href="?user_type=<?php echo urlencode($user_type_filter); ?>&status=<?php echo urlencode($status_filter); ?>&search=<?php echo urlencode($search); ?>&page=<?php echo $page - 1; ?>">« Previous</a>
                            <?php endif; ?>
                            
                            <?php
                            $start_page = max(1, $page - 2);
                            $end_page = min($total_pages, $page + 2);
                            
                            for ($i = $start_page; $i <= $end_page; $i++): ?>
                                <a href="?user_type=<?php echo urlencode($user_type_filter); ?>&status=<?php echo urlencode($status_filter); ?>&search=<?php echo urlencode($search); ?>&page=<?php echo $i; ?>"
                                   class="<?php echo $i === $page ? 'active' : ''; ?>">
                                    <?php echo $i; ?>
                                </a>
                            <?php endfor; ?>
                            
                            <?php if ($page < $total_pages): ?>
                                <a href="?user_type=<?php echo urlencode($user_type_filter); ?>&status=<?php echo urlencode($status_filter); ?>&search=<?php echo urlencode($search); ?>&page=<?php echo $page + 1; ?>">Next »</a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                    
                <?php else: ?>
                    <div class="empty-state">
                        <p>No users found.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script>
        function suspendUser(userId) {
            const reason = prompt('Please provide a reason for suspension:');
            
            if (reason && reason.trim() !== '') {
                const form = document.createElement('form');
                form.method = 'POST';
                form.style.display = 'none';
                
                const actionInput = document.createElement('input');
                actionInput.name = 'action';
                actionInput.value = 'suspend_user';
                
                const userIdInput = document.createElement('input');
                userIdInput.name = 'user_id';
                userIdInput.value = userId;
                
                const reasonInput = document.createElement('input');
                reasonInput.name = 'reason';
                reasonInput.value = reason;
                
                form.appendChild(actionInput);
                form.appendChild(userIdInput);
                form.appendChild(reasonInput);
                
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        function unsuspendUser(userId) {
            if (confirm('Are you sure you want to unsuspend this user?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.style.display = 'none';
                
                const actionInput = document.createElement('input');
                actionInput.name = 'action';
                actionInput.value = 'unsuspend_user';
                
                const userIdInput = document.createElement('input');
                userIdInput.name = 'user_id';
                userIdInput.value = userId;
                
                form.appendChild(actionInput);
                form.appendChild(userIdInput);
                
                document.body.appendChild(form);
                form.submit();
            }
        }
    </script>
</body>
</html>
