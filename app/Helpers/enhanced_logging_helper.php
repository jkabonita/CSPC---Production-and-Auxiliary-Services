<?php

/**
 * Enhanced Logging Helper Functions
 * 
 * These functions provide enhanced logging capabilities that output to both
 * log files and terminal for better debugging visibility.
 */

if (!function_exists('log_to_terminal')) {
    /**
     * Log a message to terminal (STDERR) with formatting
     *
     * @param string $message The message to log
     * @param string $level Log level (INFO, WARNING, ERROR, DEBUG)
     * @param array $context Additional context data
     * @return void
     */
    function log_to_terminal(string $message, string $level = 'INFO', array $context = []): void
    {
        $colors = [
            'INFO'    => "\033[0;32m", // Green
            'WARNING' => "\033[0;33m", // Yellow
            'ERROR'   => "\033[0;31m", // Red
            'DEBUG'   => "\033[0;36m", // Cyan
            'CRITICAL'=> "\033[1;31m", // Bold Red
        ];
        
        $resetColor = "\033[0m";
        $color = $colors[$level] ?? $colors['INFO'];
        
        $timestamp = date('Y-m-d H:i:s');
        $output = "\n{$color}[{$timestamp}] [{$level}]{$resetColor} {$message}\n";
        
        if (!empty($context)) {
            $output .= "{$color}Context:{$resetColor} " . json_encode($context, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
        }
        
        // Output to terminal
        fwrite(STDERR, $output);
        
        // Also log to file
        $logMessage = "[{$timestamp}] [{$level}] {$message}";
        if (!empty($context)) {
            $logMessage .= " | Context: " . json_encode($context);
        }
        error_log($logMessage . "\n", 3, WRITEPATH . 'logs/terminal_output.log');
    }
}

if (!function_exists('log_query_error')) {
    /**
     * Log database query errors with detailed information
     *
     * @param string $query The SQL query that failed
     * @param string $error The error message
     * @param array $bindings Query bindings if any
     * @return void
     */
    function log_query_error(string $query, string $error, array $bindings = []): void
    {
        $output = "\n" . str_repeat('▓', 80) . "\n";
        $output .= "DATABASE QUERY ERROR\n";
        $output .= str_repeat('▓', 80) . "\n";
        $output .= "Time: " . date('Y-m-d H:i:s') . "\n";
        $output .= "Error: {$error}\n";
        $output .= "Query: {$query}\n";
        
        if (!empty($bindings)) {
            $output .= "Bindings: " . json_encode($bindings, JSON_PRETTY_PRINT) . "\n";
        }
        
        $output .= str_repeat('▓', 80) . "\n\n";
        
        fwrite(STDERR, $output);
        error_log($output, 3, WRITEPATH . 'logs/database_errors.log');
    }
}

if (!function_exists('log_request_error')) {
    /**
     * Log HTTP request errors with full context
     *
     * @param string $message Error message
     * @param string $uri Request URI
     * @param string $method HTTP method
     * @param array $headers Request headers
     * @param mixed $body Request body
     * @return void
     */
    function log_request_error(string $message, string $uri, string $method, array $headers = [], $body = null): void
    {
        $output = "\n" . str_repeat('▒', 80) . "\n";
        $output .= "HTTP REQUEST ERROR\n";
        $output .= str_repeat('▒', 80) . "\n";
        $output .= "Time: " . date('Y-m-d H:i:s') . "\n";
        $output .= "Error: {$message}\n";
        $output .= "Method: {$method}\n";
        $output .= "URI: {$uri}\n";
        
        if (!empty($headers)) {
            $output .= "Headers:\n" . json_encode($headers, JSON_PRETTY_PRINT) . "\n";
        }
        
        if ($body !== null) {
            $output .= "Body:\n" . json_encode($body, JSON_PRETTY_PRINT) . "\n";
        }
        
        $output .= str_repeat('▒', 80) . "\n\n";
        
        fwrite(STDERR, $output);
        error_log($output, 3, WRITEPATH . 'logs/request_errors.log');
    }
}

if (!function_exists('log_validation_error')) {
    /**
     * Log validation errors with detailed field information
     *
     * @param array $errors Validation errors
     * @param array $data Data that was validated
     * @param string $context Context where validation occurred
     * @return void
     */
    function log_validation_error(array $errors, array $data = [], string $context = ''): void
    {
        $output = "\n" . str_repeat('░', 80) . "\n";
        $output .= "VALIDATION ERROR" . ($context ? " - {$context}" : '') . "\n";
        $output .= str_repeat('░', 80) . "\n";
        $output .= "Time: " . date('Y-m-d H:i:s') . "\n";
        $output .= "Errors:\n" . json_encode($errors, JSON_PRETTY_PRINT) . "\n";
        
        if (!empty($data)) {
            // Mask sensitive data
            $maskedData = $data;
            $sensitiveKeys = ['password', 'password_confirmation', 'token', 'api_key', 'secret'];
            foreach ($sensitiveKeys as $key) {
                if (isset($maskedData[$key])) {
                    $maskedData[$key] = '***MASKED***';
                }
            }
            $output .= "Data:\n" . json_encode($maskedData, JSON_PRETTY_PRINT) . "\n";
        }
        
        $output .= str_repeat('░', 80) . "\n\n";
        
        fwrite(STDERR, $output);
        error_log($output, 3, WRITEPATH . 'logs/validation_errors.log');
    }
}

if (!function_exists('log_controller_action')) {
    /**
     * Log controller action entry/exit for debugging flow
     *
     * @param string $controller Controller name
     * @param string $action Action/method name
     * @param string $type 'ENTER' or 'EXIT'
     * @param array $params Parameters passed
     * @return void
     */
    function log_controller_action(string $controller, string $action, string $type = 'ENTER', array $params = []): void
    {
        $symbol = $type === 'ENTER' ? '→' : '←';
        $output = "\n{$symbol} [{$type}] {$controller}::{$action}";
        
        if (!empty($params)) {
            $output .= " | Params: " . json_encode($params);
        }
        
        $output .= " | Time: " . date('Y-m-d H:i:s') . "\n";
        
        fwrite(STDERR, $output);
        error_log($output, 3, WRITEPATH . 'logs/controller_flow.log');
    }
}

if (!function_exists('log_performance')) {
    /**
     * Log performance metrics
     *
     * @param string $operation Operation name
     * @param float $startTime Start time (microtime(true))
     * @param array $metrics Additional metrics
     * @return void
     */
    function log_performance(string $operation, float $startTime, array $metrics = []): void
    {
        $duration = (microtime(true) - $startTime) * 1000; // Convert to milliseconds
        $memoryUsage = memory_get_usage(true) / 1024 / 1024; // Convert to MB
        
        $output = "\n⚡ PERFORMANCE - {$operation}\n";
        $output .= "Duration: " . number_format($duration, 2) . " ms\n";
        $output .= "Memory: " . number_format($memoryUsage, 2) . " MB\n";
        
        if (!empty($metrics)) {
            $output .= "Metrics: " . json_encode($metrics, JSON_PRETTY_PRINT) . "\n";
        }
        
        $output .= "\n";
        
        // Only log slow operations to terminal (> 1000ms)
        if ($duration > 1000) {
            fwrite(STDERR, "\033[0;33m⚠ SLOW OPERATION\033[0m\n" . $output);
        }
        
        error_log($output, 3, WRITEPATH . 'logs/performance.log');
    }
}

if (!function_exists('dump_to_terminal')) {
    /**
     * Dump variable contents to terminal with nice formatting
     *
     * @param mixed $var Variable to dump
     * @param string $label Optional label
     * @return void
     */
    function dump_to_terminal($var, string $label = 'DEBUG DUMP'): void
    {
        $output = "\n" . str_repeat('─', 80) . "\n";
        $output .= "🔍 {$label}\n";
        $output .= str_repeat('─', 80) . "\n";
        $output .= print_r($var, true) . "\n";
        $output .= str_repeat('─', 80) . "\n\n";
        
        fwrite(STDERR, $output);
    }
}
