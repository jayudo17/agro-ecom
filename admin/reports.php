<?php
// Require admin authentication
require_once 'admin_config.php';
$admin_id = requireAdmin();

$conn = createConnection();

// Get report parameters
$report_type = $_GET['type'] ?? 'overview';
$date_range = $_GET['range'] ?? '30';
$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';

// Calculate date range
if ($start_date && $end_date) {
    $user_date_condition = "DATE(u.created_at) BETWEEN '$start_date' AND '$end_date'";
    $order_date_condition = "DATE(o.order_date) BETWEEN '$start_date' AND '$end_date'";
    $general_order_date_condition = "DATE(order_date) BETWEEN '$start_date' AND '$end_date'";
    $general_date_condition = "DATE(created_at) BETWEEN '$start_date' AND '$end_date'";
} else {
    $days_ago = date('Y-m-d', strtotime("-$date_range days"));
    $user_date_condition = "DATE(u.created_at) >= '$days_ago'";
    $order_date_condition = "DATE(o.order_date) >= '$days_ago'";
    $general_order_date_condition = "DATE(order_date) >= '$days_ago'";
    $general_date_condition = "DATE(created_at) >= '$days_ago'";
}

// Generate reports based on type
switch ($report_type) {
    case 'sales':
        // Sales report
        $sales_query = "SELECT 
                            DATE(o.order_date) as order_date,
                            COUNT(*) as orders_count,
                            SUM(o.total_price) as total_revenue,
                            AVG(o.total_price) as avg_order_value,
                            COUNT(DISTINCT o.buyer_id) as unique_customers
                        FROM orders o 
                        WHERE o.status != 'cancelled' AND $order_date_condition
                        GROUP BY DATE(o.order_date) 
                        ORDER BY order_date DESC";
        $sales_result = mysqli_query($conn, $sales_query);
        $sales_data = mysqli_fetch_all($sales_result, MYSQLI_ASSOC);
        
        $total_revenue = array_sum(array_column($sales_data, 'total_revenue'));
        $total_orders = array_sum(array_column($sales_data, 'orders_count'));
        break;
        
    case 'products':
        // Product performance report
        $products_query = "SELECT 
                               p.id, p.name, p.price,
                               u.first_name, u.last_name,
                               COUNT(oi.id) as times_sold,
                               SUM(oi.quantity) as total_quantity_sold,
                               SUM(oi.total_price) as total_revenue,
                               AVG(r.rating) as avg_rating
                           FROM products p
                           JOIN users u ON p.user_id = u.id
                           LEFT JOIN order_items oi ON p.id = oi.product_id
                           LEFT JOIN orders o ON oi.order_id = o.id AND o.status != 'cancelled'
                           LEFT JOIN reviews r ON p.id = r.product_id
                           WHERE p.approval_status = 'approved'
                           GROUP BY p.id
                           HAVING times_sold > 0
                           ORDER BY total_revenue DESC
                           LIMIT 50";
        $products_result = mysqli_query($conn, $products_query);
        $products_data = mysqli_fetch_all($products_result, MYSQLI_ASSOC);
        break;
        
    case 'users':
        // User activity report
        $users_query = "SELECT 
                            u.id, u.first_name, u.last_name, u.email, u.user_type,
                            u.created_at as join_date,
                            COUNT(DISTINCT CASE WHEN u.user_type = 'buyer' THEN o.id END) as orders_placed,
                            SUM(CASE WHEN u.user_type = 'buyer' THEN o.total_price ELSE 0 END) as total_spent,
                            COUNT(CASE WHEN u.user_type = 'seller' THEN p.id END) as products_listed,
                            COUNT(CASE WHEN u.user_type = 'seller' AND p.approval_status = 'approved' THEN p.id END) as approved_products
                        FROM users u
                        LEFT JOIN orders o ON u.id = o.buyer_id AND o.status != 'cancelled' AND $order_date_condition
                        LEFT JOIN products p ON u.id = p.user_id
                        WHERE u.user_type != 'admin' AND $user_date_condition
                        GROUP BY u.id
                        ORDER BY u.created_at DESC";
        $users_result = mysqli_query($conn, $users_query);
        $users_data = mysqli_fetch_all($users_result, MYSQLI_ASSOC);
        break;
        
    default: // overview
        // Overview statistics
        $overview_stats = [];
        
        // Revenue trends
        $revenue_query = "SELECT 
                              DATE(order_date) as date,
                              SUM(total_price) as revenue
                          FROM orders 
                          WHERE status != 'cancelled' AND $general_order_date_condition
                          GROUP BY DATE(order_date)
                          ORDER BY date ASC";
        $revenue_result = mysqli_query($conn, $revenue_query);
        $overview_stats['revenue_trend'] = mysqli_fetch_all($revenue_result, MYSQLI_ASSOC);
        
        // Order status distribution
        $status_query = "SELECT status, COUNT(*) as count 
                         FROM orders 
                         WHERE $general_order_date_condition
                         GROUP BY status";
        $status_result = mysqli_query($conn, $status_query);
        $overview_stats['order_status'] = mysqli_fetch_all($status_result, MYSQLI_ASSOC);
        
        // Top performing products
        $top_products_query = "SELECT 
                                   p.name, 
                                   SUM(oi.quantity) as total_sold,
                                   SUM(oi.total_price) as revenue
                               FROM products p
                               JOIN order_items oi ON p.id = oi.product_id
                               JOIN orders o ON oi.order_id = o.id
                               WHERE o.status != 'cancelled' AND $order_date_condition
                               GROUP BY p.id
                               ORDER BY revenue DESC
                               LIMIT 10";
        $top_products_result = mysqli_query($conn, $top_products_query);
        $overview_stats['top_products'] = mysqli_fetch_all($top_products_result, MYSQLI_ASSOC);
        
        // User registrations
        $registrations_query = "SELECT 
                                    DATE(created_at) as date,
                                    COUNT(*) as new_users
                                FROM users 
                                WHERE user_type != 'admin' AND $general_date_condition
                                GROUP BY DATE(created_at)
                                ORDER BY date ASC";
        $registrations_result = mysqli_query($conn, $registrations_query);
        $overview_stats['user_registrations'] = mysqli_fetch_all($registrations_result, MYSQLI_ASSOC);
        break;
}

closeConnection($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Farm2Door Admin</title>
    <link rel="stylesheet" href="../assets/fonts/inter.css">
    <link rel="stylesheet" href="../styles/styles.css?v=<?php echo time(); ?>">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
        
        .report-controls {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            margin-bottom: 24px;
        }
        
        .controls-row {
            display: flex;
            gap: 16px;
            align-items: end;
            flex-wrap: wrap;
        }
        
        .control-group {
            flex: 1;
            min-width: 150px;
        }
        
        .control-group label {
            display: block;
            font-weight: 500;
            color: #374151;
            margin-bottom: 4px;
        }
        
        .control-group select,
        .control-group input {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 14px;
        }
        
        .btn-generate {
            background: #22c55e;
            color: white;
            padding: 8px 16px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            height: fit-content;
        }
        
        .btn-export {
            background: #3b82f6;
            color: white;
            padding: 8px 16px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            height: fit-content;
            text-decoration: none;
        }
        
        .report-tabs {
            display: flex;
            gap: 2px;
            margin-bottom: 24px;
        }
        
        .tab-link {
            padding: 12px 20px;
            background: white;
            color: #6b7280;
            text-decoration: none;
            border-radius: 8px 8px 0 0;
            border: 1px solid #e5e7eb;
            border-bottom: none;
            transition: all 0.2s;
        }
        
        .tab-link.active {
            background: #22c55e;
            color: white;
            border-color: #22c55e;
        }
        
        .report-content {
            background: white;
            border-radius: 0 8px 8px 8px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            padding: 24px;
        }
        
        .chart-container {
            margin: 20px 0;
            height: 300px;
        }
        
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        
        .data-table th,
        .data-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #f3f4f6;
        }
        
        .data-table th {
            background: #f9fafb;
            font-weight: 600;
            color: #374151;
        }
        
        .data-table tr:hover {
            background: #f9fafb;
        }
        
        .metric-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }
        
        .metric-card {
            background: #f9fafb;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
        }
        
        .metric-value {
            font-size: 24px;
            font-weight: 700;
            color: #111827;
            margin: 0 0 4px 0;
        }
        
        .metric-label {
            color: #6b7280;
            font-size: 14px;
            margin: 0;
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
                <a href="transactions.php" class="nav-item">💳 Transactions</a>
                <a href="reports.php" class="nav-item active">📈 Reports</a>
                <a href="admins.php" class="nav-item">🔐 Admin Users</a>
                <a href="settings.php" class="nav-item">⚙️ Settings</a>
            </nav>
            
            <a href="logout.php" class="logout-btn">Sign Out</a>
        </div>
        
        <!-- Main Content -->
        <div class="admin-content">
            <div class="admin-header">
                <h1 class="page-title">Analytics & Reports</h1>
            </div>
            
            <!-- Report Controls -->
            <div class="report-controls">
                <form method="GET" class="controls-row">
                    <div class="control-group">
                        <label for="type">Report Type</label>
                        <select name="type" id="type">
                            <option value="overview" <?php echo $report_type === 'overview' ? 'selected' : ''; ?>>Overview</option>
                            <option value="sales" <?php echo $report_type === 'sales' ? 'selected' : ''; ?>>Sales Report</option>
                            <option value="products" <?php echo $report_type === 'products' ? 'selected' : ''; ?>>Product Performance</option>
                            <option value="users" <?php echo $report_type === 'users' ? 'selected' : ''; ?>>User Activity</option>
                        </select>
                    </div>
                    <div class="control-group">
                        <label for="range">Date Range</label>
                        <select name="range" id="range">
                            <option value="7" <?php echo $date_range === '7' ? 'selected' : ''; ?>>Last 7 Days</option>
                            <option value="30" <?php echo $date_range === '30' ? 'selected' : ''; ?>>Last 30 Days</option>
                            <option value="90" <?php echo $date_range === '90' ? 'selected' : ''; ?>>Last 90 Days</option>
                            <option value="365" <?php echo $date_range === '365' ? 'selected' : ''; ?>>Last Year</option>
                            <option value="custom">Custom Range</option>
                        </select>
                    </div>
                    <div class="control-group" id="custom-dates" style="display: none;">
                        <label for="start_date">Start Date</label>
                        <input type="date" name="start_date" id="start_date" value="<?php echo htmlspecialchars($start_date); ?>">
                    </div>
                    <div class="control-group" id="custom-dates-end" style="display: none;">
                        <label for="end_date">End Date</label>
                        <input type="date" name="end_date" id="end_date" value="<?php echo htmlspecialchars($end_date); ?>">
                    </div>
                    <div>
                        <button type="submit" class="btn-generate">Generate Report</button>
                        <a href="#" class="btn-export" onclick="exportReport()">Export CSV</a>
                    </div>
                </form>
            </div>
            
            <!-- Report Content -->
            <div class="report-content">
                <?php if ($report_type === 'sales'): ?>
                    <h2>Sales Report</h2>
                    <?php if (!empty($sales_data)): ?>
                        <div class="metric-cards">
                            <div class="metric-card">
                                <div class="metric-value">₵<?php echo number_format($total_revenue ?? 0, 2); ?></div>
                                <div class="metric-label">Total Revenue</div>
                            </div>
                            <div class="metric-card">
                                <div class="metric-value"><?php echo number_format($total_orders ?? 0); ?></div>
                                <div class="metric-label">Total Orders</div>
                            </div>
                            <div class="metric-card">
                                <div class="metric-value">₵<?php echo number_format(($total_revenue ?? 0) / max(1, $total_orders ?? 1), 2); ?></div>
                                <div class="metric-label">Average Order Value</div>
                            </div>
                        </div>
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Orders</th>
                                    <th>Revenue</th>
                                    <th>Avg Order Value</th>
                                    <th>Unique Customers</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($sales_data as $row): ?>
                                    <tr>
                                        <td><?php echo date('M j, Y', strtotime($row['order_date'])); ?></td>
                                        <td><?php echo number_format($row['orders_count'] ?? 0); ?></td>
                                        <td>₵<?php echo number_format($row['total_revenue'] ?? 0, 2); ?></td>
                                        <td>₵<?php echo number_format($row['avg_order_value'] ?? 0, 2); ?></td>
                                        <td><?php echo number_format($row['unique_customers'] ?? 0); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <p>No sales data available for the selected period.</p>
                    <?php endif; ?>
                    
                <?php elseif ($report_type === 'products'): ?>
                    <h2>Product Performance Report</h2>
                    <?php if (!empty($products_data)): ?>
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Product Name</th>
                                    <th>Seller</th>
                                    <th>Price</th>
                                    <th>Times Sold</th>
                                    <th>Quantity Sold</th>
                                    <th>Revenue</th>
                                    <th>Avg Rating</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($products_data as $product): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($product['name']); ?></td>
                                        <td><?php echo htmlspecialchars($product['first_name'] . ' ' . $product['last_name']); ?></td>
                                        <td>₵<?php echo number_format($product['price'] ?? 0, 2); ?></td>
                                        <td><?php echo number_format($product['times_sold'] ?? 0); ?></td>
                                        <td><?php echo number_format($product['total_quantity_sold'] ?? 0); ?></td>
                                        <td>₵<?php echo number_format($product['total_revenue'] ?? 0, 2); ?></td>
                                        <td><?php echo $product['avg_rating'] ? number_format($product['avg_rating'], 1) . ' ⭐' : 'No ratings'; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <p>No product sales data available for the selected period.</p>
                    <?php endif; ?>
                    
                <?php elseif ($report_type === 'users'): ?>
                    <h2>User Activity Report</h2>
                    <?php if (!empty($users_data)): ?>
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>User</th>
                                    <th>Email</th>
                                    <th>Type</th>
                                    <th>Join Date</th>
                                    <th>Orders Placed</th>
                                    <th>Total Spent</th>
                                    <th>Products Listed</th>
                                    <th>Approved Products</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users_data as $user): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></td>
                                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                                        <td><?php echo ucfirst($user['user_type']); ?></td>
                                        <td><?php echo date('M j, Y', strtotime($user['join_date'])); ?></td>
                                        <td><?php echo number_format($user['orders_placed'] ?? 0); ?></td>
                                        <td>₵<?php echo number_format($user['total_spent'] ?? 0, 2); ?></td>
                                        <td><?php echo number_format($user['products_listed'] ?? 0); ?></td>
                                        <td><?php echo number_format($user['approved_products'] ?? 0); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <p>No user activity data available for the selected period.</p>
                    <?php endif; ?>
                    
                <?php else: // overview ?>
                    <h2>Platform Overview</h2>

                    <?php if (!empty($overview_stats['revenue_trend'])): ?>
                        <h3 style="margin-top: 24px;">Revenue Trend</h3>
                        <div class="chart-container">
                            <canvas id="revenueChart"></canvas>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($overview_stats['top_products'])): ?>
                        <h3 style="margin-top: 48px;">Top Performing Products</h3>
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Product Name</th>
                                    <th>Quantity Sold</th>
                                    <th>Revenue</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($overview_stats['top_products'] as $product): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($product['name']); ?></td>
                                        <td><?php echo number_format($product['total_sold'] ?? 0); ?></td>
                                        <td>₵<?php echo number_format($product['revenue'] ?? 0, 2); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script>
        // Show/hide custom date inputs
        document.getElementById('range').addEventListener('change', function() {
            const customDates = document.getElementById('custom-dates');
            const customDatesEnd = document.getElementById('custom-dates-end');
            if (this.value === 'custom') {
                customDates.style.display = 'block';
                customDatesEnd.style.display = 'block';
            } else {
                customDates.style.display = 'none';
                customDatesEnd.style.display = 'none';
            }
        });
        
        // Initialize chart for overview
        <?php if ($report_type === 'overview' && !empty($overview_stats['revenue_trend'])): ?>
            const ctx = document.getElementById('revenueChart').getContext('2d');
            const revenueChart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: [<?php echo implode(',', array_map(function($item) { return '"' . date('M j', strtotime($item['date'])) . '"'; }, $overview_stats['revenue_trend'])); ?>],
                    datasets: [{
                        label: 'Daily Revenue (₵)',
                        data: [<?php echo implode(',', array_column($overview_stats['revenue_trend'], 'revenue')); ?>],
                        borderColor: '#22c55e',
                        backgroundColor: 'rgba(34, 197, 94, 0.1)',
                        tension: 0.4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: true
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value) {
                                    return '₵' + value.toLocaleString();
                                }
                            }
                        }
                    }
                }
            });
        <?php endif; ?>
        
        function exportReport() {
            // Create CSV export functionality
            const table = document.querySelector('.data-table');
            if (!table) {
                alert('No data available to export');
                return;
            }
            
            let csv = '';
            const rows = table.querySelectorAll('tr');
            
            rows.forEach(row => {
                const cols = row.querySelectorAll('th, td');
                const rowData = Array.from(cols).map(col => {
                    return '"' + col.textContent.replace(/"/g, '""') + '"';
                });
                csv += rowData.join(',') + '\n';
            });
            
            // Create download
            const blob = new Blob([csv], { type: 'text/csv' });
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'farm2door_report_' + new Date().toISOString().split('T')[0] + '.csv';
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            window.URL.revokeObjectURL(url);
        }
        
        // Initialize custom date range if selected
        if (document.getElementById('range').value === 'custom') {
            document.getElementById('custom-dates').style.display = 'block';
            document.getElementById('custom-dates-end').style.display = 'block';
        }
    </script>
</body>
</html>
