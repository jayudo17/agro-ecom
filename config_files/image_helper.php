<?php
/**
 * Image Helper Functions
 * Provides utility functions for handling product images
 */

/**
 * Get the first image from a product's image data
 * Handles both JSON arrays (multiple images) and single image strings
 * 
 * @param string|null $image_data The image data from database (could be JSON or single path)
 * @param string $product_name Product name for placeholder text
 * @param string $fallback_size Optional fallback placeholder size (default: 400x300)
 * @return string The first image path or placeholder URL
 */
function getProductFirstImage($image_data, $product_name = 'Product', $fallback_size = '400x300') {
    // If no image data, return static placeholder
    if (empty($image_data)) {
        return "assets/images/farm2.jpg";
    }
    
    // Try to decode as JSON (multiple images)
    $decoded_images = json_decode($image_data, true);
    
    // If it's a valid JSON array with images
    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded_images) && !empty($decoded_images)) {
        // Return the first image
        return $decoded_images[0];
    }
    
    // If it's a single image string (backward compatibility)
    if (is_string($image_data) && !empty(trim($image_data))) {
        return $image_data;
    }
    
    // Fallback to static placeholder
    return "assets/images/farm2.jpg";
}

/**
 * Get all images from a product's image data
 * 
 * @param string|null $image_data The image data from database
 * @return array Array of image paths
 */
function getProductAllImages($image_data) {
    if (empty($image_data)) {
        return [];
    }
    
    // Try to decode as JSON
    $decoded_images = json_decode($image_data, true);
    
    // If it's a valid JSON array
    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded_images)) {
        return $decoded_images;
    }
    
    // If it's a single image string
    if (is_string($image_data) && !empty(trim($image_data))) {
        return [$image_data];
    }
    
    return [];
}

/**
 * Generate product image HTML with proper fallback
 * 
 * @param string|null $image_data The image data from database
 * @param string $product_name Product name for alt text and placeholder
 * @param array $options Additional options (class, size, etc.)
 * @return string HTML img tag
 */
function generateProductImageHTML($image_data, $product_name, $options = []) {
    $defaults = [
        'class' => 'produce-image',
        'size' => '400x300',
        'loading' => 'lazy'
    ];
    
    $options = array_merge($defaults, $options);
    
    $image_src = getProductFirstImage($image_data, $product_name, $options['size']);
    $alt_text = htmlspecialchars($product_name);
    
    $html = '<img src="' . htmlspecialchars($image_src) . '" ';
    $html .= 'alt="' . $alt_text . '" ';
    $html .= 'class="' . htmlspecialchars($options['class']) . '" ';
    
    if (!empty($options['loading'])) {
        $html .= 'loading="' . htmlspecialchars($options['loading']) . '" ';
    }
    
    if (!empty($options['style'])) {
        $html .= 'style="' . htmlspecialchars($options['style']) . '" ';
    }
    
    $html .= '>';
    
    return $html;
}
?>
