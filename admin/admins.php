<?php
// Require admin authentication
require_once 'admin_config.php';
$admin_id = requireAdmin();

$success_message = '';
$error_message = '';

// Function to delete admin user
function deleteAdminUser($admin_id, $current_admin_id) {
    // Prevent admin from deleting themselves
    if ($admin_id == $current_admin_id) {
        return false;
    }
    
    $conn = createConnection();
    
    // Check if this is the last admin
    $count_stmt = mysqli_prepare($conn, "SELECT COUNT(*) as count FROM users WHERE user_type = 'admin' AND is_active = 1");
    mysqli_stmt_execute($count_stmt);
    $count_result = mysqli_stmt_get_result($count_stmt);
    $admin_count = mysqli_fetch_assoc($count_result)['count'];
    mysqli_stmt_close($count_stmt);
    
    if ($admin_count <= 1) {
        closeConnection($conn);
        return false; // Cannot delete the last admin
    }
    
    // Delete the admin (soft delete by setting is_active to 0)
    $stmt = mysqli_prepare($conn, "UPDATE users SET is_active = 0, updated_at = NOW() WHERE id = ? AND user_type = 'admin'");
    mysqli_stmt_bind_param($stmt, "i", $admin_id);
    $success = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    
    closeConnection($conn);
    return $success;
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add_admin':
                $first_name = trim($_POST['first_name']);
                $last_name = trim($_POST['last_name']);
                $email = trim($_POST['email']);
                $password = trim($_POST['password']);
                $phone = trim($_POST['phone']);
                
                if (empty($first_name) || empty($last_name) || empty($email) || empty($password)) {
                    $error_message = "All fields are required.";
                } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $error_message = "Invalid email address.";
                } elseif (strlen($password) < 6) {
                    $error_message = "Password must be at least 6 characters long.";
                } else {
                    if (createAdminUser($first_name, $last_name, $email, $password, $phone)) {
                        $success_message = "Admin user created successfully!";
                    } else {
                        $error_message = "Failed to create admin user. Email may already exist.";
                    }
                }
                break;
                
            case 'delete_admin':
                $delete_admin_id = intval($_POST['admin_id']);
                
                if ($delete_admin_id == $admin_id) {
                    $error_message = "You cannot delete yourself.";
                } else {
                    if (deleteAdminUser($delete_admin_id, $admin_id)) {
                        $success_message = "Admin user deleted successfully!";
                    } else {
                        $error_message = "Failed to delete admin user. Cannot delete the last admin or yourself.";
                    }
                }
                break;
        }
    }
}

// Get all admin users
$conn = createConnection();
$admins_query = "SELECT id, first_name, last_name, email, phone, created_at, is_active FROM users WHERE user_type = 'admin' ORDER BY created_at DESC";
$admins_result = mysqli_query($conn, $admins_query);
$admins = mysqli_fetch_all($admins_result, MYSQLI_ASSOC);
closeConnection($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Users - Farm2Door Admin</title>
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
        
        .content-grid {
            display: grid;
            grid-template-columns: 1fr 400px;
            gap: 24px;
        }
        
        .card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            padding: 24px;
        }
        
        .card-title {
            font-size: 20px;
            font-weight: 600;
            color: #111827;
            margin: 0 0 20px 0;
        }
        
        .form-group {
            margin-bottom: 16px;
        }
        
        .form-label {
            display: block;
            font-weight: 500;
            color: #374151;
            margin-bottom: 6px;
        }
        
        .form-input {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 14px;
        }
        
        .form-input:focus {
            outline: none;
            border-color: #22c55e;
            box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.1);
        }
        
        .btn-primary {
            background: #22c55e;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 500;
        }
        
        .btn-primary:hover {
            background: #16a34a;
        }
        
        .admins-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .admins-table th {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
            font-weight: 600;
            color: #374151;
            background: #f9fafb;
        }
        
        .admins-table td {
            padding: 12px;
            border-bottom: 1px solid #f3f4f6;
        }
        
        .status-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .status-active {
            background: #d1fae5;
            color: #065f46;
        }
        
        .status-inactive {
            background: #fee2e2;
            color: #991b1b;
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
        
        .delete-section {
            margin-top: 24px;
        }
        
        .select-admin {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 14px;
            margin-bottom: 16px;
        }
        
        .btn-danger {
            background: #ef4444;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 500;
        }
        
        .btn-danger:hover {
            background: #dc2626;
        }
        
        .btn-danger:disabled {
            background: #9ca3af;
            cursor: not-allowed;
        }
        
        .warning-text {
            color: #dc2626;
            font-size: 14px;
            margin-top: 8px;
            font-style: italic;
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
                <a href="admins.php" class="nav-item active">🔐 Admin Users</a>
                <a href="settings.php" class="nav-item">⚙️ Settings</a>
            </nav>
            
            <a href="logout.php" class="logout-btn">Sign Out</a>
        </div>
        
        <!-- Main Content -->
        <div class="admin-content">
            <div class="admin-header">
                <h1 class="page-title">Admin Users</h1>
            </div>
            
            <div class="content-grid">
                <!-- Admin List -->
                <div class="card">
                    <h2 class="card-title">Current Admin Users</h2>
                    
                    <table class="admins-table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Status</th>
                                <th>Created</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($admins as $admin): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($admin['first_name'] . ' ' . $admin['last_name']); ?></strong>
                                    </td>
                                    <td><?php echo htmlspecialchars($admin['email']); ?></td>
                                    <td><?php echo htmlspecialchars($admin['phone']); ?></td>
                                    <td>
                                        <span class="status-badge <?php echo $admin['is_active'] ? 'status-active' : 'status-inactive'; ?>">
                                            <?php echo $admin['is_active'] ? 'Active' : 'Inactive'; ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M j, Y', strtotime($admin['created_at'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Add Admin Form -->
                <div class="card">
                    <h2 class="card-title">Add New Admin</h2>
                    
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
                    
                    <form method="POST">
                        <input type="hidden" name="action" value="add_admin">
                        
                        <div class="form-group">
                            <label class="form-label">First Name</label>
                            <input type="text" name="first_name" class="form-input" required
                                   value="<?php echo isset($_POST['first_name']) ? htmlspecialchars($_POST['first_name']) : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Last Name</label>
                            <input type="text" name="last_name" class="form-input" required
                                   value="<?php echo isset($_POST['last_name']) ? htmlspecialchars($_POST['last_name']) : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-input" required
                                   value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Phone</label>
                            <input type="tel" name="phone" class="form-input" required
                                   value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Password</label>
                            <input type="password" name="password" class="form-input" required
                                   placeholder="Minimum 6 characters">
                        </div>
                        
                        <button type="submit" class="btn-primary">Add Admin User</button>
                    </form>
                </div>
            </div>
            
            <!-- Delete Admin Section -->
            <div class="delete-section">
                <div class="card">
                    <h2 class="card-title">Delete Admin User</h2>
                    
                    <form method="POST" onsubmit="return confirmDelete()">
                        <input type="hidden" name="action" value="delete_admin">
                        
                        <div class="form-group">
                            <label class="form-label">Select Admin to Delete</label>
                            <select name="admin_id" id="admin_select" class="select-admin" required>
                                <option value="">Choose an admin...</option>
                                <?php foreach ($admins as $admin): ?>
                                    <?php if ($admin['id'] != $admin_id): // Don't show current admin in delete list ?>
                                        <option value="<?php echo $admin['id']; ?>">
                                            <?php echo htmlspecialchars($admin['first_name'] . ' ' . $admin['last_name'] . ' (' . $admin['email'] . ')'); ?>
                                        </option>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <button type="submit" class="btn-danger" id="delete_btn" disabled>Delete Admin</button>
                        <p class="warning-text">⚠️ This action cannot be undone. The admin will be permanently deactivated.</p>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Enable/disable delete button based on selection
        document.getElementById('admin_select').addEventListener('change', function() {
            const deleteBtn = document.getElementById('delete_btn');
            deleteBtn.disabled = this.value === '';
        });
        
        // Confirmation dialog for bulk delete
        function confirmDelete() {
            const selectElement = document.getElementById('admin_select');
            const selectedOption = selectElement.options[selectElement.selectedIndex];
            const adminName = selectedOption.text;
            
            return confirm(`Are you sure you want to delete admin "${adminName}"?\n\nThis action cannot be undone and the admin will be permanently deactivated.`);
        }
    </script>
</body>
</html>
