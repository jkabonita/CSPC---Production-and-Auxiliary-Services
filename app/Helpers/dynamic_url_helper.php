<?php
/**
 * Dynamic URL Helper - Backward Compatibility Layer
 * 
 * This file provides backward compatibility for any code that may still
 * call dynamic_* functions. All functions now simply delegate to 
 * standard CodeIgniter 4 URL functions.
 * 
 * You can safely delete this file if no code uses these functions.
 */

if (!function_exists('dynamic_base_url')) {
    /**
     * Alias for base_url() - backward compatibility
     */
    function dynamic_base_url($uri = '', string $protocol = null): string
    {
        return base_url($uri);
    }
}

if (!function_exists('dynamic_site_url')) {
    /**
     * Alias for site_url() - backward compatibility
     */
    function dynamic_site_url($uri = '', string $scheme = null): string
    {
        return site_url($uri);
    }
}

if (!function_exists('dynamic_current_url')) {
    /**
     * Alias for current_url() - backward compatibility
     */
    function dynamic_current_url(bool $returnObject = false, $request = null)
    {
        return current_url($returnObject);
    }
}

if (!function_exists('dynamic_asset_url')) {
    /**
     * Asset URL helper - backward compatibility
     */
    function dynamic_asset_url(string $uri = '', string $protocol = null): string
    {
        return base_url('assets/' . ltrim($uri, '/'));
    }
}

if (!function_exists('detect_protocol')) {
    /**
     * Protocol detection - backward compatibility
     */
    function detect_protocol(): string
    {
        if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
            return 'https';
        }
        if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') {
            return 'https';
        }
        return 'http';
    }
}
