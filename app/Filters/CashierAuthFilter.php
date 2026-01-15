<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class CashierAuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        // Get current URI path
        $uri = service('uri')->getPath();
        
        // Public routes that don't require authentication
        $publicRoutes = [
            '/cashier', 
            '/cashier/login', 
            '/cashier/authenticate', 
            '/cashier/ajax-login',  // Add AJAX login endpoint
            '/cashier/logout',
            '/cashier/test-auth'    // Add test endpoint
        ];
        
        // Debug log
        log_message('debug', 'CashierAuthFilter - URI: "' . $uri . '"');
        log_message('debug', 'CashierAuthFilter - URI length: ' . strlen($uri));
        log_message('debug', 'CashierAuthFilter - Public routes: ' . json_encode($publicRoutes));
        
        // If accessing a public route
        if (in_array($uri, $publicRoutes)) {
            // If already logged in and trying to access login page, redirect to dashboard
            $sessionManager = \Config\Services::sessionManager(); // Use singleton service to prevent session conflicts
            if ($sessionManager->isUserLoggedIn('cashier') && ($uri === '/cashier' || $uri === '/cashier/login')) {
                log_message('debug', 'CashierAuthFilter - Logged in user accessing login page, redirecting to dashboard');
                return redirect()->to(base_url('cashier/dashboard'));
            }
            return;
        }
        
        // For all other cashier routes, check authentication with multi-session support
        $sessionManager = \Config\Services::sessionManager(); // Use singleton service to prevent session conflicts
        
        // Check if cashier session exists
        if (!$sessionManager->isUserLoggedIn('cashier')) {
            // CRITICAL FIX: Don't immediately redirect. Check if user has other active sessions
            $activeSessions = $sessionManager->getActiveSessions();
            
            if (!empty($activeSessions)) {
                // User has other active sessions but not cashier - show switch option instead of forcing logout
                log_message('info', 'CashierAuthFilter - User has other active sessions: ' . json_encode(array_keys($activeSessions)) . ' but needs cashier access');
                
                // Set session data to help the login page understand the context
                session()->setFlashdata('auth_context', [
                    'requested_role' => 'cashier',
                    'current_sessions' => array_keys($activeSessions),
                    'message' => 'Please log in as Cashier to access this section. Your other sessions will remain active.'
                ]);
            }
            
            log_message('debug', 'CashierAuthFilter - Unauthenticated cashier accessing protected route, redirecting to login');
            return redirect()->to(base_url('cashier'));
        }
        
        // If cashier session exists, allow access without forcing session switching
        // This prevents session conflicts when users have multiple active sessions
        if ($sessionManager->getActiveSessionType() !== 'cashier') {
            // OPTIONAL: Could switch to cashier session, but not required for access
            // $sessionManager->switchToSession('cashier');
            log_message('info', 'CashierAuthFilter - User has valid cashier session, allowing access without switching active session');
        }
        
        log_message('debug', 'CashierAuthFilter - Authenticated cashier accessing protected route, allowing access');
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Do nothing after the controller
    }
} 