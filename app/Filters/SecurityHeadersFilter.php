<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/** Apply the portal's browser policies to responses, including redirects. */
class SecurityHeadersFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        $response->setHeader('X-Content-Type-Options', 'nosniff');
        $response->setHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->setHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->setHeader('Permissions-Policy',
            'geolocation=(), microphone=(), camera=(self), payment=(), usb=(), magnetometer=(), gyroscope=()');

        // Preserve same-site PDF frames and the external resources used by Google sign-in.
        if (! $response->hasHeader('Content-Security-Policy')) {
            $response->setHeader('Content-Security-Policy',
                "base-uri 'self'; form-action 'self'; frame-ancestors 'self'; object-src 'none'");
        }

        // Remove legacy server fingerprints where the PHP runtime permits it.
        $response->removeHeader('X-Powered-By');
        if (function_exists('header_remove') && ! headers_sent()) {
            header_remove('X-Powered-By');
        }

        if ($request->isSecure() || ENVIRONMENT === 'production') {
            $response->setHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains; preload');
        }

        // Static assets bypass PHP. Only public catalog images keep their controller's cache policy.
        $catalogImage = $response->getStatusCode() === 200
            && str_starts_with($response->getHeaderLine('Content-Type'), 'image/')
            && preg_match('~^(?:product-image|product-thumbnail)/[^/]+$~', trim($request->getUri()->getPath(), '/'));
        if (! $catalogImage) {
            // CodeIgniter appends to array-valued cache headers unless they are removed first.
            $response->removeHeader('Cache-Control');
            $response->setHeader('Cache-Control', 'private, no-store, no-cache, must-revalidate');
            $response->setHeader('Pragma', 'no-cache');
            $response->setHeader('Expires', '0');
        }

        return $response;
    }
}
