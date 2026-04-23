<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use App\Services\SessionManager;

class GSUAccessControlFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        // Get current URI path
        $uri = service('uri')->getPath();
        
        // Debug log
        log_message('debug', 'GSUAccessControlFilter - URI: ' . $uri);
        
        // Check if it's an AJAX request
        $isAjax = $request->isAJAX();
        
        // Always allow authentication routes (login, logout, authenticate)
        $authRoutes = [
            'gsu', 
            'gsu/login', 
            'gsu/authenticate', 
            'gsu/logout'
        ];
        
        if (in_array($uri, $authRoutes)) {
            log_message('debug', 'GSUAccessControlFilter - Auth route allowed: ' . $uri);
            return;
        }
        
        // Always allow the approved route - this is specifically for partial access users
        // If they're accessing this route, they should be allowed regardless of access level
        if ($uri === 'gsu/vehicle-pass/approved') {
            log_message('debug', 'GSUAccessControlFilter - Approved route always allowed: ' . $uri);
            return;
        }
        
        // Check if user is authenticated with SessionManager
        $sessionManager = \Config\Services::sessionManager();
        
        if (!$sessionManager->isUserLoggedIn('gsu_admin')) {
            log_message('debug', 'GSUAccessControlFilter - Not authenticated');
            return; // Let GSUAdminAuthFilter handle authentication
        }
        
        // Get user session data to check access level
        $gsuAdminData = $sessionManager->getUserSession('gsu_admin');
        $accessLevel = $gsuAdminData['access_level'] ?? 'full';
        
        log_message('debug', 'GSUAccessControlFilter - User access level: ' . $accessLevel . ' for URI: ' . $uri);
        
        // If user has full access, allow everything
        if ($accessLevel === 'full') {
            log_message('debug', 'GSUAccessControlFilter - Full access user, allowing all routes');
            return;
        }
        
        // For partial access users, ONLY allow approved applications page and related API endpoints
        $allowedRoutes = [
            'gsu/vehicle-pass/approved',
            'gsu/api/check-access-level',     // Allow access level check API
            'gsu/api/lookup-vehicle-pass',    // Allow QR scanner vehicle pass lookup API
            'gsu/logout'                      // Always allow logout
        ];
        
        // Also allow view pages for individual applications (partial access users can view approved applications)
        $allowedPatterns = [
            '#^gsu/vehicle-pass/view/\d+$#'  // Allow viewing individual approved applications
        ];
        
        // Check if current route is allowed for partial access
        $isAllowedRoute = in_array($uri, $allowedRoutes);
        
        // Check against patterns if not in direct allowed list
        if (!$isAllowedRoute) {
            foreach ($allowedPatterns as $pattern) {
                if (preg_match($pattern, $uri)) {
                    $isAllowedRoute = true;
                    break;
                }
            }
        }
        
        if (!$isAllowedRoute) {
            log_message('warning', 'GSUAccessControlFilter - Partial access user attempted to access restricted route: ' . $uri);
            
            // For AJAX requests, return JSON error
            if ($isAjax) {
                return service('response')
                    ->setStatusCode(403)
                    ->setJSON([
                        'error' => 'Access denied. Partial access users can only view approved applications.',
                        'access_level' => 'partial',
                        'allowed_routes' => $allowedRoutes,
                        'redirect_url' => base_url('gsu/vehicle-pass/approved')
                    ]);
            }
            
            // For regular requests, redirect to approved applications with error message
            return redirect()->to(base_url('gsu/vehicle-pass/approved'))
                ->with('error', 'Access denied. You can only view approved vehicle pass applications.');
        }
        
        log_message('debug', 'GSUAccessControlFilter - Partial access user accessing allowed route: ' . $uri);
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Do nothing after the controller
    }
}