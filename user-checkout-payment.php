<?php
session_start();

// Redirect to login if not authenticated
if (!isset($_SESSION['user_id'])) {
    header('Location: sign-in.php');
    exit();
}

// Include database connection and Paystack config
require_once 'config_files/config.php';
require_once 'config_files/paystack_config.php';

$user_id = $_SESSION['user_id'];
$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    if ($_POST['action'] == 'initialize_payment' && $order_id) {
        $conn = createConnection();
        
        // Get order and user details
        $order_query = "
          SELECT o.*, u.first_name, u.last_name, u.email, u.phone 
          FROM orders o 
          JOIN users u ON o.buyer_id = u.id 
          WHERE o.id = ? AND o.buyer_id = ? AND o.status = 'pending'
        ";
        
        $stmt = mysqli_prepare($conn, $order_query);
        mysqli_stmt_bind_param($stmt, "ii", $order_id, $user_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $order = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);
        
        if (!$order) {
            echo json_encode([
                'success' => false,
                'message' => 'Order not found or already processed'
            ]);
            closeConnection($conn);
            exit();
        }
        
        // Initialize Paystack payment
        $customer_data = [
            'first_name' => $order['first_name'],
            'last_name' => $order['last_name'],
            'phone' => $order['phone']
        ];
        
        $paystack_result = initializePaystackPaymentSafe(
            $order['total_price'], 
            $order['email'], 
            $order_id, 
            $customer_data
        );
        
        if ($paystack_result['success']) {
            // Create transaction record
            $transaction_id = createTransactionRecord(
                $conn, 
                $order_id, 
                $paystack_result['data']['reference'], 
                $order['total_price'], 
                'pending',
                $paystack_result['data']
            );
            
            if ($transaction_id) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Payment initialized successfully',
                    'authorization_url' => $paystack_result['data']['authorization_url'],
                    'reference' => $paystack_result['data']['reference']
                ]);
            } else {
                echo json_encode([
                    'success' => false,
                    'message' => 'Failed to create transaction record'
                ]);
            }
        } else {
            echo json_encode([
                'success' => false,
                'message' => $paystack_result['message']
            ]);
        }
        
        closeConnection($conn);
        exit();
    }
}

// Redirect to cart if no order ID
if (!$order_id) {
    header('Location: unified-cart.php');
    exit();
}

// Get order details
$conn = createConnection();

$order_query = "
  SELECT o.*, u.first_name, u.last_name 
  FROM orders o 
  JOIN users u ON o.buyer_id = u.id 
  WHERE o.id = ? AND o.buyer_id = ?
";

$stmt = mysqli_prepare($conn, $order_query);
mysqli_stmt_bind_param($stmt, "ii", $order_id, $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$order = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

// Redirect if order not found or doesn't belong to user
if (!$order) {
    header('Location: my-orders.php');
    exit();
}

// Redirect if order is already confirmed/paid
if ($order['status'] !== 'pending') {
    header('Location: my-orders.php');
    exit();
}

closeConnection($conn);
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Payment Confirmation - Farm2Door</title>
    <link rel="stylesheet" href="assets/fonts/inter.css">
    <link rel="stylesheet" href="styles/styles.css?v=<?php echo time(); ?>"/>
    <!-- Font Awesome for better icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
      /* Enhanced Payment Page Styles */
      body {
        margin: 0;
        padding: 0;
        overflow-x: hidden;
      }
      
      .page-wrapper {
        width: 100%;
        overflow-x: hidden;
      }
      
      .payment-main-content {
        min-height: 100vh;
        width: 100vw;
        background: linear-gradient(135deg, var(--bg-accent) 0%, var(--bg-secondary) 50%, var(--bg-primary) 100%);
        padding: var(--space-8) 0 var(--space-12);
        margin-left: calc(-50vw + 50%);
        margin-right: calc(-50vw + 50%);
      }

      .payment-container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 0 var(--space-4);
        width: 100%;
        position: relative;
      }

      .payment-header {
        text-align: center;
        margin-bottom: var(--space-8);
        position: relative;
      }

      .payment-header::before {
        content: '';
        position: absolute;
        top: -20px;
        left: 50%;
        transform: translateX(-50%);
        width: 60px;
        height: 4px;
        background: linear-gradient(90deg, var(--color-success-500), var(--color-primary-500));
        border-radius: 2px;
      }

      .payment-title {
        font-size: clamp(2rem, 4vw, 2.5rem);
        font-weight: var(--font-weight-bold);
        color: var(--text-primary);
        margin-bottom: var(--space-2);
        background: linear-gradient(135deg, var(--color-primary-600), var(--color-success-600));
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
      }

      .payment-subtitle {
        font-size: var(--text-large);
        color: var(--text-secondary);
        font-weight: var(--font-weight-medium);
      }

      /* Progress Indicator */
      .checkout-progress-wrapper {
        display: flex;
        justify-content: center;
        margin-bottom: var(--space-8);
      }

      .checkout-progress {
        display: flex;
        align-items: center;
        gap: var(--space-2);
        padding: var(--space-4);
        background: var(--bg-primary);
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-sm);
        border: 1px solid var(--border-light);
      }

      .progress-step {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: var(--space-1);
      }

      .step-circle {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: var(--font-weight-semibold);
        font-size: var(--text-sm);
        transition: all var(--transition-base);
        border: 2px solid var(--border-light);
        background: var(--bg-secondary);
        color: var(--text-muted);
      }

      .progress-step.completed .step-circle {
        background: var(--color-success-500);
        border-color: var(--color-success-500);
        color: white;
      }

      .progress-step.active .step-circle {
        background: var(--color-primary-500);
        border-color: var(--color-primary-500);
        color: white;
        transform: scale(1.1);
      }

      .step-label {
        font-size: var(--text-xs);
        color: var(--text-secondary);
        font-weight: var(--font-weight-medium);
        text-align: center;
      }

      .progress-step.completed .step-label,
      .progress-step.active .step-label {
        color: var(--text-primary);
        font-weight: var(--font-weight-semibold);
      }

      .progress-line {
        width: 60px;
        height: 2px;
        background: var(--border-light);
        margin: 0 var(--space-2);
      }

      .progress-line.completed {
        background: var(--color-success-500);
      }

      /* Main Payment Layout */
      .payment-layout {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: var(--space-8);
        margin-bottom: var(--space-8);
      }

      @media (max-width: 1024px) {
        .payment-layout {
          grid-template-columns: 1fr;
          gap: var(--space-6);
        }
      }

      /* Payment Details Card */
      .payment-details-card {
        background: var(--bg-primary);
        border-radius: var(--radius-xl);
        padding: var(--space-8);
        box-shadow: var(--shadow-lg);
        border: 1px solid var(--border-light);
        position: relative;
        overflow: hidden;
      }

      .payment-details-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: linear-gradient(90deg, var(--color-primary-500), var(--color-success-500));
      }

      .card-header {
        display: flex;
        align-items: center;
        gap: var(--space-4);
        margin-bottom: var(--space-6);
        padding-bottom: var(--space-4);
        border-bottom: 2px solid var(--border-light);
      }

      .payment-avatar {
        width: 80px;
        height: 80px;
        border-radius: 50%;
        background: linear-gradient(135deg, var(--color-primary-500), var(--color-success-500));
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2rem;
        color: white;
        font-weight: var(--font-weight-bold);
        flex-shrink: 0;
      }

      .card-header-content h3 {
        font-size: var(--text-xl);
        font-weight: var(--font-weight-bold);
        color: var(--text-primary);
        margin: 0 0 var(--space-1);
      }

      .order-id {
        color: var(--text-secondary);
        font-size: var(--text-sm);
        font-weight: var(--font-weight-medium);
      }

      .payment-details-section {
        margin-bottom: var(--space-6);
      }

      .section-title {
        font-size: var(--text-lg);
        font-weight: var(--font-weight-semibold);
        color: var(--text-primary);
        margin-bottom: var(--space-4);
        display: flex;
        align-items: center;
        gap: var(--space-2);
      }

      .section-icon {
        font-size: 1.2rem;
        color: var(--color-primary-500);
        width: 20px;
        text-align: center;
      }

      .detail-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: var(--space-3) 0;
        border-bottom: 1px solid var(--border-light);
      }

      .detail-item:last-child {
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

      .total-amount {
        background: var(--bg-accent);
        margin: 0 -var(--space-4);
        padding: var(--space-4);
        border-radius: var(--radius-lg);
        border: 2px solid var(--color-success-200);
      }

      .total-amount .detail-value {
        font-size: var(--text-xl);
        color: var(--color-success-600);
        font-weight: var(--font-weight-bold);
      }

      /* Payment Methods */
      .payment-methods {
        display: flex;
        flex-direction: column;
        gap: var(--space-3);
      }

      .payment-method {
        background: var(--bg-secondary);
        border: 2px solid var(--border-light);
        border-radius: var(--radius-lg);
        padding: var(--space-4);
        display: flex;
        align-items: center;
        gap: var(--space-3);
        transition: all var(--transition-base);
      }

      .payment-method:hover {
        border-color: var(--color-primary-300);
        background: var(--bg-accent);
        transform: translateY(-2px);
        box-shadow: var(--shadow-md);
      }

      .method-icon {
        width: 48px;
        height: 48px;
        border-radius: var(--radius-md);
        background: linear-gradient(135deg, var(--color-primary-500), var(--color-success-500));
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        flex-shrink: 0;
        color: white;
      }

      .method-icon.card-icon {
        background: linear-gradient(135deg, #1e40af, #3b82f6);
      }

      .method-icon.bank-icon {
        background: linear-gradient(135deg, #059669, #10b981);
      }

      .method-icon.mobile-icon {
        background: linear-gradient(135deg, #7c3aed, #8b5cf6);
      }

      .method-info h4 {
        font-size: var(--text-base);
        font-weight: var(--font-weight-semibold);
        color: var(--text-primary);
        margin: 0 0 var(--space-1);
      }

      .method-details {
        color: var(--text-secondary);
        font-size: var(--text-sm);
        font-weight: var(--font-weight-medium);
      }

      /* Instructions Card */
      .instructions-card {
        background: var(--bg-primary);
        border-radius: var(--radius-xl);
        padding: var(--space-8);
        box-shadow: var(--shadow-lg);
        border: 1px solid var(--border-light);
        position: relative;
        overflow: hidden;
      }

      .instructions-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: linear-gradient(90deg, var(--color-warning-500), var(--color-info-500));
      }

      .instructions-list {
        margin-bottom: var(--space-8);
      }

      .instruction-step {
        display: flex;
        align-items: flex-start;
        gap: var(--space-3);
        padding: var(--space-4);
        margin-bottom: var(--space-3);
        background: var(--bg-secondary);
        border-radius: var(--radius-lg);
        border-left: 4px solid var(--color-primary-500);
        transition: all var(--transition-base);
      }

      .instruction-step:hover {
        background: var(--bg-accent);
        transform: translateX(4px);
      }

      .step-number {
        width: 28px;
        height: 28px;
        border-radius: 50%;
        background: var(--color-primary-500);
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: var(--font-weight-bold);
        font-size: var(--text-sm);
        flex-shrink: 0;
      }

      .step-text {
        color: var(--text-primary);
        font-weight: var(--font-weight-medium);
        line-height: 1.6;
      }

      /* Action Buttons */
      .payment-actions {
        display: flex;
        gap: var(--space-4);
        flex-wrap: wrap;
      }

      .payment-btn {
        flex: 1;
        min-width: 200px;
        padding: var(--space-4) var(--space-6);
        border-radius: var(--radius-lg);
        font-weight: var(--font-weight-semibold);
        font-size: var(--text-base);
        border: none;
        cursor: pointer;
        transition: all var(--transition-base);
        display: flex;
        align-items: center;
        justify-content: center;
        gap: var(--space-2);
        position: relative;
        overflow: hidden;
      }

      .payment-btn::before {
        content: '';
        position: absolute;
        top: 0;
        left: -100%;
        width: 100%;
        height: 100%;
        background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
        transition: left 0.6s;
      }

      .payment-btn:hover::before {
        left: 100%;
      }

      .pay-now-btn {
        background: linear-gradient(135deg, var(--color-primary-500), var(--color-primary-600));
        color: white;
        box-shadow: var(--shadow-md);
      }

      .pay-now-btn:hover:not(:disabled) {
        background: linear-gradient(135deg, var(--color-primary-600), var(--color-primary-700));
        transform: translateY(-2px);
        box-shadow: var(--shadow-lg);
      }

      .pay-now-btn:disabled {
        opacity: 0.7;
        cursor: not-allowed;
        transform: none;
      }

        .cancel-payment-btn {
          background: linear-gradient(135deg, var(--color-error-500), var(--color-error-600));
          color: white;
          box-shadow: var(--shadow-md);
        }

        .cancel-payment-btn:hover {
          background: linear-gradient(135deg, var(--color-error-600), var(--color-error-700));
          transform: translateY(-2px);
          box-shadow: var(--shadow-lg);
        }


      .btn-icon {
        font-size: 1.2rem;
        width: 16px;
        text-align: center;
      }

      /* Status Display */
      .payment-status {
        margin-top: var(--space-6);
        padding: var(--space-4);
        border-radius: var(--radius-lg);
        display: none;
        align-items: center;
        gap: var(--space-3);
        animation: slideIn 0.3s ease-out;
      }

      .payment-status.success {
        background: var(--color-success-50);
        border: 2px solid var(--color-success-200);
        color: var(--color-success-700);
      }

      .payment-status.error {
        background: var(--color-error-50);
        border: 2px solid var(--color-error-200);
        color: var(--color-error-700);
      }

      .payment-status.processing {
        background: var(--color-info-50);
        border: 2px solid var(--color-info-200);
        color: var(--color-info-700);
      }

      .payment-status.warning {
        background: var(--color-warning-50);
        border: 2px solid var(--color-warning-200);
        color: var(--color-warning-700);
      }

      .status-icon {
        width: 24px;
        height: 24px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: var(--font-weight-bold);
        flex-shrink: 0;
      }

      .status-icon.success {
        background: var(--color-success-500);
        color: white;
      }

      .status-icon.error {
        background: var(--color-error-500);
        color: white;
      }

      .status-icon.processing {
        background: var(--color-info-500);
        color: white;
      }

      .status-icon.warning {
        background: var(--color-warning-500);
        color: white;
      }

      .status-message {
        font-weight: var(--font-weight-medium);
        line-height: 1.5;
      }

      /* Animations */
      @keyframes slideIn {
        from {
          opacity: 0;
          transform: translateY(-10px);
        }
        to {
          opacity: 1;
          transform: translateY(0);
        }
      }



      /* Responsive Design */
      @media (max-width: 768px) {
        .payment-container {
          padding: 0 var(--space-3);
        }

        .payment-details-card,
        .instructions-card {
          padding: var(--space-6);
        }

        .payment-actions {
          flex-direction: column;
        }

        .payment-btn {
          min-width: auto;
        }

        .checkout-progress {
          flex-wrap: wrap;
          gap: var(--space-1);
        }

        .progress-line {
          width: 40px;
        }

        .card-header {
          flex-direction: column;
          text-align: center;
        }
      }

      @media (max-width: 480px) {
        .step-label {
          display: none;
        }

        .progress-step {
          gap: 0;
        }
      }
    </style>
  </head>

  <body>
    <div class="page-wrapper">
      <?php include 'navbar.php'; ?>
      
      <!-- Main Content -->
      <main class="payment-main-content">

        <div class="payment-container">
          <!-- Page Header -->
          <div class="payment-header">
            <h1 class="payment-title">Payment Confirmation</h1>
            <p class="payment-subtitle">Complete your secure payment to finalize your order</p>
          </div>

          <!-- Progress Indicator -->
          <div class="checkout-progress-wrapper">
            <div class="checkout-progress">
              <div class="progress-step completed">
                <div class="step-circle"><i class="fas fa-check"></i></div>
                <span class="step-label">Cart Review</span>
              </div>
              <div class="progress-line completed"></div>
              <div class="progress-step active">
                <div class="step-circle">2</div>
                <span class="step-label">Payment</span>
              </div>
              <div class="progress-line"></div>
              <div class="progress-step">
                <div class="step-circle">3</div>
                <span class="step-label">Confirmation</span>
              </div>
            </div>
          </div>

          <!-- Main Payment Layout -->
          <div class="payment-layout">
            <!-- Payment Details Card -->
            <div class="payment-details-card">
              <div class="card-header">
                <div class="payment-avatar">
                  <?php echo strtoupper(substr($order['first_name'], 0, 1) . substr($order['last_name'], 0, 1)); ?>
                </div>
                <div class="card-header-content">
                  <h3><?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?></h3>
                  <div class="order-id">Order #<?php echo $order['id']; ?></div>
                </div>
              </div>

              <div class="payment-details-section">
                <h4 class="section-title">
                  <i class="section-icon fas fa-credit-card"></i>
                  Payment Summary
                </h4>
                <div class="detail-item">
                  <span class="detail-label">Customer Name</span>
                  <span class="detail-value"><?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?></span>
                </div>
                <div class="detail-item">
                  <span class="detail-label">Order Date</span>
                  <span class="detail-value"><?php echo date('M j, Y', strtotime($order['created_at'])); ?></span>
                </div>
                <div class="detail-item">
                  <span class="detail-label">Payment Status</span>
                  <span class="detail-value" style="color: var(--color-warning-600);">Awaiting Payment</span>
                </div>
                <div class="detail-item total-amount">
                  <span class="detail-label">Total Amount</span>
                  <span class="detail-value">₵<?php echo number_format($order['total_price'], 2); ?></span>
                </div>
              </div>

              <div class="payment-details-section">
                <h4 class="section-title">
                  <i class="section-icon fas fa-shield-alt"></i>
                  Secure Payment with Paystack
                </h4>
                <div class="payment-methods">
                  <div class="payment-method">
                    <div class="method-icon card-icon">
                      <i class="fas fa-credit-card"></i>
                    </div>
                    <div class="method-info">
                      <h4>Credit/Debit Cards</h4>
                      <div class="method-details">Visa, Mastercard, Verve</div>
                    </div>
                  </div>
                  <div class="payment-method">
                    <div class="method-icon bank-icon">
                      <i class="fas fa-university"></i>
                    </div>
                    <div class="method-info">
                      <h4>Bank Transfer</h4>
                      <div class="method-details">Direct bank transfer</div>
                    </div>
                  </div>
                  <div class="payment-method">
                    <div class="method-icon mobile-icon">
                      <i class="fas fa-mobile-alt"></i>
                    </div>
                    <div class="method-info">
                      <h4>Mobile Money</h4>
                      <div class="method-details">MTN, Airtel, Vodafone</div>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Instructions Card -->
            <div class="instructions-card">
              <h3 class="section-title">
                <i class="section-icon fas fa-info-circle"></i>
                Secure Payment Instructions
              </h3>
              
              <div class="instructions-list">
                <div class="instruction-step">
                  <span class="step-number">1</span>
                  <span class="step-text">Click the "Pay with Paystack" button below to proceed to secure payment.</span>
                </div>
                <div class="instruction-step">
                  <span class="step-number">2</span>
                  <span class="step-text">You'll be redirected to Paystack's secure payment page where you can pay with your preferred method.</span>
                </div>
                <div class="instruction-step">
                  <span class="step-number">3</span>
                  <span class="step-text">After successful payment, you'll be redirected back to our site with confirmation.</span>
                </div>
                <div class="instruction-step">
                  <span class="step-number">4</span>
                  <span class="step-text">Your order will be automatically confirmed and the seller will be notified.</span>
                </div>
                <div class="instruction-step">
                  <span class="step-number">5</span>
                  <span class="step-text">You'll receive email confirmation and can track your order in your dashboard.</span>
                </div>
              </div>

              <div class="payment-actions">
                <button class="payment-btn cancel-payment-btn" onclick="window.location.href='unified-cart.php'">
                  <i class="btn-icon fas fa-arrow-left"></i>
                  Back to Cart
                </button>
                <button class="payment-btn pay-now-btn" id="payNowBtn">
                  <i class="btn-icon fas fa-lock"></i>
                  Pay with Paystack
                </button>
              </div>

              <!-- Payment Status Display -->
              <div class="payment-status" id="paymentStatus">
                <div class="status-icon"></div>
                <div class="status-message"></div>
              </div>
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

    <script src="scripts/script.js"></script>
    <script>
      // Initialize Paystack payment functionality
      document.addEventListener('DOMContentLoaded', function() {
        const payNowBtn = document.getElementById('payNowBtn');
        const statusDiv = document.getElementById('paymentStatus');
        
        if (payNowBtn) {
          payNowBtn.addEventListener('click', function() {
            // Show processing status
            statusDiv.style.display = 'flex';
            statusDiv.className = 'payment-status processing';
            statusDiv.innerHTML = '<div class="status-icon processing"><i class="fas fa-spinner fa-spin"></i></div><div class="status-message">Initializing secure payment...</div>';
            
            // Disable button during processing
            payNowBtn.disabled = true;
            payNowBtn.innerHTML = '<i class="btn-icon fas fa-spinner fa-spin"></i>Processing...';
            
            // Initialize Paystack payment
            fetch(window.location.href, {
              method: 'POST',
              headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
              },
              body: 'action=initialize_payment&order_id=<?php echo $order['id']; ?>'
            })
            .then(response => response.json())
            .then(data => {
              if (data.success) {
                statusDiv.className = 'payment-status success';
                statusDiv.innerHTML = '<div class="status-icon success"><i class="fas fa-check"></i></div><div class="status-message">Redirecting to secure payment page...</div>';
                
                // Redirect to Paystack payment page
                setTimeout(() => {
                  window.location.href = data.authorization_url;
                }, 1000);
              } else {
                statusDiv.className = 'payment-status error';
                statusDiv.innerHTML = '<div class="status-icon error"><i class="fas fa-times"></i></div><div class="status-message">' + (data.message || 'Payment initialization failed. Please try again.') + '</div>';
                payNowBtn.disabled = false;
                payNowBtn.innerHTML = '<i class="btn-icon fas fa-lock"></i>Pay with Paystack';
              }
            })
            .catch(error => {
              console.error('Error:', error);
              statusDiv.className = 'payment-status error';
              statusDiv.innerHTML = '<div class="status-icon error"><i class="fas fa-times"></i></div><div class="status-message">Network error. Please check your connection and try again.</div>';
              payNowBtn.disabled = false;
              payNowBtn.innerHTML = '<i class="btn-icon fas fa-lock"></i>Pay with Paystack';
            });
          });
        }
      });
    </script>
  </body>
</html>