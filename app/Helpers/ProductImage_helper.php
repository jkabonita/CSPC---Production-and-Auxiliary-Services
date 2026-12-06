<?php

/**
 * Enhanced Product Image Helper
 * Handles product image URLs with comprehensive fallbacks and error handling
 */

// Load dynamic URL helper
helper('dynamic_url');

if (!function_exists('getProductImageUrl')) {
    /**
     * Get product image URL with comprehensive fallback system
     * 
     * @param string|null $image Image filename from database
     * @param bool $checkExists Whether to check if file exists (default: true for better UX)
     * @param string $size Size variant (thumb, medium, large, original)
     * @return string Full URL to image or placeholder
     */
    function getProductImageUrl($image = null, $checkExists = true, $size = 'original')
    {
        // Enhanced fallback system with consistent placeholder
        $placeholders = [
            'primary' => base_url('images/branding/paxs-logo.png'),
            'local' => base_url('images/branding/paxs-logo.png'),
            'generic' => base_url('images/branding/paxs-logo.png')
        ];
        
        // Handle different input types
        if (is_array($image)) {
            // If an array is passed, try to extract the image field
            $image = $image['image'] ?? $image['images'] ?? null;
        }
        
        // If no image provided or is placeholder, return primary placeholder
        if (empty($image) || $image === 'placeholder.png' || $image === 'productplaceholder.png') {
            return $placeholders['primary'];
        }
        
        // Ensure image is a string before processing
        if (!is_string($image)) {
            return $placeholders['primary'];
        }
        
        // Clean the image filename
        $image = trim($image);
        
        // Handle size variants
        $imagePath = '';
        if ($size !== 'original' && $size !== '') {
            $pathInfo = pathinfo($image);
            $sizedImage = $pathInfo['filename'] . '_' . $size . '.' . $pathInfo['extension'];
            $imagePath = dynamic_asset_url('images/products/' . $sizedImage);
            
            // Check if sized version exists
            if ($checkExists) {
                $fullSizedPath = FCPATH . 'assets/images/products/' . $sizedImage;
                if (file_exists($fullSizedPath)) {
                    return $imagePath;
                }
            }
        }
        
        // Try multiple image storage locations in order of preference
        $imagePaths = [
            // Writable uploads location (primary - secure storage)
            [
                'path' => WRITEPATH . 'uploads/products/' . $image,
                'url' => base_url('product-image/' . $image)
            ],
            // Public uploads location
            [
                'path' => FCPATH . 'uploads/products/' . $image,
                'url' => base_url('uploads/products/' . $image)
            ],
            // Public uploads alternative location
            [
                'path' => FCPATH . 'public/uploads/products/' . $image,
                'url' => base_url('public/uploads/products/' . $image)
            ],
            // Assets location (legacy)
            [
                'path' => FCPATH . 'assets/images/products/' . $image,
                'url' => dynamic_asset_url('images/products/' . $image)
            ],
            // Alternative assets location
            [
                'path' => FCPATH . 'assets/images/product_uploads/' . $image,
                'url' => dynamic_asset_url('images/product_uploads/' . $image)
            ]
        ];
        
        // If checking existence is enabled, find the first existing file
        if ($checkExists) {
            foreach ($imagePaths as $imageLocation) {
                if (file_exists($imageLocation['path'])) {
                    return $imageLocation['url'];
                }
            }
            
            // No file found, return placeholder
            return $placeholders['primary'];
        }
        
        // If not checking existence, return first URL (uploads location as primary)
        return $imagePaths[0]['url'];
    }
}

if (!function_exists('getProductImagePath')) {
    /**
     * Get full server path to product image
     * 
     * @param string|null $image Image filename
     * @return string Full server path
     */
    function getProductImagePath($image = null)
    {
        // Handle different input types
        if (is_array($image)) {
            // If an array is passed, try to extract the image field
            $image = $image['image'] ?? $image['images'] ?? null;
        }
        
        if (empty($image) || $image === 'placeholder.png' || $image === 'productplaceholder.png') {
            return FCPATH . 'assets/images/productplaceholder.png';
        }
        
        // Ensure image is a string before processing
        if (!is_string($image)) {
            return base_url('images/branding/paxs-logo.png');
        }
        
        // Primary path is now uploads directory
        $primaryPath = FCPATH . 'uploads/products/' . trim($image);
        
        // Check primary path first
        if (file_exists($primaryPath)) {
            return $primaryPath;
        }
        
        // Check alternative paths in order of preference
        $alternativePaths = [
            FCPATH . 'public/uploads/products/' . trim($image),
            FCPATH . 'assets/images/products/' . trim($image),
            FCPATH . 'assets/images/product_uploads/' . trim($image)
        ];
        
        foreach ($alternativePaths as $altPath) {
            if (file_exists($altPath)) {
                return $altPath;
            }
        }
        
        // Return placeholder if no image found
        return base_url('images/branding/paxs-logo.png');
    }
}

if (!function_exists('imageExists')) {
    /**
     * Check if product image file exists
     * 
     * @param string|null $image Image filename
     * @return bool
     */
    function imageExists($image = null)
    {
        // Handle different input types
        if (is_array($image)) {
            // If an array is passed, try to extract the image field
            $image = $image['image'] ?? $image['images'] ?? null;
        }
        
        if (empty($image) || !is_string($image)) {
            return false;
        }
        
        $path = getProductImagePath($image);
        return file_exists($path) && $path !== FCPATH . 'assets/images/productplaceholder.png';
    }
}

if (!function_exists('getAdminPhotoUrl')) {
    /**
     * Get admin profile photo URL with fallback
     * 
     * @param string|null $photo Photo filename from database
     * @param bool $checkExists Whether to check if file exists
     * @return string Full URL to photo or placeholder
     */
    function getAdminPhotoUrl($photo = null, $checkExists = true)
    {
        // Default placeholder for admin photos
        $placeholder = base_url('images/branding/paxs-logo.png');
        
        // If no photo provided, return placeholder
        if (empty($photo) || !is_string($photo)) {
            return $placeholder;
        }
        
        // Clean the photo filename
        $photo = trim($photo);
        
        // Try different possible paths for admin photos
        $possiblePaths = [
            'assets/images/admin_photos/' . $photo,
            'assets/images/profiles/admin/' . $photo,
            'public/profile_photos/admin/' . $photo,
            'uploads/admin_photos/' . $photo
        ];
        
        foreach ($possiblePaths as $path) {
            $fullPath = FCPATH . $path;
            if (file_exists($fullPath)) {
                return base_url($path);
            }
        }
        
        // If checking existence and no file found, return placeholder
        if ($checkExists) {
            return $placeholder;
        }
        
        // Return first possible URL (might work even if file doesn't exist locally)
        return base_url('assets/images/admin_photos/' . $photo);
    }
}

if (!function_exists('getUserPhotoUrl')) {
    /**
     * Get user profile photo URL with fallback (for students)
     * 
     * @param string|null $photo Photo filename from database
     * @param int|null $userId User ID for organized storage
     * @param bool $checkExists Whether to check if file exists
     * @return string Full URL to photo or placeholder
     */
    function getUserPhotoUrl($photo = null, $userId = null, $checkExists = true)
    {
        // Default placeholder for user photos
        $placeholder = base_url('images/branding/paxs-logo.png');
        
        // If no photo provided, return placeholder
        if (empty($photo) || !is_string($photo)) {
            return $placeholder;
        }
        
        // Clean the photo filename
        $photo = trim($photo);
        
        // Try different possible paths for user photos
        $possiblePaths = [
            'public/profile_photos/' . $photo,
            'assets/images/profiles/students/' . $photo,
            'uploads/profile_photos/' . $photo
        ];
        
        // If user ID provided, try organized storage
        if ($userId) {
            array_unshift($possiblePaths, 
                'public/profile_photos/student_' . $userId . '/' . $photo,
                'uploads/profile_photos/' . $userId . '/' . $photo
            );
        }
        
        foreach ($possiblePaths as $path) {
            $fullPath = FCPATH . $path;
            if (file_exists($fullPath)) {
                return base_url($path);
            }
        }
        
        // If checking existence and no file found, return placeholder
        if ($checkExists) {
            return $placeholder;
        }
        
        // Return first possible URL
        return base_url('public/profile_photos/' . $photo);
    }
}