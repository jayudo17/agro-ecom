/**
 * Reviews System JavaScript
 * Handles interactive star ratings, form submissions, and AJAX operations
 */

// Global variables
let currentRating = 0;
let isEditMode = false;
let editReviewId = null;

// Initialize reviews system when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    initializeReviews();
});

/**
 * Initialize all review-related functionality
 */
function initializeReviews() {
    initializeStarRating();
    initializeReviewForm();
    initializeShowMoreReviews();
    initializeEditButtons();
}

/**
 * Initialize interactive star rating
 */
function initializeStarRating() {
    const ratingInputs = document.querySelectorAll('.rating-input');
    
    ratingInputs.forEach(ratingInput => {
        const stars = ratingInput.querySelectorAll('label');
        const radioInputs = ratingInput.querySelectorAll('input[type="radio"]');
        
        stars.forEach((star, index) => {
            star.addEventListener('mouseenter', () => highlightStars(stars, index + 1));
            star.addEventListener('mouseleave', () => highlightStars(stars, currentRating));
            star.addEventListener('click', () => selectRating(stars, radioInputs, index + 1));
        });
    });
}

/**
 * Highlight stars on hover
 */
function highlightStars(stars, rating) {
    stars.forEach((star, index) => {
        if (index < rating) {
            star.classList.add('hover');
            star.style.color = '#ffb300';
        } else {
            star.classList.remove('hover');
            star.style.color = '#e0e0e0';
        }
    });
}

/**
 * Select star rating
 */
function selectRating(stars, radioInputs, rating) {
    currentRating = rating;
    
    // Update radio inputs
    radioInputs.forEach((input, index) => {
        input.checked = (index + 1) === rating;
    });
    
    // Update visual stars
    stars.forEach((star, index) => {
        if (index < rating) {
            star.classList.add('selected');
            star.style.color = '#ffc107';
        } else {
            star.classList.remove('selected');
            star.style.color = '#e0e0e0';
        }
    });
}

/**
 * Initialize review form
 */
function initializeReviewForm() {
    const reviewForm = document.getElementById('reviewForm');
    const reviewTextarea = document.getElementById('reviewText');
    const characterCount = document.getElementById('characterCount');
    
    if (reviewTextarea && characterCount) {
        reviewTextarea.addEventListener('input', function() {
            updateCharacterCount(this.value.length, characterCount);
        });
        
        // Initialize character count
        updateCharacterCount(reviewTextarea.value.length, characterCount);
    }
    
    if (reviewForm) {
        reviewForm.addEventListener('submit', handleReviewSubmission);
    }
}

/**
 * Update character count display
 */
function updateCharacterCount(count, element) {
    const maxLength = 500;
    const minLength = 10;
    
    element.textContent = `${count}/${maxLength}`;
    
    if (count < minLength) {
        element.className = 'character-count error';
    } else if (count > maxLength * 0.9) {
        element.className = 'character-count warning';
    } else {
        element.className = 'character-count';
    }
}

/**
 * Handle review form submission
 */
function handleReviewSubmission(event) {
    event.preventDefault();
    
    const formData = new FormData(event.target);
    const rating = formData.get('rating');
    const reviewText = formData.get('review_text');
    
    // Validate form
    if (!rating) {
        showMessage('Please select a rating.', 'error');
        return;
    }
    
    if (!reviewText || reviewText.trim().length < 10) {
        showMessage('Review text must be at least 10 characters long.', 'error');
        return;
    }
    
    if (reviewText.length > 500) {
        showMessage('Review text cannot exceed 500 characters.', 'error');
        return;
    }
    
    // Disable form while submitting
    const submitButton = event.target.querySelector('button[type="submit"]');
    const originalText = submitButton.textContent;
    submitButton.disabled = true;
    submitButton.textContent = isEditMode ? 'Updating...' : 'Submitting...';
    
    // Submit via AJAX
    submitReview(formData, submitButton, originalText);
}

/**
 * Submit review via AJAX
 */
function submitReview(formData, submitButton, originalText) {
    const action = isEditMode ? 'update_review' : 'add_review';
    formData.append('action', action);
    
    if (isEditMode) {
        formData.append('review_id', editReviewId);
    }
    
    fetch('config_files/review_handler.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showMessage(data.message, 'success');
            
            if (isEditMode) {
                // Reset edit mode
                resetReviewForm();
            } else {
                // Reset form for new review
                document.getElementById('reviewForm').reset();
                currentRating = 0;
                updateStarDisplay();
            }
            
            // Reload reviews
            setTimeout(() => {
                loadReviews();
            }, 1000);
        } else {
            showMessage(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showMessage('An error occurred while submitting your review.', 'error');
    })
    .finally(() => {
        // Re-enable form
        submitButton.disabled = false;
        submitButton.textContent = originalText;
    });
}

/**
 * Initialize show more reviews functionality
 */
function initializeShowMoreReviews() {
    const showMoreBtn = document.getElementById('showMoreReviews');
    
    if (showMoreBtn) {
        showMoreBtn.addEventListener('click', function() {
            const currentCount = document.querySelectorAll('.review-item').length;
            loadMoreReviews(currentCount);
        });
    }
}

/**
 * Load more reviews
 */
function loadMoreReviews(offset) {
    const productId = document.querySelector('[data-product-id]')?.getAttribute('data-product-id');
    
    if (!productId) return;
    
    const showMoreBtn = document.getElementById('showMoreReviews');
    const originalText = showMoreBtn.textContent;
    showMoreBtn.disabled = true;
    showMoreBtn.textContent = 'Loading...';
    
    fetch(`config_files/review_handler.php?action=load_more_reviews&product_id=${productId}&offset=${offset}`)
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const reviewsList = document.querySelector('.reviews-list');
            reviewsList.insertAdjacentHTML('beforeend', data.html);
            
            // Update show more button
            if (data.has_more) {
                showMoreBtn.disabled = false;
                showMoreBtn.textContent = originalText;
            } else {
                showMoreBtn.style.display = 'none';
            }
            
            // Reinitialize edit buttons for new reviews
            initializeEditButtons();
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showMoreBtn.disabled = false;
        showMoreBtn.textContent = originalText;
    });
}

/**
 * Initialize edit review buttons
 */
function initializeEditButtons() {
    const editButtons = document.querySelectorAll('.edit-review-btn');
    
    editButtons.forEach(button => {
        button.addEventListener('click', function() {
            const reviewId = this.getAttribute('data-review-id');
            const rating = this.getAttribute('data-rating');
            const reviewText = this.getAttribute('data-review-text');
            
            startEditMode(reviewId, rating, reviewText);
        });
    });
}

/**
 * Start edit mode for a review
 */
function startEditMode(reviewId, rating, reviewText) {
    isEditMode = true;
    editReviewId = reviewId;
    
    // Populate form
    document.getElementById('reviewText').value = reviewText;
    
    // Set rating
    currentRating = parseInt(rating);
    const ratingInputs = document.querySelectorAll('.rating-input input[type="radio"]');
    const stars = document.querySelectorAll('.rating-input label');
    
    ratingInputs.forEach((input, index) => {
        input.checked = (index + 1) === currentRating;
    });
    
    selectRating(stars, ratingInputs, currentRating);
    
    // Update form UI
    document.querySelector('.review-form h3').textContent = 'Edit Your Review';
    document.querySelector('.review-form button[type="submit"]').textContent = 'Update Review';
    
    // Add cancel button
    if (!document.getElementById('cancelEditBtn')) {
        const cancelBtn = document.createElement('button');
        cancelBtn.type = 'button';
        cancelBtn.id = 'cancelEditBtn';
        cancelBtn.textContent = 'Cancel';
        cancelBtn.style.marginLeft = '10px';
        cancelBtn.className = 'btn btn-secondary';
        cancelBtn.addEventListener('click', resetReviewForm);
        
        document.querySelector('.review-form button[type="submit"]').parentNode.appendChild(cancelBtn);
    }
    
    // Scroll to form
    document.querySelector('.review-form').scrollIntoView({ behavior: 'smooth' });
}

/**
 * Reset review form from edit mode
 */
function resetReviewForm() {
    isEditMode = false;
    editReviewId = null;
    
    // Reset form
    document.getElementById('reviewForm').reset();
    currentRating = 0;
    updateStarDisplay();
    
    // Reset UI
    document.querySelector('.review-form h3').textContent = 'Write a Review';
    document.querySelector('.review-form button[type="submit"]').textContent = 'Submit Review';
    
    // Remove cancel button
    const cancelBtn = document.getElementById('cancelEditBtn');
    if (cancelBtn) {
        cancelBtn.remove();
    }
    
    // Update character count
    const characterCount = document.getElementById('characterCount');
    if (characterCount) {
        updateCharacterCount(0, characterCount);
    }
}

/**
 * Update star display
 */
function updateStarDisplay() {
    const stars = document.querySelectorAll('.rating-input label');
    stars.forEach((star, index) => {
        if (index < currentRating) {
            star.classList.add('selected');
            star.style.color = '#ffc107';
        } else {
            star.classList.remove('selected');
            star.style.color = '#e0e0e0';
        }
    });
}

/**
 * Load reviews for current product
 */
function loadReviews() {
    const productId = document.querySelector('[data-product-id]')?.getAttribute('data-product-id');
    
    if (!productId) return;
    
    fetch(`config_files/review_handler.php?action=load_reviews&product_id=${productId}`)
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Update reviews section
            const reviewsContainer = document.querySelector('.reviews-container');
            if (reviewsContainer) {
                reviewsContainer.innerHTML = data.html;
                initializeEditButtons();
                initializeShowMoreReviews();
            }
        }
    })
    .catch(error => {
        console.error('Error loading reviews:', error);
    });
}

/**
 * Show message to user
 */
function showMessage(message, type) {
    // Remove existing messages
    const existingMessages = document.querySelectorAll('.review-message');
    existingMessages.forEach(msg => msg.remove());
    
    // Create new message
    const messageDiv = document.createElement('div');
    messageDiv.className = `review-message ${type}`;
    messageDiv.textContent = message;
    
    // Insert message
    const reviewForm = document.querySelector('.review-form');
    if (reviewForm) {
        reviewForm.insertBefore(messageDiv, reviewForm.firstChild);
        
        // Auto remove after 5 seconds
        setTimeout(() => {
            messageDiv.remove();
        }, 5000);
    }
}

/**
 * Format date for display
 */
function formatDate(dateString) {
    const date = new Date(dateString);
    const now = new Date();
    const diffTime = Math.abs(now - date);
    const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
    
    if (diffDays === 1) {
        return 'Yesterday';
    } else if (diffDays < 7) {
        return `${diffDays} days ago`;
    } else if (diffDays < 30) {
        const weeks = Math.floor(diffDays / 7);
        return `${weeks} week${weeks > 1 ? 's' : ''} ago`;
    } else {
        return date.toLocaleDateString();
    }
}

/**
 * Generate star rating HTML
 */
function generateStarRating(rating, className = '') {
    const fullStars = Math.floor(rating);
    const emptyStars = 5 - fullStars;
    
    let html = `<div class="star-rating ${className}">`;
    
    // Full stars
    for (let i = 0; i < fullStars; i++) {
        html += '<span class="star filled">★</span>';
    }
    
    // Empty stars
    for (let i = 0; i < emptyStars; i++) {
        html += '<span class="star empty">☆</span>';
    }
    
    html += `<span class="rating-text">${rating.toFixed(1)}</span>`;
    html += '</div>';
    
    return html;
}
