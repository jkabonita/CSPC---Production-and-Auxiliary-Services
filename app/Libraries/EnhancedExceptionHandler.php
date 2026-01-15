<?php

namespace App\Libraries;

use CodeIgniter\Debug\ExceptionHandler;
use Throwable;

/**
 * Enhanced Exception Handler for Better Terminal Logging
 * 
 * This handler extends CodeIgniter's default exception handler to provide:
 * - Detailed terminal output for all exceptions
 * - Enhanced logging of hidden errors
 * - Stack trace logging for debugging
 * - Separation of concerns (terminal vs log file)
 */
class EnhancedExceptionHandler extends ExceptionHandler
{
    /**
     * Handles uncaught exceptions with enhanced logging
     *
     * @param Throwable $exception
     * @return void
     */
    public function handle(
        Throwable $exception,
        string $type = 'Exception',
        string $level = 'error'
    ): void {
        // Log detailed exception information to terminal
        $this->logToTerminal($exception);
        
        // Log to file with full details
        $this->logToFile($exception);
        
        // Call parent handler for default behavior
        parent::handle($exception, $type, $level);
    }
    
    /**
     * Log exception details to terminal (STDERR)
     *
     * @param Throwable $exception
     * @return void
     */
    protected function logToTerminal(Throwable $exception): void
    {
        $output = "\n" . str_repeat('█', 80) . "\n";
        $output .= "╔═══════════════════════════════════════════════════════════════════════════════╗\n";
        $output .= "║ EXCEPTION CAUGHT: " . get_class($exception) . " " . str_repeat(' ', max(0, 54 - strlen(get_class($exception)))) . "║\n";
        $output .= "╠═══════════════════════════════════════════════════════════════════════════════╣\n";
        $output .= "║ Time:     " . date('Y-m-d H:i:s') . str_repeat(' ', 64) . "║\n";
        $output .= "║ Message:  " . substr($exception->getMessage(), 0, 65) . str_repeat(' ', max(0, 65 - strlen(substr($exception->getMessage(), 0, 65)))) . "║\n";
        
        if (strlen($exception->getMessage()) > 65) {
            $remaining = substr($exception->getMessage(), 65);
            $chunks = str_split($remaining, 65);
            foreach ($chunks as $chunk) {
                $output .= "║           " . $chunk . str_repeat(' ', max(0, 65 - strlen($chunk))) . "║\n";
            }
        }
        
        $output .= "║ File:     " . substr($exception->getFile(), 0, 65) . str_repeat(' ', max(0, 65 - strlen(substr($exception->getFile(), 0, 65)))) . "║\n";
        $output .= "║ Line:     " . $exception->getLine() . str_repeat(' ', max(0, 65 - strlen((string)$exception->getLine()))) . "║\n";
        $output .= "╠═══════════════════════════════════════════════════════════════════════════════╣\n";
        $output .= "║ STACK TRACE:" . str_repeat(' ', 63) . "║\n";
        $output .= "╠═══════════════════════════════════════════════════════════════════════════════╣\n";
        
        $trace = $exception->getTrace();
        foreach (array_slice($trace, 0, 5) as $index => $frame) {
            $file = $frame['file'] ?? 'unknown';
            $line = $frame['line'] ?? 'unknown';
            $function = $frame['function'] ?? 'unknown';
            $class = $frame['class'] ?? '';
            
            $traceInfo = "#{$index} ";
            if ($class) {
                $traceInfo .= "{$class}::{$function}";
            } else {
                $traceInfo .= $function;
            }
            
            $output .= "║ " . substr($traceInfo, 0, 75) . str_repeat(' ', max(0, 75 - strlen(substr($traceInfo, 0, 75)))) . "║\n";
            $output .= "║    " . substr("{$file}:{$line}", 0, 72) . str_repeat(' ', max(0, 72 - strlen(substr("{$file}:{$line}", 0, 72)))) . "║\n";
        }
        
        $output .= "╚═══════════════════════════════════════════════════════════════════════════════╝\n";
        $output .= str_repeat('█', 80) . "\n\n";
        
        // Write to STDERR for terminal visibility
        fwrite(STDERR, $output);
    }
    
    /**
     * Log exception details to file
     *
     * @param Throwable $exception
     * @return void
     */
    protected function logToFile(Throwable $exception): void
    {
        $logMessage = sprintf(
            "[%s] %s: %s in %s:%d\nStack trace:\n%s\n%s\n",
            date('Y-m-d H:i:s'),
            get_class($exception),
            $exception->getMessage(),
            $exception->getFile(),
            $exception->getLine(),
            $exception->getTraceAsString(),
            str_repeat('-', 80)
        );
        
        // Write to exception log file
        error_log($logMessage, 3, WRITEPATH . 'logs/exceptions.log');
        
        // Also write to main error log
        error_log($logMessage, 3, WRITEPATH . 'logs/php_errors.log');
    }
}
