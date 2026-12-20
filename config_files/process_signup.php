<?php
// Include the database connection
require_once 'config.php';

// Start session
session_start();

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Function to sanitize input
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Function to validate email
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// Function to validate phone number
function validatePhone($phone) {
    // Remove all non-digit characters
    $phone = preg_replace('/[^0-9]/', '', $phone);
    // Check if phone number has 10-15 digits
    return (strlen($phone) >= 10 && strlen($phone) <= 15);
}

// Function to validate password
function validatePassword($password) {
    // At least 8 characters, contains at least one letter and one number
    return (strlen($password) >= 8 && preg_match('/[A-Za-z]/', $password) && preg_match('/[0-9]/', $password));
}

// Check if form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Debug: Log that form was submitted
    error_log("Signup form submitted");
    
    // Get and sanitize form data
    $firstName = sanitizeInput($_POST['firstName']);
    $lastName = sanitizeInput($_POST['lastName']);
    $email = sanitizeInput($_POST['email']);
    $phone = sanitizeInput($_POST['phone']);
    $city = sanitizeInput($_POST['city']);
    $region = sanitizeInput($_POST['region']);
    $address = sanitizeInput($_POST['address']);
    $password = $_POST['password'];
    $confirmPassword = $_POST['confirmPassword'];
    $userType = sanitizeInput($_POST['userType']);
    $termsAccepted = isset($_POST['terms']) ? 1 : 0;
    
    // Seller-specific fields (will be NULL for buyers)
    $farmName = ($userType === 'seller') ? sanitizeInput($_POST['farmName'] ?? '') : null;
    $businessType = ($userType === 'seller') ? sanitizeInput($_POST['businessType'] ?? '') : null;
    $description = ($userType === 'seller') ? sanitizeInput($_POST['description'] ?? '') : null;
    
    // Validation
    $errors = [];
    
    if (empty($firstName) || empty($lastName)) {
        $errors[] = "First name and last name are required.";
    }
    
    if (!validateEmail($email)) {
        $errors[] = "Please enter a valid email address.";
    }
    
    if (!validatePhone($phone)) {
        $errors[] = "Please enter a valid phone number.";
    }
    
    if (!validatePassword($password)) {
        $errors[] = "Password must be at least 8 characters long and contain both letters and numbers.";
    }
    
    if ($password !== $confirmPassword) {
        $errors[] = "Passwords do not match.";
    }
    
    if (empty($city) || empty($region) || empty($address)) {
        $errors[] = "All address fields are required.";
    }
    
    if (!$termsAccepted) {
        $errors[] = "You must accept the Terms of Service and Privacy Policy.";
    }
    
    // Additional validation for sellers
    if ($userType === 'seller') {
        if (empty($farmName)) {
            $errors[] = "Farm/Business name is required for sellers.";
        }
        if (empty($businessType)) {
            $errors[] = "Business type is required for sellers.";
        }
    }
    
    // If no errors, proceed with registration
    if (empty($errors)) {
        error_log("No validation errors, attempting database connection");
        $connection = createConnection();
        error_log("Database connection created successfully");
        
        // Check if email already exists
        $checkEmailQuery = "SELECT id FROM users WHERE email = ?";
        $stmt = mysqli_prepare($connection, $checkEmailQuery);
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if (mysqli_num_rows($result) > 0) {
            $errors[] = "An account with this email already exists.";
        } else {
            // Hash password
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            
            // Combine city, region for location field
            $location = $city . ', ' . $region;
            
            // Insert user with all fields in one query
            $insertUserQuery = "INSERT INTO users (
                first_name, last_name, email, phone, password_hash, 
                city, region, address, location, user_type, 
                farm_name, business_type, description, terms_accepted
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $stmt = mysqli_prepare($connection, $insertUserQuery);
            mysqli_stmt_bind_param($stmt, "sssssssssssssi", 
                $firstName, $lastName, $email, $phone, $passwordHash,
                $city, $region, $address, $location, $userType,
                $farmName, $businessType, $description, $termsAccepted
            );
            
            if (mysqli_stmt_execute($stmt)) {
                // Success - redirect to sign in page
                error_log("User registration successful for email: " . $email);
                $_SESSION['success_message'] = "Account created successfully! Please sign in.";
                header("Location: ../sign-in.php");
                exit();
            } else {
                error_log("Database insert failed: " . mysqli_error($connection));
                $errors[] = "Registration failed. Please try again.";
            }
        }
        
        mysqli_stmt_close($stmt);
        closeConnection($connection);
    }
    
    // Store errors in session to display
    if (!empty($errors)) {
        error_log("Validation errors occurred: " . implode(", ", $errors));
        $_SESSION['errors'] = $errors;
        $_SESSION['form_data'] = $_POST; // Preserve form data
        header("Location: ../index.php");
        exit();
    }
} else {
    error_log("Form not submitted via POST method");
}
?>
