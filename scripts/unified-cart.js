/**
 * Unified Cart Management System
 * Modern, simplified cart functionality without seller grouping
 */

class UnifiedCartManager {
  constructor() {
    this.init();
    this.apiEndpoint = window.location.href;
    this.isProcessing = false;
  }

  init() {
    this.bindEvents();
    this.initNotificationSystem();
    this.updateCartTotals();
  }

  bindEvents() {
    // Prevent multiple submissions
    document.addEventListener('keydown', (e) => {
      if (e.ctrlKey && e.key === 'Enter') {
        this.placeOrder(e);
      }
    });

    // Auto-save form data
    this.autoSaveFormData();
  }

  // Update quantity for a cart item
  async updateQuantity(cartId, newQuantity) {
    if (this.isProcessing) return;
    
    const quantity = parseInt(newQuantity);
    if (quantity < 1) {
      this.showNotification('Quantity must be at least 1', 'error');
      return;
    }

    const cartItem = document.querySelector(`[data-cart-id="${cartId}"]`);
    const quantityInput = cartItem.querySelector('.quantity-input');
    const maxQuantity = parseInt(quantityInput.getAttribute('max'));

    if (quantity > maxQuantity) {
      this.showNotification(`Maximum available quantity is ${maxQuantity}`, 'warning');
      quantityInput.value = maxQuantity;
      return;
    }

    this.isProcessing = true;
    this.showLoadingState(cartItem, true);

    try {
      const formData = new FormData();
      formData.append('action', 'update_quantity');
      formData.append('cart_id', cartId);
      formData.append('quantity', quantity);

      const response = await fetch(this.apiEndpoint, {
        method: 'POST',
        body: formData
      });

      const result = await response.json();

      if (result.success) {
        this.updateItemDisplay(cartId, quantity);
        this.updateCartTotals();
        this.showNotification(result.message, 'success');
      } else {
        this.revertQuantityInput(cartId);
        this.showNotification(result.message, 'error');
      }
    } catch (error) {
      console.error('Error updating quantity:', error);
      this.revertQuantityInput(cartId);
      this.showNotification('Failed to update quantity. Please try again.', 'error');
    } finally {
      this.isProcessing = false;
      this.showLoadingState(cartItem, false);
    }
  }

  // Remove item from cart
  async removeItem(cartId) {
    if (this.isProcessing) return;

    const cartItem = document.querySelector(`[data-cart-id="${cartId}"]`);
    const itemName = cartItem.querySelector('.item-name').textContent;

    if (!confirm(`Remove "${itemName}" from your cart?`)) {
      return;
    }

    this.isProcessing = true;
    this.showLoadingState(cartItem, true);

    try {
      const formData = new FormData();
      formData.append('action', 'remove_item');
      formData.append('cart_id', cartId);

      const response = await fetch(this.apiEndpoint, {
        method: 'POST',
        body: formData
      });

      const result = await response.json();

      if (result.success) {
        this.animateItemRemoval(cartId);
        this.showNotification(result.message, 'success');
      } else {
        this.showNotification(result.message, 'error');
      }
    } catch (error) {
      console.error('Error removing item:', error);
      this.showNotification('Failed to remove item. Please try again.', 'error');
    } finally {
      this.isProcessing = false;
      this.showLoadingState(cartItem, false);
    }
  }

  // Clear entire cart
  async clearCart() {
    if (this.isProcessing) return;

    const itemCount = document.querySelectorAll('.cart-item').length;
    const confirmMessage = `Are you sure you want to remove all ${itemCount} items from your cart? This action cannot be undone.`;

    if (!confirm(confirmMessage)) {
      return;
    }

    this.isProcessing = true;
    this.showGlobalLoading(true);

    try {
      const formData = new FormData();
      formData.append('action', 'clear_cart');

      const response = await fetch(this.apiEndpoint, {
        method: 'POST',
        body: formData
      });

      const result = await response.json();

      if (result.success) {
        this.animateAllItemsRemoval();
        this.showNotification(result.message, 'success');
        
        // Redirect to empty cart state after animation
        setTimeout(() => {
          window.location.reload();
        }, 1500);
      } else {
        this.showNotification(result.message, 'error');
      }
    } catch (error) {
      console.error('Error clearing cart:', error);
      this.showNotification('Failed to clear cart. Please try again.', 'error');
    } finally {
      this.isProcessing = false;
      this.showGlobalLoading(false);
    }
  }

  // Place order
  async placeOrder(event) {
    event.preventDefault();
    
    if (this.isProcessing) return;

    const form = document.getElementById('orderForm');
    const formData = new FormData(form);

    // Validate form
    if (!this.validateOrderForm(formData)) {
      return;
    }

    this.isProcessing = true;
    this.showGlobalLoading(true);

    try {
      formData.append('action', 'place_order');

      const response = await fetch(this.apiEndpoint, {
        method: 'POST',
        body: formData
      });

      const result = await response.json();

      if (result.success) {
        this.showNotification(result.message, 'success');
        
        // Clear form data from storage
        this.clearFormData();
        
        // Redirect to payment page with order ID
        setTimeout(() => {
          window.location.href = `user-checkout-payment.php?order_id=${result.order_id}`;
        }, 2000);
      } else {
        this.showNotification(result.message, 'error');
      }
    } catch (error) {
      console.error('Error placing order:', error);
      this.showNotification('Failed to place order. Please try again.', 'error');
    } finally {
      this.isProcessing = false;
      this.showGlobalLoading(false);
    }
  }

  // Update item display after quantity change
  updateItemDisplay(cartId, quantity) {
    const cartItem = document.querySelector(`[data-cart-id="${cartId}"]`);
    const quantityInput = cartItem.querySelector('.quantity-input');
    const unitPriceText = cartItem.querySelector('.unit-price').textContent;
    const totalPriceElement = cartItem.querySelector('.total-price');

    // Update quantity input
    quantityInput.value = quantity;

    // Calculate and update total price
    const unitPrice = parseFloat(unitPriceText.replace(/[^0-9.]/g, ''));
    const newTotal = unitPrice * quantity;
    totalPriceElement.textContent = `₵${newTotal.toFixed(2)}`;

    // Update quantity control buttons
    const decreaseBtn = cartItem.querySelector('.quantity-btn.decrease');
    const increaseBtn = cartItem.querySelector('.quantity-btn.increase');
    const maxQuantity = parseInt(quantityInput.getAttribute('max'));

    decreaseBtn.disabled = quantity <= 1;
    increaseBtn.disabled = quantity >= maxQuantity;

    // Add visual feedback
    cartItem.style.transform = 'scale(1.02)';
    setTimeout(() => {
      cartItem.style.transform = 'scale(1)';
    }, 200);

    // Update cart totals immediately
    this.updateCartTotals();
  }

  // Update cart totals
  updateCartTotals() {
    const cartItems = document.querySelectorAll('.cart-item');
    let subtotal = 0;
    let totalQuantity = 0;

    // Calculate subtotal and total quantity from current cart items
    cartItems.forEach(item => {
      const quantityInput = item.querySelector('.quantity-input');
      const unitPriceText = item.querySelector('.unit-price').textContent;
      
      const quantity = parseInt(quantityInput.value);
      const unitPrice = parseFloat(unitPriceText.replace(/[^0-9.]/g, ''));
      
      subtotal += unitPrice * quantity;
      totalQuantity += quantity;
    });

    // Calculate delivery cost based on subtotal
    const deliveryCost = this.calculateDeliveryFee(subtotal);
    const total = subtotal + deliveryCost;

    const summary = {
      subtotal: subtotal,
      total_quantity: totalQuantity,
      delivery_cost: deliveryCost,
      total: total,
      free_delivery: subtotal >= 100
    };

    // Update summary display
    this.updateSummaryDisplay(summary);
  }

  // Calculate delivery fee (matching PHP logic)
  calculateDeliveryFee(subtotal) {
    if (subtotal >= 100) return 0; // Free delivery for orders over ₵100
    if (subtotal >= 50) return 5;  // ₵5 for orders ₵50-₵99
    return 10; // ₵10 for orders under ₵50
  }

  // Update summary display
  updateSummaryDisplay(summary) {
    const summaryRows = document.querySelectorAll('.summary-row');
    
    summaryRows.forEach(row => {
      const label = row.querySelector('.summary-label');
      const value = row.querySelector('.summary-value');
      
      if (label.textContent.includes('Items')) {
        label.textContent = `Items (${summary.total_quantity})`;
        value.textContent = `₵${summary.subtotal.toFixed(2)}`;
      } else if (label.textContent.includes('Delivery')) {
        if (summary.free_delivery) {
          value.innerHTML = 'FREE';
        } else {
          value.textContent = `₵${summary.delivery_cost.toFixed(2)}`;
        }
      } else if (label.textContent.includes('Total')) {
        value.textContent = `₵${summary.total.toFixed(2)}`;
      }
    });

    // Update checkout button
    const checkoutBtn = document.querySelector('.checkout-btn .btn-text');
    if (checkoutBtn) {
      checkoutBtn.textContent = `Place Order - ₵${summary.total.toFixed(2)}`;
    }

    // Update delivery promo
    const deliveryPromo = document.querySelector('.delivery-promo');
    if (deliveryPromo) {
      if (summary.free_delivery || summary.subtotal >= 100) {
        deliveryPromo.style.display = 'none';
      } else {
        deliveryPromo.style.display = 'flex';
        const needed = 100 - summary.subtotal;
        deliveryPromo.innerHTML = `
          <span class="promo-icon">🎯</span>
          <small>Add ₵${needed.toFixed(2)} more for free delivery!</small>
        `;
      }
    }

    // Update page header if exists
    const cartSummaryText = document.querySelector('.cart-summary-text');
    if (cartSummaryText) {
      cartSummaryText.textContent = `${summary.total_quantity} items in your cart`;
    }
  }

  // Validate order form
  validateOrderForm(formData) {
    const deliveryAddress = formData.get('delivery_address').trim();
    const phoneNumber = formData.get('phone_number').trim();

    if (!deliveryAddress) {
      this.showNotification('Please enter your delivery address', 'error');
      document.getElementById('delivery_address').focus();
      return false;
    }

    if (!phoneNumber) {
      this.showNotification('Please enter your phone number', 'error');
      document.getElementById('phone_number').focus();
      return false;
    }

    // Validate phone number format (basic)
    const phoneRegex = /^[\+]?[1-9][\d]{0,15}$/;
    if (!phoneRegex.test(phoneNumber.replace(/[^\d+]/g, ''))) {
      this.showNotification('Please enter a valid phone number', 'error');
      document.getElementById('phone_number').focus();
      return false;
    }

    return true;
  }

  // Revert quantity input to previous value
  revertQuantityInput(cartId) {
    // For now, just reload the page to get correct values
    // In a more sophisticated app, we'd store the previous value
    setTimeout(() => {
      window.location.reload();
    }, 1000);
  }

  // Animate item removal
  animateItemRemoval(cartId) {
    const cartItem = document.querySelector(`[data-cart-id="${cartId}"]`);
    if (cartItem) {
      cartItem.style.transition = 'all 0.3s ease-out';
      cartItem.style.transform = 'translateX(-100%) scale(0.8)';
      cartItem.style.opacity = '0';
      
      setTimeout(() => {
        cartItem.remove();
        this.updateCartTotals();
        
        // Check if cart is empty
        const remainingItems = document.querySelectorAll('.cart-item');
        if (remainingItems.length === 0) {
          setTimeout(() => {
            window.location.reload();
          }, 500);
        }
      }, 300);
    }
  }

  // Animate all items removal
  animateAllItemsRemoval() {
    const cartItems = document.querySelectorAll('.cart-item');
    cartItems.forEach((item, index) => {
      setTimeout(() => {
        item.style.transition = 'all 0.3s ease-out';
        item.style.transform = 'translateX(-100%) scale(0.8)';
        item.style.opacity = '0';
      }, index * 100);
    });
  }

  // Show loading state for specific item
  showLoadingState(element, loading) {
    if (loading) {
      element.style.opacity = '0.6';
      element.style.pointerEvents = 'none';
    } else {
      element.style.opacity = '1';
      element.style.pointerEvents = 'auto';
    }
  }

  // Show global loading overlay
  showGlobalLoading(loading) {
    const overlay = document.getElementById('loading-overlay');
    if (overlay) {
      overlay.style.display = loading ? 'flex' : 'none';
    }
  }

  // Auto-save form data
  autoSaveFormData() {
    const form = document.getElementById('orderForm');
    if (!form) return;

    // Load saved data
    this.loadFormData();

    // Save data on input
    const inputs = form.querySelectorAll('input, textarea');
    inputs.forEach(input => {
      input.addEventListener('input', () => {
        this.saveFormData();
      });
    });
  }

  // Save form data to localStorage
  saveFormData() {
    const form = document.getElementById('orderForm');
    if (!form) return;

    const formData = new FormData(form);
    const data = {};
    
    for (let [key, value] of formData.entries()) {
      data[key] = value;
    }

    localStorage.setItem('cart_form_data', JSON.stringify(data));
  }

  // Load form data from localStorage
  loadFormData() {
    const savedData = localStorage.getItem('cart_form_data');
    if (!savedData) return;

    try {
      const data = JSON.parse(savedData);
      
      Object.keys(data).forEach(key => {
        const input = document.querySelector(`[name="${key}"]`);
        if (input && data[key]) {
          input.value = data[key];
        }
      });
    } catch (error) {
      console.error('Error loading form data:', error);
    }
  }

  // Clear saved form data
  clearFormData() {
    localStorage.removeItem('cart_form_data');
  }

  // Initialize notification system
  initNotificationSystem() {
    // Create notification container if it doesn't exist
    if (!document.getElementById('notification-container')) {
      const container = document.createElement('div');
      container.id = 'notification-container';
      container.className = 'notification-container';
      document.body.appendChild(container);
    }
  }

  // Show notification
  showNotification(message, type = 'info', duration = 5000) {
    const container = document.getElementById('notification-container');
    if (!container) return;

    const notification = document.createElement('div');
    notification.className = `notification ${type}`;

    const iconMap = {
      success: '✅',
      error: '❌',
      warning: '⚠️',
      info: 'ℹ️'
    };

    notification.innerHTML = `
      <span class="notification-icon">${iconMap[type] || iconMap.info}</span>
      <span class="notification-message">${message}</span>
      <button class="notification-close" onclick="this.parentElement.remove()">×</button>
    `;

    container.appendChild(notification);

    // Auto-remove after duration
    setTimeout(() => {
      if (notification.parentElement) {
        notification.style.animation = 'slideOut 0.3s ease-in-out';
        setTimeout(() => {
          notification.remove();
        }, 300);
      }
    }, duration);
  }
}

// Global functions for inline event handlers
function updateQuantity(cartId, quantity) {
  if (window.cartManager) {
    window.cartManager.updateQuantity(cartId, quantity);
  }
}

function increaseQuantity(cartId) {
  const cartItem = document.querySelector(`[data-cart-id="${cartId}"]`);
  const quantityInput = cartItem.querySelector('.quantity-input');
  const currentQuantity = parseInt(quantityInput.value);
  const maxQuantity = parseInt(quantityInput.getAttribute('max'));
  
  if (currentQuantity < maxQuantity) {
    updateQuantity(cartId, currentQuantity + 1);
  }
}

function decreaseQuantity(cartId) {
  const cartItem = document.querySelector(`[data-cart-id="${cartId}"]`);
  const quantityInput = cartItem.querySelector('.quantity-input');
  const currentQuantity = parseInt(quantityInput.value);
  
  if (currentQuantity > 1) {
    updateQuantity(cartId, currentQuantity - 1);
  }
}

function removeItem(cartId) {
  if (window.cartManager) {
    window.cartManager.removeItem(cartId);
  }
}

function clearCart() {
  if (window.cartManager) {
    window.cartManager.clearCart();
  }
}

function placeOrder(event) {
  if (window.cartManager) {
    window.cartManager.placeOrder(event);
  }
}

// Initialize cart manager when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
  window.cartManager = new UnifiedCartManager();
});

// Handle page visibility change to update cart when user returns
document.addEventListener('visibilitychange', () => {
  if (!document.hidden && window.cartManager) {
    window.cartManager.updateCartTotals();
  }
});

// Handle online/offline status
window.addEventListener('online', () => {
  if (window.cartManager) {
    window.cartManager.showNotification('Connection restored', 'success', 3000);
  }
});

window.addEventListener('offline', () => {
  if (window.cartManager) {
    window.cartManager.showNotification('You are currently offline. Some features may not work.', 'warning', 5000);
  }
});

// Keyboard shortcuts
document.addEventListener('keydown', (e) => {
  // Ctrl+Shift+C to clear cart
  if (e.ctrlKey && e.shiftKey && e.key === 'C') {
    e.preventDefault();
    if (window.cartManager) {
      window.cartManager.clearCart();
    }
  }
  
  // Escape to close notifications
  if (e.key === 'Escape') {
    const notifications = document.querySelectorAll('.notification');
    notifications.forEach(notification => notification.remove());
  }
});

// Export for testing or external use
if (typeof module !== 'undefined' && module.exports) {
  module.exports = { UnifiedCartManager };
}
