<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: sign-in.php');
    exit();
}

$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;
$reference = isset($_GET['reference']) ? $_GET['reference'] : '';
$warning = isset($_GET['warning']) ? $_GET['warning'] : '';

if (!$order_id || !$reference) {
    header('Location: home.php');
    exit();
}

// Include database connection
require_once 'config_files/config.php';

$user_id = $_SESSION['user_id'];
$conn = createConnection();

// Get order details
$order_query = "
    SELECT o.*, u.first_name, u.last_name, u.email,
           seller.first_name as seller_first_name, seller.last_name as seller_last_name
    FROM orders o 
    JOIN users u ON o.buyer_id = u.id 
    JOIN users seller ON o.seller_id = seller.id
    WHERE o.id = ? AND o.buyer_id = ?
";

$stmt = mysqli_prepare($conn, $order_query);
mysqli_stmt_bind_param($stmt, "ii", $order_id, $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$order = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$order) {
    header('Location: my-orders.php');
    exit();
}

// Get transaction details
$transaction_query = "SELECT * FROM transactions WHERE reference = ? AND order_id = ?";
$stmt = mysqli_prepare($conn, $transaction_query);
mysqli_stmt_bind_param($stmt, "si", $reference, $order_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$transaction = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

closeConnection($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Successful - Farm2Door</title>
    <link rel="stylesheet" href="assets/fonts/inter.css">
    <link rel="stylesheet" href="styles/styles.css?v=<?php echo time(); ?>">
    <style>
        body {
            margin: 0;
            padding: 0;
            overflow-x: hidden;
        }
        
        .success-main-content {
            min-height: 100vh;
            width: 100vw;
            background: linear-gradient(135deg, var(--bg-accent) 0%, var(--bg-secondary) 50%, var(--bg-primary) 100%);
            padding: var(--space-8) 0 var(--space-12);
            margin-left: calc(-50vw + 50%);
            margin-right: calc(-50vw + 50%);
        }

        .success-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 0 var(--space-4);
        }

        .success-card {
            background: var(--bg-primary);
            border-radius: var(--radius-xl);
            padding: var(--space-8);
            box-shadow: var(--shadow-lg);
            border: 1px solid var(--border-light);
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .success-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--color-success-500), var(--color-primary-500));
        }

        .success-icon {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: var(--color-success-500);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            margin: 0 auto var(--space-6);
            animation: successPulse 2s infinite;
        }

        @keyframes successPulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }

        .success-title {
            font-size: clamp(1.8rem, 4vw, 2.5rem);
            font-weight: var(--font-weight-bold);
            color: var(--color-success-600);
            margin-bottom: var(--space-4);
        }

        .success-subtitle {
            font-size: var(--text-lg);
            color: var(--text-secondary);
            margin-bottom: var(--space-8);
            line-height: 1.6;
        }

        .order-details {
            background: var(--bg-accent);
            border-radius: var(--radius-lg);
            padding: var(--space-6);
            margin-bottom: var(--space-8);
            text-align: left;
        }

        .detail-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: var(--space-3) 0;
            border-bottom: 1px solid var(--border-light);
        }

        .detail-row:last-child {
            border-bottom: none;
        }

        .detail-label {
            color: var(--text-secondary);
            font-weight: var(--font-weight-medium);
        }

        .detail-value {
            color: var(--text-primary);
            font-weight: var(--font-weight-semibold);
        }

        .amount-row {
            background: var(--color-success-50);
            margin: 0 -var(--space-3);
            padding: var(--space-3);
            border-radius: var(--radius-md);
        }

        .amount-row .detail-value {
            color: var(--color-success-600);
            font-size: var(--text-xl);
            font-weight: var(--font-weight-bold);
        }

        .action-buttons {
            display: flex;
            gap: var(--space-4);
            justify-content: center;
            flex-wrap: wrap;
        }

        .action-btn {
            padding: var(--space-4) var(--space-6);
            border-radius: var(--radius-lg);
            font-weight: var(--font-weight-semibold);
            font-size: var(--text-base);
            border: none;
            cursor: pointer;
            transition: all var(--transition-base);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: var(--space-2);
            min-width: 160px;
            justify-content: center;
        }

        .primary-btn {
            background: linear-gradient(135deg, var(--color-primary-500), var(--color-primary-600));
            color: white;
            box-shadow: var(--shadow-md);
        }

        .primary-btn:hover {
            background: linear-gradient(135deg, var(--color-primary-600), var(--color-primary-700));
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        .secondary-btn {
            background: var(--bg-secondary);
            color: var(--text-primary);
            border: 2px solid var(--border-light);
        }

        .secondary-btn:hover {
            background: var(--bg-accent);
            border-color: var(--color-primary-300);
            transform: translateY(-2px);
        }

        .warning-message {
            background: var(--color-warning-50);
            border: 2px solid var(--color-warning-200);
            border-radius: var(--radius-lg);
            padding: var(--space-4);
            margin-bottom: var(--space-6);
            color: var(--color-warning-700);
            text-align: left;
        }

        .warning-icon {
            color: var(--color-warning-500);
            margin-right: var(--space-2);
        }

        @media (max-width: 768px) {
            .action-buttons {
                flex-direction: column;
                align-items: center;
            }
            
            .action-btn {
                min-width: 200px;
            }
            
            .success-container {
                padding: 0 var(--space-3);
            }
            
            .success-card {
                padding: var(--space-6);
            }
        }
    </style>
</head>
<body>
    <div class="page-wrapper">
        <?php include 'navbar.php'; ?>
        
        <main class="success-main-content">
            <div class="success-container">
                <div class="success-card">
                    <div class="success-icon">✓</div>
                    
                    <h1 class="success-title">Payment Successful!</h1>
                    <p class="success-subtitle">
                        Thank you for your payment. Your order has been confirmed and the seller has been notified.
                    </p>
                    
                    <?php if ($warning === 'order_update_failed'): ?>
                    <div class="warning-message">
                        <span class="warning-icon">⚠️</span>
                        <strong>Note:</strong> Your payment was successful, but there was an issue updating your order status. 
                        Please contact support if you don't see your order updated within a few minutes.
                    </div>
                    <?php endif; ?>
                    
                    <div class="order-details">
                        <div class="detail-row">
                            <span class="detail-label">Order ID</span>
                            <span class="detail-value">#<?php echo $order['id']; ?></span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Customer</span>
                            <span class="detail-value"><?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?></span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Seller</span>
                            <span class="detail-value"><?php echo htmlspecialchars($order['seller_first_name'] . ' ' . $order['seller_last_name']); ?></span>
                        </div>
                        <?php if ($transaction): ?>
                        <div class="detail-row">
                            <span class="detail-label">Transaction Reference</span>
                            <span class="detail-value"><?php echo htmlspecialchars($transaction['reference']); ?></span>
                        </div>
                        <?php endif; ?>
                        <div class="detail-row">
                            <span class="detail-label">Payment Date</span>
                            <span class="detail-value"><?php echo date('M j, Y \a\t g:i A'); ?></span>
                        </div>
                        <div class="detail-row amount-row">
                            <span class="detail-label">Amount Paid</span>
                            <span class="detail-value">₵<?php echo number_format($order['total_price'], 2); ?></span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Order Status</span>
                            <span class="detail-value" style="color: var(--color-success-600);">Confirmed</span>
                        </div>
                    </div>
                    
                    <div class="action-buttons">
                        <a href="my-orders.php" class="action-btn primary-btn">
                            <span>📋</span>
                            View My Orders
                        </a>
                        <a href="home.php" class="action-btn secondary-btn">
                            <span>🏠</span>
                            Continue Shopping
                        </a>
                    </div>
                </div>
            </div>
        </main>
        
        <!-- Footer -->
        <footer class="footer">
            <div class="footer-links">
                <a href="home.php" class="nav-item">Home</a>
                <a href="user-dashboard.php" class="nav-item">My Dashboard</a>
                <a href="my-orders.php" class="nav-item">My Orders</a>
                <a href="seller-shop-orders.php" class="nav-item">Shop Account</a>
                <a href="favorites.php" class="nav-item">Favorites</a>
                <a href="unified-cart.php" class="nav-item">Cart</a>
                <a href="settings.php" class="nav-item">Settings</a>
                <a href="sign-in.php" class="nav-item">Log Out</a>
            </div>
            <div class="footer-brand">
                <h2 class="brand-name">FARM2DOOR.COM</h2>
                <p class="brand-tagline" style="color: white;">Leveraging innovative e-commerce technology to solve food problems</p>
            </div>
        </footer>
    </div>
</body>
</html>
