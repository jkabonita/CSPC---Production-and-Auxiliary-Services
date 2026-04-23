<?php

use App\Services\ImageService;
use App\Services\PhotoCacheService;

if (!function_exists('getStudentPhoto')) {
    /**
     * Get student photo URL with intelligent fallback system
     * This function NEVER returns direct Google URLs to avoid rate limiting
     * 
     * @param array|object $student Student data
     * @return string Photo URL (always cached or generated avatar)
     */
    function getStudentPhoto($student)
    {
        static $photoCacheService = null;
        
        if ($photoCacheService === null) {
            $photoCacheService = new PhotoCacheService();
        }
        
        return $photoCacheService->getStudentPhotoUrl($student);
    }
}

if (!function_exists('batchCacheGooglePhotos')) {
    /**
     * Batch cache Google photos for multiple students
     * This is useful for reducing API calls and avoiding rate limits
     * 
     * @return array Results of caching operation
     */
    function batchCacheGooglePhotos()
    {
        static $photoCacheService = null;
        
        if ($photoCacheService === null) {
            $photoCacheService = new PhotoCacheService();
        }
        
        return $photoCacheService->cacheAllGooglePhotos();
    }
}

if (!function_exists('getStudentPhotoSafe')) {
    /**
     * Safe method to get student photo that never hits Google APIs
     * 
     * @param array|object $student Student data
     * @return string Safe photo URL (local cached or generated avatar only)
     */
    function getStudentPhotoSafe($student)
    {
        try {
            // Handle different input formats
            if (is_array($student)) {
                $photo = $student['photo'] ?? null;
                $name = $student['name'] ?? $student['student_name'] ?? '';
                $email = $student['email'] ?? $student['student_email'] ?? '';
            } else {
                $photo = $student->photo ?? null;
                $name = $student->name ?? $student->student_name ?? '';
                $email = $student->email ?? $student->student_email ?? '';
            }
            
            // Priority 1: Local cached photo - check both locations for backward compatibility
            if (!empty($photo)) {
                // Check primary location first
                $photoPath = WRITEPATH . 'profile_photos/' . $photo;
                if (file_exists($photoPath)) {
                    return base_url('profile-photo/' . $photo);
                }
                
                // Check fallback location in uploads folder
                $photoPath = WRITEPATH . 'uploads/profile_photos/' . $photo;
                if (file_exists($photoPath)) {
                    return base_url('profile-photo/' . $photo);
                }
            }
            
            // Priority 2: Generated avatar using external service (no local dependencies)
            // Use ui-avatars.com directly to avoid ImageService dependency issues
            $initials = '';
            if (!empty($name)) {
                $nameParts = explode(' ', trim($name));
                $initials = strtoupper(substr($nameParts[0], 0, 1));
                if (isset($nameParts[1])) {
                    $initials .= strtoupper(substr($nameParts[1], 0, 1));
                }
            } elseif (!empty($email)) {
                $initials = strtoupper(substr($email, 0, 2));
            } else {
                $initials = 'ST';
            }
            
            // Generate a consistent color based on name/email
            $colors = ['4285f4', '34a853', 'fbbc05', 'ea4335', '9c27b0', '00bcd4', 'ff9800', '795548'];
            $colorIndex = abs(crc32($name . $email)) % count($colors);
            $backgroundColor = $colors[$colorIndex];
            
            return 'https://ui-avatars.com/api/?' . http_build_query([
                'name' => $initials,
                'background' => $backgroundColor,
                'color' => 'ffffff',
                'size' => 150,
                'font-size' => '0.6',
                'rounded' => 'true',
                'bold' => 'true'
            ]);
            
        } catch (\Exception $e) {
            // Ultimate fallback - plain avatar URL
            log_message('error', 'getStudentPhotoSafe error: ' . $e->getMessage());
            return 'https://ui-avatars.com/api/?name=ST&background=random&size=150';
        }
    }
}

if (!function_exists('getProductImage')) {
    /**
     * Get product image URL with fallback
     * 
     * @param string|null $imageName Product image filename
     * @param string $size Image size (small, medium, large)
     * @return string Image URL
     */
    function getProductImage($imageName = null, $size = 'medium')
    {
        static $imageService = null;
        
        if ($imageService === null) {
            $imageService = new ImageService();
        }
        
        return $imageService->getProductImageUrl($imageName, $size);
    }
}

if (!function_exists('generateAvatar')) {
    /**
     * Generate avatar URL with initials
     * 
     * @param string $name Person's name
     * @param string $email Person's email
     * @param int $size Avatar size in pixels
     * @return string Avatar URL
     */
    function generateAvatar($name = '', $email = '', $size = 150)
    {
        static $imageService = null;
        
        if ($imageService === null) {
            $imageService = new ImageService();
        }
        
        return $imageService->generateAvatarUrl($name, $email, $size);
    }
}

if (!function_exists('cacheGooglePhoto')) {
    /**
     * Cache Google photo locally
     * 
     * @param string $photoURL Google photo URL
     * @param string $googleId Google user ID
     * @return string|null Cached filename or null if failed
     */
    function cacheGooglePhoto($photoURL, $googleId)
    {
        static $imageService = null;
        
        if ($imageService === null) {
            $imageService = new ImageService();
        }
        
        return $imageService->cacheGooglePhoto($photoURL, $googleId);
    }
}

if (!function_exists('ensurePhotoIsCached')) {
    /**
     * Ensure student photo is cached locally and update session
     * 
     * @param int $studentId Student ID
     * @return bool Success status
     */
    function ensurePhotoIsCached($studentId)
    {
        static $photoCacheService = null;
        
        if ($photoCacheService === null) {
            $photoCacheService = new PhotoCacheService();
        }
        
        return $photoCacheService->updateSessionWithCachedPhoto($studentId);
    }
}

if (!function_exists('getSessionPhotoSafe')) {
    /**
     * Get photo URL from session with fallback to safe methods
     * Enhanced: If session photo is missing, tries to fetch from database
     * 
     * @return string Safe photo URL
     */
    function getSessionPhotoSafe()
    {
        $studentId = session()->get('student_id');
        if (!$studentId) {
            return generateAvatar('Guest', '', 150);
        }
        
        // Try to get cached photo from session - check both locations
        $cachedPhoto = session()->get('student_photo');
        
        // If no photo in session, try to get from database and update session
        if (empty($cachedPhoto)) {
            try {
                $db = \Config\Database::connect();
                $student = $db->table('student_profiles')
                    ->where('student_id', $studentId)
                    ->get()
                    ->getRowArray();
                
                if ($student && !empty($student['photo'])) {
                    $cachedPhoto = $student['photo'];
                    // Update session for future requests
                    session()->set('student_photo', $cachedPhoto);
                    log_message('info', "[getSessionPhotoSafe] Loaded photo from DB for student {$studentId}: {$cachedPhoto}");
                }
            } catch (\Exception $e) {
                log_message('error', '[getSessionPhotoSafe] DB lookup failed: ' . $e->getMessage());
            }
        }
        
        if ($cachedPhoto) {
            // Check primary location first
            $photoPath = WRITEPATH . 'profile_photos/' . $cachedPhoto;
            if (file_exists($photoPath)) {
                return base_url('profile-photo/' . $cachedPhoto);
            }
            
            // Check fallback location in uploads folder
            $photoPath = WRITEPATH . 'uploads/profile_photos/' . $cachedPhoto;
            if (file_exists($photoPath)) {
                return base_url('profile-photo/' . $cachedPhoto);
            }
        }
        
        // Fallback to generated avatar with session data
        $name = session()->get('student_name') ?? 'Student';
        $email = session()->get('student_email') ?? '';
        
        return generateAvatar($name, $email, 150);
    }
}