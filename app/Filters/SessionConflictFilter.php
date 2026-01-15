<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * SessionConflictFilter - COMPLETELY DISABLED
 * 
 * This filter was designed to manage session conflicts between different user types
 * (admin, student, cashier, GSU admin) but was causing issues where logging in as one
 * user type would log out another user type.
 * 
 * SOLUTION: Complete session management disable - all user types can now maintain 
 * separate active sessions simultaneously without conflicts.
 */
class SessionConflictFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        // COMPLETE SESSION MANAGEMENT DISABLE
        // This filter is now a pass-through that does NOTHING to prevent session conflicts
        
        $uri = $request->getUri();
        $path = $uri->getPath();
        
        // Only log for debugging - NO SESSION MANAGEMENT WHATSOEVER
        log_message('debug', "[SessionConflictFilter] DISABLED - Pass-through for path: {$path}");
        
        // Log current session state for debugging only
        $session = session();
        $sessionDebug = [
            'student_logged_in' => $session->get('student_logged_in'),
            'student_id' => $session->get('student_id'),
            'admin_logged_in' => $session->get('admin_logged_in'),
            'admin_id' => $session->get('admin_id'),
            'cashier_logged_in' => $session->get('cashier_logged_in'),
            'cashier_id' => $session->get('cashier_id'),
            'gsu_admin_logged_in' => $session->get('gsu_admin_logged_in'),
            'gsu_admin_id' => $session->get('gsu_admin_id'),
        ];
        log_message('debug', "[SessionConflictFilter] Current session state: " . json_encode($sessionDebug));
        
        // IMPORTANT: Return null/void to allow ALL requests to pass through
        // NO session clearing, NO redirects, NO user type checking
        // Each user type's individual auth filters (AdminAuthFilter, StudentAuthFilter, etc.) 
        // will handle their own authentication requirements
        
        return; // Allow all requests to pass through without any session management
    }
    
    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // No post-processing needed
        return;
    }
    
    // ALL METHODS BELOW ARE DISABLED BUT KEPT FOR REFERENCE
    
    /**
     * DISABLED: Check if route is public
     * This method is no longer used since all routes pass through
     */
    private function isPublicRoute($path)
    {
        // This method is disabled - all routes are treated as pass-through
        return true;
    }
    
    /**
     * DISABLED: Get required user type
     * This method is no longer used since no user type requirements are enforced here
     */
    private function getRequiredUserType($path)
    {
        // This method is disabled - no user type requirements enforced
        return null;
    }
    
    /**
     * DISABLED: Get current user type
     * This method is no longer used since no session management occurs
     */
    private function getCurrentUserType($session)
    {
        // This method is disabled - no session management
        return null;
    }
    
    /**
     * DISABLED: Check for valid session
     * This method is no longer used since no session validation occurs
     */
    private function hasValidSession($session, $userType)
    {
        // This method is disabled - no session validation
        return false;
    }
    
    /**
     * DISABLED: Get login URL
     * This method is no longer used since no redirects occur
     */
    private function getLoginUrl($userType)
    {
        // This method is disabled - no redirects
        return base_url();
    }
    
    /**
     * DISABLED: Clear other sessions
     * This method is completely disabled to prevent session conflicts
     */
    private function clearOtherSessions($session, $keepUserType)
    {
        // COMPLETELY DISABLED - This was the source of session conflicts
        // Users can now maintain multiple simultaneous sessions for different user types
        
        log_message('info', "[SessionConflictFilter] Session clearing PERMANENTLY DISABLED - all user sessions preserved");
        
        // NO SESSION CLEARING CODE - this prevents conflicts
        return;
    }
    
    /**
     * DISABLED: Clear user session
     * This method is completely disabled to prevent session conflicts
     */
    private function clearUserSession($session, $userType)
    {
        // COMPLETELY DISABLED - This was causing session conflicts
        // No sessions are ever cleared by this filter
        
        log_message('debug', "[SessionConflictFilter] Session clearing for {$userType} PERMANENTLY DISABLED");
        
        // NO SESSION CLEARING CODE
        return;
    }
}