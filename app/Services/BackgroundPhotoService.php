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
        ]);

        if ($updated) {
            // Update session if user is currently logged in
            $this->updateSessionPhoto($student['id'], $localPhotoFilename);
        }

        return $updated;
    }

    /**
     * Process a single activity log task
     */
    private function processActivityLogTask($queueData)
    {
        if (!isset($queueData['student_id'], $queueData['method'])) {
            return false;
        }

        try {
            // Set request context for activity logger
            if (isset($queueData['ip'])) {
                $_SERVER['REMOTE_ADDR'] = $queueData['ip'];
            }
            if (isset($queueData['user_agent'])) {
                $_SERVER['HTTP_USER_AGENT'] = $queueData['user_agent'];
            }

            $this->activityLogger->logLogin($queueData['student_id'], $queueData['method']);
            return true;

        } catch (\Exception $e) {
            log_message('error', '[BACKGROUND_SERVICE] Activity logging failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Update session photo if user is currently logged in
     */
    private function updateSessionPhoto($studentId, $photoFilename)
    {
        try {
            $session = session();
            $studentData = $session->get('student');

            if ($studentData && isset($studentData['id']) && $studentData['id'] == $studentId) {
                $photoUrl = base_url('profile-photo/' . $photoFilename);

                $studentData['photo'] = $photoFilename;
                $studentData['photo_url'] = $photoUrl;
                $studentData['google_photo'] = $photoUrl;

                $session->set('student', $studentData);

                log_message('info', '[BACKGROUND_SERVICE] Session photo updated for student: ' . $studentId);
            }

        } catch (\Exception $e) {
            log_message('error', '[BACKGROUND_SERVICE] Failed to update session photo: ' . $e->getMessage());
        }
    }

    /**
     * Get cache keys matching pattern (simplified implementation)
     */
    private function getCacheKeys($pattern)
    {
        // This is a simplified implementation
        // In production, you might want to use Redis or another cache that supports key scanning

        $keys = [];
        $cache = \Config\Services::cache();

        // For file cache, scan the cache directory
        if ($cache instanceof \CodeIgniter\Cache\Handlers\FileHandler) {
            $cacheDir = WRITEPATH . 'cache';

            if (is_dir($cacheDir)) {
                $files = glob($cacheDir . '/' . str_replace('*', '*', $pattern));

                foreach ($files as $file) {
                    $key = basename($file, '.cache');
                    if (strpos($key, str_replace('*', '', $pattern)) === 0) {
                        $keys[] = $key;
                    }
                }
            }
        }

        return $keys;
    }

    /**
     * Clean up old queue items (older than 1 hour)
     */
    public function cleanupOldQueue()
    {
        $cache = \Config\Services::cache();
        $cleaned = 0;
        $now = time();

        // Clean photo queue
        $photoKeys = $this->getCacheKeys('photo_queue_*');
        foreach ($photoKeys as $key) {
            $queueData = $cache->get($key);
            if ($queueData && isset($queueData['queued_at']) && ($now - $queueData['queued_at']) > 3600) {
                $cache->delete($key);
                $cleaned++;
            }
        }

        // Clean activity queue
        $activityKeys = $this->getCacheKeys('activity_queue_*');
        foreach ($activityKeys as $key) {
            $queueData = $cache->get($key);
            if ($queueData && isset($queueData['queued_at']) && ($now - $queueData['queued_at']) > 3600) {
                $cache->delete($key);
                $cleaned++;
            }
        }

        if ($cleaned > 0) {
            log_message('info', '[BACKGROUND_SERVICE] Cleaned up ' . $cleaned . ' old queue items');
        }

        return $cleaned;
    }

    /**
     * Get queue status for monitoring
     */
    public function getQueueStatus()
    {
        $photoKeys = $this->getCacheKeys('photo_queue_*');
        $activityKeys = $this->getCacheKeys('activity_queue_*');

        return [
            'photo_queue_count' => count($photoKeys),
            'activity_queue_count' => count($activityKeys),
            'total_pending' => count($photoKeys) + count($activityKeys)
        ];
    }
}
