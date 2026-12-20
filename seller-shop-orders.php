<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
  header('Location: sign-in.php');
  exit();
}

// Include your database connection
require_once 'config_files/config.php';
require_once 'config_files/image_helper.php';
require_once 'config_files/email_config_real.php';

// Get the logged-in user's ID and info
$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_full_name'] ?? '';

$success_message = '';
$error_message = '';

// Create connection
$conn = createConnection();

// Handle form submissions for order actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
  if (isset($_POST['action']) && isset($_POST['order_id'])) {
    $order_id = intval($_POST['order_id']);

    // Verify the order belongs to this seller
    $check_stmt = mysqli_prepare($conn, "SELECT id FROM orders WHERE id = ? AND seller_id = ?");
    mysqli_stmt_bind_param($check_stmt, "ii", $order_id, $user_id);
    mysqli_stmt_execute($check_stmt);
    mysqli_stmt_store_result($check_stmt);
    $order_exists = mysqli_stmt_num_rows($check_stmt) > 0;
    mysqli_stmt_close($check_stmt);

    if ($order_exists) {
      switch ($_POST['action']) {
        case 'confirm_order':
          // Update order status to confirmed
          $update_stmt = mysqli_prepare($conn, "UPDATE orders SET status = 'confirmed' WHERE id = ?");
          mysqli_stmt_bind_param($update_stmt, "i", $order_id);

          if (mysqli_stmt_execute($update_stmt)) {
            // Get order and buyer details for email
            $order_details_query = "
                SELECT o.*, o.delivery_address, o.phone_number,
                       buyer.first_name as buyer_first_name, buyer.last_name as buyer_last_name, buyer.email as buyer_email,
                       seller.first_name as seller_first_name, seller.last_name as seller_last_name
                FROM orders o
                JOIN users buyer ON o.buyer_id = buyer.id
                JOIN users seller ON o.seller_id = seller.id
                WHERE o.id = ?
            ";
            $details_stmt = mysqli_prepare($conn, $order_details_query);
            mysqli_stmt_bind_param($details_stmt, "i", $order_id);
            mysqli_stmt_execute($details_stmt);
            $details_result = mysqli_stmt_get_result($details_stmt);
            $order_details = mysqli_fetch_assoc($details_result);
            mysqli_stmt_close($details_stmt);
            
            // Create notification for buyer
            $buyer_id = intval($_POST['buyer_id']);
            $notification = "Your order #$order_id has been confirmed by the seller.";

            $notif_stmt = mysqli_prepare($conn, "INSERT INTO notifications (user_id, type, title, message, order_id) VALUES (?, 'order_confirmed', 'Order Confirmed', ?, ?)");
            mysqli_stmt_bind_param($notif_stmt, "isi", $buyer_id, $notification, $order_id);
            mysqli_stmt_execute($notif_stmt);
            mysqli_stmt_close($notif_stmt);

            // Send email notification to buyer
            if ($order_details) {
                $order_data = array(
                    'order_id' => $order_id,
                    'total_amount' => $order_details['total_price'],
                    'delivery_address' => $order_details['delivery_address'],
                    'phone' => $order_details['phone_number'],
                    'seller_name' => $order_details['seller_first_name'] . ' ' . $order_details['seller_last_name']
                );
                
                $buyer_data = array(
                    'email' => $order_details['buyer_email'],
                    'first_name' => $order_details['buyer_first_name'],
                    'last_name' => $order_details['buyer_last_name']
                );
                
                sendOrderNotification('order_confirmed_to_buyer', $order_data, $buyer_data);
            }

            $success_message = "Order #$order_id has been confirmed successfully!";
          } else {
            $error_message = "Error confirming order.";
          }
          mysqli_stmt_close($update_stmt);
          break;

        case 'reject_order':
          // Update order status to cancelled
          $update_stmt = mysqli_prepare($conn, "UPDATE orders SET status = 'cancelled' WHERE id = ?");
          mysqli_stmt_bind_param($update_stmt, "i", $order_id);

          if (mysqli_stmt_execute($update_stmt)) {
            // Create notification for buyer
            $buyer_id = intval($_POST['buyer_id']);
            $notification = "Your order #$order_id has been cancelled by the seller.";

            $notif_stmt = mysqli_prepare($conn, "INSERT INTO notifications (user_id, type, title, message, order_id) VALUES (?, 'order_cancelled', 'Order Cancelled', ?, ?)");
            mysqli_stmt_bind_param($notif_stmt, "isi", $buyer_id, $notification, $order_id);
            mysqli_stmt_execute($notif_stmt);
            mysqli_stmt_close($notif_stmt);

            // Return products to inventory
            $restore_stmt = mysqli_prepare($conn, "UPDATE products p JOIN order_items oi ON p.id = oi.product_id SET p.quantity = p.quantity + oi.quantity WHERE oi.order_id = ?");
            mysqli_stmt_bind_param($restore_stmt, "i", $order_id);
            mysqli_stmt_execute($restore_stmt);
            mysqli_stmt_close($restore_stmt);

            $success_message = "Order #$order_id has been cancelled and products returned to inventory.";
          } else {
            $error_message = "Error cancelling order.";
          }
          mysqli_stmt_close($update_stmt);
          break;

        case 'mark_shipped':
          // Update order status to shipped
          $update_stmt = mysqli_prepare($conn, "UPDATE orders SET status = 'shipped' WHERE id = ?");
          mysqli_stmt_bind_param($update_stmt, "i", $order_id);

          if (mysqli_stmt_execute($update_stmt)) {
            // Get order and buyer details for email
            $order_details_query = "
                SELECT o.*, o.delivery_address, o.phone_number,
                       buyer.first_name as buyer_first_name, buyer.last_name as buyer_last_name, buyer.email as buyer_email
                FROM orders o
                JOIN users buyer ON o.buyer_id = buyer.id
                WHERE o.id = ?
            ";
            $details_stmt = mysqli_prepare($conn, $order_details_query);
            mysqli_stmt_bind_param($details_stmt, "i", $order_id);
            mysqli_stmt_execute($details_stmt);
            $details_result = mysqli_stmt_get_result($details_stmt);
            $order_details = mysqli_fetch_assoc($details_result);
            mysqli_stmt_close($details_stmt);
            
            // Create notification for buyer
            $buyer_id = intval($_POST['buyer_id']);
            $notification = "Your order #$order_id has been shipped!";

            $notif_stmt = mysqli_prepare($conn, "INSERT INTO notifications (user_id, type, title, message, order_id) VALUES (?, 'order_shipped', 'Order Shipped', ?, ?)");
            mysqli_stmt_bind_param($notif_stmt, "isi", $buyer_id, $notification, $order_id);
            mysqli_stmt_execute($notif_stmt);
            mysqli_stmt_close($notif_stmt);

            // Send email notification to buyer
            if ($order_details) {
                $order_data = array(
                    'order_id' => $order_id,
                    'total_amount' => $order_details['total_price'],
                    'delivery_address' => $order_details['delivery_address'],
                    'phone' => $order_details['phone_number']
                );
                
                $buyer_data = array(
                    'email' => $order_details['buyer_email'],
                    'first_name' => $order_details['buyer_first_name'],
                    'last_name' => $order_details['buyer_last_name']
                );
                
                sendOrderNotification('order_shipped_to_buyer', $order_data, $buyer_data);
            }

            $success_message = "Order #$order_id has been marked as shipped!";
          } else {
            $error_message = "Error updating order status.";
          }
          mysqli_stmt_close($update_stmt);
          break;

        case 'mark_delivered':
          // Update order status to delivered
          $update_stmt = mysqli_prepare($conn, "UPDATE orders SET status = 'delivered' WHERE id = ?");
          mysqli_stmt_bind_param($update_stmt, "i", $order_id);

          if (mysqli_stmt_execute($update_stmt)) {
            // Get order and buyer details for email
            $order_details_query = "
                SELECT o.*, o.delivery_address, o.phone_number,
                       buyer.first_name as buyer_first_name, buyer.last_name as buyer_last_name, buyer.email as buyer_email
                FROM orders o
                JOIN users buyer ON o.buyer_id = buyer.id
                WHERE o.id = ?
            ";
            $details_stmt = mysqli_prepare($conn, $order_details_query);
            mysqli_stmt_bind_param($details_stmt, "i", $order_id);
            mysqli_stmt_execute($details_stmt);
            $details_result = mysqli_stmt_get_result($details_stmt);
            $order_details = mysqli_fetch_assoc($details_result);
            mysqli_stmt_close($details_stmt);
            
            // Create notification for buyer
            $buyer_id = intval($_POST['buyer_id']);
            $notification = "Your order #$order_id has been marked as delivered!";

            $notif_stmt = mysqli_prepare($conn, "INSERT INTO notifications (user_id, type, title, message, order_id) VALUES (?, 'order_delivered', 'Order Delivered', ?, ?)");
            mysqli_stmt_bind_param($notif_stmt, "isi", $buyer_id, $notification, $order_id);
            mysqli_stmt_execute($notif_stmt);
            mysqli_stmt_close($notif_stmt);

            // Send email notification to buyer
            if ($order_details) {
                $order_data = array(
                    'order_id' => $order_id,
                    'total_amount' => $order_details['total_price'],
                    'delivery_address' => $order_details['delivery_address'],
                    'phone' => $order_details['phone_number']
                );
                
                $buyer_data = array(
                    'email' => $order_details['buyer_email'],
                    'first_name' => $order_details['buyer_first_name'],
                    'last_name' => $order_details['buyer_last_name']
                );
                
                sendOrderNotification('order_delivered_to_buyer', $order_data, $buyer_data);
            }

            $success_message = "Order #$order_id has been marked as delivered!";
          } else {
            $error_message = "Error updating order status.";
          }
          mysqli_stmt_close($update_stmt);
          break;
      }
    } else {
      $error_message = "Invalid order or you don't have permission to manage this order.";
    }
  }
}

// Handle search functionality
$search_query = '';
if (isset($_GET['search']) && !empty($_GET['search'])) {
  $search_query = trim($_GET['search']);
}

// Fetch incoming orders
$orders_query = "
    SELECT o.id, o.buyer_id, o.total_price, o.delivery_cost, o.status, 
           o.delivery_address, o.phone_number, o.notes, o.created_at,
           u.first_name, u.last_name, u.email, u.location,
           GROUP_CONCAT(DISTINCT p.name SEPARATOR ', ') as product_names,
           GROUP_CONCAT(DISTINCT p.image SEPARATOR ', ') as product_images,
           SUM(oi.quantity) as total_quantity
    FROM orders o
    JOIN users u ON o.buyer_id = u.id
    JOIN order_items oi ON o.id = oi.order_id
    JOIN products p ON oi.product_id = p.id
    WHERE o.seller_id = ?";

// Add search condition if search query is provided
if (!empty($search_query)) {
  $orders_query .= " AND (o.id LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ? OR p.name LIKE ?)";
}

$orders_query .= " GROUP BY o.id ORDER BY o.created_at DESC";

$stmt = mysqli_prepare($conn, $orders_query);

if (!empty($search_query)) {
  $search_param = "%$search_query%";
  mysqli_stmt_bind_param($stmt, "issss", $user_id, $search_param, $search_param, $search_param, $search_param);
} else {
  mysqli_stmt_bind_param($stmt, "i", $user_id);
}

mysqli_stmt_execute($stmt);
$orders_result = mysqli_stmt_get_result($stmt);
$incoming_orders = mysqli_fetch_all($orders_result, MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

// Count orders by status
$status_counts = [
  'pending' => 0,
  'confirmed' => 0,
  'shipped' => 0,
  'delivered' => 0,
  'cancelled' => 0,
  'total' => count($incoming_orders)
];

foreach ($incoming_orders as $order) {
  if (isset($order['status']) && isset($status_counts[$order['status']])) {
    $status_counts[$order['status']]++;
  }
}

closeConnection($conn);
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Incoming Orders</title>
  <link rel="stylesheet" href="assets/fonts/inter.css" />
  <link rel="stylesheet" href="styles/styles.css?v=<?php echo time(); ?>" />
  <link rel="stylesheet" href="styles/product-grids.css?v=<?php echo time(); ?>" />
  <script src="scripts/script.js" defer></script>
  <script src="scripts/product-grid.js" defer></script>
  <style>
    /* ===== ENHANCED SELLER ORDER CARDS ===== */
    .message {
      padding: 16px 24px;
      margin: 16px 0;
      border-radius: 12px;
      text-align: center;
      font-weight: 500;
      border: 1px solid transparent;
    }

    .success {
      background: linear-gradient(135deg, rgba(34, 197, 94, 0.1) 0%, rgba(34, 197, 94, 0.05) 100%);
      color: #059669;
      border-color: rgba(34, 197, 94, 0.2);
    }

    .error {
      background: linear-gradient(135deg, rgba(239, 68, 68, 0.1) 0%, rgba(239, 68, 68, 0.05) 100%);
      color: #dc2626;
      border-color: rgba(239, 68, 68, 0.2);
    }

    /* Enhanced Status Filter */
    .status-filter {
      display: flex;
      gap: 12px;
      margin: 24px 0;
      flex-wrap: wrap;
      padding: 16px;
      background: var(--bg-secondary);
      border-radius: 16px;
      border: 1px solid var(--border-secondary);
    }

    .status-filter button {
      padding: 12px 20px;
      border: 2px solid transparent;
      border-radius: 25px;
      background: var(--bg-primary);
      cursor: pointer;
      font-size: 14px;
      font-weight: 600;
      transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
      position: relative;
      overflow: hidden;
    }

    .status-filter button:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
    }

    .status-filter button.active {
      background: linear-gradient(135deg, var(--brand-primary) 0%, #059669 100%);
      color: white;
      border-color: var(--brand-primary);
      box-shadow: 0 4px 15px rgba(34, 197, 94, 0.3);
    }

    /* Enhanced Order Cards */
    .seller-order-card {
      background: var(--bg-primary);
      border: 2px solid var(--border-secondary);
      border-radius: 20px;
      overflow: hidden;
      transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
      box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
      position: relative;
      height: auto;
      min-height: 500px;
    }

    .seller-order-card:hover {
      transform: translateY(-8px) scale(1.02);
      box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
      border-color: var(--brand-primary);
    }

    /* Enhanced Product Image for Seller Order Cards */
    .seller-order-card .product-image-container {
      position: relative;
      width: 100%;
      height: 240px;
      overflow: hidden;
      background: var(--bg-tertiary);
      aspect-ratio: unset; /* Override the 4/3 aspect ratio from product-grids.css */
    }

    .seller-order-card .product-image-enhanced {
      width: 100%;
      height: 100%;
      object-fit: cover;
      object-position: center;
      transition: transform 0.3s ease;
      display: block;
      max-width: 100%;
    }

    .seller-order-card:hover .product-image-enhanced {
      transform: scale(1.05);
    }

    /* Enhanced Status Badges in Cards */
    .seller-order-card .product-badge {
      padding: 8px 16px;
      border-radius: 20px;
      font-size: 13px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
      backdrop-filter: blur(10px);
      border: 2px solid rgba(255, 255, 255, 0.2);
    }

    .seller-order-card .product-badge-new {
      background: linear-gradient(135deg, #059669 0%, #10b981 100%);
      color: white;
    }

    .seller-order-card .product-badge-organic {
      background: linear-gradient(135deg, #0ea5e9 0%, #3b82f6 100%);
      color: white;
    }

    .seller-order-card .product-badge-sale {
      background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
      color: white;
    }

    .seller-order-card .product-badge-low-stock {
      background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
      color: white;
    }

    /* Enhanced Card Content Layout */
    .seller-order-card .product-content-enhanced {
      padding: 24px;
      background: linear-gradient(135deg, var(--bg-primary) 0%, var(--bg-secondary) 100%);
    }

    .seller-order-card .product-title-enhanced {
      font-size: 18px;
      font-weight: 700;
      color: var(--text-primary);
      margin-bottom: 8px;
      line-height: 1.3;
    }

    .seller-order-card .product-description-enhanced {
      font-size: 15px;
      color: var(--text-secondary);
      margin-bottom: 20px;
      font-weight: 500;
    }

    /* Priority Information Section */
    .order-priority-info {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 16px;
      margin-bottom: 20px;
      padding: 16px;
      background: rgba(34, 197, 94, 0.05);
      border-radius: 12px;
      border: 1px solid rgba(34, 197, 94, 0.1);
    }

    .priority-item {
      display: flex;
      flex-direction: column;
      gap: 4px;
    }

    .priority-label {
      font-size: 12px;
      font-weight: 600;
      text-transform: uppercase;
      color: var(--text-tertiary);
      letter-spacing: 0.5px;
    }

    .priority-value {
      font-size: 16px;
      font-weight: 700;
      color: var(--text-primary);
    }

    .priority-value.price {
      color: var(--brand-primary);
      font-size: 20px;
    }

    .priority-value.customer {
      color: var(--text-primary);
      font-size: 16px;
    }

    /* Enhanced Meta Information */
    .seller-order-card .product-meta-enhanced {
      display: grid;
      gap: 12px;
      margin-top: 16px;
    }

    .seller-order-card .product-seller-enhanced,
    .seller-order-card .product-location-enhanced,
    .seller-order-card .product-stock-enhanced {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 8px 12px;
      background: var(--bg-secondary);
      border-radius: 8px;
      font-size: 14px;
      font-weight: 500;
      transition: all 0.2s ease;
    }

    .seller-order-card .product-seller-enhanced:hover {
      background: var(--bg-tertiary);
    }

    .seller-order-card .product-seller-enhanced svg {
      color: var(--brand-primary);
      flex-shrink: 0;
    }

    /* Enhanced Action Buttons */
    .seller-order-card .product-actions-enhanced {
      padding: 24px;
      background: var(--bg-primary);
      border-top: 2px solid var(--border-secondary);
    }

    .action-button-group {
      display: flex;
      flex-direction: column;
      gap: 12px;
      width: 100%;
    }

    .primary-action,
    .secondary-action,
    .contact-action {
      width: 100%;
      padding: 14px 20px;
      border: none;
      border-radius: 12px;
      font-size: 14px;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
      text-decoration: none;
      text-align: center;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      position: relative;
      overflow: hidden;
    }

    .primary-action {
      background: linear-gradient(135deg, var(--brand-primary) 0%, #059669 100%);
      color: white;
      box-shadow: 0 4px 15px rgba(34, 197, 94, 0.3);
    }

    .primary-action:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 25px rgba(34, 197, 94, 0.4);
    }

    .secondary-action {
      background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
      color: white;
      box-shadow: 0 4px 15px rgba(239, 68, 68, 0.3);
    }

    .secondary-action:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 25px rgba(239, 68, 68, 0.4);
    }

    .contact-action {
      background: var(--bg-tertiary);
      color: var(--text-primary);
      border: 2px solid var(--border-secondary);
    }

    .contact-action:hover {
      background: var(--bg-secondary);
      border-color: var(--brand-primary);
      transform: translateY(-2px);
    }

    .disabled-action {
      background: var(--bg-tertiary) !important;
      color: var(--text-tertiary) !important;
      cursor: not-allowed !important;
      box-shadow: none !important;
    }

    .disabled-action:hover {
      transform: none !important;
    }

    /* Mobile Responsiveness */
    @media (max-width: 768px) {
      .status-filter {
        gap: 8px;
        padding: 12px;
      }

      .status-filter button {
        padding: 10px 16px;
        font-size: 13px;
      }

      .seller-order-card {
        border-radius: 16px;
        min-height: auto;
      }

      .seller-order-card .product-image-container {
        height: 200px; /* Slightly smaller on mobile */
      }

      .seller-order-card .product-content-enhanced {
        padding: 16px;
      }

      .order-priority-info {
        grid-template-columns: 1fr;
        gap: 12px;
        padding: 12px;
      }

      .priority-value.price {
        font-size: 18px;
      }

      .action-button-group {
        gap: 10px;
      }

      .primary-action,
      .secondary-action,
      .contact-action {
        padding: 12px 16px;
        font-size: 13px;
      }
    }

    /* Accessibility Enhancements */
    .seller-order-card:focus-within {
      outline: 3px solid var(--brand-primary);
      outline-offset: 2px;
    }

    .primary-action:focus,
    .secondary-action:focus,
    .contact-action:focus {
      outline: 3px solid var(--brand-primary);
      outline-offset: 2px;
    }

    .status-filter button:focus {
      outline: 3px solid var(--brand-primary);
      outline-offset: 2px;
    }

    /* High contrast mode support */
    @media (prefers-contrast: high) {
      .seller-order-card {
        border-width: 3px;
      }
      
      .primary-action,
      .secondary-action {
        border: 2px solid currentColor;
      }
    }

    /* Reduced motion support */
    @media (prefers-reduced-motion: reduce) {
      .seller-order-card,
      .primary-action,
      .secondary-action,
      .contact-action,
      .status-filter button {
        transition: none;
      }
      
      .seller-order-card:hover {
        transform: none;
      }
    }
  </style>
</head>

<body>
  <div class="page-wrapper">

    <!-- Navbar -->
    <?php include 'navbar.php'; ?>

    <!-- Main Content -->
    <main class="main-section">

        <!-- Page Title -->
        <section class="section-title">
          <h1 class="title">My Shop & Incoming Orders</h1>
        </section>

        <p style="text-align: center; color: #666; font-size: 16px; margin: -1rem 0 1rem 0; width: 100%; display: block;">Manage your shop orders and track customer purchases</p>

      <!-- Display Messages -->
      <?php if (!empty($success_message)): ?>
        <div class="message success"><?php echo htmlspecialchars($success_message); ?></div>
      <?php endif; ?>
      <?php if (!empty($error_message)): ?>
        <div class="message error"><?php echo htmlspecialchars($error_message); ?></div>
      <?php endif; ?>

      <!-- Search Bar Section -->
      <section class="search-section">
        <div class="search-label">Search for Order ID, Customer or Product</div>
        <form method="GET" action="" class="search-bar">
          <input type="search" name="search" class="search-input" value="<?php echo htmlspecialchars($search_query); ?>" placeholder="Enter order ID, customer name or product...">
          <button type="submit" class="search-button">Search</button>
          <?php if (!empty($search_query)): ?>
            <a href="seller-shop-orders.php" style="margin-left: 10px; color: #666; text-decoration: none;">Clear</a>
          <?php endif; ?>
        </form>
      </section>

      <!-- Order Status Filter -->
      <div class="status-filter">
        <button class="filter-btn active" data-status="all">
          All Orders (<?php echo $status_counts['total']; ?>)
        </button>
        <button class="filter-btn" data-status="pending">
          Pending (<?php echo $status_counts['pending']; ?>)
        </button>
        <button class="filter-btn" data-status="confirmed">
          Confirmed (<?php echo $status_counts['confirmed']; ?>)
        </button>
        <button class="filter-btn" data-status="shipped">
          Shipped (<?php echo $status_counts['shipped']; ?>)
        </button>
        <button class="filter-btn" data-status="delivered">
          Delivered (<?php echo $status_counts['delivered']; ?>)
        </button>
        <button class="filter-btn" data-status="cancelled">
          Cancelled (<?php echo $status_counts['cancelled']; ?>)
        </button>
      </div>

      <!-- Seller shop orders Section -->
      <section class="sellers-shop-orders-dashboard">

        <!-- LINK TO SETTINGS SECTION-->
        <section class="link-to-settings">
          <h6>To edit your shop details, go to settings</h6>
          <a href="settings.php">
            <button class="to-settings-button">Go to Settings</button>
          </a>
        </section>

        <!-- LINK TO REPORTS SECTION-->
        <section class="link-to-settings">
          <h6>Generate detailed sales reports for your business</h6>
          <a href="seller-reports.php">
            <button class="to-settings-button" style="background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);">📊 Generate Sales Reports</button>
          </a>
        </section>

        <section class="incoming-orders-section">
          <h3>
            <?php if ($status_counts['pending'] > 0): ?>
              <?php echo $status_counts['pending']; ?> new incoming order<?php echo $status_counts['pending'] != 1 ? 's' : ''; ?>
            <?php else: ?>
              Manage Your Orders
            <?php endif; ?>
          </h3>

          <!-- Seller shop orders GRID -->
          <div class="product-grid-enhanced">

            <?php if (empty($incoming_orders)): ?>
              <div class="products-empty-state">
                <div class="empty-state-icon">📦</div>
                <h3 class="empty-state-title">No orders found</h3>
                <p class="empty-state-description">You don't have any orders yet. When customers place orders, they will appear here.</p>
                <a href="user-dashboard.php" class="empty-state-action">
                  Manage Your Products
                </a>
              </div>
            <?php else: ?>
              <?php foreach ($incoming_orders as $order): ?>
                <div class="product-card-enhanced seller-order-card" data-status="<?php echo htmlspecialchars($order['status']); ?>">
                  <?php
                  // Get the first product image from concatenated image data
                  $image_sources = explode(', ', $order['product_images'] ?? '');
                  $first_image_data = !empty($image_sources[0]) ? trim($image_sources[0]) : null;
                  
                  // Use helper function to get the first image
                  $display_image = getProductFirstImage($first_image_data, 'Order Products', '340x180');
                  ?>
                  
                  <div class="product-image-container">
                    <img src="<?php echo htmlspecialchars($display_image); ?>" 
                         alt="Ordered products" 
                         class="product-image-enhanced lazy-load" 
                         loading="lazy">
                    
                    <!-- Order Status Badge -->
                    <div class="product-badge-container">
                      <div class="product-badge <?php 
                        switch($order['status']) {
                          case 'delivered': echo 'product-badge-new'; break;
                          case 'shipped': echo 'product-badge-organic'; break;
                          case 'cancelled': echo 'product-badge-low-stock'; break;
                          case 'pending': echo 'product-badge-sale'; break;
                          default: echo 'product-badge-sale';
                        }
                      ?>">
                        <?php echo ucfirst(htmlspecialchars($order['status'])); ?>
                      </div>
                    </div>
                  </div>

                  <div class="product-content-enhanced">
                    <!-- Priority Information Section -->
                    <div class="order-priority-info">
                      <div class="priority-item">
                        <span class="priority-label">Order Total</span>
                        <span class="priority-value price">₵<?php echo number_format($order['total_price'], 2); ?></span>
                      </div>
                      <div class="priority-item">
                        <span class="priority-label">Customer</span>
                        <span class="priority-value customer"><?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?></span>
                      </div>
                    </div>

                    <h3 class="product-title-enhanced">
                      <?php echo htmlspecialchars($order['product_names']); ?>
                    </h3>
                    <p class="product-description-enhanced">
                      Order #<?php echo $order['id']; ?> • <?php echo date('M j, Y g:i A', strtotime($order['created_at'])); ?>
                    </p>
                    
                    <div class="product-meta-enhanced">
                      <div class="product-stock-enhanced product-stock-medium">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                          <path d="M3 3h2l.4 2M7 13h10l4-8H5.4m0 0L7 13m0 0l-2.35 2.65M7 13h5.01M17 21a2 2 0 1 0 0-4 2 2 0 0 0 0 4zM9 21a2 2 0 1 0 0-4 2 2 0 0 0 0 4z"></path>
                        </svg>
                        <span><strong>Items:</strong> <?php echo $order['total_quantity']; ?></span>
                      </div>
                      
                      <?php if ($order['delivery_cost'] > 0): ?>
                        <div class="product-seller-enhanced">
                          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M16 3h5v5M21 3l-7 7M21 14v5h-5M14 21l7-7M3 10V5h5M3 5l7 7M10 3H5v5M3 3l7 7"></path>
                          </svg>
                          <span><strong>Delivery:</strong> ₵<?php echo number_format($order['delivery_cost'], 2); ?></span>
                        </div>
                      <?php endif; ?>
                      
                      <div class="product-location-enhanced">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                          <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                          <circle cx="12" cy="10" r="3"></circle>
                        </svg>
                        <span><strong>Address:</strong> <?php echo htmlspecialchars($order['delivery_address']); ?></span>
                      </div>
                      
                      <div class="product-seller-enhanced">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                          <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
                        </svg>
                        <span><strong>Phone:</strong> <?php echo htmlspecialchars($order['phone_number']); ?></span>
                      </div>
                      
                      <div class="product-seller-enhanced">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                          <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                          <polyline points="22,6 12,13 2,6"></polyline>
                        </svg>
                        <span><strong>Email:</strong> <?php echo htmlspecialchars($order['email']); ?></span>
                      </div>
                      
                      <?php if (!empty($order['notes'])): ?>
                        <div class="product-seller-enhanced" style="background: rgba(34, 197, 94, 0.1); border: 1px solid rgba(34, 197, 94, 0.2); border-radius: 8px; padding: 12px; margin-top: 8px;">
                          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                            <polyline points="14,2 14,8 20,8"></polyline>
                            <line x1="16" y1="13" x2="8" y2="13"></line>
                            <line x1="16" y1="17" x2="8" y2="17"></line>
                            <polyline points="10,9 9,9 8,9"></polyline>
                          </svg>
                          <span><strong>Special Notes:</strong> <?php echo htmlspecialchars($order['notes']); ?></span>
                        </div>
                      <?php endif; ?>
                    </div>
                  </div>

                  <div class="product-actions-enhanced">
                    <div class="action-button-group">
                      <?php if ($order['status'] == 'pending'): ?>
                        <form method="POST" action="">
                          <input type="hidden" name="action" value="confirm_order">
                          <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                          <input type="hidden" name="buyer_id" value="<?php echo $order['buyer_id']; ?>">
                          <button type="submit" 
                                  class="primary-action" 
                                  onclick="return confirm('Confirm this order?')"
                                  aria-label="Confirm Order #<?php echo $order['id']; ?>">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                              <polyline points="20,6 9,17 4,12"></polyline>
                            </svg>
                            Confirm Order
                          </button>
                        </form>

                        <form method="POST" action="">
                          <input type="hidden" name="action" value="reject_order">
                          <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                          <input type="hidden" name="buyer_id" value="<?php echo $order['buyer_id']; ?>">
                          <button type="submit" 
                                  class="secondary-action" 
                                  onclick="return confirm('Are you sure you want to reject this order? This will cancel the order and return products to inventory.')"
                                  aria-label="Reject Order #<?php echo $order['id']; ?>">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                              <line x1="18" y1="6" x2="6" y2="18"></line>
                              <line x1="6" y1="6" x2="18" y2="18"></line>
                            </svg>
                            Reject Order
                          </button>
                        </form>
                      <?php elseif ($order['status'] == 'confirmed'): ?>
                        <form method="POST" action="">
                          <input type="hidden" name="action" value="mark_shipped">
                          <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                          <input type="hidden" name="buyer_id" value="<?php echo $order['buyer_id']; ?>">
                          <button type="submit" 
                                  class="primary-action" 
                                  onclick="return confirm('Mark this order as shipped?')"
                                  aria-label="Mark Order #<?php echo $order['id']; ?> as Shipped">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                              <path d="M16 3h5v5M21 3l-7 7M21 14v5h-5M14 21l7-7"></path>
                            </svg>
                            Mark as Shipped
                          </button>
                        </form>

                        <form method="POST" action="">
                          <input type="hidden" name="action" value="reject_order">
                          <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                          <input type="hidden" name="buyer_id" value="<?php echo $order['buyer_id']; ?>">
                          <button type="submit" 
                                  class="secondary-action" 
                                  onclick="return confirm('Are you sure you want to cancel this order? This will return products to inventory.')"
                                  aria-label="Cancel Order #<?php echo $order['id']; ?>">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                              <line x1="18" y1="6" x2="6" y2="18"></line>
                              <line x1="6" y1="6" x2="18" y2="18"></line>
                            </svg>
                            Cancel Order
                          </button>
                        </form>
                      <?php elseif ($order['status'] == 'shipped'): ?>
                        <form method="POST" action="">
                          <input type="hidden" name="action" value="mark_delivered">
                          <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                          <input type="hidden" name="buyer_id" value="<?php echo $order['buyer_id']; ?>">
                          <button type="submit" 
                                  class="primary-action" 
                                  onclick="return confirm('Mark this order as delivered?')"
                                  aria-label="Mark Order #<?php echo $order['id']; ?> as Delivered">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                              <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                              <polyline points="22,4 12,14.01 9,11.01"></polyline>
                            </svg>
                            Mark as Delivered
                          </button>
                        </form>
                      <?php elseif ($order['status'] == 'delivered'): ?>
                        <button class="primary-action disabled-action" 
                                disabled
                                aria-label="Order #<?php echo $order['id']; ?> Completed">
                          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                            <polyline points="22,4 12,14.01 9,11.01"></polyline>
                          </svg>
                          Order Completed
                        </button>
                      <?php elseif ($order['status'] == 'cancelled'): ?>
                        <button class="secondary-action disabled-action" 
                                disabled
                                aria-label="Order #<?php echo $order['id']; ?> Cancelled">
                          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <line x1="18" y1="6" x2="6" y2="18"></line>
                            <line x1="6" y1="6" x2="18" y2="18"></line>
                          </svg>
                          Order Cancelled
                        </button>
                      <?php endif; ?>

                      <a href="mailto:<?php echo htmlspecialchars($order['email']); ?>" 
                         class="contact-action"
                         aria-label="Contact customer <?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?>">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                          <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                          <polyline points="22,6 12,13 2,6"></polyline>
                        </svg>
                        Contact Customer
                      </a>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>

          </div>
        </section>

      </section>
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
        <a href="logout.php" class="nav-item">Log Out</a>
      </div>
      <div class="footer-brand">
        <h2 class="brand-name">FARM2DOOR.COM</h2>
        <p class="brand-tagline" style="color: white;">Leveraging innovative e-commerce technology to solve food problems</p>
      </div>
    </footer>
  </div>

  <script>
    // Auto-hide messages after 5 seconds
    setTimeout(function() {
      var messages = document.querySelectorAll('.message');
      messages.forEach(function(message) {
        message.style.display = 'none';
      });
    }, 5000);

    // Status filter functionality
    document.querySelectorAll('.filter-btn').forEach(function(btn) {
      btn.addEventListener('click', function() {
        // Remove active class from all buttons
        document.querySelectorAll('.filter-btn').forEach(function(b) {
          b.classList.remove('active');
        });

        // Add active class to clicked button
        this.classList.add('active');

        // Get selected status
        var status = this.getAttribute('data-status');

        // Filter order cards
        document.querySelectorAll('.seller-order-card').forEach(function(card) {
          if (status === 'all' || card.getAttribute('data-status') === status) {
            card.style.display = 'flex';
          } else {
            card.style.display = 'none';
          }
        });
      });
    });
  </script>

  <script src="scripts/script.js"></script>
</body>

</html>