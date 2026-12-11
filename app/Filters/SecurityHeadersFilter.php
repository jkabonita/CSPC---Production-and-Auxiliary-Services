<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Security Headers Filter - XSS Protection & Security Headers
 * Provides comprehensive security headers without breaking functionality
 */
class SecurityHeadersFilter implements FilterInterface
{
    /**
     * Do whatever processing this filter needs to do.
     */
    public function before(RequestInterface $request, $arguments = null)
    {
        // No processing needed before request
        return null;
    }

    /**
     * Add security headers to response
     */
    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Basic XSS Protection Headers
        $response->setHeader('X-Content-Type-Options', 'nosniff');
        $response->setHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->setHeader('X-XSS-Protection', '1; mode=block');
        
        // Referrer Policy for privacy
        $response->setHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        
        // Permissions Policy (restrict dangerous APIs)
        $response->setHeader('Permissions-Policy', 
            'geolocation=(), microphone=(), camera=(self), payment=(), usb=(), magnetometer=(), gyroscope=()');
        
        // HSTS (only for HTTPS environments)
        if ($request->isSecure() || ENVIRONMENT === 'production') {
            $response->setHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains; preload');
        }
        
        // Cache Control for sensitive pages
        $uri = $request->getUri()->getPath();
        $sensitiveRoutes = ['/admin', '/cashier', '/gsu', '/student/profile', '/student/orders', '/student/vehicle-pass', '/api/', '/document-serve/', '/serve-vehicle-pass-document/', '/serve-sticker-proof/'];
        
        foreach ($sensitiveRoutes as $route) {
            if (strpos($uri, $route) !== false) {
                $response->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, private');
                $response->setHeader('Pragma', 'no-cache');
                $response->setHeader('Expires', '0');
                break;
            }
        }
        
        // Add security identifier
        $response->setHeader('X-Security-Filter', 'ProdAxSys-SecurityHeaders-v1.0');
        
        return $response;
    }
}
