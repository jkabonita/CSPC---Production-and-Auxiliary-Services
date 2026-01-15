<?php

namespace App\Controllers;

use CodeIgniter\Controller;

class QRFileController extends Controller
{
    /**
     * Download QR file by filename
     */
    public function download(string $filename)
    {
        try {
            $qrPath = WRITEPATH . 'uploads/qr_codes/' . $filename;
            
            log_message('info', '[QR-FILE-DOWNLOAD] Attempting to download: ' . $filename);
            log_message('info', '[QR-FILE-DOWNLOAD] Full path: ' . $qrPath);
            
            if (!file_exists($qrPath)) {
                log_message('error', '[QR-FILE-DOWNLOAD] File not found: ' . $qrPath);
                return $this->response->setStatusCode(404)->setJSON(['error' => 'QR file not found']);
            }
            
            $fileContents = file_get_contents($qrPath);
            $fileExtension = pathinfo($filename, PATHINFO_EXTENSION);
            $contentType = ($fileExtension === 'svg') ? 'image/svg+xml' : 'image/png';
            
            log_message('info', '[QR-FILE-DOWNLOAD] Serving ' . $fileExtension . ' file, size: ' . strlen($fileContents) . ' bytes');
            
            return $this->response
                ->setHeader('Content-Type', $contentType)
                ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
                ->setHeader('Content-Length', strlen($fileContents))
                ->setHeader('Cache-Control', 'no-cache, no-store, must-revalidate')
                ->setHeader('Pragma', 'no-cache')
                ->setHeader('Expires', '0')
                ->setBody($fileContents);
                
        } catch (\Exception $e) {
            log_message('error', '[QR-FILE-DOWNLOAD] Exception: ' . $e->getMessage());
            return $this->response->setStatusCode(500)->setJSON(['error' => 'Error serving QR file']);
        }
    }
    
    /**
     * View QR file in browser by filename
     */
    public function view(string $filename)
    {
        try {
            $qrPath = WRITEPATH . 'uploads/qr_codes/' . $filename;
            
            log_message('info', '[QR-FILE-VIEW] Attempting to view: ' . $filename);
            log_message('info', '[QR-FILE-VIEW] Full path: ' . $qrPath);
            
            if (!file_exists($qrPath)) {
                log_message('error', '[QR-FILE-VIEW] File not found: ' . $qrPath);
                return $this->response->setStatusCode(404)->setJSON(['error' => 'QR file not found']);
            }
            
            $fileContents = file_get_contents($qrPath);
            $fileExtension = pathinfo($filename, PATHINFO_EXTENSION);
            $contentType = ($fileExtension === 'svg') ? 'image/svg+xml' : 'image/png';
            
            log_message('info', '[QR-FILE-VIEW] Serving ' . $fileExtension . ' file for viewing, size: ' . strlen($fileContents) . ' bytes');
            
            return $this->response
                ->setHeader('Content-Type', $contentType)
                ->setHeader('Cache-Control', 'public, max-age=3600') // Cache for 1 hour
                ->setHeader('Pragma', 'public')
                ->setBody($fileContents);
                
        } catch (\Exception $e) {
            log_message('error', '[QR-FILE-VIEW] Exception: ' . $e->getMessage());
            return $this->response->setStatusCode(500)->setJSON(['error' => 'Error viewing QR file']);
        }
    }
}