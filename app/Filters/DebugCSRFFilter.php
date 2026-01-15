<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class DebugCSRFFilter implements FilterInterface
{
    /**
     * Debug CSRF filter - logs CSRF processing details
     */
    public function before(RequestInterface $request, $arguments = null)
    {
        $uri = $request->getUri()->getPath();
        $method = $request->getMethod();
        
        log_message('critical', '[DEBUG_CSRF] Processing request: ' . $method . ' ' . $uri);
        log_message('critical', '[DEBUG_CSRF] User Agent: ' . $request->getUserAgent());
        log_message('critical', '[DEBUG_CSRF] Is AJAX: ' . ($request->isAJAX() ? 'true' : 'false'));
        
        // Check if this URI should be excluded from CSRF
        $config = config('Filters');
        $excludedRoutes = $config->globals['before']['csrf']['except'] ?? [];
        
        $isExcluded = false;
        foreach ($excludedRoutes as $route) {
            if (strpos($route, '*') !== false) {
                // Handle wildcard routes
                $pattern = str_replace('*', '.*', $route);
                if (preg_match('#^' . $pattern . '$#', $uri)) {
                    $isExcluded = true;
                    break;
                }
            } else {
                // Exact match
                if ($uri === $route || $uri === '/' . $route) {
                    $isExcluded = true;
                    break;
                }
            }
        }
        
        log_message('critical', '[DEBUG_CSRF] URI excluded from CSRF: ' . ($isExcluded ? 'YES' : 'NO'));
        
        if ($isExcluded) {
            log_message('critical', '[DEBUG_CSRF] Skipping CSRF protection for: ' . $uri);
            return;
        }
        
        // Log CSRF token information
        $security = \Config\Services::security();
        $tokenName = $security->getCSRFTokenName();
        $currentHash = $security->getCSRFHash();
        
        log_message('critical', '[DEBUG_CSRF] CSRF Token Name: ' . $tokenName);
        log_message('critical', '[DEBUG_CSRF] Current CSRF Hash: ' . $currentHash);
        
        // Check if token is provided
        $providedToken = $request->getPost($tokenName) ?? $request->getHeader($tokenName);
        log_message('critical', '[DEBUG_CSRF] Provided Token: ' . ($providedToken ? 'PROVIDED' : 'NOT_PROVIDED'));
        
        if ($providedToken) {
            log_message('critical', '[DEBUG_CSRF] Provided Token Value: ' . (is_string($providedToken) ? $providedToken : $providedToken->getValue()));
        }
        
        // Let normal CSRF filter handle the actual validation
        $csrfFilter = new \CodeIgniter\Filters\CSRF();
        return $csrfFilter->before($request, $arguments);
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Nothing to do after
    }
}