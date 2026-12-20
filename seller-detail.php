<?php
session_start();

// Include your database connection
require_once 'config_files/config.php';
require_once 'config_files/image_helper.php';

// Check if seller_id is provided
if (!isset($_GET['seller_id']) || empty($_GET['seller_id'])) {
    header('Location: home.php');
    exit();
}

$seller_id = intval($_GET['seller_id']);
$is_logged_in = isset($_SESSION['user_id']);
$current_user_id = $is_logged_in ? $_SESSION['user_id'] : null;

$success_message = '';
$error_message = '';

// Create connection
$conn = createConnection();

// Create cart table if it doesn't exist
$create_cart_table = "CREATE TABLE IF NOT EXISTS cart (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_product (user_id, product_id)
)";
mysqli_query($conn, $create_cart_table);

// Create favorites table if it doesn't exist
$create_favorites_table = "CREATE TABLE IF NOT EXISTS favorites (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_product (user_id, product_id)
)";
mysqli_query($conn, $create_favorites_table);

// Get seller information
$seller_query = "SELECT id, first_name, last_name, email, phone, 
                 COALESCE(location, CONCAT(city, ', ', region)) as location,
                 profile_image,
                 created_at
                 FROM users WHERE id = ?";

$stmt = mysqli_prepare($conn, $seller_query);
mysqli_stmt_bind_param($stmt, "i", $seller_id);
mysqli_stmt_execute($stmt);
$seller_result = mysqli_stmt_get_result($stmt);
$seller = mysqli_fetch_assoc($seller_result);
mysqli_stmt_close($stmt);

// Check if rating columns exist and add them if available
$rating_columns_exist = false;
$columns_check = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'average_rating'");
if (mysqli_num_rows($columns_check) > 0) {
    $rating_columns_exist = true;
    // Get rating data separately if columns exist
    $rating_query = "SELECT average_rating, total_reviews FROM users WHERE id = ?";
    $rating_stmt = mysqli_prepare($conn, $rating_query);
    mysqli_stmt_bind_param($rating_stmt, "i", $seller_id);
    mysqli_stmt_execute($rating_stmt);
    $rating_result = mysqli_stmt_get_result($rating_stmt);
    $rating_data = mysqli_fetch_assoc($rating_result);
    mysqli_stmt_close($rating_stmt);
    
    if ($rating_data) {
        $seller['average_rating'] = $rating_data['average_rating'];
        $seller['total_reviews'] = $rating_data['total_reviews'];
    }
}

// If seller doesn't exist, redirect
if (!$seller) {
    header('Location: home.php');
    exit();
}

// Construct proper profile image path
if (!empty($seller['profile_image'])) {
    $seller['profile_image'] = 'uploads/profile/' . $seller['profile_image'];
} else {
    $seller['profile_image'] = 'assets/default-profile.png';
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $is_logged_in) {
    switch ($_POST['action']) {
        case 'add_to_cart':
            $product_id = intval($_POST['product_id']);
            $quantity = intval($_POST['quantity']);
            
            if ($product_id > 0 && $quantity > 0 && $current_user_id != $seller_id) {
                // Check if product exists and has enough quantity
                $check_stmt = mysqli_prepare($conn, "SELECT quantity FROM products WHERE id = ? AND user_id = ? AND status = 'active'");
                mysqli_stmt_bind_param($check_stmt, "ii", $product_id, $seller_id);
                mysqli_stmt_execute($check_stmt);
                $check_result = mysqli_stmt_get_result($check_stmt);
                $product = mysqli_fetch_assoc($check_result);
                mysqli_stmt_close($check_stmt);
                
                if ($product && $product['quantity'] >= $quantity) {
                    // Add to cart or update quantity
                    $cart_stmt = mysqli_prepare($conn, "INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE quantity = quantity + ?");
                    mysqli_stmt_bind_param($cart_stmt, "iiii", $current_user_id, $product_id, $quantity, $quantity);
                    
                    if (mysqli_stmt_execute($cart_stmt)) {
                        $success_message = "Product added to cart successfully!";
                    } else {
                        $error_message = "Error adding product to cart.";
                    }
                    mysqli_stmt_close($cart_stmt);
                } else {
                    $error_message = "Product not available or insufficient quantity.";
                }
            }
            break;
            
        case 'add_to_favorites':
            $product_id = intval($_POST['product_id']);
            
            if ($product_id > 0 && $current_user_id != $seller_id) {
                $fav_stmt = mysqli_prepare($conn, "INSERT IGNORE INTO favorites (user_id, product_id) VALUES (?, ?)");
                mysqli_stmt_bind_param($fav_stmt, "ii", $current_user_id, $product_id);
                
                if (mysqli_stmt_execute($fav_stmt)) {
                    $success_message = "Product added to favorites!";
                } else {
                    $error_message = "Error adding to favorites.";
                }
                mysqli_stmt_close($fav_stmt);
            }
            break;
            
        case 'remove_from_favorites':
            $product_id = intval($_POST['product_id']);
            
            if ($product_id > 0) {
                $remove_fav_stmt = mysqli_prepare($conn, "DELETE FROM favorites WHERE user_id = ? AND product_id = ?");
                mysqli_stmt_bind_param($remove_fav_stmt, "ii", $current_user_id, $product_id);
                
                if (mysqli_stmt_execute($remove_fav_stmt)) {
                    $success_message = "Product removed from favorites!";
                } else {
                    $error_message = "Error removing from favorites.";
                }
                mysqli_stmt_close($remove_fav_stmt);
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
            
            // Add seller context to the report
            $report_with_context = "SELLER FRAUD REPORT\n";
            $report_with_context .= "Seller: " . $seller['first_name'] . " " . $seller['last_name'] . " (ID: " . $seller['id'] . ")\n";
            $report_with_context .= "Email: " . $seller['email'] . "\n";
            $report_with_context .= "Location: " . ($seller['location'] ?: 'Not specified') . "\n\n";
            $report_with_context .= "Report Details:\n" . $report_details;
            
            // Process the fraud report (saves to database and sends emails)
            $result = processFraudReport($current_user_id, $report_with_context, $conn);
            
            if ($result['success']) {
                $success_message = $result['message'];
            } else {
                $error_message = $result['message'];
            }
            break;
    }
}

// Handle search functionality for seller's products
$search_query = '';
$category_filter = '';
$products = [];

if (isset($_GET['search']) || isset($_GET['category'])) {
    $search_query = isset($_GET['search']) ? trim($_GET['search']) : '';
    $category_filter = isset($_GET['category']) ? trim($_GET['category']) : '';
    
    $sql = "SELECT * FROM products WHERE user_id = ? AND status = 'active'";
    $params = [$seller_id];
    $types = 'i';
    
    if (!empty($search_query)) {
        $sql .= " AND (name LIKE ? OR description LIKE ? OR category LIKE ?)";
        $search_term = "%$search_query%";
        $params[] = $search_term;
        $params[] = $search_term;
        $params[] = $search_term;
        $types .= 'sss';
    }
    
    if (!empty($category_filter)) {
        $sql .= " AND category = ?";
        $params[] = $category_filter;
        $types .= 's';
    }
    
    $sql .= " ORDER BY created_at DESC";
    
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $products = mysqli_fetch_all($result, MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);
} else {
    // Get all seller's products
    $products_query = "SELECT * FROM products WHERE user_id = ? AND status = 'active' ORDER BY created_at DESC";
    $stmt = mysqli_prepare($conn, $products_query);
    mysqli_stmt_bind_param($stmt, "i", $seller_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $products = mysqli_fetch_all($result, MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);
}

// Get seller's product categories
$categories_query = "SELECT category, COUNT(*) as count FROM products WHERE user_id = ? AND status = 'active' GROUP BY category ORDER BY count DESC";
$stmt = mysqli_prepare($conn, $categories_query);
mysqli_stmt_bind_param($stmt, "i", $seller_id);
mysqli_stmt_execute($stmt);
$categories_result = mysqli_stmt_get_result($stmt);
$categories = mysqli_fetch_all($categories_result, MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

// Get seller statistics
$stats_query = "SELECT 
                COUNT(*) as total_products,
                COUNT(CASE WHEN quantity > 0 THEN 1 END) as available_products,
                AVG(price) as avg_price,
                SUM(quantity) as total_stock
                FROM products 
                WHERE user_id = ? AND status = 'active'";
$stmt = mysqli_prepare($conn, $stats_query);
mysqli_stmt_bind_param($stmt, "i", $seller_id);
mysqli_stmt_execute($stmt);
$stats_result = mysqli_stmt_get_result($stmt);
$stats = mysqli_fetch_assoc($stats_result);
mysqli_stmt_close($stmt);

// Check if current user has favorited any products from this seller
$user_favorites = [];
if ($is_logged_in) {
    $fav_query = "SELECT product_id FROM favorites WHERE user_id = ? AND product_id IN (SELECT id FROM products WHERE user_id = ?)";
    $stmt = mysqli_prepare($conn, $fav_query);
    mysqli_stmt_bind_param($stmt, "ii", $current_user_id, $seller_id);
    mysqli_stmt_execute($stmt);
    $fav_result = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($fav_result)) {
        $user_favorites[] = $row['product_id'];
    }
    mysqli_stmt_close($stmt);
}

closeConnection($conn);
?>

<!DOCTYPE html>
<html lang="en">

  <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo htmlspecialchars($seller['first_name'] . ' ' . $seller['last_name']); ?> - Seller Details</title>
    <link rel="stylesheet" href="assets/fonts/inter.css">
    <link rel="stylesheet" href="styles/styles.css?v=<?php echo time(); ?>"/>
    <link rel="stylesheet" href="styles/product-grids.css?v=<?php echo time(); ?>"/>
    <link rel="stylesheet" href="styles/reviews.css?v=<?php echo time(); ?>"/>
    <script src="scripts/script.js" defer></script>
    <script src="scripts/product-grid.js" defer></script>
    <style>
      .message {
        padding: 10px;
        margin: 10px 0;
        border-radius: 5px;
        text-align: center;
      }
      .success { background: rgba(81, 207, 102, 0.1); color: #51cf66; }
      .error { background: rgba(255, 107, 107, 0.1); color: #ff6b6b; }
      
      .product-owner-message, .sign-in-message {
        padding: var(--space-4, 16px);
        background: var(--bg-secondary, #f8f9fa);
        border-radius: var(--radius-lg, 8px);
        text-align: center;
        margin-top: var(--space-3, 12px);
      }
      
      .product-owner-message small {
        color: var(--text-secondary, #666);
        font-size: 14px;
      }
      
      .product-owner-message a, .sign-in-message a {
        color: var(--brand-primary, #51cf66);
        text-decoration: none;
        font-weight: var(--font-weight-medium, 500);
      }
      
      .product-owner-message a:hover, .sign-in-message a:hover {
        text-decoration: underline;
      }
      
      .seller-stats {
        display: flex;
        flex-wrap: wrap;
        gap: 15px;
        margin: 20px 0;
        
      }
      .stat-card {
        background: #f8f9fa;
        padding: 15px;
        border-radius: 8px;
        text-align: center;
      }
      .stat-number {
        font-size: 24px;
        font-weight: bold;
        color: #51cf66;
      }
      .stat-label {
        font-size: 12px;
        color: #666;
        margin-top: 5px;
      }
      .product-actions {
        display: flex;
        gap: 10px;
        align-items: center;
        margin-top: 10px;
        flex-wrap: wrap;
      }
      .btn-small {
        padding: 5px 10px;
        font-size: 12px;
        border: none;
        border-radius: 3px;
        cursor: pointer;
      }
      .btn-primary { background: #51cf66; color: white; }
      .btn-favorite { background: #ffc107; color: white; }
      .btn-favorited { background: #28a745; color: white; }
      .qty-input {
        width: 60px;
        padding: 5px 10px;
        border: 1px solid #ddd;
        border-radius: 3px;
      }
      .out-of-stock {
        opacity: 0.6;
        position: relative;
      }
      .out-of-stock::after {
        content: "Out of Stock";
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        background: rgba(220, 53, 69, 0.9);
        color: white;
        padding: 5px 10px;
        border-radius: 5px;
        font-size: 12px;
        font-weight: bold;
      }
      .seller-contact {
        background: #e8f5e8;
        padding: 15px;
        border-radius: 8px;
        margin-top: 15px;
      }
      .contact-item {
        margin: 8px 0;
        font-size: 14px;
      }
      .contact-label {
        font-weight: bold;
        color: #333;
      }
      .search-filters {
        display: flex;
        gap: 10px;
        align-items: center;
        flex-wrap: wrap;
        margin-bottom: 10px;
      }
      .filter-select {
        padding: 8px;
        border: 1px solid #ddd;
        border-radius: 3px;
        font-size: 14px;
      }
      .seller-details-user-image {
        width: 132px;
        height: 132px;
        border-radius: 50%;
        overflow: hidden;
        border: 3px solid #e9ecef;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        margin: 0 auto;
      }
      .seller-details-user-image img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
        border-radius: 50%;
      }
    </style>
  </head>

  <body>
    <?php include 'navbar.php'; ?>

    <div class="page-wrapper">


      <!-- Main Content -->
      <main class="main-section">

        <section class="section-title">
          <h1 class="title">Seller Details</h1>
        </section>

        <!-- Display Messages -->
        <?php if (!empty($success_message)): ?>
          <div class="message success"><?php echo htmlspecialchars($success_message); ?></div>
        <?php endif; ?>
               <?php if (!empty($error_message)): ?>
          <div class="message error"><?php echo htmlspecialchars($error_message); ?></div>
        <?php endif; ?>

        <!-- Search Bar Section -->
        <section class="search-section">
          <div class="search-label">Search <?php echo htmlspecialchars($seller['first_name']); ?>'s products</div>
          <form method="GET" action="" class="search-bar">
            <input type="hidden" name="seller_id" value="<?php echo $seller_id; ?>">
            <div class="search-filters">
              <input type="search" name="search" class="search-input" placeholder="Search products..." value="<?php echo htmlspecialchars($search_query); ?>">
              
              <select name="category" class="category-select">
                <option value="">All Categories</option>
                <?php foreach ($categories as $cat): ?>
                  <option value="<?php echo htmlspecialchars($cat['category']); ?>" 
                          <?php echo ($category_filter == $cat['category']) ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($cat['category']); ?> (<?php echo $cat['count']; ?>)
                  </option>
                <?php endforeach; ?>
              </select>
              
              <button type="submit" class="search-button">Search</button>
              
              <?php if (!empty($search_query) || !empty($category_filter)): ?>
                <a href="seller-detail.php?seller_id=<?php echo $seller_id; ?>" class="btn-secondary" style="padding: 8px 15px; text-decoration: none;">Clear</a>
              <?php endif; ?>
            </div>
          </form>
        </section>

        <!-- Seller Details Section -->
        <section class="seller-details-section">

        <!-- Seller Details Left Card -->
        <div class="seller-details-left-card">
          <div class="seller-info-wrapper">

            <div class="seller-details-user-image">
              <img src="<?php echo htmlspecialchars($seller['profile_image']); ?>" alt="<?php echo htmlspecialchars($seller['first_name']); ?>" style="border-radius: 50%; object-fit: cover; width: 100%; height: 100%; display: block;">
            </div>

            <div class="seller-info-content-wrapper">
              <div class="seller-name">Name</div>
              <div class="seller-name-info"><?php echo htmlspecialchars($seller['first_name'] . ' ' . $seller['last_name']); ?></div>
            </div>

            <?php if ($rating_columns_exist && isset($seller['average_rating']) && $seller['average_rating'] > 0): ?>
            <div class="seller-info-content-wrapper">
              <div class="seller-rating-label">Rating</div>
              <div class="seller-rating">
                <div class="star-rating">
                  <?php 
                  $rating = floatval($seller['average_rating']);
                  $full_stars = floor($rating);
                  $empty_stars = 5 - $full_stars;
                  
                  // Full stars
                  for ($i = 0; $i < $full_stars; $i++) {
                      echo '<span class="star filled">★</span>';
                  }
                  
                  // Empty stars
                  for ($i = 0; $i < $empty_stars; $i++) {
                      echo '<span class="star empty">☆</span>';
                  }
                  ?>
                  <span class="rating-text"><?php echo number_format($rating, 1); ?></span>
                </div>
                <div class="seller-rating-badge">
                  <?php echo intval($seller['total_reviews']); ?> review<?php echo $seller['total_reviews'] != 1 ? 's' : ''; ?>
                </div>
              </div>
            </div>
            <?php endif; ?>

            <div class="seller-info-content-wrapper">
              <div class="seller-location">Location</div>
              <div class="seller-location-info"><?php echo htmlspecialchars($seller['location']); ?></div>
            </div>

            <div class="seller-info-content-wrapper">
              <div class="seller-email">Email</div>
              <div class="seller-email-info"><?php echo htmlspecialchars($seller['email']); ?></div>
            </div>

            <?php if (!empty($seller['phone'])): ?>
            <div class="seller-info-content-wrapper">
              <div class="seller-phone-number">Phone No</div>
              <div class="seller-phone-number-info"><?php echo htmlspecialchars($seller['phone']); ?></div>
            </div>
            <?php endif; ?>

            <div class="seller-info-content-wrapper">
              <div class="seller-phone-number">Member Since</div>
              <div class="seller-phone-number-info"><?php echo date('M Y', strtotime($seller['created_at'])); ?></div>
            </div>
          </div>

          <!-- Seller Statistics -->
          <div class="seller-stats">
            <div class="stat-card">
              <div class="stat-number"><?php echo $stats['total_products']; ?></div>
              <div class="stat-label">Total Products</div>
            </div>
            <div class="stat-card">
              <div class="stat-number"><?php echo $stats['available_products']; ?></div>
              <div class="stat-label">Available Now</div>
            </div>
            <div class="stat-card">
              <div class="stat-number">₵<?php echo number_format($stats['avg_price'] ?? 0, 2); ?></div>
              <div class="stat-label">Avg. Price</div>
            </div>
            <div class="stat-card">
              <div class="stat-number"><?php echo $stats['total_stock']; ?></div>
              <div class="stat-label">Total Stock</div>
            </div>
          </div>

          <!-- Contact Information -->
          <?php if ($is_logged_in && $current_user_id != $seller_id): ?>
          <div class="seller-contact">
            <h4 style="margin-top: 0; color: #333;">Contact Seller</h4>
            <div class="contact-item">
              <span class="contact-label">Email:</span> 
              <a href="mailto:<?php echo htmlspecialchars($seller['email']); ?>" style="color: #51cf66;">
                <?php echo htmlspecialchars($seller['email']); ?>
              </a>
            </div>
            <?php if (!empty($seller['phone'])): ?>
            <div class="contact-item">
              <span class="contact-label">Phone:</span> 
              <a href="tel:<?php echo htmlspecialchars($seller['phone']); ?>" style="color: #51cf66;">
                <?php echo htmlspecialchars($seller['phone']); ?>
              </a>
            </div>
            <?php endif; ?>
            <div style="margin-top: 10px; font-size: 12px; color: #666;">
              Contact the seller directly for bulk orders or special requests.
            </div>
          </div>
          
          <!-- Report Fraud Button -->
          <div style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #e5e7eb;">
            <button 
              type="button" 
              class="btn-report-fraud-seller"
              onclick="openReportModal()"
              title="Report suspicious activity related to this seller"
            >
              <span aria-hidden="true">⚠️</span>
              <span>Report Fraudulent Activity</span>
            </button>
          </div>
          <?php endif; ?>

          <div class="seller-about-us-wrapper">
            <h3>About Seller</h3>
            <div class="seller-about-us">
              <?php echo htmlspecialchars($seller['first_name']); ?> is a trusted seller on Farm2Door with 
              <?php echo $stats['total_products']; ?> products available. 
              <?php if ($stats['available_products'] > 0): ?>
                Currently has <?php echo $stats['available_products']; ?> products in stock.
              <?php endif ?>
              Member since <?php echo date('F Y', strtotime($seller['created_at'])); ?>.
              
              <?php if (count($categories) > 0): ?>
                <br><br><strong>Specializes in:</strong> 
                <?php 
                $category_names = array_column($categories, 'category');
                echo htmlspecialchars(implode(', ', array_slice($category_names, 0, 3)));
                if (count($category_names) > 3) echo ' and more';
                ?>
              <?php endif; ?>
            </div>
          </div> 
        </div>

        <!-- Seller Details Right Card -->
        <div class="seller-details-right-card">
          <h3>
            <?php 
            if (!empty($search_query) || !empty($category_filter)) {
                echo count($products) . " Products Found";
                if (!empty($search_query)) echo " for \"" . htmlspecialchars($search_query) . "\"";
                if (!empty($category_filter)) echo " in " . htmlspecialchars($category_filter);
            } else {
                echo "All Products (" . count($products) . ")";
            }
            ?>
          </h3>

          <div class="produce-grid">
            
            <?php if (empty($products)): ?>
              <div class="products-empty-state">
                <?php if (!empty($search_query) || !empty($category_filter)): ?>
                  <div class="empty-state-icon">🔍</div>
                  <h3 class="empty-state-title">No products found</h3>
                  <p class="empty-state-description">Try adjusting your search criteria</p>
                  <a href="seller-detail.php?seller_id=<?php echo $seller_id; ?>" class="empty-state-action">View All Products</a>
                <?php else: ?>
                  <div class="empty-state-icon">📦</div>
                  <h3 class="empty-state-title">No products available</h3>
                  <p class="empty-state-description">This seller hasn't added any products yet.</p>
                  <a href="home.php" class="empty-state-action">Browse Other Sellers</a>
                <?php endif; ?>
              </div>
            <?php else: ?>

              <?php foreach ($products as $product): ?>
                <div class="produce-listing-card">
                  <div class="produce-image-container">
                    <img src="<?php echo getProductFirstImage($product['image'], $product['name'], '340x240'); ?>" 
                         alt="<?php echo htmlspecialchars($product['name']); ?>" 
                         class="produce-image" 
                         loading="lazy">
                    
                    <!-- Status Badges -->
                    <div class="produce-badge-container">
                      <div class="produce-status-badges">
                        <?php if ($product['quantity'] < 10 && $product['quantity'] > 0): ?>
                          <span class="produce-status-badge low-stock">Low Stock</span>
                        <?php elseif ($product['quantity'] == 0): ?>
                          <span class="produce-status-badge out-of-stock">Out of Stock</span>
                        <?php endif; ?>
                        <?php if (!empty($product['category'])): ?>
                          <span class="produce-status-badge"><?php echo htmlspecialchars($product['category']); ?></span>
                        <?php endif; ?>
                        <?php if (strtotime($product['created_at']) > strtotime('-7 days')): ?>
                          <span class="produce-status-badge new">New</span>
                        <?php endif; ?>
                      </div>
                    </div>

                    <!-- Quick Actions -->
                    <div class="produce-quick-actions">
                      <?php if ($is_logged_in && $current_user_id != $seller_id): ?>
                        <button class="quick-action-btn favorite-btn" 
                                data-product-id="<?php echo $product['id']; ?>"
                                onclick="toggleFavorite(this);"
                                title="Add to Favorites">
                          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
                          </svg>
                        </button>
                      <?php endif; ?>
                      <button class="quick-action-btn quick-view-btn" 
                              onclick="window.location.href='user-product-detail.php?id=<?php echo $product['id']; ?>'"
                              title="Quick View">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                          <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                          <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                      </button>
                    </div>
                  </div>

                  <div class="card-body">
                    <div class="card-info">
                      <h3 class="product-name"><?php echo htmlspecialchars($product['name']); ?></h3>
                      <div class="product-price">₵<?php echo number_format($product['price'], 2); ?> <span class="product-price-unit">per item</span></div>
                      <div class="product-location">📍 <?php echo htmlspecialchars($seller['location']); ?></div>
                      
                      <!-- Product Meta Info -->
                      <div class="product-meta-info">
                        <div class="meta-item">
                          <span>👤 <a href="seller-detail.php?seller_id=<?php echo $seller['id']; ?>" style="color: #51cf66; text-decoration: none;"><?php echo htmlspecialchars($seller['first_name'] . ' ' . $seller['last_name']); ?></a></span>
                        </div>
                        <div class="meta-item">
                          <span>🏷️ <?php echo htmlspecialchars($product['category'] ?? 'General'); ?></span>
                        </div>
                        <?php if ($product['quantity'] > 0): ?>
                          <div class="stock-indicator <?php echo $product['quantity'] < 10 ? 'low-stock' : ''; ?>">
                            <?php echo $product['quantity']; ?> items available
                          </div>
                        <?php else: ?>
                          <div class="stock-indicator out-of-stock">Out of stock</div>
                        <?php endif; ?>
                      </div>
                    </div>

                    <?php if ($is_logged_in): ?>
                      <?php if ($current_user_id != $seller_id && $product['quantity'] > 0): ?>
                        <div class="quantity-selector-action">
                          <label class="qty-label">Quantity:</label>
                          <div class="qty-controls">
                            <button class="qty-btn" onclick="decreaseQuantity(this)">−</button>
                            <input type="number" class="qty-input" value="1" min="1" max="<?php echo $product['quantity']; ?>">
                            <button class="qty-btn" onclick="increaseQuantity(this)">+</button>
                          </div>
                          <form method="POST" action="" class="add-to-cart-form" style="width: 100%;">
                            <input type="hidden" name="action" value="add_to_cart">
                            <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                            <input type="hidden" name="quantity" class="quantity-hidden" value="1">
                            <button type="submit" class="add-cart-button">
                              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="9" cy="21" r="1"></circle>
                                <circle cx="20" cy="21" r="1"></circle>
                                <path d="m1 1 4 4 4.68 13.39a2 2 0 0 0 1.92 1.61h9.4a2 2 0 0 0 1.92-1.61L23 6H6"></path>
                              </svg>
                              Add to Cart
                            </button>
                          </form>
                        </div>
                      <?php elseif ($current_user_id == $seller_id): ?>
                        <div class="product-owner-message">
                          <small>This is your product</small>
                          <br>
                          <a href="user-dashboard.php">Manage in Dashboard</a>
                        </div>
                      <?php else: ?>
                        <button class="add-cart-button" disabled>
                          Out of Stock
                        </button>
                      <?php endif; ?>
                    <?php else: ?>
                      <div class="sign-in-message">
                        <a href="sign-in.php">Sign in to purchase</a>
                      </div>
                    <?php endif; ?>
                  </div>
                </div>
              <?php endforeach; ?>

            <?php endif; ?>

          </div>

          <!-- Pagination or Load More (if needed) -->
          <?php if (count($products) >= 20): ?>
            <div style="text-align: center; margin-top: 30px;">
              <p style="color: #666;">Showing first 20 products. Use search to find specific items.</p>
            </div>
          <?php endif; ?>

        </div>
      </section>

      <!-- Quick Actions Section -->
      <?php if ($is_logged_in && $current_user_id != $seller_id && !empty($products)): ?>
        <section class="produce-listing-section">
          <h3>Quick Actions</h3>
          <div style="background: #f8f9fa; padding: 20px; border-radius: 10px; display: flex; gap: 15px; flex-wrap: wrap; justify-content: center;">

            <!-- Favorite All Products -->
            <form method="POST" action="" style="display: inline;">
              <input type="hidden" name="action" value="favorite_all_products">
              <button type="submit" class="btn-favorite" style="padding: 10px 20px;"
                      onclick="return confirm('Add all products from this seller to your favorites?')">
                ♡ Favorite All Products
              </button>
            </form>

            <!-- View Cart -->
            <a href="unified-cart.php">
              <button class="btn-secondary" style="padding: 10px 20px;">View My Cart</button>
            </a>

            <!-- Continue Shopping -->
            <a href="home.php">
              <button class="btn-secondary" style="padding: 10px 20px;">Continue Shopping</button>
            </a>

          </div>
        </section>
      <?php endif; ?>

      <!-- Related Sellers Section -->
      <section class="produce-listing-section">
        <h3>Other Sellers You Might Like</h3>
        <div style="background: #f8f9fa; padding: 20px; border-radius: 10px; text-align: center;">
          <p>Discover more sellers with similar products</p>
          <div style="display: flex; gap: 15px; justify-content: center; flex-wrap: wrap; margin-top: 15px;">
            <?php if (!empty($categories)): ?>
              <?php foreach (array_slice($categories, 0, 3) as $category): ?>
                <a href="home.php?category=<?php echo urlencode($category['category']); ?>" style="text-decoration: none;">
                  <button class="btn-secondary" style="padding: 8px 15px;">
                    Browse <?php echo htmlspecialchars($category['category']); ?>
                  </button>
                </a>
              <?php endforeach; ?>
            <?php endif; ?>
            <a href="home.php">
              <button class="btn-primary" style="padding: 8px 15px;">All Sellers</button>
            </a>
          </div>
        </div>
      </section>

      </main>

      <!-- Footer -->
      <footer class="footer">
        <div class="footer-links">
          <a href="home.php" class="nav-item">Home</a>
          <?php if ($is_logged_in): ?>
            <a href="user-dashboard.php" class="nav-item">My Dashboard</a>
            <a href="my-orders.php" class="nav-item">My Orders</a>
            <a href="seller-shop-orders.php" class="nav-item">Shop Account</a>
            <a href="favorites.php" class="nav-item">Favorites</a>
            <a href="unified-cart.php" class="nav-item">Cart</a>
            <a href="settings.php" class="nav-item">Settings</a>
            <a href="logout.php" class="nav-item">Log Out</a>
          <?php else: ?>
            <a href="sign-in.php" class="nav-item">Sign In</a>
            <a href="index.php" class="nav-item">Sign Up</a>
          <?php endif; ?>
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

      // Quantity controls functions
      function decreaseQuantity(button) {
        var controls = button.parentElement;
        var input = controls.querySelector('.qty-input');
        var min = parseInt(input.getAttribute('min')) || 1;
        var current = parseInt(input.value);
        
        if (current > min) {
          input.value = current - 1;
          updateHiddenQuantity(input);
        }
      }

      function increaseQuantity(button) {
        var controls = button.parentElement;
        var input = controls.querySelector('.qty-input');
        var max = parseInt(input.getAttribute('max'));
        var current = parseInt(input.value);
        
        if (current < max) {
          input.value = current + 1;
          updateHiddenQuantity(input);
        }
      }

      function updateHiddenQuantity(input) {
        var card = input.closest('.produce-listing-card');
        var hiddenInput = card.querySelector('.quantity-hidden');
        if (hiddenInput) {
          hiddenInput.value = input.value;
        }
      }

      // Toggle favorite function
      function toggleFavorite(button) {
        var productId = button.getAttribute('data-product-id');
        
        // Create a form and submit it
        var form = document.createElement('form');
        form.method = 'POST';
        form.action = '';
        
        var actionInput = document.createElement('input');
        actionInput.type = 'hidden';
        actionInput.name = 'action';
        actionInput.value = 'add_to_favorites';
        
        var productInput = document.createElement('input');
        productInput.type = 'hidden';
        productInput.name = 'product_id';
        productInput.value = productId;
        
        form.appendChild(actionInput);
        form.appendChild(productInput);
        document.body.appendChild(form);
        form.submit();
      }

      // Quantity input validation
      document.querySelectorAll('.qty-input').forEach(function(input) {
        input.addEventListener('change', function() {
          var max = parseInt(this.getAttribute('max'));
          var value = parseInt(this.value);
          
          if (value > max) {
            this.value = max;
            alert('Maximum available quantity is ' + max);
          }
          if (value < 1) {
            this.value = 1;
          }
          updateHiddenQuantity(this);
        });

        input.addEventListener('input', function() {
          updateHiddenQuantity(this);
        });
      });

      // Search form enhancement
      document.querySelector('.search-bar').addEventListener('submit', function(e) {
        var searchInput = document.querySelector('input[name="search"]');
        var categorySelect = document.querySelector('select[name="category"]');
        
        if (!searchInput.value.trim() && !categorySelect.value) {
          e.preventDefault();
          alert('Please enter a search term or select a category');
          return false;
        }
      });

      // Favorite button animation
      document.querySelectorAll('button[type="submit"]').forEach(function(button) {
        if (button.textContent.includes('Favorite')) {
          button.addEventListener('click', function() {
            if (this.textContent.includes('♡')) {
              this.style.transform = 'scale(0.95)';
              setTimeout(() => {
                this.style.transform = 'scale(1)';
              }, 150);
            }
          });
        }
      });

      // Contact seller tracking
      document.querySelectorAll('a[href^="mailto:"], a[href^="tel:"]').forEach(function(link) {
        link.addEventListener('click', function() {
          console.log('Contact initiated with seller: <?php echo $seller_id; ?>');
        });
      });

      // Product image error handling
      document.querySelectorAll('.produce-image').forEach(function(img) {
        img.addEventListener('error', function() {
          this.src = 'https://placehold.co/340x180/51cf66/white?text=No+Image+Available';
        });
      });

      // Smooth scroll to products section when coming from search
      if (window.location.search.includes('search=') || window.location.search.includes('category=')) {
        setTimeout(function() {
          document.querySelector('.seller-details-right-card').scrollIntoView({
            behavior: 'smooth',
            block: 'start'
          });
        }, 500);
      }
    </script>

    <script src="scripts/script.js"></script>
  </body>
</html>

<?php
// Handle additional actions that weren't in the main POST handler
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $is_logged_in && isset($_POST['action'])) {
    if ($_POST['action'] == 'favorite_all_products') {
        $conn = createConnection();
        
        // Get all active products from this seller
        $products_query = "SELECT id FROM products WHERE user_id = ? AND status = 'active'";
        $stmt = mysqli_prepare($conn, $products_query);
        mysqli_stmt_bind_param($stmt, "i", $seller_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        $added_count = 0;
        while ($product = mysqli_fetch_assoc($result)) {
            $fav_stmt = mysqli_prepare($conn, "INSERT IGNORE INTO favorites (user_id, product_id) VALUES (?, ?)");
            mysqli_stmt_bind_param($fav_stmt, "ii", $current_user_id, $product['id']);
            
            if (mysqli_stmt_execute($fav_stmt)) {
                if (mysqli_affected_rows($conn) > 0) {
                    $added_count++;
                }
            }
            mysqli_stmt_close($fav_stmt);
        }
        
        mysqli_stmt_close($stmt);
        closeConnection($conn);
        
        if ($added_count > 0) {
            $_SESSION['success_message'] = "$added_count products added to favorites!";
        } else {
            $_SESSION['error_message'] = "All products are already in your favorites.";
        }
        
        header("Location: seller-detail.php?seller_id=$seller_id");
        exit();
    }
}

// Display session messages
if (isset($_SESSION['success_message'])) {
    echo "<script>
        document.addEventListener('DOMContentLoaded', function() {
            var message = document.createElement('div');
            message.className = 'message success';
            message.textContent = '" . addslashes($_SESSION['success_message']) . "';
            document.querySelector('.section-title').after(message);
            setTimeout(function() { message.style.display = 'none'; }, 5000);
        });
    </script>";
    unset($_SESSION['success_message']);
}

if (isset($_SESSION['error_message'])) {
    echo "<script>
        document.addEventListener('DOMContentLoaded', function() {
            var message = document.createElement('div');
            message.className = 'message error';
            message.textContent = '" . addslashes($_SESSION['error_message']) . "';
            document.querySelector('.section-title').after(message);
            setTimeout(function() { message.style.display = 'none'; }, 5000);
        });
    </script>";
    unset($_SESSION['error_message']);
}
?>

<!-- Report Fraud Modal -->
<div id="reportFraudModal" class="modal" style="display: none;">
  <div class="modal-content">
    <span class="close" onclick="closeReportModal()">&times;</span>
    <h2>Report Fraudulent Activity</h2>
    <p>Please provide details about any suspicious or fraudulent activity related to this seller.</p>
    
    <form method="POST" action="">
      <input type="hidden" name="action" value="report_fraud">
      
      <div class="form-group">
        <label for="fraud_details">Details:</label>
        <textarea id="fraud_details" name="fraud_details" required placeholder="Please describe the fraudulent activity you've encountered..."></textarea>
      </div>
      
      <button type="button" class="btn btn-secondary" onclick="closeReportModal()" style="margin-right: 12px; padding: 8px 15px;">Cancel</button>
      <button type="submit" class="btn btn-primary" style="padding: 8px 15px;">Submit Report</button>
    </form>
  </div>
</div>

<style>
  /* Report Fraud Button for Seller Page */
  .btn-report-fraud-seller {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 12px 16px;
    background-color: #dc2626;
    color: white;
    border: 1px solid #dc2626;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 500;
    font-family: inherit;
    text-decoration: none;
    cursor: pointer;
    transition: all 0.2s ease;
    white-space: nowrap;
    width: 100%;
  }
  
  .btn-report-fraud-seller:hover {
    background-color: #b91c1c;
    border-color: #b91c1c;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    transform: translateY(-1px);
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
    background-color: white;
    margin: 5% auto;
    padding: 32px;
    border: 1px solid #e5e7eb;
    border-radius: 16px;
    width: 90%;
    max-width: 500px;
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
    animation: slideInFromTop 0.3s ease-out;
  }
  
  .modal-content h2 {
    margin: 0 0 16px 0;
    color: #111827;
    font-size: 24px;
  }
  
  .modal-content p {
    color: #6b7280;
    margin-bottom: 24px;
    line-height: 1.6;
  }
  
  .close {
    color: #9ca3af;
    float: right;
    font-size: 28px;
    font-weight: bold;
    cursor: pointer;
    transition: all 0.2s ease;
    margin: -8px 0 16px 0;
  }
  
  .close:hover {
    color: #111827;
    transform: scale(1.1);
  }
  
  .form-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
    margin-bottom: 24px;
  }
  
  .form-group label {
    font-weight: 600;
    color: #111827;
    font-size: 14px;
  }
  
  .form-group textarea {
    padding: 12px 16px;
    border: 1px solid #d1d5db;
    border-radius: 8px;
    font-size: 16px;
    transition: all 0.2s ease;
    background: white;
    font-family: inherit;
    min-height: 120px;
    resize: vertical;
    line-height: 1.6;
  }
  
  .form-group textarea:focus {
    outline: none;
    border-color: #3b82f6;
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
  }
  
  .btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 12px 24px;
    border: 1px solid transparent;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 500;
    font-family: inherit;
    text-decoration: none;
    cursor: pointer;
    transition: all 0.2s ease;
    white-space: nowrap;
    margin-top: 16px;
  }
  
  .btn-primary {
    background-color: #16a34a !important;
    color: white !important;
    border-color: #16a34a !important;
    box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05) !important;
    opacity: 1 !important;
    visibility: visible !important;
  }
  
  .btn-primary:hover {
    background-color: #15803d;
    border-color: #15803d;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    transform: translateY(-1px);
  }
  
  .btn-secondary {
    background-color: #f9fafb !important;
    color: #6b7280 !important;
    border-color: #d1d5db !important;
    opacity: 1 !important;
    visibility: visible !important;
  }
  
  .btn-secondary:hover {
    background-color: #f3f4f6;
    color: #111827;
    border-color: #9ca3af;
    box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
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


