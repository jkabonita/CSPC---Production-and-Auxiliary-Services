<?php

/*
 |--------------------------------------------------------------------------
 | ERROR DISPLAY
 |--------------------------------------------------------------------------
 | In development, we want to show as many errors as possible to help
 | make sure they don't make it to production. And save us hours of
 | painful debugging.
 |
 | If you set 'display_errors' to '1', CI4's detailed error report will show.
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
ini_set('log_errors', '1');
ini_set('error_log', WRITEPATH . 'logs/php_errors.log');

// Catch all errors including notices and warnings
set_error_handler(function($errno, $errstr, $errfile, $errline) {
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
    
    $type = $errorTypes[$errno] ?? 'UNKNOWN';
    $message = "[PHP {$type}] {$errstr} in {$errfile} on line {$errline}";
    
    // Log to file
    error_log($message, 3, WRITEPATH . 'logs/php_errors.log');
    
    // Also output to terminal (STDERR) - only if available
    if (defined('STDERR') && is_resource(STDERR)) {
        fwrite(STDERR, "\n" . str_repeat('=', 80) . "\n");
        fwrite(STDERR, "[" . date('Y-m-d H:i:s') . "] " . $message . "\n");
        fwrite(STDERR, "Stack trace:\n");
        fwrite(STDERR, print_r(debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS), true) . "\n");
        fwrite(STDERR, str_repeat('=', 80) . "\n\n");
    }
    
    // Don't execute PHP internal error handler
    return true;
});

// Catch fatal errors
register_shutdown_function(function() {
    $error = error_get_last();
    if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        $message = "[FATAL ERROR] {$error['message']} in {$error['file']} on line {$error['line']}";
        error_log($message, 3, WRITEPATH . 'logs/php_errors.log');
        
        // Only write to STDERR if available
        if (defined('STDERR') && is_resource(STDERR)) {
            fwrite(STDERR, "\n" . str_repeat('*', 80) . "\n");
            fwrite(STDERR, "[" . date('Y-m-d H:i:s') . "] " . $message . "\n");
            fwrite(STDERR, str_repeat('*', 80) . "\n\n");
        }
    }
});

/*
 |--------------------------------------------------------------------------
 | DEBUG BACKTRACES
 |--------------------------------------------------------------------------
 | If true, this constant will tell the error screens to display debug
 | backtraces along with the other error information. If you would
 | prefer to not see this, set this value to false.
 */
defined('SHOW_DEBUG_BACKTRACE') || define('SHOW_DEBUG_BACKTRACE', true);

/*
 |--------------------------------------------------------------------------
 | DEBUG MODE
 |--------------------------------------------------------------------------
 | Debug mode is an experimental flag that can allow changes throughout
 | the system. This will control whether Kint is loaded, and a few other
 | items. It can always be used within your own application too.
 */
defined('CI_DEBUG') || define('CI_DEBUG', true);
