<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/** Protect existing forms and JSON clients without rotating tokens between tabs. */
class SameOriginFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (in_array($request->getMethod(), ['GET', 'HEAD', 'OPTIONS'], true)) return null;

        $origin = $request->getHeaderLine('Origin');
        $source = $origin !== '' ? $origin : $request->getHeaderLine('Referer');
        if ($source !== '') {
            if ($this->origin($source) === $this->origin((string) $request->getUri()) && $this->origin($source) !== null) {
                return null;
            }
            return $this->deny();
        }
        if ($request->getHeaderLine('Sec-Fetch-Site') === 'same-origin') return null;
        if (in_array($request->getHeaderLine('Sec-Fetch-Site'), ['cross-site', 'same-site'], true)) return $this->deny();

        // Non-browser clients must supply the session's CSRF token.
        try {
            service('security')->verify($request);
            return null;
        } catch (\CodeIgniter\Security\Exceptions\SecurityException $e) {
            return $this->deny();
        }
    }

    private function origin(string $url): ?string
    {
        $parts = parse_url($url);
        if (!$parts || !isset($parts['scheme'], $parts['host']) || isset($parts['user'], $parts['pass'])
            || !in_array(strtolower($parts['scheme']), ['http', 'https'], true)) return null;
        $scheme = strtolower($parts['scheme']);
        return $scheme . '://' . strtolower($parts['host']) . ':' . ($parts['port'] ?? ($scheme === 'https' ? 443 : 80));
    }

    private function deny(): ResponseInterface
    {
        return service('response')->setStatusCode(403)->setJSON([
            'success' => false, 'message' => 'Request could not be verified. Reload this page and try again.',
        ]);
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null) {}
}
