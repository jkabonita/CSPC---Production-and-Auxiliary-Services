<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AdminAuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        // Get current URI path
        $uri = service('uri')->getPath();
        
        // Debug log
        log_message('debug', 'AdminAuthFilter - URI: ' . $uri);
        log_message('debug', 'AdminAuthFilter - Is AJAX: ' . ($request->isAJAX() ? 'yes' : 'no'));
        
        // Check if it's an AJAX request
        $isAjax = $request->isAJAX();
        
        // Public routes that don't require authentication
        $publicRoutes = ['admin', 'admin/login', 'admin/authenticate'];
        
        // If accessing a public route
        if (in_array($uri, $publicRoutes)) {
            // If already logged in and trying to access login page
            $sessionManager = \Config\Services::sessionManager(); // Use singleton service to prevent session conflicts
            if ($sessionManager->isUserLoggedIn('admin') && ($uri === 'admin' || $uri === 'admin/login')) {
                log_message('debug', 'AdminAuthFilter - Logged in user accessing login page');
                if ($isAjax) {
                    return $this->response->setJSON([
                        'success' => false,
                        'error' => 'Already logged in'
                    ]);
                }
                return redirect()->to(base_url('admin/dashboard'));
            }
            return;
        }
        
        // For all other admin routes, check authentication with multi-session support
        $sessionManager = \Config\Services::sessionManager(); // Use singleton service to prevent session conflicts
        
        // Check if admin session exists
        if (!$sessionManager->isUserLoggedIn('admin')) {
            // CRITICAL FIX: Don't immediately redirect. Check if user has other active sessions
            $activeSessions = $sessionManager->getActiveSessions();
            
            if (!empty($activeSessions)) {
                // User has other active sessions but not admin - show context instead of forcing logout
                log_message('info', 'AdminAuthFilter - User has other active sessions: ' . json_encode(array_keys($activeSessions)) . ' but needs admin access');
                
                // Set session data to help the login page understand the context
                session()->setFlashdata('auth_context', [
                    'requested_role' => 'admin',
                    'current_sessions' => array_keys($activeSessions),
                    'message' => 'Please log in as Administrator to access this section. Your other sessions will remain active.'
                ]);
            }
            
            log_message('debug', 'AdminAuthFilter - Unauthenticated admin accessing protected route');
            if ($isAjax) {
                return service('response')->setJSON([
                    'success' => false,
                    'error' => 'Admin authentication required',
                    'auth_context' => session()->getFlashdata('auth_context')
                ])->setStatusCode(401);
            }
            return redirect()->to(base_url('admin'));
        }
        
        // If admin session exists, allow access without forcing session switching
        // This prevents session conflicts when users have multiple active sessions
        if ($sessionManager->getActiveSessionType() !== 'admin') {
            // OPTIONAL: Could switch to admin session, but not required for access
            // $sessionManager->switchToSession('admin');
            log_message('info', 'AdminAuthFilter - User has valid admin session, allowing access without switching active session');
        }
        
        log_message('debug', 'AdminAuthFilter - Authenticated admin accessing protected route, allowing access');
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Do nothing after the controller
    }
} 