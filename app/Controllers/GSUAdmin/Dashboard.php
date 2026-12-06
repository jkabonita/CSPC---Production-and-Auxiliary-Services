<?php

namespace App\Controllers\GSUAdmin;

use App\Controllers\BaseController;
use App\Models\AdminModel;
use App\Models\VehiclePassModel;
use App\Models\StudentModel;
use App\Services\SessionManager;

class Dashboard extends BaseController
{
    protected $adminModel;
    protected $vehiclePassModel;
    protected $studentModel;
    protected $session;
    protected $sessionManager;

    public function __construct()
    {
        $this->adminModel = new AdminModel();
        $this->vehiclePassModel = new VehiclePassModel();
        $this->studentModel = new StudentModel();
        $this->session = session();
        $this->sessionManager = new SessionManager();
    }

    public function analytics()
    {
        return redirect()->to(base_url('gsu/vehicle-pass/statistics'));
    }

    public function index()
    {
        // Check authentication using SessionManager
        if (!$this->sessionManager->isUserLoggedIn('gsu_admin')) {
            return redirect()->to(base_url('gsu/login'));
        }

        // Get current GSU admin data
        $gsuAdminData = $this->sessionManager->getUserSession('gsu_admin');
        $gsuAdmin = $this->adminModel->find($gsuAdminData['id'] ?? 0);
        
        // Check if admin exists
        if (!$gsuAdmin) {
            $this->sessionManager->logoutUserType('gsu_admin');
            return redirect()->to(base_url('gsu/login'))->with('error', 'GSU Admin account not found.');
        }
        
        // Check access level - block partial access users completely (ALWAYS CHECK DATABASE)
        // Get fresh access level from database for real-time checking
        $freshGsuAdmin = $this->adminModel->find($gsuAdminData['id']);
        $accessLevel = $freshGsuAdmin['access_level'] ?? 'partial';
        
        // FIXED: Do NOT call setUserSession() here - it clears legacy keys causing redirect loops
        // Just use simple session set for the access level
        session()->set('gsu_access_level', $accessLevel);
        
        if ($accessLevel === 'partial') {
            // Check if this is an AJAX request
            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(403)->setJSON([
                    'error' => 'Access denied. Partial access users cannot access the dashboard.',
                    'access_level' => 'partial',
                    'allowed_pages' => ['Approved Applications'],
                    'redirect_url' => base_url('gsu/vehicle-pass/approved')
                ]);
            } else {
                // For regular page requests, redirect to approved applications
                return redirect()->to(base_url('gsu/vehicle-pass/approved'))
                    ->with('info', 'Dashboard access denied. You have been redirected to approved applications (partial access)');
            }
        }
        
        // Note: Status column does not exist in admins table
        // All admins in the table are considered active

        // Get vehicle pass statistics for dashboard
        $vehiclePassStats = $this->getVehiclePassStatistics();
        $recentApplications = $this->getRecentApplications();
        $pendingApprovals = $this->getPendingApprovals();
        $monthlyApplications = $this->getMonthlyApplications();

        $data = [
            'title' => 'GSU Admin Dashboard - Vehicle Pass Management',
            'gsu_admin' => $gsuAdmin,
            'access_level' => $accessLevel,
            'vehiclePassStats' => $vehiclePassStats,
            'recentApplications' => $recentApplications,
            'pendingApprovals' => $pendingApprovals,
            'monthlyApplications' => $monthlyApplications
        ];

        return view('gsu_admin/dashboard/index', $data);
    }

    private function getVehiclePassStatistics(): array
    {
        try {
            $db = \Config\Database::connect();
            
            $totalApplications = $db->table('vehicle_passes')->countAllResults();
            $pendingApplications = $db->table('vehicle_passes')->where('status', 'pending')->countAllResults();
            $approvedApplications = $db->table('vehicle_passes')->where('status', 'approved')->countAllResults();
            $rejectedApplications = $db->table('vehicle_passes')->where('status', 'rejected')->countAllResults();
            $underReviewApplications = $db->table('vehicle_passes')->where('status', 'under_review')->countAllResults();
            $cancelledApplications = $db->table('vehicle_passes')->where('status', 'cancelled')->countAllResults();
            $expiredApplications = $db->table('vehicle_passes')->where('status', 'expired')->countAllResults();
            
            // Calculate active applications (not cancelled or expired)
            $activeApplications = $totalApplications - $cancelledApplications - $expiredApplications;
            
            return [
                'total' => $totalApplications,
                'active' => $activeApplications,
                'pending' => $pendingApplications,
                'approved' => $approvedApplications,
                'rejected' => $rejectedApplications,
                'under_review' => $underReviewApplications,
                'cancelled' => $cancelledApplications,
                'expired' => $expiredApplications,
                'approval_rate' => $activeApplications > 0 ? round(($approvedApplications / $activeApplications) * 100, 1) : 0
            ];
        } catch (\Exception $e) {
            log_message('error', 'Error getting vehicle pass statistics: ' . $e->getMessage());
            return [
                'total' => 0,
                'active' => 0,
                'pending' => 0,
                'approved' => 0,
                'rejected' => 0,
                'under_review' => 0,
                'cancelled' => 0,
                'expired' => 0,
                'approval_rate' => 0
            ];
        }
    }

    private function getRecentApplications(): array
    {
        try {
            $db = \Config\Database::connect();
            $query = $db->query("
                SELECT vp.*, 
                       sp.name as student_name, 
                       sa.email as student_email,
                       sp.student_id_number
                FROM vehicle_passes vp
                LEFT JOIN students_auth sa ON sa.id = vp.student_id
                LEFT JOIN student_profiles sp ON sp.student_id = vp.student_id
                ORDER BY vp.created_at DESC 
                LIMIT 10
            ");
            return $query->getResultArray();
        } catch (\Exception $e) {
            log_message('error', 'Error getting recent applications: ' . $e->getMessage());
            return [];
        }
    }

    private function getPendingApprovals(): array
    {
        try {
            $db = \Config\Database::connect();
            $query = $db->query("
                SELECT vp.*, 
                       sp.name as student_name, 
                       sa.email as student_email,
                       sp.student_id_number
                FROM vehicle_passes vp
                LEFT JOIN students_auth sa ON sa.id = vp.student_id
                LEFT JOIN student_profiles sp ON sp.student_id = vp.student_id
                WHERE vp.status IN ('pending', 'under_review')
                ORDER BY vp.created_at ASC 
                LIMIT 5
            ");
            return $query->getResultArray();
        } catch (\Exception $e) {
            log_message('error', 'Error getting pending approvals: ' . $e->getMessage());
            return [];
        }
    }

    private function getMonthlyApplications(): array
    {
        try {
            $db = \Config\Database::connect();
            $query = $db->query("
                SELECT MONTH(created_at) as month, 
                       YEAR(created_at) as year, 
                       COUNT(*) as count,
                       SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved_count
                FROM vehicle_passes 
                WHERE created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
                GROUP BY YEAR(created_at), MONTH(created_at)
                ORDER BY year, month
            ");
            return $query->getResultArray();
        } catch (\Exception $e) {
            log_message('error', 'Error getting monthly applications: ' . $e->getMessage());
            return [];
        }
    }

    public function dashboardStats()
    {
        // Check authentication for API requests using SessionManager
        if (!$this->sessionManager->isUserLoggedIn('gsu_admin')) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Unauthorized access'
            ])->setStatusCode(401);
        }

        try {
            // Get real-time statistics
            $stats = $this->getVehiclePassStatistics();
            
            // Get today's statistics
            $todayStats = $this->getTodayStatistics();
            
            // Get priority applications that need attention
            $priorityApplications = $this->getPendingApprovals();
            
            // Check for new applications since last update
            $lastCheck = $this->request->getGet('lastCheck');
            $newApplications = [];
            
            if ($lastCheck && is_numeric($lastCheck)) {
                $newApplications = $this->getNewApplicationsSince((int)$lastCheck);
                log_message('info', 'Checking for new applications since: ' . date('Y-m-d H:i:s', $lastCheck) . ', found: ' . count($newApplications));
            } else {
                // If no lastCheck provided, check for applications in the last 5 minutes
                $fiveMinutesAgo = time() - (5 * 60);
                $newApplications = $this->getNewApplicationsSince($fiveMinutesAgo);
                log_message('info', 'No lastCheck provided, checking last 5 minutes, found: ' . count($newApplications));
            }

            // Combine all statistics
            $responseStats = array_merge($stats, [
                'todayNew' => $todayStats['new'],
                'todayApproved' => $todayStats['approved'],
                'approvalRate' => $stats['approval_rate']
            ]);

            return $this->response->setJSON([
                'success' => true,
                'stats' => $responseStats,
                'newApplications' => $newApplications,
                'priorityApplications' => $priorityApplications,
                'recentApplications' => $this->getRecentApplications(),
                'monthlyApplications' => $this->getMonthlyApplications(),
                'timestamp' => time()
            ]);
            
        } catch (\Exception $e) {
            log_message('error', 'Error in dashboardStats API: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Failed to fetch statistics'
            ])->setStatusCode(500);
        }
    }

    private function getTodayStatistics(): array
    {
        try {
            $db = \Config\Database::connect();
            
            $newToday = $db->table('vehicle_passes')
                          ->where('DATE(created_at)', date('Y-m-d'))
                          ->countAllResults();
            
            $approvedToday = $db->table('vehicle_passes')
                               ->where('DATE(updated_at)', date('Y-m-d'))
                               ->where('status', 'approved')
                               ->countAllResults();
            
            return [
                'new' => $newToday,
                'approved' => $approvedToday
            ];
        } catch (\Exception $e) {
            log_message('error', 'Error getting today statistics: ' . $e->getMessage());
            return ['new' => 0, 'approved' => 0];
        }
    }

    private function getNewApplicationsSince($timestamp): array
    {
        try {
            $db = \Config\Database::connect();
            $date = date('Y-m-d H:i:s', $timestamp);
            
            // Only get applications created in the last 30 seconds to avoid repeated notifications
            $thirtySecondsAgo = date('Y-m-d H:i:s', time() - 30);
            
            $query = $db->query("
                SELECT vp.id, vp.vehicle_make as vehicle_brand, vp.vehicle_model, vp.plate_number,
                       sp.name as studentName, 
                       sp.student_id_number as studentId,
                       vp.created_at,
                       vp.application_number
                FROM vehicle_passes vp
                LEFT JOIN student_profiles sp ON sp.student_id = vp.student_id
                WHERE vp.created_at > ? AND vp.created_at >= ? AND vp.status = 'pending'
                ORDER BY vp.created_at DESC
                LIMIT 5
            ", [$date, $thirtySecondsAgo]);
            
            $applications = $query->getResultArray();
            
            // Format for frontend consumption
            return array_map(function($app) {
                return [
                    'id' => $app['id'],
                    'studentName' => $app['studentName'] ?: 'N/A',
                    'studentId' => $app['studentId'] ?: 'N/A',
                    'plateNumber' => $app['plate_number'] ?: 'N/A',
                    'vehicle' => trim(($app['vehicle_brand'] ?: '') . ' ' . ($app['vehicle_model'] ?: '')),
                    'createdAt' => $app['created_at'],
                    'applicationNumber' => $app['application_number'] ?: 'N/A'
                ];
            }, $applications);
            
        } catch (\Exception $e) {
            log_message('error', 'Error getting new applications: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * API endpoint for real-time vehicle pass applications (for vehicle-pass page)
     */
    public function vehiclePassApplications()
    {
        // Check authentication
        if (!$this->sessionManager->isUserLoggedIn('gsu_admin')) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Unauthorized access'
            ])->setStatusCode(401);
        }

        try {
            $db = \Config\Database::connect();
            
            // Get filter parameters
            $status = $this->request->getGet('status') ?: 'all';
            $lastUpdate = $this->request->getGet('lastUpdate');
            
            // Use raw query instead of query builder to avoid issues
            $sql = "
                SELECT vp.*, 
                       sp.name as student_name, 
                       sp.name as name,
                       sa.email as student_email,
                       sa.email as email,
                       sp.student_id_number,
                       sp.program,
                       sp.college,
                       vp.applicant_type
                FROM vehicle_passes vp
                LEFT JOIN student_profiles sp ON sp.student_id = vp.student_id
                LEFT JOIN students_auth sa ON sa.id = vp.student_id
            ";
            
            // Apply status filter if provided
            if ($status && $status !== 'all') {
                $sql .= " WHERE vp.status = ?";
                $query = $db->query($sql . " ORDER BY vp.created_at DESC LIMIT 100", [$status]);
            } else {
                $query = $db->query($sql . " ORDER BY vp.created_at DESC LIMIT 100");
            }
            
            $applications = $query->getResultArray();
            
            // Get statistics
            $stats = $this->getVehiclePassStatistics();
            
            return $this->response->setJSON([
                'success' => true,
                'applications' => $applications,
                'statistics' => $stats,
                'timestamp' => time(),
                'filter' => $status,
                'hasUpdates' => true
            ]);
            
        } catch (\Exception $e) {
            log_message('error', 'Error in vehiclePassApplications API: ' . $e->getMessage());
            log_message('error', 'Stack trace: ' . $e->getTraceAsString());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Failed to fetch applications: ' . $e->getMessage(),
                'error' => $e->getMessage()
            ])->setStatusCode(500);
        }
    }

    /**
     * API endpoint to check current access level in real-time
     */
    public function checkAccessLevel()
    {
        // Check authentication
        if (!$this->sessionManager->isUserLoggedIn('gsu_admin')) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Unauthorized access'
            ])->setStatusCode(401);
        }

        try {
            // Get current GSU admin data
            $gsuAdminData = $this->sessionManager->getUserSession('gsu_admin');
            
            if (!$gsuAdminData || !isset($gsuAdminData['id'])) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'No valid session data'
                ])->setStatusCode(401);
            }
            
            // ALWAYS get fresh data from database for real-time checking
            $gsuAdmin = $this->adminModel->find($gsuAdminData['id']);
            
            if (!$gsuAdmin) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'GSU Admin account not found'
                ])->setStatusCode(404);
            }
            
            $currentAccessLevel = $gsuAdmin['access_level'] ?? 'partial';
            
            // FIXED: Do NOT call setUserSession() here - it clears legacy keys causing redirect loops
            // Just use simple session set for the access level (does not trigger legacy key reset)
            session()->set('gsu_access_level', $currentAccessLevel);
            
            return $this->response->setJSON([
                'success' => true,
                'access_level' => $currentAccessLevel,
                'user_id' => $gsuAdmin['id'],
                'user_name' => $gsuAdmin['name'],
                'timestamp' => time(),
                'message' => 'Access level checked successfully'
            ]);
            
        } catch (\Exception $e) {
            log_message('error', 'Error in checkAccessLevel API: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Failed to check access level'
            ])->setStatusCode(500);
        }
    }
} 