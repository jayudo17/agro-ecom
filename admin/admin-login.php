<?php
session_start();

// Include admin config
require_once 'admin_config.php';

$error_message = '';
$success_message = '';

// Check if admin is already logged in
if (isset($_SESSION['admin_id']) && isAdmin($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    
    // Validate input
    if (empty($email) || empty($password)) {
        $error_message = 'Please fill in all fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = 'Please enter a valid email address.';
    } else {
        // Create connection
        $conn = createConnection();
        
        // Check admin credentials (basic version without suspension check)
        $stmt = mysqli_prepare($conn, "SELECT id, first_name, last_name, email, password_hash FROM users WHERE email = ? AND user_type = 'admin' AND is_active = 1");
        
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "s", $email);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $admin = mysqli_fetch_assoc($result);
            
            if ($admin) {
                if (password_verify($password, $admin['password_hash'])) {
                    // Login successful
                    $_SESSION['admin_id'] = $admin['id'];
                    $_SESSION['admin_email'] = $admin['email'];
                    $_SESSION['admin_name'] = $admin['first_name'] . ' ' . $admin['last_name'];
                    
                    mysqli_stmt_close($stmt);
                    closeConnection($conn);
                    
                    header('Location: dashboard.php');
                    exit();
                } else {
                    $error_message = 'Invalid password. Please check your password and try again.';
                }
            } else {
                $error_message = 'Admin user not found. Please check your email address or contact support.';
            }
            
            mysqli_stmt_close($stmt);
        } else {
            $error_message = 'Database error. Please try again later.';
        }
        
        closeConnection($conn);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - Farm2Door</title>
    <link rel="stylesheet" href="../assets/fonts/inter.css">
    <link rel="stylesheet" href="../styles/styles.css?v=<?php echo time(); ?>">
    <style>
        .admin-login-wrapper {
            min-height: 100vh;
            background: linear-gradient(135deg, #15803d 0%, #22c55e 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .admin-login-card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            padding: 48px;
            width: 100%;
            max-width: 400px;
        }
        
        .admin-logo {
            text-align: center;
            margin-bottom: 32px;
        }
        
        .admin-logo h1 {
            font-size: 28px;
            font-weight: 700;
            color: #22c55e;
            margin: 0 0 8px 0;
        }
        
        .admin-logo p {
            color: #6b7280;
            margin: 0;
            font-size: 14px;
        }
        
        .form-group {
            margin-bottom: 24px;
        }
        
        .form-label {
            display: block;
            font-weight: 500;
            color: #374151;
            margin-bottom: 8px;
        }
        
        .form-input {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.2s;
        }
        
        .form-input:focus {
            outline: none;
            border-color: #22c55e;
            box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.1);
        }
        
        .admin-btn {
            width: 100%;
            background: #22c55e;
            color: white;
            padding: 14px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.2s;
        }
        
        .admin-btn:hover {
            background: #16a34a;
        }
        
        .error-message {
            background: #fef2f2;
            color: #dc2626;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #fecaca;
        }
        
        .back-link {
            text-align: center;
            margin-top: 24px;
        }
        
        .back-link a {
            color: #6b7280;
            text-decoration: none;
            font-size: 14px;
        }
        
        .back-link a:hover {
            color: #22c55e;
        }
    </style>
</head>
<body>
    <div class="admin-login-wrapper">
        <div class="admin-login-card">
            <div class="admin-logo">
                <h1>Farm2Door</h1>
                <p>Admin Panel</p>
            </div>
            
            <?php if (!empty($error_message)): ?>
                <div class="error-message">
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                <div class="form-group">
                    <label class="form-label" for="email">Admin Email</label>
                    <input 
                        type="email" 
                        id="email"
                        name="email" 
                        class="form-input"
                        value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                        required
                    >
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="password">Password</label>
                    <input 
                        type="password" 
                        id="password"
                        name="password" 
                        class="form-input"
                        required
                    >
                </div>
                
                <button type="submit" class="admin-btn">
                    Sign In to Admin Panel
                </button>
            </form>
            
            <div class="back-link">
                <a href="../home.php">← Back to Farm2Door</a>
            </div>
        </div>
    </div>
</body>
</html>
