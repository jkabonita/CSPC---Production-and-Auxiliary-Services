<?php

namespace App\Services;

class ImageUploadService
{
    private $uploadPath;
    private $allowedTypes = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    private $maxFileSize = 5 * 1024 * 1024; // 5MB
    private $maxImages = 10;

    public function __construct()
    {
        // Use WRITEPATH for uploads (consistent with existing system)
        $this->uploadPath = WRITEPATH . 'uploads/products/';
        
        // Ensure upload directory exists
        if (!is_dir($this->uploadPath)) {
            mkdir($this->uploadPath, 0755, true);
        }
        
        // Ensure thumbnails directory exists
        $thumbsPath = $this->uploadPath . 'thumbnails/';
        if (!is_dir($thumbsPath)) {
            mkdir($thumbsPath, 0755, true);
        }
    }

    /**
     * Upload multiple images for a product
     * 
     * @param array $files Array of uploaded files
     * @param array $existingImages Array of existing image filenames
     * @return array Result with success status, uploaded filenames, and errors
     */
    public function uploadMultipleImages($files, $existingImages = [])
    {
        $result = [
            'success' => true,
            'uploaded_files' => [],
            'errors' => [],
            'all_images' => $existingImages
        ];

        // Check total image count limit
        $totalImages = count($existingImages);
        $newImagesCount = is_array($files) ? count($files) : (is_object($files) ? 1 : 0);
        
        if (($totalImages + $newImagesCount) > $this->maxImages) {
            $result['success'] = false;
            $result['errors'][] = "Maximum {$this->maxImages} images allowed. You currently have {$totalImages} images.";
            return $result;
        }

        // Handle single file or multiple files
        $fileArray = is_array($files) ? $files : [$files];
        
        foreach ($fileArray as $index => $file) {
            if (!$file || !$file->isValid()) {
                if ($file && $file->getError() !== UPLOAD_ERR_NO_FILE) {
                    $result['errors'][] = "File " . ($index + 1) . ": " . $file->getErrorString();
                }
                continue;
            }

            // Validate file
            $validation = $this->validateFile($file);
            if (!$validation['valid']) {
                $result['errors'][] = "File " . ($index + 1) . ": " . $validation['error'];
                continue;
            }

            // Generate unique filename
            $extension = $file->getClientExtension();
            $filename = time() . '_' . uniqid() . '.' . $extension;

            try {
                // Move file to upload directory
                if ($file->move($this->uploadPath, $filename)) {
                    $result['uploaded_files'][] = $filename;
                    $result['all_images'][] = $filename;
                    
                    // Create thumbnail (optional)
                    $this->createThumbnail($filename);
                } else {
                    $result['errors'][] = "File " . ($index + 1) . ": Failed to upload file";
                }
            } catch (\Exception $e) {
                $result['errors'][] = "File " . ($index + 1) . ": " . $e->getMessage();
            }
        }

        // If any files failed to upload, mark as partial success
        if (!empty($result['errors']) && !empty($result['uploaded_files'])) {
            $result['success'] = 'partial';
        } elseif (!empty($result['errors']) && empty($result['uploaded_files'])) {
            $result['success'] = false;
        }

        return $result;
    }

    /**
     * Upload single image for a product
     * 
     * @param object $file Uploaded file
     * @return array Result with success status, filename, and error
     */
    public function uploadSingleImage($file)
    {
        $result = [
            'success' => false,
            'filename' => null,
            'error' => null
        ];

        if (!$file || !$file->isValid()) {
            $result['error'] = $file ? $file->getErrorString() : 'No file uploaded';
            return $result;
        }

        // Validate file
        $validation = $this->validateFile($file);
        if (!$validation['valid']) {
            $result['error'] = $validation['error'];
            return $result;
        }

        // Generate unique filename
        $extension = $file->getClientExtension();
        $filename = time() . '_' . uniqid() . '.' . $extension;

        try {
            // Move file to upload directory
            if ($file->move($this->uploadPath, $filename)) {
                $result['success'] = true;
                $result['filename'] = $filename;
                
                // Create thumbnail (optional)
                $this->createThumbnail($filename);
            } else {
                $result['error'] = 'Failed to upload file';
            }
        } catch (\Exception $e) {
            $result['error'] = $e->getMessage();
        }

        return $result;
    }

    /**
     * Delete image file
     * 
     * @param string $filename
     * @return array Result with success status and message
     */
    public function deleteImage($filename)
    {
        if (empty($filename)) {
            return ['success' => false, 'message' => 'No filename provided'];
        }

        $filePath = $this->uploadPath . $filename;
        $thumbnailPath = $this->uploadPath . 'thumbnails/' . $filename;

        $mainDeleted = false;
        $thumbDeleted = false;

        // Delete main image
        if (file_exists($filePath)) {
            $mainDeleted = unlink($filePath);
        } else {
            $mainDeleted = true; // File doesn't exist, consider it "deleted"
        }

        // Delete thumbnail if exists
        if (file_exists($thumbnailPath)) {
            $thumbDeleted = unlink($thumbnailPath);
        } else {
            $thumbDeleted = true; // Thumbnail doesn't exist, that's fine
        }

        if ($mainDeleted && $thumbDeleted) {
            return ['success' => true, 'message' => 'Image and thumbnail deleted successfully'];
        } elseif ($mainDeleted) {
            return ['success' => true, 'message' => 'Image deleted successfully (thumbnail may not exist)'];
        } else {
            return ['success' => false, 'message' => 'Failed to delete image file'];
        }
    }

    /**
     * Delete multiple images
     * 
     * @param array $imageNames Array of image filenames to delete
     * @return array Results of deletion operations
     */
    public function deleteMultipleImages($imageNames)
    {
        if (empty($imageNames) || !is_array($imageNames)) {
            return ['success' => false, 'message' => 'No images provided for deletion'];
        }

        $results = [];
        $successCount = 0;
        $errorCount = 0;

        foreach ($imageNames as $imageName) {
            $result = $this->deleteImage($imageName);
            $results[] = [
                'filename' => $imageName,
                'success' => $result['success'],
                'message' => $result['message']
            ];
            
            if ($result['success']) {
                $successCount++;
            } else {
                $errorCount++;
            }
        }

        return [
            'success' => $errorCount === 0,
            'partial_success' => $successCount > 0 && $errorCount > 0,
            'deleted_count' => $successCount,
            'error_count' => $errorCount,
            'results' => $results,
            'message' => $errorCount === 0 
                ? "All {$successCount} images deleted successfully"
                : "{$successCount} images deleted, {$errorCount} failed"
        ];
    }

    /**
     * Get image URL
     * 
     * @param string $filename
     * @return string
     */
    public function getImageUrl($filename)
    {
        if (empty($filename)) {
            return $this->getDefaultImageUrl();
        }

        return base_url('uploads/products/' . $filename);
    }

    /**
     * Get multiple image URLs
     * 
     * @param array $filenames
     * @return array
     */
    public function getImageUrls($filenames)
    {
        if (empty($filenames) || !is_array($filenames)) {
            return [$this->getDefaultImageUrl()];
        }

        $urls = [];
        foreach ($filenames as $filename) {
            $urls[] = $this->getImageUrl($filename);
        }

        return $urls;
    }

    /**
     * Get default fallback image URL
     * 
     * @return string
     */
    public function getDefaultImageUrl()
    {
        return 'https://i.ibb.co/nqW8J7D4/prodaxsys.png';
    }

    /**
     * Validate uploaded file
     * 
     * @param object $file
     * @return array
     */
    private function validateFile($file)
    {
        // Check file size
        if ($file->getSize() > $this->maxFileSize) {
            return [
                'valid' => false,
                'error' => 'File size exceeds maximum allowed size of ' . ($this->maxFileSize / 1024 / 1024) . 'MB'
            ];
        }

        // Check file type
        $extension = strtolower($file->getClientExtension());
        if (!in_array($extension, $this->allowedTypes)) {
            return [
                'valid' => false,
                'error' => 'Invalid file type. Allowed types: ' . implode(', ', $this->allowedTypes)
            ];
        }

        // Check if it's actually an image
        $mimeType = $file->getClientMimeType();
        if (!str_starts_with($mimeType, 'image/')) {
            return [
                'valid' => false,
                'error' => 'File must be an image'
            ];
        }

        return ['valid' => true];
    }

    /**
     * Create thumbnail for uploaded image
     * 
     * @param string $filename
     * @return bool
     */
    private function createThumbnail($filename)
    {
        try {
            $thumbnailDir = $this->uploadPath . 'thumbnails/';
            
            $sourcePath = $this->uploadPath . $filename;
            $thumbnailPath = $thumbnailDir . $filename;

            // Use CodeIgniter's Image library if available
            if (class_exists('\CodeIgniter\Images\Image')) {
                $image = \Config\Services::image();
                $image->withFile($sourcePath)
                      ->resize(300, 300, true, 'center')
                      ->save($thumbnailPath, 90);
                return true;
            }

            // Fallback to basic image processing
            return $this->createBasicThumbnail($sourcePath, $thumbnailPath);

        } catch (\Exception $e) {
            log_message('error', 'Failed to create thumbnail for ' . $filename . ': ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Basic thumbnail creation using GD
     * 
     * @param string $sourcePath
     * @param string $thumbnailPath
     * @return bool
     */
    private function createBasicThumbnail($sourcePath, $thumbnailPath)
    {
        if (!extension_loaded('gd')) {
            return false;
        }

        $imageInfo = getimagesize($sourcePath);
        if ($imageInfo === false) {
            return false;
        }

        $originalWidth = $imageInfo[0];
        $originalHeight = $imageInfo[1];
        $imageType = $imageInfo[2];

        // Calculate thumbnail dimensions
        $thumbWidth = 300;
        $thumbHeight = 300;
        
        if ($originalWidth > $originalHeight) {
            $thumbHeight = ($originalHeight / $originalWidth) * $thumbWidth;
        } else {
            $thumbWidth = ($originalWidth / $originalHeight) * $thumbHeight;
        }

        // Create source image resource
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
                return false;
        }

        if ($sourceImage === false) {
            return false;
        }

        // Create thumbnail image
        $thumbnailImage = imagecreatetruecolor($thumbWidth, $thumbHeight);
        
        // Preserve transparency for PNG and GIF
        if ($imageType == IMAGETYPE_PNG || $imageType == IMAGETYPE_GIF) {
            imagealphablending($thumbnailImage, false);
            imagesavealpha($thumbnailImage, true);
        }

        // Resize image
        imagecopyresampled(
            $thumbnailImage, $sourceImage,
            0, 0, 0, 0,
            $thumbWidth, $thumbHeight,
            $originalWidth, $originalHeight
        );

        // Save thumbnail
        $result = false;
        switch ($imageType) {
            case IMAGETYPE_JPEG:
                $result = imagejpeg($thumbnailImage, $thumbnailPath, 90);
                break;
            case IMAGETYPE_PNG:
                $result = imagepng($thumbnailImage, $thumbnailPath);
                break;
            case IMAGETYPE_GIF:
                $result = imagegif($thumbnailImage, $thumbnailPath);
                break;
        }

        // Clean up memory
        imagedestroy($sourceImage);
        imagedestroy($thumbnailImage);

        return $result;
    }

    /**
     * Get upload statistics
     * 
     * @return array
     */
    public function getUploadStats()
    {
        $stats = [
            'total_images' => 0,
            'total_size' => 0,
            'thumbnail_count' => 0
        ];

        if (is_dir($this->uploadPath)) {
            $files = scandir($this->uploadPath);
            foreach ($files as $file) {
                if ($file !== '.' && $file !== '..' && $file !== 'thumbnails') {
                    $filePath = $this->uploadPath . $file;
                    if (is_file($filePath)) {
                        $stats['total_images']++;
                        $stats['total_size'] += filesize($filePath);
                    }
                }
            }
        }

        $thumbnailPath = $this->uploadPath . 'thumbnails/';
        if (is_dir($thumbnailPath)) {
            $files = scandir($thumbnailPath);
            $stats['thumbnail_count'] = count($files) - 2; // Exclude . and ..
        }

        $stats['formatted_size'] = $this->formatBytes($stats['total_size']);

        return $stats;
    }

    /**
     * Format bytes to human readable format
     * 
     * @param int $size
     * @return string
     */
    private function formatBytes($size)
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $unitIndex = 0;
        
        while ($size >= 1024 && $unitIndex < count($units) - 1) {
            $size /= 1024;
            $unitIndex++;
        }
        
        return round($size, 2) . ' ' . $units[$unitIndex];
    }
}