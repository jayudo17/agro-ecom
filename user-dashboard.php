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
require_once 'config_files/payment_helper.php';

// Get the logged-in user's ID and info
$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_full_name'];
$user_email = $_SESSION['user_email'];
$user_first_name = $_SESSION['user_first_name'];
$user_last_name = $_SESSION['user_last_name'];

$success_message = '';
$error_message = '';

// Create connection
$conn = createConnection();

// Check if user has payment methods - required for selling
$has_payment_methods = userHasPaymentMethods($user_id);

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add_product':
                // Check if user has payment methods before allowing product creation
                if (!$has_payment_methods) {
                    $error_message = "You must add payment methods before you can sell products. Please go to Settings > Payment Methods to add your payment details.";
                    break;
                }
                
                $name = trim($_POST['product_name']);
                $description = trim($_POST['description']);
                $price = floatval($_POST['price']);
                $quantity = intval($_POST['quantity']);
                $category = trim($_POST['category']);
                
                // Validate basic form data
                if (empty($name) || $price <= 0 || $quantity < 0) {
                    $error_message = "Please fill all required fields correctly.";
                    break;
                }
                
                // Handle image uploads
                $uploaded_images = [];
                $upload_errors = [];
                
                if (!isset($_FILES['product_images']) || empty($_FILES['product_images']['name'][0])) {
                    $error_message = "Please upload at least 3 product images.";
                    break;
                }
                
                $files = $_FILES['product_images'];
                $file_count = count(array_filter($files['name']));
                
                // Validate file count
                if ($file_count < 3) {
                    $error_message = "Please upload at least 3 images.";
                    break;
                } elseif ($file_count > 5) {
                    $error_message = "Maximum 5 images allowed.";
                    break;
                }
                
                // Process each uploaded file
                for ($i = 0; $i < $file_count; $i++) {
                    if ($files['error'][$i] === UPLOAD_ERR_OK) {
                        $file_tmp = $files['tmp_name'][$i];
                        $file_name = $files['name'][$i];
                        $file_size = $files['size'][$i];
                        $file_type = strtolower($files['type'][$i]);
                        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                        
                        // Validate file extension
                        $allowed_extensions = ['jpg', 'jpeg', 'png', 'webp'];
                        if (!in_array($file_ext, $allowed_extensions)) {
                            $upload_errors[] = "File " . ($i + 1) . ": Invalid file type. Only JPG, JPEG, PNG, and WEBP are allowed.";
                            continue;
                        }
                        
                        // Validate MIME type
                        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
                        if (!in_array($file_type, $allowed_types)) {
                            $upload_errors[] = "File " . ($i + 1) . ": Invalid MIME type.";
                            continue;
                        }
                        
                        // Validate file size (5MB max)
                        $max_size = 5 * 1024 * 1024;
                        if ($file_size > $max_size) {
                            $upload_errors[] = "File " . ($i + 1) . ": File size too large. Maximum 5MB allowed.";
                            continue;
                        }
                        
                        // Validate that file is actually an image
                        $image_info = getimagesize($file_tmp);
                        if ($image_info === false) {
                            $upload_errors[] = "File " . ($i + 1) . ": Invalid image file.";
                            continue;
                        }
                        
                        // Generate unique filename
                        $unique_name = 'product_' . $user_id . '_' . uniqid() . '_' . time() . '.' . $file_ext;
                        $upload_path = 'uploads/products/' . $unique_name;
                        
                        // Create upload directory if it doesn't exist
                        $upload_dir = 'uploads/products/';
                        if (!file_exists($upload_dir)) {
                            mkdir($upload_dir, 0755, true);
                        }
                        
                        // Move uploaded file
                        if (move_uploaded_file($file_tmp, $upload_path)) {
                            $uploaded_images[] = $upload_path;
                        } else {
                            $upload_errors[] = "File " . ($i + 1) . ": Failed to upload file.";
                        }
                    } else {
                        $upload_errors[] = "File " . ($i + 1) . ": Upload error code " . $files['error'][$i];
                    }
                }
                
                // Check if we have upload errors
                if (!empty($upload_errors)) {
                    // Clean up any uploaded files
                    foreach ($uploaded_images as $uploaded_file) {
                        if (file_exists($uploaded_file)) {
                            unlink($uploaded_file);
                        }
                    }
                    $error_message = "Image upload errors: " . implode(", ", $upload_errors);
                    break;
                }
                
                // Check if we have enough valid images
                if (count($uploaded_images) < 3) {
                    // Clean up uploaded files
                    foreach ($uploaded_images as $uploaded_file) {
                        if (file_exists($uploaded_file)) {
                            unlink($uploaded_file);
                        }
                    }
                    $error_message = "Please upload at least 3 valid images.";
                    break;
                }
                
                // Store images as JSON
                $images_json = json_encode($uploaded_images);
                
                // Insert into database with pending approval status
                $stmt = mysqli_prepare($conn, "INSERT INTO products (user_id, name, description, price, quantity, category, image, approval_status) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')");
                mysqli_stmt_bind_param($stmt, "issdiss", $user_id, $name, $description, $price, $quantity, $category, $images_json);
                
                if (mysqli_stmt_execute($stmt)) {
                    $success_message = "Product submitted successfully! It will be reviewed by our admin team before going live.";
                } else {
                    // Clean up uploaded files on database error
                    foreach ($uploaded_images as $uploaded_file) {
                        if (file_exists($uploaded_file)) {
                            unlink($uploaded_file);
                        }
                    }
                    $error_message = "Error adding product: " . mysqli_error($conn);
                }
                mysqli_stmt_close($stmt);
                break;
                
            case 'update_product':
                $product_id = intval($_POST['product_id']);
                $name = trim($_POST['product_name']);
                $description = trim($_POST['description']);
                $price = floatval($_POST['price']);
                $quantity = intval($_POST['quantity']);
                
                if (!empty($name) && $price > 0 && $quantity >= 0) {
                    $stmt = mysqli_prepare($conn, "UPDATE products SET name = ?, description = ?, price = ?, quantity = ? WHERE id = ? AND user_id = ?");
                    mysqli_stmt_bind_param($stmt, "ssdiii", $name, $description, $price, $quantity, $product_id, $user_id);
                    
                    if (mysqli_stmt_execute($stmt)) {
                        $success_message = "Product updated successfully!";
                    } else {
                        $error_message = "Error updating product: " . mysqli_error($conn);
                    }
                    mysqli_stmt_close($stmt);
                } else {
                    $error_message = "Please fill all required fields correctly.";
                }
                break;
                
            case 'delete_product':
                $product_id = intval($_POST['product_id']);
                
                $stmt = mysqli_prepare($conn, "DELETE FROM products WHERE id = ? AND user_id = ?");
                mysqli_stmt_bind_param($stmt, "ii", $product_id, $user_id);
                
                if (mysqli_stmt_execute($stmt)) {
                    $success_message = "Product deleted successfully!";
                } else {
                    $error_message = "Error deleting product: " . mysqli_error($conn);
                }
                mysqli_stmt_close($stmt);
                break;
        }
    }
}

// Fetch user's products with approval status
$products_query = "SELECT *, approval_status, admin_notes FROM products WHERE user_id = ? ORDER BY created_at DESC";
$stmt = mysqli_prepare($conn, $products_query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$products_result = mysqli_stmt_get_result($stmt);
$user_products = mysqli_fetch_all($products_result, MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

// Get user statistics
$stats_query = "SELECT 
    (SELECT COUNT(*) FROM products WHERE user_id = ?) as total_products,
    (SELECT COUNT(*) FROM orders WHERE seller_id = ?) as total_sales,
    (SELECT COUNT(*) FROM orders WHERE buyer_id = ?) as total_purchases,
    (SELECT COALESCE(SUM(total_price), 0) FROM orders WHERE seller_id = ? AND status != 'cancelled') as total_earnings";
$stmt = mysqli_prepare($conn, $stats_query);
mysqli_stmt_bind_param($stmt, "iiii", $user_id, $user_id, $user_id, $user_id);
mysqli_stmt_execute($stmt);
$stats_result = mysqli_stmt_get_result($stmt);
$user_stats = mysqli_fetch_assoc($stats_result);
mysqli_stmt_close($stmt);

// Fetch recent orders (as seller)
$orders_query = "SELECT o.*, oi.quantity, oi.unit_price, p.name as product_name, u.first_name, u.last_name 
                FROM orders o 
                JOIN order_items oi ON o.id = oi.order_id
                JOIN products p ON oi.product_id = p.id 
                JOIN users u ON o.buyer_id = u.id 
                WHERE o.seller_id = ? 
                ORDER BY o.created_at DESC LIMIT 5";
$stmt = mysqli_prepare($conn, $orders_query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$orders_result = mysqli_stmt_get_result($stmt);
$recent_orders = mysqli_fetch_all($orders_result, MYSQLI_ASSOC);
mysqli_stmt_close($stmt);


closeConnection($conn);
?>

<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>User Dashboard - Farm2Door</title>
    <link rel="stylesheet" href="assets/fonts/inter.css">
    <link rel="stylesheet" href="styles/styles.css?v=<?php echo time(); ?>"/>
    <link rel="stylesheet" href="styles/product-grids.css?v=<?php echo time(); ?>"/>
    <script src="scripts/script.js" defer></script>
    <script src="scripts/product-grid.js" defer></script>
    <style>
      /* ===== MODERN DASHBOARD STYLES ===== */
      .message {
        padding: var(--space-4);
        margin: var(--space-4) 0;
        border-radius: var(--radius-lg);
        text-align: center;
        font-weight: var(--font-weight-medium);
        border: none;
      }
      .success { 
        background: rgba(34, 197, 94, 0.1); 
        color: var(--color-success-700);
        border: 1px solid rgba(34, 197, 94, 0.2);
      }
      .error { 
        background: rgba(239, 68, 68, 0.1); 
        color: var(--color-error-700);
        border: 1px solid rgba(239, 68, 68, 0.2);
      }

      /* ===== MODERN DASHBOARD LAYOUT ===== */
      .dashboard-main-container {
        display: grid;
        grid-template-columns: 320px 1fr;
        gap: var(--space-8);
        margin-top: var(--space-6);
        max-width: 1400px;
        margin-left: auto;
        margin-right: auto;
        padding: 0 var(--space-4);
      }

      @media (max-width: 1024px) {
        .dashboard-main-container {
          grid-template-columns: 1fr;
          gap: var(--space-6);
        }
      }

      /* ===== MODERN SIDEBAR ===== */
      .dashboard-sidebar {
        background: var(--bg-primary);
        border: 1px solid var(--border-secondary);
        border-radius: var(--radius-xl);
        padding: var(--space-6);
        height: fit-content;
        position: sticky;
        top: var(--space-4);
      }

      .sidebar-section {
        margin-bottom: var(--space-6);
      }

      .sidebar-section:last-child {
        margin-bottom: 0;
      }

      .sidebar-section h3 {
        font-size: var(--font-size-lg);
        font-weight: var(--font-weight-semibold);
        color: var(--text-primary);
        margin: 0 0 var(--space-4) 0;
        display: flex;
        align-items: center;
        gap: var(--space-2);
      }

      .sidebar-section h3::before {
        font-size: 20px;
      }

      .sidebar-section h3.personal::before { content: '👤'; }
      .sidebar-section h3.products::before { content: '📦'; }
      .sidebar-section h3.stats::before { content: '📊'; }

      /* ===== MODERN STATS CARDS ===== */
      .dashboard-stats {
        display: flex;
        flex-direction: column;
        gap: var(--space-3);
      }

      .stat-card {
        background: linear-gradient(135deg, var(--brand-primary), var(--brand-primary-hover));
        color: white;
        padding: var(--space-4);
        border-radius: var(--radius-lg);
        display: flex;
        align-items: center;
        justify-content: space-between;
        transition: transform 0.2s ease;
      }

      .stat-card:hover {
        transform: translateY(-2px);
      }

      .stat-content {
        display: flex;
        flex-direction: column;
      }

      .stat-label {
        font-size: var(--font-size-sm);
        opacity: 0.9;
        margin-bottom: var(--space-1);
      }

      .stat-value {
        font-size: var(--font-size-xl);
        font-weight: var(--font-weight-bold);
      }

      .stat-icon {
        font-size: 24px;
        opacity: 0.8;
      }

      /* ===== MODERN ACTION BUTTONS ===== */
      .sidebar-actions {
        display: flex;
        flex-direction: column;
        gap: var(--space-3);
      }

      .sidebar-action-btn {
        padding: var(--space-3) var(--space-4);
        border: none;
        border-radius: var(--radius-lg);
        font-weight: var(--font-weight-semibold);
        cursor: pointer;
        transition: all 0.2s ease;
        text-decoration: none;
        text-align: center;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: var(--space-2);
      }

      .sidebar-action-btn.primary {
        background: var(--brand-primary);
        color: white;
      }

      .sidebar-action-btn.primary:hover {
        background: var(--brand-primary-hover);
        transform: translateY(-1px);
      }

      .sidebar-action-btn.secondary {
        background: var(--bg-secondary);
        color: var(--text-primary);
        border: 1px solid var(--border-secondary);
      }

      .sidebar-action-btn.secondary:hover {
        background: var(--bg-tertiary);
        border-color: var(--brand-primary);
      }

      /* ===== MAIN CONTENT AREA ===== */
      .dashboard-content {
        min-height: 80vh;
      }

      /* ===== MAIN SECTION SPACING ===== */
      .main-section {
        padding-bottom: var(--space-12);
      }

      .content-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: var(--space-6);
        padding-bottom: var(--space-4);
        border-bottom: 1px solid var(--border-secondary);
      }

      .content-title {
        font-size: var(--font-size-2xl);
        font-weight: var(--font-weight-bold);
        color: var(--text-primary);
        margin: 0;
      }

      .content-subtitle {
        font-size: var(--font-size-sm);
        color: var(--text-secondary);
        margin-top: var(--space-1);
      }

      .content-actions {
        display: flex;
        gap: var(--space-3);
      }

      /* ===== MODERN PRODUCT GRID FOR DASHBOARD ===== */
      .dashboard-product-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
        gap: var(--space-6);
        margin-bottom: var(--space-8);
      }

      @media (max-width: 768px) {
        .dashboard-product-grid {
          grid-template-columns: 1fr;
          gap: var(--space-4);
        }
        
        .dashboard-main-container {
          padding: 0 var(--space-2);
        }
        
        .dashboard-sidebar {
          position: static;
          margin-bottom: var(--space-6);
        }
        
        .content-header {
          flex-direction: column;
          align-items: flex-start;
          gap: var(--space-4);
        }
        
        .content-actions {
          width: 100%;
        }
        
        .sidebar-action-btn {
          width: 100%;
        }
        
        .dashboard-form-row {
          grid-template-columns: 1fr !important;
          gap: var(--space-3);
          width: 100% !important;
          max-width: 100% !important;
        }
        
        .dashboard-input {
          width: 100% !important;
          max-width: 100% !important;
          min-width: 0 !important;
        }
        
        .dashboard-product-form {
          padding: var(--space-4) !important;
        }
        
        .dashboard-product-card {
          margin: 0 !important;
          width: 100% !important;
          max-width: 100% !important;
        }
        
        .modal-form-row {
          grid-template-columns: 1fr;
          gap: var(--space-3);
        }
        
        .modal-content {
          margin: 5% auto;
          width: 95%;
          padding: var(--space-6);
        }
        
        .order-card-content {
          flex-direction: column;
          align-items: flex-start;
          gap: var(--space-3);
        }
        
        .order-meta {
          align-items: flex-start;
          width: 100%;
        }

        /* Mobile carousel adjustments */
        .product-image-container {
          height: 200px; /* Smaller height on mobile */
        }
        
        .image-nav-btn {
          width: 24px;
          height: 24px;
          font-size: 14px;
        }
        
        .indicator {
          width: 6px;
          height: 6px;
        }
      }

      /* ===== DASHBOARD PRODUCT CARD STYLING ===== */
      .dashboard-product-card {
        background: var(--bg-primary);
        border: 1px solid var(--border-secondary);
        border-radius: var(--radius-xl);
        overflow: hidden;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        box-shadow: var(--shadow-sm);
        position: relative;
        display: flex;
        flex-direction: column;
        height: 100%;
        width: 100%;
        max-width: 100%;
        box-sizing: border-box;
        contain: layout; /* Contains layout to prevent overflow */
      }

      .dashboard-product-card:hover {
        transform: translateY(-4px);
        box-shadow: var(--shadow-xl);
        border-color: var(--brand-primary);
      }

      .dashboard-product-form {
        padding: var(--space-6);
        flex: 1;
        display: flex;
        flex-direction: column;
        gap: var(--space-4);
        width: 100%;
        max-width: 100%;
        box-sizing: border-box;
        overflow: hidden;
      }

      .dashboard-form-group {
        display: flex;
        flex-direction: column;
        gap: var(--space-2);
        min-width: 0; /* Allow shrinking */
      }

      .dashboard-form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: var(--space-4);
        width: 100%;
        overflow: hidden; /* Prevent overflow */
      }

      .dashboard-label {
        font-size: var(--font-size-sm);
        font-weight: var(--font-weight-semibold);
        color: var(--text-primary);
      }

      .dashboard-input {
        width: 100%;
        max-width: 100%;
        box-sizing: border-box;
        padding: var(--space-3);
        border: 1px solid var(--border-secondary);
        border-radius: var(--radius-lg);
        font-size: var(--font-size-sm);
        transition: border-color 0.2s ease;
      }

      .dashboard-input:focus {
        outline: none;
        border-color: var(--brand-primary);
        box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.1);
      }

      .dashboard-textarea {
        width: 100%;
        max-width: 100%;
        box-sizing: border-box;
        padding: var(--space-3);
        border: 1px solid var(--border-secondary);
        border-radius: var(--radius-lg);
        font-size: var(--font-size-sm);
        resize: vertical;
        min-height: 80px;
        font-family: inherit;
      }

      .dashboard-textarea:focus {
        outline: none;
        border-color: var(--brand-primary);
        box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.1);
      }

      /* Universal rule to prevent input overflow in dashboard cards */
      .dashboard-product-card input,
      .dashboard-product-card textarea,
      .dashboard-product-card select {
        width: 100% !important;
        max-width: 100% !important;
        min-width: 0 !important;
        box-sizing: border-box !important;
      }

      .dashboard-form-actions {
        display: flex;
        gap: var(--space-3);
        margin-top: auto;
        padding-top: var(--space-4);
        border-top: 1px solid var(--border-tertiary);
      }

      .dashboard-save-btn {
        flex: 1;
        padding: var(--space-3) var(--space-4);
        background: var(--brand-primary);
        color: white;
        border: none;
        border-radius: var(--radius-lg);
        font-weight: var(--font-weight-semibold);
        cursor: pointer;
        transition: all 0.2s ease;
      }

      .dashboard-save-btn:hover {
        background: var(--brand-primary-hover);
        transform: translateY(-1px);
      }

      .dashboard-delete-form {
        padding: 0 var(--space-6) var(--space-4) var(--space-6);
      }

      .dashboard-delete-btn {
        width: 100%;
        padding: var(--space-3);
        background: rgba(239, 68, 68, 0.1);
        color: var(--color-error-600);
        border: 1px solid rgba(239, 68, 68, 0.2);
        border-radius: var(--radius-lg);
        font-weight: var(--font-weight-semibold);
        cursor: pointer;
        transition: all 0.2s ease;
      }

      .dashboard-delete-btn:hover {
        background: var(--color-error-600);
        color: white;
      }

      /* ===== RECENT ORDERS SECTION ===== */
      .recent-orders-section {
        margin-top: var(--space-8);
      }

      .recent-orders-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: var(--space-6);
      }

      .recent-orders-grid {
        background: var(--bg-secondary);
        border-radius: var(--radius-xl);
        padding: var(--space-6);
        border: 1px solid var(--border-secondary);
      }

      .order-card {
        background: var(--bg-primary);
        padding: var(--space-5);
        margin-bottom: var(--space-4);
        border-radius: var(--radius-lg);
        border: 1px solid var(--border-secondary);
        transition: all 0.2s ease;
      }

      .order-card:last-child {
        margin-bottom: 0;
      }

      .order-card:hover {
        border-color: var(--brand-primary);
        transform: translateY(-1px);
      }

      .order-card-content {
        display: flex;
        justify-content: space-between;
        align-items: center;
      }

      .order-info {
        flex: 1;
      }

      .order-product-name {
        font-size: var(--font-size-lg);
        font-weight: var(--font-weight-semibold);
        color: var(--text-primary);
        margin-bottom: var(--space-2);
      }

      .order-details {
        display: flex;
        flex-direction: column;
        gap: var(--space-1);
      }

      .order-detail-item {
        font-size: var(--font-size-sm);
        color: var(--text-secondary);
      }

      .order-meta {
        text-align: right;
        display: flex;
        flex-direction: column;
        align-items: flex-end;
        gap: var(--space-2);
      }

      .order-status {
        padding: var(--space-2) var(--space-3);
        border-radius: var(--radius-full);
        font-size: var(--font-size-xs);
        font-weight: var(--font-weight-semibold);
        text-transform: uppercase;
        letter-spacing: 0.5px;
      }

      .order-status.pending {
        background: rgba(245, 158, 11, 0.1);
        color: var(--color-warning-600);
      }

      .order-status.completed {
        background: rgba(34, 197, 94, 0.1);
        color: var(--color-success-600);
      }

      .order-date {
        font-size: var(--font-size-xs);
        color: var(--text-tertiary);
      }

      /* ===== FIX FOR IMAGE CAROUSEL FLICKERING ===== */
      .product-image-container {
        position: relative;
        width: 100%;
        height: 250px; /* Fixed height to prevent layout shifts */
        overflow: hidden;
        border-radius: var(--radius-lg) var(--radius-lg) 0 0;
        background: var(--bg-tertiary);
      }

      .product-image-carousel {
        position: relative;
        width: 100%;
        height: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
      }

      .product-image-enhanced {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        object-fit: cover; /* Ensures consistent sizing */
        object-position: center;
        transition: opacity 0.3s ease-in-out; /* Smooth transition */
        border-radius: 0;
      }

      .product-image-enhanced.active {
        opacity: 1;
        z-index: 2;
      }

      .product-image-enhanced.hidden {
        opacity: 0;
        z-index: 1;
      }

      /* Enhanced navigation positioning */
      .image-nav-container {
        position: absolute;
        bottom: 12px;
        left: 50%;
        transform: translateX(-50%);
        display: flex;
        align-items: center;
        gap: var(--space-2);
        background: rgba(0, 0, 0, 0.7);
        padding: var(--space-2) var(--space-3);
        border-radius: var(--radius-full);
        z-index: 10;
      }

      .image-nav-btn {
        background: rgba(255, 255, 255, 0.9);
        border: none;
        width: 28px;
        height: 28px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        font-size: 16px;
        font-weight: bold;
        transition: all 0.2s ease;
        color: var(--text-primary);
      }

      .image-nav-btn:hover {
        background: white;
        transform: scale(1.1);
      }

      .image-indicators {
        display: flex;
        gap: var(--space-1);
      }

      .indicator {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.5);
        cursor: pointer;
        transition: all 0.2s ease;
      }

      .indicator.active {
        background: white;
        transform: scale(1.2);
      }

      /* Prevent carousel from affecting card layout */
      .dashboard-product-card {
        height: auto;
        min-height: 500px; /* Consistent minimum height */
      }

      /* ===== EMPTY STATE ===== */
      .empty-state {
        text-align: center;
        padding: var(--space-12);
      }

      .empty-state-icon {
        font-size: 48px;
        margin-bottom: var(--space-4);
        opacity: 0.5;
      }

      .empty-state-title {
        font-size: var(--font-size-lg);
        font-weight: var(--font-weight-semibold);
        color: var(--text-primary);
        margin-bottom: var(--space-2);
      }

      .empty-state-description {
        font-size: var(--font-size-sm);
        color: var(--text-secondary);
        margin-bottom: var(--space-6);
      }

      /* ===== MODAL STYLES ===== */
      .modal {
        display: none;
        position: fixed;
        z-index: 1000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0,0,0,0.5);
        backdrop-filter: blur(4px);
      }

      .modal-content {
        background-color: var(--bg-primary);
        margin: 2% auto;
        padding: var(--space-8);
        border: none;
        border-radius: var(--radius-xl);
        width: 90%;
        max-width: 600px;
        box-shadow: var(--shadow-2xl);
      }

      .close {
        color: var(--text-secondary);
        float: right;
        font-size: 28px;
        font-weight: bold;
        cursor: pointer;
        transition: color 0.2s ease;
      }

      .close:hover { 
        color: var(--text-primary); 
      }

      .modal h2 {
        margin-top: 0;
        margin-bottom: var(--space-6);
        color: var(--text-primary);
      }

      /* Modal form styles */
      .modal-form-group {
        margin-bottom: var(--space-4);
      }

      .modal-form-group label {
        display: block;
        font-size: var(--font-size-sm);
        font-weight: var(--font-weight-semibold);
        color: var(--text-primary);
        margin-bottom: var(--space-2);
      }

      .modal-form-group input,
      .modal-form-group select,
      .modal-form-group textarea {
        width: 100%;
        padding: var(--space-3);
        border: 1px solid var(--border-secondary);
        border-radius: var(--radius-lg);
        font-size: var(--font-size-sm);
        transition: border-color 0.2s ease;
      }

      .modal-form-group input:focus,
      .modal-form-group select:focus,
      .modal-form-group textarea:focus {
        outline: none;
        border-color: var(--brand-primary);
        box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.1);
      }

      .modal-form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: var(--space-4);
      }

      .modal-form-actions {
        display: flex;
        justify-content: flex-end;
        gap: var(--space-3);
        margin-top: var(--space-6);
      }

      .modal-btn {
        padding: var(--space-3) var(--space-6);
        border: none;
        border-radius: var(--radius-lg);
        font-weight: var(--font-weight-semibold);
        cursor: pointer;
        transition: all 0.2s ease;
      }

      .modal-btn.cancel {
        background: var(--bg-secondary);
        color: var(--text-primary);
        border: 1px solid var(--border-secondary);
      }

      .modal-btn.cancel:hover {
        background: var(--bg-tertiary);
      }

      .modal-btn.submit {
        background: var(--brand-primary);
        color: white;
      }

      .modal-btn.submit:hover {
        background: var(--brand-primary-hover);
      }

      /* ===== IMAGE UPLOAD STYLES ===== */
      .image-upload-container {
        margin-top: var(--space-2);
      }

      .image-drop-zone {
        border: 2px dashed var(--border-secondary);
        border-radius: var(--radius-lg);
        padding: var(--space-6);
        text-align: center;
        cursor: pointer;
        transition: all 0.3s ease;
        background: var(--bg-secondary);
        position: relative;
      }

      .image-drop-zone:hover {
        border-color: var(--brand-primary);
        background: rgba(59, 130, 246, 0.05);
      }

      .image-drop-zone.drag-over {
        border-color: var(--brand-primary);
        background: rgba(59, 130, 246, 0.1);
        transform: scale(1.02);
      }

      .drop-zone-content {
        pointer-events: none;
      }

      .upload-icon {
        font-size: 3rem;
        margin-bottom: var(--space-2);
        opacity: 0.7;
      }

      .drop-zone-text {
        font-size: var(--font-size-base);
        color: var(--text-primary);
        margin: 0 0 var(--space-1) 0;
      }

      .browse-link {
        color: var(--brand-primary);
        font-weight: var(--font-weight-semibold);
        text-decoration: underline;
      }

      .drop-zone-subtext {
        font-size: var(--font-size-sm);
        color: var(--text-secondary);
        margin: 0;
      }

      .image-preview-container {
        margin-top: var(--space-4);
      }

      .image-preview-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
        gap: var(--space-3);
        margin-bottom: var(--space-3);
      }

      .image-preview-item {
        position: relative;
        aspect-ratio: 1;
        border-radius: var(--radius-md);
        overflow: hidden;
        border: 2px solid var(--border-secondary);
        background: var(--bg-tertiary);
      }

      .image-preview-item img {
        width: 100%;
        height: 100%;
        object-fit: cover;
      }

      .image-remove-btn {
        position: absolute;
        top: var(--space-1);
        right: var(--space-1);
        width: 24px;
        height: 24px;
        border-radius: 50%;
        background: var(--color-error-600);
        color: white;
        border: none;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
        transition: all 0.2s ease;
      }

      .image-remove-btn:hover {
        background: var(--color-error-700);
        transform: scale(1.1);
      }

      .upload-status {
        padding: var(--space-2) var(--space-3);
        border-radius: var(--radius-md);
        font-size: var(--font-size-sm);
        font-weight: var(--font-weight-medium);
      }

      .upload-status.success {
        background: var(--color-success-50);
        color: var(--color-success-700);
        border: 1px solid var(--color-success-200);
      }

      .upload-status.error {
        background: var(--color-error-50);
        color: var(--color-error-700);
        border: 1px solid var(--color-error-200);
      }

      .upload-status.warning {
        background: var(--color-warning-50);
        color: var(--color-warning-700);
        border: 1px solid var(--color-warning-200);
      }

      /* Modal compact adjustments */
      .modal-content {
        max-height: 90vh;
        overflow-y: auto;
      }

      .modal-form-group textarea {
        min-height: 80px;
      }

      /* Responsive adjustments */
      @media (max-width: 768px) {
        .image-preview-grid {
          grid-template-columns: repeat(3, 1fr);
        }
        
        .image-drop-zone {
          padding: var(--space-4);
        }
        
        .upload-icon {
          font-size: 2rem;
        }
      }
    </style>
  </head>

  <body>
    <div class="page-wrapper">
      <?php include 'navbar.php'; ?>

      <!-- Main Content -->
      <main class="main-section">

        <!-- Page Title -->
        <section class="section-title">
          <h1 class="title">User Dashboard</h1>
        </section>

        <p style="text-align: center; color: #666; font-size: 16px; margin: 10px; width: 100%; display: block;"> Welcome back, <?php echo htmlspecialchars($user_name); ?>!</p>

        <!-- Display Messages -->
        <?php if (!empty($success_message)): ?>
          <div class="message success"><?php echo htmlspecialchars($success_message); ?></div>
        <?php endif; ?>
        <?php if (!empty($error_message)): ?>
          <div class="message error"><?php echo htmlspecialchars($error_message); ?></div>
        <?php endif; ?>

        <!-- MODERN DASHBOARD MAIN CONTAINER -->
        <section class="dashboard-main-container">

          <!-- MODERN DASHBOARD SIDEBAR -->
          <div class="dashboard-sidebar">
            
            <!-- Personal Settings Section -->
            <div class="sidebar-section">
              <h3 class="personal">Personal Settings</h3>
              <div class="sidebar-actions">
                <a href="settings.php" class="sidebar-action-btn secondary">
                  <span>⚙️</span> Edit Account Details
                </a>
              </div>
            </div>

            <!-- Product Settings Section -->
            <div class="sidebar-section">
              <h3 class="products">Product Settings</h3>
              <div class="sidebar-actions">
                <button class="sidebar-action-btn primary" onclick="openAddProductModal()">
                  <span>➕</span> Add New Product
                </button>
              </div>
            </div>

            <!-- Quick Stats Section -->
            <div class="sidebar-section">
              <h3 class="stats">Quick Stats</h3>
              <div class="dashboard-stats">
                <div class="stat-card">
                  <div class="stat-content">
                    <div class="stat-label">Products Listed</div>
                    <div class="stat-value"><?php echo $user_stats['total_products']; ?></div>
                  </div>
                  <div class="stat-icon">📦</div>
                </div>
                
                <div class="stat-card">
                  <div class="stat-content">
                    <div class="stat-label">Total Sales</div>
                    <div class="stat-value"><?php echo $user_stats['total_sales']; ?></div>
                  </div>
                  <div class="stat-icon">📈</div>
                </div>
                
                <div class="stat-card">
                  <div class="stat-content">
                    <div class="stat-label">Total Purchases</div>
                    <div class="stat-value"><?php echo $user_stats['total_purchases']; ?></div>
                  </div>
                  <div class="stat-icon">🛒</div>
                </div>
                
                <div class="stat-card">
                  <div class="stat-content">
                    <div class="stat-label">Total Earnings</div>
                    <div class="stat-value">₵<?php echo number_format($user_stats['total_earnings'], 2); ?></div>
                  </div>
                  <div class="stat-icon">💰</div>
                </div>
              </div>
            </div>

          </div>

          <!-- MODERN DASHBOARD CONTENT -->
          <div class="dashboard-content">
            
            <!-- Content Header -->
            <div class="content-header">
              <div>
                <h2 class="content-title">My Products</h2>
                <p class="content-subtitle"><?php echo count($user_products); ?> products in your inventory</p>
              </div>
              <div class="content-actions">
                <?php if ($has_payment_methods): ?>
                  <button class="sidebar-action-btn primary" onclick="openAddProductModal()">
                    <span>➕</span> Add Product
                  </button>
                <?php else: ?>
                  <button class="sidebar-action-btn secondary" onclick="openPaymentMethodModal()">
                    <span>⚠️</span> Add Payment Method First
                  </button>
                <?php endif; ?>
              </div>
            </div>

            <!-- Modern Product Grid -->
            <?php if (empty($user_products)): ?>
              <div class="empty-state">
                <div class="empty-state-icon">📦</div>
                <h3 class="empty-state-title">No Products Yet</h3>
                <p class="empty-state-description">Start building your inventory by adding your first product.</p>
                <?php if ($has_payment_methods): ?>
                  <button class="sidebar-action-btn primary" onclick="openAddProductModal()">
                    <span>➕</span> Add Product
                  </button>
                <?php else: ?>
                  <button class="sidebar-action-btn secondary" onclick="openPaymentMethodModal()">
                    <span>⚠️</span> Add Payment Method First
                  </button>
                <?php endif; ?>
              </div>
                  <span>➕</span> Add Your First Product
                </button>
              </div>
            <?php else: ?>
              <div class="dashboard-product-grid">
                <?php foreach ($user_products as $product): ?>
                  <div class="dashboard-product-card">
                    <!-- Product Image -->
                    <div class="product-image-container">
                      <?php
                      // Handle multiple images stored as JSON
                      $product_images = [];
                      if (!empty($product['image'])) {
                          $decoded_images = json_decode($product['image'], true);
                          if (json_last_error() === JSON_ERROR_NONE && is_array($decoded_images)) {
                              $product_images = $decoded_images;
                          } else {
                              // Fallback for single image (backward compatibility)
                              $product_images = [$product['image']];
                          }
                      }
                      
                      if (!empty($product_images)): ?>
                        <div class="product-image-carousel" id="carousel-<?php echo $product['id']; ?>">
                          <?php foreach ($product_images as $index => $image_path): ?>
                            <img src="<?php echo htmlspecialchars($image_path); ?>" 
                                 alt="<?php echo htmlspecialchars($product['name']); ?> - Image <?php echo $index + 1; ?>" 
                                 class="product-image-enhanced <?php echo $index === 0 ? 'active' : 'hidden'; ?>" 
                                 loading="lazy">
                          <?php endforeach; ?>
                          
                          <?php if (count($product_images) > 1): ?>
                            <!-- Image Navigation -->
                            <div class="image-nav-container">
                              <button class="image-nav-btn prev" onclick="previousImage(<?php echo $product['id']; ?>)">‹</button>
                              <div class="image-indicators">
                                <?php for ($i = 0; $i < count($product_images); $i++): ?>
                                  <span class="indicator <?php echo $i === 0 ? 'active' : ''; ?>" 
                                        onclick="showImage(<?php echo $product['id']; ?>, <?php echo $i; ?>)"></span>
                                <?php endfor; ?>
                              </div>
                              <button class="image-nav-btn next" onclick="nextImage(<?php echo $product['id']; ?>)">›</button>
                            </div>
                          <?php endif; ?>
                        </div>
                      <?php else: ?>
                        <img src="<?php echo getProductFirstImage($product['image'], $product['name'], '400x250'); ?>" 
                             alt="<?php echo htmlspecialchars($product['name']); ?>" 
                             class="product-image-enhanced" 
                             loading="lazy">
                      <?php endif; ?>
                      
                      <!-- Product Badge for Stock Status -->
                      <div class="product-badge-container">
                        <div class="product-badge <?php echo $product['quantity'] == 0 ? 'product-badge-low-stock' : ($product['quantity'] < 10 ? 'product-badge-sale' : 'product-badge-new'); ?>">
                          <?php echo $product['quantity'] == 0 ? 'Out of Stock' : ($product['quantity'] < 10 ? 'Low Stock' : $product['quantity'] . ' Available'); ?>
                        </div>
                      </div>
                    </div>

                    <!-- Product Edit Form -->
                    <form method="POST" action="" class="dashboard-product-form">
                      <input type="hidden" name="action" value="update_product">
                      <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">

                      <div class="dashboard-form-group">
                        <label class="dashboard-label">Product Name</label>
                        <input type="text" name="product_name" class="dashboard-input" value="<?php echo htmlspecialchars($product['name']); ?>" required>
                      </div>

                      <div class="dashboard-form-row">
                        <div class="dashboard-form-group">
                          <label class="dashboard-label">Price (₵)</label>
                          <input type="number" name="price" class="dashboard-input" value="<?php echo $product['price']; ?>" step="0.01" min="0" required>
                        </div>
                        
                        <div class="dashboard-form-group">
                          <label class="dashboard-label">Quantity</label>
                          <input type="number" name="quantity" class="dashboard-input" value="<?php echo $product['quantity']; ?>" min="0" required>
                        </div>
                      </div>
                      
                      <div class="dashboard-form-group">
                        <label class="dashboard-label">Description</label>
                        <textarea name="description" class="dashboard-textarea" placeholder="Describe your product..."><?php echo htmlspecialchars($product['description']); ?></textarea>
                      </div>
                      
                      <div class="dashboard-form-actions">
                        <button type="submit" class="dashboard-save-btn">
                          <span>💾</span> Save Changes
                        </button>
                      </div>
                    </form>
                    
                    <!-- Delete Form -->
                    <form method="POST" action="" class="dashboard-delete-form">
                      <input type="hidden" name="action" value="delete_product">
                      <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                      <button type="submit" class="dashboard-delete-btn" onclick="return confirm('Are you sure you want to delete this product?')">
                        <span>🗑️</span> Delete Product
                      </button>
                    </form>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>

            <!-- Recent Orders Section -->
            <div class="recent-orders-section">
              <div class="recent-orders-header">
                <div>
                  <h3 class="content-title">Recent Orders</h3>
                  <p class="content-subtitle"><?php echo count($recent_orders); ?> recent sales</p>
                </div>
                <a href="seller-shop-orders.php" class="sidebar-action-btn secondary">
                  View All Orders
                </a>
              </div>
              
              <div class="recent-orders-grid">
                <?php if (empty($recent_orders)): ?>
                  <div class="empty-state">
                    <div class="empty-state-icon">📋</div>
                    <h3 class="empty-state-title">No Recent Orders</h3>
                    <p class="empty-state-description">Orders from customers will appear here.</p>
                  </div>
                <?php else: ?>
                  <?php foreach ($recent_orders as $order): ?>
                    <div class="order-card">
                      <div class="order-card-content">
                        <div class="order-info">
                          <div class="order-product-name"><?php echo htmlspecialchars($order['product_name']); ?></div>
                          <div class="order-details">
                            <div class="order-detail-item">
                              <strong>Buyer:</strong> <?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?>
                            </div>
                            <div class="order-detail-item">
                              <strong>Quantity:</strong> <?php echo $order['quantity']; ?> | 
                              <strong>Total:</strong> ₵<?php echo number_format($order['total_price'], 2); ?>
                            </div>
                          </div>
                        </div>
                        <div class="order-meta">
                          <span class="order-status <?php echo $order['status']; ?>">
                            <?php echo ucfirst($order['status']); ?>
                          </span>
                          <div class="order-date">
                            <?php echo date('M j, Y', strtotime($order['created_at'])); ?>
                          </div>
                        </div>
                      </div>
                    </div>
                  <?php endforeach; ?>
                <?php endif; ?>
              </div>
            </div>

          </div>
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

    <!-- Modern Add Product Modal -->
    <div id="addProductModal" class="modal">
      <div class="modal-content">
        <span class="close" onclick="closeAddProductModal()">&times;</span>
        <h2>Add New Product</h2>
        <form method="POST" action="" enctype="multipart/form-data" id="addProductForm">
          <input type="hidden" name="action" value="add_product">
          
          <div class="modal-form-group">
            <label>Product Name *</label>
            <input type="text" name="product_name" placeholder="Enter product name" required>
          </div>
          
          <div class="modal-form-group">
            <label>Category</label>
            <select name="category">
              <option value="Vegetables">🥕 Vegetables</option>
              <option value="Fruits">🍎 Fruits</option>
              <option value="Grains">🌾 Grains</option>
              <option value="Dairy">🥛 Dairy</option>
              <option value="Meat">🥩 Meat</option>
              <option value="Fish">🐟 Fish</option>
              <option value="Other">📦 Other</option>
            </select>
          </div>
          
          <div class="modal-form-row">
            <div class="modal-form-group">
              <label>Price (₵) *</label>
              <input type="number" name="price" step="0.01" min="0" placeholder="0.00" required>
            </div>
            <div class="modal-form-group">
              <label>Quantity *</label>
              <input type="number" name="quantity" min="0" placeholder="0" required>
            </div>
          </div>
          
          <div class="modal-form-group">
            <label>Product Images * (3-5 images required)</label>
            <div class="image-upload-container">
              <div class="image-drop-zone" id="imageDropZone">
                <div class="drop-zone-content">
                  <div class="upload-icon">📷</div>
                  <p class="drop-zone-text">Drag & drop images here or <span class="browse-link">browse files</span></p>
                  <p class="drop-zone-subtext">JPG, JPEG, PNG, WEBP • Max 5MB each • 3-5 images required</p>
                </div>
                <input type="file" name="product_images[]" id="productImagesInput" multiple accept="image/jpeg,image/jpg,image/png,image/webp" required hidden>
              </div>
              
              <div class="image-preview-container" id="imagePreviewContainer" style="display: none;">
                <div class="image-preview-grid" id="imagePreviewGrid"></div>
                <div class="upload-status" id="uploadStatus"></div>
              </div>
            </div>
          </div>
          
          <div class="modal-form-group">
            <label>Description</label>
            <textarea name="description" rows="3" placeholder="Describe your product, its quality, origin, or any special features..."></textarea>
          </div>
          
          <div class="modal-form-actions">
            <button type="button" class="modal-btn cancel" onclick="closeAddProductModal()">Cancel</button>
            <button type="submit" class="modal-btn submit" id="submitBtn">
              <span>➕</span> Add Product
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- Payment Method Required Modal -->
    <div id="paymentMethodModal" class="modal">
      <div class="modal-content">
        <span class="close" onclick="closePaymentMethodModal()">&times;</span>
        <div style="text-align: center; padding: 20px;">
          <div style="font-size: 48px; margin-bottom: 20px;">💳</div>
          <h2 style="color: #dc2626; margin-bottom: 15px;">Payment Method Required</h2>
          <p style="margin-bottom: 20px; line-height: 1.6;">
            To sell products on Farm2Door, you need to add at least one payment method so buyers can pay you.
          </p>
          <p style="margin-bottom: 30px; color: #6b7280;">
            You can add either:
          </p>
          <ul style="text-align: left; margin: 20px 0; padding-left: 20px; color: #374151;">
            <li style="margin: 8px 0;">📱 <strong>Mobile Money</strong> - Phone number, provider, and account name</li>
            <li style="margin: 8px 0;">🏦 <strong>Bank Account</strong> - Account number, bank name, and account holder name</li>
          </ul>
          <div style="margin-top: 30px;">
            <button 
              onclick="window.location.href='settings.php#payment'" 
              style="background: #16a34a; color: white; border: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; cursor: pointer; margin-right: 10px;">
              Go to Settings
            </button>
            <button 
              onclick="closePaymentMethodModal()" 
              style="background: #6b7280; color: white; border: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; cursor: pointer;">
              Cancel
            </button>
          </div>
        </div>
      </div>
    </div>

    <script>
      // Modern modal functions
      function openAddProductModal() {
        const modal = document.getElementById('addProductModal');
        modal.style.display = 'block';
        
        // Focus on first input
        setTimeout(() => {
          const firstInput = modal.querySelector('input[name="product_name"]');
          if (firstInput) firstInput.focus();
        }, 100);
      }

      function closeAddProductModal() {
        const modal = document.getElementById('addProductModal');
        modal.style.display = 'none';
        
        // Reset form and image uploads
        const form = modal.querySelector('form');
        if (form) {
          form.reset();
          resetImageUpload();
        }
      }

      // Payment Method Modal Functions
      function openPaymentMethodModal() {
        const modal = document.getElementById('paymentMethodModal');
        modal.style.display = 'block';
      }

      function closePaymentMethodModal() {
        const modal = document.getElementById('paymentMethodModal');
        modal.style.display = 'none';
      }

      // Close modal when clicking outside
      window.addEventListener('click', function(event) {
        const paymentModal = document.getElementById('paymentMethodModal');
        if (event.target === paymentModal) {
          closePaymentMethodModal();
        }
      });

      // Image upload functionality
      let selectedImages = [];
      const maxImages = 5;
      const minImages = 3;
      const maxFileSize = 5 * 1024 * 1024; // 5MB
      const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];

      function initializeImageUpload() {
        const dropZone = document.getElementById('imageDropZone');
        const fileInput = document.getElementById('productImagesInput');
        const previewContainer = document.getElementById('imagePreviewContainer');
        const previewGrid = document.getElementById('imagePreviewGrid');
        const uploadStatus = document.getElementById('uploadStatus');

        // Click to browse files
        dropZone.addEventListener('click', () => {
          fileInput.click();
        });

        // Prevent default drag behaviors
        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
          dropZone.addEventListener(eventName, preventDefaults, false);
          document.body.addEventListener(eventName, preventDefaults, false);
        });

        // Highlight drop zone when item is dragged over it
        ['dragenter', 'dragover'].forEach(eventName => {
          dropZone.addEventListener(eventName, highlight, false);
        });

        ['dragleave', 'drop'].forEach(eventName => {
          dropZone.addEventListener(eventName, unhighlight, false);
        });

        // Handle dropped files
        dropZone.addEventListener('drop', handleDrop, false);

        // Handle file input change
        fileInput.addEventListener('change', (e) => {
          handleFiles(e.target.files);
        });

        function preventDefaults(e) {
          e.preventDefault();
          e.stopPropagation();
        }

        function highlight(e) {
          dropZone.classList.add('drag-over');
        }

        function unhighlight(e) {
          dropZone.classList.remove('drag-over');
        }

        function handleDrop(e) {
          const dt = e.dataTransfer;
          const files = dt.files;
          handleFiles(files);
        }

        function handleFiles(files) {
          const fileArray = Array.from(files);
          
          if (selectedImages.length + fileArray.length > maxImages) {
            showUploadStatus(`Maximum ${maxImages} images allowed.`, 'error');
            return;
          }

          fileArray.forEach(file => {
            if (validateFile(file)) {
              selectedImages.push(file);
              addImagePreview(file);
            }
          });

          updateUploadStatus();
          updateFileInput();
        }

        function validateFile(file) {
          if (!allowedTypes.includes(file.type)) {
            showUploadStatus(`${file.name}: Invalid file type. Only JPG, JPEG, PNG, and WEBP are allowed.`, 'error');
            return false;
          }

          if (file.size > maxFileSize) {
            showUploadStatus(`${file.name}: File too large. Maximum 5MB allowed.`, 'error');
            return false;
          }

          return true;
        }

        function addImagePreview(file) {
          const reader = new FileReader();
          reader.onload = function(e) {
            const previewItem = document.createElement('div');
            previewItem.className = 'image-preview-item';
            previewItem.innerHTML = `
              <img src="${e.target.result}" alt="Preview">
              <button type="button" class="image-remove-btn" onclick="removeImage(${selectedImages.length - 1})" title="Remove image">×</button>
            `;

            previewGrid.appendChild(previewItem);
            previewContainer.style.display = 'block';
          };
          reader.readAsDataURL(file);
        }

        function updateUploadStatus() {
          if (selectedImages.length === 0) {
            uploadStatus.style.display = 'none';
          } else if (selectedImages.length < minImages) {
            showUploadStatus(`${selectedImages.length} of ${minImages} minimum images selected. Add ${minImages - selectedImages.length} more.`, 'warning');
          } else {
            showUploadStatus(`${selectedImages.length} images selected. Ready to upload!`, 'success');
          }
        }

        function updateFileInput() {
          // Create a new DataTransfer object to update the file input
          const dt = new DataTransfer();
          selectedImages.forEach(file => {
            dt.items.add(file);
          });
          fileInput.files = dt.files;
        }
      }

      function removeImage(index) {
        selectedImages.splice(index, 1);
        
        // Rebuild preview grid
        const previewGrid = document.getElementById('imagePreviewGrid');
        previewGrid.innerHTML = '';
        
        selectedImages.forEach((file, newIndex) => {
          const reader = new FileReader();
          reader.onload = function(e) {
            const previewItem = document.createElement('div');
            previewItem.className = 'image-preview-item';
            previewItem.innerHTML = `
              <img src="${e.target.result}" alt="Preview">
              <button type="button" class="image-remove-btn" onclick="removeImage(${newIndex})" title="Remove image">×</button>
            `;
            previewGrid.appendChild(previewItem);
          };
          reader.readAsDataURL(file);
        });

        if (selectedImages.length === 0) {
          document.getElementById('imagePreviewContainer').style.display = 'none';
        }

        updateUploadStatus();
        updateFileInput();
      }

      function showUploadStatus(message, type) {
        const uploadStatus = document.getElementById('uploadStatus');
        uploadStatus.textContent = message;
        uploadStatus.className = `upload-status ${type}`;
        uploadStatus.style.display = 'block';
      }

      function updateUploadStatus() {
        const uploadStatus = document.getElementById('uploadStatus');
        if (selectedImages.length === 0) {
          uploadStatus.style.display = 'none';
        } else if (selectedImages.length < minImages) {
          showUploadStatus(`${selectedImages.length} of ${minImages} minimum images selected. Add ${minImages - selectedImages.length} more.`, 'warning');
        } else {
          showUploadStatus(`${selectedImages.length} images selected. Ready to upload!`, 'success');
        }
      }

      function updateFileInput() {
        const fileInput = document.getElementById('productImagesInput');
        const dt = new DataTransfer();
        selectedImages.forEach(file => {
          dt.items.add(file);
        });
        fileInput.files = dt.files;
      }

      function resetImageUpload() {
        selectedImages = [];
        document.getElementById('imagePreviewGrid').innerHTML = '';
        document.getElementById('imagePreviewContainer').style.display = 'none';
        document.getElementById('uploadStatus').style.display = 'none';
      }

      // Enhanced form validation with image check
      document.addEventListener('DOMContentLoaded', function() {
        initializeImageUpload();

        // Override form submission to validate images
        const addProductForm = document.getElementById('addProductForm');
        if (addProductForm) {
          addProductForm.addEventListener('submit', function(e) {
            if (selectedImages.length < minImages) {
              e.preventDefault();
              showUploadStatus(`Please select at least ${minImages} images before submitting.`, 'error');
              return false;
            }

            const submitBtn = this.querySelector('button[type="submit"]');
            if (submitBtn) {
              submitBtn.innerHTML = '<span>⏳</span> Uploading...';
              submitBtn.style.opacity = '0.7';
              submitBtn.style.pointerEvents = 'none';
            }
          });
        }
      });

      // Enhanced modal interactions
      window.onclick = function(event) {
        const modal = document.getElementById('addProductModal');
        if (event.target === modal) {
          closeAddProductModal();
        }
      }

      // Enhanced keyboard navigation
      document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
          const modal = document.getElementById('addProductModal');
          if (modal.style.display === 'block') {
            closeAddProductModal();
          }
        }
      });

      // Auto-hide messages with smooth animation
      document.addEventListener('DOMContentLoaded', function() {
        setTimeout(function() {
          const messages = document.querySelectorAll('.message');
          messages.forEach(function(message) {
            message.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
            message.style.opacity = '0';
            message.style.transform = 'translateY(-10px)';
            
            setTimeout(() => {
              message.style.display = 'none';
            }, 500);
          });
        }, 5000);
      });

      // Enhanced form validation
      document.querySelectorAll('form').forEach(function(form) {
        form.addEventListener('submit', function(e) {
          const submitBtn = form.querySelector('button[type="submit"]');
          if (submitBtn) {
            submitBtn.style.opacity = '0.7';
            submitBtn.style.pointerEvents = 'none';
            
            // Re-enable after 2 seconds to prevent multiple submissions
            setTimeout(() => {
              submitBtn.style.opacity = '1';
              submitBtn.style.pointerEvents = 'auto';
            }, 2000);
          }
        });
      });

      // Add smooth scrolling to anchor links
      document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
          e.preventDefault();
          const target = document.querySelector(this.getAttribute('href'));
          if (target) {
            target.scrollIntoView({
              behavior: 'smooth',
              block: 'start'
            });
          }
        });
      });

      // Add loading states to action buttons
      document.querySelectorAll('.sidebar-action-btn, .dashboard-save-btn').forEach(btn => {
        btn.addEventListener('click', function() {
          if (this.type === 'submit') {
            this.style.transform = 'scale(0.98)';
            setTimeout(() => {
              this.style.transform = 'scale(1)';
            }, 150);
          }
        });
      });

      // Image carousel functions for product display
      function showImage(productId, imageIndex) {
        const carousel = document.getElementById(`carousel-${productId}`);
        if (!carousel) return;
        
        const images = carousel.querySelectorAll('.product-image-enhanced');
        const indicators = carousel.querySelectorAll('.indicator');
        
        // Use requestAnimationFrame for smoother transitions
        requestAnimationFrame(() => {
          images.forEach((img, index) => {
            if (index === imageIndex) {
              img.classList.add('active');
              img.classList.remove('hidden');
            } else {
              img.classList.remove('active');
              img.classList.add('hidden');
            }
          });
          
          indicators.forEach((indicator, index) => {
            indicator.classList.toggle('active', index === imageIndex);
          });
        });
      }

      function nextImage(productId) {
        const carousel = document.getElementById(`carousel-${productId}`);
        if (!carousel) return;
        
        const images = carousel.querySelectorAll('.product-image-enhanced');
        const activeIndex = Array.from(images).findIndex(img => img.classList.contains('active'));
        const nextIndex = (activeIndex + 1) % images.length;
        
        showImage(productId, nextIndex);
      }

      function previousImage(productId) {
        const carousel = document.getElementById(`carousel-${productId}`);
        if (!carousel) return;
        
        const images = carousel.querySelectorAll('.product-image-enhanced');
        const activeIndex = Array.from(images).findIndex(img => img.classList.contains('active'));
        const prevIndex = activeIndex === 0 ? images.length - 1 : activeIndex - 1;
        
        showImage(productId, prevIndex);
      }

      // Auto-advance carousel every 5 seconds (optional)
      document.addEventListener('DOMContentLoaded', function() {
        // Preload images to prevent loading delays
        const carousels = document.querySelectorAll('.product-image-carousel');
        carousels.forEach(carousel => {
          const images = carousel.querySelectorAll('.product-image-enhanced');
          images.forEach(img => {
            if (img.src && !img.complete) {
              img.addEventListener('load', function() {
                this.style.opacity = this.classList.contains('active') ? '1' : '0';
              });
            }
          });
          
          // Auto-advance functionality
          if (images.length > 1) {
            const productId = carousel.id.replace('carousel-', '');
            let autoAdvanceInterval = setInterval(() => {
              nextImage(productId);
            }, 5000);

            // Pause auto-advance on hover
            carousel.addEventListener('mouseenter', () => {
              clearInterval(autoAdvanceInterval);
            });

            carousel.addEventListener('mouseleave', () => {
              autoAdvanceInterval = setInterval(() => {
                nextImage(productId);
              }, 5000);
            });
          }
        });
      });
    </script>
  </body>
</html>
