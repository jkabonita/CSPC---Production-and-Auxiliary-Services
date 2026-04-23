<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class Security extends BaseConfig
{
    /**
     * --------------------------------------------------------------------------
     * CSRF Protection Method
     * --------------------------------------------------------------------------
     *
     * Protection Method for Cross Site Request Forgery protection.
     * === COMPLETELY DISABLED FOR PRODUCTION EMERGENCY FIX ===
     * CSRF PROTECTION FULLY DISABLED TO RESOLVE ALL CSRF ISSUES
     *
     * @var string 'cookie' or 'session' or ''
     */
    public string $csrfProtection = ''; // === COMPLETELY DISABLED ===

    /**
     * --------------------------------------------------------------------------
     * CSRF Token Randomization
     * --------------------------------------------------------------------------
     *
     * === CSRF COMPLETELY DISABLED === 
     * Randomize the CSRF Token for added security.
     */
    public bool $tokenRandomize = false; // === DISABLED ===

    /**
     * --------------------------------------------------------------------------
     * CSRF Token Name
     * --------------------------------------------------------------------------
     *
     * === CSRF COMPLETELY DISABLED === 
     * Token name for Cross Site Request Forgery protection.
     * Set to dummy value to prevent type errors when helper functions are called
     */
    public string $tokenName = 'csrf_token_name'; // Dummy value for disabled CSRF

    /**
     * --------------------------------------------------------------------------
     * CSRF Header Name
     * --------------------------------------------------------------------------
     *
     * === CSRF COMPLETELY DISABLED === 
     * Header name for Cross Site Request Forgery protection.
     * Set to dummy value to prevent type errors when helper functions are called
     */
    public string $headerName = 'X-CSRF-TOKEN'; // Dummy value for disabled CSRF

    /**
     * --------------------------------------------------------------------------
     * CSRF Cookie Name
     * --------------------------------------------------------------------------
     *
     * === CSRF COMPLETELY DISABLED === 
     * Cookie name for Cross Site Request Forgery protection.
     * Set to dummy value to prevent type errors when helper functions are called
     */
    public string $cookieName = 'csrf_cookie_name'; // Dummy value for disabled CSRF

    /**
     * --------------------------------------------------------------------------
     * CSRF Expires
     * --------------------------------------------------------------------------
     *
     * === CSRF COMPLETELY DISABLED === 
     * Expiration time for Cross Site Request Forgery protection cookie.
     *
     * Defaults to two hours (in seconds).
     */
    public int $expires = 0; // === DISABLED ===

    /**
     * --------------------------------------------------------------------------
     * CSRF Regenerate
     * --------------------------------------------------------------------------
     *
     * === CSRF COMPLETELY DISABLED === 
     * Regenerate CSRF Token on every submission.
     */
    public bool $regenerate = false; // === DISABLED ===

    /**
     * --------------------------------------------------------------------------
     * CSRF Redirect
     * --------------------------------------------------------------------------
     *
     * === CSRF COMPLETELY DISABLED === 
     * Redirect to previous page with error on failure.
     *
     * @see https://codeigniter4.github.io/userguide/libraries/security.html#redirection-on-failure
     */
    public bool $redirect = false; // === DISABLED ===
}
