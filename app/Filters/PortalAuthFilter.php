<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class PortalAuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        foreach (['student', 'admin', 'gsu_admin', 'cashier'] as $role) {
            if (session()->get($role . '_logged_in') && session()->get($role . '_id')) return null;
        }
        return service('response')->setStatusCode(401)->setJSON(['success' => false, 'message' => 'Authentication required.']);
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null) {}
}
