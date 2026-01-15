<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Rate Limiting Filter - Prevents abuse and brute force attacks
 * Protects authentication endpoints and API calls
 */
class RateLimitFilter implements FilterInterface
{
    /**
     * Apply rate limiting before request processing
     */
    public function before(RequestInterface $request, $arguments = null)
    {
        $cache = \Config\Services::cache();
        $clientIP = $request->getIPAddress();
        $uri = $request->getUri()->getPath();
        
        // Different limits for different types of requests
        $limits = $this->getLimitsForRoute($uri);
        
        if ($limits) {
            $key = 'rate_limit_' . md5($clientIP . $uri);
            $attempts = $cache->get($key) ?? 0;
            
            if ($attempts >= $limits['max_attempts']) {
                log_message('warning', "Rate limit exceeded for IP: {$clientIP} on route: {$uri}");
                
                // Return appropriate response based on request type
                if ($request->isAJAX() || strpos($uri, '/api/') !== false) {
                    return service('response')
                        ->setStatusCode(429)
                        ->setJSON([
                            'success' => false,
                            'error' => 'Rate limit exceeded. Please try again later.',
                            'retry_after' => $limits['window'],
                            'max_attempts' => $limits['max_attempts']
                        ]);
                } else {
                    return redirect()->back()
                        ->with('error', 'Too many requests. Please wait before trying again.')
                        ->withInput();
                }
            }
            
            // Increment attempt count
            $cache->save($key, $attempts + 1, $limits['window']);
        }
        
        return null;
    }

    /**
     * Add rate limit headers to response
     */
    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        $cache = \Config\Services::cache();
        $clientIP = $request->getIPAddress();
        $uri = $request->getUri()->getPath();
        
        $limits = $this->getLimitsForRoute($uri);
        
        if ($limits) {
            $key = 'rate_limit_' . md5($clientIP . $uri);
            $attempts = $cache->get($key) ?? 0;
            $remaining = max(0, $limits['max_attempts'] - $attempts);
            
            $response->setHeader('X-RateLimit-Limit', (string)$limits['max_attempts']);
            $response->setHeader('X-RateLimit-Remaining', (string)$remaining);
            $response->setHeader('X-RateLimit-Reset', (string)(time() + $limits['window']));
        }
        
        return $response;
    }
    
    /**
     * Get rate limits based on route
     */
    private function getLimitsForRoute($uri)
    {
        // Authentication routes - stricter limits
        if (preg_match('#/(login|register|forgot-password|reset-password)#', $uri)) {
            return [
                'max_attempts' => 10,  // 10 attempts
                'window' => 300       // 5 minutes
            ];
        }
        
        // API routes - moderate limits
        if (strpos($uri, '/api/') !== false) {
            return [
                'max_attempts' => 100, // 100 requests
                'window' => 60        // 1 minute
            ];
        }
        
        // File upload routes - moderate limits
        if (preg_match('#/(upload|photo|image)#', $uri)) {
            return [
                'max_attempts' => 30,  // 30 uploads
                'window' => 300       // 5 minutes
            ];
        }
        
        // Password reset/sensitive actions - very strict
        if (preg_match('#/(password|verify|confirm)#', $uri) && $_SERVER['REQUEST_METHOD'] === 'POST') {
            return [
                'max_attempts' => 5,   // 5 attempts
                'window' => 900       // 15 minutes
            ];
        }
        
        // General POST requests - reasonable limits
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            return [
                'max_attempts' => 50,  // 50 POST requests
                'window' => 300       // 5 minutes
            ];
        }
        
        // No rate limiting for regular GET requests
        return null;
    }
}