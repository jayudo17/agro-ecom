<?php
// Real Email System - Sends actual emails using PHPMailer
// This version sends real emails to users

// Email Configuration
define('FROM_EMAIL', 'farm2doorshopping@gmail.com');
define('FROM_NAME', 'Farm2Door Platform');
if (!defined('SITE_URL')) {
    define('SITE_URL', 'http://localhost/farm');
}

// Gmail SMTP Configuration
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
$smtpUsername = getenv('SMTP_USERNAME');
$smtpPassword = getenv('SMTP_PASSWORD');
define('SMTP_USERNAME', $smtpUsername !== false ? $smtpUsername : '');
define('SMTP_PASSWORD', $smtpPassword !== false ? $smtpPassword : '');

/**
 * Send actual email using PHPMailer-like functionality
 */
function sendRealEmail($to_email, $to_name, $subject, $html_body) {
    try {
        // Create log entry
        logEmailAttempt($to_email, $subject, true, "Attempting to send real email");

        // Use PHPMailer approach with SMTP
        $result = sendEmailViaSMTP($to_email, $to_name, $subject, $html_body);

        if ($result) {
            logEmailAttempt($to_email, $subject, true, "Email sent successfully");
            return true;
        } else {
            // Fallback: save to file and log the attempt
            logEmailAttempt($to_email, $subject, false, "SMTP failed, saved to file as backup");
            saveEmailToFile($to_email, $to_name, $subject, $html_body);
            return false;
        }
    } catch (Exception $e) {
        logEmailAttempt($to_email, $subject, false, "Error: " . $e->getMessage());
        // Save to file as backup
        saveEmailToFile($to_email, $to_name, $subject, $html_body);
        return false;
    }
}

/**
 * Send email using SMTP with proper authentication
 */
function sendEmailViaSMTP($to_email, $to_name, $subject, $html_body) {
    try {
        if (SMTP_USERNAME === '' || SMTP_PASSWORD === '') {
            throw new Exception("SMTP_USERNAME and SMTP_PASSWORD must be configured");
        }

        // Create socket connection to Gmail SMTP
        $smtp = fsockopen(SMTP_HOST, SMTP_PORT, $errno, $errstr, 30);
        if (!$smtp) {
            throw new Exception("Could not connect to SMTP server: $errstr ($errno)");
        }

        // Set timeout
        stream_set_timeout($smtp, 30);

        // Read welcome message
        $response = fgets($smtp, 512);
        if (substr($response, 0, 3) != '220') {
            throw new Exception("SMTP Error: $response");
        }

        // Send EHLO
        fputs($smtp, "EHLO " . $_SERVER['SERVER_NAME'] . "\r\n");
        $response = fgets($smtp, 512);

        // Read all EHLO responses
        while ($response && substr($response, 3, 1) == '-') {
            $response = fgets($smtp, 512);
        }

        // Start TLS
        fputs($smtp, "STARTTLS\r\n");
        $response = fgets($smtp, 512);
        if (substr($response, 0, 3) != '220') {
            throw new Exception("STARTTLS failed: $response");
        }

        // Enable encryption
        if (!stream_socket_enable_crypto($smtp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
            throw new Exception("Failed to enable TLS encryption");
        }

        // Send EHLO again after TLS
        fputs($smtp, "EHLO " . $_SERVER['SERVER_NAME'] . "\r\n");
        $response = fgets($smtp, 512);

        // Read all EHLO responses
        while ($response && substr($response, 3, 1) == '-') {
            $response = fgets($smtp, 512);
        }

        // Authenticate
        fputs($smtp, "AUTH LOGIN\r\n");
        $response = fgets($smtp, 512);
        if (substr($response, 0, 3) != '334') {
            throw new Exception("AUTH LOGIN failed: $response");
        }

        // Send username
        fputs($smtp, base64_encode(SMTP_USERNAME) . "\r\n");
        $response = fgets($smtp, 512);
        if (substr($response, 0, 3) != '334') {
            throw new Exception("Username authentication failed: $response");
        }

        // Send password
        fputs($smtp, base64_encode(SMTP_PASSWORD) . "\r\n");
        $response = fgets($smtp, 512);
        if (substr($response, 0, 3) != '235') {
            throw new Exception("Password authentication failed: $response");
        }

        // Send MAIL FROM
        fputs($smtp, "MAIL FROM: <" . FROM_EMAIL . ">\r\n");
        $response = fgets($smtp, 512);
        if (substr($response, 0, 3) != '250') {
            throw new Exception("MAIL FROM failed: $response");
        }

        // Send RCPT TO
        fputs($smtp, "RCPT TO: <$to_email>\r\n");
        $response = fgets($smtp, 512);
        if (substr($response, 0, 3) != '250') {
            throw new Exception("RCPT TO failed: $response");
        }

        // Send DATA
        fputs($smtp, "DATA\r\n");
        $response = fgets($smtp, 512);
        if (substr($response, 0, 3) != '354') {
            throw new Exception("DATA command failed: $response");
        }

        // Prepare email headers
        $headers = "From: " . FROM_NAME . " <" . FROM_EMAIL . ">\r\n";
        $headers .= "To: $to_name <$to_email>\r\n";
        $headers .= "Subject: $subject\r\n";
        $headers .= "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
        $headers .= "Content-Transfer-Encoding: 8bit\r\n";
        $headers .= "Date: " . date('r') . "\r\n";
        $headers .= "Message-ID: <" . uniqid() . "@farm2door.com>\r\n";
        $headers .= "\r\n";

        // Send email content
        fputs($smtp, $headers . $html_body . "\r\n.\r\n");
        $response = fgets($smtp, 512);
        if (substr($response, 0, 3) != '250') {
            throw new Exception("Email sending failed: $response");
        }

        // Send QUIT
        fputs($smtp, "QUIT\r\n");
        fclose($smtp);

        return true;

    } catch (Exception $e) {
        if (isset($smtp) && $smtp) {
            fclose($smtp);
        }
        throw $e;
    }
}

/**
 * Alternative: Use PHP's built-in mail function with proper configuration
 */
function sendEmailWithPHPMail($to_email, $to_name, $subject, $html_body) {
    try {
        // Configure PHP for Gmail (this might work on some servers)
        ini_set('SMTP', SMTP_HOST);
        ini_set('smtp_port', SMTP_PORT);
        ini_set('sendmail_from', FROM_EMAIL);

        // Prepare headers
        $headers = array();
        $headers[] = 'MIME-Version: 1.0';
        $headers[] = 'Content-Type: text/html; charset=UTF-8';
        $headers[] = 'From: ' . FROM_NAME . ' <' . FROM_EMAIL . '>';
        $headers[] = 'Reply-To: ' . FROM_EMAIL;
        $headers[] = 'X-Mailer: Farm2Door Platform';

        // Send email
        return mail($to_email, $subject, $html_body, implode("\r\n", $headers));

    } catch (Exception $e) {
        return false;
    }
}

/**
 * Save email to file as backup (same as before)
 */
function saveEmailToFile($to_email, $to_name, $subject, $html_body) {
    try {
        $email_dir = dirname(__FILE__) . '/../logs/emails/';
        if (!file_exists($email_dir)) {
            mkdir($email_dir, 0755, true);
        }

        $timestamp = date('Y-m-d_H-i-s');
        $filename = $email_dir . 'email_' . $timestamp . '_' . md5($to_email . $subject) . '.html';

        $email_content = "
        <!DOCTYPE html>
        <html>
        <head>
            <title>📧 Email Backup - $subject</title>
            <meta charset='UTF-8'>
            <style>
                .backup-notice { background: #fef3c7; border: 1px solid #f59e0b; padding: 15px; margin: 20px 0; border-radius: 5px; color: #92400e; }
                body { font-family: Arial, sans-serif; margin: 20px; }
            </style>
        </head>
        <body>
            <div class='backup-notice'>
                <strong>📧 Email Backup Copy</strong><br>
                <strong>To:</strong> $to_email ($to_name)<br>
                <strong>Subject:</strong> $subject<br>
                <strong>Date:</strong> " . date('Y-m-d H:i:s') . "<br>
                <em>This is a backup copy. The actual email was attempted to be sent via SMTP.</em>
            </div>
            <hr>
            $html_body
        </body>
        </html>";

        file_put_contents($filename, $email_content);
        return true;

    } catch (Exception $e) {
        return false;
    }
}

/**
 * Log email attempts with detailed information
 */
function logEmailAttempt($to_email, $subject, $success, $note = '') {
    $status = $success ? 'SUCCESS' : 'FAILED';
    $log_entry = date('Y-m-d H:i:s') . " - TO: $to_email - SUBJECT: $subject - STATUS: $status";
    if ($note) {
        $log_entry .= " - NOTE: $note";
    }
    $log_entry .= "\n";

    $log_file = dirname(__FILE__) . '/../logs/email_log.txt';

    $log_dir = dirname($log_file);
    if (!file_exists($log_dir)) {
        mkdir($log_dir, 0755, true);
    }

    file_put_contents($log_file, $log_entry, FILE_APPEND | LOCK_EX);
}

/**
 * Load email template (same as before)
 */
function loadEmailTemplate($template_name, $variables = array()) {
    // Use built-in template since we don't have external template files
    return getBasicTemplate($variables);
}

/**
 * Beautiful email template
 */
function getBasicTemplate($variables) {
    $html = '
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>' . ($variables['subject'] ?? 'Farm2Door Notification') . '</title>
        <style>
            body {
                font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
                line-height: 1.6;
                color: #374151;
                margin: 0;
                padding: 20px;
                background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
            }
            .email-container {
                max-width: 600px;
                margin: 0 auto;
                background: white;
                border-radius: 15px;
                box-shadow: 0 10px 30px rgba(0,0,0,0.1);
                overflow: hidden;
            }
            .header {
                background: linear-gradient(135deg, #16a34a 0%, #22c55e 100%);
                color: white;
                text-align: center;
                padding: 30px 20px;
            }
            .logo {
                font-size: 28px;
                font-weight: 700;
                margin-bottom: 8px;
                text-shadow: 0 2px 4px rgba(0,0,0,0.1);
            }
            .tagline {
                font-size: 14px;
                opacity: 0.9;
                margin: 0;
            }
            .content {
                padding: 40px 30px;
            }
            .btn {
                display: inline-block;
                padding: 14px 28px;
                background: linear-gradient(135deg, #16a34a 0%, #22c55e 100%);
                color: white;
                text-decoration: none;
                border-radius: 8px;
                font-weight: 600;
                box-shadow: 0 4px 12px rgba(22, 163, 74, 0.3);
            }
            .footer {
                background: #f8fafc;
                border-top: 1px solid #e5e7eb;
                padding: 25px 30px;
                text-align: center;
                color: #6b7280;
                font-size: 14px;
            }
            .footer a {
                color: #16a34a;
                text-decoration: none;
                font-weight: 500;
            }
        </style>
    </head>
    <body>
        <div class="email-container">
            <div class="header">
                <div class="logo">🌱 FARM2DOOR</div>
                <p class="tagline">Fresh Farm Products Delivered to Your Door</p>
            </div>
            <div class="content">
                {{content}}
            </div>
            <div class="footer">
                <p style="margin: 0 0 10px 0;"><strong>Thank you for choosing Farm2Door!</strong></p>
                <p style="margin: 0;">
                    <a href="' . SITE_URL . '">Visit Our Website</a> |
                    <a href="mailto:' . FROM_EMAIL . '">Contact Support</a>
                </p>
            </div>
        </div>
    </body>
    </html>';

    return $html;
}

/**
 * Send order notification emails (updated to use real email function)
 */
function sendOrderNotification($type, $order_data, $user_data) {
    switch ($type) {
        case 'new_order_to_seller':
            return sendNewOrderToSeller($order_data, $user_data);
        case 'payment_success_to_buyer':
            return sendPaymentSuccessToBuyer($order_data, $user_data);
        case 'order_confirmed_to_buyer':
            return sendOrderConfirmedToBuyer($order_data, $user_data);
        case 'order_shipped_to_buyer':
            return sendOrderShippedToBuyer($order_data, $user_data);
        case 'order_delivered_to_buyer':
            return sendOrderDeliveredToBuyer($order_data, $user_data);
        default:
            return false;
    }
}

// All notification functions using sendRealEmail instead of sendEmailDev
function sendNewOrderToSeller($order_data, $seller_data) {
    $subject = "🎉 New Order Received - Order #" . $order_data['order_id'];

    $content = "
        <h2 style='color: #16a34a; margin-top: 0;'>🎉 New Order Received!</h2>
        <p>Hello " . htmlspecialchars($seller_data['first_name']) . ",</p>
        <p>Congratulations! You have received a new order from a customer.</p>

        <div style='background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px; padding: 20px; margin: 20px 0;'>
            <h3 style='color: #166534; margin-top: 0;'>📦 Order Details</h3>
            <p><strong>Order ID:</strong> #" . $order_data['order_id'] . "</p>
            <p><strong>Customer:</strong> " . htmlspecialchars($order_data['customer_name']) . "</p>
            <p><strong>Total Amount:</strong> ₵" . number_format($order_data['total_amount'], 2) . "</p>
            <p><strong>Delivery Address:</strong> " . htmlspecialchars($order_data['delivery_address']) . "</p>
            <p><strong>Phone:</strong> " . htmlspecialchars($order_data['phone']) . "</p>
        </div>

        <p style='text-align: center;'>
            <a href='" . SITE_URL . "/seller-shop-orders.php' class='btn'>📋 View Order Details</a>
        </p>
    ";

    $variables = array('subject' => $subject, 'content' => $content);
    $html_body = loadEmailTemplate('order_notification', $variables);

    return sendRealEmail($seller_data['email'], $seller_data['first_name'] . ' ' . $seller_data['last_name'], $subject, $html_body);
}

function sendPaymentSuccessToBuyer($order_data, $buyer_data) {
    $subject = "✅ Payment Successful - Order #" . $order_data['order_id'];

    $content = "
        <h2 style='color: #16a34a; margin-top: 0;'>✅ Payment Successful!</h2>
        <p>Hello " . htmlspecialchars($buyer_data['first_name']) . ",</p>
        <p>Your payment has been processed successfully and your order is confirmed!</p>

        <div style='background: #f0fdf4; border-left: 4px solid #16a34a; border-radius: 8px; padding: 20px; margin: 20px 0;'>
            <h3 style='color: #166534; margin-top: 0;'>💳 Payment Confirmation</h3>
            <p><strong>Order ID:</strong> #" . $order_data['order_id'] . "</p>
            <p><strong>Amount Paid:</strong> ₵" . number_format($order_data['total_amount'], 2) . "</p>
            <p><strong>Status:</strong> Confirmed</p>
        </div>

        <p style='text-align: center;'>
            <a href='" . SITE_URL . "/my-orders.php' class='btn'>📱 Track Your Order</a>
        </p>
    ";

    $variables = array('subject' => $subject, 'content' => $content);
    $html_body = loadEmailTemplate('payment_confirmation', $variables);

    return sendRealEmail($buyer_data['email'], $buyer_data['first_name'] . ' ' . $buyer_data['last_name'], $subject, $html_body);
}

function sendOrderConfirmedToBuyer($order_data, $buyer_data) {
    $subject = "📦 Order Confirmed - Being Prepared! #" . $order_data['order_id'];

    $content = "
        <h2 style='color: #16a34a; margin-top: 0;'>📦 Order Confirmed!</h2>
        <p>Hello " . htmlspecialchars($buyer_data['first_name']) . ",</p>
        <p>Your order has been confirmed by the seller and is being prepared for delivery.</p>

        <div style='background: #f0fdf4; border-left: 4px solid #16a34a; border-radius: 8px; padding: 20px; margin: 20px 0;'>
            <h3 style='color: #166534; margin-top: 0;'>📋 Order Update</h3>
            <p><strong>Order ID:</strong> #" . $order_data['order_id'] . "</p>
            <p><strong>Status:</strong> Confirmed & Being Prepared</p>
        </div>

        <p style='text-align: center;'>
            <a href='" . SITE_URL . "/my-orders.php' class='btn'>📱 Track Your Order</a>
        </p>
    ";

    $variables = array('subject' => $subject, 'content' => $content);
    $html_body = loadEmailTemplate('order_update', $variables);

    return sendRealEmail($buyer_data['email'], $buyer_data['first_name'] . ' ' . $buyer_data['last_name'], $subject, $html_body);
}

function sendOrderShippedToBuyer($order_data, $buyer_data) {
    $subject = "🚚 Order Shipped - On the Way! #" . $order_data['order_id'];

    $content = "
        <h2 style='color: #16a34a; margin-top: 0;'>🚚 Order Shipped!</h2>
        <p>Hello " . htmlspecialchars($buyer_data['first_name']) . ",</p>
        <p>Your order has been shipped and is on its way to you.</p>

        <div style='background: #fffbeb; border-left: 4px solid #f59e0b; border-radius: 8px; padding: 20px; margin: 20px 0;'>
            <h3 style='color: #92400e; margin-top: 0;'>🚛 Shipping Information</h3>
            <p><strong>Order ID:</strong> #" . $order_data['order_id'] . "</p>
            <p><strong>Status:</strong> Shipped</p>
            <p><strong>Delivery Address:</strong> " . htmlspecialchars($order_data['delivery_address']) . "</p>
        </div>

        <p style='text-align: center;'>
            <a href='" . SITE_URL . "/my-orders.php' class='btn'>📱 Track Your Order</a>
        </p>
    ";

    $variables = array('subject' => $subject, 'content' => $content);
    $html_body = loadEmailTemplate('shipping_notification', $variables);

    return sendRealEmail($buyer_data['email'], $buyer_data['first_name'] . ' ' . $buyer_data['last_name'], $subject, $html_body);
}

function sendOrderDeliveredToBuyer($order_data, $buyer_data) {
    $subject = "🎉 Order Delivered - Please Confirm! #" . $order_data['order_id'];

    $content = "
        <h2 style='color: #16a34a; margin-top: 0;'>🎉 Order Delivered!</h2>
        <p>Hello " . htmlspecialchars($buyer_data['first_name']) . ",</p>
        <p>Your order has been delivered! We hope you're satisfied with your purchase.</p>

        <div style='background: #ecfdf5; border-left: 4px solid #10b981; border-radius: 8px; padding: 20px; margin: 20px 0;'>
            <h3 style='color: #047857; margin-top: 0;'>📦 Delivery Confirmation</h3>
            <p><strong>Order ID:</strong> #" . $order_data['order_id'] . "</p>
            <p><strong>Status:</strong> Delivered</p>
        </div>

        <p style='text-align: center;'>
            <a href='" . SITE_URL . "/my-orders.php' class='btn'>✅ Confirm Delivery</a>
        </p>
    ";

    $variables = array('subject' => $subject, 'content' => $content);
    $html_body = loadEmailTemplate('delivery_notification', $variables);

    return sendRealEmail($buyer_data['email'], $buyer_data['first_name'] . ' ' . $buyer_data['last_name'], $subject, $html_body);
}
?>
