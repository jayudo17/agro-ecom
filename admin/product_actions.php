<?php
// Require admin authentication
require_once 'admin_config.php';
$admin_id = requireAdmin();

header('Content-Type: application/json');

// Handle AJAX requests for product actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    $product_id = intval($_POST['product_id'] ?? 0);
    $notes = $_POST['notes'] ?? '';
    
    if ($product_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid product ID']);
        exit;
    }
    
    switch ($action) {
        case 'approve':
            $success = approveProduct($product_id, $admin_id, $notes);
            echo json_encode([
                'success' => $success,
                'message' => $success ? 'Product approved successfully' : 'Failed to approve product'
            ]);
            break;
            
        case 'reject':
            if (empty(trim($notes))) {
                echo json_encode(['success' => false, 'message' => 'Rejection reason is required']);
                exit;
            }
            
            $success = rejectProduct($product_id, $admin_id, $notes);
            echo json_encode([
                'success' => $success,
                'message' => $success ? 'Product rejected successfully' : 'Failed to reject product'
            ]);
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            break;
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>
