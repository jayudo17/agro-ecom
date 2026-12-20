<?php
session_start();

// Redirect to login if not authenticated
if (!isset($_SESSION['user_id'])) {
    header('Location: sign-in.php');
    exit();
}

// Include database connection and helpers
require_once 'config_files/config.php';
require_once 'config_files/image_helper.php';
require_once 'config_files/review_helper.php';

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_full_name'];

// Get product ID from URL
$product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($product_id <= 0) {
    header('Location: home.php');
    exit();
}

// Create connection
$conn = createConnection();

// Get product details with seller information
$product_query = "SELECT p.*, u.first_name, u.last_name, COALESCE(u.location, CONCAT(u.city, ', ', u.region)) as location, u.phone, u.email, u.profile_image, u.id as seller_id, u.description as seller_description
                  FROM products p 
                  JOIN users u ON p.user_id = u.id 
                  WHERE p.id = ? AND p.status = 'active'";

$stmt = mysqli_prepare($conn, $product_query);
mysqli_stmt_bind_param($stmt, "i", $product_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$product = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$product) {
    header('Location: home.php');
    exit();
}

// Check if product is in user's favorites
$is_favorite = false;
if ($user_id != $product['user_id']) {
    $fav_query = "SELECT id FROM favorites WHERE user_id = ? AND product_id = ?";
    $fav_stmt = mysqli_prepare($conn, $fav_query);
    mysqli_stmt_bind_param($fav_stmt, "ii", $user_id, $product_id);
    mysqli_stmt_execute($fav_stmt);
    $fav_result = mysqli_stmt_get_result($fav_stmt);
    $is_favorite = mysqli_num_rows($fav_result) > 0;
    mysqli_stmt_close($fav_stmt);
}

// Check if product is in user's cart
$cart_quantity = 0;
if ($user_id != $product['user_id']) {
    $cart_query = "SELECT quantity FROM cart WHERE user_id = ? AND product_id = ?";
    $cart_stmt = mysqli_prepare($conn, $cart_query);
    mysqli_stmt_bind_param($cart_stmt, "ii", $user_id, $product_id);
    mysqli_stmt_execute($cart_stmt);
    $cart_result = mysqli_stmt_get_result($cart_stmt);
    if ($cart_row = mysqli_fetch_assoc($cart_result)) {
        $cart_quantity = $cart_row['quantity'];
    }
    mysqli_stmt_close($cart_stmt);
}

// Get similar products (same category, different seller)
$similar_products_query = "SELECT p.*, u.first_name, u.last_name, COALESCE(u.location, CONCAT(u.city, ', ', u.region)) as location, u.id as seller_id 
                          FROM products p 
                          JOIN users u ON p.user_id = u.id 
                          WHERE p.category = ? AND p.id != ? AND p.status = 'active' AND p.quantity > 0 
                          ORDER BY p.created_at DESC 
                          LIMIT 6";

$similar_stmt = mysqli_prepare($conn, $similar_products_query);
mysqli_stmt_bind_param($similar_stmt, "si", $product['category'], $product_id);
mysqli_stmt_execute($similar_stmt);
$similar_result = mysqli_stmt_get_result($similar_stmt);
$similar_products = mysqli_fetch_all($similar_result, MYSQLI_ASSOC);
mysqli_stmt_close($similar_stmt);

// Get review data for this product (only if reviews table exists)
$reviews_enabled = false;
$review_stats = ['average_rating' => 0, 'total_reviews' => 0];
$reviews = [];
$total_review_count = 0;
$user_can_review = false;
$user_existing_review = null;

// Check if reviews table exists before trying to use review functions
$table_check = mysqli_query($conn, "SHOW TABLES LIKE 'reviews'");
if (mysqli_num_rows($table_check) > 0) {
    $reviews_enabled = true;
    try {
        $review_stats = getProductReviewStats($product_id);
        $reviews = getProductReviews($product_id, 3); // Get top 3 reviews initially
        $total_review_count = getProductReviewCount($product_id);
        $user_can_review = canUserReviewProduct($user_id, $product_id);
        $user_existing_review = getUserReviewForProduct($user_id, $product_id);
    } catch (Exception $e) {
        // If there's any error with reviews, disable them temporarily
        $reviews_enabled = false;
    }
}

// Handle POST requests
$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    if ($user_id == $product['user_id']) {
        $error_message = "You cannot perform actions on your own products.";
    } else {
        switch ($_POST['action']) {
            case 'toggle_favorite':
                if ($is_favorite) {
                    $delete_fav = "DELETE FROM favorites WHERE user_id = ? AND product_id = ?";
                    $delete_stmt = mysqli_prepare($conn, $delete_fav);
                    mysqli_stmt_bind_param($delete_stmt, "ii", $user_id, $product_id);
                    if (mysqli_stmt_execute($delete_stmt)) {
                        $success_message = "Product removed from favorites!";
                        $is_favorite = false;
                    }
                    mysqli_stmt_close($delete_stmt);
                } else {
                    $add_fav = "INSERT INTO favorites (user_id, product_id) VALUES (?, ?)";
                    $add_stmt = mysqli_prepare($conn, $add_fav);
                    mysqli_stmt_bind_param($add_stmt, "ii", $user_id, $product_id);
                    if (mysqli_stmt_execute($add_stmt)) {
                        $success_message = "Product added to favorites!";
                        $is_favorite = true;
                    }
                    mysqli_stmt_close($add_stmt);
                }
                break;
                
            case 'add_to_cart':
                $quantity = intval($_POST['quantity']);
                if ($quantity > 0 && $quantity <= $product['quantity']) {
                    $check_cart = "SELECT quantity FROM cart WHERE user_id = ? AND product_id = ?";
                    $check_stmt = mysqli_prepare($conn, $check_cart);
                    mysqli_stmt_bind_param($check_stmt, "ii", $user_id, $product_id);
                    mysqli_stmt_execute($check_stmt);
                    $check_result = mysqli_stmt_get_result($check_stmt);
                    
                    if ($existing = mysqli_fetch_assoc($check_result)) {
                        $new_quantity = $existing['quantity'] + $quantity;
                        if ($new_quantity <= $product['quantity']) {
                            $update_cart = "UPDATE cart SET quantity = ? WHERE user_id = ? AND product_id = ?";
                            $update_stmt = mysqli_prepare($conn, $update_cart);
                            mysqli_stmt_bind_param($update_stmt, "iii", $new_quantity, $user_id, $product_id);
                            mysqli_stmt_execute($update_stmt);
                            $success_message = "Cart updated with {$quantity} more items!";
                            $cart_quantity = $new_quantity;
                            mysqli_stmt_close($update_stmt);
                        } else {
                            $error_message = "Not enough stock available!";
                        }
                    } else {
                        $add_cart = "INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)";
                        $add_stmt = mysqli_prepare($conn, $add_cart);
                        mysqli_stmt_bind_param($add_stmt, "iii", $user_id, $product_id, $quantity);
                        mysqli_stmt_execute($add_stmt);
                        $success_message = "Product added to cart!";
                        $cart_quantity = $quantity;
                        mysqli_stmt_close($add_stmt);
                    }
                    mysqli_stmt_close($check_stmt);
                } else {
                    $error_message = "Invalid quantity specified!";
                }
                break;
                
            case 'report_fraud':
                $report_details = trim($_POST['fraud_details']);
                
                if (empty($report_details)) {
                    $error_message = "Please provide details about the fraudulent activity.";
                    break;
                }
                
                // Include the fraud report handler
                require_once 'config_files/fraud_report_handler.php';
                
                // Add product and seller context to the report
                $report_with_context = "PRODUCT FRAUD REPORT\n";
                $report_with_context .= "Product: " . $product['name'] . " (ID: " . $product['id'] . ")\n";
                $report_with_context .= "Seller: " . $product['first_name'] . " " . $product['last_name'] . " (ID: " . $product['seller_id'] . ")\n";
                $report_with_context .= "Price: ₵" . number_format($product['price'], 2) . "\n\n";
                $report_with_context .= "Report Details:\n" . $report_details;
                
                // Process the fraud report (saves to database and sends emails)
                $result = processFraudReport($user_id, $report_with_context, $conn);
                
                if ($result['success']) {
                    $success_message = $result['message'];
                } else {
                    $error_message = $result['message'];
                }
                break;
        }
    }
}

closeConnection($conn);

// Get product images
$product_images = getProductAllImages($product['image']);
if (empty($product_images)) {
    $product_images = [getProductFirstImage($product['image'], $product['name'], '600x600')];
}

// Determine stock status
$stock_status = 'high';
$stock_class = '';
if ($product['quantity'] == 0) {
    $stock_status = 'out';
    $stock_class = 'out-of-stock';
} elseif ($product['quantity'] <= 10) {
    $stock_status = 'low';
    $stock_class = 'low-stock';
} elseif ($product['quantity'] <= 50) {
    $stock_status = 'medium';
    $stock_class = 'medium-stock';
}
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title><?php echo htmlspecialchars($product['name']); ?> - Farm2Door</title>
    <link rel="stylesheet" href="assets/fonts/inter.css">
    <link rel="stylesheet" href="styles/styles.css?v=<?php echo time(); ?>"/>
    
    <style>
      /* Page wrapper specific styling - zero gap */
      .page-wrapper {
        gap: 0;
      }

      /* New Favorite Button Style - Copy of Add to Cart but with Red Colors */
      .btn-favorite-new {
        flex: 1;
        padding: var(--space-4) var(--space-6);
        background: #dc2626;
        color: white;
        border: none;
        border-radius: var(--radius-lg);
        font-size: var(--font-size-base);
        font-weight: var(--font-weight-semibold);
        cursor: pointer;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: var(--space-2);
        box-shadow: var(--shadow-sm);
        min-height: 52px;
        width: 100%;
      }

      .btn-favorite-new:hover {
        background: #b91c1c;
        transform: translateY(-2px);
        box-shadow: var(--shadow-lg);
      }

      .btn-favorite-new:active {
        transform: translateY(0);
      }

      .btn-favorite-new.favorited {
        background: #dc2626;
      }

      .btn-favorite-new.favorited:hover {
        background: #b91c1c;
      }

      .favorite-form {
        display: flex;
        width: 100%;
      }

      /* Action buttons container styling for side-by-side layout */
      .product-actions .action-buttons {
        margin-bottom: 0;
      }

      .product-actions .action-buttons:last-child {
        margin-bottom: 0;
      }

      /* Side-by-side layout for action buttons */
      .actions-container {
        display: flex;
        gap: var(--space-3);
        align-items: stretch;
        width: 100%;
      }

      .actions-container .action-buttons,
      .actions-container .favorite-form {
        flex: 1;
        margin: 0;
      }

      .actions-container .favorite-form .action-buttons {
        margin-bottom: 0;
        margin-top: 0;
      }

      /* Responsive adjustments for smaller screens */
      @media (max-width: 640px) {
        .actions-container {
          flex-direction: column;
        }
        
        .btn-favorite-new span:last-child,
        .btn-add-cart span:last-child {
          display: none;
        }
      }

      /* Seller actions container for side-by-side layout */
      .seller-actions-container {
        display: flex;
        gap: var(--space-3);
        align-items: stretch;
        width: 100%;
        margin-top: var(--space-3);
      }

      .seller-actions-container .btn-visit-shop,
      .seller-actions-container .btn-report-fraud {
        flex: 1;
        margin-top: 0;
        width: auto;
      }

      /* Responsive adjustments for seller actions */
      @media (max-width: 640px) {
        .seller-actions-container {
          flex-direction: column;
        }
        
        .btn-visit-shop span:last-child,
        .btn-report-fraud span:last-child {
          display: none;
        }
      }

      /* Report Fraud Button - Copy of Visit Shop styling with Red accent */
      .btn-report-fraud {
        padding: var(--space-4) var(--space-6);
        background: var(--bg-secondary);
        border: 2px solid var(--border-secondary);
        border-radius: var(--radius-lg);
        color: var(--text-primary);
        text-decoration: none;
        font-weight: var(--font-weight-semibold);
        transition: all 0.3s ease;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: var(--space-2);
        font-size: var(--font-size-base);
        box-shadow: var(--shadow-sm);
        cursor: pointer;
        font-family: var(--font-family-primary);
        white-space: nowrap;
        margin-top: var(--space-3);
        width: 100%;
      }
      
      .btn-report-fraud:hover {
        background: #dc2626;
        color: white;
        border-color: #dc2626;
        transform: translateY(-2px);
        box-shadow: var(--shadow-md);
      }
      
      /* Modal Styles */
      .modal {
        position: fixed;
        z-index: 1000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0,0,0,0.6);
        backdrop-filter: blur(4px);
        animation: fadeIn 0.2s ease-out;
      }
      
      .modal-content {
        background-color: var(--bg-primary);
        margin: 5% auto;
        padding: var(--space-8);
        border: 1px solid var(--border-secondary);
        border-radius: var(--radius-2xl);
        width: 90%;
        max-width: 500px;
        box-shadow: var(--shadow-2xl);
        animation: slideInFromTop 0.3s ease-out;
      }
      
      .modal-content h2 {
        margin: 0 0 var(--space-4) 0;
        color: var(--text-primary);
        font-size: var(--font-size-xl);
      }
      
      .modal-content p {
        color: var(--text-secondary);
        margin-bottom: var(--space-6);
        line-height: var(--line-height-relaxed);
      }
      
      .close {
        color: var(--text-muted);
        float: right;
        font-size: var(--font-size-2xl);
        font-weight: var(--font-weight-bold);
        cursor: pointer;
        transition: var(--transition-all);
        margin: calc(var(--space-2) * -1) 0 var(--space-4) 0;
      }
      
      .close:hover {
        color: var(--text-primary);
        transform: scale(1.1);
      }
      
      .form-group {
        display: flex;
        flex-direction: column;
        gap: var(--space-2);
        margin-bottom: var(--space-6);
      }
      
      .form-group label {
        font-weight: var(--font-weight-semibold);
        color: var(--text-primary);
        font-size: var(--font-size-sm);
      }
      
      .form-group textarea {
        padding: var(--space-3) var(--space-4);
        border: 1px solid var(--border-secondary);
        border-radius: var(--radius-md);
        font-size: var(--font-size-base);
        transition: var(--transition-all);
        background: var(--bg-white);
        font-family: var(--font-family-primary);
        min-height: 120px;
        resize: vertical;
        line-height: var(--line-height-relaxed);
      }
      
      .form-group textarea:focus {
        outline: none;
        border-color: var(--border-focus);
        box-shadow: var(--shadow-focus);
      }
      
      .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: var(--space-2);
        padding: var(--space-3) var(--space-6);
        border: 1px solid transparent;
        border-radius: var(--radius-lg);
        font-size: var(--font-size-sm);
        font-weight: var(--font-weight-medium);
        font-family: var(--font-family-primary);
        text-decoration: none;
        cursor: pointer;
        transition: var(--transition-all);
        white-space: nowrap;
        min-height: var(--size-button-base);
        margin-top: var(--space-4);
      }
      
      .btn-primary {
        background-color: #16a34a !important;
        color: white !important;
        border-color: #16a34a !important;
        box-shadow: var(--shadow-sm) !important;
        opacity: 1 !important;
        visibility: visible !important;
      }
      
      .btn-primary:hover {
        background-color: #15803d;
        border-color: #15803d;
        box-shadow: var(--shadow-md);
        transform: translateY(-1px);
      }
      
      .btn-secondary {
        background-color: var(--bg-secondary) !important;
        color: var(--text-secondary) !important;
        border-color: var(--border-secondary) !important;
        opacity: 1 !important;
        visibility: visible !important;
      }
      
      .btn-secondary:hover {
        background-color: var(--bg-tertiary);
        color: var(--text-primary);
        border-color: var(--border-accent);
        box-shadow: var(--shadow-sm);
      }
      
      /* Animations */
      @keyframes fadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
      }
      
      @keyframes slideInFromTop {
        from {
          opacity: 0;
          transform: translateY(-20px);
        }
        to {
          opacity: 1;
          transform: translateY(0);
        }
      }
    </style>
    <link rel="stylesheet" href="styles/product-grids.css?v=<?php echo time(); ?>"/>
    <link rel="stylesheet" href="styles/product-detail-modern.css?v=<?php echo time(); ?>"/>
    <link rel="stylesheet" href="styles/reviews.css?v=<?php echo time(); ?>"/>
  </head>

  <body>
    <div class="page-wrapper">
      <?php include 'navbar.php'; ?>

      <!-- Product Detail Hero with Breadcrumb -->
      <section class="product-detail-hero">
        <div class="container">
          <!-- Breadcrumb Navigation -->
          <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="home.php">🏠 Home</a>
            <span class="breadcrumb-separator">›</span>
            <a href="home.php?category=<?php echo urlencode($product['category']); ?>"><?php echo htmlspecialchars($product['category']); ?></a>
            <span class="breadcrumb-separator">›</span>
            <span aria-current="page"><?php echo htmlspecialchars($product['name']); ?></span>
          </nav>
        </div>
      </section>

      <!-- Main Content -->
      <main class="product-detail-container">
        
        <!-- Success/Error Messages -->
        <?php if (!empty($success_message)): ?>
          <div class="message success" role="alert" aria-live="polite"><?php echo htmlspecialchars($success_message); ?></div>
        <?php endif; ?>
        
        <?php if (!empty($error_message)): ?>
          <div class="message error" role="alert" aria-live="assertive"><?php echo htmlspecialchars($error_message); ?></div>
        <?php endif; ?>
        
        <?php if ($user_id == $product['user_id']): ?>
          <div class="message owner-message" role="alert">
            This is your product. <a href="user-dashboard.php">Manage your products</a> or <a href="seller-shop-orders.php">view orders</a>.
          </div>
        <?php endif; ?>

        <!-- Product Detail Grid -->
        <div class="product-detail-grid">
          
          <!-- Product Gallery -->
          <section class="product-gallery" aria-label="Product Images">
            <div class="gallery-main">
              <?php foreach ($product_images as $index => $image): ?>
                <img 
                  src="<?php echo htmlspecialchars($image); ?>" 
                  alt="<?php echo htmlspecialchars($product['name']); ?> - Image <?php echo $index + 1; ?>" 
                  class="gallery-image <?php echo $index === 0 ? 'active' : 'hidden'; ?>"
                  loading="<?php echo $index === 0 ? 'eager' : 'lazy'; ?>"
                  data-index="<?php echo $index; ?>"
                >
              <?php endforeach; ?>
              
              <?php if (count($product_images) > 1): ?>
                <button 
                  class="gallery-nav gallery-prev" 
                  onclick="changeImage(-1)"
                  aria-label="Previous image"
                  title="Previous image"
                >‹</button>
                <button 
                  class="gallery-nav gallery-next" 
                  onclick="changeImage(1)"
                  aria-label="Next image"
                  title="Next image"
                >›</button>
              <?php endif; ?>
            </div>
            
            <?php if (count($product_images) > 1): ?>
              <div class="gallery-thumbnails" role="tablist" aria-label="Product image thumbnails">
                <?php foreach ($product_images as $index => $image): ?>
                  <button 
                    class="thumbnail <?php echo $index === 0 ? 'active' : ''; ?>" 
                    onclick="showImage(<?php echo $index; ?>)"
                    role="tab"
                    aria-selected="<?php echo $index === 0 ? 'true' : 'false'; ?>"
                    aria-controls="gallery-image-<?php echo $index; ?>"
                    title="View image <?php echo $index + 1; ?>"
                  >
                    <img 
                      src="<?php echo htmlspecialchars($image); ?>" 
                      alt="Thumbnail <?php echo $index + 1; ?>"
                      loading="lazy"
                    >
                  </button>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </section>
          
          <!-- Product Information -->
          <section class="product-info" aria-label="Product Details">
            
            <!-- Product Header -->
            <div class="product-header">
              <h1 class="product-title" onclick="window.location.reload()">
                <?php echo htmlspecialchars($product['name']); ?>
              </h1>
              
              <div class="product-price-section">
                <span class="product-price" aria-label="Price">
                  ₵<?php echo number_format($product['price'], 2); ?>
                </span>
                <span class="product-price-unit">per unit</span>
              </div>
              
              <div class="product-meta" role="list" aria-label="Product details">
                <div class="meta-item" role="listitem">
                  <span class="meta-icon" aria-hidden="true">📍</span>
                  <span>
                    <strong>Location:</strong> 
                    <?php echo htmlspecialchars($product['location'] ?: 'Location not specified'); ?>
                  </span>
                </div>
                <div class="meta-item" role="listitem">
                  <span class="meta-icon" aria-hidden="true">🏷️</span>
                  <span>
                    <strong>Category:</strong> 
                    <a href="home.php?category=<?php echo urlencode($product['category']); ?>" 
                       style="color: var(--brand-primary); text-decoration: none;">
                      <?php echo htmlspecialchars($product['category']); ?>
                    </a>
                  </span>
                </div>
                <div class="meta-item" role="listitem">
                  <span class="meta-icon" aria-hidden="true">📦</span>
                  <span>
                    <strong>Stock:</strong>
                    <span class="stock-badge <?php echo $stock_class; ?>" aria-label="Stock status">
                      <?php 
                      if ($product['quantity'] == 0) {
                          echo "Out of Stock";
                      } elseif ($product['quantity'] <= 10) {
                          echo "Low Stock - {$product['quantity']} left";
                      } else {
                          echo "{$product['quantity']} Available";
                      }
                      ?>
                    </span>
                  </span>
                </div>
                <div class="meta-item" role="listitem">
                  <span class="meta-icon" aria-hidden="true">📅</span>
                  <span>
                    <strong>Listed:</strong> 
                    <time datetime="<?php echo $product['created_at']; ?>">
                      <?php echo date('M j, Y', strtotime($product['created_at'])); ?>
                    </time>
                  </span>
                </div>
              </div>
            </div>
            
            <!-- Product Actions -->
            <?php if ($user_id != $product['user_id'] && $product['quantity'] > 0): ?>
              <div class="product-actions" aria-label="Product actions">
                <form method="POST" class="add-to-cart-form" id="addToCartForm" style="display: flex; flex-direction: column;">
                  <input type="hidden" name="action" value="add_to_cart">
                  
                  <div class="quantity-section">
                    <label for="quantity-input" class="quantity-label">
                      Select Quantity
                    </label>
                    <div class="quantity-controls" role="group" aria-labelledby="quantity-label">
                      <button 
                        type="button" 
                        class="quantity-btn" 
                        onclick="decreaseQuantity()"
                        aria-label="Decrease quantity"
                        title="Decrease quantity"
                      >−</button>
                      <input 
                        type="number" 
                        name="quantity" 
                        class="quantity-input" 
                        value="1" 
                        min="1" 
                        max="<?php echo $product['quantity']; ?>"
                        id="quantity-input"
                        aria-label="Quantity"
                        aria-describedby="stock-info"
                      >
                      <button 
                        type="button" 
                        class="quantity-btn" 
                        onclick="increaseQuantity()"
                        aria-label="Increase quantity"
                        title="Increase quantity"
                      >+</button>
                    </div>
                    
                    <div id="stock-info" class="sr-only">
                      Maximum available: <?php echo $product['quantity']; ?>
                    </div>
                    
                    <?php if ($cart_quantity > 0): ?>
                      <div class="cart-status">
                        Currently <?php echo $cart_quantity; ?> item<?php echo $cart_quantity > 1 ? 's' : ''; ?> in your cart
                      </div>
                    <?php endif; ?>
                  </div>
                  
                  <div class="actions-container" style="margin-top: var(--space-6);">
                    <div class="action-buttons">
                      <button 
                        type="submit" 
                        class="btn-add-cart"
                        aria-describedby="cart-help"
                        title="Add selected quantity to cart"
                      >
                        <span aria-hidden="true">🛒</span>
                        <span>Add to Cart</span>
                      </button>
                      
                      <div id="cart-help" class="sr-only">
                        This will add the selected quantity to your shopping cart
                      </div>
                    </div>
                </form>
                
                <form method="POST" class="favorite-form">
                  <input type="hidden" name="action" value="toggle_favorite">
                  <div class="action-buttons">
                    <button 
                      type="submit" 
                      class="btn-favorite-new <?php echo $is_favorite ? 'favorited' : ''; ?>"
                      aria-label="<?php echo $is_favorite ? 'Remove from favorites' : 'Add to favorites'; ?>"
                      title="<?php echo $is_favorite ? 'Remove from favorites' : 'Add to favorites'; ?>"
                    >
                      <span aria-hidden="true"><?php echo $is_favorite ? '❤️' : '🤍'; ?></span>
                      <span><?php echo $is_favorite ? 'Remove from Favorites' : 'Add to Favorites'; ?></span>
                    </button>
                  </div>
                </form>
                  </div>
              </div>
            <?php elseif ($product['quantity'] == 0): ?>
              <div class="product-actions">
                <div class="message error">
                  <span>📦 This product is currently out of stock</span>
                </div>
                <div class="action-buttons">
                  <form method="POST" class="favorite-form">
                    <input type="hidden" name="action" value="toggle_favorite">
                    <button 
                      type="submit" 
                      class="btn-favorite-new <?php echo $is_favorite ? 'favorited' : ''; ?>"
                      aria-label="<?php echo $is_favorite ? 'Remove from favorites' : 'Add to favorites'; ?>"
                      title="<?php echo $is_favorite ? 'Remove from favorites' : 'Add to favorites'; ?>"
                    >
                      <span aria-hidden="true"><?php echo $is_favorite ? '❤️' : '🤍'; ?></span>
                      <span><?php echo $is_favorite ? 'Remove from Favorites' : 'Add to Favorites'; ?></span>
                    </button>
                  </form>
                </div>
              </div>
            <?php endif; ?>
            
            <!-- Seller Information -->
            <div class="seller-card" role="region" aria-label="Seller information">
              <div class="seller-header">
                <div class="seller-avatar">
                  <img 
                    src="<?php echo !empty($product['profile_image']) ? 'uploads/profile/' . htmlspecialchars($product['profile_image']) : 'assets/default-profile.png'; ?>" 
                    alt="Profile picture of <?php echo htmlspecialchars($product['first_name'] . ' ' . $product['last_name']); ?>"
                    loading="lazy"
                  >
                </div>
                <div class="seller-info">
                  <h3><?php echo htmlspecialchars($product['first_name'] . ' ' . $product['last_name']); ?></h3>
                  <div class="seller-location">
                    <span aria-hidden="true">📍</span>
                    <?php echo htmlspecialchars($product['location'] ?: 'Location not specified'); ?>
                  </div>
                </div>
              </div>
              
              <div class="seller-contact" role="list" aria-label="Contact information">
                <?php if (!empty($product['phone'])): ?>
                  <div class="contact-item" role="listitem">
                    <span aria-hidden="true">📞</span>
                    <span>
                      <strong>Phone:</strong>
                      <a href="tel:<?php echo htmlspecialchars($product['phone']); ?>" 
                         style="color: var(--brand-primary); text-decoration: none;">
                        <?php echo htmlspecialchars($product['phone']); ?>
                      </a>
                    </span>
                  </div>
                <?php endif; ?>
                <div class="contact-item" role="listitem">
                  <span aria-hidden="true">✉️</span>
                  <span>
                    <strong>Email:</strong>
                    <a href="mailto:<?php echo htmlspecialchars($product['email']); ?>" 
                       style="color: var(--brand-primary); text-decoration: none;">
                      <?php echo htmlspecialchars($product['email']); ?>
                    </a>
                  </span>
                </div>
              </div>
              
              <div class="seller-actions-container">
                <a 
                  href="seller-detail.php?seller_id=<?php echo $product['seller_id']; ?>" 
                  class="btn-visit-shop"
                  title="View all products from this seller"
                >
                  <span aria-hidden="true">🏪</span>
                  <span>Visit Shop</span>
                </a>
                
                <button 
                  type="button" 
                  class="btn-report-fraud"
                  onclick="openReportModal()"
                  title="Report suspicious activity related to this product or seller"
                >
                  <span aria-hidden="true">⚠️</span>
                  <span>Report Fraud</span>
                </button>
              </div>
            </div>
          </section>
        </div>
        
        <!-- Product Description -->
        <?php if (!empty($product['description'])): ?>
          <section class="product-description-section" aria-labelledby="description-title">
            <h2 id="description-title" class="description-title">About This Product</h2>
            <div class="description-content">
              <?php echo nl2br(htmlspecialchars($product['description'])); ?>
            </div>
          </section>
        <?php endif; ?>
        
        <!-- Reviews Section -->
        <?php if ($reviews_enabled): ?>
        <section class="reviews-section" aria-labelledby="reviews-title" data-product-id="<?php echo $product_id; ?>">
          <h2 id="reviews-title">Customer Reviews</h2>
          
          <!-- Review Form (only show if user can review) -->
          <?php if ($user_can_review && !$user_existing_review): ?>
            <div class="review-form">
              <h3>Write a Review</h3>
              <form id="reviewForm" method="POST">
                <input type="hidden" name="product_id" value="<?php echo $product_id; ?>">
                
                <div class="form-group">
                  <label>Your Rating</label>
                  <div class="rating-input">
                    <input type="radio" name="rating" value="1" id="star1">
                    <label for="star1">★</label>
                    <input type="radio" name="rating" value="2" id="star2">
                    <label for="star2">★</label>
                    <input type="radio" name="rating" value="3" id="star3">
                    <label for="star3">★</label>
                    <input type="radio" name="rating" value="4" id="star4">
                    <label for="star4">★</label>
                    <input type="radio" name="rating" value="5" id="star5">
                    <label for="star5">★</label>
                  </div>
                </div>
                
                <div class="form-group">
                  <label for="reviewText">Your Review</label>
                  <textarea 
                    id="reviewText" 
                    name="review_text" 
                    class="review-textarea" 
                    placeholder="Share your experience with this product (10-500 characters)"
                    maxlength="500"
                    required
                  ></textarea>
                  <div id="characterCount" class="character-count">0/500</div>
                </div>
                
                <button type="submit" class="btn btn-primary">Submit Review</button>
              </form>
            </div>
          <?php elseif ($user_existing_review): ?>
            <div class="review-form">
              <h3>Edit Your Review</h3>
              <form id="reviewForm" method="POST">
                <input type="hidden" name="product_id" value="<?php echo $product_id; ?>">
                
                <div class="form-group">
                  <label>Your Rating</label>
                  <div class="rating-input">
                    <input type="radio" name="rating" value="1" id="star1" <?php echo $user_existing_review['rating'] == 1 ? 'checked' : ''; ?>>
                    <label for="star1">★</label>
                    <input type="radio" name="rating" value="2" id="star2" <?php echo $user_existing_review['rating'] == 2 ? 'checked' : ''; ?>>
                    <label for="star2">★</label>
                    <input type="radio" name="rating" value="3" id="star3" <?php echo $user_existing_review['rating'] == 3 ? 'checked' : ''; ?>>
                    <label for="star3">★</label>
                    <input type="radio" name="rating" value="4" id="star4" <?php echo $user_existing_review['rating'] == 4 ? 'checked' : ''; ?>>
                    <label for="star4">★</label>
                    <input type="radio" name="rating" value="5" id="star5" <?php echo $user_existing_review['rating'] == 5 ? 'checked' : ''; ?>>
                    <label for="star5">★</label>
                  </div>
                </div>
                
                <div class="form-group">
                  <label for="reviewText">Your Review</label>
                  <textarea 
                    id="reviewText" 
                    name="review_text" 
                    class="review-textarea" 
                    placeholder="Share your experience with this product (10-500 characters)"
                    maxlength="500"
                    required
                  ><?php echo htmlspecialchars($user_existing_review['review_text']); ?></textarea>
                  <div id="characterCount" class="character-count"><?php echo strlen($user_existing_review['review_text']); ?>/500</div>
                </div>
                
                <?php if (canEditReview($user_existing_review['created_at'])): ?>
                  <button type="submit" class="btn btn-primary">Update Review</button>
                  <button type="button" class="btn btn-secondary" onclick="resetReviewForm()" style="margin-left: 10px;">Cancel</button>
                <?php else: ?>
                  <p class="review-message error">You can only edit reviews within 30 days of creation.</p>
                <?php endif; ?>
              </form>
            </div>
          <?php elseif ($user_id == $product['user_id']): ?>
            <div class="review-message">
              <p>You cannot review your own products.</p>
            </div>
          <?php else: ?>
            <div class="review-message">
              <p>You must purchase this product before you can leave a review.</p>
            </div>
          <?php endif; ?>
          
          <!-- Reviews Display -->
          <div class="reviews-container">
            <?php if ($total_review_count > 0): ?>
              <div class="reviews-header">
                <div class="reviews-summary">
                  <div class="reviews-stats">
                    <div class="average-rating"><?php echo number_format($review_stats['average_rating'], 1); ?></div>
                    <?php echo generateStarRating($review_stats['average_rating'], false, 'star-rating-large'); ?>
                    <div class="total-reviews">Based on <?php echo $total_review_count; ?> review<?php echo $total_review_count !== 1 ? 's' : ''; ?></div>
                  </div>
                </div>
              </div>
              
              <div class="reviews-list">
                <?php foreach ($reviews as $review): ?>
                  <div class="review-item">
                    <div class="review-header">
                      <div class="reviewer-info">
                        <div class="reviewer-avatar">
                          <?php if ($review['profile_image'] && file_exists($review['profile_image'])): ?>
                            <img src="<?php echo htmlspecialchars($review['profile_image']); ?>" alt="<?php echo htmlspecialchars($review['first_name'] . ' ' . $review['last_name']); ?>">
                          <?php else: ?>
                            <?php echo strtoupper(substr($review['first_name'], 0, 1) . substr($review['last_name'], 0, 1)); ?>
                          <?php endif; ?>
                        </div>
                        <div class="reviewer-details">
                          <h4><?php echo htmlspecialchars($review['first_name'] . ' ' . $review['last_name']); ?></h4>
                          <div class="review-date"><?php echo date('M j, Y', strtotime($review['created_at'])); ?></div>
                        </div>
                      </div>
                      <div class="review-meta">
                        <?php echo generateStarRating($review['rating'], false); ?>
                        <div class="verified-purchase">Verified Purchase</div>
                      </div>
                    </div>
                    
                    <div class="review-content">
                      <p class="review-text"><?php echo htmlspecialchars($review['review_text']); ?></p>
                    </div>
                    
                    <?php if ($user_id == $review['user_id'] && canEditReview($review['created_at'])): ?>
                      <div class="review-actions">
                        <button type="button" class="edit-review-btn" 
                                data-review-id="<?php echo $review['id']; ?>"
                                data-rating="<?php echo $review['rating']; ?>"
                                data-review-text="<?php echo htmlspecialchars($review['review_text']); ?>">
                          Edit Review
                        </button>
                        <?php if ($review['created_at'] != $review['updated_at']): ?>
                          <span class="edited-indicator">(edited)</span>
                        <?php endif; ?>
                      </div>
                    <?php endif; ?>
                  </div>
                <?php endforeach; ?>
              </div>
              
              <?php if ($total_review_count > 3): ?>
                <div class="show-more-reviews">
                  <button type="button" class="show-more-btn" id="showMoreReviews">
                    Show More Reviews (<?php echo $total_review_count - 3; ?> remaining)
                  </button>
                </div>
              <?php endif; ?>
            <?php else: ?>
              <div class="reviews-empty">
                <h3>No reviews yet</h3>
                <p>Be the first to review this product and help other customers make informed decisions.</p>
              </div>
            <?php endif; ?>
          </div>
        </section>
        <?php else: ?>
        <!-- Reviews Not Available -->
        <section class="reviews-section">
          <h2>Customer Reviews</h2>
          <div class="review-message">
            <p><strong>Reviews system is being set up.</strong></p>
            <p>Please run the database migration to enable reviews functionality.</p>
            <p>Instructions: See <code>REVIEWS_README.md</code> for setup steps.</p>
          </div>
        </section>
        <?php endif; ?>
        
        <!-- Similar Products -->
        <?php if (!empty($similar_products)): ?>
          <section class="similar-products-section" aria-labelledby="similar-products-title">
            <h2 id="similar-products-title" class="similar-products-title">Similar Products</h2>
            
            <div class="produce-grid">
              <?php foreach ($similar_products as $similar): ?>
                <article 
                  class="produce-listing-card similar-product-card" 
                  onclick="window.location.href='user-product-detail.php?id=<?php echo $similar['id']; ?>'"
                  role="button"
                  tabindex="0"
                  aria-label="View details for <?php echo htmlspecialchars($similar['name']); ?>"
                  onkeydown="if(event.key==='Enter'||event.key===' '){window.location.href='user-product-detail.php?id=<?php echo $similar['id']; ?>';}"
                >
                  <div class="produce-image-container">
                    <img 
                      src="<?php echo htmlspecialchars(getProductFirstImage($similar['image'], $similar['name'], '340x240')); ?>" 
                      alt="<?php echo htmlspecialchars($similar['name']); ?>" 
                      class="produce-image"
                      loading="lazy"
                      onerror="this.src='assets/default-profile.png'; this.onerror=null;"
                    >
                    
                    <div class="produce-badge-container">
                      <div class="produce-status-badges">
                        <?php if ($similar['quantity'] <= 10 && $similar['quantity'] > 0): ?>
                          <span class="produce-status-badge low-stock">Low Stock</span>
                        <?php elseif ($similar['quantity'] == 0): ?>
                          <span class="produce-status-badge out-of-stock">Out of Stock</span>
                        <?php endif; ?>
                      </div>
                    </div>

                    <div class="produce-quick-actions">
                      <button 
                        class="quick-action-btn" 
                        title="Quick View" 
                        onclick="event.stopPropagation(); window.location.href='user-product-detail.php?id=<?php echo $similar['id']; ?>'"
                        aria-label="Quick view for <?php echo htmlspecialchars($similar['name']); ?>"
                      >
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                          <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                          <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                      </button>
                    </div>
                  </div>

                  <div class="card-body">
                    <div class="card-info">
                      <h3 class="product-name"><?php echo htmlspecialchars($similar['name']); ?></h3>
                      <div class="product-price">
                        ₵<?php echo number_format($similar['price'], 2); ?> 
                        <span class="product-price-unit">per unit</span>
                      </div>
                      <div class="product-location">
                        📍 <?php echo htmlspecialchars($similar['location'] ?: 'Location not specified'); ?>
                      </div>
                      
                      <div class="product-meta-info">
                        <div class="meta-item">
                          <span>👤 <a 
                            href="seller-detail.php?seller_id=<?php echo $similar['seller_id']; ?>" 
                            style="color: #51cf66; text-decoration: none;" 
                            onclick="event.stopPropagation()"
                            title="View seller profile"
                          ><?php echo htmlspecialchars($similar['first_name'] . ' ' . $similar['last_name']); ?></a></span>
                        </div>
                        <div class="meta-item">
                          <span>🏷️ <?php echo htmlspecialchars($similar['category']); ?></span>
                        </div>
                        <div class="stock-indicator <?php echo $similar['quantity'] <= 10 ? 'low-stock' : ''; ?>">
                          <?php echo $similar['quantity']; ?> available
                        </div>
                      </div>
                    </div>
                  </div>
                </article>
              <?php endforeach; ?>
            </div>
          </section>
        <?php endif; ?>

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

    <!-- Report Fraud Modal -->
    <div id="reportFraudModal" class="modal" style="display: none;">
      <div class="modal-content">
        <span class="close" onclick="closeReportModal()">&times;</span>
        <h2>Report Fraudulent Activity</h2>
        <p>Please provide details about any suspicious or fraudulent activity related to this product or seller.</p>
        
        <form method="POST" action="">
          <input type="hidden" name="action" value="report_fraud">
          
          <div class="form-group">
            <label for="fraud_details">Details:</label>
            <textarea id="fraud_details" name="fraud_details" required placeholder="Please describe the fraudulent activity you've encountered..."></textarea>
          </div>
          
          <button type="button" class="btn btn-secondary" onclick="closeReportModal()" style="margin-right: 12px;">Cancel</button>
          <button type="submit" class="btn btn-primary">Submit Report</button>
        </form>
      </div>
    </div>

    <script src="scripts/script.js"></script>
    <script src="scripts/product-detail-enhanced.js"></script>
    <script src="scripts/reviews.js"></script>
    
    <script>
      // Fraud report modal functionality
      function openReportModal() {
        document.getElementById('reportFraudModal').style.display = 'block';
        document.body.style.overflow = 'hidden';
      }
      
      function closeReportModal() {
        document.getElementById('reportFraudModal').style.display = 'none';
        document.body.style.overflow = '';
      }
      
      // Close modal when clicking outside
      window.onclick = function(event) {
        const modal = document.getElementById('reportFraudModal');
        if (event.target === modal) {
          closeReportModal();
        }
      }
      
      // Close modal with Escape key
      document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
          closeReportModal();
        }
      });
    </script>
  </body>
</html>
