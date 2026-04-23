<?php

/**
 * Logging Helper Functions
 * 
 * Provides convenient functions for logging throughout the application
 * All logs are automatically written to writable/logs/ directory
 */

if (!function_exists('log_message')) {
    // CodeIgniter already provides this, but we document it here
}

if (!function_exists('log_error')) {
    /**
     * Log an error with context
     * 
     * @param string $message Error message
     * @param array $context Additional context (user_id, action, data, etc.)
     * @return void
     */
    function log_error(string $message, array $context = []): void
    {
        $contextString = !empty($context) ? json_encode($context, JSON_PRETTY_PRINT) : '';
        
        log_message('error', $message . ($contextString ? "\nContext: " . $contextString : ''));
    }
}

if (!function_exists('log_debug')) {
    /**
     * Log debug information with context
     * 
     * @param string $message Debug message
     * @param mixed $data Data to log (arrays will be JSON encoded)
     * @return void
     */
    function log_debug(string $message, $data = null): void
    {
        $dataString = '';
        if ($data !== null) {
            $dataString = is_array($data) || is_object($data) 
                ? json_encode($data, JSON_PRETTY_PRINT) 
                : (string)$data;
        }
        
        log_message('debug', $message . ($dataString ? "\nData: " . $dataString : ''));
    }
}

if (!function_exists('log_info')) {
    /**
     * Log informational message
     * 
     * @param string $message Info message
     * @param array $context Additional context
     * @return void
     */
    function log_info(string $message, array $context = []): void
    {
        $contextString = !empty($context) ? json_encode($context, JSON_PRETTY_PRINT) : '';
        
        log_message('info', $message . ($contextString ? "\nContext: " . $contextString : ''));
    }
}

if (!function_exists('log_warning')) {
    /**
     * Log a warning
     * 
     * @param string $message Warning message
     * @param array $context Additional context
     * @return void
     */
    function log_warning(string $message, array $context = []): void
    {
        $contextString = !empty($context) ? json_encode($context, JSON_PRETTY_PRINT) : '';
        
        log_message('warning', $message . ($contextString ? "\nContext: " . $contextString : ''));
    }
}

if (!function_exists('log_critical')) {
    /**
     * Log a critical error
     * 
     * @param string $message Critical message
     * @param array $context Additional context
     * @return void
     */
    function log_critical(string $message, array $context = []): void
    {
        $contextString = !empty($context) ? json_encode($context, JSON_PRETTY_PRINT) : '';
        
        log_message('critical', $message . ($contextString ? "\nContext: " . $contextString : ''));
    }
}

if (!function_exists('log_database_error')) {
    /**
     * Log database errors with query information
     * 
     * @param string $message Error message
     * @param string $query SQL query that failed
     * @param array $bindings Query bindings
     * @return void
     */
    function log_database_error(string $message, string $query = '', array $bindings = []): void
    {
        $context = [
            'query' => $query,
            'bindings' => $bindings,
            'timestamp' => date('Y-m-d H:i:s')
        ];
        
        log_error('[DATABASE ERROR] ' . $message, $context);
    }
}

if (!function_exists('log_api_request')) {
    /**
     * Log API requests for debugging
     * 
     * @param string $endpoint API endpoint
     * @param string $method HTTP method
     * @param array $params Request parameters
     * @param mixed $response API response
     * @return void
     */
    function log_api_request(string $endpoint, string $method, array $params = [], $response = null): void
    {
        $context = [
            'endpoint' => $endpoint,
            'method' => $method,
            'params' => $params,
            'response' => $response,
            'timestamp' => date('Y-m-d H:i:s'),
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'
        ];
        
        log_info('[API REQUEST] ' . $method . ' ' . $endpoint, $context);
    }
}

if (!function_exists('log_user_activity')) {
    /**
     * Log user activity for audit trail
     * 
     * @param string $action Action performed
     * @param int|null $userId User ID
     * @param array $data Additional data
     * @return void
     */
    function log_user_activity(string $action, ?int $userId = null, array $data = []): void
    {
        $context = [
            'user_id' => $userId,
            'action' => $action,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'Unknown',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
            'timestamp' => date('Y-m-d H:i:s'),
            'data' => $data
        ];
        
        log_info('[USER ACTIVITY] ' . $action, $context);
    }
}

if (!function_exists('log_exception')) {
    /**
     * Log exception with full stack trace
     * 
     * @param Throwable $exception Exception to log
     * @param array $additionalContext Additional context
     * @return void
     */
    function log_exception(Throwable $exception, array $additionalContext = []): void
    {
        $context = [
            'exception_class' => get_class($exception),
            'message' => $exception->getMessage(),
            'code' => $exception->getCode(),
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
            'trace' => $exception->getTraceAsString(),
            'timestamp' => date('Y-m-d H:i:s'),
            'url' => $_SERVER['REQUEST_URI'] ?? 'CLI',
            'method' => $_SERVER['REQUEST_METHOD'] ?? 'CLI'
        ];
        
        if (!empty($additionalContext)) {
            $context = array_merge($context, $additionalContext);
        }
        
        log_critical('[EXCEPTION] ' . get_class($exception) . ': ' . $exception->getMessage(), $context);
    }
}

if (!function_exists('log_performance')) {
    /**
     * Log performance metrics
     * 
     * @param string $operation Operation name
     * @param float $duration Duration in seconds
     * @param array $metadata Additional metadata
     * @return void
     */
    function log_performance(string $operation, float $duration, array $metadata = []): void
    {
        $context = [
            'operation' => $operation,
            'duration_seconds' => $duration,
            'duration_ms' => round($duration * 1000, 2),
            'memory_usage' => memory_get_usage(true),
            'memory_peak' => memory_get_peak_usage(true),
            'timestamp' => date('Y-m-d H:i:s'),
            'metadata' => $metadata
        ];
        
        $level = $duration > 5 ? 'warning' : 'info';
        log_message($level, '[PERFORMANCE] ' . $operation . ' took ' . round($duration * 1000, 2) . 'ms', $context);
    }
}

if (!function_exists('log_query')) {
    /**
     * Log SQL queries for debugging
     * 
     * @param string $query SQL query
     * @param array $bindings Query bindings
     * @param float|null $duration Query duration in seconds
     * @return void
     */
    function log_query(string $query, array $bindings = [], ?float $duration = null): void
    {
        $context = [
            'query' => $query,
            'bindings' => $bindings,
            'duration_ms' => $duration ? round($duration * 1000, 2) : null,
            'timestamp' => date('Y-m-d H:i:s')
        ];
        
        log_debug('[SQL QUERY] ' . $query, $context);
    }
}

if (!function_exists('start_timer')) {
    /**
     * Start a performance timer
     * 
     * @param string $name Timer name
     * @return float Start time
     */
    function start_timer(string $name): float
    {
        $GLOBALS['_timers'][$name] = microtime(true);
        return $GLOBALS['_timers'][$name];
    }
}

if (!function_exists('end_timer')) {
    /**
     * End a performance timer and optionally log it
     * 
     * @param string $name Timer name
     * @param bool $log Whether to log the result
     * @param array $metadata Additional metadata
     * @return float|null Duration in seconds, or null if timer not found
     */
    function end_timer(string $name, bool $log = true, array $metadata = []): ?float
    {
        if (!isset($GLOBALS['_timers'][$name])) {
            return null;
        }
        
        $duration = microtime(true) - $GLOBALS['_timers'][$name];
        unset($GLOBALS['_timers'][$name]);
        
        if ($log) {
            log_performance($name, $duration, $metadata);
        }
        
        return $duration;
    }
}
