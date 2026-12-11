<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class DevelopmentOnlyFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (ENVIRONMENT !== 'development' && self::isDiagnostic($request->getUri()->getPath())) {
            return service('response')->setStatusCode(404)->setBody('Not found');
        }
    }

    public static function isDiagnostic(string $path): bool
    {
        return (bool) preg_match('~(?:^|/)(?:debug[^/]*|test[^/]*|emergency[^/]*|[^/]*-debug|[^/]*-test|fix-student-session|clear-reset-cache|create-test|qr-config-test|qr-system-status|system-wide)(?:/|$)~i', $path)
            || str_starts_with(ltrim($path, '/'), 'test/notifications/');
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null) {}
}
