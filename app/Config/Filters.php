<?php

// Cache buster: 2025-12-01 17:30 - ULTRA AGGRESSIVE CSRF DISABLE - PRODUCTION EMERGENCY FIX
namespace Config;

use CodeIgniter\Config\Filters as BaseFilters;
use CodeIgniter\Filters\Cors;
// CSRF COMPLETELY REMOVED FROM IMPORTS
// use CodeIgniter\Filters\CSRF;  // ===== COMPLETELY REMOVED =====
use CodeIgniter\Filters\DebugToolbar;
use CodeIgniter\Filters\ForceHTTPS;
use CodeIgniter\Filters\Honeypot;
use CodeIgniter\Filters\InvalidChars;
use CodeIgniter\Filters\PageCache;
use CodeIgniter\Filters\PerformanceMetrics;
use CodeIgniter\Filters\SecureHeaders;
use App\Filters\StudentAuthFilter;

class Filters extends BaseFilters
{
    /**
     * Configures aliases for Filter classes to
     * make reading things nicer and simpler.
     *
     * @var array<string, class-string|list<class-string>>
     *
     * [filter_name => classname]
     * or [filter_name => [classname1, classname2, ...]]
     */
    public array $aliases = [
        // 'csrf'          => CSRF::class,  // ===== COMPLETELY DISABLED FOR PRODUCTION =====
        'debugcsrf'     => \App\Filters\DebugCSRFFilter::class, // Debug CSRF filter
        'nocsrf'        => \App\Filters\NoCSRFFilter::class, // No CSRF protection
        'toolbar'       => DebugToolbar::class,
        'honeypot'      => Honeypot::class,
        'invalidchars'  => InvalidChars::class,
        'secureheaders' => SecureHeaders::class,
        'cors'          => Cors::class,
        'forcehttps'    => ForceHTTPS::class,
        'pagecache'     => PageCache::class,
        'performance'   => PerformanceMetrics::class,
        'studentAuth'   => StudentAuthFilter::class,
        'adminAuth'     => \App\Filters\AdminAuthFilter::class,
        'cashierAuth'   => \App\Filters\CashierAuthFilter::class,
        'gsuAdminAuth'  => \App\Filters\GSUAdminAuthFilter::class,
        'gsuAccessControl' => \App\Filters\GSUAccessControlFilter::class, // Access level control for GSU partial access users
        'imageSecurity' => \App\Filters\ImageMagickSecurityFilter::class, // CVE-2025-54418 protection
        'sessionConflict' => \App\Filters\SessionConflictFilter::class, // Session conflict resolution
        'securityHeaders' => \App\Filters\SecurityHeadersFilter::class, // XSS Protection & Security Headers
        'rateLimiting'  => \App\Filters\RateLimitFilter::class, // Rate limiting protection
    ];

    /**
     * List of special required filters.
     *
     * The filters listed here are special. They are applied before and after
     * other kinds of filters, and always applied even if a route does not exist.
     *
     * Filters set by default provide framework functionality. If removed,
     * those functions will no longer work.
     *
     * @see https://codeigniter.com/user_guide/incoming/filters.html#provided-filters
     *
     * @var array{before: list<string>, after: list<string>}
     */
    public array $required = [
        'before' => [
            // 'forcehttps', // DISABLED for flexible HTTP/HTTPS dynamic deployment
            // 'pagecache',  // Web Page Caching - TEMPORARILY DISABLED FOR DEBUGGING AUTO-LOGOUT
        ],
        'after' => [
            // 'pagecache',   // Web Page Caching - TEMPORARILY DISABLED FOR DEBUGGING AUTO-LOGOUT
            'performance', // Performance Metrics
            'toolbar',     // Debug Toolbar
        ],
    ];

    /**
     * List of filter aliases that are always
     * applied before and after every request.
     *
     * @var array<string, array<string, array<string, string>>>|array<string, list<string>>
     */
    public array $globals = [
        'before' => [
            'cors', // Enable CORS support
            'securityHeaders', // XSS Protection & Security Headers
            'rateLimiting', // Rate limiting for security
            // Session conflict filter DISABLED to prevent student session clearing
            // 'sessionConflict',
            
            // ===== CSRF PROTECTION DISABLED FOR PRODUCTION =====
            // CSRF completely disabled globally for https://cspcpaxs.unaux.com/
            // This resolves all CSRF-related issues across the entire website
            // 'csrf' => ['except' => [...]] // DISABLED GLOBALLY
        ],
        'after' => [
            'toolbar',
        ],
    ];

    /**
     * List of filter aliases that works on a
     * particular HTTP method (GET, POST, etc.).
     *
     * Example:
     * 'post' => ['foo', 'bar']
     *
     * If you use this, you should disable auto-routing because auto-routing
     * permits any HTTP method to access a controller. Accessing the controller
     * with a method you don't expect could bypass the filter.
     *
     * @var array<string, list<string>>
     */
    public array $methods = [];

    /**
     * List of filter aliases that should run on any
     * before or after URI patterns.
     *
     * Example:
     * 'isLoggedIn' => ['before' => ['account/*', 'profiles/*']]
     *
     * @var array<string, array<string, list<string>>>
     */
    public array $filters = [
        'adminAuth' => [
            'before' => [
                'admin/dashboard*',
                'admin/inventory*',
                'admin/orders*',
                'admin/students*',
                'admin/reports*',
                'admin/settings*',
                'admin/api/*',
                'admin/logout'
            ]
        ],
        // studentAuth filter DISABLED - allowing public access to student dashboard
        // 'studentAuth' => ['before' => ['student/*']],
        'cashierAuth' => [
            'before' => [
                'cashier/dashboard*',
                'cashier/orders*',
                'cashier/qr-scanner*',
                'cashier/api/*'
            ]
        ],
        // No CSRF for specific password reset routes
        'nocsrf' => [
            'before' => [
                'verify-password-reset',
                'resend-password-reset-code',
                'set-new-password',
                'forgot-password'
            ]
        ],
        // GSU Access Control (must come after authentication)
        'gsuAccessControl' => [
            'before' => [
                'gsu/dashboard*',
                'gsu/vehicle-pass',
                'gsu/vehicle-pass/',
                'gsu/vehicle-pass/view*',
                'gsu/vehicle-pass/statistics*',
                'gsu/vehicle-pass/export*',
                'gsu/vehicle-pass/update*',
                'gsu/vehicle-pass/request*',
                'gsu/vehicle-pass/cancel*',
                'gsu/vehicle-pass/verify*',
                'gsu/vehicle-pass/send*',
                'gsu/analytics*',
                'gsu/users*',
                'gsu/settings*',
                'gsu/reports*',
                'gsu/logs*',
                'gsu/api/*'
            ]
        ],
        // CVE-2025-54418 Security Filter for Image Processing
        'imageSecurity' => [
            'before' => [
                'upload*',
                '*/upload*', 
                'profile-photo*',
                'product-image*',
                '*/profile-photo*',
                '*/product-image*',
                'admin/*/upload*',
                'student/*/upload*'
            ]
        ]
    ];
}