<?php

namespace Config;

use CodeIgniter\Events\Events;
use CodeIgniter\Exceptions\FrameworkException;
use CodeIgniter\HotReloader\HotReloader;

/*
 * --------------------------------------------------------------------
 * Application Events
 * --------------------------------------------------------------------
 * Events allow you to tap into the execution of the program without
 * modifying or extending core files. This file provides a central
 * location to define your events, though they can always be added
 * at run-time, also, if needed.
 *
 * You create code that can execute by subscribing to events with
 * the 'on()' method. This accepts any form of callable, including
 * Closures, that will be executed when the event is triggered.
 *
 * Example:
 *      Events::on('create', [$myInstance, 'myMethod']);
 */

// Load logging helper automatically
helper('logging');

Events::on('pre_system', static function (): void {
    if (ENVIRONMENT !== 'testing') {
        if (ini_get('zlib.output_compression')) {
            throw FrameworkException::forEnabledZlibOutputCompression();
        }

        while (ob_get_level() > 0) {
            ob_end_flush();
        }

        ob_start(static fn ($buffer) => $buffer);
    }

    /*
     * --------------------------------------------------------------------
     * Debug Toolbar Listeners.
     * --------------------------------------------------------------------
     * If you delete, they will no longer be collected.
     */
    if (CI_DEBUG && ! is_cli()) {
        Events::on('DBQuery', 'CodeIgniter\Debug\Toolbar\Collectors\Database::collect');
        service('toolbar')->respond();
        // Hot Reload route - for framework use on the hot reloader.
        if (ENVIRONMENT === 'development') {
            service('routes')->get('__hot-reload', static function (): void {
                (new HotReloader())->run();
            });
        }
    }
});

/*
 * --------------------------------------------------------------------
 * Custom Error Logging Events
 * --------------------------------------------------------------------
 * Automatically log database queries, errors, and performance metrics
 */

// Log all database queries in development
if (ENVIRONMENT === 'development') {
    Events::on('DBQuery', static function ($query) {
        $duration = $query->getDuration();
        $sql = $query->getQuery();
        
        // Log slow queries as warnings
        if ($duration > 1) {
            log_warning('[SLOW QUERY] Query took ' . round($duration, 4) . 's', [
                'query' => $sql,
                'duration' => $duration,
                'timestamp' => date('Y-m-d H:i:s')
            ]);
        } else {
            log_debug('[DB QUERY] ' . $sql, [
                'duration' => $duration
            ]);
        }
    });
}

// Log HTTP requests and responses
Events::on('post_controller_constructor', static function () {
    $request = service('request');
    
    log_info('[HTTP REQUEST] ' . $request->getMethod() . ' ' . $request->getUri(), [
        'method' => $request->getMethod(),
        'uri' => (string) $request->getUri(),
        'ip' => $request->getIPAddress(),
        'user_agent' => $request->getUserAgent()->getAgentString(),
        'timestamp' => date('Y-m-d H:i:s')
    ]);
});

// Log exceptions globally
Events::on('pre_system', static function () {
    set_exception_handler(static function ($exception) {
        log_exception($exception);
        
        // Delegate directly: rethrowing inside PHP's exception handler is fatal.
        service('exceptions')->exceptionHandler($exception);
    });
    
    // Log PHP errors
    set_error_handler(static function ($severity, $message, $file, $line) {
        if (!(error_reporting() & $severity)) {
            return false;
        }
        
        $errorTypes = [
            E_ERROR => 'ERROR',
            E_WARNING => 'WARNING',
            E_PARSE => 'PARSE',
            E_NOTICE => 'NOTICE',
            E_CORE_ERROR => 'CORE_ERROR',
            E_CORE_WARNING => 'CORE_WARNING',
            E_COMPILE_ERROR => 'COMPILE_ERROR',
            E_COMPILE_WARNING => 'COMPILE_WARNING',
            E_USER_ERROR => 'USER_ERROR',
            E_USER_WARNING => 'USER_WARNING',
            E_USER_NOTICE => 'USER_NOTICE',
            E_STRICT => 'STRICT',
            E_RECOVERABLE_ERROR => 'RECOVERABLE_ERROR',
            E_DEPRECATED => 'DEPRECATED',
            E_USER_DEPRECATED => 'USER_DEPRECATED',
        ];
        
        $errorType = $errorTypes[$severity] ?? 'UNKNOWN';
        
        log_error('[PHP ' . $errorType . '] ' . $message, [
            'file' => $file,
            'line' => $line,
            'severity' => $severity,
            'timestamp' => date('Y-m-d H:i:s')
        ]);
        
        return false; // Let PHP's default handler run
    });
});
