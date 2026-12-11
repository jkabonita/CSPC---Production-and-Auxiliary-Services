<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;
use CodeIgniter\Debug\Toolbar\Collectors\Database;
use CodeIgniter\Debug\Toolbar\Collectors\Events;
use CodeIgniter\Debug\Toolbar\Collectors\Files;
use CodeIgniter\Debug\Toolbar\Collectors\Logs;
use CodeIgniter\Debug\Toolbar\Collectors\Routes;
use CodeIgniter\Debug\Toolbar\Collectors\Timers;
use CodeIgniter\Debug\Toolbar\Collectors\Views;

/**
 * --------------------------------------------------------------------------
 * Debug Toolbar
 * --------------------------------------------------------------------------
 *
 * The Debug Toolbar provides a way to see information about the performance
 * and state of your application during that page display. By default it will
 * NOT be displayed under production environments, and will only display if
 * `CI_DEBUG` is true, since if it's not, there's not much to display anyway.
 * 
 * Enhanced version that automatically disables on HTTPS tunnels to prevent
 * mixed content security errors.
 */
class Toolbar extends BaseConfig
{
    /**
     * --------------------------------------------------------------------------
     * Toolbar Collectors
     * --------------------------------------------------------------------------
     *
     * List of toolbar collectors that will be called when Debug Toolbar
     * fires up and collects data from.
     * 
     * Automatically disabled on HTTPS tunnel environments to prevent mixed content errors.
     *
     * @var list<class-string>
     */
    public array $collectors = [];
    
    /**
     * Constructor - Auto-disable toolbar on HTTPS tunnels
     */
    public function __construct()
    {
        parent::__construct();
        
        // Check if we're on an HTTPS tunnel environment
        if ($this->isHttpsTunnelEnvironment()) {
            // Disable all collectors to prevent mixed content errors
            $this->collectors = [];
            error_log('[PRODAXSYS] Debug toolbar disabled due to HTTPS tunnel environment');
        } else {
            // Normal collectors for HTTP or local HTTPS
            $this->collectors = [
                Timers::class,
                Database::class,
                Logs::class,
                Views::class,
                // \CodeIgniter\Debug\Toolbar\Collectors\Cache::class,
                Files::class,
                Routes::class,
                Events::class,
            ];
        }
    }
    
    /**
     * Check if we're running on an HTTPS tunnel that might cause mixed content issues
     */
    private function isHttpsTunnelEnvironment(): bool
    {
        // Check if we're on HTTPS
        if (!$this->isHttps()) {
            return false;
        }
        
        // Check for known tunnel domains
        if (isset($_SERVER['HTTP_HOST'])) {
            $host = $_SERVER['HTTP_HOST'];
            $tunnelDomains = [
                '.loclx.io',
                '.ngrok.io', 
                '.localtunnel.me',
                '.herokuapp.com',
                '.pagekite.me',
                '.serveo.net'
            ];
            
            foreach ($tunnelDomains as $domain) {
                if (strpos($host, $domain) !== false) {
                    return true;
                }
            }
        }
        
        // Check for forwarded headers indicating proxy/tunnel
        if (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') {
            return true;
        }
        
        return false;
    }
    
    /**
     * Check if current request is over HTTPS
     */
    private function isHttps(): bool
    {
        // Check X-Forwarded-Proto header (proxy environments)
        if (isset($_SERVER['HTTP_X_FORWARDED_PROTO'])) {
            return strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https';
        }
        
        // Check X-Forwarded-SSL header
        if (isset($_SERVER['HTTP_X_FORWARDED_SSL']) && $_SERVER['HTTP_X_FORWARDED_SSL'] === 'on') {
            return true;
        }
        
        // Check standard HTTPS indicators
        if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' && $_SERVER['HTTPS'] !== false) {
            return true;
        }
        
        // Check port 443
        if (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == '443') {
            return true;
        }
        
        return false;
    }

    /**
     * --------------------------------------------------------------------------
     * Collect Var Data
     * --------------------------------------------------------------------------
     *
     * If set to false var data from the views will not be collected. Useful to
     * avoid high memory usage when there are lots of data passed to the view.
     */
    public bool $collectVarData = true;

    /**
     * --------------------------------------------------------------------------
     * Max History
     * --------------------------------------------------------------------------
     *
     * `$maxHistory` sets a limit on the number of past requests that are stored,
     * helping to conserve file space used to store them. You can set it to
     * 0 (zero) to not have any history stored, or -1 for unlimited history.
     */
    public int $maxHistory = 20;

    /**
     * --------------------------------------------------------------------------
     * Toolbar Views Path
     * --------------------------------------------------------------------------
     *
     * The full path to the the views that are used by the toolbar.
     * This MUST have a trailing slash.
     */
    public string $viewsPath = SYSTEMPATH . 'Debug/Toolbar/Views/';

    /**
     * --------------------------------------------------------------------------
     * Max Queries
     * --------------------------------------------------------------------------
     *
     * If the Database Collector is enabled, it will log every query that the
     * the system generates so they can be displayed on the toolbar's timeline
     * and in the query log. This can lead to memory issues in some instances
     * with hundreds of queries.
     *
     * `$maxQueries` defines the maximum amount of queries that will be stored.
     */
    public int $maxQueries = 100;

    /**
     * --------------------------------------------------------------------------
     * Watched Directories
     * --------------------------------------------------------------------------
     *
     * Contains an array of directories that will be watched for changes and
     * used to determine if the hot-reload feature should reload the page or not.
     * We restrict the values to keep performance as high as possible.
     *
     * NOTE: The ROOTPATH will be prepended to all values.
     *
     * @var list<string>
     */
    public array $watchedDirectories = [
        'app',
    ];

    /**
     * --------------------------------------------------------------------------
     * Watched File Extensions
     * --------------------------------------------------------------------------
     *
     * Contains an array of file extensions that will be watched for changes and
     * used to determine if the hot-reload feature should reload the page or not.
     *
     * @var list<string>
     */
    public array $watchedExtensions = [
        'php', 'css', 'js', 'html', 'svg', 'json', 'env',
    ];

    public array $disableOnHeaders = [
        'X-Requested-With' => 'xmlhttprequest', // AJAX requests
        'HX-Request'       => 'true',           // HTMX requests
        'X-Up-Version'     => null,             // Unpoly partial requests
    ];
}
