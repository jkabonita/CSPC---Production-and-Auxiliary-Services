<?php

namespace App\Controllers;

use CodeIgniter\HTTP\ResponseInterface;

class ProductImage extends BaseController
{
    /**
     * Serve product images from writable/uploads directory
     * 
     * @param string $filename Image filename
     * @return ResponseInterface
     */
    public function serve($filename = null)
    {
        if (!$filename) {
            return $this->response->setStatusCode(404, 'Image not found');
        }
        
        // Sanitize filename to prevent directory traversal
        $filename = basename($filename);
        
        // Check writable uploads directory first
        $imagePath = WRITEPATH . 'uploads/products/' . $filename;
        
        // Check if file exists
        if (!file_exists($imagePath)) {
            // Try thumbnails directory
            $imagePath = WRITEPATH . 'uploads/products/thumbnails/' . $filename;
            
            if (!file_exists($imagePath)) {
                return $this->response->setStatusCode(404, 'Image not found');
            }
        }
        
        // Get file info
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $imagePath);
        finfo_close($finfo);
        
        // Set appropriate headers
        $this->response->setHeader('Content-Type', $mimeType);
        $this->response->setHeader('Cache-Control', 'public, max-age=31536000'); // Cache for 1 year
        $this->response->setHeader('Expires', gmdate('D, d M Y H:i:s', time() + 31536000) . ' GMT');
        
        // Read and output the file
        $this->response->setBody(file_get_contents($imagePath));
        
        return $this->response;
    }
    
    /**
     * Serve product thumbnail
     * 
     * @param string $filename Thumbnail filename
     * @return ResponseInterface
     */
    public function thumbnail($filename = null)
    {
        if (!$filename) {
            return $this->response->setStatusCode(404, 'Thumbnail not found');
        }
        
        // Sanitize filename
        $filename = basename($filename);
        
        // Check thumbnails directory
        $imagePath = WRITEPATH . 'uploads/products/thumbnails/' . $filename;
        
        if (!file_exists($imagePath)) {
            // Fallback to main image if thumbnail doesn't exist
            return $this->serve($filename);
        }
        
        // Get file info
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $imagePath);
        finfo_close($finfo);
        
        // Set appropriate headers
        $this->response->setHeader('Content-Type', $mimeType);
        $this->response->setHeader('Cache-Control', 'public, max-age=31536000');
        $this->response->setHeader('Expires', gmdate('D, d M Y H:i:s', time() + 31536000) . ' GMT');
        
        // Read and output the file
        $this->response->setBody(file_get_contents($imagePath));
        
        return $this->response;
    }
}
