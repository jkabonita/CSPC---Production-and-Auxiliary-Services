<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * Admin Base Controller
 * Handles admin authentication and session management
 */
abstract class AdminBaseController extends BaseController
{
    protected $adminSession;
    
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger): void
    {
        // Initialize parent controller
        parent::initController($request, $response, $logger);
        
        // Load required helpers
        helper(['session', 'url']);
        
        // Initialize session reference using helper function
        $this->adminSession = session();
    }
    
    /**
     * Initialize admin authentication - call this in each admin action method
     */
    protected function initializeAdmin()
    {
        $authResult = $this->checkAdminAuthentication();
        if ($authResult !== true) {
            return $authResult;
        }
        
        // Update admin online status
        $this->updateAdminOnlineStatus();
        
        // FIXED: DO NOT clear other user sessions automatically
        // This was causing student sessions to be cleared when admin pages load
        // Multi-user session support: Allow multiple user types to be logged in simultaneously
        // $this->clearOtherUserSessions(); // DISABLED
        
        return true;
    }
    
    /**
     * Update admin online status for real-time presence tracking
     * Creates/updates a cache file that indicates admin is active
     */
    private function updateAdminOnlineStatus(): void
    {
        $adminId = session()->get('admin_id');
        if (!$adminId) {
            return;
        }
        
        $cacheDir = WRITEPATH . 'cache';
        
        // Ensure cache directory exists
        if (!is_dir($cacheDir)) {
            mkdir($cacheDir, 0755, true);
        }
        
        // Create/update admin online status file
        $statusFile = $cacheDir . '/admin_online_' . $adminId;
        file_put_contents($statusFile, time());
    }
    
    /**
     * Check if admin is properly authenticated
     */
    private function checkAdminAuthentication()
    {
        // Check if admin is logged in
        if (!session()->has('admin_logged_in') || session()->get('admin_logged_in') !== true) {
            if ($this->request->isAJAX()) {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Authentication required',
                    'redirect' => '/admin/auth/login'
                ])->setStatusCode(401);
            }
            session()->setFlashdata('error', 'Please log in to access the admin dashboard.');
            return redirect()->to('/admin/auth/login');
        }
        
        // Validate admin session data
        $adminId = session()->get('admin_id');
        $adminUsername = session()->get('admin_username');
        
        if (!$adminId || !$adminUsername) {
            if ($this->request->isAJAX()) {
                session()->destroy();
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Invalid admin session. Please log in again.',
                    'redirect' => '/admin/auth/login'
                ])->setStatusCode(401);
            }
            session()->destroy();
            session()->setFlashdata('error', 'Invalid admin session. Please log in again.');
            return redirect()->to('/admin/auth/login');
        }
        
        return true;
    }
    
    /**
     * Clear sessions from other user types - DISABLED for multi-user support
     * This method is now informational only and does NOT clear other sessions
     */
    private function clearOtherUserSessions(): void
    {
        // COMPLETELY DISABLED: This was the source of session conflicts
        // DO NOT clear other user sessions - allow multi-user functionality
        
        $currentSession = session();
        $activeSessions = [];
        
        // Log active sessions for informational purposes only
        if ($currentSession->get('student_logged_in')) {
            $activeSessions[] = 'student (' . ($currentSession->get('student_name') ?? 'unknown') . ')';
        }
        if ($currentSession->get('gsu_logged_in')) {
            $activeSessions[] = 'gsu (' . ($currentSession->get('gsu_username') ?? 'unknown') . ')';
        }
        if ($currentSession->get('cashier_logged_in')) {
            $activeSessions[] = 'cashier (' . ($currentSession->get('cashier_username') ?? 'unknown') . ')';
        }
        
        if (!empty($activeSessions)) {
            log_message('info', 'AdminBaseController: Multi-user session active - preserving: ' . implode(', ', $activeSessions));
        }
        
        // NO SESSION CLEARING - This preserves multi-user functionality
        // All user types can now remain logged in simultaneously
    }
    
    /**
     * Check for session conflicts and display warnings - UPDATED for multi-user support
     */
    protected function getSessionWarning(): ?string
    {
        $currentSession = session();
        $activeTypes = [];
        
        // Check for other active sessions
        if ($currentSession->get('student_logged_in')) {
            $activeTypes[] = 'student (' . ($currentSession->get('student_name') ?? 'unknown') . ')';
        }
        if ($currentSession->get('gsu_logged_in')) {
            $activeTypes[] = 'GSU (' . ($currentSession->get('gsu_username') ?? 'unknown') . ')';
        }
        if ($currentSession->get('cashier_logged_in')) {
            $activeTypes[] = 'cashier (' . ($currentSession->get('cashier_username') ?? 'unknown') . ')';
        }
        
        if (!empty($activeTypes)) {
            return 'Multi-user session active: ' . implode(', ', $activeTypes) . '. All sessions are preserved.';
        }
        
        return null;
    }
    
    /**
     * Render admin view with common data
     */
    protected function renderAdmin(string $view, array $data = [])
    {
        // Get admin data from session
        $adminData = [
            'admin_id' => session()->get('admin_id'),
            'admin_username' => session()->get('admin_username'),
            'admin_name' => session()->get('admin_name'),
            'admin_email' => session()->get('admin_email'),
            'admin_role' => session()->get('admin_role'),
            'admin_logged_in' => session()->get('admin_logged_in')
        ];
        
        // Merge admin data with view data
        $mergedData = array_merge($data, [
            'admin' => $adminData,
            'session_warning' => $this->getSessionWarning()
        ]);
        
        return view($view, $mergedData);
    }
    
    /**
     * Check if user has specific permission
     */
    protected function hasPermission(string $permission): bool
    {
        $adminRole = session()->get('admin_role');
        
        // Super admin has all permissions
        if ($adminRole === 'super_admin') {
            return true;
        }
        
        // Check role-based permissions
        $rolePermissions = [
            'admin' => [
                'orders.view', 'orders.edit', 'orders.delete',
                'products.view', 'products.create', 'products.edit',
                'students.view', 'students.edit',
                'dashboard.view', 'reports.view'
            ],
            'staff' => [
                'orders.view', 'orders.edit',
                'products.view',
                'students.view',
                'dashboard.view'
            ]
        ];
        
        return in_array($permission, $rolePermissions[$adminRole] ?? []);
    }
    
    /**
     * Require specific permission or redirect
     */
    protected function requirePermission(string $permission)
    {
        if (!$this->hasPermission($permission)) {
            session()->setFlashdata('error', 'You do not have permission to access this resource.');
            return redirect()->to('/admin/dashboard');
        }
        
        return true;
    }
}