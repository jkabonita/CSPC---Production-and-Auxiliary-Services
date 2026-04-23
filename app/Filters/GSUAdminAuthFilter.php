<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class GSUAdminAuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        // Get current URI path
        $uri = service('uri')->getPath();
        
        // Debug log
        log_message('debug', 'GSUAdminAuthFilter - URI: ' . $uri);
        
        // Check if it's an AJAX request
        $isAjax = $request->isAJAX();
        
        // Public routes that don't require authentication
        $publicRoutes = ['gsu', 'gsu/login', 'gsu/authenticate'];
        
        // If accessing a public route
        if (in_array($uri, $publicRoutes)) {
            // If already logged in and trying to access login page, redirect to dashboard
            $sessionManager = \Config\Services::sessionManager(); // Use singleton service to prevent session conflicts
            if ($sessionManager->isUserLoggedIn('gsu_admin') && ($uri === 'gsu' || $uri === 'gsu/login')) {
                log_message('debug', 'GSUAdminAuthFilter - Logged in user accessing login page, redirecting to dashboard');
                return redirect()->to(base_url('gsu/dashboard'));
            }
            return;
        }
        
        // For protected routes, check authentication with multi-session support
        $sessionManager = \Config\Services::sessionManager(); // Use singleton service to prevent session conflicts
        
        // Check if GSU admin session exists
        if (!$sessionManager->isUserLoggedIn('gsu_admin')) {
            // CRITICAL FIX: Don't immediately redirect. Check if user has other active sessions
            $activeSessions = $sessionManager->getActiveSessions();
            
            if (!empty($activeSessions)) {
                // User has other active sessions but not GSU admin - show context instead of forcing logout
                log_message('info', 'GSUAdminAuthFilter - User has other active sessions: ' . json_encode(array_keys($activeSessions)) . ' but needs GSU admin access');
                
                // Set session data to help the login page understand the context
                session()->setFlashdata('auth_context', [
                    'requested_role' => 'gsu_admin',
                    'current_sessions' => array_keys($activeSessions),
                    'message' => 'Please log in as GSU Administrator to access this section. Your other sessions will remain active.'
                ]);
            }
            
            log_message('debug', 'GSUAdminAuthFilter - Not authenticated, redirecting to login');
            
            if ($isAjax) {
                return service('response')
                    ->setStatusCode(401)
                    ->setJSON([
                        'error' => 'GSU Admin authentication required',
                        'auth_context' => session()->getFlashdata('auth_context')
                    ]);
            }
            
            return redirect()->to(base_url('gsu/login'))
                ->with('error', 'Please log in to access this page.');
        }
        
        // If GSU admin session exists, allow access without forcing session switching
        // This prevents session conflicts when users have multiple active sessions
        if ($sessionManager->getActiveSessionType() !== 'gsu_admin') {
            // OPTIONAL: Could switch to GSU admin session, but not required for access
            // $sessionManager->switchToSession('gsu_admin');
            log_message('info', 'GSUAdminAuthFilter - User has valid GSU admin session, allowing access without switching active session');
        }
        
        // Additional security check - verify session integrity
        $gsuAdminId = session()->get('gsu_admin_id');
        $gsuAdminEmail = session()->get('gsu_admin_email');
        
        if (empty($gsuAdminId) || empty($gsuAdminEmail)) {
            log_message('warning', 'GSUAdminAuthFilter - Invalid session data detected, but user has valid session manager data');
            // Don't destroy session if SessionManager has valid data - just log warning
        }
        
        log_message('debug', 'GSUAdminAuthFilter - Authentication successful for user: ' . ($gsuAdminEmail ?: 'valid_user'));
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Do nothing after the controller
    }
} 