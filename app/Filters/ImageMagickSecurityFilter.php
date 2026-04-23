<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Security Filter for CVE-2025-54418 (ImageMagick Command Injection)
 * 
 * This filter ensures only the GD image handler is used system-wide
 * and provides additional protection against the ImageMagick vulnerability.
 */
class ImageMagickSecurityFilter implements FilterInterface
{
    /**
     * Do whatever processing this filter needs to do.
     * By default it should not return anything during
     * normal execution. However, when an abnormal state
     * is found, it should return an instance of
     * CodeIgniter\HTTP\Response. If it does, script
     * execution will end and that Response will be
     * sent back to the client, allowing for error pages,
     * redirects, etc.
     *
     * @param RequestInterface $request
     * @param array|null       $arguments
     *
     * @return mixed
     */
    public function before(RequestInterface $request, $arguments = null)
    {
        // Check if this is an image upload or processing route
        $uri = $request->getUri()->getPath();
        
        $imageRoutes = [
            'upload',
            'profile-photo',
            'product-image',
            'image',
            'photo'
        ];
        
        $isImageRoute = false;
        foreach ($imageRoutes as $route) {
            if (strpos($uri, $route) !== false) {
                $isImageRoute = true;
                break;
            }
        }
        
        // For image-related routes, enforce security checks
        if ($isImageRoute) {
            try {
                // Verify Images configuration
                $imagesConfig = new \Config\Images();
                
                // SECURITY: Ensure ImageMagick is disabled
                if (isset($imagesConfig->handlers['imagick'])) {
                    log_message('critical', 'SECURITY ALERT: ImageMagick handler detected in configuration');
                    throw new \RuntimeException('ImageMagick handler is disabled due to CVE-2025-54418');
                }
                
                // SECURITY: Ensure GD is the default handler
                if ($imagesConfig->defaultHandler !== 'gd') {
                    log_message('critical', 'SECURITY ALERT: Non-GD handler set as default');
                    throw new \RuntimeException('Only GD handler is allowed due to CVE-2025-54418');
                }
                
                // Log security check passed
                log_message('debug', 'CVE-2025-54418 security check passed for route: ' . $uri);
                
            } catch (\Exception $e) {
                log_message('error', 'Image security filter error: ' . $e->getMessage());
                
                // For web requests, return error page
                if (!$request->isAJAX()) {
                    return redirect()->back()->with('error', 'Image processing temporarily unavailable for security reasons.');
                }
                
                // For AJAX requests, return JSON error
                return service('response')
                    ->setStatusCode(500)
                    ->setJSON([
                        'success' => false,
                        'message' => 'Image processing unavailable due to security restrictions.',
                        'error_code' => 'CVE_2025_54418_PROTECTION'
                    ]);
            }
        }
        
        return null;
    }

    /**
     * Allows After filters to inspect and modify the response
     * object as needed. This method does not allow any way
     * to stop execution of other after filters, short of
     * throwing an Exception or Error.
     *
     * @param RequestInterface  $request
     * @param ResponseInterface $response
     * @param array|null        $arguments
     *
     * @return mixed
     */
    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Add security headers for image responses
        $contentType = $response->getHeaderLine('Content-Type');
        
        if (strpos($contentType, 'image/') === 0) {
            $response->setHeader('X-Content-Type-Options', 'nosniff');
            $response->setHeader('X-Frame-Options', 'DENY');
            $response->setHeader('X-Security-CVE-2025-54418', 'protected');
        }
        
        return $response;
    }
}