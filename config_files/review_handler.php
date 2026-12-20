<?php
/**
 * Review Handler - AJAX endpoint for review operations
 */

session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'You must be logged in to submit reviews.']);
    exit();
}

require_once 'config.php';
require_once 'review_helper.php';

$user_id = $_SESSION['user_id'];
$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'add_review':
        handleAddReview($user_id);
        break;
        
    case 'update_review':
        handleUpdateReview($user_id);
        break;
        
    case 'load_reviews':
        handleLoadReviews();
        break;
        
    case 'load_more_reviews':
        handleLoadMoreReviews();
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action.']);
        break;
}

/**
 * Handle adding a new review
 */
function handleAddReview($user_id) {
    $product_id = intval($_POST['product_id'] ?? 0);
    $rating = intval($_POST['rating'] ?? 0);
    $review_text = trim($_POST['review_text'] ?? '');
    
    if ($product_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid product ID.']);
        return;
    }
    
    // Get order ID for this review
    $order_id = getOrderIdForReview($user_id, $product_id);
    
    if (!$order_id) {
        echo json_encode(['success' => false, 'message' => 'You must purchase this product before reviewing it.']);
        return;
    }
    
    $result = addReview($user_id, $product_id, $order_id, $rating, $review_text);
    echo json_encode($result);
}

/**
 * Handle updating an existing review
 */
function handleUpdateReview($user_id) {
    $review_id = intval($_POST['review_id'] ?? 0);
    $rating = intval($_POST['rating'] ?? 0);
    $review_text = trim($_POST['review_text'] ?? '');
    
    if ($review_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid review ID.']);
        return;
    }
    
    $result = updateReview($review_id, $user_id, $rating, $review_text);
    echo json_encode($result);
}

/**
 * Handle loading reviews for a product
 */
function handleLoadReviews() {
    $product_id = intval($_GET['product_id'] ?? 0);
    $limit = 3; // Show top 3 reviews initially
    
    if ($product_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid product ID.']);
        return;
    }
    
    $reviews = getProductReviews($product_id, $limit);
    $totalReviews = getProductReviewCount($product_id);
    $stats = getProductReviewStats($product_id);
    
    $html = generateReviewsHTML($reviews, $stats, $totalReviews, $limit);
    
    echo json_encode([
        'success' => true,
        'html' => $html,
        'total_reviews' => $totalReviews
    ]);
}

/**
 * Handle loading more reviews
 */
function handleLoadMoreReviews() {
    $product_id = intval($_GET['product_id'] ?? 0);
    $offset = intval($_GET['offset'] ?? 0);
    $limit = 5; // Load 5 more reviews at a time
    
    if ($product_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid product ID.']);
        return;
    }
    
    $reviews = getProductReviews($product_id, $limit, $offset);
    $totalReviews = getProductReviewCount($product_id);
    
    $html = '';
    foreach ($reviews as $review) {
        $html .= generateReviewItemHTML($review);
    }
    
    $hasMore = ($offset + $limit) < $totalReviews;
    
    echo json_encode([
        'success' => true,
        'html' => $html,
        'has_more' => $hasMore
    ]);
}

/**
 * Generate complete reviews section HTML
 */
function generateReviewsHTML($reviews, $stats, $totalReviews, $limit) {
    $average_rating = floatval($stats['average_rating'] ?? 0);
    $total_reviews = intval($stats['total_reviews'] ?? 0);
    
    $html = '<div class="reviews-header">';
    $html .= '<div class="reviews-summary">';
    $html .= '<div class="reviews-stats">';
    
    if ($total_reviews > 0) {
        $html .= '<div class="average-rating">' . number_format($average_rating, 1) . '</div>';
        $html .= generateStarRating($average_rating, false, 'star-rating-large');
        $html .= '<div class="total-reviews">Based on ' . $total_reviews . ' review' . ($total_reviews !== 1 ? 's' : '') . '</div>';
    } else {
        $html .= '<div class="average-rating">No ratings yet</div>';
        $html .= '<div class="total-reviews">Be the first to review this product</div>';
    }
    
    $html .= '</div>';
    $html .= '</div>';
    $html .= '</div>';
    
    if (!empty($reviews)) {
        $html .= '<div class="reviews-list">';
        foreach ($reviews as $review) {
            $html .= generateReviewItemHTML($review);
        }
        $html .= '</div>';
        
        // Show more button if there are more reviews
        if ($totalReviews > $limit) {
            $html .= '<div class="show-more-reviews">';
            $html .= '<button type="button" class="show-more-btn" id="showMoreReviews">';
            $html .= 'Show More Reviews (' . ($totalReviews - $limit) . ' remaining)';
            $html .= '</button>';
            $html .= '</div>';
        }
    } else {
        $html .= '<div class="reviews-empty">';
        $html .= '<h3>No reviews yet</h3>';
        $html .= '<p>Be the first to review this product and help other customers make informed decisions.</p>';
        $html .= '</div>';
    }
    
    return $html;
}

/**
 * Generate individual review item HTML
 */
function generateReviewItemHTML($review) {
    $reviewer_name = htmlspecialchars($review['first_name'] . ' ' . $review['last_name']);
    $review_text = htmlspecialchars($review['review_text']);
    $rating = intval($review['rating']);
    $created_at = $review['created_at'];
    $is_edited = intval($review['is_edited']);
    $user_id = $_SESSION['user_id'] ?? 0;
    $review_user_id = intval($review['user_id']);
    
    // Profile image
    $profile_image = $review['profile_image'] ?? '';
    $avatar_content = '';
    if ($profile_image && file_exists('../' . $profile_image)) {
        $avatar_content = '<img src="' . htmlspecialchars($profile_image) . '" alt="' . $reviewer_name . '">';
    } else {
        $avatar_content = strtoupper(substr($review['first_name'], 0, 1) . substr($review['last_name'], 0, 1));
    }
    
    $html = '<div class="review-item">';
    $html .= '<div class="review-header">';
    $html .= '<div class="reviewer-info">';
    $html .= '<div class="reviewer-avatar">' . $avatar_content . '</div>';
    $html .= '<div class="reviewer-details">';
    $html .= '<h4>' . $reviewer_name . '</h4>';
    $html .= '<div class="review-date">' . formatReviewDate($created_at) . '</div>';
    $html .= '</div>';
    $html .= '</div>';
    $html .= '<div class="review-meta">';
    $html .= generateStarRating($rating, false);
    $html .= '<div class="verified-purchase">Verified Purchase</div>';
    $html .= '</div>';
    $html .= '</div>';
    
    $html .= '<div class="review-content">';
    $html .= '<p class="review-text">' . $review_text . '</p>';
    $html .= '</div>';
    
    // Show edit button if this is the user's review and within 30 days
    if ($user_id === $review_user_id && canEditReview($created_at)) {
        $html .= '<div class="review-actions">';
        $html .= '<button type="button" class="edit-review-btn" ';
        $html .= 'data-review-id="' . $review['id'] . '" ';
        $html .= 'data-rating="' . $rating . '" ';
        $html .= 'data-review-text="' . htmlspecialchars($review_text) . '">';
        $html .= 'Edit Review</button>';
        
        if ($is_edited) {
            $html .= '<span class="edited-indicator">(edited)</span>';
        }
        
        $html .= '</div>';
    }
    
    $html .= '</div>';
    
    return $html;
}

/**
 * Format review date
 */
function formatReviewDate($dateString) {
    $date = new DateTime($dateString);
    $now = new DateTime();
    $diff = $now->diff($date);
    
    if ($diff->days === 0) {
        return 'Today';
    } elseif ($diff->days === 1) {
        return 'Yesterday';
    } elseif ($diff->days < 7) {
        return $diff->days . ' days ago';
    } elseif ($diff->days < 30) {
        $weeks = floor($diff->days / 7);
        return $weeks . ' week' . ($weeks > 1 ? 's' : '') . ' ago';
    } else {
        return $date->format('M j, Y');
    }
}
?>
