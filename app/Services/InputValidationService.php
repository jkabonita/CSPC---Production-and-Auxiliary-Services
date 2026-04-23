<?php

namespace App\Services;

/**
 * Input Validation Service - XSS Protection & Input Sanitization
 * Provides comprehensive input validation and XSS prevention
 */
class InputValidationService
{
    /**
     * Sanitize input to prevent XSS attacks
     */
    public static function sanitizeInput($input, $type = 'string', $allowHTML = false)
    {
        if (is_array($input)) {
            return array_map(function($item) use ($type, $allowHTML) {
                return self::sanitizeInput($item, $type, $allowHTML);
            }, $input);
        }
        
        if (!is_string($input)) {
            return $input;
        }
        
        // Basic sanitization
        $input = trim($input);
        
        switch ($type) {
            case 'email':
                return filter_var($input, FILTER_SANITIZE_EMAIL);
                
            case 'url':
                return filter_var($input, FILTER_SANITIZE_URL);
                
            case 'int':
                return filter_var($input, FILTER_SANITIZE_NUMBER_INT);
                
            case 'float':
                return filter_var($input, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
                
            case 'phone':
                // Keep only numbers, spaces, dashes, parentheses, and plus
                return preg_replace('/[^0-9\s\-\(\)\+]/', '', $input);
                
            case 'filename':
                // Safe filename - alphanumeric, dots, dashes, underscores
                return preg_replace('/[^a-zA-Z0-9\.\-_]/', '', $input);
                
            case 'html':
                if ($allowHTML) {
                    // Allow basic HTML but remove dangerous tags
                    return self::sanitizeHTML($input);
                }
                // Fall through to string sanitization
                
            case 'string':
            default:
                // Remove null bytes and control characters
                $input = str_replace("\0", '', $input);
                
                // HTML encode to prevent XSS
                return htmlspecialchars($input, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }
    }
    
    /**
     * Sanitize HTML content - allow safe tags only
     */
    public static function sanitizeHTML($html)
    {
        // Allowed tags for rich content (notifications, descriptions)
        $allowedTags = '<p><br><strong><b><em><i><u><ol><ul><li><a><span>';
        
        // Strip dangerous tags but keep safe ones
        $cleaned = strip_tags($html, $allowedTags);
        
        // Remove dangerous attributes
        $cleaned = preg_replace('/(<[^>]*)(on\w+)([^>]*>)/i', '$1$3', $cleaned);
        $cleaned = preg_replace('/(<[^>]*)(javascript:)([^>]*>)/i', '$1$3', $cleaned);
        $cleaned = preg_replace('/(<[^>]*)(vbscript:)([^>]*>)/i', '$1$3', $cleaned);
        $cleaned = preg_replace('/(<[^>]*)(data:)([^>]*>)/i', '$1$3', $cleaned);
        
        return $cleaned;
    }
    
    /**
     * Validate CSRF token
     */
    public static function validateCSRF($token = null)
    {
        if ($token === null) {
            $token = service('request')->getPost(csrf_token()) ?: service('request')->getHeaderLine('X-CSRF-TOKEN');
        }
        
        return hash_equals(csrf_hash(), $token);
    }
    
    /**
     * Validate file upload for security
     */
    public static function validateFileUpload($file, $allowedTypes = [], $maxSize = 5242880)
    {
        $errors = [];
        
        if (!$file || !$file->isValid()) {
            $errors[] = 'Invalid file upload';
            return $errors;
        }
        
        // Check file size (default 5MB)
        if ($file->getSize() > $maxSize) {
            $errors[] = 'File size exceeds maximum allowed size';
        }
        
        // Check file type
        if (!empty($allowedTypes)) {
            $fileType = $file->getMimeType();
            if (!in_array($fileType, $allowedTypes)) {
                $errors[] = 'File type not allowed';
            }
        }
        
        // Check for dangerous file extensions
        $dangerousExtensions = ['php', 'phtml', 'php3', 'php4', 'php5', 'exe', 'bat', 'cmd', 'scr', 'js', 'vbs'];
        $extension = strtolower($file->getExtension());
        
        if (in_array($extension, $dangerousExtensions)) {
            $errors[] = 'File extension not allowed for security reasons';
        }
        
        // Validate image files specifically
        if (strpos($file->getMimeType(), 'image/') === 0) {
            $imageInfo = getimagesize($file->getTempName());
            if ($imageInfo === false) {
                $errors[] = 'Invalid image file';
            }
        }
        
        return $errors;
    }
    
    /**
     * Sanitize array data recursively
     */
    public static function sanitizeArray($data, $type = 'string')
    {
        $sanitized = [];
        
        foreach ($data as $key => $value) {
            $cleanKey = self::sanitizeInput($key, 'string');
            
            if (is_array($value)) {
                $sanitized[$cleanKey] = self::sanitizeArray($value, $type);
            } else {
                $sanitized[$cleanKey] = self::sanitizeInput($value, $type);
            }
        }
        
        return $sanitized;
    }
    
    /**
     * Generate secure filename
     */
    public static function generateSecureFilename($originalName, $prefix = '')
    {
        $extension = pathinfo($originalName, PATHINFO_EXTENSION);
        $secureName = $prefix . '_' . time() . '_' . bin2hex(random_bytes(8));
        
        if ($extension) {
            $secureName .= '.' . strtolower($extension);
        }
        
        return $secureName;
    }
    
    /**
     * Check for SQL injection patterns (additional protection)
     */
    public static function detectSQLInjection($input)
    {
        $patterns = [
            '/(\bUNION\b)|(\bSELECT\b)|(\bINSERT\b)|(\bUPDATE\b)|(\bDELETE\b)|(\bDROP\b)|(\bCREATE\b)|(\bALTER\b)/i',
            '/(\bOR\b\s+\b1\b\s*=\s*\b1\b)|(\bAND\b\s+\b1\b\s*=\s*\b1\b)/i',
            '/(\'|\")\s*(OR|AND)\s*\1\s*=\s*\1/i',
            '/;\s*(DROP|DELETE|INSERT|UPDATE|CREATE|ALTER)/i'
        ];
        
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $input)) {
                return true;
            }
        }
        
        return false;
    }
}