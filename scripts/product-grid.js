/**
 * PRODUCT GRID IMPROVEMENTS
 * Enhanced product grid functionality with quantity controls, cart actions, and loading states
 */

// Quantity Control Functions for Modern Produce Cards
function increaseQuantity(button) {
    const input = button.parentNode.querySelector('.qty-input');
    const max = parseInt(input.getAttribute('max')) || 999;
    const current = parseInt(input.value) || 1;
    
    if (current < max) {
        input.value = current + 1;
        updateQuantityDisplay(input);
        syncHiddenQuantity(input);
    }
}

function decreaseQuantity(button) {
    const input = button.parentNode.querySelector('.qty-input');
    const min = parseInt(input.getAttribute('min')) || 1;
    const current = parseInt(input.value) || 1;
    
    if (current > min) {
        input.value = current - 1;
        updateQuantityDisplay(input);
        syncHiddenQuantity(input);
    }
}

function updateQuantityDisplay(input) {
    const controls = input.parentNode;
    const minusBtn = controls.querySelector('.qty-btn:first-child');
    const plusBtn = controls.querySelector('.qty-btn:last-child');
    const value = parseInt(input.value) || 1;
    const min = parseInt(input.getAttribute('min')) || 1;
    const max = parseInt(input.getAttribute('max')) || 999;
    
    // Update button states
    if (minusBtn) {
        minusBtn.disabled = value <= min;
        minusBtn.style.opacity = value <= min ? '0.5' : '1';
    }
    
    if (plusBtn) {
        plusBtn.disabled = value >= max;
        plusBtn.style.opacity = value >= max ? '0.5' : '1';
    }
}

// Sync quantity with hidden form field for cart submission
function syncHiddenQuantity(input) {
    const card = input.closest('.produce-listing-card');
    const hiddenInput = card.querySelector('.quantity-hidden');
    if (hiddenInput) {
        hiddenInput.value = input.value;
    }
}

// Listen for direct input changes
document.addEventListener('DOMContentLoaded', function() {
    const qtyInputs = document.querySelectorAll('.qty-input');
    qtyInputs.forEach(input => {
        input.addEventListener('input', function() {
            updateQuantityDisplay(this);
            syncHiddenQuantity(this);
        });
        
        // Initialize display
        updateQuantityDisplay(input);
        syncHiddenQuantity(input);
    });
});

// Add to Cart Function
function addToCart(productId, button) {
    const productCard = button.closest('.product-card-enhanced');
    const quantityInput = productCard.querySelector('.quantity-input');
    const quantity = quantityInput ? parseInt(quantityInput.value) : 1;
    
    // Show loading state
    button.classList.add('loading');
    button.disabled = true;
    const originalText = button.innerHTML;
    button.innerHTML = '<span class="icon">⏳</span> Adding...';
    
    // Create form data
    const formData = new FormData();
    formData.append('action', 'add_to_cart');
    formData.append('product_id', productId);
    formData.append('quantity', quantity);
    
    // Send AJAX request
    fetch(window.location.href, {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(data => {
        // Show success feedback
        button.innerHTML = '<span class="icon">✅</span> Added!';
        button.style.background = '#28a745';
        
        // Update cart count if exists
        updateCartCount();
        
        // Reset button after delay
        setTimeout(() => {
            button.classList.remove('loading');
            button.disabled = false;
            button.innerHTML = originalText;
            button.style.background = '';
        }, 2000);
        
        // Show toast notification
        showNotification('Product added to cart!', 'success');
    })
    .catch(error => {
        console.error('Error adding to cart:', error);
        
        // Show error state
        button.innerHTML = '<span class="icon">❌</span> Error';
        button.style.background = '#dc3545';
        
        // Reset button after delay
        setTimeout(() => {
            button.classList.remove('loading');
            button.disabled = false;
            button.innerHTML = originalText;
            button.style.background = '';
        }, 2000);
        
        showNotification('Error adding to cart. Please try again.', 'error');
    });
}

// Favorite Toggle Function
function toggleFavorite(button) {
    console.log('toggleFavorite called with button:', button);
    const productId = button.getAttribute('data-product-id');
    console.log('Product ID from button:', productId);
    
    if (!productId) {
        console.error('Error: Product ID not found');
        showNotification('Error: Product ID not found', 'error');
        return;
    }
    
    const isFavorited = button.classList.contains('favorited') || button.innerHTML.includes('❤️');
    
    // Update button state immediately for better UX
    if (isFavorited) {
        button.classList.remove('favorited');
        button.innerHTML = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path></svg>';
        button.style.background = 'rgba(255, 255, 255, 0.95)';
        button.style.color = '#666';
    } else {
        button.classList.add('favorited');
        button.innerHTML = '❤️';
        button.style.background = '#dc3545';
        button.style.color = 'white';
    }
    
    // Create form data
    const formData = new FormData();
    formData.append('action', isFavorited ? 'remove_from_favorites' : 'add_to_favorites');
    formData.append('product_id', productId);
    
    // Send AJAX request
    fetch(window.location.href, {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(data => {
        const message = isFavorited ? 'Removed from favorites' : 'Added to favorites';
        showNotification(message, 'success');
    })
    .catch(error => {
        console.error('Error toggling favorite:', error);
        
        // Revert button state on error
        if (isFavorited) {
            button.classList.add('favorited');
            button.innerHTML = '❤️';
            button.style.background = '#dc3545';
            button.style.color = 'white';
        } else {
            button.classList.remove('favorited');
            button.innerHTML = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path></svg>';
            button.style.background = 'rgba(255, 255, 255, 0.95)';
            button.style.color = '#666';
        }
        
        showNotification('Error updating favorites. Please try again.', 'error');
    });
}

// Update Cart Count
function updateCartCount() {
    const cartBadge = document.querySelector('.cart-count, .cart-badge');
    if (cartBadge) {
        fetch('get_cart_count.php')
            .then(response => response.json())
            .then(data => {
                cartBadge.textContent = data.count;
                if (data.count > 0) {
                    cartBadge.style.display = 'inline';
                } else {
                    cartBadge.style.display = 'none';
                }
            })
            .catch(error => console.error('Error updating cart count:', error));
    }
}

// Show Notification
function showNotification(message, type = 'info') {
    // Create notification element
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.innerHTML = `
        <span class="notification-message">${message}</span>
        <button class="notification-close" onclick="this.parentElement.remove()">×</button>
    `;
    
    // Add styles
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: ${type === 'success' ? '#28a745' : type === 'error' ? '#dc3545' : '#007bff'};
        color: white;
        padding: 12px 16px;
        border-radius: 8px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        z-index: 10000;
        display: flex;
        align-items: center;
        gap: 10px;
        animation: slideIn 0.3s ease;
        min-width: 200px;
    `;
    
    // Add to page
    document.body.appendChild(notification);
    
    // Auto remove after 3 seconds
    setTimeout(() => {
        notification.style.animation = 'slideOut 0.3s ease';
        setTimeout(() => {
            if (notification.parentElement) {
                notification.remove();
            }
        }, 300);
    }, 3000);
}

// Lazy Loading for Product Images
function initLazyLoading() {
    const images = document.querySelectorAll('img.lazy-load');
    
    if ('IntersectionObserver' in window) {
        const imageObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const img = entry.target;
                    
                    // Create placeholder while loading
                    if (!img.src && img.dataset.src) {
                        img.src = img.dataset.src;
                    }
                    
                    img.onload = () => {
                        img.classList.add('loaded');
                    };
                    
                    observer.unobserve(img);
                }
            });
        });
        
        images.forEach(img => imageObserver.observe(img));
    } else {
        // Fallback for browsers without IntersectionObserver
        images.forEach(img => {
            if (img.dataset.src) {
                img.src = img.dataset.src;
            }
        });
    }
}

// Initialize Product Grid on Page Load
document.addEventListener('DOMContentLoaded', function() {
    // Initialize lazy loading
    initLazyLoading();
    
    // Initialize quantity controls
    document.querySelectorAll('.quantity-input').forEach(input => {
        updateQuantityDisplay(input);
        
        // Add input validation
        input.addEventListener('input', function() {
            const min = parseInt(this.getAttribute('min'));
            const max = parseInt(this.getAttribute('max'));
            let value = parseInt(this.value);
            
            if (isNaN(value) || value < min) {
                this.value = min;
            } else if (value > max) {
                this.value = max;
            }
            
            updateQuantityDisplay(this);
        });
    });
    
    // Add click handlers for favorite buttons
    document.querySelectorAll('.favorite-btn').forEach(button => {
        console.log('Found favorite button:', button);
        console.log('Product ID:', button.getAttribute('data-product-id'));
        
        button.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            console.log('Favorite button clicked!', this);
            toggleFavorite(this);
        });
    });
    
    // Add click handlers for quantity buttons
    document.querySelectorAll('.quantity-btn.plus').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            increaseQuantity(this);
        });
    });
    
    document.querySelectorAll('.quantity-btn.minus').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            decreaseQuantity(this);
        });
    });
    
    // Add click handlers for add to cart buttons with product ID
    document.querySelectorAll('.add-to-cart-btn').forEach(button => {
        button.addEventListener('click', function(e) {
            // Check if this is already a form submission button
            if (this.type !== 'submit') {
                e.preventDefault();
                const productCard = this.closest('.product-card-enhanced');
                const productId = productCard.querySelector('[data-product-id]')?.getAttribute('data-product-id') ||
                                 productCard.querySelector('input[name="product_id"]')?.value;
                if (productId) {
                    addToCart(productId, this);
                }
            }
        });
    });
    
    // Add keyboard navigation for product cards
    document.querySelectorAll('.product-card-enhanced').forEach(card => {
        card.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' || e.key === ' ') {
                const viewBtn = this.querySelector('.view-btn');
                if (viewBtn) {
                    viewBtn.click();
                }
            }
        });
    });
    
    // Initialize skeleton loading states
    initSkeletonLoading();
    
    // Re-initialize handlers when new content is loaded dynamically
    reinitializeHandlers();
});

// Function to reinitialize handlers for dynamically loaded content
function reinitializeHandlers() {
    // This function can be called after AJAX content loads
    setTimeout(() => {
        // Re-bind favorite buttons
        document.querySelectorAll('.favorite-btn:not([data-initialized])').forEach(button => {
            button.setAttribute('data-initialized', 'true');
            button.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                toggleFavorite(this);
            });
        });
        
        // Re-bind quantity controls
        document.querySelectorAll('.quantity-btn.plus:not([data-initialized])').forEach(button => {
            button.setAttribute('data-initialized', 'true');
            button.addEventListener('click', function(e) {
                e.preventDefault();
                increaseQuantity(this);
            });
        });
        
        document.querySelectorAll('.quantity-btn.minus:not([data-initialized])').forEach(button => {
            button.setAttribute('data-initialized', 'true');
            button.addEventListener('click', function(e) {
                e.preventDefault();
                decreaseQuantity(this);
            });
        });
    }, 100);
}

// Skeleton Loading for Dynamic Content
function initSkeletonLoading() {
    // Show skeleton loaders for any grids that are loading content
    const loadingGrids = document.querySelectorAll('[data-loading="true"]');
    
    loadingGrids.forEach(grid => {
        const skeletonCount = parseInt(grid.dataset.skeletonCount) || 6;
        
        for (let i = 0; i < skeletonCount; i++) {
            const skeleton = createSkeletonCard();
            grid.appendChild(skeleton);
        }
    });
}

function createSkeletonCard() {
    const skeleton = document.createElement('div');
    skeleton.className = 'product-skeleton';
    skeleton.innerHTML = `
        <div class="skeleton-image skeleton-animation"></div>
        <div class="skeleton-content">
            <div class="skeleton-title skeleton-animation"></div>
            <div class="skeleton-description skeleton-animation"></div>
            <div class="skeleton-description skeleton-animation"></div>
            <div class="skeleton-price skeleton-animation"></div>
        </div>
        <div class="skeleton-actions">
            <div class="skeleton-quantity skeleton-animation"></div>
            <div class="skeleton-button skeleton-animation"></div>
        </div>
    `;
    return skeleton;
}

// Remove skeleton loaders
function removeSkeletonLoaders(grid) {
    const skeletons = grid.querySelectorAll('.product-skeleton');
    skeletons.forEach(skeleton => skeleton.remove());
    grid.removeAttribute('data-loading');
}

// Add CSS animations
const style = document.createElement('style');
style.textContent = `
    @keyframes slideIn {
        from { transform: translateX(100%); opacity: 0; }
        to { transform: translateX(0); opacity: 1; }
    }
    
    @keyframes slideOut {
        from { transform: translateX(0); opacity: 1; }
        to { transform: translateX(100%); opacity: 0; }
    }
    
    .product-image-enhanced.loaded {
        opacity: 1;
        transition: opacity 0.3s ease;
    }
    
    .product-image-enhanced:not(.loaded) {
        opacity: 0.7;
        background: linear-gradient(45deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%);
        background-size: 200% 200%;
        animation: loading 1.5s infinite;
    }
    
    .notification-close {
        background: none;
        border: none;
        color: white;
        font-size: 18px;
        cursor: pointer;
        padding: 0;
        width: 20px;
        height: 20px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    .notification-close:hover {
        opacity: 0.8;
    }
`;
document.head.appendChild(style);
