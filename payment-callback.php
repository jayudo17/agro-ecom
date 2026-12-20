<?php
session_start();

// Include database connection and Paystack config
require_once 'config_files/config.php';
require_once 'config_files/paystack_config.php';
require_once 'config_files/email_config_real.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: sign-in.php?error=' . urlencode('Session expired. Please login again.'));
    exit();
}

$user_id = $_SESSION['user_id'];
$reference = isset($_GET['reference']) ? $_GET['reference'] : '';

if (empty($reference)) {
    header('Location: home.php?error=' . urlencode('Invalid payment reference'));
    exit();
}

// Verify payment with Paystack
$verification_result = verifyPaystackPayment($reference);

$conn = createConnection();

if ($verification_result['success']) {
    $payment_data = $verification_result['data'];
    
    // Check if payment was successful
    if ($payment_data['status'] === 'success') {
        // Get order ID from transaction reference or metadata
        $order_id = null;
        if (isset($payment_data['metadata']['order_id'])) {
            $order_id = $payment_data['metadata']['order_id'];
        } else {
            // Extract order ID from reference (format: order_{id}_{timestamp})
            if (preg_match('/^order_(\d+)_\d+$/', $reference, $matches)) {
                $order_id = $matches[1];
            }
        }
        
        if ($order_id) {
            // Update transaction status
            updateTransactionStatus($conn, $reference, 'success', $payment_data);
            
            // Update order status to confirmed
            $update_order_stmt = mysqli_prepare($conn, "
                UPDATE orders 
                SET status = 'confirmed', updated_at = NOW() 
                WHERE id = ? AND buyer_id = ? AND status = 'pending'
            ");
            mysqli_stmt_bind_param($update_order_stmt, "ii", $order_id, $user_id);
            $order_updated = mysqli_stmt_execute($update_order_stmt);
            $affected_rows = mysqli_affected_rows($conn);
            mysqli_stmt_close($update_order_stmt);
            
            if ($order_updated && $affected_rows > 0) {
                // Get complete order and user information for emails
                $order_details_query = "
                    SELECT o.*, o.delivery_address, o.phone_number, o.created_at as order_date,
                           buyer.first_name as buyer_first_name, buyer.last_name as buyer_last_name, buyer.email as buyer_email,
                           seller.first_name as seller_first_name, seller.last_name as seller_last_name, seller.email as seller_email
                    FROM orders o
                    JOIN users buyer ON o.buyer_id = buyer.id
                    JOIN users seller ON o.seller_id = seller.id
                    WHERE o.id = ?
                ";
                $stmt = mysqli_prepare($conn, $order_details_query);
                mysqli_stmt_bind_param($stmt, "i", $order_id);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);
                $order_details = mysqli_fetch_assoc($result);
                mysqli_stmt_close($stmt);
                
                if ($order_details) {
                    // Send notification to seller
                    $seller_notification_stmt = mysqli_prepare($conn, "
                        INSERT INTO notifications (user_id, type, title, message, order_id, created_at) 
                        VALUES (?, 'order_received', ?, ?, ?, NOW())
                    ");
                    $seller_title = "Payment Received - New Order #" . $order_id;
                    $seller_message = "Payment of ₵" . number_format($order_details['total_price'], 2) . " received from " . 
                                    $order_details['buyer_first_name'] . " " . $order_details['buyer_last_name'] . 
                                    " for order #" . $order_id . ". Please prepare the order for delivery.";
                    mysqli_stmt_bind_param($seller_notification_stmt, "issi", 
                        $order_details['seller_id'], $seller_title, $seller_message, $order_id);
                    mysqli_stmt_execute($seller_notification_stmt);
                    mysqli_stmt_close($seller_notification_stmt);
                    
                    // Send confirmation notification to buyer
                    $buyer_notification_stmt = mysqli_prepare($conn, "
                        INSERT INTO notifications (user_id, type, title, message, order_id, created_at) 
                        VALUES (?, 'order_confirmed', ?, ?, ?, NOW())
                    ");
                    $buyer_title = "Payment Successful - Order #" . $order_id;
                    $buyer_message = "Your payment of ₵" . number_format($order_details['total_price'], 2) . 
                                   " has been processed successfully. Your order is now confirmed and the seller has been notified.";
                    mysqli_stmt_bind_param($buyer_notification_stmt, "issi", 
                        $user_id, $buyer_title, $buyer_message, $order_id);
                    mysqli_stmt_execute($buyer_notification_stmt);
                    mysqli_stmt_close($buyer_notification_stmt);
                    
                    // Prepare email data
                    $order_data = array(
                        'order_id' => $order_id,
                        'total_amount' => $order_details['total_price'],
                        'delivery_address' => $order_details['delivery_address'],
                        'phone' => $order_details['phone_number'],
                        'order_date' => $order_details['order_date'],
                        'customer_name' => $order_details['buyer_first_name'] . ' ' . $order_details['buyer_last_name'],
                        'seller_name' => $order_details['seller_first_name'] . ' ' . $order_details['seller_last_name']
                    );
                    
                    // Send email to seller about new order
                    $seller_data = array(
                        'email' => $order_details['seller_email'],
                        'first_name' => $order_details['seller_first_name'],
                        'last_name' => $order_details['seller_last_name']
                    );
                    sendOrderNotification('new_order_to_seller', $order_data, $seller_data);
                    
                    // Send email to buyer about payment success
                    $buyer_data = array(
                        'email' => $order_details['buyer_email'],
                        'first_name' => $order_details['buyer_first_name'],
                        'last_name' => $order_details['buyer_last_name']
                    );
                    sendOrderNotification('payment_success_to_buyer', $order_data, $buyer_data);
                }
                
                closeConnection($conn);
                
                // Redirect to success page
                header('Location: payment-success.php?order_id=' . $order_id . '&reference=' . urlencode($reference));
                exit();
            } else {
                // Payment successful but order update failed
                updateTransactionStatus($conn, $reference, 'success', $payment_data);
                closeConnection($conn);
                header('Location: payment-success.php?order_id=' . $order_id . '&reference=' . urlencode($reference) . '&warning=order_update_failed');
                exit();
            }
        } else {
            // Could not determine order ID
            updateTransactionStatus($conn, $reference, 'failed', $payment_data);
            closeConnection($conn);
            header('Location: payment-failed.php?error=' . urlencode('Could not process order. Contact support with reference: ' . $reference));
            exit();
        }
    } else {
        // Payment was not successful
        updateTransactionStatus($conn, $reference, 'failed', $payment_data);
        closeConnection($conn);
        
        $error_message = 'Payment was not successful';
        if (isset($payment_data['gateway_response'])) {
            $error_message .= ': ' . $payment_data['gateway_response'];
        }
        
        header('Location: payment-failed.php?error=' . urlencode($error_message) . '&reference=' . urlencode($reference));
        exit();
    }
} else {
    // Payment verification failed
    updateTransactionStatus($conn, $reference, 'failed');
    closeConnection($conn);
    
    header('Location: payment-failed.php?error=' . urlencode($verification_result['message']) . '&reference=' . urlencode($reference));
    exit();
}
?>
