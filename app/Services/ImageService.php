<?php

namespace App\Services;

use CodeIgniter\Files\File;

class ImageService
{
    protected $uploadPath;
    protected $allowedTypes;
    protected $maxSize;
    
    public function __construct()
    {
        $this->uploadPath = WRITEPATH . 'uploads/';
        $this->allowedTypes = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $this->maxSize = 2048; // 2MB
        
        // Ensure upload directories exist
        $this->ensureDirectoryExists($this->uploadPath);
        $this->ensureDirectoryExists(WRITEPATH . 'profile_photos/');
        $this->ensureDirectoryExists(WRITEPATH . 'uploads/products/');
    }
    
    /**
     * Ensure directory exists
     */
    private function ensureDirectoryExists($path)
    {
        if (!is_dir($path)) {
            mkdir($path, 0755, true);
        }
    }
    
    /**
     * Get product image URL with fallback
     */
    public function getProductImageUrl($imageName = null, $size = 'medium')
    {
        if (empty($imageName)) {
            return $this->getPlaceholderUrl('product', $size);
        }
        
        $imagePath = WRITEPATH . 'uploads/products/' . $imageName;
        
        if (!file_exists($imagePath)) {
            return $this->getPlaceholderUrl('product', $size);
        }
        
        return base_url('product-image/' . $imageName);
    }
    
    /**
     * Get student profile photo URL with intelligent fallback system
     * Priority: 1. Cached Google photo, 2. Google photo URL, 3. Generated avatar
     */
    public function getStudentPhotoUrl($student)
    {
        // Handle different input formats
        if (is_array($student)) {
            $photo = $student['photo'] ?? null;
            $googlePhoto = $student['google_photo'] ?? null;
            $name = $student['name'] ?? $student['student_name'] ?? '';
            $email = $student['email'] ?? $student['student_email'] ?? '';
        } else {
            // Handle database object
            $photo = $student->photo ?? null;
            $googlePhoto = $student->google_photo ?? null;
            $name = $student->name ?? $student->student_name ?? '';
            $email = $student->email ?? $student->student_email ?? '';
        }
        
        // Priority 1: Local cached photo (including cached Google photos)
        if (!empty($photo)) {
            $photoPath = WRITEPATH . 'profile_photos/' . $photo;
            if (file_exists($photoPath)) {
                return base_url('profile-photo/' . $photo);
            }
        }
        
        // Priority 2: Direct Google photo URL (with auto-caching attempt)
        if (!empty($googlePhoto) && filter_var($googlePhoto, FILTER_VALIDATE_URL)) {
            // Try to cache the Google photo in background if not already cached
            if (!empty($student['google_id'] ?? $student->google_id ?? null)) {
                $googleId = $student['google_id'] ?? $student->google_id;
                $cachedFilename = $this->cacheGooglePhoto($googlePhoto, $googleId);
                if ($cachedFilename) {
                    // Update student record with cached photo
                    $this->updateStudentPhoto($student['id'] ?? $student->id ?? null, $cachedFilename);
                    return base_url('profile-photo/' . $cachedFilename);
                }
            }
            // Fall back to direct Google URL if caching fails
            return $googlePhoto;
        }
        
        // Priority 3: Generate avatar with initials
        return $this->generateAvatarUrl($name, $email);
    }
    
    /**
     * Generate avatar URL with initials
     */
    public function generateAvatarUrl($name = '', $email = '', $size = 150)
    {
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
        $colors = [
            '4285f4', // Google Blue
            '34a853', // Google Green  
            'fbbc05', // Google Yellow
            'ea4335', // Google Red
            '9c27b0', // Purple
            '00bcd4', // Cyan
            'ff9800', // Orange
            '795548'  // Brown
        ];
        
        $colorIndex = crc32($name . $email) % count($colors);
        $backgroundColor = $colors[$colorIndex];
        
        return 'https://ui-avatars.com/api/?' . http_build_query([
            'name' => $initials,
            'background' => $backgroundColor,
            'color' => 'ffffff',
            'size' => $size,
            'font-size' => '0.6',
            'rounded' => 'true',
            'bold' => 'true'
        ]);
    }
    
    /**
     * Update student photo record in database
     */
    private function updateStudentPhoto($studentId, $photoFilename)
    {
        if (empty($studentId)) return false;
        
        try {
            $db = \Config\Database::connect();
            $builder = $db->table('students');
            
            return $builder->where('id', $studentId)
                          ->update([
                              'photo' => $photoFilename,
                              'google_photo_synced' => 1,
                              'updated_at' => date('Y-m-d H:i:s')
                          ]);
        } catch (\Exception $e) {
            log_message('error', 'Failed to update student photo: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * SECURITY: Validate image content to prevent malicious files (CVE-2025-54418 mitigation)
     */
    private function validateImageContent($filePath)
    {
        try {
            // Check if file exists and is readable
            if (!file_exists($filePath) || !is_readable($filePath)) {
                return false;
            }
            
            // Get image information
            $imageInfo = getimagesize($filePath);
            if (!$imageInfo) {
                return false;
            }
            
            // Validate image dimensions
            if ($imageInfo[0] <= 0 || $imageInfo[1] <= 0) {
                return false;
            }
            
            // Check for reasonable size limits
            if ($imageInfo[0] > 5000 || $imageInfo[1] > 5000) {
                log_message('warning', 'Image dimensions too large: ' . $imageInfo[0] . 'x' . $imageInfo[1]);
                return false;
            }
            
            // Validate MIME type from file content
            $allowedImageTypes = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP];
            if (!in_array($imageInfo[2], $allowedImageTypes)) {
                return false;
            }
            
            // Additional check: ensure it's actually an image by attempting to create a resource
            switch ($imageInfo[2]) {
                case IMAGETYPE_JPEG:
                    $resource = @imagecreatefromjpeg($filePath);
                    break;
                case IMAGETYPE_PNG:
                    $resource = @imagecreatefrompng($filePath);
                    break;
                case IMAGETYPE_GIF:
                    $resource = @imagecreatefromgif($filePath);
                    break;
                case IMAGETYPE_WEBP:
                    if (function_exists('imagecreatefromwebp')) {
                        $resource = @imagecreatefromwebp($filePath);
                    } else {
                        return false;
                    }
                    break;
                default:
                    return false;
            }
            
            if ($resource === false) {
                return false;
            }
            
            // Clean up
            if (is_resource($resource)) {
                imagedestroy($resource);
            }
            
            return true;
            
        } catch (\Exception $e) {
            log_message('error', 'Image validation error: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * SECURITY: Get secure upload filename using getRandomName() approach
     * This is the recommended approach from the CVE-2025-54418 advisory
     */
    public function getSecureUploadName($file, $prefix = 'secure')
    {
        try {
            // Validate extension is safe
            $extension = strtolower($file->getExtension());
            if (!in_array($extension, $this->allowedTypes)) {
                throw new \Exception('Invalid file extension');
            }
            
            // Generate cryptographically secure random name
            $randomName = bin2hex(random_bytes(16));
            
            // Sanitize prefix
            $safePrefix = preg_replace('/[^a-zA-Z0-9]/', '', $prefix);
            
            return $safePrefix . '_' . $randomName . '_' . time() . '.' . $extension;
            
        } catch (\Exception $e) {
            log_message('error', 'Secure filename generation error: ' . $e->getMessage());
            return null;
        }
    }
    
    /**
     * SECURITY: Sanitize text input for image operations (CVE-2025-54418 mitigation)
     * This addresses the text() method vulnerability mentioned in the advisory
     */
    public function sanitizeImageText($text, $allowedChars = 'a-zA-Z0-9\s.,!?-')
    {
        // Remove any potential shell metacharacters
        $pattern = '/[^' . $allowedChars . ']/';
        $sanitized = preg_replace($pattern, '', $text);
        
        // Limit length to prevent buffer overflow attempts
        $sanitized = substr($sanitized, 0, 500);
        
        // Log if sanitization occurred
        if ($sanitized !== $text) {
            log_message('warning', 'Text sanitization applied for image operation');
        }
        
        return $sanitized;
    }
    
    /**
     * SECURITY: Force GD usage and prevent ImageMagick
     */
    public function enforceGDHandler()
    {
        // Ensure we're using only GD
        $imagesConfig = new \Config\Images();
        
        if ($imagesConfig->defaultHandler !== 'gd') {
            log_message('critical', 'SECURITY ALERT: Attempted to use non-GD image handler');
            throw new \Exception('Only GD image handler is allowed for security reasons (CVE-2025-54418)');
        }
        
        return true;
    }
    
    /**
     * Get profile photo URL with fallback (legacy method for compatibility)
     */
    public function getProfilePhotoUrl($photoName = null, $googlePhoto = null)
    {
        // Create student array for new method
        $student = [
            'photo' => $photoName,
            'google_photo' => $googlePhoto,
            'name' => '',
            'email' => ''
        ];
        
        return $this->getStudentPhotoUrl($student);
    }
    
    /**
     * Generate placeholder URL
     */
    public function getPlaceholderUrl($type = 'product', $size = 'medium')
    {
        $placeholders = [
            'product' => [
                'small' => base_url('placeholder.png'),
                'medium' => base_url('placeholder.png'),
                'large' => base_url('placeholder.png')
            ],
            'profile' => $this->generateAvatarUrl('Student', '', 150),
            'default' => base_url('placeholder.png')
        ];
        
        if ($type === 'product' && isset($placeholders[$type][$size])) {
            return $placeholders[$type][$size];
        }
        
        return $placeholders[$type] ?? $placeholders['default'];
    }
    
    /**
     * Upload profile photo with enhanced security
     */
    public function uploadProfilePhoto($file, $studentId)
    {
        try {
            // SECURITY: CVE-2025-54418 - Enhanced validation against command injection
            if (!$file->isValid()) {
                throw new \Exception('Invalid file upload');
            }
            
            // Validate file type using multiple methods
            $extension = strtolower($file->getExtension());
            $mimeType = $file->getMimeType();
            
            // SECURITY: Strict MIME type validation
            $allowedMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            if (!in_array($extension, $this->allowedTypes) || !in_array($mimeType, $allowedMimes)) {
                throw new \Exception('Invalid file type. Allowed: ' . implode(', ', $this->allowedTypes));
            }
            
            // SECURITY: Validate file size
            if ($file->getSizeByUnit('mb') > $this->maxSize / 1024) {
                throw new \Exception('File too large. Maximum size: ' . $this->maxSize . 'KB');
            }
            
            // SECURITY: Generate secure filename (CVE-2025-54418 mitigation)
            // Never use user-controlled filenames to prevent command injection
            $secureStudentId = preg_replace('/[^a-zA-Z0-9]/', '', (string)$studentId);
            $timestamp = time();
            $randomBytes = bin2hex(random_bytes(8));
            $newName = 'student_' . $secureStudentId . '_' . $timestamp . '_' . $randomBytes . '.' . $extension;
            
            $uploadPath = WRITEPATH . 'profile_photos/';
            
            // SECURITY: Additional file content validation
            if (!$this->validateImageContent($file->getTempName())) {
                throw new \Exception('Invalid image content detected');
            }
            
            // Move file with secure name
            if ($file->move($uploadPath, $newName)) {
                // Set secure file permissions
                chmod($uploadPath . $newName, 0644);
                return $newName;
            } else {
                throw new \Exception('Failed to move uploaded file');
            }
            
        } catch (\Exception $e) {
            log_message('error', 'Photo upload error: ' . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Upload product image with enhanced security
     */
    public function uploadProductImage($file, $productId = null)
    {
        try {
            // SECURITY: CVE-2025-54418 - Enhanced validation against command injection
            if (!$file->isValid()) {
                throw new \Exception('Invalid file upload');
            }
            
            // Validate file type using multiple methods
            $extension = strtolower($file->getExtension());
            $mimeType = $file->getMimeType();
            
            // SECURITY: Strict MIME type validation
            $allowedMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            if (!in_array($extension, $this->allowedTypes) || !in_array($mimeType, $allowedMimes)) {
                throw new \Exception('Invalid file type. Allowed: ' . implode(', ', $this->allowedTypes));
            }
            
            // SECURITY: Validate file size
            if ($file->getSizeByUnit('mb') > $this->maxSize / 1024) {
                throw new \Exception('File too large. Maximum size: ' . $this->maxSize . 'KB');
            }
            
            // SECURITY: Generate secure filename (CVE-2025-54418 mitigation)
            // Never use user-controlled filenames to prevent command injection
            $secureProductId = $productId ? preg_replace('/[^a-zA-Z0-9]/', '', (string)$productId) : 'product';
            $timestamp = time();
            $randomBytes = bin2hex(random_bytes(8));
            $newName = 'product_' . $secureProductId . '_' . $timestamp . '_' . $randomBytes . '.' . $extension;
            
            $uploadPath = WRITEPATH . 'uploads/products/';
            
            // SECURITY: Additional file content validation
            if (!$this->validateImageContent($file->getTempName())) {
                throw new \Exception('Invalid image content detected');
            }
            
            // Move file with secure name
            if ($file->move($uploadPath, $newName)) {
                // Set secure file permissions
                chmod($uploadPath . $newName, 0644);
                return $newName;
            } else {
                throw new \Exception('Failed to move uploaded file');
            }
            
        } catch (\Exception $e) {
            log_message('error', 'Product image upload error: ' . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Cache Google photo locally with enhanced error handling
     */
    public function cacheGooglePhoto($photoURL, $googleId)
    {
        try {
            // Validate inputs
            if (empty($photoURL) || empty($googleId) || !filter_var($photoURL, FILTER_VALIDATE_URL)) {
                return null;
            }
            
            // Create filename based on Google ID
            $filename = 'google_' . md5($googleId) . '.jpg';
            $uploadDir = WRITEPATH . 'profile_photos/';
            $fullPath = $uploadDir . $filename;
            
            // Check if file already exists and is recent (less than 7 days old)
            if (file_exists($fullPath) && (time() - filemtime($fullPath)) < (7 * 24 * 60 * 60)) {
                return $filename;
            }
            
            // Enhanced context for better compatibility
            $context = stream_context_create([
                'http' => [
                    'timeout' => 15,
                    'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36',
                    'follow_location' => true,
                    'max_redirects' => 5,
                    'method' => 'GET',
                    'header' => [
                        'Accept: image/webp,image/apng,image/*,*/*;q=0.8',
                        'Accept-Encoding: gzip, deflate',
                        'Accept-Language: en-US,en;q=0.9',
                        'Cache-Control: no-cache',
                        'Connection: keep-alive'
                    ]
                ],
                'ssl' => [
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true
                ]
            ]);
            
            // Attempt to download the image
            $imageData = @file_get_contents($photoURL, false, $context);
            
            if ($imageData !== false && strlen($imageData) > 0) {
                // Create temporary file for validation
                $tempFile = tempnam(sys_get_temp_dir(), 'google_photo_');
                if (file_put_contents($tempFile, $imageData) !== false) {
                    
                    // Validate image
                    $imageInfo = getimagesize($tempFile);
                    if ($imageInfo !== false && $imageInfo[0] > 0 && $imageInfo[1] > 0) {
                        
                        // Ensure the image is reasonably sized (not too small/large)
                        if ($imageInfo[0] >= 32 && $imageInfo[1] >= 32 && $imageInfo[0] <= 2048 && $imageInfo[1] <= 2048) {
                            
                            // Save the validated image
                            if (copy($tempFile, $fullPath)) {
                                unlink($tempFile);
                                
                                // Set proper permissions
                                chmod($fullPath, 0644);
                                
                                log_message('info', 'Google photo cached successfully: ' . $filename . ' (' . $imageInfo[0] . 'x' . $imageInfo[1] . ')');
                                return $filename;
                            }
                        } else {
                            log_message('warning', 'Google photo dimensions invalid: ' . $imageInfo[0] . 'x' . $imageInfo[1]);
                        }
                    } else {
                        log_message('warning', 'Google photo validation failed - not a valid image');
                    }
                    
                    unlink($tempFile);
                } else {
                    log_message('error', 'Failed to create temporary file for Google photo');
                }
            } else {
                log_message('warning', 'Failed to download Google photo from URL: ' . $photoURL);
            }
            
            return null;
            
        } catch (\Exception $e) {
            log_message('error', 'Error caching Google photo: ' . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Delete file safely
     */
    public function deleteFile($filename, $directory = 'profile_photos')
    {
        try {
            $filePath = WRITEPATH . $directory . '/' . $filename;
            
            if (file_exists($filePath)) {
                if (unlink($filePath)) {
                    log_message('info', 'File deleted successfully: ' . $filename);
                    return true;
                } else {
                    log_message('warning', 'Failed to delete file: ' . $filename);
                }
            }
            
            return false;
            
        } catch (\Exception $e) {
            log_message('error', 'Error deleting file: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Resize image (requires GD extension)
     */
    public function resizeImage($sourcePath, $targetPath, $maxWidth = 800, $maxHeight = 600, $quality = 85)
    {
        try {
            if (!extension_loaded('gd')) {
                throw new \Exception('GD extension not available');
            }
            
            $imageInfo = getimagesize($sourcePath);
            if (!$imageInfo) {
                throw new \Exception('Invalid image file');
            }
            
            $originalWidth = $imageInfo[0];
            $originalHeight = $imageInfo[1];
            $imageType = $imageInfo[2];
            
            // Calculate new dimensions
            $ratio = min($maxWidth / $originalWidth, $maxHeight / $originalHeight);
            $newWidth = round($originalWidth * $ratio);
            $newHeight = round($originalHeight * $ratio);
            
            // Create image resource
            switch ($imageType) {
                case IMAGETYPE_JPEG:
                    $sourceImage = imagecreatefromjpeg($sourcePath);
                    break;
                case IMAGETYPE_PNG:
                    $sourceImage = imagecreatefrompng($sourcePath);
                    break;
                case IMAGETYPE_GIF:
                    $sourceImage = imagecreatefromgif($sourcePath);
                    break;
                default:
                    throw new \Exception('Unsupported image type');
            }
            
            // Create new image
            $newImage = imagecreatetruecolor($newWidth, $newHeight);
            
            // Preserve transparency for PNG and GIF
            if ($imageType == IMAGETYPE_PNG || $imageType == IMAGETYPE_GIF) {
                imagealphablending($newImage, false);
                imagesavealpha($newImage, true);
                $transparentColor = imagecolorallocatealpha($newImage, 255, 255, 255, 127);
                imagefill($newImage, 0, 0, $transparentColor);
            }
            
            // Resize
            imagecopyresampled($newImage, $sourceImage, 0, 0, 0, 0, $newWidth, $newHeight, $originalWidth, $originalHeight);
            
            // Save resized image
            switch ($imageType) {
                case IMAGETYPE_JPEG:
                    $result = imagejpeg($newImage, $targetPath, $quality);
                    break;
                case IMAGETYPE_PNG:
                    $result = imagepng($newImage, $targetPath, round(9 * (100 - $quality) / 100));
                    break;
                case IMAGETYPE_GIF:
                    $result = imagegif($newImage, $targetPath);
                    break;
            }
            
            // Clean up
            imagedestroy($sourceImage);
            imagedestroy($newImage);
            
            return $result;
            
        } catch (\Exception $e) {
            log_message('error', 'Image resize error: ' . $e->getMessage());
            return false;
        }
    }
}