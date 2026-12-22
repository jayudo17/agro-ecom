<?php
// Paystack Configuration
$paystackPublicKey = getenv('PAYSTACK_PUBLIC_KEY');
$paystackSecretKey = getenv('PAYSTACK_SECRET_KEY');
define('PAYSTACK_PUBLIC_KEY', $paystackPublicKey !== false ? $paystackPublicKey : '');
define('PAYSTACK_SECRET_KEY', $paystackSecretKey !== false ? $paystackSecretKey : '');
define('PAYSTACK_BASE_URL', 'https://api.paystack.co');

// Website URLs - Use localhost for development, update when you get your domain
define('SITE_URL', 'http://localhost/farm'); // Update path to match your local setup
// TODO: Replace with actual domain URL when available (e.g., 'https://yourdomain.com')
define('PAYSTACK_CALLBACK_URL', SITE_URL . '/payment-callback.php');

// Currency
define('PAYMENT_CURRENCY', 'GHS');

/**
 * Check supported currencies for your Paystack account
 */
function checkSupportedCurrencies() {
    if (PAYSTACK_SECRET_KEY === '') {
        return ['status' => false, 'message' => 'Paystack secret key is not configured'];
    }

    $url = PAYSTACK_BASE_URL . "/country";

    $headers = [
        'Authorization: Bearer ' . PAYSTACK_SECRET_KEY,
        'Content-Type: application/json'
    ];

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);

    $response = curl_exec($ch);
    $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $result = json_decode($response, true);
    return $result;
}

/**
 * Initialize Paystack payment with dynamic currency detection
 */
function initializePaystackPaymentSafe($amount, $email, $order_id, $customer_data = []) {
    // First, try to get supported currencies
    $currencies_to_try = ['NGN', 'GHS', 'ZAR', 'KES', 'USD'];

    foreach ($currencies_to_try as $currency) {
        $result = attemptPaymentInitialization($amount, $email, $order_id, $customer_data, $currency);

        if ($result['success']) {
            return $result;
        }

        // If this specific currency failed due to currency error, try next one
        if (strpos(strtolower($result['message']), 'currency') !== false) {
            continue;
        } else {
            // If it's a different error, return it
            return $result;
        }
    }

    // If all currencies failed, return the last error
    return [
        'success' => false,
        'message' => 'No supported currency found for your Paystack account. Please contact support.'
    ];
}

/**
 * Attempt payment initialization with specific currency
 */
function attemptPaymentInitialization($amount, $email, $order_id, $customer_data, $currency) {
    if (PAYSTACK_SECRET_KEY === '') {
        return ['success' => false, 'message' => 'Paystack secret key is not configured'];
    }

    $url = PAYSTACK_BASE_URL . "/transaction/initialize";

    $data = [
        'amount' => $amount * 100, // Paystack expects amount in kobo/cents
        'email' => $email,
        'currency' => $currency,
        'reference' => 'order_' . $order_id . '_' . time(),
        'callback_url' => PAYSTACK_CALLBACK_URL,
        'metadata' => [
            'order_id' => $order_id,
            'custom_fields' => [
                [
                    'display_name' => 'Order ID',
                    'variable_name' => 'order_id',
                    'value' => $order_id
                ]
            ]
        ]
    ];

    // Add customer data if provided
    if (!empty($customer_data)) {
        $data['customer'] = $customer_data;
    }

    $headers = [
        'Authorization: Bearer ' . PAYSTACK_SECRET_KEY,
        'Content-Type: application/json'
    ];

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);

    $response = curl_exec($ch);
    $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $result = json_decode($response, true);

    if ($httpcode === 200 && $result['status'] === true) {
        return [
            'success' => true,
            'data' => $result['data'],
            'currency_used' => $currency
        ];
    } else {
        return [
            'success' => false,
            'message' => $result['message'] ?? 'Payment initialization failed',
            'currency_tried' => $currency
        ];
    }
}

/**
 * Initialize Paystack payment
 */
function initializePaystackPayment($amount, $email, $order_id, $customer_data = []) {
    if (PAYSTACK_SECRET_KEY === '') {
        return ['success' => false, 'message' => 'Paystack secret key is not configured'];
    }

    $url = PAYSTACK_BASE_URL . "/transaction/initialize";

    $data = [
        'amount' => $amount * 100, // Paystack expects amount in kobo/cents
        'email' => $email,
        'currency' => PAYMENT_CURRENCY,
        'reference' => 'order_' . $order_id . '_' . time(),
        'callback_url' => PAYSTACK_CALLBACK_URL,
        'metadata' => [
            'order_id' => $order_id,
            'custom_fields' => [
                [
                    'display_name' => 'Order ID',
                    'variable_name' => 'order_id',
                    'value' => $order_id
                ]
            ]
        ]
    ];

    // Add customer data if provided
    if (!empty($customer_data)) {
        $data['customer'] = $customer_data;
    }

    $headers = [
        'Authorization: Bearer ' . PAYSTACK_SECRET_KEY,
        'Content-Type: application/json'
    ];

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);

    $response = curl_exec($ch);
    $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $result = json_decode($response, true);

    if ($httpcode === 200 && $result['status'] === true) {
        return [
            'success' => true,
            'data' => $result['data']
        ];
    } else {
        return [
            'success' => false,
            'message' => $result['message'] ?? 'Payment initialization failed'
        ];
    }
}

/**
 * Verify Paystack payment
 */
function verifyPaystackPayment($reference) {
    if (PAYSTACK_SECRET_KEY === '') {
        return ['success' => false, 'message' => 'Paystack secret key is not configured'];
    }

    $url = PAYSTACK_BASE_URL . "/transaction/verify/" . rawurlencode($reference);

    $headers = [
        'Authorization: Bearer ' . PAYSTACK_SECRET_KEY,
        'Content-Type: application/json'
    ];

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);

    $response = curl_exec($ch);
    $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $result = json_decode($response, true);

    if ($httpcode === 200 && $result['status'] === true) {
        return [
            'success' => true,
            'data' => $result['data']
        ];
    } else {
        return [
            'success' => false,
            'message' => $result['message'] ?? 'Payment verification failed'
        ];
    }
}

/**
 * Create transaction record in database
 */
function createTransactionRecord($conn, $order_id, $reference, $amount, $status = 'pending', $paystack_data = null) {
    $stmt = mysqli_prepare($conn, "
        INSERT INTO transactions (order_id, reference, amount, status, paystack_response, created_at)
        VALUES (?, ?, ?, ?, ?, NOW())
    ");

    $paystack_json = $paystack_data ? json_encode($paystack_data) : null;
    mysqli_stmt_bind_param($stmt, "isdss", $order_id, $reference, $amount, $status, $paystack_json);

    $result = mysqli_stmt_execute($stmt);
    $transaction_id = mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);

    return $result ? $transaction_id : false;
}

/**
 * Update transaction status
 */
function updateTransactionStatus($conn, $reference, $status, $paystack_data = null) {
    $sql = "UPDATE transactions SET status = ?, updated_at = NOW()";
    $params = [$status];
    $types = "s";

    if ($paystack_data) {
        $sql .= ", paystack_response = ?";
        $params[] = json_encode($paystack_data);
        $types .= "s";
    }

    $sql .= " WHERE reference = ?";
    $params[] = $reference;
    $types .= "s";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, $types, ...$params);

    $result = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    return $result;
}
?>
