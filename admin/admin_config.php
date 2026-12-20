<?php
/**
 * Admin Configuration File
 * Handles admin-specific database operations and utilities
 */

// Include main config
require_once '../config_files/config.php';

/**
 * Check if user is admin
 */
function isAdmin($user_id) {
    $conn = createConnection();
    
    // Check if is_suspended column exists
    $column_check = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'is_suspended'");
    
    if (mysqli_num_rows($column_check) > 0) {
        // Full check with suspension
        $stmt = mysqli_prepare($conn, "SELECT user_type FROM users WHERE id = ? AND user_type = 'admin' AND is_active = 1 AND is_suspended = 0");
    } else {
        // Basic check without suspension
        $stmt = mysqli_prepare($conn, "SELECT user_type FROM users WHERE id = ? AND user_type = 'admin' AND is_active = 1");
    }
    
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $is_admin = mysqli_num_rows($result) > 0;
    mysqli_stmt_close($stmt);
    closeConnection($conn);
    return $is_admin;
}

/**
 * Require admin authentication
 */
function requireAdmin() {
    session_start();
    
    if (!isset($_SESSION['admin_id']) || !isAdmin($_SESSION['admin_id'])) {
        header('Location: admin-login.php');
        exit();
    }
    
    return $_SESSION['admin_id'];
}

/**
 * Get pending products count
 */
function getPendingProductsCount() {
    $conn = createConnection();
    
    // Check if approval_status column exists
    $column_check = mysqli_query($conn, "SHOW COLUMNS FROM products LIKE 'approval_status'");
    
    if (mysqli_num_rows($column_check) > 0) {
        $stmt = mysqli_prepare($conn, "SELECT COUNT(*) as count FROM products WHERE approval_status = 'pending'");
    } else {
        // If column doesn't exist, return 0
        closeConnection($conn);
        return 0;
    }
    
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    $count = $row['count'];
    mysqli_stmt_close($stmt);
    closeConnection($conn);
    return $count;
}

/**
 * Get platform statistics
 */
function getPlatformStats() {
    $conn = createConnection();
    
    $stats = [];
    
    // Total users
    $stmt = mysqli_prepare($conn, "SELECT COUNT(*) as count FROM users WHERE user_type != 'admin'");
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $stats['total_users'] = mysqli_fetch_assoc($result)['count'];
    mysqli_stmt_close($stmt);
    
    // Total products (check if approval_status column exists)
    $column_check = mysqli_query($conn, "SHOW COLUMNS FROM products LIKE 'approval_status'");
    if (mysqli_num_rows($column_check) > 0) {
        $stmt = mysqli_prepare($conn, "SELECT COUNT(*) as count FROM products WHERE approval_status = 'approved'");
    } else {
        // Use status = 'active' as fallback
        $stmt = mysqli_prepare($conn, "SELECT COUNT(*) as count FROM products WHERE status = 'active'");
    }
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $stats['total_products'] = mysqli_fetch_assoc($result)['count'];
    mysqli_stmt_close($stmt);
    
    // Pending products
    $stats['pending_products'] = getPendingProductsCount();
    
    // Total orders
    $stmt = mysqli_prepare($conn, "SELECT COUNT(*) as count FROM orders");
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $stats['total_orders'] = mysqli_fetch_assoc($result)['count'];
    mysqli_stmt_close($stmt);
    
    // Total revenue
    $stmt = mysqli_prepare($conn, "SELECT COALESCE(SUM(total_price), 0) as revenue FROM orders WHERE status != 'cancelled'");
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $stats['total_revenue'] = mysqli_fetch_assoc($result)['revenue'];
    mysqli_stmt_close($stmt);
    
    closeConnection($conn);
    return $stats;
}

/**
 * Approve product
 */
function approveProduct($product_id, $admin_id, $notes = null) {
    $conn = createConnection();
    
    // Get product and seller info
    $stmt = mysqli_prepare($conn, "SELECT p.*, u.email, u.first_name, u.last_name FROM products p JOIN users u ON p.user_id = u.id WHERE p.id = ?");
    mysqli_stmt_bind_param($stmt, "i", $product_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $product = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
    
    if (!$product) {
        closeConnection($conn);
        return false;
    }
    
    // Update product status (check if columns exist)
    $column_check = mysqli_query($conn, "SHOW COLUMNS FROM products LIKE 'approval_status'");
    if (mysqli_num_rows($column_check) > 0) {
        $stmt = mysqli_prepare($conn, "UPDATE products SET approval_status = 'approved', admin_notes = ?, approved_by = ?, approved_at = NOW() WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "sii", $notes, $admin_id, $product_id);
    } else {
        // Use basic status update as fallback
        $stmt = mysqli_prepare($conn, "UPDATE products SET status = 'active', updated_at = NOW() WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $product_id);
    }
    $success = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    
    if ($success) {
        // Send approval email to seller
        sendProductStatusEmail($product, 'approved', $notes);
    }
    
    closeConnection($conn);
    return $success;
}

/**
 * Reject product
 */
function rejectProduct($product_id, $admin_id, $notes = null) {
    $conn = createConnection();
    
    // Get product and seller info
    $stmt = mysqli_prepare($conn, "SELECT p.*, u.email, u.first_name, u.last_name FROM products p JOIN users u ON p.user_id = u.id WHERE p.id = ?");
    mysqli_stmt_bind_param($stmt, "i", $product_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $product = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
    
    if (!$product) {
        closeConnection($conn);
        return false;
    }
    
    // Update product status (check if columns exist)
    $column_check = mysqli_query($conn, "SHOW COLUMNS FROM products LIKE 'approval_status'");
    if (mysqli_num_rows($column_check) > 0) {
        $stmt = mysqli_prepare($conn, "UPDATE products SET approval_status = 'rejected', admin_notes = ?, approved_by = ?, approved_at = NOW() WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "sii", $notes, $admin_id, $product_id);
    } else {
        // Use basic status update as fallback
        $stmt = mysqli_prepare($conn, "UPDATE products SET status = 'inactive', updated_at = NOW() WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $product_id);
    }
    $success = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    
    if ($success) {
        // Send rejection email to seller
        sendProductStatusEmail($product, 'rejected', $notes);
    }
    
    closeConnection($conn);
    return $success;
}

/**
 * Send product status email
 */
function sendProductStatusEmail($product, $status, $notes = null) {
    require_once '../config_files/email_config_real.php';
    
    $subject = "Product " . ucfirst($status) . " - " . $product['name'];
    
    $message = "
    <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; background-color: #f9fafb;'>
        <div style='background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);'>
            <h2 style='color: #22c55e; margin-bottom: 20px;'>Product " . ucfirst($status) . "</h2>
            
            <p>Dear {$product['first_name']} {$product['last_name']},</p>
            
            <p>Your product <strong>{$product['name']}</strong> has been <strong>$status</strong> by our admin team.</p>
            
            " . ($notes ? "<div style='background: #f3f4f6; padding: 15px; border-radius: 6px; margin: 20px 0;'>
                <h4 style='margin: 0 0 10px 0; color: #374151;'>Admin Notes:</h4>
                <p style='margin: 0; color: #6b7280;'>$notes</p>
            </div>" : "") . "
            
            " . ($status === 'approved' ? 
                "<p style='color: #22c55e;'>Your product is now live on the Farm2Door platform and available for purchase!</p>" :
                "<p style='color: #ef4444;'>Please review the admin notes and make necessary changes before resubmitting.</p>"
            ) . "
            
            <div style='margin-top: 30px; padding-top: 20px; border-top: 1px solid #e5e7eb;'>
                <p style='color: #6b7280; font-size: 14px; margin: 0;'>
                    Best regards,<br>
                    Farm2Door Admin Team
                </p>
            </div>
        </div>
    </div>";
    
    return sendRealEmail($product['email'], $product['first_name'] . ' ' . $product['last_name'], $subject, $message);
}

/**
 * Suspend user account
 */
function suspendUser($user_id, $admin_id, $reason) {
    $conn = createConnection();
    
    $stmt = mysqli_prepare($conn, "UPDATE users SET is_suspended = 1, suspension_reason = ?, suspended_by = ?, suspended_at = NOW() WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "sii", $reason, $admin_id, $user_id);
    $success = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    
    closeConnection($conn);
    return $success;
}

/**
 * Unsuspend user account
 */
function unsuspendUser($user_id) {
    $conn = createConnection();
    
    $stmt = mysqli_prepare($conn, "UPDATE users SET is_suspended = 0, suspension_reason = NULL, suspended_by = NULL, suspended_at = NULL WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    $success = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    
    closeConnection($conn);
    return $success;
}

/**
 * Create new admin user
 */
function createAdminUser($first_name, $last_name, $email, $password, $phone = '0000000000') {
    $conn = createConnection();
    
    // Check if email exists
    $stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ?");
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if (mysqli_num_rows($result) > 0) {
        mysqli_stmt_close($stmt);
        closeConnection($conn);
        return false; // Email already exists
    }
    mysqli_stmt_close($stmt);
    
    // Hash password
    $password_hash = password_hash($password, PASSWORD_DEFAULT);
    
    // Insert new admin
    $stmt = mysqli_prepare($conn, "INSERT INTO users (first_name, last_name, email, phone, city, region, address, user_type, password_hash, terms_accepted, is_active) VALUES (?, ?, ?, ?, 'Admin City', 'Admin Region', 'Admin Address', 'admin', ?, 1, 1)");
    mysqli_stmt_bind_param($stmt, "sssss", $first_name, $last_name, $email, $phone, $password_hash);
    $success = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    
    closeConnection($conn);
    return $success;
}

/**
 * Delete product permanently
 */
function deleteProduct($product_id, $admin_id, $reason = null) {
    $conn = createConnection();
    
    // Get product and seller info before deletion
    $stmt = mysqli_prepare($conn, "SELECT p.*, u.email, u.first_name, u.last_name FROM products p JOIN users u ON p.user_id = u.id WHERE p.id = ?");
    mysqli_stmt_bind_param($stmt, "i", $product_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $product = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
    
    if (!$product) {
        closeConnection($conn);
        return false;
    }
    
    // Start transaction
    mysqli_begin_transaction($conn);
    
    try {
        // Delete related reviews (if reviews table exists)
        $table_check = mysqli_query($conn, "SHOW TABLES LIKE 'reviews'");
        if (mysqli_num_rows($table_check) > 0) {
            $stmt = mysqli_prepare($conn, "DELETE FROM reviews WHERE product_id = ?");
            mysqli_stmt_bind_param($stmt, "i", $product_id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
        
        // Delete related order items (if order_items table exists)
        $table_check = mysqli_query($conn, "SHOW TABLES LIKE 'order_items'");
        if (mysqli_num_rows($table_check) > 0) {
            $stmt = mysqli_prepare($conn, "DELETE FROM order_items WHERE product_id = ?");
            mysqli_stmt_bind_param($stmt, "i", $product_id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
        
        // Delete product images from file system
        if (!empty($product['image'])) {
            $decoded_images = json_decode($product['image'], true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded_images)) {
                foreach ($decoded_images as $img) {
                    $image_path = '../uploads/products/' . basename($img);
                    if (file_exists($image_path)) {
                        unlink($image_path);
                    }
                }
            } else {
                // Single image
                $image_path = '../uploads/products/' . basename($product['image']);
                if (file_exists($image_path)) {
                    unlink($image_path);
                }
            }
        }
        
        // Delete the product
        $stmt = mysqli_prepare($conn, "DELETE FROM products WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $product_id);
        $success = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        
        if (!$success) {
            throw new Exception("Failed to delete product");
        }
        
        // Commit transaction
        mysqli_commit($conn);
        
        // Send deletion notification email to seller
        sendProductDeletionEmail($product, $reason);
        
        closeConnection($conn);
        return true;
        
    } catch (Exception $e) {
        // Rollback transaction
        mysqli_rollback($conn);
        closeConnection($conn);
        return false;
    }
}

/**
 * Send product deletion email
 */
function sendProductDeletionEmail($product, $reason = null) {
    require_once '../config_files/email_config_real.php';
    
    $subject = "Product Deleted - " . $product['name'];
    
    $message = "
    <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; background-color: #f9fafb;'>
        <div style='background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);'>
            <h2 style='color: #ef4444; margin-bottom: 20px;'>Product Deleted</h2>
            
            <p>Dear {$product['first_name']} {$product['last_name']},</p>
            
            <p>We regret to inform you that your product <strong>{$product['name']}</strong> has been permanently deleted from the Farm2Door platform.</p>
            
            " . ($reason ? "<div style='background: #fee2e2; padding: 15px; border-radius: 6px; margin: 20px 0; border-left: 4px solid #ef4444;'>
                <h4 style='margin: 0 0 10px 0; color: #991b1b;'>Reason for Deletion:</h4>
                <p style='margin: 0; color: #7f1d1d;'>$reason</p>
            </div>" : "") . "
            
            <p style='color: #6b7280;'>If you believe this was done in error, please contact our support team for assistance.</p>
            
            <div style='margin-top: 30px; padding-top: 20px; border-top: 1px solid #e5e7eb;'>
                <p style='color: #6b7280; font-size: 14px; margin: 0;'>
                    Best regards,<br>
                    Farm2Door Admin Team
                </p>
            </div>
        </div>
    </div>";
    
    return sendRealEmail($product['email'], $product['first_name'] . ' ' . $product['last_name'], $subject, $message);
}

/**
 * Delete all products permanently (DANGEROUS OPERATION)
 */
function deleteAllProducts($admin_id) {
    $conn = createConnection();
    
    // Start transaction
    mysqli_begin_transaction($conn);
    
    try {
        // Get all products with seller info for email notifications
        $products_query = "SELECT p.*, u.email, u.first_name, u.last_name 
                          FROM products p 
                          JOIN users u ON p.user_id = u.id";
        $products_result = mysqli_query($conn, $products_query);
        $products = mysqli_fetch_all($products_result, MYSQLI_ASSOC);
        
        $total_count = count($products);
        
        if ($total_count === 0) {
            mysqli_rollback($conn);
            closeConnection($conn);
            return 0;
        }
        
        // Delete related reviews (if reviews table exists)
        $table_check = mysqli_query($conn, "SHOW TABLES LIKE 'reviews'");
        if (mysqli_num_rows($table_check) > 0) {
            $delete_reviews = mysqli_query($conn, "DELETE FROM reviews WHERE product_id IN (SELECT id FROM products)");
            if (!$delete_reviews) {
                throw new Exception("Failed to delete product reviews");
            }
        }
        
        // Delete related order items (if order_items table exists)
        $table_check = mysqli_query($conn, "SHOW TABLES LIKE 'order_items'");
        if (mysqli_num_rows($table_check) > 0) {
            $delete_order_items = mysqli_query($conn, "DELETE FROM order_items WHERE product_id IN (SELECT id FROM products)");
            if (!$delete_order_items) {
                throw new Exception("Failed to delete order items");
            }
        }
        
        // Delete all product images from file system
        foreach ($products as $product) {
            if (!empty($product['image'])) {
                $decoded_images = json_decode($product['image'], true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded_images)) {
                    foreach ($decoded_images as $img) {
                        $image_path = '../uploads/products/' . basename($img);
                        if (file_exists($image_path)) {
                            unlink($image_path);
                        }
                    }
                } else {
                    // Single image
                    $image_path = '../uploads/products/' . basename($product['image']);
                    if (file_exists($image_path)) {
                        unlink($image_path);
                    }
                }
            }
        }
        
        // Delete all products
        $delete_products = mysqli_query($conn, "DELETE FROM products");
        if (!$delete_products) {
            throw new Exception("Failed to delete products");
        }
        
        // Commit transaction
        mysqli_commit($conn);
        closeConnection($conn);
        
        // Send deletion notification emails to all sellers
        $unique_sellers = [];
        foreach ($products as $product) {
            $seller_key = $product['user_id'];
            if (!isset($unique_sellers[$seller_key])) {
                $unique_sellers[$seller_key] = [
                    'email' => $product['email'],
                    'first_name' => $product['first_name'],
                    'last_name' => $product['last_name'],
                    'product_count' => 0
                ];
            }
            $unique_sellers[$seller_key]['product_count']++;
        }
        
        // Send bulk deletion emails
        foreach ($unique_sellers as $seller) {
            sendBulkProductDeletionEmail($seller, $admin_id);
        }
        
        return $total_count;
        
    } catch (Exception $e) {
        // Rollback transaction
        mysqli_rollback($conn);
        closeConnection($conn);
        return false;
    }
}

/**
 * Send bulk product deletion email to sellers
 */
function sendBulkProductDeletionEmail($seller, $admin_id) {
    require_once '../config_files/email_config_real.php';
    
    $subject = "All Products Deleted - Farm2Door Platform";
    
    $message = "
    <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; background-color: #f9fafb;'>
        <div style='background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);'>
            <h2 style='color: #ef4444; margin-bottom: 20px;'>All Products Deleted</h2>
            
            <p>Dear {$seller['first_name']} {$seller['last_name']},</p>
            
            <p>We regret to inform you that all products on the Farm2Door platform have been permanently deleted as part of a system-wide administrative action.</p>
            
            <div style='background: #fee2e2; padding: 15px; border-radius: 6px; margin: 20px 0; border-left: 4px solid #ef4444;'>
                <h4 style='margin: 0 0 10px 0; color: #991b1b;'>Products Affected:</h4>
                <p style='margin: 0; color: #7f1d1d;'>{$seller['product_count']} of your products were deleted in this action.</p>
            </div>
            
            <p style='color: #6b7280;'>This was a system-wide administrative decision. If you have any questions or concerns, please contact our support team immediately.</p>
            
            <p style='color: #6b7280;'>You can re-list your products once the platform is ready for new submissions.</p>
            
            <div style='margin-top: 30px; padding-top: 20px; border-top: 1px solid #e5e7eb;'>
                <p style='color: #6b7280; font-size: 14px; margin: 0;'>
                    Best regards,<br>
                    Farm2Door Admin Team
                </p>
            </div>
        </div>
    </div>";
    
    return sendRealEmail($seller['email'], $seller['first_name'] . ' ' . $seller['last_name'], $subject, $message);
}
?>
