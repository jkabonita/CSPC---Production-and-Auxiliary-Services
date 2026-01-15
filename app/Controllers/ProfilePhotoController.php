<?php

namespace App\Controllers;

class ProfilePhotoController extends BaseController
{
    /**
     * Serve cached profile photo
     * 
     * @param string $filename Photo filename
     * @return \CodeIgniter\HTTP\Response
     */
    public function serve($filename = null)
    {
        if (!$filename) {
            return $this->returnDefaultAvatar();
        }
        
        // Sanitize filename to prevent directory traversal
        $filename = basename($filename);
        
        // Build full path to photo - check both locations for backward compatibility
        $photoPath = WRITEPATH . 'profile_photos/' . $filename;
        
        // Fallback to uploads folder if not found in main location
        if (!file_exists($photoPath)) {
            $photoPath = WRITEPATH . 'uploads/profile_photos/' . $filename;
        }
        
        // Check if file exists - return default avatar instead of 404 for performance
        if (!file_exists($photoPath)) {
            // Return default avatar with aggressive caching to prevent repeated requests
            return $this->returnDefaultAvatar();
        }
        
        // Get mime type
        $mimeType = mime_content_type($photoPath);
        
        // Set appropriate headers with aggressive caching
        $this->response->setHeader('Content-Type', $mimeType);
        $this->response->setHeader('Content-Length', filesize($photoPath));
        $this->response->setHeader('Cache-Control', 'public, max-age=86400'); // Cache for 1 day
        $this->response->setHeader('Expires', gmdate('D, d M Y H:i:s', time() + 86400) . ' GMT');
        
        // Return file content
        return $this->response->setBody(file_get_contents($photoPath));
    }
    
    /**
     * Return a default avatar SVG with caching headers
     * This prevents repeated 404 requests from slowing down the system
     * 
     * @return \CodeIgniter\HTTP\Response
     */
    private function returnDefaultAvatar()
    {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="100" height="100" viewBox="0 0 100 100">' .
               '<rect width="100" height="100" fill="#e2e8f0"/>' .
               '<circle cx="50" cy="35" r="18" fill="#94a3b8"/>' .
               '<path d="M 20 85 Q 20 55, 50 55 T 80 85" fill="#94a3b8"/>' .
               '</svg>';
        
        return $this->response
            ->setStatusCode(200)
            ->setHeader('Content-Type', 'image/svg+xml')
            ->setHeader('Cache-Control', 'public, max-age=3600') // Cache for 1 hour
            ->setHeader('Expires', gmdate('D, d M Y H:i:s', time() + 3600) . ' GMT')
            ->setBody($svg);
    }
}
