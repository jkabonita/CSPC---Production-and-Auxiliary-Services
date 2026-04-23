<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Services\PhotoCacheService;

class PhotoCacheController extends BaseController
{
    protected $photoCacheService;
    
    public function __construct()
    {
        $this->photoCacheService = new PhotoCacheService();
    }
    
    /**
     * Cache all Google photos - Admin only endpoint
     */
    public function cacheAll()
    {
        // Simple security check - only allow from localhost or admin users
        if (!$this->isAuthorized()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Unauthorized access'
            ])->setStatusCode(403);
        }
        
        try {
            $result = $this->photoCacheService->cacheAllGooglePhotos();
            
            return $this->response->setJSON([
                'success' => $result['success'],
                'message' => $result['success'] ? 'Photos cached successfully' : $result['message'],
                'data' => $result
            ]);
            
        } catch (\Exception $e) {
            log_message('error', 'Photo cache error: ' . $e->getMessage());
            
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error caching photos: ' . $e->getMessage()
            ])->setStatusCode(500);
        }
    }
    
    /**
     * Cache current user's photo
     */
    public function cacheUserPhoto()
    {
        $studentId = session()->get('student_id');
        
        if (!$studentId) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Not authenticated'
            ])->setStatusCode(401);
        }
        
        try {
            $success = $this->photoCacheService->updateSessionWithCachedPhoto($studentId);
            
            return $this->response->setJSON([
                'success' => $success,
                'message' => $success ? 'Photo cached successfully' : 'Failed to cache photo',
                'photo_url' => session()->get('student_photo_url')
            ]);
            
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error caching photo: ' . $e->getMessage()
            ])->setStatusCode(500);
        }
    }
    
    /**
     * Get caching status
     */
    public function status()
    {
        if (!$this->isAuthorized()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Unauthorized access'
            ])->setStatusCode(403);
        }
        
        try {
            // Get statistics about photo caching
            $db = \Config\Database::connect();
            
            $totalStudents = $db->table('students')->countAllResults();
            $studentsWithGooglePhotos = $db->table('students')
                ->where('google_photo IS NOT NULL')
                ->where('google_photo !=', '')
                ->countAllResults();
            $cachedPhotos = $db->table('students')
                ->where('photo IS NOT NULL')
                ->where('google_photo_synced', 1)
                ->countAllResults();
            $uncachedPhotos = $db->table('students')
                ->where('google_photo IS NOT NULL')
                ->where('google_photo !=', '')
                ->where('(photo IS NULL OR google_photo_synced != 1)')
                ->countAllResults();
            
            // Check disk usage
            $photoDir = WRITEPATH . 'uploads/profile_photos/';
            $diskUsage = 0;
            $fileCount = 0;
            
            if (is_dir($photoDir)) {
                $files = scandir($photoDir);
                foreach ($files as $file) {
                    if ($file !== '.' && $file !== '..' && is_file($photoDir . $file)) {
                        $diskUsage += filesize($photoDir . $file);
                        $fileCount++;
                    }
                }
            }
            
            return $this->response->setJSON([
                'success' => true,
                'stats' => [
                    'total_students' => $totalStudents,
                    'students_with_google_photos' => $studentsWithGooglePhotos,
                    'cached_photos' => $cachedPhotos,
                    'uncached_photos' => $uncachedPhotos,
                    'cache_percentage' => $studentsWithGooglePhotos > 0 ? round(($cachedPhotos / $studentsWithGooglePhotos) * 100, 2) : 0,
                    'disk_usage_mb' => round($diskUsage / 1024 / 1024, 2),
                    'total_files' => $fileCount
                ]
            ]);
            
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error getting status: ' . $e->getMessage()
            ])->setStatusCode(500);
        }
    }
    
    /**
     * Check authorization - allow localhost or admin users
     */
    private function isAuthorized()
    {
        // Allow localhost access
        $remoteAddr = $_SERVER['REMOTE_ADDR'] ?? '';
        if (in_array($remoteAddr, ['127.0.0.1', '::1', 'localhost'])) {
            return true;
        }
        
        // Allow admin users
        if (session()->get('admin_logged_in')) {
            return true;
        }
        
        // Allow requests with specific header (for cron jobs)
        $authHeader = $this->request->getHeaderLine('X-Cache-Auth');
        if ($authHeader === 'prodaxsys-cache-2024') {
            return true;
        }
        
        return false;
    }
}