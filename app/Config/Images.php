<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;
use CodeIgniter\Images\Handlers\GDHandler;
// Temporarily disable ImageMagick handler due to CVE-2025-54418
// use CodeIgniter\Images\Handlers\ImageMagickHandler;

class Images extends BaseConfig
{
    /**
     * Default handler used if no other handler is specified.
     * SECURITY: Using GD only due to CVE-2025-54418 ImageMagick vulnerability
     */
    public string $defaultHandler = 'gd';

    /**
     * The path to the image library.
     * Required for ImageMagick, GraphicsMagick, or NetPBM.
     * DISABLED: ImageMagick disabled due to security vulnerability
     */
    public string $libraryPath = '';

    /**
     * The available handler classes.
     * SECURITY: ImageMagick handler removed due to CVE-2025-54418
     * 
     * @var array<string, string>
     */
    public array $handlers = [
        'gd' => GDHandler::class,
        // 'imagick' => ImageMagickHandler::class, // DISABLED: CVE-2025-54418
    ];
    
    /**
     * Security settings for image processing
     */
    public array $security = [
        'enforceGDOnly' => true,
        'maxFileSize' => 2048, // KB
        'allowedMimeTypes' => [
            'image/jpeg',
            'image/png', 
            'image/gif',
            'image/webp'
        ],
        'secureFilenames' => true,
        'sanitizeInput' => true
    ];
}
