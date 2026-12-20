<?php
session_start();

// Include your database connection
require_once 'config_files/config.php';
require_once 'config_files/image_helper.php';

// Check if user is logged in (optional for home page, but useful for personalization)
$is_logged_in = isset($_SESSION['user_id']);
$user_id = $is_logged_in ? $_SESSION['user_id'] : null;
$user_name = $is_logged_in ? $_SESSION['user_full_name'] : null;

// Create connection
$conn = createConnection();

// Handle search functionality
$search_query = '';
$search_results = [];
$category_filter = '';

// Check if we have a search query or category filter
if ((isset($_GET['search']) && !empty(trim($_GET['search']))) || (isset($_GET['category']) && !empty(trim($_GET['category'])))) {
    $search_query = isset($_GET['search']) ? trim($_GET['search']) : '';
    $category_filter = isset($_GET['category']) ? trim($_GET['category']) : '';
    
    // Build search query
    $sql = "SELECT p.*, u.first_name, u.last_name, COALESCE(u.location, CONCAT(u.city, ', ', u.region)) as location, u.id as seller_id 
            FROM products p 
            JOIN users u ON p.user_id = u.id 
            WHERE p.status = 'active' AND p.quantity > 0 AND p.approval_status = 'approved'";
    
    $params = [];
    $types = '';
    
    // Add search term condition
    if (!empty($search_query)) {
        $sql .= " AND (p.name LIKE ? OR p.description LIKE ? OR p.category LIKE ?)";
        $search_term = "%$search_query%";
        $params[] = $search_term;
        $params[] = $search_term;
        $params[] = $search_term;
        $types .= 'sss';
    }
    
    // Add category filter
    if (!empty($category_filter)) {
        $sql .= " AND p.category = ?";
        $params[] = $category_filter;
        $types .= 's';
    }
    
    $sql .= " ORDER BY p.created_at DESC LIMIT 20";
    
    $stmt = mysqli_prepare($conn, $sql);
    if (!empty($params)) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $search_results = mysqli_fetch_all($result, MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);
}

// Get latest products for homepage
$latest_products_query = "SELECT p.*, u.first_name, u.last_name, COALESCE(u.location, CONCAT(u.city, ', ', u.region)) as location, u.id as seller_id 
                         FROM products p 
                         JOIN users u ON p.user_id = u.id 
                         WHERE p.status = 'active' AND p.quantity > 0 AND p.approval_status = 'approved'
                         ORDER BY p.created_at DESC 
                         LIMIT 12";
$stmt = mysqli_prepare($conn, $latest_products_query);
mysqli_stmt_execute($stmt);
$latest_result = mysqli_stmt_get_result($stmt);
$latest_products = mysqli_fetch_all($latest_result, MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

// Get product categories with counts
$categories_query = "SELECT category, COUNT(*) as count 
                     FROM products 
                     WHERE status = 'active' AND quantity > 0 AND category IS NOT NULL AND category != '' AND approval_status = 'approved'
                     GROUP BY category 
                     ORDER BY count DESC";
$stmt = mysqli_prepare($conn, $categories_query);
mysqli_stmt_execute($stmt);
$categories_result = mysqli_stmt_get_result($stmt);
$categories = mysqli_fetch_all($categories_result, MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

// Handle add to cart functionality
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    if (!$is_logged_in) {
        header('Location: sign-in.php');
        exit();
    }
    
    switch ($_POST['action']) {
        case 'add_to_cart':
            $product_id = intval($_POST['product_id']);
            $quantity = intval($_POST['quantity']);
            
            if ($product_id > 0 && $quantity > 0) {
                // Check if product exists and has enough quantity
                $check_stmt = mysqli_prepare($conn, "SELECT quantity, user_id FROM products WHERE id = ? AND status = 'active'");
                mysqli_stmt_bind_param($check_stmt, "i", $product_id);
                mysqli_stmt_execute($check_stmt);
                $check_result = mysqli_stmt_get_result($check_stmt);
                $product = mysqli_fetch_assoc($check_result);
                mysqli_stmt_close($check_stmt);
                
                if ($product && $product['quantity'] >= $quantity && $product['user_id'] != $user_id) {
                    // Create cart table if it doesn't exist
                    $create_cart = "CREATE TABLE IF NOT EXISTS cart (
                        id INT AUTO_INCREMENT PRIMARY KEY,
                        user_id INT NOT NULL,
                        product_id INT NOT NULL,
                        quantity INT NOT NULL,
                        added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
                        UNIQUE KEY unique_user_product (user_id, product_id)
                    )";
                    mysqli_query($conn, $create_cart);
                    
                    // Add to cart or update quantity
                    $cart_stmt = mysqli_prepare($conn, "INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE quantity = quantity + ?");
                    mysqli_stmt_bind_param($cart_stmt, "iiii", $user_id, $product_id, $quantity, $quantity);
                    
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
            
            if ($product_id > 0) {
                // Create favorites table if it doesn't exist
                $create_favorites = "CREATE TABLE IF NOT EXISTS favorites (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    user_id INT NOT NULL,
                    product_id INT NOT NULL,
                    added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
                    UNIQUE KEY unique_user_product (user_id, product_id)
                )";
                mysqli_query($conn, $create_favorites);
                
                $fav_stmt = mysqli_prepare($conn, "INSERT IGNORE INTO favorites (user_id, product_id) VALUES (?, ?)");
                mysqli_stmt_bind_param($fav_stmt, "ii", $user_id, $product_id);
                
                if (mysqli_stmt_execute($fav_stmt)) {
                    $success_message = "Product added to favorites!";
                } else {
                    $error_message = "Error adding to favorites.";
                }
                mysqli_stmt_close($fav_stmt);
            }
            break;
    }
}

closeConnection($conn);
?>

<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Home - Farm2Door</title>
    <link rel="stylesheet" href="assets/fonts/inter.css">
    <link rel="stylesheet" href="styles/styles.css?v=<?php echo time(); ?>"/>
    <link rel="stylesheet" href="styles/product-grids.css?v=<?php echo time(); ?>"/>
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
      .product-actions {
        display: flex;
        gap: 10px;
        align-items: center;
        margin-top: 10px;
      }
      .qty-input {
        width: 60px;
        padding: 5px;
        border: 1px solid #ddd;
        border-radius: 3px;
      }
      .btn-small {
        padding: 5px 10px;
      }
    </style>
  </head>

  <body>
    <?php include 'navbar.php'; ?>
    <div class="page-wrapper">

      <!-- Search Section -->
      <section class="home-search-section">
        <section class="section-title">
          <h1 class="title-white">
            <?php if ($is_logged_in): ?>
              Welcome back, <?php echo htmlspecialchars($user_name); ?>! What are you looking for?
            <?php else: ?>
              What are you looking for?
            <?php endif; ?>
          </h1>
        </section>

        <!-- Search Bar -->
        <form method="GET" action="home.php" class="home-search-bar">
          <input type="search" name="search" class="search-input" placeholder="Search for products..." value="<?php echo htmlspecialchars($search_query); ?>">
          <select name="category" class="search-input" style="max-width: 170px;">
            <option value="">All Categories</option>
            <?php foreach ($categories as $cat): ?>
              <option value="<?php echo htmlspecialchars($cat['category']); ?>" <?php echo ($category_filter == $cat['category']) ? 'selected' : ''; ?>>
                <?php echo htmlspecialchars($cat['category']); ?> (<?php echo $cat['count']; ?>)
              </option>
            <?php endforeach; ?>
          </select>
          <button type="submit" class="search-button">Search</button>
        </form>
      </section>

      <!-- Main Content -->
      <main class="main-section">

        <!-- Display Messages -->
        <?php if (isset($success_message)): ?>
          <div class="message success"><?php echo htmlspecialchars($success_message); ?></div>
        <?php endif; ?>
        <?php if (isset($error_message)): ?>
          <div class="message error"><?php echo htmlspecialchars($error_message); ?></div>
        <?php endif; ?>

        <!-- Search Results Section -->
        <?php if (!empty($search_query) || !empty($category_filter)): ?>
          <div class="search-results">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
              <div>
                <?php if (!empty($search_query) && !empty($category_filter)): ?>
                  <h2>Search Results for "<?php echo htmlspecialchars($search_query); ?>" in <?php echo htmlspecialchars($category_filter); ?></h2>
                <?php elseif (!empty($search_query)): ?>
                  <h2>Search Results for "<?php echo htmlspecialchars($search_query); ?>"</h2>
                <?php else: ?>
                  <h2><?php echo htmlspecialchars($category_filter); ?> Products</h2>
                <?php endif; ?>
                <p style="margin: 5px 0;">Found <?php echo count($search_results); ?> products</p>
              </div>
              <a href="home.php" class="btn-secondary" style="text-decoration: none; padding: 8px 16px; border-radius: 5px;">View All Products</a>
            </div>
            
            <?php if (!empty($search_results)): ?>
              <div class="produce-grid">
                <?php 
                foreach ($search_results as $product): 
                  $user_data = [
                    'is_logged_in' => $is_logged_in,
                    'user_id' => $user_id,
                    'user_name' => $user_name
                  ];
                  include 'includes/product-card.php';
                endforeach; 
                ?>
              </div>
            <?php else: ?>
              <p>No products found matching your search criteria.</p>
              <p><a href="home.php" class="btn-primary" style="text-decoration: none; padding: 10px 20px; border-radius: 5px; display: inline-block; margin-top: 10px;">Browse All Products</a></p>
            <?php endif; ?>
          </div>
        <?php endif; ?>

        <!-- Shop By Category Section -->
        <?php if (empty($search_query) && empty($category_filter)): ?>
        <section class="section-title">
          <h2 class="produce-title">Shop By Category</h2>
        </section>

        <!-- CATEGORY CARDS SECTION -->
        <section class="category-section">
          <!-- Shop By Category Grid -->
          <div class="category-grid">

            <!-- Dynamic Category Cards -->
            <?php
            $category_icons = [
                'Vegetables' => '🥬',
                'Fruits' => '🍎',
                'Meat' => '🥩',
                'Dairy' => '🥛',
                'Grains' => '🌾',
                'Fish' => '🐟',
                'Other' => '🛒'
            ];

            $default_categories = ['Vegetables', 'Fruits', 'Meat', 'Dairy', 'Grains', 'Fish', 'Other'];
            
            foreach ($default_categories as $category):
                $count = 0;
                foreach ($categories as $cat) {
                    if ($cat['category'] == $category) {
                        $count = $cat['count'];
                        break;
                    }
                }
            ?>
              <a href="home.php?search=&category=<?php echo urlencode($category); ?>" 
                 class="category-card" 
                 data-category="<?php echo $category; ?>">
                <div class="category-icon"><?php echo $category_icons[$category] ?? '📦'; ?></div>
                <div class="category-name"><?php echo $category; ?></div>
                <div class="category-count"><?php echo $count; ?> products</div>
              </a>
            <?php endforeach; ?>

          </div>
        </section>
        <?php endif; ?>

        <!-- Latest Product Section -->
        <?php if (empty($search_query) && empty($category_filter)): ?>
        <section class="produce-listing-section">
          <h2 class="produce-title">Latest Produce (<?php echo count($latest_products); ?> items)</h2>

          <!-- Latest Produce Grid -->
          <div class="produce-grid">

            <?php if (empty($latest_products)): ?>
              <div class="products-empty-state">
                <div class="empty-state-icon">🌾</div>
                <h3 class="empty-state-title">No products available yet</h3>
                <p class="empty-state-description">Be the first to add products to Farm2Door!</p>
                <?php if ($is_logged_in): ?>
                  <a href="user-dashboard.php" class="empty-state-action">Add Your Products</a>
                <?php else: ?>
                  <a href="sign-in.php" class="empty-state-action">Sign In to Sell</a>
                <?php endif; ?>
              </div>
            <?php else: ?>

              <?php 
              foreach ($latest_products as $product): 
                $user_data = [
                  'is_logged_in' => $is_logged_in,
                  'user_id' => $user_id,
                  'user_name' => $user_name
                ];
                include 'includes/product-card.php';
              endforeach; 
              ?>

            <?php endif; ?>

          </div>
        </section>
        <?php endif; ?>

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
            <a href="config_files/logout.php" class="nav-item">Log Out</a>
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

      // Search form enhancement
      document.querySelector('.home-search-bar').addEventListener('submit', function(e) {
        var searchInput = document.querySelector('input[name="search"]');
        var categorySelect = document.querySelector('select[name="category"]');
        
        if (!searchInput.value.trim() && !categorySelect.value) {
          e.preventDefault();
          alert('Please enter a search term or select a category');
          return false;
        }
      });
    </script>
  </body>
</html>

                        
