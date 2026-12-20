<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: sign-in.php');
    exit();
}

$error = isset($_GET['error']) ? $_GET['error'] : 'Payment failed. Please try again.';
$reference = isset($_GET['reference']) ? $_GET['reference'] : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Failed - Farm2Door</title>
    <link rel="stylesheet" href="assets/fonts/inter.css">
    <link rel="stylesheet" href="styles/styles.css?v=<?php echo time(); ?>">
    <style>
        body {
            margin: 0;
            padding: 0;
            overflow-x: hidden;
        }
        
        .failed-main-content {
            min-height: 100vh;
            width: 100vw;
            background: linear-gradient(135deg, var(--bg-accent) 0%, var(--bg-secondary) 50%, var(--bg-primary) 100%);
            padding: var(--space-8) 0 var(--space-12);
            margin-left: calc(-50vw + 50%);
            margin-right: calc(-50vw + 50%);
        }

        .failed-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 0 var(--space-4);
        }

        .failed-card {
            background: var(--bg-primary);
            border-radius: var(--radius-xl);
            padding: var(--space-8);
            box-shadow: var(--shadow-lg);
            border: 1px solid var(--border-light);
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .failed-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--color-error-500), var(--color-warning-500));
        }

        .failed-icon {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: var(--color-error-500);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            margin: 0 auto var(--space-6);
        }

        .failed-title {
            font-size: clamp(1.8rem, 4vw, 2.5rem);
            font-weight: var(--font-weight-bold);
            color: var(--color-error-600);
            margin-bottom: var(--space-4);
        }

        .failed-subtitle {
            font-size: var(--text-lg);
            color: var(--text-secondary);
            margin-bottom: var(--space-8);
            line-height: 1.6;
        }

        .error-details {
            background: var(--color-error-50);
            border: 2px solid var(--color-error-200);
            border-radius: var(--radius-lg);
            padding: var(--space-6);
            margin-bottom: var(--space-8);
            text-align: left;
        }

        .error-message {
            color: var(--color-error-700);
            font-weight: var(--font-weight-medium);
            margin-bottom: var(--space-4);
        }

        .reference-info {
            background: var(--bg-secondary);
            border-radius: var(--radius-md);
            padding: var(--space-4);
            font-family: monospace;
            font-size: var(--text-sm);
            color: var(--text-secondary);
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

        .help-section {
            background: var(--bg-accent);
            border-radius: var(--radius-lg);
            padding: var(--space-6);
            margin-bottom: var(--space-8);
            text-align: left;
        }

        .help-title {
            font-size: var(--text-lg);
            font-weight: var(--font-weight-semibold);
            color: var(--text-primary);
            margin-bottom: var(--space-4);
        }

        .help-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .help-item {
            padding: var(--space-2) 0;
            color: var(--text-secondary);
            display: flex;
            align-items: flex-start;
            gap: var(--space-2);
        }

        .help-icon {
            color: var(--color-primary-500);
            margin-top: 2px;
        }

        @media (max-width: 768px) {
            .action-buttons {
                flex-direction: column;
                align-items: center;
            }
            
            .action-btn {
                min-width: 200px;
            }
            
            .failed-container {
                padding: 0 var(--space-3);
            }
            
            .failed-card {
                padding: var(--space-6);
            }
        }
    </style>
</head>
<body>
    <div class="page-wrapper">
        <?php include 'navbar.php'; ?>
        
        <main class="failed-main-content">
            <div class="failed-container">
                <div class="failed-card">
                    <div class="failed-icon">✕</div>
                    
                    <h1 class="failed-title">Payment Failed</h1>
                    <p class="failed-subtitle">
                        We were unable to process your payment. Please check the details below and try again.
                    </p>
                    
                    <div class="error-details">
                        <div class="error-message">
                            <strong>Error:</strong> <?php echo htmlspecialchars($error); ?>
                        </div>
                        <?php if ($reference): ?>
                        <div class="reference-info">
                            <strong>Reference:</strong> <?php echo htmlspecialchars($reference); ?>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="help-section">
                        <h3 class="help-title">What you can do:</h3>
                        <ul class="help-list">
                            <li class="help-item">
                                <span class="help-icon">💳</span>
                                Check that your card details are correct and try again
                            </li>
                            <li class="help-item">
                                <span class="help-icon">💰</span>
                                Ensure you have sufficient funds in your account
                            </li>
                            <li class="help-item">
                                <span class="help-icon">🌐</span>
                                Check your internet connection and try again
                            </li>
                            <li class="help-item">
                                <span class="help-icon">🔄</span>
                                Try using a different payment method
                            </li>
                            <li class="help-item">
                                <span class="help-icon">📞</span>
                                Contact your bank if the problem persists
                            </li>
                        </ul>
                    </div>
                    
                    <div class="action-buttons">
                        <a href="javascript:history.back()" class="action-btn primary-btn">
                            <span>🔄</span>
                            Try Again
                        </a>
                        <a href="unified-cart.php" class="action-btn secondary-btn">
                            <span>🛒</span>
                            Back to Cart
                        </a>
                        <a href="home.php" class="action-btn secondary-btn">
                            <span>🏠</span>
                            Go Home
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
