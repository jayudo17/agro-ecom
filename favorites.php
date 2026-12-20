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

// Get the logged-in user's ID and info
$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_full_name'];

$success_message = '';
$error_message = '';

// Create connection
$conn = createConnection();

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

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'remove_favorite':
                $product_id = intval($_POST['product_id']);
                
                $stmt = mysqli_prepare($conn, "DELETE FROM favorites WHERE user_id = ? AND product_id = ?");
                mysqli_stmt_bind_param($stmt, "ii", $user_id, $product_id);
                
                if (mysqli_stmt_execute($stmt)) {
                    $success_message = "Product removed from favorites!";
                } else {
                    $error_message = "Error removing product from favorites.";
                }
                mysqli_stmt_close($stmt);
                break;
                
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
                
            case 'clear_all_favorites':
                $stmt = mysqli_prepare($conn, "DELETE FROM favorites WHERE user_id = ?");
                mysqli_stmt_bind_param($stmt, "i", $user_id);
                
                if (mysqli_stmt_execute($stmt)) {
                    $success_message = "All favorites cleared successfully!";
                } else {
                    $error_message = "Error clearing favorites.";
                }
                mysqli_stmt_close($stmt);
                break;
                
            case 'add_all_favorites':
                // Get all available favorite products for this user
                $favorites_query = "SELECT f.product_id, p.quantity, p.user_id 
                                   FROM favorites f
                                   JOIN products p ON f.product_id = p.id
                                   WHERE f.user_id = ? AND p.status = 'active' AND p.quantity > 0 AND p.user_id != ?";
                
                $stmt = mysqli_prepare($conn, $favorites_query);
                mysqli_stmt_bind_param($stmt, "ii", $user_id, $user_id);
                mysqli_stmt_execute($stmt);
                $available_favorites = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
                mysqli_stmt_close($stmt);
                
                $added_count = 0;
                $error_count = 0;
                
                foreach ($available_favorites as $fav_product) {
                    $product_id = $fav_product['product_id'];
                    $quantity = 1; // Default quantity to add
                    
                    // Add to cart or update quantity
                    $cart_stmt = mysqli_prepare($conn, "INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE quantity = quantity + ?");
                    mysqli_stmt_bind_param($cart_stmt, "iiii", $user_id, $product_id, $quantity, $quantity);
                    
                    if (mysqli_stmt_execute($cart_stmt)) {
                        $added_count++;
                    } else {
                        $error_count++;
                    }
                    mysqli_stmt_close($cart_stmt);
                }
                
                if ($added_count > 0) {
                    $success_message = "Successfully added $added_count favorite products to your cart!";
                    if ($error_count > 0) {
                        $success_message .= " ($error_count items could not be added)";
                    }
                } else {
                    $error_message = "No items could be added to cart.";
                }
                break;
        }
    }
}

// Handle search functionality
$search_query = '';
$favorites = [];

if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search_query = trim($_GET['search']);
    
    // Search in favorites
    $search_sql = "SELECT f.*, p.*, u.first_name, u.last_name, u.id as seller_id,
                   COALESCE(u.location, CONCAT(u.city, ', ', u.region)) as location,
                   f.added_at as favorited_at
                   FROM favorites f
                   JOIN products p ON f.product_id = p.id
                   JOIN users u ON p.user_id = u.id
                   WHERE f.user_id = ? AND p.status = 'active' 
                   AND (p.name LIKE ? OR p.description LIKE ? OR p.category LIKE ?)
                   ORDER BY f.added_at DESC";
    
    $search_term = "%$search_query%";
    $stmt = mysqli_prepare($conn, $search_sql);
    mysqli_stmt_bind_param($stmt, "isss", $user_id, $search_term, $search_term, $search_term);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $favorites = mysqli_fetch_all($result, MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);
} else {
    // Get all user's favorite products
    $favorites_query = "SELECT f.*, p.*, u.first_name, u.last_name, u.id as seller_id,
                       COALESCE(u.location, CONCAT(u.city, ', ', u.region)) as location,
                       f.added_at as favorited_at
                       FROM favorites f
                       JOIN products p ON f.product_id = p.id
                       JOIN users u ON p.user_id = u.id
                       WHERE f.user_id = ? AND p.status = 'active'
                       ORDER BY f.added_at DESC";
    
    $stmt = mysqli_prepare($conn, $favorites_query);
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $favorites = mysqli_fetch_all($result, MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);
}

// Get favorites statistics
$stats_query = "SELECT COUNT(*) as total_favorites,
                COUNT(CASE WHEN p.quantity > 0 THEN 1 END) as available_favorites
                FROM favorites f
                JOIN products p ON f.product_id = p.id
                WHERE f.user_id = ? AND p.status = 'active'";
$stmt = mysqli_prepare($conn, $stats_query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$stats_result = mysqli_stmt_get_result($stmt);
$stats = mysqli_fetch_assoc($stats_result);
mysqli_stmt_close($stmt);

closeConnection($conn);
?>

<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Favorites - Farm2Door</title>
    <link rel="stylesheet" href="assets/fonts/inter.css">
    <link rel="stylesheet" href="styles/styles.css?v=<?php echo time(); ?>"/>
    <link rel="stylesheet" href="styles/product-grids.css?v=<?php echo time(); ?>"/>
    <script src="scripts/script.js" defer></script>
    <style>
      /* ===== MODERN FAVORITES CARD STYLES ===== */
      .message {
        padding: 12px 16px;
        margin: 16px 0;
        border-radius: var(--radius-lg);
        text-align: center;
        font-weight: var(--font-weight-medium);
      }
      .success { 
        background: rgba(34, 197, 94, 0.1); 
        color: #22c55e; 
        border: 1px solid rgba(34, 197, 94, 0.2);
      }
      .error { 
        background: rgba(239, 68, 68, 0.1); 
        color: #ef4444; 
        border: 1px solid rgba(239, 68, 68, 0.2);
      }

      /* Modern Favorites Statistics */
      .favorites-stats {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
        gap: var(--space-4);
        margin: var(--space-6) 0;
        padding: var(--space-6);
        background: linear-gradient(135deg, #f8fafc, #f1f5f9);
        border-radius: var(--radius-xl);
        border: 1px solid var(--border-secondary);
      }
      
      .stat-item {
        background: white;
        padding: var(--space-5);
        border-radius: var(--radius-lg);
        text-align: center;
        box-shadow: var(--shadow-sm);
        transition: all 0.2s ease;
      }
      
      .stat-item:hover {
        transform: translateY(-2px);
        box-shadow: var(--shadow-md);
      }
      
      .stat-number {
        font-size: var(--font-size-2xl);
        font-weight: var(--font-weight-bold);
        color: var(--brand-primary);
        display: block;
        line-height: 1;
      }
      
      .stat-label {
        font-size: var(--font-size-sm);
        color: var(--text-secondary);
        margin-top: var(--space-2);
        text-transform: uppercase;
        letter-spacing: 0.5px;
        font-weight: var(--font-weight-medium);
      }

      .clear-all-btn {
        background: linear-gradient(135deg, #ef4444, #dc2626);
        color: white;
        border: none;
        padding: var(--space-3) var(--space-6);
        border-radius: var(--radius-lg);
        cursor: pointer;
        font-size: var(--font-size-sm);
        font-weight: var(--font-weight-semibold);
        transition: all 0.2s ease;
        box-shadow: var(--shadow-sm);
      }
      
      .clear-all-btn:hover {
        background: linear-gradient(135deg, #dc2626, #b91c1c);
        transform: translateY(-1px);
        box-shadow: var(--shadow-md);
      }

      /* ===== MODERN FAVORITES CARD ===== */
      .modern-favorites-card {
        background: var(--bg-primary);
        border-radius: var(--radius-xl);
        overflow: hidden;
        box-shadow: var(--shadow-md);
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        border: 1px solid var(--border-secondary);
        height: 100%;
        display: flex;
        flex-direction: column;
      }

      .modern-favorites-card:hover {
        transform: translateY(-6px);
        box-shadow: var(--shadow-xl);
        border-color: var(--brand-primary);
      }

      /* Card Header with Image */
      .modern-card-header {
        position: relative;
        aspect-ratio: 16/10;
        background: var(--bg-tertiary);
        overflow: hidden;
      }

      .modern-card-image {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.4s ease;
      }

      .modern-favorites-card:hover .modern-card-image {
        transform: scale(1.05);
      }

      /* Overlay badges */
      .modern-badge-container {
        position: absolute;
        top: var(--space-4);
        left: var(--space-4);
        right: var(--space-4);
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        pointer-events: none;
      }

      .modern-favorite-badge {
        background: rgba(255, 255, 255, 0.95);
        color: #ef4444;
        padding: var(--space-2) var(--space-3);
        border-radius: var(--radius-lg);
        font-size: var(--font-size-xs);
        font-weight: var(--font-weight-semibold);
        display: flex;
        align-items: center;
        gap: var(--space-1);
        backdrop-filter: blur(10px);
        box-shadow: var(--shadow-sm);
      }

      .modern-status-badges {
        display: flex;
        flex-direction: column;
        gap: var(--space-2);
      }

      .modern-status-badge {
        background: rgba(0, 0, 0, 0.8);
        color: white;
        padding: var(--space-1) var(--space-2);
        border-radius: var(--radius-md);
        font-size: var(--font-size-xs);
        font-weight: var(--font-weight-medium);
        text-align: center;
        min-width: 70px;
      }

      .modern-status-badge.low-stock {
        background: rgba(245, 158, 11, 0.9);
        color: #000;
      }

      .modern-status-badge.out-of-stock {
        background: rgba(239, 68, 68, 0.9);
      }

      /* Card Content */
      .modern-card-content {
        padding: var(--space-6);
        flex: 1;
        display: flex;
        flex-direction: column;
      }

      .modern-product-title {
        font-size: var(--font-size-xl);
        font-weight: var(--font-weight-bold);
        color: var(--text-primary);
        margin: 0 0 var(--space-3) 0;
        line-height: 1.3;
      }

      .modern-product-description {
        color: var(--text-secondary);
        font-size: var(--font-size-sm);
        line-height: 1.5;
        margin: 0 0 var(--space-4) 0;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        flex: 1;
      }

      .modern-price-container {
        margin-bottom: var(--space-4);
      }

      .modern-product-price {
        font-size: var(--font-size-2xl);
        font-weight: var(--font-weight-bold);
        color: var(--brand-primary);
        margin: 0;
      }

      .modern-price-unit {
        font-size: var(--font-size-sm);
        font-weight: var(--font-weight-medium);
        color: var(--text-secondary);
        margin-left: var(--space-2);
      }

      /* Meta information */
      .modern-product-meta {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: var(--space-3);
        margin-bottom: var(--space-5);
        padding: var(--space-4);
        background: var(--bg-secondary);
        border-radius: var(--radius-lg);
      }

      .modern-meta-item {
        display: flex;
        align-items: center;
        gap: var(--space-2);
        font-size: var(--font-size-sm);
        color: var(--text-secondary);
      }

      .modern-meta-icon {
        width: 16px;
        height: 16px;
        color: var(--text-tertiary);
      }

      .modern-stock-indicator {
        grid-column: 1 / -1;
        padding: var(--space-3);
        background: var(--brand-primary);
        color: white;
        border-radius: var(--radius-md);
        text-align: center;
        font-size: var(--font-size-sm);
        font-weight: var(--font-weight-semibold);
      }

      .modern-stock-indicator.low-stock {
        background: #f59e0b;
        color: #000;
      }

      .modern-stock-indicator.out-of-stock {
        background: #ef4444;
      }

      /* Action Section */
      .modern-action-section {
        border-top: 1px solid var(--border-secondary);
        padding: var(--space-5) var(--space-6);
        margin-top: auto;
      }

      /* Quantity Controls */
      .modern-quantity-section {
        margin-bottom: var(--space-4);
      }

      .modern-quantity-label {
        display: block;
        font-size: var(--font-size-sm);
        font-weight: var(--font-weight-medium);
        color: var(--text-primary);
        margin-bottom: var(--space-2);
      }

      .modern-quantity-controls {
        display: flex;
        align-items: center;
        gap: var(--space-3);
      }

      .modern-quantity-btn {
        width: 40px;
        height: 40px;
        border: 2px solid var(--border-primary);
        background: var(--bg-primary);
        color: var(--text-primary);
        border-radius: var(--radius-md);
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        font-weight: var(--font-weight-semibold);
        font-size: var(--font-size-lg);
        transition: all 0.2s ease;
      }

      .modern-quantity-btn:hover {
        border-color: var(--brand-primary);
        background: var(--brand-primary);
        color: white;
      }

      .modern-quantity-input {
        width: 80px;
        height: 40px;
        text-align: center;
        border: 2px solid var(--border-primary);
        border-radius: var(--radius-md);
        font-size: var(--font-size-base);
        font-weight: var(--font-weight-medium);
        background: var(--bg-primary);
        color: var(--text-primary);
      }

      .modern-quantity-input:focus {
        outline: none;
        border-color: var(--brand-primary);
        box-shadow: 0 0 0 3px rgba(81, 207, 102, 0.1);
      }

      /* Primary Action Button */
      .modern-primary-action {
        width: 100%;
        height: 50px;
        background: var(--brand-primary);
        color: white;
        border: none;
        border-radius: var(--radius-lg);
        font-size: var(--font-size-base);
        font-weight: var(--font-weight-semibold);
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: var(--space-2);
        transition: all 0.2s ease;
        margin-bottom: var(--space-4);
      }

      .modern-primary-action:hover {
        background: var(--brand-primary-hover);
        transform: translateY(-1px);
        box-shadow: var(--shadow-md);
      }

      .modern-primary-action:disabled {
        background: var(--text-tertiary);
        cursor: not-allowed;
        transform: none;
        box-shadow: none;
      }

      /* Secondary Actions */
      .modern-secondary-actions {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: var(--space-3);
      }

      .modern-secondary-btn {
        height: 42px;
        background: transparent;
        border: 1.5px solid var(--border-primary);
        color: var(--text-primary);
        border-radius: var(--radius-md);
        font-size: var(--font-size-sm);
        font-weight: var(--font-weight-medium);
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: var(--space-1);
        transition: all 0.2s ease;
        text-decoration: none;
      }

      .modern-secondary-btn:hover {
        background: var(--bg-secondary);
        border-color: var(--brand-primary);
        color: var(--brand-primary);
      }

      .modern-secondary-btn.danger {
        border-color: #ef4444;
        color: #ef4444;
        padding-left: var(--space-4);
        padding-right: var(--space-4);
      }

      .modern-secondary-btn.danger:hover {
        background: rgba(239, 68, 68, 0.1);
      }

      /* Unavailable state styling */
      .modern-unavailable-section {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: var(--space-3);
        padding: var(--space-4);
        background: var(--bg-secondary);
        border-radius: var(--radius-lg);
        margin-bottom: var(--space-4);
      }

      .modern-unavailable-message {
        display: flex;
        align-items: center;
        gap: var(--space-2);
        color: var(--text-secondary);
        font-size: var(--font-size-sm);
        font-weight: var(--font-weight-medium);
      }

      .modern-manage-btn {
        padding: var(--space-2) var(--space-4);
        background: var(--brand-primary);
        color: white;
        text-decoration: none;
        border-radius: var(--radius-md);
        font-size: var(--font-size-sm);
        font-weight: var(--font-weight-medium);
        transition: all 0.2s ease;
      }

      .modern-manage-btn:hover {
        background: var(--brand-primary-hover);
        transform: translateY(-1px);
      }

      /* Responsive adjustments */
      @media (max-width: 768px) {
        .modern-secondary-actions {
          grid-template-columns: 1fr;
          gap: var(--space-2);
        }
        
        .modern-product-meta {
          grid-template-columns: 1fr;
        }
        
        .modern-quantity-controls {
          justify-content: center;
        }
      }

      /* ===== FAVORITES SIDEBAR LAYOUT ===== */
      .favorites-main-container {
        display: grid;
        grid-template-columns: 300px 1fr;
        gap: var(--space-8);
        max-width: 1400px;
        margin: 0 auto;
        padding: 0 var(--space-4);
      }

      @media (max-width: 1024px) {
        .favorites-main-container {
          grid-template-columns: 1fr;
          gap: var(--space-6);
        }
      }

      /* Enhanced Sidebar */
      .favorites-sidebar {
        background: var(--bg-primary);
        border: 1px solid var(--border-secondary);
        border-radius: var(--radius-xl);
        height: fit-content;
        box-shadow: var(--shadow-md);
        overflow: hidden;
      }

      .sidebar-section {
        padding: var(--space-6);
      }

      .sidebar-section:not(:last-child) {
        border-bottom: 1px solid var(--border-secondary);
      }

      .sidebar-section h3 {
        font-size: var(--font-size-lg);
        font-weight: var(--font-weight-bold);
        color: var(--text-primary);
        margin: 0 0 var(--space-4) 0;
        display: flex;
        align-items: center;
        gap: var(--space-2);
      }

      .sidebar-section h3::before {
        font-size: var(--font-size-xl);
      }

      .sidebar-section h3.stats::before { content: '📊'; }
      .sidebar-section h3.actions::before { content: '⚡'; }

      /* Enhanced Statistics in Sidebar */
      .sidebar-stats {
        display: flex;
        flex-direction: column;
        gap: var(--space-3);
      }

      .sidebar-stat-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: var(--space-3) var(--space-4);
        background: var(--bg-secondary);
        border-radius: var(--radius-lg);
        transition: all 0.2s ease;
      }

      .sidebar-stat-item:hover {
        background: var(--brand-primary);
        color: white;
        transform: translateX(4px);
      }

      .sidebar-stat-label {
        font-size: var(--font-size-sm);
        font-weight: var(--font-weight-medium);
        color: var(--text-secondary);
      }

      .sidebar-stat-item:hover .sidebar-stat-label {
        color: rgba(255, 255, 255, 0.9);
      }

      .sidebar-stat-number {
        font-size: var(--font-size-xl);
        font-weight: var(--font-weight-bold);
        color: var(--brand-primary);
      }

      .sidebar-stat-item:hover .sidebar-stat-number {
        color: white;
      }

      /* Enhanced Quick Actions in Sidebar */
      .sidebar-actions {
        display: flex;
        flex-direction: column;
        gap: var(--space-3);
      }

      .sidebar-action-btn {
        width: 100%;
        padding: var(--space-3) var(--space-4);
        border: none;
        border-radius: var(--radius-lg);
        font-size: var(--font-size-sm);
        font-weight: var(--font-weight-semibold);
        cursor: pointer;
        transition: all 0.2s ease;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: var(--space-2);
        text-decoration: none;
      }

      .sidebar-action-btn.primary {
        background: var(--brand-primary);
        color: white;
        box-shadow: var(--shadow-sm);
      }

      .sidebar-action-btn.primary:hover {
        background: var(--brand-primary-hover);
        transform: translateY(-1px);
        box-shadow: var(--shadow-md);
      }

      .sidebar-action-btn.secondary {
        background: var(--bg-tertiary);
        color: var(--text-primary);
        border: 1px solid var(--border-primary);
      }

      .sidebar-action-btn.secondary:hover {
        background: var(--bg-secondary);
        border-color: var(--brand-primary);
        color: var(--brand-primary);
      }

      .sidebar-action-btn.danger {
        background: var(--bg-tertiary);
        color: #ef4444;
        border: 1px solid #ef4444;
      }

      .sidebar-action-btn.danger:hover {
        background: #ef4444;
        color: white;
      }

      .sidebar-action-btn:disabled {
        background: var(--bg-tertiary);
        color: var(--text-tertiary);
        cursor: not-allowed;
        transform: none;
        box-shadow: none;
      }

      /* Search Section Spacing */
      .search-section {
        margin-top: var(--space-2);
        margin-bottom: var(--space-8);
      }

      /* Main content area adjustments */
      .favorites-content {
        min-height: 60vh;
      }

      @media (max-width: 1024px) {
        .favorites-sidebar {
          position: static;
          order: -1;
        }
        
        .sidebar-section {
          padding: var(--space-4);
        }
        
        .sidebar-stats {
          flex-direction: row;
          flex-wrap: wrap;
        }
        
        .sidebar-stat-item {
          flex: 1;
          min-width: 140px;
        }
        
        .sidebar-actions {
          flex-direction: row;
          flex-wrap: wrap;
        }
        
        .sidebar-action-btn {
          flex: 1;
          min-width: 140px;
        }
      }
    </style>

    </style>
  </head>

  <body>
    <div class="page-wrapper">
      <?php include 'navbar.php'; ?>

      <!-- Main Content -->
      <main class="main-section">

        <!-- Page Title -->
        <section class="section-title">
          <h1 class="title">Favorites & Saves</h1>
          <p style="text-align: center; color: var(--text-secondary); margin-top: var(--space-2); font-size: var(--font-size-base);">
            Welcome back, <?php echo htmlspecialchars($user_name); ?>! Here are your saved products.
          </p>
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
          <div class="search-label">Search your favorites</div>
          <form method="GET" action="favorites.php" class="search-bar">
            <input type="search" name="search" class="search-input" placeholder="Search by product name, category..." value="<?php echo htmlspecialchars($search_query); ?>">
            <button type="submit" class="search-button">Search</button>
            <?php if (!empty($search_query)): ?>
              <a href="favorites.php" class="btn-secondary" style="margin-left: 10px; padding: 8px 15px; text-decoration: none;">Clear</a>
            <?php endif; ?>
          </form>
        </section>

        <!-- Main Container with Sidebar -->
        <div class="favorites-main-container">
          
          <!-- Sidebar -->
          <aside class="favorites-sidebar">
            
            <!-- Statistics Section -->
            <div class="sidebar-section">
              <h3 class="stats">Favorites Overview</h3>
              <div class="sidebar-stats">
                <div class="sidebar-stat-item">
                  <span class="sidebar-stat-label">Total Favorites</span>
                  <span class="sidebar-stat-number"><?php echo $stats['total_favorites']; ?></span>
                </div>
                <div class="sidebar-stat-item">
                  <span class="sidebar-stat-label">Available Now</span>
                  <span class="sidebar-stat-number"><?php echo $stats['available_favorites']; ?></span>
                </div>
                <div class="sidebar-stat-item">
                  <span class="sidebar-stat-label">Out of Stock</span>
                  <span class="sidebar-stat-number"><?php echo $stats['total_favorites'] - $stats['available_favorites']; ?></span>
                </div>
              </div>
            </div>

            <!-- Quick Actions Section -->
            <div class="sidebar-section">
              <h3 class="actions">Quick Actions</h3>
              <div class="sidebar-actions">
                
                <?php if (!empty($favorites) && $stats['available_favorites'] > 0): ?>
                  <form method="POST" action="" style="margin: 0;">
                    <input type="hidden" name="action" value="add_all_favorites">
                    <button type="submit" class="sidebar-action-btn primary">
                      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M3 3h2l.4 2M7 13h10l4-8H5.4m0 0L7 13m0 0l-2.35 2.65M7 13h5.01M17 21a2 2 0 1 0 0-4 2 2 0 0 0 0 4zM9 21a2 2 0 1 0 0-4 2 2 0 0 0 0 4z"/>
                      </svg>
                      Add All to Cart (<?php echo $stats['available_favorites']; ?>)
                    </button>
                  </form>
                <?php endif; ?>
                
                <a href="unified-cart.php" class="sidebar-action-btn secondary">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="9" cy="21" r="1"/>
                    <circle cx="20" cy="21" r="1"/>
                    <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
                  </svg>
                  View Cart
                </a>
                
                <a href="home.php" class="sidebar-action-btn secondary">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                    <polyline points="9,22 9,12 15,12 15,22"/>
                  </svg>
                  Continue Shopping
                </a>
                
                <a href="home.php?recommended=true" class="sidebar-action-btn secondary">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>
                  </svg>
                  Recommendations
                </a>
                
                <?php if ($stats['total_favorites'] > 0): ?>
                  <form method="POST" action="" style="margin: 0;">
                    <input type="hidden" name="action" value="clear_all_favorites">
                    <button type="submit" class="sidebar-action-btn danger" onclick="return confirm('Are you sure you want to remove all favorites? This action cannot be undone.')">
                      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M3 6h18M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2m3 0v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6h14zM10 11v6M14 11v6"/>
                      </svg>
                      Clear All Favorites
                    </button>
                  </form>
                <?php endif; ?>
                
              </div>
            </div>
            
          </aside>


          
          <!-- Main Content -->
          <div class="favorites-content">

        <!-- Favorite Products Listing Section -->
        <section class="produce-listing-section">
          <h2 class="produce-title">
                        <?php
            if (!empty($search_query)) {
                echo count($favorites) . " Products Found for \"" . htmlspecialchars($search_query) . "\"";
            } else {
                echo count($favorites) . " Products Saved";
            }
            ?>
          </h2>

          <!-- Favorite Produce Grid -->
          <div class="product-grid-enhanced">

            <?php if (empty($favorites)): ?>
              <div class="empty-state">
                <h3>Your favorites are empty</h3>
                <p>Start exploring our marketplace to find products you love!</p>
                <a href="home.php" class="cta-button primary">Start Shopping</a>
              </div>
            <?php else: ?>

              <?php foreach ($favorites as $favorite): ?>
                <div class="modern-favorites-card">
                  <!-- Card Header with Image -->
                  <div class="modern-card-header">
                    <img src="<?php echo getProductFirstImage($favorite['image'], $favorite['name'], '340x240'); ?>" 
                         alt="<?php echo htmlspecialchars($favorite['name']); ?>" 
                         class="modern-card-image">
                    
                    <!-- Overlay Badges -->
                    <div class="modern-badge-container">
                      <div class="modern-favorite-badge">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor">
                          <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/>
                        </svg>
                        Favorite
                      </div>
                      
                      <div class="modern-status-badges">
                        <?php if ($favorite['quantity'] <= 0): ?>
                          <div class="modern-status-badge out-of-stock">Out of Stock</div>
                        <?php elseif ($favorite['quantity'] < 10): ?>
                          <div class="modern-status-badge low-stock">Low Stock</div>
                        <?php endif; ?>
                      </div>
                    </div>
                  </div>
                  
                  <!-- Card Content -->
                  <div class="modern-card-content">
                    <h3 class="modern-product-title">
                      <a href="user-product-detail.php?id=<?php echo $favorite['id']; ?>" 
                         style="color: inherit; text-decoration: none; transition: color 0.2s ease;"
                         onmouseover="this.style.color='#51cf66'"
                         onmouseout="this.style.color='inherit'">
                        <?php echo htmlspecialchars($favorite['name']); ?>
                      </a>
                    </h3>
                    
                    <?php if (!empty($favorite['description'])): ?>
                      <p class="modern-product-description"><?php echo htmlspecialchars($favorite['description']); ?></p>
                    <?php endif; ?>
                    
                    <div class="modern-price-container">
                      <div class="modern-product-price">
                        ₵<?php echo number_format($favorite['price'], 2); ?>
                        <span class="modern-price-unit">per unit</span>
                      </div>
                    </div>
                    
                    <!-- Meta Information Grid -->
                    <div class="modern-product-meta">
                      <div class="modern-meta-item">
                        <svg class="modern-meta-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                          <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/>
                          <circle cx="12" cy="10" r="3"/>
                        </svg>
                        <?php echo htmlspecialchars($favorite['location']); ?>
                      </div>
                      
                      <div class="modern-meta-item">
                        <svg class="modern-meta-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                          <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                          <circle cx="12" cy="7" r="4"/>
                        </svg>
                        <a href="seller-detail.php?seller_id=<?php echo $favorite['seller_id']; ?>" style="color: #51cf66; text-decoration: none;">
                          <?php echo htmlspecialchars($favorite['first_name'] . ' ' . $favorite['last_name']); ?>
                        </a>
                      </div>
                      
                      <?php if (!empty($favorite['category'])): ?>
                        <div class="modern-meta-item">
                          <svg class="modern-meta-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/>
                            <polyline points="22,6 12,13 2,6"/>
                          </svg>
                          <?php echo htmlspecialchars($favorite['category']); ?>
                        </div>
                      <?php endif; ?>
                      
                      <div class="modern-meta-item">
                        <svg class="modern-meta-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                          <circle cx="12" cy="12" r="10"/>
                          <polyline points="12,6 12,12 16,14"/>
                        </svg>
                        Added: <?php echo date('M j, Y', strtotime($favorite['favorited_at'])); ?>
                      </div>
                      
                      <div class="modern-stock-indicator <?php echo ($favorite['quantity'] <= 0) ? 'out-of-stock' : (($favorite['quantity'] < 10) ? 'low-stock' : ''); ?>">
                        <?php if ($favorite['quantity'] > 0): ?>
                          <?php echo $favorite['quantity']; ?> units available
                        <?php else: ?>
                          Out of Stock
                        <?php endif; ?>
                      </div>
                    </div>
                  </div>
                  
                  <!-- Action Section -->
                  <div class="modern-action-section">
                    <?php if ($favorite['quantity'] > 0 && $favorite['user_id'] != $user_id): ?>
                      <!-- Quantity Selection -->
                      <div class="modern-quantity-section">
                        <label class="modern-quantity-label">Quantity</label>
                        <div class="modern-quantity-controls">
                          <button type="button" class="modern-quantity-btn" onclick="favoritesDecreaseQuantity(this)">−</button>
                          <input type="number" class="modern-quantity-input" min="1" max="<?php echo $favorite['quantity']; ?>" value="1" data-product-id="<?php echo $favorite['id']; ?>">
                          <button type="button" class="modern-quantity-btn" onclick="favoritesIncreaseQuantity(this)">+</button>
                        </div>
                      </div>
                      
                      <!-- Primary Action -->
                      <form method="POST" action="" style="margin: 0;">
                        <input type="hidden" name="action" value="add_to_cart">
                        <input type="hidden" name="product_id" value="<?php echo $favorite['id']; ?>">
                        <input type="hidden" name="quantity" value="1" class="hidden-quantity-input">
                        
                        <button type="submit" class="modern-primary-action">
                          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M3 3h2l.4 2M7 13h10l4-8H5.4m0 0L7 13m0 0l-2.35 2.65M7 13h5.01M17 21a2 2 0 1 0 0-4 2 2 0 0 0 0 4zM9 21a2 2 0 1 0 0-4 2 2 0 0 0 0 4z"/>
                          </svg>
                          Add to Cart
                        </button>
                      </form>
                    <?php elseif ($favorite['user_id'] == $user_id): ?>
                      <div class="modern-unavailable-section">
                        <div class="modern-unavailable-message">
                          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                            <circle cx="12" cy="7" r="4"/>
                          </svg>
                          This is your product
                        </div>
                        <a href="user-dashboard.php" class="modern-manage-btn">Manage Product</a>
                      </div>
                    <?php else: ?>
                      <div class="modern-unavailable-section">
                        <div class="modern-unavailable-message">
                          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="10"/>
                            <line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/>
                          </svg>
                          Currently unavailable
                        </div>
                      </div>
                    <?php endif; ?>
                    
                    <!-- Secondary Actions -->
                    <div class="modern-secondary-actions">
                      <form method="POST" action="" style="margin: 0;">
                        <input type="hidden" name="action" value="remove_favorite">
                        <input type="hidden" name="product_id" value="<?php echo $favorite['id']; ?>">
                        <button type="submit" class="modern-secondary-btn danger" onclick="return confirm('Remove from favorites?')">
                          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M3 6h18M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2m3 0v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6h14zM10 11v6M14 11v6"/>
                          </svg>
                          Remove
                        </button>
                      </form>
                      
                      <a href="seller-detail.php?seller_id=<?php echo $favorite['user_id']; ?>" class="modern-secondary-btn">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                          <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                          <circle cx="12" cy="7" r="4"/>
                        </svg>
                        View Seller
                      </a>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>

            <?php endif; ?>

            <!-- Recommendations Section -->
            <section class="produce-listing-section">
              <h3>You Might Also Like</h3>
              <div style="background: #f8f9fa; padding: 20px; border-radius: 10px; text-align: center;">
                <div style="margin: 20px;">
                  <p>Discover more products similar to your favorites</p>
                </div>
                <a href="home.php?recommended=true">
                  <button class="btn-primary" style="padding: 10px 20px;">Browse Recommendations</button>
                </a>
              </div>
            </section>

          </div> <!-- End favorites-content -->
        </div> <!-- End favorites-main-container -->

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

      // Enhanced quantity input validation for favorites page
      document.querySelectorAll('.quantity-input').forEach(function(input) {
        input.addEventListener('input', function() {
          var min = parseInt(this.getAttribute('min')) || 1;
          var max = parseInt(this.getAttribute('max')) || 999;
          var value = parseInt(this.value);

          if (isNaN(value) || value < min) {
            this.value = min;
          } else if (value > max) {
            this.value = max;
          }

          // Update quantity display for disabled states
          if (typeof updateQuantityButtonStates === 'function') {
            updateQuantityButtonStates(this);
          }
        });

        input.addEventListener('change', function() {
          var min = parseInt(this.getAttribute('min')) || 1;
          var max = parseInt(this.getAttribute('max')) || 999;
          var value = parseInt(this.value);

          if (isNaN(value) || value < min) {
            this.value = min;
          } else if (value > max) {
            this.value = max;
            alert('Maximum available quantity is ' + max);
          }

          // Update button states
          if (typeof updateQuantityButtonStates === 'function') {
            updateQuantityButtonStates(this);
          }
        });

        // Initialize button states
        if (typeof updateQuantityButtonStates === 'function') {
          updateQuantityButtonStates(input);
        }
      });

      // Enhanced add to cart form handling
      document.querySelectorAll('.add-to-cart-form').forEach(function(form) {
        form.addEventListener('submit', function(e) {
          var quantityInput = form.querySelector('.quantity-input');
          var quantity = parseInt(quantityInput.value);
          var max = parseInt(quantityInput.getAttribute('max'));

          if (quantity > max) {
            e.preventDefault();
            alert('Requested quantity exceeds available stock (' + max + ' units available)');
            quantityInput.value = max;
            return false;
          }

          // Add loading state to button
          var button = form.querySelector('.add-to-cart-btn');
          button.disabled = true;
          button.innerHTML = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"></circle><path d="M12 1v6m0 6v6m11-7h-6m-6 0H1"></path></svg> Adding...';
        });
      });

      // Enhanced remove from favorites handling
      document.querySelectorAll('.remove-favorite-btn').forEach(function(button) {
        button.addEventListener('click', function(e) {
          var productCard = this.closest('.product-card-enhanced');
          var productName = productCard ? productCard.querySelector('.product-title-enhanced').textContent : 'this product';
          
          if (!confirm('Are you sure you want to remove "' + productName + '" from your favorites?')) {
            e.preventDefault();
            return false;
          }

          // Add loading state
          this.disabled = true;
          this.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"></circle></svg> Removing...';
        });
      });

      // Search form enhancement
      var searchForm = document.querySelector('.search-bar');
      if (searchForm) {
        searchForm.addEventListener('submit', function(e) {
          var searchInput = document.querySelector('input[name="search"]');
          
          if (!searchInput.value.trim()) {
            e.preventDefault();
            alert('Please enter a search term');
            return false;
          }
        });
      }

      // Confirm bulk actions
      document.querySelectorAll('form').forEach(function(form) {
        var action = form.querySelector('input[name="action"]');
        if (action && action.value === 'add_all_favorites') {
          form.addEventListener('submit', function(e) {
            if (!confirm('Add all available favorite products to your cart?')) {
              e.preventDefault();
            }
          });
        }
        if (action && action.value === 'clear_all_favorites') {
          form.addEventListener('submit', function(e) {
            if (!confirm('Are you sure you want to remove all favorites? This action cannot be undone.')) {
              e.preventDefault();
            }
          });
        }
      });

      // Add smooth animations for modern card interactions
      document.querySelectorAll('.modern-favorites-card').forEach(function(card) {
        card.addEventListener('mouseenter', function() {
          this.style.transform = 'translateY(-8px)';
          this.style.boxShadow = '0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04)';
          this.style.transition = 'all 0.3s cubic-bezier(0.4, 0, 0.2, 1)';
        });

        card.addEventListener('mouseleave', function() {
          this.style.transform = 'translateY(0)';
          this.style.boxShadow = '0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06)';
        });
      });

      // Simple quantity control functions for favorites page
      function favoritesIncreaseQuantity(button) {
        const controls = button.parentElement;
        const input = controls.querySelector('.modern-quantity-input');
        if (!input) return;
        
        const max = parseInt(input.getAttribute('max'));
        const current = parseInt(input.value);
        
        if (current < max) {
          input.value = current + 1;
          favoritesUpdateHiddenQuantity(input);
        }
      }

      function favoritesDecreaseQuantity(button) {
        const controls = button.parentElement;
        const input = controls.querySelector('.modern-quantity-input');
        if (!input) return;
        
        const min = parseInt(input.getAttribute('min'));
        const current = parseInt(input.value);
        
        if (current > min) {
          input.value = current - 1;
          favoritesUpdateHiddenQuantity(input);
        }
      }

      function favoritesUpdateHiddenQuantity(input) {
        const card = input.closest('.modern-favorites-card');
        const hiddenInput = card.querySelector('.hidden-quantity-input');
        if (hiddenInput) {
          hiddenInput.value = input.value;
        }
      }

      // Initialize quantity inputs
      document.querySelectorAll('.modern-quantity-input').forEach(function(input) {
        input.addEventListener('input', function() {
          favoritesUpdateHiddenQuantity(this);
        });
      });

      console.log('Modern Favorites page enhanced with functional quantity controls and improved UX');
    </script>
  </body>
</html>

