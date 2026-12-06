<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;
use CodeIgniter\Debug\ExceptionHandler;
use CodeIgniter\Debug\ExceptionHandlerInterface;
use Throwable;

/**
 * Setup how the exception handler works.
 */
class Exceptions extends BaseConfig
{
    /**
     * --------------------------------------------------------------------------
     * LOG EXCEPTIONS?
     * --------------------------------------------------------------------------
     * If true, then exceptions will be logged
     * through Services::Log.
     *
     * Default: true
     */
    public bool $log = true;

    /**
     * --------------------------------------------------------------------------
     * DO NOT LOG STATUS CODES
     * --------------------------------------------------------------------------
     * Any status codes here will NOT be logged if logging is turned on.
     * By default, only 404 (Page Not Found) exceptions are ignored.
     */
    public array $ignoreCodes = [404];

    /**
     * --------------------------------------------------------------------------
     * Error Views Path
     * --------------------------------------------------------------------------
     * This is the path to the directory that contains the 'cli' and 'html'
     * directories that hold the views used to generate errors.
     *
     * Default: APPPATH . 'Views/errors'
     */
    public string $errorViewPath = APPPATH . 'Views/errors';

    /**
     * --------------------------------------------------------------------------
     * SENSITIVE DATA IN TRACE
     * --------------------------------------------------------------------------
     * If true, the backtrace will hide sensitive data like passwords.
     * Array of keys to hide in the backtrace.
     */
    public array $sensitiveDataInTrace = [
        'password',
        'passwd',
        'password_confirmation',
        'pwd',
        'secret',
        'auth',
        'token',
        'api_key',
        'access_token',
        'private_key',
    ];

    /**
     * --------------------------------------------------------------------------
     * LOG DEPRECATIONS
     * --------------------------------------------------------------------------
     * Log deprecation notices from the framework and user code.
     */
    public bool $logDeprecations = true;

    /**
     * --------------------------------------------------------------------------
     * DEPRECATION LOG LEVEL
     * --------------------------------------------------------------------------
     * The log level to use for deprecation notices.
     */
    public string $deprecationLogLevel = 'warning';

    /**
     * --------------------------------------------------------------------------
     * Exception Handler
     * --------------------------------------------------------------------------
     * Select the framework handler, with extra terminal logging in development.
     */
    public function handler(int $statusCode, Throwable $exception): ExceptionHandlerInterface
    {
        $config = clone $this;

        // With zend.exception_ignore_args enabled, PHP omits trace arguments.
        // There is nothing to mask, and CI 4.6's masker assumes 'args' exists.
        if (filter_var(ini_get('zend.exception_ignore_args'), FILTER_VALIDATE_BOOL)) {
            $config->sensitiveDataInTrace = [];
        }

        return ENVIRONMENT === 'development'
            ? new \App\Libraries\EnhancedExceptionHandler($config)
            : new ExceptionHandler($config);
    }
}
