<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class CustomCSRFFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $uri = $request->getUri()->getPath();
        $method = $request->getMethod();
        
        // Log the request for debugging
        log_message('info', '[CUSTOM-CSRF] Checking URI: ' . $uri . ' Method: ' . $method);
        
        // Routes that should bypass CSRF validation
        $bypassRoutes = [
            'student/orders/cancel/',  // Order cancellation endpoints
            'student/orders/csrf-token', // CSRF token endpoint
            'api/',                    // API endpoints
            'admin/authenticate',      // Admin login
            'auth/firebaseAuth'        // Firebase auth
        ];
        
        // Check if current URI should bypass CSRF
        foreach ($bypassRoutes as $route) {
            if (strpos($uri, $route) !== false) {
                log_message('info', '[CUSTOM-CSRF] Bypassing CSRF for route: ' . $uri);
                return; // Skip CSRF validation
            }
        }
        
        // For authenticated student order cancellation, check session instead of CSRF
        if (preg_match('/student\/orders\/cancel\/(\d+)/', $uri) && $method === 'post') {
            $session = session();
            $studentId = $session->get('student_id');
            $isAjax = $request->isAJAX() || $request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest';
            
            log_message('info', '[CUSTOM-CSRF] Order cancellation detected - Student ID: ' . ($studentId ?? 'null') . ', AJAX: ' . ($isAjax ? 'yes' : 'no'));
            
            if ($studentId && $isAjax) {
                log_message('info', '[CUSTOM-CSRF] Allowing authenticated AJAX order cancellation');
                return; // Allow authenticated AJAX requests
            }
        }
        
        // For all other routes, apply standard CSRF validation
        log_message('info', '[CUSTOM-CSRF] Applying standard CSRF validation for: ' . $uri);
        
        $security = \Config\Services::security();
        try {
            $security->verify($request);
            log_message('info', '[CUSTOM-CSRF] CSRF validation passed');
        } catch (\Exception $e) {
            log_message('error', '[CUSTOM-CSRF] CSRF validation failed: ' . $e->getMessage());
            
            // Return JSON error for AJAX requests
            if ($request->isAJAX()) {
                $response = service('response');
                return $response->setStatusCode(403)->setJSON([
                    'success' => false,
                    'message' => 'Invalid security token. Please refresh the page and try again.',
                    'csrf_error' => true
                ]);
            }
            
            // For regular requests, throw the exception
            throw $e;
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Do nothing after the controller
    }
}