<?php

namespace App\Controllers;

use CodeIgniter\Controller;

/**
 * Universal Router Controller
 * Handles cross-user navigation and smart redirection based on user type and email classification
 */
class UniversalRouterController extends Controller
{
    protected $session;
    protected $currentUser;

    public function __construct()
    {
        $this->session = session();
        $this->detectCurrentUser();
        
        log_message('info', '[UNIVERSAL-ROUTER] Controller initialized for user type: ' . ($this->currentUser['type'] ?? 'unknown'));
    }

    /**
     * Smart redirect handler - intercepts notification links and routes to appropriate dashboard
     * 
     * Usage: /route/{destination}/{params...}
     * Examples:
     * - /route/vehicle-pass/view/123 -> redirects to appropriate dashboard
     * - /route/orders/view/456 -> redirects to appropriate dashboard
     * - /route/notifications -> redirects to appropriate notifications page
     */
    public function smartRedirect(...$segments)
    {
        // Check if user is authenticated
        if (!$this->currentUser['authenticated']) {
            // Redirect to appropriate login page based on email classification if available
            $targetLogin = $this->determineLoginPage();
            return redirect()->to($targetLogin)->with('error', 'Please log in to access this page');
        }

        // Parse the route segments
        $destination = $segments[0] ?? 'dashboard';
        $action = $segments[1] ?? 'index';
        $id = $segments[2] ?? null;
        
        // Build the target URL based on user type and destination
        $targetUrl = $this->buildTargetUrl($destination, $action, $id);
        
        // Check if user has access to the requested resource
        if (!$this->checkResourceAccess($destination, $action, $id)) {
            log_message('warning', '[UNIVERSAL-ROUTER] Access denied for user type ' . $this->currentUser['type'] . ' to ' . implode('/', $segments));
            return redirect()->to($this->getDefaultDashboard())->with('error', 'You do not have permission to access this resource');
        }

        log_message('info', '[UNIVERSAL-ROUTER] Redirecting ' . $this->currentUser['type'] . ' from ' . implode('/', $segments) . ' to ' . $targetUrl);
        
        return redirect()->to($targetUrl);
    }

    /**
     * Notification link handler - specifically for notification action URLs
     * 
     * Usage: /notifications/redirect/{notification_id}/{destination}/{action}/{id}
     */
    public function notificationRedirect($notificationId, ...$segments)
    {
        // Mark notification as read when clicked
        $this->markNotificationAsRead($notificationId);
        
        // Use smart redirect for the actual routing
        return $this->smartRedirect(...$segments);
    }

    /**
     * Cross-dashboard navigation helper
     * Allows users to switch between dashboards if they have multiple roles
     */
    public function switchDashboard($targetDashboard = null)
    {
        if (!$this->currentUser['authenticated']) {
            return redirect()->to('/login');
        }

        $availableDashboards = $this->getAvailableDashboards();
        
        if (!$targetDashboard || !in_array($targetDashboard, $availableDashboards)) {
            // Show dashboard selection page
            return view('universal/dashboard_selector', [
                'currentUser' => $this->currentUser,
                'availableDashboards' => $availableDashboards
            ]);
        }

        // Redirect to the requested dashboard
        $dashboardUrls = [
            'student' => '/student/dashboard',
            'admin' => '/admin/dashboard', 
            'cashier' => '/cashier/dashboard',
            'gsu_admin' => '/gsu_admin/dashboard'
        ];

        $targetUrl = $dashboardUrls[$targetDashboard] ?? $this->getDefaultDashboard();
        
        log_message('info', '[UNIVERSAL-ROUTER] Dashboard switch: ' . $this->currentUser['type'] . ' -> ' . $targetDashboard);
        
        return redirect()->to($targetUrl);
    }

    /**
     * Universal notification page - shows notifications in appropriate dashboard context
     */
    public function notifications()
    {
        if (!$this->currentUser['authenticated']) {
            return redirect()->to($this->determineLoginPage());
        }

        // Redirect to the notifications page in the user's current dashboard
        $notificationUrls = [
            'student' => '/student/notifications',
            'admin' => '/admin/notifications',
            'cashier' => '/cashier/notifications', 
            'gsu_admin' => '/gsu_admin/notifications'
        ];

        $targetUrl = $notificationUrls[$this->currentUser['type']] ?? '/student/notifications';
        
        return redirect()->to($targetUrl);
    }

    /**
     * Detect current user and type from session using email domain logic
     */
    private function detectCurrentUser()
    {
        $this->currentUser = [
            'type' => 'guest',
            'id' => null,
            'authenticated' => false,
            'email' => null,
            'classification' => 'non_cspcean',
            'name' => null
        ];

        // Check Student session
        if ($this->session->get('student_logged_in')) {
            $email = $this->session->get('student_email');
            $this->currentUser = [
                'type' => 'student',
                'id' => $this->session->get('student_id'),
                'authenticated' => true,
                'email' => $email,
                'classification' => $this->getEmailClassification($email),
                'name' => $this->session->get('student_name')
            ];
        }
        // Check Admin session
        elseif ($this->session->get('admin_logged_in')) {
            $email = $this->session->get('admin_email');
            $this->currentUser = [
                'type' => 'admin',
                'id' => $this->session->get('admin_id'),
                'authenticated' => true,
                'email' => $email,
                'classification' => $this->getEmailClassification($email),
                'name' => $this->session->get('admin_name')
            ];
        }
        // Check Cashier session
        elseif ($this->session->get('cashier_logged_in')) {
            $email = $this->session->get('cashier_email');
            $this->currentUser = [
                'type' => 'cashier',
                'id' => $this->session->get('cashier_id'),
                'authenticated' => true,
                'email' => $email,
                'classification' => $this->getEmailClassification($email),
                'name' => $this->session->get('cashier_name')
            ];
        }
        // Check GSU Admin session
        elseif ($this->session->get('gsu_admin_logged_in')) {
            $email = $this->session->get('gsu_admin_email');
            $this->currentUser = [
                'type' => 'gsu_admin',
                'id' => $this->session->get('gsu_admin_id'),
                'authenticated' => true,
                'email' => $email,
                'classification' => $this->getEmailClassification($email),
                'name' => $this->session->get('gsu_admin_name')
            ];
        }
    }

    /**
     * Classify user based on email domain
     */
    private function getEmailClassification(string $email): string
    {
        if (!$email) {
            return 'non_cspcean';
        }

        $domain = strtolower(substr(strrchr($email, "@"), 1));
        
        switch ($domain) {
            case 'my.cspc.edu.ph':
                return 'student';
            case 'cspc.edu.ph':
                return 'employee';
            default:
                return 'non_cspcean';
        }
    }

    /**
     * Build target URL based on user type and destination
     */
    private function buildTargetUrl(string $destination, string $action = 'index', ?string $id = null): string
    {
        $userType = $this->currentUser['type'];
        
        // Map destinations to appropriate paths for each user type
        $routeMappings = [
            'student' => [
                'vehicle-pass' => '/student/vehicle-pass',
                'orders' => '/student/orders',
                'notifications' => '/student/notifications',
                'dashboard' => '/student/dashboard',
                'profile' => '/student/profile',
                'pre-orders' => '/student/pre-orders'
            ],
            'admin' => [
                'vehicle-pass' => '/admin/vehicle-pass',
                'orders' => '/admin/orders', 
                'notifications' => '/admin/notifications',
                'dashboard' => '/admin/dashboard',
                'profile' => '/admin/profile',
                'students' => '/admin/students',
                'reports' => '/admin/reports'
            ],
            'cashier' => [
                'orders' => '/cashier/orders',
                'notifications' => '/cashier/notifications',
                'dashboard' => '/cashier/dashboard',
                'profile' => '/cashier/profile',
                'payments' => '/cashier/payments'
            ],
            'gsu_admin' => [
                'vehicle-pass' => '/gsu_admin/vehicle-pass',
                'notifications' => '/gsu_admin/notifications', 
                'dashboard' => '/gsu_admin/dashboard',
                'profile' => '/gsu_admin/profile',
                'reports' => '/gsu_admin/reports',
                'stickers' => '/gsu_admin/stickers'
            ]
        ];

        // Get base path for user type and destination
        $basePath = $routeMappings[$userType][$destination] ?? null;
        
        if (!$basePath) {
            // Fallback to default dashboard if destination not found
            log_message('warning', '[UNIVERSAL-ROUTER] Unknown destination ' . $destination . ' for user type ' . $userType);
            return $this->getDefaultDashboard();
        }

        // Build complete URL
        $url = $basePath;
        
        if ($action !== 'index') {
            $url .= '/' . $action;
        }
        
        if ($id) {
            $url .= '/' . $id;
        }
        
        return $url;
    }

    /**
     * Check if user has access to requested resource
     */
    private function checkResourceAccess(string $destination, string $action = 'index', ?string $id = null): bool
    {
        $userType = $this->currentUser['type'];
        
        // Define access permissions for each user type
        $permissions = [
            'student' => [
                'vehicle-pass', 'orders', 'notifications', 'dashboard', 'profile', 'pre-orders'
            ],
            'admin' => [
                'vehicle-pass', 'orders', 'notifications', 'dashboard', 'profile', 'students', 'reports'
            ],
            'cashier' => [
                'orders', 'notifications', 'dashboard', 'profile', 'payments'
            ],
            'gsu_admin' => [
                'vehicle-pass', 'notifications', 'dashboard', 'profile', 'reports', 'stickers'
            ]
        ];

        $allowedDestinations = $permissions[$userType] ?? [];
        
        // Check basic destination access
        if (!in_array($destination, $allowedDestinations)) {
            return false;
        }

        // Additional checks for specific resources
        if ($id && $destination === 'vehicle-pass') {
            // For vehicle pass access, check ownership or admin privileges
            return $this->checkVehiclePassAccess($id);
        }
        
        if ($id && $destination === 'orders') {
            // For order access, check ownership or admin privileges
            return $this->checkOrderAccess($id);
        }

        return true;
    }

    /**
     * Check vehicle pass access permissions
     */
    private function checkVehiclePassAccess(string $applicationId): bool
    {
        $userType = $this->currentUser['type'];
        
        // Admin and GSU Admin have full access
        if (in_array($userType, ['admin', 'gsu_admin'])) {
            return true;
        }
        
        // Students can only view their own applications
        if ($userType === 'student') {
            $vehiclePassModel = new \App\Models\VehiclePassModel();
            $application = $vehiclePassModel->find($applicationId);
            
            if ($application && $application['student_id'] == $this->currentUser['id']) {
                return true;
            }
        }
        
        return false;
    }

    /**
     * Check order access permissions
     */
    private function checkOrderAccess(string $orderId): bool
    {
        $userType = $this->currentUser['type'];
        
        // Admin and Cashier have full access
        if (in_array($userType, ['admin', 'cashier'])) {
            return true;
        }
        
        // Students can only view their own orders
        if ($userType === 'student') {
            $orderModel = new \App\Models\OrderModel();
            $order = $orderModel->find($orderId);
            
            if ($order && $order['student_id'] == $this->currentUser['id']) {
                return true;
            }
        }
        
        return false;
    }

    /**
     * Get user's default dashboard URL
     */
    private function getDefaultDashboard(): string
    {
        $dashboards = [
            'student' => '/student/dashboard',
            'admin' => '/admin/dashboard',
            'cashier' => '/cashier/dashboard', 
            'gsu_admin' => '/gsu_admin/dashboard'
        ];

        return $dashboards[$this->currentUser['type']] ?? '/student/dashboard';
    }

    /**
     * Determine appropriate login page based on email classification
     */
    private function determineLoginPage(?string $email = null): string
    {
        // If email provided, use it for classification
        if ($email) {
            $classification = $this->getEmailClassification($email);
            
            switch ($classification) {
                case 'student':
                    return '/student/login';
                case 'employee':
                    return '/admin/login';
                default:
                    return '/login';
            }
        }
        
        // Default login page
        return '/login';
    }

    /**
     * Get available dashboards for current user (for multi-role users)
     */
    private function getAvailableDashboards(): array
    {
        $classification = $this->currentUser['classification'];
        $availableDashboards = [];
        
        // Based on email classification, determine available dashboards
        switch ($classification) {
            case 'student':
                $availableDashboards = ['student'];
                break;
            case 'employee':
                // Employees might have access to multiple dashboards
                $availableDashboards = ['admin', 'cashier', 'gsu_admin'];
                break;
            default:
                // Non-CSPC users typically only have student access
                $availableDashboards = ['student'];
                break;
        }
        
        return $availableDashboards;
    }

    /**
     * Mark notification as read when accessed via notification link
     */
    private function markNotificationAsRead(int $notificationId): bool
    {
        try {
            $notificationModel = new \App\Models\NotificationModel();
            
            // Verify notification belongs to current user
            $notification = $notificationModel->find($notificationId);
            
            if ($notification && $notification['user_id'] == $this->currentUser['id']) {
                $notificationModel->update($notificationId, [
                    'is_read' => 1,
                    'read_at' => date('Y-m-d H:i:s')
                ]);
                
                log_message('info', '[UNIVERSAL-ROUTER] Marked notification ' . $notificationId . ' as read');
                return true;
            }
            
            return false;
            
        } catch (\Exception $e) {
            log_message('error', '[UNIVERSAL-ROUTER] Error marking notification as read: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * API endpoint to get routing information for JavaScript
     */
    public function getRoutingInfo()
    {
        $response = [
            'success' => true,
            'user' => $this->currentUser,
            'default_dashboard' => $this->getDefaultDashboard(),
            'available_dashboards' => $this->getAvailableDashboards(),
            'timestamp' => date('c')
        ];

        return $this->response->setJSON($response);
    }

    /**
     * Handle legacy notification URLs and redirect them properly
     */
    public function handleLegacyUrl(...$segments)
    {
        // Parse old-style URLs and convert them to new format
        $originalUrl = implode('/', $segments);
        
        // Map common legacy patterns
        $legacyMappings = [
            'student/vehicle_pass/view' => 'vehicle-pass/view',
            'student/vehicle-pass/view' => 'vehicle-pass/view', 
            'student/orders/view' => 'orders/view',
            'admin/vehicle_pass' => 'vehicle-pass',
            'gsu_admin/vehicle_pass' => 'vehicle-pass'
        ];
        
        foreach ($legacyMappings as $legacy => $new) {
            if (strpos($originalUrl, $legacy) === 0) {
                $newSegments = explode('/', str_replace($legacy, $new, $originalUrl));
                return $this->smartRedirect(...$newSegments);
            }
        }
        
        // If no mapping found, try smart redirect with original segments
        return $this->smartRedirect(...$segments);
    }
}