<?php
/**
 * Reviews Helper Functions
 * Handles all review-related database operations
 */

/**
 * Check if user can review a specific product
 * User must have purchased the product and not already reviewed it
 */
function canUserReviewProduct($user_id, $product_id) {
    $conn = createConnection();
    
    // Check if user has purchased this product and order is delivered
    $purchase_check = "SELECT DISTINCT o.id as order_id 
                      FROM orders o 
                      JOIN order_items oi ON o.id = oi.order_id 
                      WHERE o.buyer_id = ? AND oi.product_id = ? AND o.status = 'delivered'";
    
    $stmt = mysqli_prepare($conn, $purchase_check);
    mysqli_stmt_bind_param($stmt, "ii", $user_id, $product_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $orders = mysqli_fetch_all($result, MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);
    
    if (empty($orders)) {
        closeConnection($conn);
        return false;
    }
    
    // Check if user has already reviewed this product
    $review_check = "SELECT id FROM reviews WHERE user_id = ? AND product_id = ?";
    $stmt = mysqli_prepare($conn, $review_check);
    mysqli_stmt_bind_param($stmt, "ii", $user_id, $product_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $existing_review = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
    
    closeConnection($conn);
    
    // User can review if they haven't already reviewed
    return !$existing_review;
}

/**
 * Get the most recent order ID for a user's purchase of a product
 */
function getOrderIdForReview($user_id, $product_id) {
    $conn = createConnection();
    
    $query = "SELECT o.id as order_id 
              FROM orders o 
              JOIN order_items oi ON o.id = oi.order_id 
              WHERE o.buyer_id = ? AND oi.product_id = ? AND o.status = 'delivered'
              ORDER BY o.created_at DESC 
              LIMIT 1";
    
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "ii", $user_id, $product_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $order = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
    
    closeConnection($conn);
    
    return $order ? $order['order_id'] : null;
}

/**
 * Add a new review
 */
function addReview($user_id, $product_id, $order_id, $rating, $review_text) {
    $conn = createConnection();
    
    // Validate rating
    if ($rating < 1 || $rating > 5) {
        closeConnection($conn);
        return ['success' => false, 'message' => 'Rating must be between 1 and 5 stars.'];
    }
    
    // Validate review text length
    $review_text = trim($review_text);
    if (strlen($review_text) < 10 || strlen($review_text) > 500) {
        closeConnection($conn);
        return ['success' => false, 'message' => 'Review text must be between 10 and 500 characters.'];
    }
    
    // Check if user can review this product
    if (!canUserReviewProduct($user_id, $product_id)) {
        closeConnection($conn);
        return ['success' => false, 'message' => 'You cannot review this product. You must purchase it first or you have already reviewed it.'];
    }
    
    $query = "INSERT INTO reviews (user_id, product_id, order_id, rating, review_text) VALUES (?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "iiiis", $user_id, $product_id, $order_id, $rating, $review_text);
    
    if (mysqli_stmt_execute($stmt)) {
        $review_id = mysqli_insert_id($conn);
        mysqli_stmt_close($stmt);
        
        // Manually update ratings since we don't have triggers
        updateProductRatings($product_id);
        updateSellerRatings($product_id);
        
        closeConnection($conn);
        return ['success' => true, 'message' => 'Review added successfully!', 'review_id' => $review_id];
    } else {
        $error = mysqli_error($conn);
        mysqli_stmt_close($stmt);
        closeConnection($conn);
        return ['success' => false, 'message' => 'Error adding review: ' . $error];
    }
}

/**
 * Update an existing review (only if within 30 days)
 */
function updateReview($review_id, $user_id, $rating, $review_text) {
    $conn = createConnection();
    
    // Check if review exists and belongs to user and is within 30 days
    $check_query = "SELECT id, created_at FROM reviews WHERE id = ? AND user_id = ?";
    $stmt = mysqli_prepare($conn, $check_query);
    mysqli_stmt_bind_param($stmt, "ii", $review_id, $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $review = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
    
    if (!$review) {
        closeConnection($conn);
        return ['success' => false, 'message' => 'Review not found or you do not have permission to edit it.'];
    }
    
    // Check if within 30 days
    $created_time = strtotime($review['created_at']);
    $current_time = time();
    $days_diff = ($current_time - $created_time) / (60 * 60 * 24);
    
    if ($days_diff > 30) {
        closeConnection($conn);
        return ['success' => false, 'message' => 'You can only edit reviews within 30 days of creation.'];
    }
    
    // Validate new data
    if ($rating < 1 || $rating > 5) {
        closeConnection($conn);
        return ['success' => false, 'message' => 'Rating must be between 1 and 5 stars.'];
    }
    
    $review_text = trim($review_text);
    if (strlen($review_text) < 10 || strlen($review_text) > 500) {
        closeConnection($conn);
        return ['success' => false, 'message' => 'Review text must be between 10 and 500 characters.'];
    }
    
    $update_query = "UPDATE reviews SET rating = ?, review_text = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ? AND user_id = ?";
    $stmt = mysqli_prepare($conn, $update_query);
    mysqli_stmt_bind_param($stmt, "isii", $rating, $review_text, $review_id, $user_id);
    
    if (mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        
        // Get product_id for rating updates
        $product_query = "SELECT product_id FROM reviews WHERE id = ?";
        $product_stmt = mysqli_prepare($conn, $product_query);
        mysqli_stmt_bind_param($product_stmt, "i", $review_id);
        mysqli_stmt_execute($product_stmt);
        $product_result = mysqli_stmt_get_result($product_stmt);
        $review_data = mysqli_fetch_assoc($product_result);
        mysqli_stmt_close($product_stmt);
        
        if ($review_data) {
            // Manually update ratings
            updateProductRatings($review_data['product_id']);
            updateSellerRatings($review_data['product_id']);
        }
        
        closeConnection($conn);
        return ['success' => true, 'message' => 'Review updated successfully!'];
    } else {
        $error = mysqli_error($conn);
        mysqli_stmt_close($stmt);
        closeConnection($conn);
        return ['success' => false, 'message' => 'Error updating review: ' . $error];
    }
}

/**
 * Get reviews for a product with pagination
 */
function getProductReviews($product_id, $limit = 3, $offset = 0) {
    $conn = createConnection();
    
    $query = "SELECT r.*, u.first_name, u.last_name, u.profile_image,
                     CASE WHEN r.created_at != r.updated_at THEN 1 ELSE 0 END as is_edited
              FROM reviews r 
              JOIN users u ON r.user_id = u.id 
              WHERE r.product_id = ? 
              ORDER BY r.created_at DESC 
              LIMIT ? OFFSET ?";
    
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "iii", $product_id, $limit, $offset);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $reviews = mysqli_fetch_all($result, MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);
    
    closeConnection($conn);
    
    return $reviews;
}

/**
 * Get total count of reviews for a product
 */
function getProductReviewCount($product_id) {
    $conn = createConnection();
    
    $query = "SELECT COUNT(*) as total FROM reviews WHERE product_id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "i", $product_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $count = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
    
    closeConnection($conn);
    
    return $count['total'];
}

/**
 * Get review statistics for a product
 */
function getProductReviewStats($product_id) {
    $conn = createConnection();
    
    $query = "SELECT 
                AVG(rating) as average_rating,
                COUNT(*) as total_reviews,
                SUM(CASE WHEN rating = 5 THEN 1 ELSE 0 END) as five_star,
                SUM(CASE WHEN rating = 4 THEN 1 ELSE 0 END) as four_star,
                SUM(CASE WHEN rating = 3 THEN 1 ELSE 0 END) as three_star,
                SUM(CASE WHEN rating = 2 THEN 1 ELSE 0 END) as two_star,
                SUM(CASE WHEN rating = 1 THEN 1 ELSE 0 END) as one_star
              FROM reviews 
              WHERE product_id = ?";
    
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "i", $product_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $stats = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
    
    closeConnection($conn);
    
    return $stats;
}

/**
 * Get user's existing review for a product
 */
function getUserReviewForProduct($user_id, $product_id) {
    $conn = createConnection();
    
    $query = "SELECT * FROM reviews WHERE user_id = ? AND product_id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "ii", $user_id, $product_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $review = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
    
    closeConnection($conn);
    
    return $review;
}

/**
 * Generate star rating HTML
 */
function generateStarRating($rating, $show_rating_text = true, $class_prefix = '') {
    $rating = floatval($rating);
    $full_stars = floor($rating);
    $empty_stars = 5 - $full_stars;
    
    $html = '<div class="' . $class_prefix . 'star-rating">';
    
    // Full stars
    for ($i = 0; $i < $full_stars; $i++) {
        $html .= '<span class="star filled">★</span>';
    }
    
    // Empty stars
    for ($i = 0; $i < $empty_stars; $i++) {
        $html .= '<span class="star empty">☆</span>';
    }
    
    if ($show_rating_text && $rating > 0) {
        $html .= '<span class="rating-text">' . number_format($rating, 1) . '</span>';
    }
    
    $html .= '</div>';
    
    return $html;
}

/**
 * Check if a review can be edited (within 30 days)
 */
function canEditReview($review_created_at) {
    $created_time = strtotime($review_created_at);
    $current_time = time();
    $days_diff = ($current_time - $created_time) / (60 * 60 * 24);
    
    return $days_diff <= 30;
}

/**
 * Update product ratings manually
 */
function updateProductRatings($product_id) {
    $conn = createConnection();
    
    $update_query = "UPDATE products p SET 
        average_rating = (
            SELECT COALESCE(AVG(rating), 0) 
            FROM reviews 
            WHERE product_id = ?
        ),
        review_count = (
            SELECT COUNT(*) 
            FROM reviews 
            WHERE product_id = ?
        )
        WHERE p.id = ?";
    
    $stmt = mysqli_prepare($conn, $update_query);
    mysqli_stmt_bind_param($stmt, "iii", $product_id, $product_id, $product_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    
    closeConnection($conn);
}

/**
 * Update seller ratings manually
 */
function updateSellerRatings($product_id) {
    $conn = createConnection();
    
    // Get seller ID from product
    $seller_query = "SELECT user_id FROM products WHERE id = ?";
    $stmt = mysqli_prepare($conn, $seller_query);
    mysqli_stmt_bind_param($stmt, "i", $product_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $product = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
    
    if (!$product) {
        closeConnection($conn);
        return;
    }
    
    $seller_id = $product['user_id'];
    
    // Calculate seller's average rating and total reviews
    $calc_query = "SELECT 
        COALESCE(AVG(r.rating), 0) as average_rating,
        COUNT(r.id) as total_reviews
        FROM reviews r
        JOIN products p ON r.product_id = p.id
        WHERE p.user_id = ?";
    
    $stmt = mysqli_prepare($conn, $calc_query);
    mysqli_stmt_bind_param($stmt, "i", $seller_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $stats = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
    
    // Update seller_ratings table
    $update_seller_ratings = "INSERT INTO seller_ratings (seller_id, average_rating, total_reviews)
        VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE
        average_rating = VALUES(average_rating),
        total_reviews = VALUES(total_reviews)";
    
    $stmt = mysqli_prepare($conn, $update_seller_ratings);
    mysqli_stmt_bind_param($stmt, "idi", $seller_id, $stats['average_rating'], $stats['total_reviews']);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    
    // Update users table
    $update_users = "UPDATE users SET 
        average_rating = ?,
        total_reviews = ?
        WHERE id = ?";
    
    $stmt = mysqli_prepare($conn, $update_users);
    mysqli_stmt_bind_param($stmt, "dii", $stats['average_rating'], $stats['total_reviews'], $seller_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    
    closeConnection($conn);
}
?>
