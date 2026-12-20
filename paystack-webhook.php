<?php
// Paystack Webhook Handler
// This file handles webhook notifications from Paystack for additional security

require_once 'config_files/config.php';
require_once 'config_files/paystack_config.php';
require_once 'config_files/email_config_real.php';

// Verify webhook signature (optional but recommended for production)
function verifyWebhookSignature($payload, $signature) {
    $computed_signature = hash_hmac('sha512', $payload, PAYSTACK_SECRET_KEY);
    return hash_equals($signature, $computed_signature);
}

// Get the payload
$payload = file_get_contents('php://input');
$signature = $_SERVER['HTTP_X_PAYSTACK_SIGNATURE'] ?? '';

// Log webhook for debugging (remove in production)
error_log("Paystack Webhook: " . $payload);

// Verify signature if provided
if ($signature && !verifyWebhookSignature($payload, $signature)) {
    http_response_code(400);
    exit('Invalid signature');
}

// Parse the payload
$event = json_decode($payload, true);

if (!$event || !isset($event['event'])) {
    http_response_code(400);
    exit('Invalid payload');
}

$conn = createConnection();

// Handle different event types
switch ($event['event']) {
    case 'charge.success':
        handleSuccessfulCharge($conn, $event['data']);
        break;
        
    case 'charge.failed':
        handleFailedCharge($conn, $event['data']);
        break;
        
    default:
        // Log unknown events
        error_log("Unknown Paystack event: " . $event['event']);
        break;
}

closeConnection($conn);

// Respond to Paystack
http_response_code(200);
echo 'OK';

function handleSuccessfulCharge($conn, $data) {
    $reference = $data['reference'];
    $status = $data['status'];
    
    if ($status !== 'success') {
        return;
    }
    
    // Update transaction status if not already updated
    $check_stmt = mysqli_prepare($conn, "SELECT status FROM transactions WHERE reference = ?");
    mysqli_stmt_bind_param($check_stmt, "s", $reference);
    mysqli_stmt_execute($check_stmt);
    $result = mysqli_stmt_get_result($check_stmt);
    $transaction = mysqli_fetch_assoc($result);
    mysqli_stmt_close($check_stmt);
    
    if ($transaction && $transaction['status'] === 'pending') {
        // Update transaction status
        updateTransactionStatus($conn, $reference, 'success', $data);
        
        // Get order ID from reference
        if (preg_match('/^order_(\d+)_\d+$/', $reference, $matches)) {
            $order_id = $matches[1];
            
            // Update order status if still pending
            $update_order_stmt = mysqli_prepare($conn, "
                UPDATE orders 
                SET status = 'confirmed', updated_at = NOW() 
                WHERE id = ? AND status = 'pending'
            ");
            mysqli_stmt_bind_param($update_order_stmt, "i", $order_id);
            $order_updated = mysqli_stmt_execute($update_order_stmt);
            $affected_rows = mysqli_affected_rows($conn);
            mysqli_stmt_close($update_order_stmt);
            
            // If order was updated, send email notifications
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
            }
        }
    }
}

function handleFailedCharge($conn, $data) {
    $reference = $data['reference'];
    
    // Update transaction status
    updateTransactionStatus($conn, $reference, 'failed', $data);
}
?>
