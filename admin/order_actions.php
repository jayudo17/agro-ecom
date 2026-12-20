<?php
// Require admin authentication
require_once 'admin_config.php';
$admin_id = requireAdmin();

// Set content type to JSON
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$action = $_POST['action'] ?? '';

try {
    $conn = createConnection();
    
    switch ($action) {
        case 'update_status':
            $order_id = intval($_POST['order_id']);
            $new_status = $_POST['new_status'] ?? '';
            
            // Validate status
            $valid_statuses = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];
            if (!in_array($new_status, $valid_statuses)) {
                throw new Exception('Invalid order status');
            }
            
            // Update order status
            $update_query = "UPDATE orders SET status = ?, updated_at = NOW() WHERE id = ?";
            $update_stmt = mysqli_prepare($conn, $update_query);
            mysqli_stmt_bind_param($update_stmt, 'si', $new_status, $order_id);
            
            if (mysqli_stmt_execute($update_stmt)) {
                // Log the status change (if table exists)
                $check_table = mysqli_query($conn, "SHOW TABLES LIKE 'order_status_logs'");
                if (mysqli_num_rows($check_table) > 0) {
                    $log_query = "INSERT INTO order_status_logs (order_id, old_status, new_status, changed_by, changed_at) 
                                 SELECT ?, status, ?, ?, NOW() FROM orders WHERE id = ?";
                    $log_stmt = mysqli_prepare($conn, $log_query);
                    mysqli_stmt_bind_param($log_stmt, 'isii', $order_id, $new_status, $admin_id, $order_id);
                    mysqli_stmt_execute($log_stmt);
                }
                
                echo json_encode(['success' => true, 'message' => 'Order status updated successfully']);
            } else {
                throw new Exception('Failed to update order status');
            }
            break;
            
        case 'cancel_order':
            $order_id = intval($_POST['order_id']);
            $reason = $_POST['reason'] ?? '';
            
            // Update order status to cancelled (check if cancellation_reason column exists)
            $check_column = mysqli_query($conn, "SHOW COLUMNS FROM orders LIKE 'cancellation_reason'");
            if (mysqli_num_rows($check_column) > 0) {
                $update_query = "UPDATE orders SET status = 'cancelled', cancellation_reason = ?, updated_at = NOW() WHERE id = ?";
                $update_stmt = mysqli_prepare($conn, $update_query);
                mysqli_stmt_bind_param($update_stmt, 'si', $reason, $order_id);
            } else {
                $update_query = "UPDATE orders SET status = 'cancelled', updated_at = NOW() WHERE id = ?";
                $update_stmt = mysqli_prepare($conn, $update_query);
                mysqli_stmt_bind_param($update_stmt, 'i', $order_id);
            }
            
            if (mysqli_stmt_execute($update_stmt)) {
                // Log the cancellation (if table exists)
                $check_table = mysqli_query($conn, "SHOW TABLES LIKE 'order_status_logs'");
                if (mysqli_num_rows($check_table) > 0) {
                    $log_query = "INSERT INTO order_status_logs (order_id, old_status, new_status, changed_by, notes, changed_at) 
                                 SELECT ?, status, 'cancelled', ?, ?, NOW() FROM orders WHERE id = ?";
                    $log_stmt = mysqli_prepare($conn, $log_query);
                    mysqli_stmt_bind_param($log_stmt, 'iisi', $order_id, $admin_id, $reason, $order_id);
                    mysqli_stmt_execute($log_stmt);
                }
                
                echo json_encode(['success' => true, 'message' => 'Order cancelled successfully']);
            } else {
                throw new Exception('Failed to cancel order');
            }
            break;
            
        default:
            throw new Exception('Invalid action');
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
} finally {
    if (isset($conn)) {
        closeConnection($conn);
    }
}
?>
