<?php
/**
 * Reusable Product Card Component
 * 
 * This component generates consistent product cards across different pages.
 * It accepts a product array and user session data to render a complete
 * product card with all functionality (add to cart, favorites, quick view).
 * 
 * Usage:
 * $product = [...]; // Product array from database
 * $user_data = ['is_logged_in' => boolean, 'user_id' => int, 'user_name' => string];
 * include 'includes/product-card.php';
 * 
 * Required product array keys:
 * - id, name, price, image, quantity, category, location, user_id
 * - first_name, last_name, seller_id (from JOIN with users table)
 */

// Ensure required variables are set
if (!isset($product) || !is_array($product)) {
    echo "<!-- Error: Product data not provided -->";
    return;
}

// Default user data if not provided
if (!isset($user_data)) {
    $user_data = [
        'is_logged_in' => false,
        'user_id' => null,
        'user_name' => null
    ];
}

// Extract user data
$is_logged_in = $user_data['is_logged_in'] ?? false;
$user_id = $user_data['user_id'] ?? null;

// Ensure image helper function is available
if (!function_exists('getProductFirstImage')) {
    function getProductFirstImage($image, $name, $size = '340x240') {
        if (!empty($image)) {
            $images = explode(',', $image);
            $first_image = trim($images[0]);
            if (file_exists($first_image)) {
                return $first_image;
            }
        }
        return 'assets/images/placeholder-product.jpg';
    }
}
?>

<div class="produce-listing-card">
    <div class="produce-image-container">
        <img src="<?php echo getProductFirstImage($product['image'], $product['name'], '340x240'); ?>" 
             alt="<?php echo htmlspecialchars($product['name']); ?>" 
             class="produce-image" 
             loading="lazy">
        
        <!-- Status Badges -->
        <div class="produce-badge-container">
            <div class="produce-status-badges">
                <?php if ($product['quantity'] < 10 && $product['quantity'] > 0): ?>
                    <span class="produce-status-badge low-stock">Low Stock</span>
                <?php elseif ($product['quantity'] == 0): ?>
                    <span class="produce-status-badge out-of-stock">Out of Stock</span>
                <?php endif; ?>
                <?php if (!empty($product['category'])): ?>
                    <span class="produce-status-badge"><?php echo htmlspecialchars($product['category']); ?></span>
                <?php endif; ?>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="produce-quick-actions">
            <?php if ($is_logged_in && $product['user_id'] != $user_id): ?>
                <button class="quick-action-btn favorite-btn" 
                        data-product-id="<?php echo $product['id']; ?>"
                        title="Add to Favorites">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
                    </svg>
                </button>
            <?php endif; ?>
            <button class="quick-action-btn quick-view-btn" 
                    onclick="window.location.href='user-product-detail.php?id=<?php echo $product['id']; ?>'"
                    title="Quick View">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                    <circle cx="12" cy="12" r="3"></circle>
                </svg>
            </button>
        </div>
    </div>

    <div class="card-body">
        <div class="card-info">
            <h3 class="product-name">
                <a href="user-product-detail.php?id=<?php echo $product['id']; ?>" 
                   style="color: inherit; text-decoration: none; transition: color 0.2s ease;"
                   onmouseover="this.style.color='#51cf66'"
                   onmouseout="this.style.color='inherit'">
                    <?php echo htmlspecialchars($product['name']); ?>
                </a>
            </h3>
            
            <!-- Product Rating -->
            <?php if (isset($product['average_rating']) && $product['average_rating'] > 0): ?>
                <div class="product-rating">
                    <div class="star-rating star-rating-small">
                        <?php 
                        $rating = floatval($product['average_rating']);
                        $full_stars = floor($rating);
                        $empty_stars = 5 - $full_stars;
                        
                        // Full stars
                        for ($i = 0; $i < $full_stars; $i++) {
                            echo '<span class="star filled">★</span>';
                        }
                        
                        // Empty stars
                        for ($i = 0; $i < $empty_stars; $i++) {
                            echo '<span class="star empty">☆</span>';
                        }
                        ?>
                        <span class="rating-text"><?php echo number_format($rating, 1); ?></span>
                    </div>
                    <div class="review-count">(<?php echo intval($product['review_count'] ?? 0); ?> reviews)</div>
                </div>
            <?php endif; ?>
            
            <div class="product-price">₵<?php echo number_format($product['price'], 2); ?> <span class="product-price-unit">per item</span></div>
            <div class="product-location">📍 <?php echo htmlspecialchars($product['location'] ?? 'Location not specified'); ?></div>
            
            <!-- Product Meta Info -->
            <div class="product-meta-info">
                <div class="meta-item">
                    <span>👤 <a href="seller-detail.php?seller_id=<?php echo $product['seller_id']; ?>" style="color: #51cf66; text-decoration: none;"><?php echo htmlspecialchars($product['first_name'] . ' ' . $product['last_name']); ?></a></span>
                </div>
                <div class="meta-item">
                    <span>🏷️ <?php echo htmlspecialchars($product['category'] ?? 'General'); ?></span>
                </div>
                <?php if ($product['quantity'] > 0): ?>
                    <div class="stock-indicator <?php echo $product['quantity'] < 10 ? 'low-stock' : ''; ?>">
                        <?php echo $product['quantity']; ?> items available
                    </div>
                <?php else: ?>
                    <div class="stock-indicator out-of-stock">Out of stock</div>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($is_logged_in): ?>
            <?php if ($product['user_id'] != $user_id && $product['quantity'] > 0): ?>
                <div class="quantity-selector-action">
                    <label class="qty-label">Quantity:</label>
                    <div class="qty-controls">
                        <button class="qty-btn qty-decrease">−</button>
                        <input type="number" class="qty-input" value="1" min="1" max="<?php echo $product['quantity']; ?>">
                        <button class="qty-btn qty-increase">+</button>
                    </div>
                    <form method="POST" action="" class="add-to-cart-form" style="width: 100%;">
                        <input type="hidden" name="action" value="add_to_cart">
                        <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                        <input type="hidden" name="quantity" class="quantity-hidden" value="1">
                        <button type="submit" class="add-cart-button">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="9" cy="21" r="1"></circle>
                                <circle cx="20" cy="21" r="1"></circle>
                                <path d="m1 1 4 4 4.68 13.39a2 2 0 0 0 1.92 1.61h9.4a2 2 0 0 0 1.92-1.61L23 6H6"></path>
                            </svg>
                            Add to Cart
                        </button>
                    </form>
                </div>
            <?php elseif ($product['user_id'] == $user_id): ?>
                <div class="product-owner-message">
                    <small style="color: var(--text-secondary);">This is your product</small>
                    <br>
                    <a href="user-dashboard.php" style="color: var(--brand-primary); text-decoration: none; font-weight: var(--font-weight-medium);">Manage in Dashboard</a>
                </div>
            <?php else: ?>
                <button class="add-cart-button" disabled>
                    Out of Stock
                </button>
            <?php endif; ?>
        <?php else: ?>
            <div class="sign-in-message">
                <a href="sign-in.php" style="color: var(--brand-primary); text-decoration: none; font-weight: var(--font-weight-semibold);">Sign in to purchase</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
// Simplified component initialization using global functions
(function() {
    // Generate unique ID for this card to avoid conflicts
    const cardId = 'card_' + Math.random().toString(36).substr(2, 9);
    const currentScript = document.currentScript;
    
    // Find the card element this script belongs to
    let cardElement = null;
    if (currentScript) {
        cardElement = currentScript.previousElementSibling;
        while (cardElement && !cardElement.classList.contains('produce-listing-card')) {
            cardElement = cardElement.previousElementSibling;
        }
        if (cardElement) {
            cardElement.setAttribute('data-card-id', cardId);
        }
    }
    
    // Only initialize once per card
    if (!window.productCardInstances) {
        window.productCardInstances = new Set();
    }
    
    if (window.productCardInstances.has(cardId)) {
        return;
    }
    window.productCardInstances.add(cardId);
    
    // Initialize this card when DOM is ready
    function initCard() {
        if (!cardElement) return;
        
        // Initialize quantity controls - use global functions if available
        const qtyInput = cardElement.querySelector('.qty-input');
        const increaseBtn = cardElement.querySelector('.qty-increase');
        const decreaseBtn = cardElement.querySelector('.qty-decrease');
        const favoriteBtn = cardElement.querySelector('.favorite-btn');
        
        if (qtyInput) {
            // Input validation
            qtyInput.addEventListener('input', function() {
                const min = parseInt(this.getAttribute('min')) || 1;
                const max = parseInt(this.getAttribute('max')) || 999;
                let value = parseInt(this.value);
                
                if (isNaN(value) || value < min) {
                    this.value = min;
                } else if (value > max) {
                    this.value = max;
                }
                
                // Use global function if available, otherwise use local
                if (typeof window.updateQuantityDisplay === 'function') {
                    window.updateQuantityDisplay(this);
                }
                
                // Sync with hidden input
                const card = this.closest('.produce-listing-card');
                const hiddenInput = card.querySelector('.quantity-hidden');
                if (hiddenInput) {
                    hiddenInput.value = this.value;
                }
            });
            
            // Initialize display
            if (typeof window.updateQuantityDisplay === 'function') {
                window.updateQuantityDisplay(qtyInput);
            }
            
            // Sync with hidden input
            const hiddenInput = cardElement.querySelector('.quantity-hidden');
            if (hiddenInput) {
                hiddenInput.value = qtyInput.value;
            }
        }
        
        if (increaseBtn && typeof window.increaseQuantity === 'function') {
            increaseBtn.addEventListener('click', function(e) {
                e.preventDefault();
                window.increaseQuantity(this);
            });
        }
        
        if (decreaseBtn && typeof window.decreaseQuantity === 'function') {
            decreaseBtn.addEventListener('click', function(e) {
                e.preventDefault();
                window.decreaseQuantity(this);
            });
        }
        
        // Use global toggleFavorite function
        if (favoriteBtn && typeof window.toggleFavorite === 'function') {
            favoriteBtn.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                window.toggleFavorite(this);
            });
        }
    }

    // Initialize when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initCard);
    } else {
        initCard();
    }

    // Add minimal CSS if not already added
    if (!document.getElementById('product-card-styles')) {
        const style = document.createElement('style');
        style.id = 'product-card-styles';
        style.textContent = `
            .product-owner-message {
                padding: var(--space-4, 16px);
                background: var(--bg-secondary, #f8f9fa);
                border-radius: var(--radius-lg, 8px);
                text-align: center;
            }
            
            .sign-in-message {
                padding: var(--space-4, 16px);
                background: var(--bg-secondary, #f8f9fa);
                border-radius: var(--radius-lg, 8px);
                text-align: center;
            }
        `;
        document.head.appendChild(style);
    }
})();
</script>