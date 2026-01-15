<?php

namespace App\Services;

use App\Models\StudentModel;

class PhotoCacheService
{
    private $studentModel;
    private $imageService;
    
    public function __construct()
    {
        $this->studentModel = new StudentModel();
        $this->imageService = new ImageService();
    }
    
    /**
     * Force cache all student Google photos to avoid API rate limiting
     * This runs as a background process to ensure all photos are locally cached
     */
    public function cacheAllGooglePhotos()
    {
        try {
            // Get all students with Google photos that aren't cached yet
            $students = $this->studentModel
                ->where('google_photo IS NOT NULL')
                ->where('google_photo !=', '')
                ->where('(photo IS NULL OR google_photo_synced != 1)')
                ->limit(50) // Process in batches to avoid timeout
                ->findAll();
            
            $cached = 0;
            $errors = 0;
            
            foreach ($students as $student) {
                if (empty($student['google_photo']) || empty($student['google_id'])) {
                    continue;
                }
                
                // Cache the photo
                $cachedFilename = $this->imageService->cacheGooglePhoto(
                    $student['google_photo'], 
                    $student['google_id']
                );
                
                if ($cachedFilename) {
                    // Update student record
                    $this->studentModel->update($student['id'], [
                        'photo' => $cachedFilename,
                        'google_photo_synced' => 1,
                        'updated_at' => date('Y-m-d H:i:s')
                    ]);
                    
                    $cached++;
                    log_message('info', "Cached Google photo for student {$student['id']}: {$cachedFilename}");
                } else {
                    $errors++;
                    log_message('error', "Failed to cache Google photo for student {$student['id']}");
                }
                
                // Small delay to avoid overwhelming the system
                usleep(100000); // 0.1 second
            }
            
            return [
                'success' => true,
                'total_processed' => count($students),
                'cached' => $cached,
                'errors' => $errors
            ];
            
        } catch (\Exception $e) {
            log_message('error', 'PhotoCacheService error: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Get student photo URL with priority on cached photos
     */
    public function getStudentPhotoUrl($student)
    {
        // If student has cached photo, use it
        if (!empty($student['photo'])) {
            $photoPath = WRITEPATH . 'uploads/profile_photos/' . $student['photo'];
            if (file_exists($photoPath)) {
                return base_url('profile-photo/' . $student['photo']);
            }
        }
        
        // If no cached photo but has Google photo, try to cache it now
        if (!empty($student['google_photo']) && !empty($student['google_id'])) {
            $cachedFilename = $this->imageService->cacheGooglePhoto(
                $student['google_photo'], 
                $student['google_id']
            );
            
            if ($cachedFilename) {
                // Update database immediately
                $this->studentModel->update($student['id'], [
                    'photo' => $cachedFilename,
                    'google_photo_synced' => 1,
                    'updated_at' => date('Y-m-d H:i:s')
                ]);
                
                return base_url('profile-photo/' . $cachedFilename);
            }
        }
        
        // Fallback to generated avatar (never use direct Google URLs to avoid rate limits)
        return $this->imageService->generateAvatarUrl(
            $student['name'] ?? 'Student',
            $student['email'] ?? '',
            150
        );
    }
    
    /**
     * Update session with cached photo URL
     */
    public function updateSessionWithCachedPhoto($studentId)
    {
        $student = $this->studentModel->find($studentId);
        if (!$student) return false;
        
        $photoUrl = $this->getStudentPhotoUrl($student);
        
        // Update session to use cached photo
        session()->set([
            'student_photo' => $student['photo'] ?? null,
            'student_photo_url' => $photoUrl,
            'student_google_photo' => $photoUrl // Override Google photo with cached version
        ]);
        
        return true;
    }
    
    /**
     * Clean up old cached photos (older than 30 days)
     */
    public function cleanupOldPhotos()
    {
        try {
            $photoDir = WRITEPATH . 'uploads/profile_photos/';
            if (!is_dir($photoDir)) return;
            
            $files = scandir($photoDir);
            $cleaned = 0;
            $cutoffTime = time() - (30 * 24 * 60 * 60); // 30 days ago
            
            foreach ($files as $file) {
                if ($file === '.' || $file === '..') continue;
                
                $filePath = $photoDir . $file;
                if (is_file($filePath) && filemtime($filePath) < $cutoffTime) {
                    // Check if file is still referenced in database
                    $isReferenced = $this->studentModel
                        ->where('photo', $file)
                        ->countAllResults() > 0;
                    
                    if (!$isReferenced) {
                        unlink($filePath);
                        $cleaned++;
                        log_message('info', "Cleaned up old photo: {$file}");
                    }
                }
            }
            
            return ['success' => true, 'cleaned' => $cleaned];
            
        } catch (\Exception $e) {
            log_message('error', 'Photo cleanup error: ' . $e->getMessage());
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
}