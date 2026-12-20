<?php
// Require admin authentication
require_once 'admin_config.php';
$admin_id = requireAdmin();

// Include database connection and helpers
require_once '../config_files/config.php';
require_once '../config_files/image_helper.php';

// Get product ID from URL
$product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($product_id <= 0) {
    header('Location: products.php');
    exit();
}

// Create connection
$conn = createConnection();

// Check if is_suspended column exists
$column_check = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'is_suspended'");
$has_suspension_column = mysqli_num_rows($column_check) > 0;

// Get product details with seller information
if ($has_suspension_column) {
    $product_query = "SELECT p.*, u.first_name, u.last_name, COALESCE(u.location, CONCAT(u.city, ', ', u.region)) as location, u.phone, u.email, u.profile_image, u.id as seller_id, u.description as seller_description, u.is_suspended as suspended
                      FROM products p 
                      JOIN users u ON p.user_id = u.id 
                      WHERE p.id = ?";
} else {
    $product_query = "SELECT p.*, u.first_name, u.last_name, COALESCE(u.location, CONCAT(u.city, ', ', u.region)) as location, u.phone, u.email, u.profile_image, u.id as seller_id, u.description as seller_description, 0 as suspended
                      FROM products p 
                      JOIN users u ON p.user_id = u.id 
                      WHERE p.id = ?";
}

$stmt = mysqli_prepare($conn, $product_query);
mysqli_stmt_bind_param($stmt, "i", $product_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$product = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$product) {
    header('Location: products.php');
    exit();
}

// Get product order history (if orders and order_items tables exist)
$order_history = [];
$orders_table_check = mysqli_query($conn, "SHOW TABLES LIKE 'orders'");
$order_items_table_check = mysqli_query($conn, "SHOW TABLES LIKE 'order_items'");

if (mysqli_num_rows($orders_table_check) > 0 && mysqli_num_rows($order_items_table_check) > 0) {
    try {
        $order_query = "SELECT o.*, oi.quantity, oi.unit_price as item_price, u.first_name as buyer_first_name, u.last_name as buyer_last_name, u.email as buyer_email 
                       FROM orders o 
                       JOIN order_items oi ON o.id = oi.order_id
                       JOIN users u ON o.buyer_id = u.id 
                       WHERE oi.product_id = ? 
                       ORDER BY o.created_at DESC 
                       LIMIT 10";
        $order_stmt = mysqli_prepare($conn, $order_query);
        if ($order_stmt) {
            mysqli_stmt_bind_param($order_stmt, "i", $product_id);
            mysqli_stmt_execute($order_stmt);
            $order_result = mysqli_stmt_get_result($order_stmt);
            $order_history = mysqli_fetch_all($order_result, MYSQLI_ASSOC);
            mysqli_stmt_close($order_stmt);
        }
    } catch (Exception $e) {
        // If order history query fails, just leave it empty
        $order_history = [];
    }
}

// Get product reviews (if reviews table exists)
$reviews = [];
$table_check = mysqli_query($conn, "SHOW TABLES LIKE 'reviews'");
if (mysqli_num_rows($table_check) > 0) {
    try {
        $review_query = "SELECT r.*, u.first_name, u.last_name, u.email 
                        FROM reviews r 
                        JOIN users u ON r.user_id = u.id 
                        WHERE r.product_id = ? 
                        ORDER BY r.created_at DESC 
                        LIMIT 5";
        $review_stmt = mysqli_prepare($conn, $review_query);
        if ($review_stmt) {
            mysqli_stmt_bind_param($review_stmt, "i", $product_id);
            mysqli_stmt_execute($review_stmt);
            $review_result = mysqli_stmt_get_result($review_stmt);
            $reviews = mysqli_fetch_all($review_result, MYSQLI_ASSOC);
            mysqli_stmt_close($review_stmt);
        }
    } catch (Exception $e) {
        // If reviews query fails, just leave it empty
        $reviews = [];
    }
}

// Handle POST requests for admin actions
$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    switch ($_POST['action']) {
        case 'approve_product':
            if (approveProduct($product_id, $admin_id)) {
                $success_message = "Product approved successfully!";
                $product['approval_status'] = 'approved';
            } else {
                $error_message = "Failed to approve product.";
            }
            break;
            
        case 'reject_product':
            $rejection_reason = trim($_POST['rejection_reason']);
            if (rejectProduct($product_id, $admin_id, $rejection_reason)) {
                $success_message = "Product rejected successfully!";
                $product['approval_status'] = 'rejected';
            } else {
                $error_message = "Failed to reject product.";
            }
            break;
            
        case 'suspend_user':
            if (!$has_suspension_column) {
                $error_message = "User suspension feature is not available. Please run database updates.";
                break;
            }
            $reason = trim($_POST['suspend_reason']);
            if (suspendUser($product['seller_id'], $admin_id, $reason)) {
                $success_message = "Seller suspended successfully!";
                $product['suspended'] = 1;
            } else {
                $error_message = "Failed to suspend seller.";
            }
            break;
            
        case 'unsuspend_user':
            if (!$has_suspension_column) {
                $error_message = "User suspension feature is not available. Please run database updates.";
                break;
            }
            if (unsuspendUser($product['seller_id'])) {
                $success_message = "Seller unsuspended successfully!";
                $product['suspended'] = 0;
            } else {
                $error_message = "Failed to unsuspend seller.";
            }
            break;
            
        case 'delete_product':
            $delete_reason = trim($_POST['delete_reason'] ?? '');
            if (deleteProduct($product_id, $admin_id, $delete_reason)) {
                // Redirect to products page after successful deletion
                header('Location: products.php?message=' . urlencode('Product deleted successfully'));
                exit();
            } else {
                $error_message = "Failed to delete product.";
            }
            break;
    }
}

closeConnection($conn);

// Get product images with proper path handling
$product_images = [];
if (!empty($product['image'])) {
    // Try to decode as JSON array first (check for null to avoid deprecation warning)
    $decoded_images = $product['image'] !== null ? json_decode($product['image'], true) : null;
    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded_images)) {
        foreach ($decoded_images as $img) {
            // Handle different path formats
            if (strpos($img, 'uploads/products/') === 0) {
                // Path already includes uploads/products/, just add ../
                $image_path = '../' . $img;
            } else {
                // Path doesn't include uploads/products/, add the full path
                $image_path = '../uploads/products/' . ltrim($img, '/');
            }
            
            if (file_exists($image_path)) {
                $product_images[] = $image_path;
            } else {
                // Try alternative paths
                $alt_paths = [
                    '../uploads/products/' . basename($img),
                    '../' . $img,
                    $img
                ];
                
                $found = false;
                foreach ($alt_paths as $alt_path) {
                    if (file_exists($alt_path)) {
                        $product_images[] = $alt_path;
                        $found = true;
                        break;
                    }
                }
                
                // If still not found, add it anyway (might be external URL)
                if (!$found) {
                    $product_images[] = $image_path;
                }
            }
        }
    } else {
        // Single image string
        if (strpos($product['image'], 'uploads/products/') === 0) {
            $image_path = '../' . $product['image'];
        } else {
            $image_path = '../uploads/products/' . ltrim($product['image'], '/');
        }
        
        if (file_exists($image_path)) {
            $product_images[] = $image_path;
        } else {
            // Try helper function as fallback
            $product_images[] = getProductFirstImage($product['image'], $product['name'], '600x600');
        }
    }
}

// Fallback if no images found
if (empty($product_images)) {
    $product_images = [getProductFirstImage($product['image'], $product['name'], '600x600')];
}

// Debug: Add temporary debug output (remove this after testing)
$debug_info = [
    'original_image_field' => $product['image'],
    'decoded_images' => $product['image'] !== null ? json_decode($product['image'], true) : null,
    'final_product_images' => $product_images,
    'image_file_exists' => []
];

foreach ($product_images as $img) {
    $debug_info['image_file_exists'][$img] = file_exists($img) ? 'EXISTS' : 'NOT FOUND';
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

// Determine approval status styling
$approval_class = '';
switch ($product['approval_status']) {
    case 'approved':
        $approval_class = 'status-approved';
        break;
    case 'rejected':
        $approval_class = 'status-rejected';
        break;
    case 'pending':
    default:
        $approval_class = 'status-pending';
        break;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Product: <?php echo htmlspecialchars($product['name']); ?> - Admin Panel</title>
    <link rel="stylesheet" href="../assets/fonts/inter.css">
    <link rel="stylesheet" href="../styles/foundation.css">
    <link rel="stylesheet" href="../styles/product-detail-modern.css">
    
    <style>
        /* Admin-specific styling */
        .admin-wrapper {
            background: var(--bg-secondary);
            min-height: 100vh;
        }
        
        .admin-header {
            background: var(--bg-white);
            border-bottom: 1px solid var(--border-secondary);
            padding: var(--space-4) 0;
            margin-bottom: var(--space-6);
        }
        
        .admin-nav {
            display: flex;
            align-items: center;
            gap: var(--space-4);
        }
        
        .admin-nav a {
            color: var(--text-secondary);
            text-decoration: none;
            font-size: var(--font-size-sm);
            transition: var(--transition-all);
        }
        
        .admin-nav a:hover {
            color: var(--brand-primary);
        }
        
        .admin-nav .current {
            color: var(--text-primary);
            font-weight: var(--font-weight-semibold);
        }
        
        .admin-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 var(--space-4);
        }
        
        .admin-actions {
            background: var(--bg-white);
            border: 1px solid var(--border-secondary);
            border-radius: var(--radius-lg);
            padding: var(--space-6);
            margin-bottom: var(--space-6);
        }
        
        .admin-actions h3 {
            margin: 0 0 var(--space-4) 0;
            color: var(--text-primary);
            font-size: var(--font-size-lg);
        }
        
        .action-buttons {
            display: flex;
            gap: var(--space-3);
            flex-wrap: wrap;
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            gap: var(--space-2);
            padding: var(--space-3) var(--space-4);
            border: 1px solid transparent;
            border-radius: var(--radius-md);
            font-size: var(--font-size-sm);
            font-weight: var(--font-weight-medium);
            text-decoration: none;
            cursor: pointer;
            transition: var(--transition-all);
            white-space: nowrap;
        }
        
        .btn-approve {
            background: #16a34a;
            color: white;
            border-color: #16a34a;
        }
        
        .btn-approve:hover {
            background: #15803d;
            border-color: #15803d;
            transform: translateY(-1px);
        }
        
        .btn-reject {
            background: #dc2626;
            color: white;
            border-color: #dc2626;
        }
        
        .btn-reject:hover {
            background: #b91c1c;
            border-color: #b91c1c;
            transform: translateY(-1px);
        }
        
        .btn-suspend {
            background: #ea580c;
            color: white;
            border-color: #ea580c;
        }
        
        .btn-suspend:hover {
            background: #c2410c;
            border-color: #c2410c;
            transform: translateY(-1px);
        }
        
        .btn-unsuspend {
            background: #059669;
            color: white;
            border-color: #059669;
        }
        
        .btn-unsuspend:hover {
            background: #047857;
            border-color: #047857;
            transform: translateY(-1px);
        }
        
        .btn-delete {
            background: #dc2626;
            color: white;
            border-color: #dc2626;
        }
        
        .btn-delete:hover {
            background: #b91c1c;
            border-color: #b91c1c;
            transform: translateY(-1px);
        }
        
        .btn-secondary {
            background: var(--bg-secondary);
            color: var(--text-secondary);
            border-color: var(--border-secondary);
        }
        
        .btn-secondary:hover {
            background: var(--bg-tertiary);
            color: var(--text-primary);
        }
        
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: var(--space-1);
            padding: var(--space-1) var(--space-3);
            border-radius: var(--radius-full);
            font-size: var(--font-size-xs);
            font-weight: var(--font-weight-semibold);
            text-transform: uppercase;
        }
        
        .status-approved {
            background: #dcfce7;
            color: #166534;
            border: 1px solid #bbf7d0;
        }
        
        .status-pending {
            background: #fef3c7;
            color: #92400e;
            border: 1px solid #fde68a;
        }
        
        .status-rejected {
            background: #fecaca;
            color: #991b1b;
            border: 1px solid #fca5a5;
        }
        
        .seller-status-suspended {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
        }
        
        .seller-status-active {
            background: #dcfce7;
            color: #166534;
            border: 1px solid #bbf7d0;
        }
        
        .admin-info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: var(--space-6);
            margin-bottom: var(--space-6);
        }
        
        .admin-info-card {
            background: var(--bg-white);
            border: 1px solid var(--border-secondary);
            border-radius: var(--radius-lg);
            padding: var(--space-6);
        }
        
        .admin-info-card h3 {
            margin: 0 0 var(--space-4) 0;
            color: var(--text-primary);
            font-size: var(--font-size-lg);
        }
        
        .info-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: var(--space-2) 0;
            border-bottom: 1px solid var(--border-secondary);
        }
        
        .info-item:last-child {
            border-bottom: none;
        }
        
        .info-label {
            color: var(--text-secondary);
            font-size: var(--font-size-sm);
        }
        
        .info-value {
            color: var(--text-primary);
            font-weight: var(--font-weight-medium);
        }
        
        .order-item, .review-item {
            padding: var(--space-3);
            border: 1px solid var(--border-secondary);
            border-radius: var(--radius-md);
            margin-bottom: var(--space-3);
        }
        
        .modal {
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.6);
            backdrop-filter: blur(4px);
        }
        
        .modal-content {
            background-color: var(--bg-white);
            margin: 10% auto;
            padding: var(--space-6);
            border: 1px solid var(--border-secondary);
            border-radius: var(--radius-lg);
            width: 90%;
            max-width: 500px;
            box-shadow: var(--shadow-xl);
        }
        
        .close {
            color: var(--text-muted);
            float: right;
            font-size: var(--font-size-xl);
            font-weight: var(--font-weight-bold);
            cursor: pointer;
        }
        
        .close:hover {
            color: var(--text-primary);
        }
        
        .form-group {
            margin-bottom: var(--space-4);
        }
        
        .form-group label {
            display: block;
            margin-bottom: var(--space-2);
            font-weight: var(--font-weight-semibold);
            color: var(--text-primary);
        }
        
        .form-group textarea {
            width: 100%;
            padding: var(--space-3);
            border: 1px solid var(--border-secondary);
            border-radius: var(--radius-md);
            font-family: var(--font-family-primary);
            resize: vertical;
            min-height: 100px;
        }
        
        .form-group textarea:focus {
            outline: none;
            border-color: var(--brand-primary);
            box-shadow: var(--shadow-focus);
        }
        
        /* Fix for image gallery display issues */
        .gallery-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: opacity 0.3s ease;
            position: absolute;
            top: 0;
            left: 0;
            opacity: 0;
            display: block;
        }

        .gallery-image.active {
            opacity: 1;
            position: relative;
        }

        .gallery-image.hidden {
            opacity: 0;
            position: absolute;
        }

        .gallery-main {
            position: relative;
            aspect-ratio: 1;
            border-radius: var(--radius-lg);
            overflow: hidden;
            background: var(--bg-tertiary);
            margin-bottom: var(--space-4);
            box-shadow: var(--shadow-md);
        }

        /* Ensure thumbnails work properly */
        .thumbnail {
            background: none;
            border: 3px solid transparent;
            padding: 0;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .thumbnail.active {
            border-color: var(--brand-primary);
        }

        .thumbnail img {
            width: 100%;
            height: 60px;
            object-fit: cover;
            border-radius: var(--radius-sm);
            display: block;
        }

        @media (max-width: 768px) {
            .admin-info-grid {
                grid-template-columns: 1fr;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .btn {
                justify-content: center;
            }
        }
    </style>
</head>

<body>
    <div class="admin-wrapper">
        <!-- Admin Header -->
        <header class="admin-header">
            <div class="admin-content">
                <nav class="admin-nav">
                    <a href="dashboard.php">🏠 Dashboard</a>
                    <span>›</span>
                    <a href="products.php">Products</a>
                    <span>›</span>
                    <span class="current"><?php echo htmlspecialchars($product['name']); ?></span>
                </nav>
            </div>
        </header>

        <div class="admin-content">
            <!-- Success/Error Messages -->
            <?php if (!empty($success_message)): ?>
                <div class="message success" role="alert"><?php echo htmlspecialchars($success_message); ?></div>
            <?php endif; ?>
            
            <?php if (!empty($error_message)): ?>
                <div class="message error" role="alert"><?php echo htmlspecialchars($error_message); ?></div>
            <?php endif; ?>

            <!-- Admin Actions -->
            <div class="admin-actions">
                <h3>Admin Actions</h3>
                <div class="action-buttons">
                    <?php if ($product['approval_status'] == 'pending'): ?>
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="action" value="approve_product">
                            <button type="submit" class="btn btn-approve">
                                ✅ Approve Product
                            </button>
                        </form>
                        
                        <button type="button" class="btn btn-reject" onclick="openRejectModal()">
                            ❌ Reject Product
                        </button>
                    <?php elseif ($product['approval_status'] == 'rejected'): ?>
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="action" value="approve_product">
                            <button type="submit" class="btn btn-approve">
                                ✅ Approve Product
                            </button>
                        </form>
                    <?php endif; ?>
                    
                    <?php if ($has_suspension_column): ?>
                        <?php if ($product['suspended']): ?>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="action" value="unsuspend_user">
                                <button type="submit" class="btn btn-unsuspend">
                                    🔓 Unsuspend Seller
                                </button>
                            </form>
                        <?php else: ?>
                            <button type="button" class="btn btn-suspend" onclick="openSuspendModal()">
                                🔒 Suspend Seller
                            </button>
                        <?php endif; ?>
                    <?php endif; ?>
                    
                    <a href="products.php" class="btn btn-secondary">
                        ← Back to Products
                    </a>

                    <button type="button" class="btn btn-delete" onclick="openDeleteModal()">
                        🗑️ Delete Product
                    </button>

                </div>
            </div>

            <!-- Admin Info Grid -->
            <div class="admin-info-grid">
                <!-- Product Status Info -->
                <div class="admin-info-card">
                    <h3>Product Status</h3>
                    <div class="info-item">
                        <span class="info-label">Approval Status:</span>
                        <span class="status-badge <?php echo $approval_class; ?>">
                            <?php echo ucfirst($product['approval_status']); ?>
                        </span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Stock Status:</span>
                        <span class="info-value <?php echo $stock_class; ?>">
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
                    </div>
                    <div class="info-item">
                        <span class="info-label">Product Status:</span>
                        <span class="info-value"><?php echo ucfirst($product['status']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Created:</span>
                        <span class="info-value"><?php echo date('M j, Y g:i A', strtotime($product['created_at'])); ?></span>
                    </div>
                </div>

                <!-- Seller Status Info -->
                <div class="admin-info-card">
                    <h3>Seller Information</h3>
                    <div class="info-item">
                        <span class="info-label">Seller Status:</span>
                        <?php if ($has_suspension_column): ?>
                            <span class="status-badge <?php echo $product['suspended'] ? 'seller-status-suspended' : 'seller-status-active'; ?>">
                                <?php echo $product['suspended'] ? 'Suspended' : 'Active'; ?>
                            </span>
                        <?php else: ?>
                            <span class="status-badge seller-status-active">
                                Active
                            </span>
                        <?php endif; ?>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Seller Name:</span>
                        <span class="info-value">
                            <a href="users.php?search=<?php echo urlencode($product['email']); ?>" style="color: var(--brand-primary); text-decoration: none;">
                                <?php echo htmlspecialchars($product['first_name'] . ' ' . $product['last_name']); ?>
                            </a>
                        </span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Email:</span>
                        <span class="info-value"><?php echo htmlspecialchars($product['email']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Phone:</span>
                        <span class="info-value"><?php echo htmlspecialchars($product['phone'] ?: 'Not provided'); ?></span>
                    </div>
                </div>
            </div>

            <!-- Product Detail (using existing styling from user-product-detail.php) -->
            <div class="product-detail-grid">
                <!-- Product Gallery -->
                <!-- DEBUG INFO: 
                Original image data: <?php echo htmlspecialchars($product['image']); ?>
                Generated paths: <?php echo htmlspecialchars(implode(', ', $product_images)); ?>
                File exists check: <?php echo htmlspecialchars(json_encode($debug_info['image_file_exists'], JSON_PRETTY_PRINT)); ?>
                -->
                <section class="product-gallery">
                    <div class="gallery-main">
                        <?php foreach ($product_images as $index => $image): ?>
                            <img 
                                src="<?php echo htmlspecialchars($image); ?>" 
                                alt="<?php echo htmlspecialchars($product['name']); ?> - Image <?php echo $index + 1; ?>" 
                                class="gallery-image <?php echo $index === 0 ? 'active' : 'hidden'; ?>"
                                loading="<?php echo $index === 0 ? 'eager' : 'lazy'; ?>"
                                data-index="<?php echo $index; ?>"
                                onerror="console.log('Failed to load image:', this.src); this.src='https://placehold.co/600x600/51cf66/white?text=<?php echo urlencode($product['name']); ?>'; this.style.border='2px solid orange';"
                            >
                        <?php endforeach; ?>
                        
                        <?php if (count($product_images) > 1): ?>
                            <button class="gallery-nav gallery-prev" onclick="changeImage(-1)">‹</button>
                            <button class="gallery-nav gallery-next" onclick="changeImage(1)">›</button>
                        <?php endif; ?>
                    </div>
                    
                    <?php if (count($product_images) > 1): ?>
                        <div class="gallery-thumbnails">
                            <?php foreach ($product_images as $index => $image): ?>
                                <button class="thumbnail <?php echo $index === 0 ? 'active' : ''; ?>" onclick="showImage(<?php echo $index; ?>)">
                                    <img src="<?php echo htmlspecialchars($image); ?>" alt="Thumbnail <?php echo $index + 1; ?>" loading="lazy">
                                </button>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>
                
                <!-- Product Information -->
                <section class="product-info">
                    <div class="product-header">
                        <h1 class="product-title"><?php echo htmlspecialchars($product['name']); ?></h1>
                        
                        <div class="product-price-section">
                            <span class="product-price">₵<?php echo number_format($product['price'], 2); ?></span>
                            <span class="product-price-unit">per unit</span>
                        </div>
                        
                        <div class="product-meta">
                            <div class="meta-item">
                                <span class="meta-icon">📍</span>
                                <span><strong>Location:</strong> <?php echo htmlspecialchars($product['location'] ?: 'Location not specified'); ?></span>
                            </div>
                            <div class="meta-item">
                                <span class="meta-icon">🏷️</span>
                                <span><strong>Category:</strong> <?php echo htmlspecialchars($product['category']); ?></span>
                            </div>
                            <div class="meta-item">
                                <span class="meta-icon">📦</span>
                                <span>
                                    <strong>Stock:</strong>
                                    <span class="stock-badge <?php echo $stock_class; ?>">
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
                            <div class="meta-item">
                                <span class="meta-icon">📅</span>
                                <span><strong>Listed:</strong> <?php echo date('M j, Y', strtotime($product['created_at'])); ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Seller Card -->
                    <div class="seller-card">
                        <div class="seller-header">
                            <div class="seller-avatar">
                                <img 
                                    src="<?php echo !empty($product['profile_image']) ? '../uploads/profile/' . htmlspecialchars($product['profile_image']) : '../assets/default-profile.png'; ?>" 
                                    alt="Profile picture of <?php echo htmlspecialchars($product['first_name'] . ' ' . $product['last_name']); ?>"
                                    loading="lazy"
                                >
                            </div>
                            <div class="seller-info">
                                <h3><?php echo htmlspecialchars($product['first_name'] . ' ' . $product['last_name']); ?></h3>
                                <div class="seller-location">
                                    <span>📍</span>
                                    <?php echo htmlspecialchars($product['location'] ?: 'Location not specified'); ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="seller-contact">
                            <?php if (!empty($product['phone'])): ?>
                                <div class="contact-item">
                                    <span>📞</span>
                                    <span><strong>Phone:</strong> <?php echo htmlspecialchars($product['phone']); ?></span>
                                </div>
                            <?php endif; ?>
                            <div class="contact-item">
                                <span>✉️</span>
                                <span><strong>Email:</strong> <?php echo htmlspecialchars($product['email']); ?></span>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
            
            <!-- Product Description -->
            <?php if (!empty($product['description'])): ?>
                <section class="product-description-section">
                    <h2 class="description-title">Product Description</h2>
                    <div class="description-content">
                        <?php echo nl2br(htmlspecialchars($product['description'])); ?>
                    </div>
                </section>
            <?php endif; ?>

            <!-- Order History -->
            <?php if (!empty($order_history)): ?>
                <div class="admin-info-card">
                    <h3>Recent Orders (Last 10)</h3>
                    <?php foreach ($order_history as $order): ?>
                        <div class="order-item">
                            <div><strong>Order ID:</strong> #<?php echo $order['id']; ?></div>
                            <div><strong>Buyer:</strong> <?php echo htmlspecialchars($order['buyer_first_name'] . ' ' . $order['buyer_last_name']); ?></div>
                            <div><strong>Email:</strong> <?php echo htmlspecialchars($order['buyer_email']); ?></div>
                            <div><strong>Quantity:</strong> <?php echo $order['quantity']; ?></div>
                            <div><strong>Item Price:</strong> ₵<?php echo number_format($order['item_price'], 2); ?></div>
                            <div><strong>Item Total:</strong> ₵<?php echo number_format($order['item_price'] * $order['quantity'], 2); ?></div>
                            <?php if (isset($order['status'])): ?>
                                <div><strong>Status:</strong> <?php echo ucfirst($order['status']); ?></div>
                            <?php endif; ?>
                            <div><strong>Date:</strong> <?php echo date('M j, Y g:i A', strtotime($order['created_at'])); ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- Recent Reviews -->
            <?php if (!empty($reviews)): ?>
                <div class="admin-info-card">
                    <h3>Recent Reviews (Last 5)</h3>
                    <?php foreach ($reviews as $review): ?>
                        <div class="review-item">
                            <div><strong>Reviewer:</strong> <?php echo htmlspecialchars($review['first_name'] . ' ' . $review['last_name']); ?></div>
                            <div><strong>Rating:</strong> <?php echo str_repeat('⭐', $review['rating']); ?> (<?php echo $review['rating']; ?>/5)</div>
                            <div><strong>Review:</strong> <?php echo htmlspecialchars($review['review_text']); ?></div>
                            <div><strong>Date:</strong> <?php echo date('M j, Y', strtotime($review['created_at'])); ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Reject Product Modal -->
    <div id="rejectModal" class="modal" style="display: none;">
        <div class="modal-content">
            <span class="close" onclick="closeRejectModal()">&times;</span>
            <h3>Reject Product</h3>
            <p>Please provide a reason for rejecting this product:</p>
            
            <form method="POST">
                <input type="hidden" name="action" value="reject_product">
                <div class="form-group">
                    <label for="rejection_reason">Rejection Reason:</label>
                    <textarea id="rejection_reason" name="rejection_reason" required placeholder="Explain why this product is being rejected..."></textarea>
                </div>
                <button type="submit" class="btn btn-reject">Reject Product</button>
                <button type="button" class="btn btn-secondary" onclick="closeRejectModal()" style="margin-left: 10px;">Cancel</button>
            </form>
        </div>
    </div>

    <!-- Suspend User Modal -->
    <?php if ($has_suspension_column): ?>
    <div id="suspendModal" class="modal" style="display: none;">
        <div class="modal-content">
            <span class="close" onclick="closeSuspendModal()">&times;</span>
            <h3>Suspend Seller</h3>
            <p>Please provide a reason for suspending this seller:</p>
            
            <form method="POST">
                <input type="hidden" name="action" value="suspend_user">
                <div class="form-group">
                    <label for="suspend_reason">Suspension Reason:</label>
                    <textarea id="suspend_reason" name="suspend_reason" required placeholder="Explain why this seller is being suspended..."></textarea>
                </div>
                <button type="submit" class="btn btn-suspend">Suspend Seller</button>
                <button type="button" class="btn btn-secondary" onclick="closeSuspendModal()" style="margin-left: 10px;">Cancel</button>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <!-- Delete Product Modal -->
    <div id="deleteModal" class="modal" style="display: none;">
        <div class="modal-content">
            <span class="close" onclick="closeDeleteModal()">&times;</span>
            <h3>Delete Product</h3>
            <p><strong>Warning:</strong> This action cannot be undone. Are you sure you want to permanently delete this product?</p>
            <p><strong>Product:</strong> <?php echo htmlspecialchars($product['name']); ?></p>
            
            <form method="POST">
                <input type="hidden" name="action" value="delete_product">
                <div class="form-group">
                    <label for="delete_reason">Deletion Reason (optional):</label>
                    <textarea id="delete_reason" name="delete_reason" placeholder="Provide a reason for deleting this product..."></textarea>
                </div>
                <button type="submit" class="btn btn-delete">Yes, Delete Product</button>
                <button type="button" class="btn btn-secondary" onclick="closeDeleteModal()" style="margin-left: 10px;">Cancel</button>
            </form>
        </div>
    </div>

    <script>
        // Product Gallery Enhanced Script for Admin View
        let currentImageIndex = 0;
        const images = document.querySelectorAll('.gallery-image');
        const thumbnails = document.querySelectorAll('.thumbnail');

        function showImage(index) {
            if (index < 0 || index >= images.length) return;
            
            // Hide all images
            images.forEach((img, i) => {
                img.classList.toggle('active', i === index);
                img.classList.toggle('hidden', i !== index);
            });
            
            // Update thumbnails
            thumbnails.forEach((thumb, i) => {
                thumb.classList.toggle('active', i === index);
            });
            
            currentImageIndex = index;
        }

        function changeImage(direction) {
            const totalImages = images.length;
            if (totalImages <= 1) return;
            
            currentImageIndex += direction;
            
            if (currentImageIndex >= totalImages) {
                currentImageIndex = 0;
            } else if (currentImageIndex < 0) {
                currentImageIndex = totalImages - 1;
            }
            
            showImage(currentImageIndex);
        }

        // Initialize gallery
        document.addEventListener('DOMContentLoaded', function() {
            if (images.length > 0) {
                showImage(0);
            }
            
            // Add keyboard navigation
            document.addEventListener('keydown', function(e) {
                if (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA') return;
                
                switch(e.key) {
                    case 'ArrowLeft':
                        e.preventDefault();
                        changeImage(-1);
                        break;
                    case 'ArrowRight':
                        e.preventDefault();
                        changeImage(1);
                        break;
                }
            });
        });
        
        // Modal functions
        function openRejectModal() {
            document.getElementById('rejectModal').style.display = 'block';
        }
        
        function closeRejectModal() {
            document.getElementById('rejectModal').style.display = 'none';
        }
        
        function openSuspendModal() {
            const modal = document.getElementById('suspendModal');
            if (modal) {
                modal.style.display = 'block';
            }
        }
        
        function closeSuspendModal() {
            const modal = document.getElementById('suspendModal');
            if (modal) {
                modal.style.display = 'none';
            }
        }
        
        function openDeleteModal() {
            document.getElementById('deleteModal').style.display = 'block';
        }
        
        function closeDeleteModal() {
            document.getElementById('deleteModal').style.display = 'none';
        }
        
        // Close modals when clicking outside
        window.onclick = function(event) {
            const rejectModal = document.getElementById('rejectModal');
            const suspendModal = document.getElementById('suspendModal');
            const deleteModal = document.getElementById('deleteModal');
            if (event.target === rejectModal) {
                closeRejectModal();
            } else if (suspendModal && event.target === suspendModal) {
                closeSuspendModal();
            } else if (event.target === deleteModal) {
                closeDeleteModal();
            }
        }
        
        // Close modals with Escape key
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                closeRejectModal();
                closeSuspendModal();
                closeDeleteModal();
            }
        });
    </script>
</body>
</html>
