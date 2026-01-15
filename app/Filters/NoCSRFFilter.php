<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class NoCSRFFilter implements FilterInterface
{
    /**
     * Completely bypass CSRF protection
     */
    public function before(RequestInterface $request, $arguments = null)
    {
        $uri = $request->getUri()->getPath();
        log_message('critical', '[NO_CSRF] Bypassing CSRF for: ' . $uri);
        // Do nothing - completely skip CSRF protection
        return;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Nothing to do after
    }
}