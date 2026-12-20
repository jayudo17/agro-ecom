<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'User not logged in']);
    exit();
}

// Include database connection
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['profile_pic'])) {
    $user_id = $_SESSION['user_id'];
    $upload_dir = '../uploads/profile/';
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $max_size = 5 * 1024 * 1024; // 5MB
    
    $file_tmp = $_FILES['profile_pic']['tmp_name'];
    $file_size = $_FILES['profile_pic']['size'];
    $file_type = $_FILES['profile_pic']['type'];
    $file_ext = strtolower(pathinfo($_FILES['profile_pic']['name'], PATHINFO_EXTENSION));
    
    // Validate file
    if (!in_array($file_type, $allowed_types)) {
        echo json_encode(['success' => false, 'message' => 'Invalid file type. Please upload a JPEG, PNG, GIF, or WebP image.']);
        exit();
    }
    
    if ($file_size > $max_size) {
        echo json_encode(['success' => false, 'message' => 'File too large. Maximum size is 5MB.']);
        exit();
    }
    
    // Generate unique filename
    $profile_image_name = 'profile_' . $user_id . '_' . time() . '.' . $file_ext;
    $upload_path = $upload_dir . $profile_image_name;
    
    // Create upload directory if it doesn't exist
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    // Get current profile image to delete later
    $conn = createConnection();
    $stmt = mysqli_prepare($conn, "SELECT profile_image FROM users WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $current_user = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
    
    // Move uploaded file
    if (move_uploaded_file($file_tmp, $upload_path)) {
        // Update database
        $update_stmt = mysqli_prepare($conn, "UPDATE users SET profile_image = ? WHERE id = ?");
        mysqli_stmt_bind_param($update_stmt, "si", $profile_image_name, $user_id);
        
        if (mysqli_stmt_execute($update_stmt)) {
            // Update session variable
            $_SESSION['user_profile_pic'] = 'uploads/profile/' . $profile_image_name;
            
            // Delete old profile picture if it exists and is not the default
            if (!empty($current_user['profile_image']) && $current_user['profile_image'] !== 'default-profile.png' && file_exists($upload_dir . $current_user['profile_image'])) {
                unlink($upload_dir . $current_user['profile_image']);
            }
            
            echo json_encode([
                'success' => true, 
                'message' => 'Profile picture updated successfully!',
                'image_url' => 'uploads/profile/' . $profile_image_name
            ]);
        } else {
            // Delete uploaded file if database update failed
            unlink($upload_path);
            echo json_encode(['success' => false, 'message' => 'Database update failed.']);
        }
        
        mysqli_stmt_close($update_stmt);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to upload file.']);
    }
    
    closeConnection($conn);
} else {
    echo json_encode(['success' => false, 'message' => 'No file uploaded.']);
}
?>
