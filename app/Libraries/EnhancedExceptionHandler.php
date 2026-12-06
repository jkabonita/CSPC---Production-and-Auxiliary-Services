<?php

namespace App\Libraries;

use CodeIgniter\Debug\ExceptionHandler;
use CodeIgniter\Debug\ExceptionHandlerInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Exceptions;
use Throwable;

/**
 * Enhanced Exception Handler for Better Terminal Logging
 * 
 * This handler delegates rendering to CodeIgniter's default handler and provides:
 * - Detailed terminal output for all exceptions
 * - Enhanced logging of hidden errors
 * - Stack trace logging for debugging
 * - Separation of concerns (terminal vs log file)
 */
class EnhancedExceptionHandler implements ExceptionHandlerInterface
{
    private ExceptionHandler $handler;

    public function __construct(Exceptions $config)
    {
        $this->handler = new ExceptionHandler($config);
    }

    /**
     * Handles uncaught exceptions with enhanced logging
     *
     * @param Throwable $exception
     * @return void
     */
    public function handle(
        Throwable $exception,
        RequestInterface $request,
        ResponseInterface $response,
        int $statusCode,
        int $exitCode,
    ): void {
        // Log detailed exception information to terminal
        $this->logToTerminal($exception);
        
        // Log to file with full details
        $this->logToFile($exception);
        
        $this->handler->handle($exception, $request, $response, $statusCode, $exitCode);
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
        if (defined('STDERR') && is_resource(STDERR)) {
            fwrite(STDERR, $output);
        }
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
