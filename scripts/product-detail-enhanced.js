// =====================================
// ENHANCED PRODUCT DETAIL INTERACTIONS
// Modern JavaScript for improved UX
// =====================================

// Global functions for HTML onclick handlers
let productDetailEnhancer;

function decreaseQuantity() {
  if (productDetailEnhancer) {
    productDetailEnhancer.decreaseQuantity();
  }
}

function increaseQuantity() {
  if (productDetailEnhancer) {
    productDetailEnhancer.increaseQuantity();
  }
}

function changeImage(direction) {
  if (productDetailEnhancer) {
    productDetailEnhancer.changeImage(direction);
  }
}

function showImage(index) {
  if (productDetailEnhancer) {
    productDetailEnhancer.showImage(index);
  }
}

class ProductDetailEnhancer {
  constructor() {
    this.currentImageIndex = 0;
    this.images = document.querySelectorAll('.gallery-image');
    this.thumbnails = document.querySelectorAll('.thumbnail');
    this.quantityInput = document.getElementById('quantity-input');
    this.form = document.getElementById('addToCartForm');
    
    this.init();
  }
  
  init() {
    this.setupGallery();
    this.setupQuantityControls();
    this.setupFormHandling();
    this.setupKeyboardNavigation();
    this.setupTouchGestures();
    this.setupImageObserver();
    this.setupMessageHandling();
    this.setupAccessibilityFeatures();
    this.setupProgressiveEnhancement();
  }
  
  // ===== GALLERY FUNCTIONALITY =====
  setupGallery() {
    if (this.images.length <= 1) return;
    
    // Initialize first image as active
    this.showImage(0);
    
    // Add click handlers to thumbnails
    this.thumbnails.forEach((thumb, index) => {
      thumb.addEventListener('click', () => this.showImage(index));
    });
  }
  
  showImage(index) {
    if (index < 0 || index >= this.images.length) return;
    
    // Update main images
    this.images.forEach((img, i) => {
      img.classList.toggle('active', i === index);
      img.classList.toggle('hidden', i !== index);
    });
    
    // Update thumbnails
    this.thumbnails.forEach((thumb, i) => {
      thumb.classList.toggle('active', i === index);
      thumb.setAttribute('aria-selected', i === index ? 'true' : 'false');
    });
    
    this.currentImageIndex = index;
    this.announceImageChange();
  }
  
  changeImage(direction) {
    const newIndex = this.currentImageIndex + direction;
    if (newIndex >= 0 && newIndex < this.images.length) {
      this.showImage(newIndex);
    } else if (newIndex < 0) {
      this.showImage(this.images.length - 1); // Loop to last image
    } else {
      this.showImage(0); // Loop to first image
    }
  }
  
  // ===== QUANTITY CONTROLS =====
  setupQuantityControls() {
    if (!this.quantityInput) return;
    
    // Add input validation
    this.quantityInput.addEventListener('input', (e) => {
      this.validateQuantityInput(e.target);
    });
    
    this.quantityInput.addEventListener('blur', (e) => {
      if (!e.target.value || parseInt(e.target.value) < 1) {
        e.target.value = 1;
      }
      this.updateQuantityDisplay();
    });
    
    // Initial setup
    this.updateQuantityDisplay();
  }
  
  increaseQuantity() {
    if (!this.quantityInput) return;
    
    const max = parseInt(this.quantityInput.max);
    const current = parseInt(this.quantityInput.value) || 1;
    
    if (current < max) {
      this.quantityInput.value = current + 1;
      this.updateQuantityDisplay();
    } else {
      this.showTemporaryMessage('Maximum quantity reached', 'warning');
    }
  }
  
  decreaseQuantity() {
    if (!this.quantityInput) return;
    
    const current = parseInt(this.quantityInput.value) || 1;
    
    if (current > 1) {
      this.quantityInput.value = current - 1;
      this.updateQuantityDisplay();
    }
  }
  
  validateQuantityInput(input) {
    let value = parseInt(input.value) || 1;
    const max = parseInt(input.max);
    const min = parseInt(input.min) || 1;
    
    if (value < min) {
      input.value = min;
      this.showTemporaryMessage('Minimum quantity is 1', 'warning');
    } else if (value > max) {
      input.value = max;
      this.showTemporaryMessage(`Maximum available quantity is ${max}`, 'warning');
    }
    
    this.updateQuantityDisplay();
  }
  
  updateQuantityDisplay() {
    if (!this.quantityInput) return;
    
    const value = parseInt(this.quantityInput.value) || 1;
    const max = parseInt(this.quantityInput.max);
    
    // Update button states
    const decreaseBtn = document.querySelector('.quantity-btn[onclick="decreaseQuantity()"]');
    const increaseBtn = document.querySelector('.quantity-btn[onclick="increaseQuantity()"]');
    
    if (decreaseBtn) {
      decreaseBtn.disabled = value <= 1;
      decreaseBtn.style.opacity = value <= 1 ? '0.5' : '1';
    }
    
    if (increaseBtn) {
      increaseBtn.disabled = value >= max;
      increaseBtn.style.opacity = value >= max ? '0.5' : '1';
    }
  }
  
  // ===== FORM HANDLING =====
  setupFormHandling() {
    if (!this.form) return;
    
    this.form.addEventListener('submit', (e) => {
      const submitBtn = this.form.querySelector('.btn-add-cart');
      if (!submitBtn) return;
      
      const originalText = submitBtn.innerHTML;
      
      // Add loading state
      submitBtn.classList.add('loading');
      submitBtn.innerHTML = '<span>⏳</span> Adding...';
      submitBtn.disabled = true;
      
      // Re-enable after a delay if form submission fails
      setTimeout(() => {
        if (submitBtn.classList.contains('loading')) {
          submitBtn.classList.remove('loading');
          submitBtn.innerHTML = originalText;
          submitBtn.disabled = false;
        }
      }, 5000);
    });
  }
  
  // ===== KEYBOARD NAVIGATION =====
  setupKeyboardNavigation() {
    if (this.images.length <= 1) return;
    
    document.addEventListener('keydown', (e) => {
      // Only handle keys when not in an input field
      if (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA') return;
      
      switch(e.key) {
        case 'ArrowLeft':
          e.preventDefault();
          this.changeImage(-1);
          break;
        case 'ArrowRight':
          e.preventDefault();
          this.changeImage(1);
          break;
        case 'Home':
          e.preventDefault();
          this.showImage(0);
          break;
        case 'End':
          e.preventDefault();
          this.showImage(this.images.length - 1);
          break;
      }
    });
  }
  
  // ===== TOUCH GESTURES =====
  setupTouchGestures() {
    if (this.images.length <= 1) return;
    
    const gallery = document.querySelector('.gallery-main');
    if (!gallery) return;
    
    let startX = 0;
    let startY = 0;
    let startTime = 0;
    
    gallery.addEventListener('touchstart', (e) => {
      startX = e.touches[0].clientX;
      startY = e.touches[0].clientY;
      startTime = Date.now();
    });
    
    gallery.addEventListener('touchend', (e) => {
      if (!startX || !startY) return;
      
      const endX = e.changedTouches[0].clientX;
      const endY = e.changedTouches[0].clientY;
      const endTime = Date.now();
      
      const diffX = startX - endX;
      const diffY = startY - endY;
      const diffTime = endTime - startTime;
      
      // Only process quick swipes
      if (diffTime > 500) return;
      
      // Horizontal swipe detection
      if (Math.abs(diffX) > Math.abs(diffY) && Math.abs(diffX) > 50) {
        if (diffX > 0) {
          this.changeImage(1); // Swipe left - next image
        } else {
          this.changeImage(-1); // Swipe right - previous image
        }
      }
      
      startX = 0;
      startY = 0;
    });
  }
  
  // ===== IMAGE LAZY LOADING =====
  setupImageObserver() {
    if (!('IntersectionObserver' in window)) return;
    
    const imageObserver = new IntersectionObserver((entries, observer) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          const img = entry.target;
          if (img.dataset.src) {
            img.src = img.dataset.src;
            img.classList.remove('lazy');
          }
          observer.unobserve(img);
        }
      });
    });
    
    document.querySelectorAll('img[loading="lazy"]').forEach(img => {
      imageObserver.observe(img);
    });
  }
  
  // ===== MESSAGE HANDLING =====
  setupMessageHandling() {
    const messages = document.querySelectorAll('.message');
    messages.forEach(message => {
      // Auto-hide after 5 seconds with animation
      setTimeout(() => {
        message.style.opacity = '0';
        message.style.transform = 'translateY(-20px)';
        setTimeout(() => {
          if (message.parentNode) {
            message.remove();
          }
        }, 300);
      }, 5000);
    });
  }
  
  showTemporaryMessage(text, type = 'info') {
    const messageContainer = document.querySelector('.product-detail-container');
    const message = document.createElement('div');
    message.className = `message ${type}`;
    message.textContent = text;
    message.style.opacity = '0';
    message.style.transform = 'translateY(-20px)';
    
    messageContainer.insertBefore(message, messageContainer.firstChild);
    
    // Animate in
    setTimeout(() => {
      message.style.opacity = '1';
      message.style.transform = 'translateY(0)';
    }, 10);
    
    // Auto-hide
    setTimeout(() => {
      message.style.opacity = '0';
      message.style.transform = 'translateY(-20px)';
      setTimeout(() => message.remove(), 300);
    }, 3000);
  }
  
  // ===== ACCESSIBILITY FEATURES =====
  setupAccessibilityFeatures() {
    // Create announcement area for screen readers
    const gallery = document.querySelector('.gallery-main');
    if (gallery && this.images.length > 1) {
      const announcement = document.createElement('div');
      announcement.setAttribute('aria-live', 'polite');
      announcement.setAttribute('aria-atomic', 'true');
      announcement.className = 'sr-only';
      announcement.id = 'image-announcement';
      gallery.appendChild(announcement);
    }
  }
  
  announceImageChange() {
    const announcement = document.getElementById('image-announcement');
    if (announcement) {
      announcement.textContent = `Image ${this.currentImageIndex + 1} of ${this.images.length}`;
    }
  }
  
  // ===== PROGRESSIVE ENHANCEMENT =====
  setupProgressiveEnhancement() {
    // Add modern features only if supported
    if ('requestAnimationFrame' in window) {
      document.documentElement.style.setProperty('--enable-animations', '1');
    }
    
    // Feature detection for CSS Grid
    if (CSS.supports('display', 'grid')) {
      document.documentElement.classList.add('supports-grid');
    }
    
    // Setup error handling for images
    document.querySelectorAll('img').forEach(img => {
      img.addEventListener('error', function() {
        this.src = 'assets/default-product-image.png';
        this.alt = 'Image not available';
      });
    });
  }
  
  // ===== UTILITY METHODS =====
  scrollToSection(sectionId) {
    const section = document.getElementById(sectionId);
    if (section) {
      section.scrollIntoView({ 
        behavior: 'smooth',
        block: 'start'
      });
    }
  }
  
  preloadImages() {
    // Preload next/previous images for faster navigation
    if (this.images.length > 1) {
      const nextIndex = (this.currentImageIndex + 1) % this.images.length;
      const prevIndex = (this.currentImageIndex - 1 + this.images.length) % this.images.length;
      
      [nextIndex, prevIndex].forEach(index => {
        const img = new Image();
        img.src = this.images[index].src;
      });
    }
  }
}

// ===== GLOBAL FUNCTIONS (for backward compatibility) =====

function showImage(index) {
  if (productDetailEnhancer) {
    productDetailEnhancer.showImage(index);
  }
}

function changeImage(direction) {
  if (productDetailEnhancer) {
    productDetailEnhancer.changeImage(direction);
  }
}

function increaseQuantity() {
  if (productDetailEnhancer) {
    productDetailEnhancer.increaseQuantity();
  }
}

function decreaseQuantity() {
  if (productDetailEnhancer) {
    productDetailEnhancer.decreaseQuantity();
  }
}

// ===== INITIALIZATION =====
function initializeProductDetail() {
  productDetailEnhancer = new ProductDetailEnhancer();
}

// DOM ready
if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', initializeProductDetail);
} else {
  initializeProductDetail();
}

// Window load for final enhancements
window.addEventListener('load', () => {
  // Remove any loading states
  document.querySelectorAll('.loading').forEach(el => {
    el.classList.remove('loading');
  });
  
  // Preload images
  if (productDetailEnhancer) {
    productDetailEnhancer.preloadImages();
  }
});

// Handle page visibility changes
document.addEventListener('visibilitychange', () => {
  if (document.hidden) {
    // Pause any ongoing animations when page is hidden
    document.querySelectorAll('.loading').forEach(el => {
      el.style.animationPlayState = 'paused';
    });
  } else {
    // Resume when page becomes visible again
    document.querySelectorAll('.loading').forEach(el => {
      el.style.animationPlayState = 'running';
    });
  }
});

// Export for module usage
if (typeof module !== 'undefined' && module.exports) {
  module.exports = ProductDetailEnhancer;
}
