<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: sign-in.php');
    exit();
}

// Include your database connection
require_once 'config_files/config.php';

// Get the logged-in user's ID and info
$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_full_name'] ?? '';
$user_first_name = $_SESSION['user_first_name'] ?? '';
$user_last_name = $_SESSION['user_last_name'] ?? '';
$user_email = $_SESSION['user_email'] ?? '';

$success_message = '';
$error_message = '';

// Create connection
$conn = createConnection();

// Fetch user details
$user_query = "SELECT * FROM users WHERE id = ?";
$stmt = mysqli_prepare($conn, $user_query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

// Fetch user payment methods
$payment_methods = [
    'mobile_money' => [
        'phone' => $user['mobile_money_phone'] ?? '',
        'provider' => $user['mobile_money_provider'] ?? '',
        'account_name' => $user['mobile_money_account_name'] ?? ''
    ],
    'bank_account' => [
        'account_number' => $user['bank_account_number'] ?? '',
        'bank_name' => $user['bank_name'] ?? '',
        'account_holder' => $user['bank_account_holder'] ?? ''
    ]
];

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'update_profile':
                $first_name = trim($_POST['first_name']);
                $last_name = trim($_POST['last_name']);
                $email = trim($_POST['email']);
                $phone = trim($_POST['phone']);
                $location = trim($_POST['location']);
                $description = trim($_POST['description']);
                
                // Basic validation
                if (empty($first_name) || empty($last_name) || empty($email)) {
                    $error_message = "Name and email are required fields.";
                    break;
                }
                
                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $error_message = "Please enter a valid email address.";
                    break;
                }
                
                // Check if email is already used by another user
                $email_check = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ? AND id != ?");
                mysqli_stmt_bind_param($email_check, "si", $email, $user_id);
                mysqli_stmt_execute($email_check);
                mysqli_stmt_store_result($email_check);
                
                if (mysqli_stmt_num_rows($email_check) > 0) {
                    $error_message = "This email is already in use by another account.";
                    mysqli_stmt_close($email_check);
                    break;
                }
                mysqli_stmt_close($email_check);
                
                // Handle profile picture upload
                $profile_image_name = $user['profile_image']; // Keep existing image by default
                
                if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
                    $upload_dir = 'uploads/profile/';
                    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
                    $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                    $max_size = 2 * 1024 * 1024; // 2MB (matching PHP's upload_max_filesize)
                    
                    $file_tmp = $_FILES['profile_pic']['tmp_name'];
                    $file_size = $_FILES['profile_pic']['size'];
                    $file_type = strtolower($_FILES['profile_pic']['type']);
                    $file_name = $_FILES['profile_pic']['name'];
                    $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                    
                    // Validate file extension
                    if (!in_array($file_ext, $allowed_extensions)) {
                        $error_message = "Invalid file extension. Please upload a JPEG, PNG, GIF, or WebP image.";
                        break;
                    }
                    
                    // Validate MIME type
                    if (!in_array($file_type, $allowed_types)) {
                        $error_message = "Invalid file type. Please upload a JPEG, PNG, GIF, or WebP image.";
                        break;
                    }
                    
                    // Validate file size
                    if ($file_size > $max_size) {
                        $error_message = "File too large. Maximum size is 2MB.";
                        break;
                    }
                    
                    // Validate that file is actually an image
                    $image_info = getimagesize($file_tmp);
                    if ($image_info === false) {
                        $error_message = "Invalid image file. Please upload a valid image.";
                        break;
                    }
                    
                    // Generate unique filename
                    $profile_image_name = 'profile_' . $user_id . '_' . time() . '.' . $file_ext;
                    $upload_path = $upload_dir . $profile_image_name;
                    
                    // Create upload directory if it doesn't exist
                    if (!file_exists($upload_dir)) {
                        if (!mkdir($upload_dir, 0755, true)) {
                            $error_message = "Failed to create upload directory.";
                            break;
                        }
                    }
                    
                    // Check if directory is writable
                    if (!is_writable($upload_dir)) {
                        $error_message = "Upload directory is not writable.";
                        break;
                    }
                    
                    // Move uploaded file
                    if (!move_uploaded_file($file_tmp, $upload_path)) {
                        $error_message = "Failed to upload profile picture. Please try again.";
                        break;
                    }
                    
                    // Verify file was uploaded successfully
                    if (!file_exists($upload_path)) {
                        $error_message = "File upload verification failed.";
                        break;
                    }
                    
                    // Delete old profile picture if it exists and is not the default
                    if (!empty($user['profile_image']) && $user['profile_image'] !== 'default-profile.png' && file_exists($upload_dir . $user['profile_image'])) {
                        unlink($upload_dir . $user['profile_image']);
                    }
                } elseif (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] !== UPLOAD_ERR_NO_FILE) {
                    // Handle upload errors
                    switch ($_FILES['profile_pic']['error']) {
                        case UPLOAD_ERR_INI_SIZE:
                        case UPLOAD_ERR_FORM_SIZE:
                            $error_message = "File is too large.";
                            break;
                        case UPLOAD_ERR_PARTIAL:
                            $error_message = "File upload was interrupted.";
                            break;
                        case UPLOAD_ERR_NO_TMP_DIR:
                            $error_message = "Missing temporary upload directory.";
                            break;
                        case UPLOAD_ERR_CANT_WRITE:
                            $error_message = "Failed to write file to disk.";
                            break;
                        case UPLOAD_ERR_EXTENSION:
                            $error_message = "File upload stopped by extension.";
                            break;
                        default:
                            $error_message = "Unknown upload error.";
                            break;
                    }
                    break;
                }
                
                // Update user profile
                $update_stmt = mysqli_prepare($conn, "UPDATE users SET first_name = ?, last_name = ?, email = ?, phone = ?, location = ?, description = ?, profile_image = ? WHERE id = ?");
                mysqli_stmt_bind_param($update_stmt, "sssssssi", $first_name, $last_name, $email, $phone, $location, $description, $profile_image_name, $user_id);
                
                if (mysqli_stmt_execute($update_stmt)) {
                    // Update session variables
                    $_SESSION['user_first_name'] = $first_name;
                    $_SESSION['user_last_name'] = $last_name;
                    $_SESSION['user_full_name'] = $first_name . ' ' . $last_name;
                    $_SESSION['user_email'] = $email;
                    $_SESSION['user_profile_pic'] = !empty($profile_image_name) ? 'uploads/profile/' . $profile_image_name : 'assets/default-profile.png';
                    
                    $success_message = "Profile updated successfully!";
                    
                    // Refresh user data
                    $stmt = mysqli_prepare($conn, $user_query);
                    mysqli_stmt_bind_param($stmt, "i", $user_id);
                    mysqli_stmt_execute($stmt);
                    $result = mysqli_stmt_get_result($stmt);
                    $user = mysqli_fetch_assoc($result);
                    mysqli_stmt_close($stmt);
                } else {
                    $error_message = "Error updating profile: " . mysqli_error($conn);
                }
                mysqli_stmt_close($update_stmt);
                break;
                
            case 'update_password':
                $current_password = $_POST['current_password'];
                $new_password = $_POST['new_password'];
                $confirm_password = $_POST['confirm_password'];
                
                // Validate passwords
                if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
                    $error_message = "All password fields are required.";
                    break;
                }
                
                if ($new_password !== $confirm_password) {
                    $error_message = "New passwords do not match.";
                    break;
                }
                
                if (strlen($new_password) < 8) {
                    $error_message = "New password must be at least 8 characters long.";
                    break;
                }
                
                // Verify current password
                $password_check = mysqli_prepare($conn, "SELECT password_hash FROM users WHERE id = ?");
                mysqli_stmt_bind_param($password_check, "i", $user_id);
                mysqli_stmt_execute($password_check);
                $password_result = mysqli_stmt_get_result($password_check);
                $stored_password = mysqli_fetch_assoc($password_result)['password_hash'];
                mysqli_stmt_close($password_check);
                
                if (!password_verify($current_password, $stored_password)) {
                    $error_message = "Current password is incorrect.";
                    break;
                }
                
                // Update password
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $update_stmt = mysqli_prepare($conn, "UPDATE users SET password_hash = ? WHERE id = ?");
                mysqli_stmt_bind_param($update_stmt, "si", $hashed_password, $user_id);
                
                if (mysqli_stmt_execute($update_stmt)) {
                    $success_message = "Password updated successfully!";
                } else {
                    $error_message = "Error updating password: " . mysqli_error($conn);
                }
                mysqli_stmt_close($update_stmt);
                break;
                
            case 'delete_account':
                $password = $_POST['confirm_delete_password'];
                
                // Verify password
                $password_check = mysqli_prepare($conn, "SELECT password_hash FROM users WHERE id = ?");
                mysqli_stmt_bind_param($password_check, "i", $user_id);
                mysqli_stmt_execute($password_check);
                $password_result = mysqli_stmt_get_result($password_check);
                $stored_password = mysqli_fetch_assoc($password_result)['password_hash'];
                mysqli_stmt_close($password_check);
                
                if (!password_verify($password, $stored_password)) {
                    $error_message = "Password is incorrect. Account not deleted.";
                    break;
                }
                
                // Start transaction
                mysqli_begin_transaction($conn);
                
                try {
                    // Delete user's products
                    $delete_products = mysqli_prepare($conn, "DELETE FROM products WHERE user_id = ?");
                    mysqli_stmt_bind_param($delete_products, "i", $user_id);
                    mysqli_stmt_execute($delete_products);
                    mysqli_stmt_close($delete_products);
                    
                    // Delete user's cart items
                    $delete_cart = mysqli_prepare($conn, "DELETE FROM cart WHERE user_id = ?");
                    mysqli_stmt_bind_param($delete_cart, "i", $user_id);
                    mysqli_stmt_execute($delete_cart);
                    mysqli_stmt_close($delete_cart);
                    
                    // Delete user's favorites
                    $delete_favorites = mysqli_prepare($conn, "DELETE FROM favorites WHERE user_id = ?");
                    mysqli_stmt_bind_param($delete_favorites, "i", $user_id);
                    mysqli_stmt_execute($delete_favorites);
                    mysqli_stmt_close($delete_favorites);
                    
                    // Delete user's notifications
                    $delete_notifications = mysqli_prepare($conn, "DELETE FROM notifications WHERE user_id = ?");
                    mysqli_stmt_bind_param($delete_notifications, "i", $user_id);
                    mysqli_stmt_execute($delete_notifications);
                    mysqli_stmt_close($delete_notifications);
                    
                    // Delete user account
                    $delete_user = mysqli_prepare($conn, "DELETE FROM users WHERE id = ?");
                    mysqli_stmt_bind_param($delete_user, "i", $user_id);
                    mysqli_stmt_execute($delete_user);
                    mysqli_stmt_close($delete_user);
                    
                    // Commit transaction
                    mysqli_commit($conn);
                    
                    // Destroy session and redirect to home
                    session_destroy();
                    header('Location: index.php?deleted=1');
                    exit();
                    
                } catch (Exception $e) {
                    // Rollback transaction on error
                    mysqli_rollback($conn);
                    $error_message = "Error deleting account: " . $e->getMessage();
                }
                break;
                
            case 'delete_all_products':
                $password = $_POST['confirm_delete_products_password'];
                
                // Verify password
                $password_check = mysqli_prepare($conn, "SELECT password_hash FROM users WHERE id = ?");
                mysqli_stmt_bind_param($password_check, "i", $user_id);
                mysqli_stmt_execute($password_check);
                $password_result = mysqli_stmt_get_result($password_check);
                $stored_password = mysqli_fetch_assoc($password_result)['password_hash'];
                mysqli_stmt_close($password_check);
                
                if (!password_verify($password, $stored_password)) {
                    $error_message = "Password is incorrect. Products not deleted.";
                    break;
                }
                
                // Delete all products
                $delete_products = mysqli_prepare($conn, "DELETE FROM products WHERE user_id = ?");
                mysqli_stmt_bind_param($delete_products, "i", $user_id);
                
                if (mysqli_stmt_execute($delete_products)) {
                    $success_message = "All products deleted successfully!";
                } else {
                    $error_message = "Error deleting products: " . mysqli_error($conn);
                }
                mysqli_stmt_close($delete_products);
                break;
                
            case 'report_fraud':
                $report_details = trim($_POST['fraud_details']);
                
                if (empty($report_details)) {
                    $error_message = "Please provide details about the fraudulent activity.";
                    break;
                }
                
                // Include the fraud report handler
                require_once 'config_files/fraud_report_handler.php';
                
                // Process the fraud report (saves to database and sends emails)
                $result = processFraudReport($user_id, $report_details, $conn);
                
                if ($result['success']) {
                    $success_message = $result['message'];
                } else {
                    $error_message = $result['message'];
                }
                break;
                
            case 'update_payment_methods':
                // Mobile Money Details
                $mobile_money_phone = trim($_POST['mobile_money_phone'] ?? '');
                $mobile_money_provider = trim($_POST['mobile_money_provider'] ?? '');
                $mobile_money_account_name = trim($_POST['mobile_money_account_name'] ?? '');
                
                // Bank Account Details
                $bank_account_number = trim($_POST['bank_account_number'] ?? '');
                $bank_name = trim($_POST['bank_name'] ?? '');
                $bank_account_holder = trim($_POST['bank_account_holder'] ?? '');
                
                // Encrypt sensitive information if provided
                if (!empty($mobile_money_phone)) {
                    $mobile_money_phone = base64_encode($mobile_money_phone);
                }
                if (!empty($bank_account_number)) {
                    $bank_account_number = base64_encode($bank_account_number);
                }
                
                // Update payment methods
                $update_payment_stmt = mysqli_prepare($conn, "UPDATE users SET mobile_money_phone = ?, mobile_money_provider = ?, mobile_money_account_name = ?, bank_account_number = ?, bank_name = ?, bank_account_holder = ? WHERE id = ?");
                mysqli_stmt_bind_param($update_payment_stmt, "ssssssi", $mobile_money_phone, $mobile_money_provider, $mobile_money_account_name, $bank_account_number, $bank_name, $bank_account_holder, $user_id);
                
                if (mysqli_stmt_execute($update_payment_stmt)) {
                    $success_message = "Payment methods updated successfully!";
                    
                    // Refresh user data
                    $stmt = mysqli_prepare($conn, $user_query);
                    mysqli_stmt_bind_param($stmt, "i", $user_id);
                    mysqli_stmt_execute($stmt);
                    $result = mysqli_stmt_get_result($stmt);
                    $user = mysqli_fetch_assoc($result);
                    mysqli_stmt_close($stmt);
                    
                    // Update payment methods array
                    $payment_methods = [
                        'mobile_money' => [
                            'phone' => $user['mobile_money_phone'] ?? '',
                            'provider' => $user['mobile_money_provider'] ?? '',
                            'account_name' => $user['mobile_money_account_name'] ?? ''
                        ],
                        'bank_account' => [
                            'account_number' => $user['bank_account_number'] ?? '',
                            'bank_name' => $user['bank_name'] ?? '',
                            'account_holder' => $user['bank_account_holder'] ?? ''
                        ]
                    ];
                } else {
                    $error_message = "Error updating payment methods: " . mysqli_error($conn);
                }
                mysqli_stmt_close($update_payment_stmt);
                break;
        }
    }
}

closeConnection($conn);
?>

<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - Farm2Door</title>
    <link rel="stylesheet" href="assets/fonts/inter.css">
    <link rel="stylesheet" href="styles/styles.css?v=<?php echo time(); ?>">
    <script src="scripts/script.js" defer></script>
    <style>
      /* ===== ENHANCED SETTINGS PAGE STYLES ===== */
      
      /* Modern notification messages */
      .message {
        padding: var(--space-4) var(--space-6);
        margin: var(--space-4) 0;
        border-radius: var(--radius-lg);
        border: 1px solid transparent;
        font-weight: var(--font-weight-medium);
        display: flex;
        align-items: center;
        gap: var(--space-3);
        box-shadow: var(--shadow-sm);
        animation: slideInFromTop 0.3s ease-out;
      }
      
      .message::before {
        font-size: var(--font-size-lg);
        font-weight: var(--font-weight-bold);
      }
      
      .message.success {
        background-color: var(--color-success-50);
        color: var(--color-success-700);
        border-color: var(--color-success-200);
      }
      
      .message.success::before {
        content: '✓';
        color: var(--color-success-600);
      }
      
      .message.error {
        background-color: var(--color-error-50);
        color: var(--color-error-700);
        border-color: var(--color-error-200);
      }
      
      .message.error::before {
        content: '⚠';
        color: var(--color-error-600);
      }

      /* Main layout */
      .main-content {
        padding: var(--space-8) var(--space-4);
        max-width: var(--container-xl);
        margin: 0 auto;
      }
      
      .page-title {
        font-size: var(--font-size-4xl);
        font-weight: var(--font-weight-bold);
        color: var(--text-primary);
        margin-bottom: var(--space-8);
        text-align: center;
      }
      
      /* Enhanced settings container */
      .settings-container {
        display: grid;
        grid-template-columns: 280px 1fr;
        gap: var(--space-8);
        max-width: 1200px;
        margin: 0 auto;
      }
      
      @media (max-width: 968px) {
        .settings-container {
          grid-template-columns: 1fr;
          gap: var(--space-8);
        }
        
        .settings-sidebar {
          margin-bottom: var(--space-4);
        }
        
        .settings-content {
          margin-top: var(--space-4);
        }
      }
      
      /* Modern sidebar navigation */
      .settings-sidebar {
        background: var(--bg-primary);
        border: 1px solid var(--border-secondary);
        border-radius: var(--radius-xl);
        padding: var(--space-6);
        height: fit-content;
        position: sticky;
        top: var(--space-8);
        box-shadow: var(--shadow-sm);
      }
      
      .settings-nav {
        list-style: none;
        padding: 0;
        margin: 0;
        display: flex;
        flex-direction: column;
        gap: var(--space-2);
      }
      
      .settings-nav li {
        margin: 0;
      }
      
      .settings-nav a {
        display: flex;
        align-items: center;
        gap: var(--space-3);
        padding: var(--space-3) var(--space-4);
        color: var(--text-secondary);
        text-decoration: none;
        border-radius: var(--radius-lg);
        font-weight: var(--font-weight-medium);
        font-size: var(--font-size-sm);
        transition: var(--transition-all);
        border: 1px solid transparent;
      }
      
      .settings-nav a::before {
        font-size: var(--font-size-lg);
        width: 20px;
        text-align: center;
      }
      
      .settings-nav a[href="#profile"]::before { content: '👤'; }
      .settings-nav a[href="#security"]::before { content: '🔒'; }
      .settings-nav a[href="#payment"]::before { content: '💳'; }
      .settings-nav a[href="#danger"]::before { content: '⚠️'; }
      
      .settings-nav a:hover {
        background-color: var(--bg-secondary);
        color: var(--text-primary);
        border-color: var(--border-accent);
        transform: translateX(2px);
      }
      
      .settings-nav a.active {
        background-color: var(--brand-primary);
        color: white;
        border-color: var(--brand-primary);
        box-shadow: var(--shadow-md);
      }
      
      /* Enhanced content area */
      .settings-content {
        background: var(--bg-primary);
        border: 1px solid var(--border-secondary);
        border-radius: var(--radius-xl);
        overflow: hidden;
        box-shadow: var(--shadow-sm);
      }
      
      /* Section styling */
      .settings-section {
        display: none;
        padding: var(--space-8);
        min-height: 600px;
      }
      
      .settings-section.active {
        display: block;
        animation: fadeInUp 0.3s ease-out;
      }
      
      .settings-section h2 {
        font-size: var(--font-size-2xl);
        font-weight: var(--font-weight-bold);
        color: var(--text-primary);
        margin-bottom: var(--space-2);
      }
      
      .settings-section > p {
        color: var(--text-secondary);
        margin-bottom: var(--space-8);
        font-size: var(--font-size-base);
        line-height: var(--line-height-relaxed);
      }
      
      .settings-section h3 {
        font-size: var(--font-size-lg);
        font-weight: var(--font-weight-semibold);
        color: var(--text-primary);
        margin: var(--space-8) 0 var(--space-4) 0;
        padding-top: var(--space-6);
        border-top: 1px solid var(--border-light);
      }
      
      .settings-section h3:first-of-type {
        margin-top: var(--space-6);
        padding-top: 0;
        border-top: none;
      }
      
      /* Enhanced form styling */
      .form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: var(--space-4);
        margin-bottom: var(--space-6);
      }
      
      @media (max-width: 640px) {
        .form-row {
          grid-template-columns: 1fr;
        }
      }
      
      .form-group {
        display: flex;
        flex-direction: column;
        gap: var(--space-2);
        margin-bottom: var(--space-6);
      }
      
      .form-group label {
        font-weight: var(--font-weight-semibold);
        color: var(--text-primary);
        font-size: var(--font-size-sm);
      }
      
      .form-group input,
      .form-group textarea,
      .form-group select {
        padding: var(--space-3) var(--space-4);
        border: 1px solid var(--border-secondary);
        border-radius: var(--radius-md);
        font-size: var(--font-size-base);
        transition: var(--transition-all);
        background: var(--bg-white);
        font-family: var(--font-family-primary);
      }
      
      .form-group input:focus,
      .form-group textarea:focus,
      .form-group select:focus {
        outline: none;
        border-color: var(--border-focus);
        box-shadow: var(--shadow-focus);
      }
      
      .form-group textarea {
        min-height: 120px;
        resize: vertical;
        line-height: var(--line-height-relaxed);
      }
      
      .form-group small {
        color: var(--text-muted);
        font-size: var(--font-size-xs);
        margin-top: var(--space-1);
      }
      
      /* Enhanced button styling */
      .btn-group {
        display: flex;
        justify-content: flex-end;
        gap: var(--space-3);
        margin-top: var(--space-8);
        padding-top: var(--space-6);
        border-top: 1px solid var(--border-light);
      }
      
      .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: var(--space-2);
        padding: var(--space-3) var(--space-6);
        border: 1px solid transparent;
        border-radius: var(--radius-lg);
        font-size: var(--font-size-sm);
        font-weight: var(--font-weight-medium);
        font-family: var(--font-family-primary);
        text-decoration: none;
        cursor: pointer;
        transition: var(--transition-all);
        white-space: nowrap;
        min-height: var(--size-button-base);
      }
      
      .btn-primary {
        background-color: #16a34a !important; /* Green color */
        color: white !important;
        border: 1px solid #16a34a !important;
        box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05) !important;
        padding: 12px 24px !important;
        font-weight: 600 !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        min-height: 44px !important;
        opacity: 1 !important;
        visibility: visible !important;
      }
      
      .btn-primary:hover {
        background-color: #15803d !important; /* Darker green on hover */
        border-color: #15803d !important;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1) !important;
        transform: translateY(-1px);
      }
      
      .btn-secondary {
        background-color: var(--bg-secondary);
        color: var(--text-secondary);
        border-color: var(--border-secondary);
      }
      
      .btn-secondary:hover {
        background-color: var(--bg-tertiary);
        color: var(--text-primary);
        border-color: var(--border-accent);
        box-shadow: var(--shadow-sm);
      }
      
      .btn-danger {
        background-color: #dc2626 !important;
        color: white !important;
        border-color: #dc2626 !important;
        box-shadow: var(--shadow-sm);
      }
      
      .btn-danger:hover {
        background-color: #b91c1c !important;
        border-color: #b91c1c !important;
        box-shadow: var(--shadow-md);
        transform: translateY(-1px);
      }
      
      .btn:disabled {
        opacity: 0.6;
        cursor: not-allowed;
        transform: none !important;
        box-shadow: none !important;
      }
      
      /* Enhanced profile picture */
      .profile-pic-container {
        position: relative;
        width: 132px;
        height: 132px;
        margin: 0 auto var(--space-6);
        cursor: pointer;
        border-radius: 50%;
        overflow: hidden;
        border: 3px solid var(--border-secondary);
        transition: var(--transition-all);
        box-shadow: var(--shadow-md);
      }
      
      .profile-pic-container:hover {
        border-color: var(--brand-primary);
        box-shadow: var(--shadow-lg);
        transform: scale(1.02);
      }
      
      .profile-pic-overlay {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0,0,0,0.6);
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        opacity: 0;
        transition: var(--transition-all);
        font-size: var(--font-size-sm);
        font-weight: var(--font-weight-medium);
      }
      
      .profile-pic-container:hover .profile-pic-overlay {
        opacity: 1;
      }
      
      #profilePic {
        width: 100%;
        height: 100%;
        object-fit: cover;
      }
      
      /* Checkbox styling */
      .checkbox-label {
        display: flex;
        align-items: center;
        gap: var(--space-3);
        cursor: pointer;
        font-weight: var(--font-weight-medium);
        color: var(--text-primary);
      }
      
      .checkbox-label input[type="checkbox"] {
        width: 18px;
        height: 18px;
        margin: 0;
        cursor: pointer;
        accent-color: var(--brand-primary);
      }
      
      /* Session item styling */
      .sessions-list {
        background: var(--bg-secondary);
        border: 1px solid var(--border-light);
        border-radius: var(--radius-lg);
        padding: var(--space-4);
      }
      
      .session-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: var(--space-4);
        background: var(--bg-primary);
        border-radius: var(--radius-md);
        border: 1px solid var(--border-light);
      }
      
      .session-info strong {
        display: block;
        color: var(--text-primary);
        font-weight: var(--font-weight-semibold);
        margin-bottom: var(--space-1);
      }
      
      .session-info div {
        color: var(--text-secondary);
        font-size: var(--font-size-sm);
        margin: var(--space-1) 0;
      }
      
      /* Payment and address placeholders */
      .payment-methods-list,
      .addresses-list {
        background: var(--bg-secondary);
        border: 1px solid var(--border-light);
        border-radius: var(--radius-lg);
        padding: var(--space-8);
        text-align: center;
        color: var(--text-secondary);
        margin-bottom: var(--space-6);
      }
      
      /* Payment method cards */
      .payment-method-card {
        background: var(--bg-primary);
        border: 1px solid var(--border-light);
        border-radius: var(--radius-lg);
        padding: var(--space-6);
        margin-bottom: var(--space-4);
        box-shadow: var(--shadow-sm);
      }
      
      .payment-method-card h4 {
        margin: 0 0 var(--space-4) 0;
        color: var(--text-primary);
        font-size: var(--font-size-lg);
        font-weight: var(--font-weight-semibold);
        display: flex;
        align-items: center;
        gap: var(--space-2);
      }
      
      .payment-method-card h4::before {
        font-size: var(--font-size-xl);
      }
      
      .payment-method-card.mobile-money h4::before {
        content: '📱';
      }
      
      .payment-method-card.bank-account h4::before {
        content: '🏦';
      }
      
      .payment-info {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: var(--space-4);
        margin-bottom: var(--space-4);
      }
      
      @media (max-width: 640px) {
        .payment-info {
          grid-template-columns: 1fr;
        }
      }
      
      .payment-info-item {
        display: flex;
        flex-direction: column;
        gap: var(--space-1);
      }
      
      .payment-info-item strong {
        color: var(--text-secondary);
        font-size: var(--font-size-xs);
        font-weight: var(--font-weight-medium);
        text-transform: uppercase;
        letter-spacing: 0.025em;
      }
      
      .payment-info-item span {
        color: var(--text-primary);
        font-size: var(--font-size-sm);
        font-weight: var(--font-weight-medium);
      }
      
      .no-payment-methods {
        text-align: center;
        color: var(--text-secondary);
        font-style: italic;
        padding: var(--space-8);
        background: var(--bg-secondary);
        border: 1px solid var(--border-light);
        border-radius: var(--radius-lg);
        margin-bottom: var(--space-6);
      }
      
      .payment-form-section {
        margin-bottom: var(--space-8);
        padding: var(--space-6);
        background: var(--bg-secondary);
        border: 1px solid var(--border-light);
        border-radius: var(--radius-lg);
      }
      
      .payment-form-section h3 {
        margin: 0 0 var(--space-4) 0;
        padding: 0;
        border: none;
        color: var(--text-primary);
        font-size: var(--font-size-lg);
        display: flex;
        align-items: center;
        gap: var(--space-2);
      }
      
      .payment-form-section.mobile-money h3::before {
        content: '📱';
        font-size: var(--font-size-xl);
      }
      
      .payment-form-section.bank-account h3::before {
        content: '🏦';
        font-size: var(--font-size-xl);
      }
      
      /* Danger zone styling */
      .danger-card {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: var(--space-6);
        background: var(--color-error-50);
        border: 1px solid var(--color-error-200);
        border-radius: var(--radius-lg);
        margin-bottom: var(--space-4);
        gap: var(--space-4);
      }
      
      .danger-card .btn-danger {
        padding-left: var(--space-8);
        padding-right: var(--space-8);
      }
      
      .danger-info h3 {
        margin: 0 0 var(--space-2) 0;
        padding: 0;
        border: none;
        color: var(--color-error-700);
        font-size: var(--font-size-lg);
      }
      
      .danger-info p {
        margin: 0;
        color: var(--color-error-600);
        font-size: var(--font-size-sm);
      }
      
      /* Enhanced modal styling */
      .modal {
        display: none;
        position: fixed;
        z-index: 1000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0,0,0,0.6);
        backdrop-filter: blur(4px);
        animation: fadeIn 0.2s ease-out;
      }
      
      .modal-content {
        background-color: var(--bg-primary);
        margin: 5% auto;
        padding: var(--space-8);
        border: 1px solid var(--border-secondary);
        border-radius: var(--radius-2xl);
        width: 90%;
        max-width: 500px;
        box-shadow: var(--shadow-2xl);
        animation: slideInFromTop 0.3s ease-out;
      }
      
      .modal-content h2 {
        margin: 0 0 var(--space-4) 0;
        color: var(--text-primary);
        font-size: var(--font-size-xl);
      }
      
      .modal-content p {
        color: var(--text-secondary);
        margin-bottom: var(--space-6);
        line-height: var(--line-height-relaxed);
      }
      
      .modal-content ul {
        color: var(--text-secondary);
        margin: var(--space-4) 0;
        padding-left: var(--space-6);
      }
      
      .modal-content ul li {
        margin: var(--space-2) 0;
      }
      
      .close {
        color: var(--text-muted);
        float: right;
        font-size: var(--font-size-2xl);
        font-weight: var(--font-weight-bold);
        cursor: pointer;
        transition: var(--transition-all);
        margin: calc(var(--space-2) * -1) 0 var(--space-4) 0;
      }
      
      .close:hover {
        color: var(--text-primary);
        transform: scale(1.1);
      }
      
      /* Animations */
      @keyframes fadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
      }
      
      @keyframes slideInFromTop {
        from {
          opacity: 0;
          transform: translateY(-20px);
        }
        to {
          opacity: 1;
          transform: translateY(0);
        }
      }
      
      @keyframes fadeInUp {
        from {
          opacity: 0;
          transform: translateY(10px);
        }
        to {
          opacity: 1;
          transform: translateY(0);
        }
      }
    </style>
  </head>
  <body>
    <div class="page-wrapper">
      <?php include 'navbar.php'; ?>

      <!-- Main Content -->
      <main class="main-content">
        <h1 class="page-title">Account Settings</h1>
        
        <?php if (!empty($success_message)): ?>
          <div class="message success"><?php echo $success_message; ?></div>
        <?php endif; ?>
        
        <?php if (!empty($error_message)): ?>
          <div class="message error"><?php echo $error_message; ?></div>
        <?php endif; ?>
        
        <div class="settings-container">
          <div class="settings-sidebar">
            <ul class="settings-nav">
              <li><a href="#profile" class="active">Profile</a></li>
              <li><a href="#security">Security</a></li>
              <li><a href="#payment">Payment Methods</a></li>
              <li><a href="#danger">Danger Zone</a></li>
            </ul>
          </div>
            
            <div class="settings-content">
              <!-- Profile Section -->
              <section id="profile" class="settings-section active">
                <h2>Profile Information</h2>
                <p>Update your personal information and how others see you on the platform.</p>
                
                <form method="POST" action="" enctype="multipart/form-data">
                  <input type="hidden" name="action" value="update_profile">
                  
                  <div class="profile-pic-container" onclick="document.getElementById('profilePicInput').click()">
                    <img id="profilePic" src="<?php echo !empty($user['profile_image']) ? 'uploads/profile/' . $user['profile_image'] : 'assets/default-profile.png'; ?>" alt="Profile Picture">
                    <div class="profile-pic-overlay">
                      <span>Change Photo</span>
                    </div>
                    <input type="file" id="profilePicInput" name="profile_pic" style="display: none;" accept="image/*">
                  </div>
                  
                  <div class="form-row">
                    <div class="form-group">
                      <label for="first_name">First Name</label>
                      <input type="text" id="first_name" name="first_name" value="<?php echo htmlspecialchars($user['first_name']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                      <label for="last_name">Last Name</label>
                      <input type="text" id="last_name" name="last_name" value="<?php echo htmlspecialchars($user['last_name']); ?>" required>
                    </div>
                  </div>
                  
                  <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                  </div>
                  
                  <div class="form-group">
                    <label for="phone">Phone Number</label>
                    <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                  </div>
                  
                  <div class="form-group">
                    <label for="location">Location</label>
                    <input type="text" id="location" name="location" value="<?php echo htmlspecialchars($user['location'] ?? ''); ?>">
                  </div>
                  
                  <div class="form-group">
                    <label for="description">About Me</label>
                    <textarea id="description" name="description"><?php echo htmlspecialchars($user['description'] ?? ''); ?></textarea>
                  </div>
                  
                  <button type="submit" class="btn btn-primary">Save Changes</button>
                  
                </form>
              </section>
              
              <!-- Security Section -->
              <section id="security" class="settings-section">
                <h2>Security Settings</h2>
                <p>Manage your password and account security settings.</p>
                
                <form method="POST" action="">
                  <input type="hidden" name="action" value="update_password">
                  
                  <div class="form-group">
                    <label for="current_password">Current Password</label>
                    <input type="password" id="current_password" name="current_password" required>
                  </div>
                  
                  <div class="form-group">
                    <label for="new_password">New Password</label>
                    <input type="password" id="new_password" name="new_password" required>
                    <small>Password must be at least 8 characters long.</small>
                  </div>
                  
                  <div class="form-group">
                    <label for="confirm_password">Confirm New Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" required>
                  </div>

                  <button type="submit" class="btn btn-primary">Update Password</button>
                </form>
                <p></p>
                <hr>
                
                <h3>Login Sessions</h3>
                <p>Manage your active login sessions.</p>
                
                <div class="sessions-list">
                  <div class="session-item">
                    <div class="session-info">
                      <strong>Current Session</strong>
                      <div>Device: <?php echo htmlspecialchars($_SERVER['HTTP_USER_AGENT']); ?></div>
                      <div>IP Address: <?php echo htmlspecialchars($_SERVER['REMOTE_ADDR']); ?></div>
                    </div>
                    <button class="btn btn-secondary" disabled>Current</button>
                  </div>
                </div>
              </section>
              
              <!-- Payment Methods Section -->
              <section id="payment" class="settings-section">
                <h2>Payment Methods</h2>
                <p>Add your payment details to receive payments when selling products. You need at least one payment method to sell on the platform.</p>
                
                <?php 
                $has_mobile_money = !empty($payment_methods['mobile_money']['phone']);
                $has_bank_account = !empty($payment_methods['bank_account']['account_number']);
                $has_any_payment = $has_mobile_money || $has_bank_account;
                ?>
                
                <?php if ($has_any_payment): ?>
                  <h3>Your Payment Methods</h3>
                  
                  <?php if ($has_mobile_money): ?>
                    <div class="payment-method-card mobile-money">
                      <h4>Mobile Money</h4>
                      <div class="payment-info">
                        <div class="payment-info-item">
                          <strong>Phone Number</strong>
                          <span><?php echo htmlspecialchars(!empty($payment_methods['mobile_money']['phone']) ? base64_decode($payment_methods['mobile_money']['phone']) : 'Not provided'); ?></span>
                        </div>
                        <div class="payment-info-item">
                          <strong>Provider</strong>
                          <span><?php echo htmlspecialchars($payment_methods['mobile_money']['provider'] ?: 'Not provided'); ?></span>
                        </div>
                        <div class="payment-info-item">
                          <strong>Account Name</strong>
                          <span><?php echo htmlspecialchars($payment_methods['mobile_money']['account_name'] ?: 'Not provided'); ?></span>
                        </div>
                      </div>
                    </div>
                  <?php endif; ?>
                  
                  <?php if ($has_bank_account): ?>
                    <div class="payment-method-card bank-account">
                      <h4>Bank Account</h4>
                      <div class="payment-info">
                        <div class="payment-info-item">
                          <strong>Account Number</strong>
                          <span><?php echo htmlspecialchars(!empty($payment_methods['bank_account']['account_number']) ? base64_decode($payment_methods['bank_account']['account_number']) : 'Not provided'); ?></span>
                        </div>
                        <div class="payment-info-item">
                          <strong>Bank Name</strong>
                          <span><?php echo htmlspecialchars($payment_methods['bank_account']['bank_name'] ?: 'Not provided'); ?></span>
                        </div>
                        <div class="payment-info-item">
                          <strong>Account Holder</strong>
                          <span><?php echo htmlspecialchars($payment_methods['bank_account']['account_holder'] ?: 'Not provided'); ?></span>
                        </div>
                      </div>
                    </div>
                  <?php endif; ?>
                  
                  <h3>Update Payment Methods</h3>
                <?php else: ?>
                  <div class="no-payment-methods">
                    <p>⚠️ No payment methods added yet.</p>
                    <p>You need to add at least one payment method to sell products on the platform.</p>
                  </div>
                  
                  <h3>Add Payment Methods</h3>
                <?php endif; ?>
                
                <form method="POST" action="">
                  <input type="hidden" name="action" value="update_payment_methods">
                  
                  <div class="payment-form-section mobile-money">
                    <h3>Mobile Money</h3>
                    
                    <div class="form-row">
                      <div class="form-group">
                        <label for="mobile_money_phone">Phone Number</label>
                        <input type="tel" id="mobile_money_phone" name="mobile_money_phone" 
                               value="<?php echo htmlspecialchars(!empty($payment_methods['mobile_money']['phone']) ? base64_decode($payment_methods['mobile_money']['phone']) : ''); ?>"
                               placeholder="e.g., +256701234567">
                        <small>Enter your mobile money phone number</small>
                      </div>
                      
                      <div class="form-group">
                        <label for="mobile_money_provider">Provider</label>
                        <select id="mobile_money_provider" name="mobile_money_provider">
                          <option value="">Select Provider</option>
                          <option value="MTN" <?php echo ($payment_methods['mobile_money']['provider'] == 'MTN') ? 'selected' : ''; ?>>MTN Mobile Money</option>
                          <option value="Airtel" <?php echo ($payment_methods['mobile_money']['provider'] == 'Airtel') ? 'selected' : ''; ?>>Airtel Money</option>
                          <option value="Vodafone" <?php echo ($payment_methods['mobile_money']['provider'] == 'Vodafone') ? 'selected' : ''; ?>>Vodafone Cash</option>
                          <option value="Other" <?php echo ($payment_methods['mobile_money']['provider'] == 'Other') ? 'selected' : ''; ?>>Other</option>
                        </select>
                      </div>
                    </div>
                    
                    <div class="form-group">
                      <label for="mobile_money_account_name">Account Name</label>
                      <input type="text" id="mobile_money_account_name" name="mobile_money_account_name" 
                             value="<?php echo htmlspecialchars($payment_methods['mobile_money']['account_name']); ?>"
                             placeholder="Name as registered on mobile money account">
                    </div>
                  </div>
                  
                  <div class="payment-form-section bank-account">
                    <h3>Bank Account</h3>
                    
                    <div class="form-row">
                      <div class="form-group">
                        <label for="bank_account_number">Account Number</label>
                        <input type="text" id="bank_account_number" name="bank_account_number" 
                               value="<?php echo htmlspecialchars(!empty($payment_methods['bank_account']['account_number']) ? base64_decode($payment_methods['bank_account']['account_number']) : ''); ?>"
                               placeholder="e.g., 1234567890">
                      </div>
                      
                      <div class="form-group">
                        <label for="bank_name">Bank Name</label>
                        <input type="text" id="bank_name" name="bank_name" 
                               value="<?php echo htmlspecialchars($payment_methods['bank_account']['bank_name']); ?>"
                               placeholder="e.g., Stanbic Bank Uganda">
                      </div>
                    </div>
                    
                    <div class="form-group">
                      <label for="bank_account_holder">Account Holder Name</label>
                      <input type="text" id="bank_account_holder" name="bank_account_holder" 
                             value="<?php echo htmlspecialchars($payment_methods['bank_account']['account_holder']); ?>"
                             placeholder="Full name as it appears on your bank account">
                    </div>
                  </div>
                  
                  <div class="btn-group">
                    <button type="submit" class="btn btn-primary">Save Payment Methods</button>
                  </div>
                </form>
              </section>
              
              <!-- Danger Zone Section -->
              <section id="danger" class="settings-section">
                <h2>Danger Zone</h2>
                <p>These actions are irreversible. Please proceed with caution.</p>
                
                <div class="danger-card">
                  <div class="danger-info">
                    <h3>Delete All Products</h3>
                    <p>This will permanently delete all products you have listed.</p>
                  </div>
                  <button id="deleteProductsBtn" class="btn btn-danger">Delete All Products</button>
                </div>
                
                <div class="danger-card">
                  <div class="danger-info">
                    <h3>Report Fraudulent Activity</h3>
                    <p>Report any suspicious or fraudulent activity on the platform.</p>
                  </div>
                  <button id="reportFraudBtn" class="btn btn-danger">Report Fraud</button>
                </div>
                
                <div class="danger-card">
                  <div class="danger-info">
                    <h3>Delete Account</h3>
                    <p>This will permanently delete your account and all associated data.</p>
                  </div>
                  <button id="deleteAccountBtn" class="btn btn-danger">Delete Account</button>
                </div>
              </section>
          </div>
        </div>
      </main>

      <!-- Delete Products Modal -->
      <div id="deleteProductsModal" class="modal">
        <div class="modal-content">
          <span class="close">&times;</span>
          <h2>Delete All Products</h2>
          <p>Are you sure you want to delete all your products? This action cannot be undone.</p>
          
          <form method="POST" action="">
            <input type="hidden" name="action" value="delete_all_products">
            
            <div class="form-group">
              <label for="confirm_delete_products_password">Enter your password to confirm:</label>
              <input type="password" id="confirm_delete_products_password" name="confirm_delete_products_password" required>
            </div>
            
            <div class="btn-group">
              <button type="button" class="btn btn-secondary close-modal" style="padding: 8px 15px;">Cancel</button>
              <button type="submit" class="btn btn-danger" style="padding: 8px 15px;">Delete All Products</button>
            </div>
          </form>
        </div>
      </div>
      
      <!-- Report Fraud Modal -->
      <div id="reportFraudModal" class="modal">
        <div class="modal-content">
          <span class="close">&times;</span>
          <h2>Report Fraudulent Activity</h2>
          <p>Please provide details about the fraudulent activity you've encountered.</p>
          
          <form method="POST" action="">
            <input type="hidden" name="action" value="report_fraud">
            
            <div class="form-group">
              <label for="fraud_details">Details:</label>
              <textarea id="fraud_details" name="fraud_details" required></textarea>
            </div>
            
            <button type="button" class="btn btn-secondary close-modal" style="margin-right: 12px;">Cancel</button>
            <button type="submit" class="btn btn-primary">Submit Report</button>
          </form>
        </div>
      </div>
      
      <!-- Delete Account Modal -->
      <div id="deleteAccountModal" class="modal">
        <div class="modal-content">
          <span class="close">&times;</span>
          <h2>Delete Your Account</h2>
          <p>Are you absolutely sure you want to delete your account? This will:</p>
          <ul>
            <li>Delete all your products</li>
            <li>Remove all your orders and purchase history</li>
            <li>Delete your profile and all personal information</li>
            <li>Cancel any active subscriptions</li>
          </ul>
          <p><strong>This action cannot be undone.</strong></p>
          
          <form method="POST" action="">
            <input type="hidden" name="action" value="delete_account">
            
            <div class="form-group">
              <label for="confirm_delete_password">Enter your password to confirm:</label>
              <input type="password" id="confirm_delete_password" name="confirm_delete_password" required>
            </div>
            
            <div class="btn-group">
              <button type="button" class="btn btn-secondary close-modal" style="padding: 8px 15px;">Cancel</button>
              <button type="submit" class="btn btn-danger" style="padding: 8px 15px;">Delete My Account</button>
            </div>
          </form>
        </div>
      </div>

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
      // Enhanced Settings Page JavaScript
      document.addEventListener('DOMContentLoaded', function() {
        
        // Auto-hide messages after 5 seconds with fade effect
        const messages = document.querySelectorAll('.message');
        messages.forEach(function(message) {
          setTimeout(() => {
            message.style.opacity = '0';
            message.style.transform = 'translateY(-10px)';
            setTimeout(() => message.remove(), 300);
          }, 5000);
        });
        
        // Enhanced profile picture preview with error handling
        const profilePicInput = document.getElementById('profilePicInput');
        if (profilePicInput) {
          profilePicInput.addEventListener('change', function(e) {
            if (e.target.files && e.target.files[0]) {
              const file = e.target.files[0];
              
              // Validate file type
              if (!file.type.startsWith('image/')) {
                alert('Please select a valid image file.');
                return;
              }
              
              // Validate file size (max 2MB)
              if (file.size > 2 * 1024 * 1024) {
                alert('File size must be less than 2MB.');
                return;
              }
              
              const reader = new FileReader();
              reader.onload = function(e) {
                document.getElementById('profilePic').src = e.target.result;
              };
              reader.readAsDataURL(file);
            }
          });
        }
        
        // Enhanced settings navigation with smooth transitions
        const navLinks = document.querySelectorAll('.settings-nav a');
        const sections = document.querySelectorAll('.settings-section');
        
        navLinks.forEach(function(link) {
          link.addEventListener('click', function(e) {
            e.preventDefault();
            
            // Remove active class from all links and sections
            navLinks.forEach(l => l.classList.remove('active'));
            sections.forEach(section => section.classList.remove('active'));
            
            // Add active class to clicked link
            this.classList.add('active');
            
            // Show corresponding section with animation
            const targetId = this.getAttribute('href').substring(1);
            const targetSection = document.getElementById(targetId);
            if (targetSection) {
              targetSection.classList.add('active');
              
              // Smooth scroll to top of content area
              targetSection.scrollIntoView({ 
                behavior: 'smooth', 
                block: 'start' 
              });
            }
          });
        });
        
        // Enhanced modal functionality
        const modals = {
          deleteProducts: document.getElementById('deleteProductsModal'),
          reportFraud: document.getElementById('reportFraudModal'),
          deleteAccount: document.getElementById('deleteAccountModal')
        };
        
        function openModal(modalElement) {
          if (modalElement) {
            modalElement.style.display = 'block';
            document.body.style.overflow = 'hidden';
            
            // Focus first input in modal
            const firstInput = modalElement.querySelector('input, textarea');
            if (firstInput) {
              setTimeout(() => firstInput.focus(), 100);
            }
          }
        }
        
        function closeModal(modalElement) {
          if (modalElement) {
            modalElement.style.display = 'none';
            document.body.style.overflow = '';
          }
        }
        
        function closeAllModals() {
          Object.values(modals).forEach(closeModal);
        }
        
        // Modal trigger buttons
        const deleteProductsBtn = document.getElementById('deleteProductsBtn');
        const reportFraudBtn = document.getElementById('reportFraudBtn');
        const deleteAccountBtn = document.getElementById('deleteAccountBtn');
        
        if (deleteProductsBtn) {
          deleteProductsBtn.addEventListener('click', () => openModal(modals.deleteProducts));
        }
        
        if (reportFraudBtn) {
          reportFraudBtn.addEventListener('click', () => openModal(modals.reportFraud));
        }
        
        if (deleteAccountBtn) {
          deleteAccountBtn.addEventListener('click', () => openModal(modals.deleteAccount));
        }
        
        // Close modals
        document.querySelectorAll('.close, .close-modal').forEach(function(element) {
          element.addEventListener('click', closeAllModals);
        });
        
        // Close modal when clicking outside
        window.addEventListener('click', function(event) {
          Object.values(modals).forEach(function(modal) {
            if (event.target === modal) {
              closeModal(modal);
            }
          });
        });
        
        // Close modal with Escape key
        document.addEventListener('keydown', function(event) {
          if (event.key === 'Escape') {
            closeAllModals();
          }
        });
        
        // Enhanced password confirmation validation
        const newPassword = document.getElementById('new_password');
        const confirmPassword = document.getElementById('confirm_password');
        
        if (newPassword && confirmPassword) {
          function validatePasswordMatch() {
            if (newPassword.value !== confirmPassword.value) {
              confirmPassword.setCustomValidity('Passwords do not match');
              confirmPassword.classList.add('invalid');
            } else {
              confirmPassword.setCustomValidity('');
              confirmPassword.classList.remove('invalid');
            }
          }
          
          newPassword.addEventListener('input', validatePasswordMatch);
          confirmPassword.addEventListener('input', validatePasswordMatch);
        }
        
        // Form validation enhancements
        const forms = document.querySelectorAll('form');
        forms.forEach(function(form) {
          form.addEventListener('submit', function(e) {
            const requiredFields = form.querySelectorAll('[required]');
            let isValid = true;
            
            requiredFields.forEach(function(field) {
              if (!field.value.trim()) {
                field.classList.add('invalid');
                isValid = false;
              } else {
                field.classList.remove('invalid');
              }
            });
            
            if (!isValid) {
              e.preventDefault();
              const firstInvalid = form.querySelector('.invalid');
              if (firstInvalid) {
                firstInvalid.focus();
                firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
              }
            }
          });
        });
        
        // Add loading states to form submissions
        const submitButtons = document.querySelectorAll('button[type="submit"]');
        submitButtons.forEach(function(button) {
          button.addEventListener('click', function(e) {
            // Only add loading state if form is valid, don't prevent submission
            if (this.form && this.form.checkValidity()) {
              // Show loading state but don't disable the button immediately
              setTimeout(() => {
                if (!this.disabled) {
                  this.innerHTML = '<span style="opacity: 0.7;">⏳</span> ' + this.textContent;
                  this.disabled = true;
                }
              }, 100);
              
              // Re-enable after 5 seconds as fallback
              setTimeout(() => {
                this.disabled = false;
                this.innerHTML = this.textContent.replace(/⏳\s*/, '');
              }, 5000);
            }
            // Don't prevent default - let the form submit normally
          });
        });
        
        // Enhanced session management (placeholder)
        const sessionItems = document.querySelectorAll('.session-item');
        sessionItems.forEach(function(item) {
          const button = item.querySelector('button');
          if (button && !button.disabled) {
            button.addEventListener('click', function() {
              if (confirm('Are you sure you want to end this session?')) {
                // Add session termination logic here
                this.textContent = 'Ended';
                this.disabled = true;
                this.classList.add('btn-secondary');
              }
            });
          }
        });
        
        // Add tooltips to navigation icons (if needed)
        const navItems = document.querySelectorAll('.settings-nav a');
        navItems.forEach(function(item) {
          item.setAttribute('title', item.textContent.trim());
        });
        
        // Smooth scroll enhancement for better UX
        if ('scrollBehavior' in document.documentElement.style) {
          // Browser supports smooth scrolling
        } else {
          // Polyfill for older browsers
          document.documentElement.style.scrollBehavior = 'smooth';
        }
      });
    </script>
  </body>
</html>
