<?php

namespace App\Services;

/**
 * Session Manager Service - MULTI-USER MULTI-SESSION SUPPORT
 * 
 * Supports multiple simultaneous sessions of the SAME type
 * Examples:
 * - Multiple cashiers logged in at once (cashier #10 and cashier #11)
 * - Multiple admins logged in at once  
 * - Mix of different roles (student + 2 cashiers + 1 admin)
 */
class SessionManager
{
    private $session;
    private $cache;
    
    // Session storage keys
    const ALL_SESSIONS = 'all_active_sessions'; // Stores array of all sessions
    const ACTIVE_SESSION_ID = 'active_session_id'; // Currently active session ID
    const SESSION_HISTORY = 'session_history';
    
    public function __construct()
    {
        $this->session = session();
        $this->cache = cache();
    }
    
    /**
     * Set session for a user - supports multiple users of same type
     * Creates unique session ID: {userType}_{userId}
     * FIXED: Now preserves existing sessions of different types
     */
    public function setUserSession(string $userType, array $sessionData): bool
    {
        try {
            // Get all existing sessions
            $allSessions = $this->session->get(self::ALL_SESSIONS) ?? [];
            
            // Create unique session ID based on user type and user ID
            $sessionId = $userType . '_' . $sessionData['id'];
            
            // Check if this specific user is already logged in
            if (isset($allSessions[$sessionId])) {
                log_message('info', "SessionManager: Updating existing session for {$userType} ID {$sessionData['id']}");
            } else {
                log_message('info', "SessionManager: Creating new session for {$userType} ID {$sessionData['id']}");
            }
            
            // Store complete session data with metadata
            $allSessions[$sessionId] = [
                'session_id' => $sessionId,
                'user_type' => $userType,
                'user_id' => $sessionData['id'],
                'data' => $sessionData,
                'created_at' => $allSessions[$sessionId]['created_at'] ?? time(),
                'last_activity' => time()
            ];
            
            // Save all sessions
            $this->session->set(self::ALL_SESSIONS, $allSessions);
            
            // Set this as the active session
            $this->session->set(self::ACTIVE_SESSION_ID, $sessionId);
            
            // CRITICAL FIX: Set legacy session keys for ALL active sessions, not just the current one
            $this->setAllActiveLegacyKeys($allSessions);
            
            // Add to session history
            $this->addToSessionHistory($userType, $sessionData['id']);
            
            log_message('info', "SessionManager: Total active sessions: " . count($allSessions) . ", Active: {$sessionId}");
            
            return true;
            
        } catch (\Exception $e) {
            log_message('error', 'SessionManager: Failed to set session - ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Set legacy session keys for ALL active sessions (CRITICAL FIX)
     * This preserves multiple session types (cashier + admin + GSU) simultaneously
     */
    private function setAllActiveLegacyKeys(array $allSessions): void
    {
        log_message('debug', 'SessionManager: Setting legacy keys for all active sessions');
        
        // Clear all legacy keys first
        $allLegacyKeys = [
            'cashier_logged_in', 'cashier_id', 'cashier_email', 'cashier_name', 'cashier_username',
            'admin_logged_in', 'admin_id', 'admin_username', 'admin_name', 'admin_email', 'admin_role',
            'student_logged_in', 'student_id', 'student_name', 'student_email', 'student_photo', 'student_photo_url', 'student_google_photo',
            'has_password', 'needs_password_setup', 'student_id_number', 'needs_student_id_setup', // Student setup flags
            'gsu_admin_logged_in', 'gsu_admin_id', 'gsu_admin_username', 'gsu_admin_name', 'gsu_admin_email'
        ];
        
        foreach ($allLegacyKeys as $key) {
            $this->session->remove($key);
        }
        
        // Set legacy keys for EACH active session type
        foreach ($allSessions as $sessionId => $sessionInfo) {
            $userType = $sessionInfo['user_type'];
            $sessionData = $sessionInfo['data'];
            
            log_message('debug', "SessionManager: Setting legacy keys for {$userType} session {$sessionId}");
            
            switch ($userType) {
                case 'admin':
                    $this->session->set([
                        'admin_logged_in' => $sessionData['logged_in'] ?? true,
                        'admin_id' => $sessionData['id'] ?? null,
                        'admin_username' => $sessionData['username'] ?? null,
                        'admin_name' => $sessionData['name'] ?? null,
                        'admin_email' => $sessionData['email'] ?? null,
                        'admin_role' => $sessionData['role'] ?? null
                    ]);
                    break;
                    
                case 'student':
                    $this->session->set([
                        'student_logged_in' => $sessionData['logged_in'] ?? true,
                        'student_id' => $sessionData['id'] ?? null,
                        'student_name' => $sessionData['name'] ?? null,
                        'student_email' => $sessionData['email'] ?? null,
                        'student_photo' => $sessionData['photo'] ?? null,
                        'student_photo_url' => $sessionData['photo_url'] ?? null,
                        'student_google_photo' => $sessionData['google_photo'] ?? null,
                        // Password setup status - CRITICAL for password modal detection
                        'has_password' => $sessionData['has_password'] ?? false,
                        'needs_password_setup' => $sessionData['needs_password_setup'] ?? true,
                        // Student ID setup status
                        'student_id_number' => $sessionData['id_number'] ?? null,
                        'needs_student_id_setup' => $sessionData['needs_student_id_setup'] ?? false
                    ]);
                    break;
                    
                case 'cashier':
                    $this->session->set([
                        'cashier_logged_in' => $sessionData['logged_in'] ?? true,
                        'cashier_id' => $sessionData['id'] ?? null,
                        'cashier_email' => $sessionData['email'] ?? null,
                        'cashier_name' => $sessionData['name'] ?? null,
                        'cashier_username' => $sessionData['username'] ?? null
                    ]);
                    break;
                    
                case 'gsu_admin':
                    $this->session->set([
                        'gsu_admin_logged_in' => $sessionData['logged_in'] ?? true,
                        'gsu_admin_id' => $sessionData['id'] ?? null,
                        'gsu_admin_username' => $sessionData['username'] ?? null,
                        'gsu_admin_name' => $sessionData['name'] ?? null,
                        'gsu_admin_email' => $sessionData['email'] ?? null
                    ]);
                    break;
            }
        }
        
        log_message('info', 'SessionManager: Legacy session keys set for ' . count($allSessions) . ' active sessions');
    }
    
    /**
     * Set legacy session keys for backward compatibility
     * Only sets keys for the currently ACTIVE session
     * DEPRECATED: Use setAllActiveLegacyKeys instead
     */
    private function setLegacySessionKeys(string $userType, array $sessionData): void
    {
        $legacyKeys = [];
        
        switch ($userType) {
            case 'admin':
                $legacyKeys = [
                    'admin_logged_in' => $sessionData['logged_in'] ?? true,
                    'admin_id' => $sessionData['id'] ?? null,
                    'admin_username' => $sessionData['username'] ?? null,
                    'admin_name' => $sessionData['name'] ?? null,
                    'admin_email' => $sessionData['email'] ?? null,
                    'admin_role' => $sessionData['role'] ?? null
                ];
                break;
                
            case 'student':
                $legacyKeys = [
                    'student_logged_in' => $sessionData['logged_in'] ?? true,
                    'student_id' => $sessionData['id'] ?? null,
                    'student_name' => $sessionData['name'] ?? null,
                    'student_email' => $sessionData['email'] ?? null,
                    'student_photo' => $sessionData['photo'] ?? null,
                    'student_photo_url' => $sessionData['photo_url'] ?? null,
                    'student_google_photo' => $sessionData['google_photo'] ?? null,
                    // Password setup status - CRITICAL for password modal detection
                    'has_password' => $sessionData['has_password'] ?? false,
                    'needs_password_setup' => $sessionData['needs_password_setup'] ?? true,
                    // Student ID setup status
                    'student_id_number' => $sessionData['id_number'] ?? null,
                    'needs_student_id_setup' => $sessionData['needs_student_id_setup'] ?? false
                ];
                break;
                
            case 'cashier':
                $legacyKeys = [
                    'cashier_logged_in' => $sessionData['logged_in'] ?? true,
                    'cashier_id' => $sessionData['id'] ?? null,
                    'cashier_email' => $sessionData['email'] ?? null,
                    'cashier_name' => $sessionData['name'] ?? null,
                    'cashier_username' => $sessionData['username'] ?? null
                ];
                break;
                
            case 'gsu_admin':
                $legacyKeys = [
                    'gsu_admin_logged_in' => $sessionData['logged_in'] ?? true,
                    'gsu_admin_id' => $sessionData['id'] ?? null,
                    'gsu_admin_username' => $sessionData['username'] ?? null,
                    'gsu_admin_name' => $sessionData['name'] ?? null,
                    'gsu_admin_email' => $sessionData['email'] ?? null
                ];
                break;
        }
        
        if (!empty($legacyKeys)) {
            $this->session->set($legacyKeys);
        }
    }
    
    /**
     * Get session data for currently ACTIVE user
     * Enhanced with backward compatibility check
     */
    public function getUserSession(string $userType): ?array
    {
        // Method 1: Check new session format
        $allSessions = $this->session->get(self::ALL_SESSIONS) ?? [];
        $activeSessionId = $this->session->get(self::ACTIVE_SESSION_ID);
        
        // If active session matches the requested type, return it
        if ($activeSessionId && isset($allSessions[$activeSessionId])) {
            $activeSession = $allSessions[$activeSessionId];
            if ($activeSession['user_type'] === $userType) {
                log_message('debug', "SessionManager: Returning active {$userType} session from new format");
                return $activeSession['data'];
            }
        }
        
        // Fallback: Find any session of the requested type in new format
        foreach ($allSessions as $sessionId => $session) {
            if ($session['user_type'] === $userType) {
                log_message('debug', "SessionManager: Returning {$userType} session from new format (fallback)");
                return $session['data'];
            }
        }
        
        // Method 2: Check legacy session format (backward compatibility)
        $legacyData = $this->getLegacySessionData($userType);
        if (!empty($legacyData)) {
            log_message('debug', "SessionManager: Returning {$userType} session from legacy format");
            return $legacyData;
        }
        
        log_message('debug', "SessionManager: No {$userType} session found in any format");
        return null;
    }
    
    /**
     * Get legacy session data for backward compatibility
     */
    private function getLegacySessionData(string $userType): array
    {
        $legacyData = [];
        
        switch ($userType) {
            case 'cashier':
                $legacyKeys = ['logged_in', 'id', 'username', 'name', 'email'];
                foreach ($legacyKeys as $key) {
                    $value = $this->session->get('cashier_' . $key);
                    if ($value !== null) {
                        $legacyData[$key] = $value;
                    }
                }
                break;
                
            case 'admin':
                $legacyKeys = ['logged_in', 'id', 'username', 'name', 'email', 'role'];
                foreach ($legacyKeys as $key) {
                    $value = $this->session->get('admin_' . $key);
                    if ($value !== null) {
                        $legacyData[$key] = $value;
                    }
                }
                break;
                
            case 'gsu_admin':
                $legacyKeys = ['logged_in', 'id', 'username', 'name', 'email'];
                foreach ($legacyKeys as $key) {
                    $value = $this->session->get('gsu_admin_' . $key);
                    if ($value !== null) {
                        $legacyData[$key] = $value;
                    }
                }
                break;
                
            case 'student':
                $legacyKeys = ['logged_in', 'id', 'name', 'email', 'photo', 'photo_url', 'google_photo'];
                foreach ($legacyKeys as $key) {
                    $value = $this->session->get('student_' . $key);
                    if ($value !== null) {
                        $legacyData[$key] = $value;
                    }
                }
                // Also get the password/setup status keys (not prefixed)
                $setupKeys = ['has_password', 'needs_password_setup', 'student_id_number', 'needs_student_id_setup'];
                foreach ($setupKeys as $key) {
                    $value = $this->session->get($key);
                    if ($value !== null) {
                        $legacyData[$key] = $value;
                    }
                }
                break;
        }
        
        return $legacyData;
    }
    
    /**
     * Check if a specific user type is logged in (ANY user of that type)
     * Enhanced with backward compatibility check
     */
    public function isUserLoggedIn(string $userType): bool
    {
        // Method 1: Check new session format
        $allSessions = $this->session->get(self::ALL_SESSIONS) ?? [];
        
        foreach ($allSessions as $session) {
            if ($session['user_type'] === $userType) {
                log_message('debug', "SessionManager: Found {$userType} in new session format");
                return true;
            }
        }
        
        // Method 2: Check legacy session format (backward compatibility)
        $legacyLoggedIn = $this->session->get($userType . '_logged_in');
        $legacyId = $this->session->get($userType . '_id');
        
        if ($legacyLoggedIn && $legacyId) {
            log_message('debug', "SessionManager: Found {$userType} in legacy session format (ID: {$legacyId})");
            return true;
        }
        
        log_message('debug', "SessionManager: No {$userType} session found in either format");
        return false;
    }
    
    /**
     * Check if a specific user ID is logged in
     */
    public function isSpecificUserLoggedIn(string $userType, int $userId): bool
    {
        $sessionId = $userType . '_' . $userId;
        $allSessions = $this->session->get(self::ALL_SESSIONS) ?? [];
        
        return isset($allSessions[$sessionId]);
    }
    
    /**
     * Get the currently active session
     */
    public function getActiveSession(): ?array
    {
        $activeSessionId = $this->session->get(self::ACTIVE_SESSION_ID);
        $allSessions = $this->session->get(self::ALL_SESSIONS) ?? [];
        
        return $allSessions[$activeSessionId] ?? null;
    }
    
    /**
     * Get the currently active session type
     */
    public function getActiveSessionType(): ?string
    {
        $activeSession = $this->getActiveSession();
        return $activeSession['user_type'] ?? null;
    }
    
    /**
     * Switch to a different session by session ID
     */
    public function switchToSessionById(string $sessionId): bool
    {
        $allSessions = $this->session->get(self::ALL_SESSIONS) ?? [];
        
        if (!isset($allSessions[$sessionId])) {
            return false;
        }
        
        $this->session->set(self::ACTIVE_SESSION_ID, $sessionId);
        $this->setLegacySessionKeys(
            $allSessions[$sessionId]['user_type'],
            $allSessions[$sessionId]['data']
        );
        
        log_message('info', "SessionManager: Switched to session: {$sessionId}");
        return true;
    }
    
    /**
     * Logout a specific session by session ID
     */
    public function logoutSession(string $sessionId): bool
    {
        try {
            $allSessions = $this->session->get(self::ALL_SESSIONS) ?? [];
            
            if (!isset($allSessions[$sessionId])) {
                return false;
            }
            
            $userType = $allSessions[$sessionId]['user_type'];
            $userId = $allSessions[$sessionId]['user_id'];
            
            // Remove the session
            unset($allSessions[$sessionId]);
            $this->session->set(self::ALL_SESSIONS, $allSessions);
            
            // If this was the active session, switch to another or clear
            $activeSessionId = $this->session->get(self::ACTIVE_SESSION_ID);
            if ($activeSessionId === $sessionId) {
                $this->setNextActiveSession();
            }
            
            log_message('info', "SessionManager: Logged out session {$sessionId} ({$userType} ID: {$userId})");
            return true;
            
        } catch (\Exception $e) {
            log_message('error', 'SessionManager: Failed to logout session - ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Logout a specific user type (logs out ALL sessions of that type)
     */
    public function logoutUserType(string $userType): bool
    {
        try {
            $allSessions = $this->session->get(self::ALL_SESSIONS) ?? [];
            $removedCount = 0;
            
            foreach ($allSessions as $sessionId => $session) {
                if ($session['user_type'] === $userType) {
                    unset($allSessions[$sessionId]);
                    $removedCount++;
                }
            }
            
            if ($removedCount > 0) {
                $this->session->set(self::ALL_SESSIONS, $allSessions);
                $this->setNextActiveSession();
                log_message('info', "SessionManager: Logged out {$removedCount} {$userType} session(s)");
            }
            
            return true;
            
        } catch (\Exception $e) {
            log_message('error', 'SessionManager: Failed to logout user type - ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Logout all sessions
     */
    public function logoutAll(): bool
    {
        try {
            $this->session->remove([
                self::ALL_SESSIONS,
                self::ACTIVE_SESSION_ID,
                self::SESSION_HISTORY,
                // Legacy keys
                'admin_logged_in', 'admin_id', 'admin_username', 'admin_name', 'admin_email', 'admin_role',
                'cashier_logged_in', 'cashier_id', 'cashier_username', 'cashier_name', 'cashier_email',
                'gsu_admin_logged_in', 'gsu_admin_id', 'gsu_admin_username', 'gsu_admin_name', 'gsu_admin_email',
                'student_logged_in', 'student_id', 'student_name', 'student_email', 'student_photo', 'student_photo_url', 'student_google_photo',
                'has_password', 'needs_password_setup', 'student_id_number', 'needs_student_id_setup' // Student setup flags
            ]);
            
            log_message('info', 'SessionManager: All sessions logged out');
            return true;
            
        } catch (\Exception $e) {
            log_message('error', 'SessionManager: Failed to logout all - ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get all active sessions
     */
    public function getActiveSessions(): array
    {
        $allSessions = $this->session->get(self::ALL_SESSIONS) ?? [];
        $formattedSessions = [];
        
        foreach ($allSessions as $sessionId => $session) {
            $formattedSessions[$sessionId] = [
                'id' => $session['user_id'],
                'type' => $session['user_type'],
                'name' => $session['data']['name'] ?? 'Unknown',
                'email' => $session['data']['email'] ?? 'Unknown',
                'username' => $session['data']['username'] ?? null,
                'is_active' => ($this->session->get(self::ACTIVE_SESSION_ID) === $sessionId),
                'created_at' => $session['created_at'],
                'last_activity' => $session['last_activity']
            ];
        }
        
        return $formattedSessions;
    }
    
    /**
     * Set next active session after logout (FIXED for multi-session)
     */
    private function setNextActiveSession(): void
    {
        $allSessions = $this->session->get(self::ALL_SESSIONS) ?? [];
        
        if (!empty($allSessions)) {
            // Set the first available session as active
            $firstSessionId = array_key_first($allSessions);
            $this->session->set(self::ACTIVE_SESSION_ID, $firstSessionId);
            
            // CRITICAL FIX: Set ALL legacy keys for ALL remaining sessions
            $this->setAllActiveLegacyKeys($allSessions);
            
            log_message('info', "SessionManager: Set {$firstSessionId} as new active session");
        } else {
            // No sessions remaining - clear everything
            $this->session->remove([
                self::ACTIVE_SESSION_ID,
                'admin_logged_in', 'admin_id', 'admin_username', 'admin_name', 'admin_email', 'admin_role',
                'cashier_logged_in', 'cashier_id', 'cashier_username', 'cashier_name', 'cashier_email',
                'gsu_admin_logged_in', 'gsu_admin_id', 'gsu_admin_username', 'gsu_admin_name', 'gsu_admin_email',
                'student_logged_in', 'student_id', 'student_name', 'student_email', 'student_photo', 'student_photo_url', 'student_google_photo',
                'has_password', 'needs_password_setup', 'student_id_number', 'needs_student_id_setup' // Student setup flags
            ]);
            log_message('info', 'SessionManager: No active sessions remaining - all legacy keys cleared');
        }
    }
    
    /**
     * Add to session history
     */
    private function addToSessionHistory(string $userType, int $userId): void
    {
        $history = $this->session->get(self::SESSION_HISTORY) ?? [];
        
        $history[] = [
            'user_type' => $userType,
            'user_id' => $userId,
            'timestamp' => time(),
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'action' => 'login'
        ];
        
        // Keep only last 20 entries
        $history = array_slice($history, -20);
        
        $this->session->set(self::SESSION_HISTORY, $history);
    }
    
    /**
     * Get session statistics
     */
    public function getSessionStats(): array
    {
        $allSessions = $this->session->get(self::ALL_SESSIONS) ?? [];
        $activeSessionId = $this->session->get(self::ACTIVE_SESSION_ID);
        
        return [
            'total_sessions' => count($allSessions),
            'active_session_id' => $activeSessionId,
            'session_history_count' => count($this->session->get(self::SESSION_HISTORY) ?? []),
            'multi_user_support' => 'enabled (same type allowed)',
            'auto_logout' => 'disabled'
        ];
    }
}
