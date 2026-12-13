<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class App extends BaseConfig
{
    /**
     * --------------------------------------------------------------------------
     * Base Site URL - CONFIGURED IN .env ONLY
     * --------------------------------------------------------------------------
     * 
     * DO NOT CHANGE THIS VALUE HERE!
     * Configure in .env file: app.baseURL = 'http://your-domain.com/'
     * 
     * Examples:
     *   app.baseURL = 'http://172.25.100.110/'        (root)
     *   app.baseURL = 'http://172.25.100.110/app3/'   (subdirectory)
     */
    public string $baseURL = 'http://localhost/';

    /**
     * Allowed Hostnames - Empty allows any hostname
     * @var list<string>
     */
    public array $allowedHostnames = [];

    /**
     * Index File - Empty for clean URLs with mod_rewrite
     */
    public string $indexPage = '';

    /**
     * URI Protocol
     */
    public string $uriProtocol = 'REQUEST_URI';

    /**
     * Default Locale
     */
    public string $defaultLocale = 'en';

    /**
     * Negotiate Locale
     */
    public bool $negotiateLocale = false;

    /**
     * Supported Locales
     * @var list<string>
     */
    public array $supportedLocales = ['en'];

    /**
     * Application Timezone
     */
    public string $appTimezone = 'Asia/Manila';

    /**
     * Default Character Set
     */
    public string $charset = 'UTF-8';

    /**
     * Force Global Secure Requests
     */
    public bool $forceGlobalSecureRequests = false;

    /**
     * --------------------------------------------------------------------------
     * Session Configuration
     * --------------------------------------------------------------------------
     */
    public string $sessionDriver = 'CodeIgniter\\Session\\Handlers\\FileHandler';
    public string $sessionCookieName = 'prodaxsys_session';
    public int $sessionExpiration = 7200;
    public string $sessionSavePath = WRITEPATH . 'session';
    public bool $sessionMatchIP = false;
    public int $sessionTimeToUpdate = 0;
    public bool $sessionRegenerateDestroy = true;

    /**
     * --------------------------------------------------------------------------
     * Cookie Configuration
     * --------------------------------------------------------------------------
     */
    public string $cookiePrefix = 'prodaxsys_';
    public string $cookieDomain = '';
    public string $cookiePath = '/';
    public bool $cookieSecure = ENVIRONMENT === 'production';
    public bool $cookieHTTPOnly = true;
    public string $cookieSameSite = 'Lax';

    /**
     * --------------------------------------------------------------------------
     * Reverse Proxy IPs
     * --------------------------------------------------------------------------
     * @var array<string, string>
     */
    public array $proxyIPs = [
        '0.0.0.0/0' => 'X-Forwarded-For',
    ];

    /**
     * --------------------------------------------------------------------------
     * CSRF Configuration - Disabled
     * --------------------------------------------------------------------------
     */
    public string $CSRFTokenName = '';
    public string $CSRFHeaderName = '';
    public string $CSRFCookieName = '';
    public int $CSRFExpire = 0;
    public bool $CSRFRegenerate = false;
    public bool $CSRFRedirect = false;
    public string $CSRFSameSite = 'Lax';

    /**
     * --------------------------------------------------------------------------
     * Content Security Policy
     * --------------------------------------------------------------------------
     */
    public bool $CSPEnabled = false;

    public string $permittedURIChars = 'a-z 0-9~%.:_\-';
}
