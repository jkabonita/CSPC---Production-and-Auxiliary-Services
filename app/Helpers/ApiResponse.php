<?php

namespace App\Helpers;

class ApiResponse
{
    /**
     * HTTP status codes for API responses
     */
    public const HTTP_OK = 200;
    public const HTTP_CREATED = 201;
    public const HTTP_ACCEPTED = 202;
    public const HTTP_NO_CONTENT = 204;
    public const HTTP_BAD_REQUEST = 400;
    public const HTTP_UNAUTHORIZED = 401;
    public const HTTP_FORBIDDEN = 403;
    public const HTTP_NOT_FOUND = 404;
    public const HTTP_METHOD_NOT_ALLOWED = 405;
    public const HTTP_CONFLICT = 409;
    public const HTTP_UNPROCESSABLE_ENTITY = 422;
    public const HTTP_TOO_MANY_REQUESTS = 429;
    public const HTTP_INTERNAL_SERVER_ERROR = 500;
    public const HTTP_SERVICE_UNAVAILABLE = 503;

    /**
     * Standard success response
     */
    public static function success($data = null, string $message = 'Success', int $statusCode = self::HTTP_OK): array
    {
        $response = [
            'success' => true,
            'message' => $message,
            'timestamp' => date('c'),
            'status_code' => $statusCode
        ];

        if ($data !== null) {
            $response['data'] = $data;
        }

        return $response;
    }

    /**
     * Standard error response
     */
    public static function error(string $message = 'An error occurred', int $statusCode = self::HTTP_INTERNAL_SERVER_ERROR, $errors = null, string $errorCode = null): array
    {
        $response = [
            'success' => false,
            'message' => $message,
            'timestamp' => date('c'),
            'status_code' => $statusCode
        ];

        if ($errorCode) {
            $response['error_code'] = $errorCode;
        }

        if ($errors !== null) {
            $response['errors'] = $errors;
        }

        // Log error if it's a server error
        if ($statusCode >= 500) {
            log_message('error', "[API_ERROR] {$statusCode} - {$message}");
        }

        return $response;
    }

    /**
     * Validation error response
     */
    public static function validationError(array $errors, string $message = 'Validation failed'): array
    {
        return self::error($message, self::HTTP_UNPROCESSABLE_ENTITY, $errors, 'VALIDATION_ERROR');
    }

    /**
     * Authentication error response
     */
    public static function authenticationError(string $message = 'Authentication required'): array
    {
        return self::error($message, self::HTTP_UNAUTHORIZED, null, 'AUTHENTICATION_ERROR');
    }

    /**
     * Authorization error response
     */
    public static function authorizationError(string $message = 'Insufficient permissions'): array
    {
        return self::error($message, self::HTTP_FORBIDDEN, null, 'AUTHORIZATION_ERROR');
    }

    /**
     * Not found error response
     */
    public static function notFoundError(string $message = 'Resource not found'): array
    {
        return self::error($message, self::HTTP_NOT_FOUND, null, 'NOT_FOUND_ERROR');
    }

    /**
     * Conflict error response
     */
    public static function conflictError(string $message = 'Resource conflict'): array
    {
        return self::error($message, self::HTTP_CONFLICT, null, 'CONFLICT_ERROR');
    }

    /**
     * Bad request error response
     */
    public static function badRequestError(string $message = 'Bad request', $errors = null): array
    {
        return self::error($message, self::HTTP_BAD_REQUEST, $errors, 'BAD_REQUEST_ERROR');
    }

    /**
     * Too many requests error response
     */
    public static function tooManyRequestsError(string $message = 'Too many requests'): array
    {
        return self::error($message, self::HTTP_TOO_MANY_REQUESTS, null, 'RATE_LIMIT_ERROR');
    }

    /**
     * Service unavailable error response
     */
    public static function serviceUnavailableError(string $message = 'Service temporarily unavailable'): array
    {
        return self::error($message, self::HTTP_SERVICE_UNAVAILABLE, null, 'SERVICE_UNAVAILABLE_ERROR');
    }

    /**
     * Create paginated response
     */
    public static function paginated(array $data, int $currentPage, int $totalPages, int $totalItems, int $perPage): array
    {
        return self::success([
            'items' => $data,
            'pagination' => [
                'current_page' => $currentPage,
                'total_pages' => $totalPages,
                'total_items' => $totalItems,
                'per_page' => $perPage,
                'has_next' => $currentPage < $totalPages,
                'has_prev' => $currentPage > 1
            ]
        ]);
    }

    /**
     * Exception handler for API controllers
     */
    public static function handleException(\Exception $exception): array
    {
        // Log the full exception
        log_message('error', '[API_EXCEPTION] ' . $exception->getMessage() . ' in ' . $exception->getFile() . ':' . $exception->getLine());
        log_message('error', '[API_EXCEPTION_TRACE] ' . $exception->getTraceAsString());

        // Determine error type based on exception class
        if ($exception instanceof \CodeIgniter\Database\Exceptions\DatabaseException) {
            return self::error('Database error occurred', self::HTTP_INTERNAL_SERVER_ERROR, null, 'DATABASE_ERROR');
        }

        if ($exception instanceof \CodeIgniter\Validation\Exceptions\ValidationException) {
            return self::validationError([], 'Validation error occurred');
        }

        if ($exception instanceof \InvalidArgumentException) {
            return self::badRequestError($exception->getMessage());
        }

        // Generic server error for unknown exceptions
        if (ENVIRONMENT === 'development') {
            return self::error($exception->getMessage(), self::HTTP_INTERNAL_SERVER_ERROR, [
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
                'trace' => explode("\n", $exception->getTraceAsString())
            ], 'INTERNAL_ERROR');
        }

        return self::error('An internal error occurred', self::HTTP_INTERNAL_SERVER_ERROR, null, 'INTERNAL_ERROR');
    }

    /**
     * Validate required fields
     */
    public static function validateRequired(array $data, array $requiredFields): ?array
    {
        $missing = [];
        
        foreach ($requiredFields as $field) {
            if (!isset($data[$field]) || $data[$field] === '' || $data[$field] === null) {
                $missing[] = $field;
            }
        }

        if (!empty($missing)) {
            return self::validationError(
                array_map(fn($field) => "The {$field} field is required.", $missing),
                'Required fields are missing'
            );
        }

        return null;
    }

    /**
     * Cart-specific success response
     */
    public static function cartSuccess($data = null, string $message = 'Cart operation successful', int $cartCount = 0): array
    {
        $response = self::success($data, $message);
        $response['cart_count'] = $cartCount;
        $response['cartCount'] = $cartCount; // For backward compatibility
        
        return $response;
    }

    /**
     * Cart-specific error response
     */
    public static function cartError(string $message = 'Cart operation failed', int $statusCode = self::HTTP_INTERNAL_SERVER_ERROR, int $cartCount = 0): array
    {
        $response = self::error($message, $statusCode);
        $response['cart_count'] = $cartCount;
        $response['cartCount'] = $cartCount; // For backward compatibility
        
        return $response;
    }

    /**
     * Order-specific success response
     */
    public static function orderSuccess($data = null, string $message = 'Order operation successful'): array
    {
        $response = self::success($data, $message);
        
        // Add order-specific metadata if data contains order info
        if (is_array($data) && isset($data['order_id'])) {
            $response['order_id'] = $data['order_id'];
        }
        
        return $response;
    }
}