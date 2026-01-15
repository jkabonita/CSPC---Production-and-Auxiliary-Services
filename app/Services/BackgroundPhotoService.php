<?php

namespace App\Services;

use App\Models\StudentModel;
use App\Services\ActivityLogger;

/**
 * Background Photo Service for Optimized Authentication
 * Processes photo caching and activity logging in the background
 */
class BackgroundPhotoService
{
    private $studentModel;
    private $activityLogger;
    
    public function __construct()
    {
        $this->studentModel = new StudentModel();
        $this->activityLogger = new ActivityLogger();
    }
    
    /**
     * Process all pending photo tasks from queue
     */
    public function processPendingPhotos()
    {
        $cache = \Config\Services::cache();
        $processed = 0;
        $failed = 0;
        
        // Get all photo queue keys
        $keys = $this->getCacheKeys('photo_queue_*');
        
        foreach ($keys as $key) {
            $queueData = $cache->get($key);
            
            if (!$queueData || !is_array($queueData)) {
                $cache->delete($key);
                continue;
            }
            
            // Process photo with timeout protection
            try {
                $success = $this->processPhotoTask($queueData);
                
                if ($success) {
                    $processed++;
                    log_message('info', '[BACKGROUND_SERVICE] Photo processed for UID: ' . $queueData['uid']);
                } else {
                    $failed++;
                    log_message('error', '[BACKGROUND_SERVICE] Photo processing failed for UID: ' . $queueData['uid']);
                }
                
                // Remove from queue regardless of success to prevent infinite retries
                $cache->delete($key);
                
            } catch (\Exception $e) {
                $failed++;
                log_message('error', '[BACKGROUND_SERVICE] Photo processing exception for UID: ' . $queueData['uid'] . ' - ' . $e->getMessage());
                $cache->delete($key);
            }
        }
        
        if ($processed > 0 || $failed > 0) {
            log_message('info', '[BACKGROUND_SERVICE] Photo processing completed - Success: ' . $processed . ', Failed: ' . $failed);
        }
        
        return ['processed' => $processed, 'failed' => $failed];
    }
    
    /**
     * Process all pending activity logging tasks from queue
     */
    public function processPendingActivityLogs()
    {
        $cache = \Config\Services::cache();
        $processed = 0;
        $failed = 0;
        
        // Get all activity queue keys
        $keys = $this->getCacheKeys('activity_queue_*');
        
        foreach ($keys as $key) {
            $queueData = $cache->get($key);
            
            if (!$queueData || !is_array($queueData)) {
                $cache->delete($key);
                continue;
            }
            
            // Process activity log with timeout protection
            try {
                $success = $this->processActivityLogTask($queueData);
                
                if ($success) {
                    $processed++;
                    log_message('info', '[BACKGROUND_SERVICE] Activity logged for student: ' . $queueData['student_id']);
                } else {
                    $failed++;
                    log_message('error', '[BACKGROUND_SERVICE] Activity logging failed for student: ' . $queueData['student_id']);
                }
                
                // Remove from queue regardless of success
                $cache->delete($key);
                
            } catch (\Exception $e) {
                $failed++;
                log_message('error', '[BACKGROUND_SERVICE] Activity logging exception for student: ' . $queueData['student_id'] . ' - ' . $e->getMessage());
                $cache->delete($key);
            }
        }
        
        if ($processed > 0 || $failed > 0) {
            log_message('info', '[BACKGROUND_SERVICE] Activity logging completed - Success: ' . $processed . ', Failed: ' . $failed);
        }
        
        return ['processed' => $processed, 'failed' => $failed];
    }
    
    /**
     * Process a single photo task
     */
    private function processPhotoTask($queueData)
    {
        if (!isset($queueData['uid'], $queueData['photo_url'], $queueData['email'])) {
            return false;
        }
        
        helper('photo');
        
        // Cache the Google photo
        $localPhotoFilename = cacheGooglePhoto($queueData['photo_url'], $queueData['uid']);
        
        if (!$localPhotoFilename) {
            return false;
        }
        
        // Find student by Google ID and update photo
        $student = $this->studentModel->findByGoogleId($queueData['uid']);
        
        if (!$student) {
            log_message('warning', '[BACKGROUND_SERVICE] Student not found for UID: ' . $queueData['uid']);
            return false;
        }
        
        // Update student photo
        $updated = $this->studentModel->update($student['id'], [
            'photo' => $localPhotoFilename,
            'google_photo' => $queueData['photo_url'],
            'google_photo_synced' => 1,
            'updated_at' => date('Y-m-d H:i:s')
        ]);\n        \n        if ($updated) {\n            // Update session if user is currently logged in\n            $this->updateSessionPhoto($student['id'], $localPhotoFilename);\n        }\n        \n        return $updated;\n    }\n    \n    /**\n     * Process a single activity log task\n     */\n    private function processActivityLogTask($queueData)\n    {\n        if (!isset($queueData['student_id'], $queueData['method'])) {\n            return false;\n        }\n        \n        try {\n            // Set request context for activity logger\n            if (isset($queueData['ip'])) {\n                $_SERVER['REMOTE_ADDR'] = $queueData['ip'];\n            }\n            if (isset($queueData['user_agent'])) {\n                $_SERVER['HTTP_USER_AGENT'] = $queueData['user_agent'];\n            }\n            \n            $this->activityLogger->logLogin($queueData['student_id'], $queueData['method']);\n            return true;\n            \n        } catch (\\Exception $e) {\n            log_message('error', '[BACKGROUND_SERVICE] Activity logging failed: ' . $e->getMessage());\n            return false;\n        }\n    }\n    \n    /**\n     * Update session photo if user is currently logged in\n     */\n    private function updateSessionPhoto($studentId, $photoFilename)\n    {\n        try {\n            $session = session();\n            $studentData = $session->get('student');\n            \n            if ($studentData && isset($studentData['id']) && $studentData['id'] == $studentId) {\n                $photoUrl = base_url('profile-photo/' . $photoFilename);\n                \n                $studentData['photo'] = $photoFilename;\n                $studentData['photo_url'] = $photoUrl;\n                $studentData['google_photo'] = $photoUrl;\n                \n                $session->set('student', $studentData);\n                \n                log_message('info', '[BACKGROUND_SERVICE] Session photo updated for student: ' . $studentId);\n            }\n            \n        } catch (\\Exception $e) {\n            log_message('error', '[BACKGROUND_SERVICE] Failed to update session photo: ' . $e->getMessage());\n        }\n    }\n    \n    /**\n     * Get cache keys matching pattern (simplified implementation)\n     */\n    private function getCacheKeys($pattern)\n    {\n        // This is a simplified implementation\n        // In production, you might want to use Redis or another cache that supports key scanning\n        \n        $keys = [];\n        $cache = \\Config\\Services::cache();\n        \n        // For file cache, scan the cache directory\n        if ($cache instanceof \\CodeIgniter\\Cache\\Handlers\\FileHandler) {\n            $cacheDir = WRITEPATH . 'cache';\n            \n            if (is_dir($cacheDir)) {\n                $files = glob($cacheDir . '/' . str_replace('*', '*', $pattern));\n                \n                foreach ($files as $file) {\n                    $key = basename($file, '.cache');\n                    if (strpos($key, str_replace('*', '', $pattern)) === 0) {\n                        $keys[] = $key;\n                    }\n                }\n            }\n        }\n        \n        return $keys;\n    }\n    \n    /**\n     * Clean up old queue items (older than 1 hour)\n     */\n    public function cleanupOldQueue()\n    {\n        $cache = \\Config\\Services::cache();\n        $cleaned = 0;\n        $now = time();\n        \n        // Clean photo queue\n        $photoKeys = $this->getCacheKeys('photo_queue_*');\n        foreach ($photoKeys as $key) {\n            $queueData = $cache->get($key);\n            if ($queueData && isset($queueData['queued_at']) && ($now - $queueData['queued_at']) > 3600) {\n                $cache->delete($key);\n                $cleaned++;\n            }\n        }\n        \n        // Clean activity queue\n        $activityKeys = $this->getCacheKeys('activity_queue_*');\n        foreach ($activityKeys as $key) {\n            $queueData = $cache->get($key);\n            if ($queueData && isset($queueData['queued_at']) && ($now - $queueData['queued_at']) > 3600) {\n                $cache->delete($key);\n                $cleaned++;\n            }\n        }\n        \n        if ($cleaned > 0) {\n            log_message('info', '[BACKGROUND_SERVICE] Cleaned up ' . $cleaned . ' old queue items');\n        }\n        \n        return $cleaned;\n    }\n    \n    /**\n     * Get queue status for monitoring\n     */\n    public function getQueueStatus()\n    {\n        $photoKeys = $this->getCacheKeys('photo_queue_*');\n        $activityKeys = $this->getCacheKeys('activity_queue_*');\n        \n        return [\n            'photo_queue_count' => count($photoKeys),\n            'activity_queue_count' => count($activityKeys),\n            'total_pending' => count($photoKeys) + count($activityKeys)\n        ];\n    }\n}