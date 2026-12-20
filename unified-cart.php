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

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_full_name'];

$success_message = '';
$error_message = '';

// Create connection
$conn = createConnection();

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
  header('Content-Type: application/json');

  switch ($_POST['action']) {
    case 'update_quantity':
      $cart_id = intval($_POST['cart_id']);
      $quantity = intval($_POST['quantity']);

      if ($quantity <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid quantity']);
        exit;
      }

      // Check product availability
      $check_stmt = mysqli_prepare($conn, "
        SELECT p.quantity, p.name 
        FROM cart c 
        JOIN products p ON c.product_id = p.id 
        WHERE c.id = ? AND c.user_id = ?
      ");
      mysqli_stmt_bind_param($check_stmt, "ii", $cart_id, $user_id);
      mysqli_stmt_execute($check_stmt);
      $check_result = mysqli_stmt_get_result($check_stmt);
      $product = mysqli_fetch_assoc($check_result);
      mysqli_stmt_close($check_stmt);

      if (!$product || $product['quantity'] < $quantity) {
        echo json_encode([
          'success' => false, 
          'message' => 'Insufficient stock. Available: ' . ($product['quantity'] ?? 0)
        ]);
        exit;
      }

      // Update quantity
      $update_stmt = mysqli_prepare($conn, "UPDATE cart SET quantity = ? WHERE id = ? AND user_id = ?");
      mysqli_stmt_bind_param($update_stmt, "iii", $quantity, $cart_id, $user_id);
      $success = mysqli_stmt_execute($update_stmt);
      mysqli_stmt_close($update_stmt);

      echo json_encode([
        'success' => $success,
        'message' => $success ? 'Quantity updated successfully' : 'Failed to update quantity'
      ]);
      exit;

    case 'remove_item':
      $cart_id = intval($_POST['cart_id']);

      $remove_stmt = mysqli_prepare($conn, "DELETE FROM cart WHERE id = ? AND user_id = ?");
      mysqli_stmt_bind_param($remove_stmt, "ii", $cart_id, $user_id);
      $success = mysqli_stmt_execute($remove_stmt);
      mysqli_stmt_close($remove_stmt);

      echo json_encode([
        'success' => $success,
        'message' => $success ? 'Item removed from cart' : 'Failed to remove item'
      ]);
      exit;

    case 'clear_cart':
      $clear_stmt = mysqli_prepare($conn, "DELETE FROM cart WHERE user_id = ?");
      mysqli_stmt_bind_param($clear_stmt, "i", $user_id);
      $success = mysqli_stmt_execute($clear_stmt);
      mysqli_stmt_close($clear_stmt);

      echo json_encode([
        'success' => $success,
        'message' => $success ? 'Cart cleared successfully' : 'Failed to clear cart'
      ]);
      exit;

    case 'place_order':
      $delivery_address = trim($_POST['delivery_address']);
      $phone_number = trim($_POST['phone_number']);
      $notes = trim($_POST['notes'] ?? '');

      if (empty($delivery_address) || empty($phone_number)) {
        echo json_encode([
          'success' => false,
          'message' => 'Delivery address and phone number are required'
        ]);
        exit;
      }

      // Start transaction
      mysqli_begin_transaction($conn);

      try {
        // Get all cart items with product and seller info
        $cart_query = "
          SELECT c.*, p.name, p.price, p.quantity as stock_quantity, p.user_id as seller_id 
          FROM cart c 
          JOIN products p ON c.product_id = p.id 
          WHERE c.user_id = ? AND p.status = 'active'
        ";
        $cart_stmt = mysqli_prepare($conn, $cart_query);
        mysqli_stmt_bind_param($cart_stmt, "i", $user_id);
        mysqli_stmt_execute($cart_stmt);
        $cart_result = mysqli_stmt_get_result($cart_stmt);
        $cart_items = mysqli_fetch_all($cart_result, MYSQLI_ASSOC);
        mysqli_stmt_close($cart_stmt);

        if (empty($cart_items)) {
          throw new Exception("Cart is empty");
        }

        // Check stock availability for all items
        foreach ($cart_items as $item) {
          if ($item['stock_quantity'] < $item['quantity']) {
            throw new Exception("Insufficient stock for " . $item['name'] . ". Available: " . $item['stock_quantity']);
          }
        }

        // Calculate totals
        $subtotal = 0;
        foreach ($cart_items as $item) {
          $subtotal += $item['price'] * $item['quantity'];
        }

        $delivery_cost = calculateDeliveryFee($subtotal);
        $total_amount = $subtotal + $delivery_cost;

        // Create unified order - use first seller as primary seller for the order
        $primary_seller_id = $cart_items[0]['seller_id'];
        $order_stmt = mysqli_prepare($conn, "
          INSERT INTO orders (buyer_id, seller_id, total_price, delivery_cost, delivery_address, phone_number, notes) 
          VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        mysqli_stmt_bind_param($order_stmt, "iiddsss", $user_id, $primary_seller_id, $total_amount, $delivery_cost, $delivery_address, $phone_number, $notes);

        if (!mysqli_stmt_execute($order_stmt)) {
          throw new Exception("Error creating order");
        }

        $order_id = mysqli_insert_id($conn);
        mysqli_stmt_close($order_stmt);

        // Add individual order items
        foreach ($cart_items as $item) {
          $item_subtotal = $item['price'] * $item['quantity'];
          $item_stmt = mysqli_prepare($conn, "
            INSERT INTO order_items (order_id, product_id, quantity, unit_price, total_price) 
            VALUES (?, ?, ?, ?, ?)
          ");
          mysqli_stmt_bind_param($item_stmt, "iiidd", $order_id, $item['product_id'], $item['quantity'], $item['price'], $item_subtotal);

          if (!mysqli_stmt_execute($item_stmt)) {
            throw new Exception("Error adding order item");
          }
          mysqli_stmt_close($item_stmt);

          // Update product quantity
          $update_stock_stmt = mysqli_prepare($conn, "UPDATE products SET quantity = quantity - ? WHERE id = ?");
          mysqli_stmt_bind_param($update_stock_stmt, "ii", $item['quantity'], $item['product_id']);

          if (!mysqli_stmt_execute($update_stock_stmt)) {
            throw new Exception("Error updating product stock");
          }
          mysqli_stmt_close($update_stock_stmt);
        }

        // Clear cart
        $clear_cart_stmt = mysqli_prepare($conn, "DELETE FROM cart WHERE user_id = ?");
        mysqli_stmt_bind_param($clear_cart_stmt, "i", $user_id);
        mysqli_stmt_execute($clear_cart_stmt);
        mysqli_stmt_close($clear_cart_stmt);

        // Commit transaction
        mysqli_commit($conn);

        echo json_encode([
          'success' => true,
          'message' => "Order placed successfully! Order ID: #$order_id",
          'order_id' => $order_id
        ]);

      } catch (Exception $e) {
        mysqli_rollback($conn);
        echo json_encode([
          'success' => false,
          'message' => $e->getMessage()
        ]);
      }
      exit;
  }
}

// Get cart items (flat structure - no seller grouping)
$cart_query = "
  SELECT c.*, p.name, p.price, p.image, p.quantity as stock_quantity, p.user_id as seller_id, p.category,
         u.first_name, u.last_name, COALESCE(u.location, CONCAT(u.city, ', ', u.region)) as location,
         (p.price * c.quantity) as item_total
  FROM cart c 
  JOIN products p ON c.product_id = p.id 
  JOIN users u ON p.user_id = u.id
  WHERE c.user_id = ? AND p.status = 'active'
  ORDER BY c.added_at DESC
";

$stmt = mysqli_prepare($conn, $cart_query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$cart_items = mysqli_fetch_all($result, MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

// Calculate unified cart summary
$cart_summary = getUnifiedCartSummary($user_id, $conn);

// Helper function to calculate delivery fee
function calculateDeliveryFee($subtotal) {
  if ($subtotal >= 100) return 0; // Free delivery for orders over ₵100
  if ($subtotal >= 50) return 5;  // ₵5 for orders ₵50-₵99
  return 10; // ₵10 for orders under ₵50
}

// Helper function to get unified cart summary
function getUnifiedCartSummary($user_id, $conn) {
  $summary_query = "
    SELECT 
      COUNT(*) as item_count,
      SUM(c.quantity) as total_quantity,
      SUM(p.price * c.quantity) as subtotal
    FROM cart c 
    JOIN products p ON c.product_id = p.id 
    WHERE c.user_id = ? AND p.status = 'active'
  ";
  
  $stmt = mysqli_prepare($conn, $summary_query);
  mysqli_stmt_bind_param($stmt, "i", $user_id);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  $summary = mysqli_fetch_assoc($result);
  mysqli_stmt_close($stmt);

  $subtotal = $summary['subtotal'] ?? 0;
  $delivery_cost = calculateDeliveryFee($subtotal);
  $total = $subtotal + $delivery_cost;

  return [
    'item_count' => (int)($summary['item_count'] ?? 0),
    'total_quantity' => (int)($summary['total_quantity'] ?? 0),
    'subtotal' => $subtotal,
    'delivery_cost' => $delivery_cost,
    'total' => $total,
    'free_delivery' => $subtotal >= 100
  ];
}

closeConnection($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Shopping Cart - Farm Fresh</title>
  
  <!-- Fonts -->
  <link rel="stylesheet" href="assets/fonts/inter.css">
  
  <!-- CSS Files -->
  <link rel="stylesheet" href="styles/foundation.css">
  <link rel="stylesheet" href="styles/layout-responsive.css">
  <link rel="stylesheet" href="styles/navbar-complete.css">
  <link rel="stylesheet" href="styles/unified-cart.css">
  
  <!-- Favicon -->
  <link rel="icon" type="image/png" href="icons/favicon.png">
</head>

<body>
  <?php include 'navbar.php'; ?>

  <main class="main-content">
    <div class="container">
      <!-- Page Header -->
      <div class="page-header">
        <div class="header-content">
          <h1 class="page-title">
            <span class="cart-icon">🛒</span>
            Shopping Cart
          </h1>
          <?php if (!empty($cart_items)): ?>
            <p class="cart-summary-text">
              <?php echo $cart_summary['total_quantity']; ?> items in your cart
            </p>
          <?php endif; ?>
        </div>
        
        <?php if (!empty($cart_items)): ?>
          <div class="header-actions">
            <button class="btn-clear-cart" onclick="clearCart()" title="Clear all items">
              <span class="icon">🗑️</span>
              Clear Cart
            </button>
          </div>
        <?php endif; ?>
      </div>

      <!-- Cart Content -->
      <div class="cart-layout">
        <?php if (empty($cart_items)): ?>
          <!-- Empty Cart State -->
          <div class="empty-cart-state">
            <div class="empty-cart-icon">🛒</div>
            <h2 class="empty-cart-title">Your cart is empty</h2>
            <p class="empty-cart-description">
              Looks like you haven't added any items to your cart yet.
              Start browsing our fresh products!
            </p>
            <a href="home.php" class="btn-start-shopping">
              <span class="icon">🌱</span>
              Start Shopping
            </a>
          </div>
        <?php else: ?>
          
          <!-- Cart Items -->
          <div class="cart-items-section">
            <div class="cart-items-grid">
              <?php foreach ($cart_items as $item): ?>
                <div class="cart-item" data-cart-id="<?php echo $item['id']; ?>">
                  <div class="item-image-container">
                    <img 
                      src="<?php echo getProductFirstImage($item['image'], $item['name'], '200x200'); ?>"
                      alt="<?php echo htmlspecialchars($item['name'] ?? 'Product'); ?>"
                      class="item-image"
                      loading="lazy"
                    >
                  </div>
                  
                  <div class="item-content">
                    <div class="item-header">
                      <h3 class="item-name"><?php echo htmlspecialchars($item['name'] ?? 'Unnamed Product'); ?></h3>
                      <button class="remove-item-btn" onclick="removeItem(<?php echo $item['id']; ?>)" title="Remove item">
                        <span class="icon">❌</span>
                      </button>
                    </div>
                    
                    <div class="item-meta">
                      <div class="seller-info">
                        <span class="seller-icon">👤</span>
                        <span class="seller-text">
                          Sold by <?php echo htmlspecialchars(($item['first_name'] ?? '') . ' ' . ($item['last_name'] ?? '')); ?>
                        </span>
                      </div>
                      <div class="location-info">
                        <span class="location-icon">📍</span>
                        <span class="location-text"><?php echo htmlspecialchars($item['location'] ?? 'Location not specified'); ?></span>
                      </div>
                      <div class="category-info">
                        <span class="category-icon">🏷️</span>
                        <span class="category-text"><?php echo htmlspecialchars($item['category'] ?? 'General'); ?></span>
                      </div>
                    </div>
                    
                    <div class="item-pricing">
                      <div class="price-info">
                        <span class="unit-price">₵<?php echo number_format($item['price'], 2); ?> each</span>
                        <span class="total-price">₵<?php echo number_format($item['item_total'], 2); ?></span>
                      </div>
                      
                      <div class="quantity-controls">
                        <button 
                          class="quantity-btn decrease" 
                          onclick="decreaseQuantity(<?php echo $item['id']; ?>)"
                          <?php echo $item['quantity'] <= 1 ? 'disabled' : ''; ?>
                        >
                          -
                        </button>
                        <input 
                          type="number" 
                          class="quantity-input" 
                          value="<?php echo $item['quantity']; ?>"
                          min="1" 
                          max="<?php echo $item['stock_quantity']; ?>"
                          onchange="updateQuantity(<?php echo $item['id']; ?>, this.value)"
                        >
                        <button 
                          class="quantity-btn increase" 
                          onclick="increaseQuantity(<?php echo $item['id']; ?>)"
                          <?php echo $item['quantity'] >= $item['stock_quantity'] ? 'disabled' : ''; ?>
                        >
                          +
                        </button>
                      </div>
                    </div>
                    
                    <div class="stock-status">
                      <?php if ($item['stock_quantity'] <= 5): ?>
                        <span class="stock-warning">⚠️ Only <?php echo $item['stock_quantity']; ?> left in stock</span>
                      <?php else: ?>
                        <span class="stock-available">✅ <?php echo $item['stock_quantity']; ?> available</span>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          </div>

          <!-- Order Summary Sidebar -->
          <div class="order-summary-section">
            <div class="order-summary-card">
              <h2 class="summary-title">Order Summary</h2>
              
              <div class="summary-details">
                <div class="summary-row">
                  <span class="summary-label">Items (<?php echo $cart_summary['total_quantity']; ?>)</span>
                  <span class="summary-value">₵<?php echo number_format($cart_summary['subtotal'], 2); ?></span>
                </div>
                
                <div class="summary-row">
                  <span class="summary-label">
                    Delivery
                    <?php if ($cart_summary['free_delivery']): ?>
                      <span class="free-badge">FREE</span>
                    <?php endif; ?>
                  </span>
                  <span class="summary-value">
                    <?php if ($cart_summary['delivery_cost'] > 0): ?>
                      ₵<?php echo number_format($cart_summary['delivery_cost'], 2); ?>
                    <?php else: ?>
                      FREE
                    <?php endif; ?>
                  </span>
                </div>
                
                <?php if (!$cart_summary['free_delivery'] && $cart_summary['subtotal'] < 100): ?>
                  <div class="delivery-promo">
                    <span class="promo-icon">🎯</span>
                    <small>Add ₵<?php echo number_format(100 - $cart_summary['subtotal'], 2); ?> more for free delivery!</small>
                  </div>
                <?php endif; ?>
                
                <div class="summary-row total-row">
                  <span class="summary-label">Total</span>
                  <span class="summary-value total-amount">₵<?php echo number_format($cart_summary['total'], 2); ?></span>
                </div>
              </div>
              
              <!-- Checkout Form -->
              <div class="checkout-form">
                <h3 class="form-title">Delivery Information</h3>
                
                <form id="orderForm" onsubmit="placeOrder(event)">
                  <div class="form-group">
                    <label for="delivery_address" class="form-label">Delivery Address *</label>
                    <textarea 
                      id="delivery_address" 
                      name="delivery_address" 
                      class="form-textarea"
                      placeholder="Enter your complete delivery address..."
                      required
                    ></textarea>
                  </div>
                  
                  <div class="form-group">
                    <label for="phone_number" class="form-label">Phone Number *</label>
                    <input 
                      type="tel" 
                      id="phone_number" 
                      name="phone_number" 
                      class="form-input"
                      placeholder="Your contact number..."
                      required
                    >
                  </div>
                  
                  <div class="form-group">
                    <label for="notes" class="form-label">Special Instructions</label>
                    <textarea 
                      id="notes" 
                      name="notes" 
                      class="form-textarea"
                      placeholder="Any special delivery instructions or notes..."
                      rows="3"
                    ></textarea>
                  </div>
                  
                  <button type="submit" class="checkout-btn">
                    <span class="btn-icon">💳</span>
                    <span class="btn-text">Place Order - ₵<?php echo number_format($cart_summary['total'], 2); ?></span>
                  </button>
                </form>
              </div>
            </div>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </main>

  <!-- Notification System -->
  <div id="notification-container" class="notification-container"></div>

  <!-- Loading Overlay -->
  <div id="loading-overlay" class="loading-overlay" style="display: none;">
    <div class="loading-spinner">
      <div class="spinner"></div>
      <p>Processing your request...</p>
    </div>
  </div>

  <!-- JavaScript -->
  <script src="scripts/unified-cart.js"></script>
</body>
</html>
