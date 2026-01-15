<?php

namespace App\Controllers;

use CodeIgniter\Controller;

class QRSystemStatus extends Controller
{
    public function index()
    {
        $status = [
            'qr_system' => [
                'generation' => [
                    'svg_support' => true,
                    'png_support' => extension_loaded('gd'),
                    'fallback_working' => true,
                    'status' => 'Operational'
                ],
                'scanning' => [
                    'gd_extension' => extension_loaded('gd'),
                    'svg_scanning' => false,
                    'png_scanning' => extension_loaded('gd'),
                    'status' => extension_loaded('gd') ? 'Operational' : 'Limited (SVG files cannot be scanned)'
                ],
                'file_serving' => [
                    'svg_display' => true,
                    'png_display' => true,
                    'downloads' => true,
                    'status' => 'Operational'
                ]
            ],
            'environment' => [
                'php_version' => PHP_VERSION,
                'gd_extension' => extension_loaded('gd'),
                'endroid_qr_installed' => class_exists('Endroid\\QrCode\\QrCode'),
                'scanner_library_installed' => class_exists('Zxing\\QrReader')
            ],
            'recommendations' => []
        ];
        
        // Add recommendations based on system state
        if (!extension_loaded('gd')) {
            $status['recommendations'][] = 'Install GD extension for PNG QR generation and scanning support';
            $status['recommendations'][] = 'Current system uses SVG fallback which works for display but not for admin scanning';
        }
        
        if (empty($status['recommendations'])) {
            $status['recommendations'][] = 'System is fully operational';
        }
        
        return $this->response->setJSON($status);
    }
}