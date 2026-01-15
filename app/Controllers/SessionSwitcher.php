<?php

namespace App\Controllers;

use App\Services\SessionManager;

/**
 * Session Switcher Controller
 * 
 * Handles switching between different user session types
 * when multiple sessions are active on the same device
 */
class SessionSwitcher extends BaseController
{
    protected $sessionManager;
    
    public function __construct()
    {
        $this->sessionManager = new SessionManager();
    }
    
    /**
     * Show session management dashboard
     */
    public function index()
    {
        $activeSessions = $this->sessionManager->getActiveSessions();
        $currentType = $this->sessionManager->getActiveSessionType();
        $conflictWarning = $this->sessionManager->getSessionConflictWarning();
        
        return view('session/manager', [
            'active_sessions' => $activeSessions,
            'current_type' => $currentType,
            'conflict_warning' => $conflictWarning,
            'session_stats' => $this->sessionManager->getSessionStats()
        ]);
    }
    
    /**
     * Switch to a different session type
     */
    public function switchTo($userType = null)
    {
        if (!$userType) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'User type is required'
            ]);
        }
        
        // Validate user type
        $validTypes = ['student', 'admin', 'cashier', 'gsu_admin'];
        if (!in_array($userType, $validTypes)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Invalid user type'
            ]);
        }
        
        // Check if user has an active session of this type
        if (!$this->sessionManager->isUserLoggedIn($userType)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => "No active {$userType} session found"
            ]);
        }
        
        // Switch to the session
        $success = $this->sessionManager->switchToSession($userType);
        
        if ($success) {
            // Determine redirect URL based on user type
            $redirectUrls = [
                'student' => '/',
                'admin' => '/admin/dashboard',
                'cashier' => '/cashier/dashboard',
                'gsu_admin' => '/gsu/dashboard'
            ];
            
            return $this->response->setJSON([
                'success' => true,
                'message' => "Switched to {$userType} session",
                'redirect' => $redirectUrls[$userType] ?? '/'
            ]);
        } else {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Failed to switch session'
            ]);
        }
    }
    
    /**
     * Logout a specific session type
     */
    public function logoutSession($userType = null)
    {
        if (!$userType) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'User type is required'
            ]);
        }
        
        // Validate user type
        $validTypes = ['student', 'admin', 'cashier', 'gsu_admin'];
        if (!in_array($userType, $validTypes)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Invalid user type'
            ]);
        }
        
        // Logout the specific session
        $success = $this->sessionManager->logoutUserType($userType);
        
        if ($success) {
            // Check if there are other active sessions
            $activeSessions = $this->sessionManager->getActiveSessions();
            
            return $this->response->setJSON([
                'success' => true,
                'message' => "{$userType} session ended",
                'remaining_sessions' => count($activeSessions),
                'active_sessions' => $activeSessions
            ]);
        } else {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Failed to logout session'
            ]);
        }
    }
    
    /**
     * Logout all sessions
     */
    public function logoutAll()
    {
        $success = $this->sessionManager->logoutAll();
        
        if ($success) {
            return $this->response->setJSON([
                'success' => true,
                'message' => 'All sessions ended',
                'redirect' => '/'
            ]);
        } else {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Failed to logout all sessions'
            ]);
        }
    }
    
    /**
     * Get active sessions info (AJAX)
     */
    public function getActiveSessions()
    {
        $activeSessions = $this->sessionManager->getActiveSessions();
        $currentType = $this->sessionManager->getActiveSessionType();
        
        return $this->response->setJSON([
            'success' => true,
            'active_sessions' => $activeSessions,
            'current_type' => $currentType,
            'session_count' => count($activeSessions)
        ]);
    }
    
    /**
     * Clean expired sessions
     */
    public function cleanExpired()
    {
        $cleaned = $this->sessionManager->cleanExpiredSessions();
        
        return $this->response->setJSON([
            'success' => true,
            'message' => "Cleaned {$cleaned} expired sessions",
            'cleaned_count' => $cleaned
        ]);
    }
}