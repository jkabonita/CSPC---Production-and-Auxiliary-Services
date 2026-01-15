<?php

namespace App\Controllers\Admin;

use App\Controllers\Admin\AdminBaseController;
use App\Models\VehiclePassModel;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

class VehiclePassReports extends AdminBaseController
{
    protected VehiclePassModel $vehiclePassModel;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger): void
    {
        parent::initController($request, $response, $logger);
        $this->vehiclePassModel = new VehiclePassModel();
    }

    /**
     * Vehicle Pass Reports page
     */
    public function index()
    {
        // Initialize admin authentication
        $authResult = $this->initializeAdmin();
        if ($authResult !== true) {
            return $authResult;
        }
        
        $data = [
            'title' => 'Vehicle Pass Reports'
        ];

        return $this->renderAdmin('admin/vehicle_pass_reports/index', $data);
    }

    /**
     * Get vehicle pass reports data
     */
    public function getData()
    {
        $authResult = $this->initializeAdmin();
        if ($authResult !== true) {
            return $this->response->setJSON(['error' => 'Authentication required'])->setStatusCode(401);
        }

        $request = $this->request->getMethod() === 'POST' ? $this->request->getJSON(true) : $this->request->getGet();
        $request = $request ?: [];

        $filters = [
            'date_from' => $request['date_from'] ?? '',
            'date_to' => $request['date_to'] ?? '',
            'status' => $request['status'] ?? '',
            'applicant_type' => $request['applicant_type'] ?? ''
        ];

        // Use model method instead of raw SQL
        $reports = $this->vehiclePassModel->getReportsData($filters);

        return $this->response->setJSON([
            'success' => true,
            'reports' => $reports
        ]);
    }

    /**
     * Get vehicle pass statistics with comprehensive data
     */
    public function getStats()
    {
        $authResult = $this->initializeAdmin();
        if ($authResult !== true) {
            return $this->response->setJSON(['error' => 'Authentication required'])->setStatusCode(401);
        }

        $dateRange = $this->request->getGet('range') ?? 'month';
        $startDate = $this->request->getGet('start_date');
        $endDate = $this->request->getGet('end_date');
        
        // Calculate date ranges based on selection
        $dates = $this->calculateDateRange($dateRange, $startDate, $endDate);

        // Use model methods instead of raw SQL
        $stats = $this->vehiclePassModel->getComprehensiveStats($dates['start'], $dates['end']);
        $thisMonthStats = $this->vehiclePassModel->getThisMonthStats();
        $activePasses = $this->vehiclePassModel->getActivePassesCount();
        $avgProcessingDays = $this->vehiclePassModel->getAverageProcessingDays($dates['start'], $dates['end']);

        // Calculate approval rate
        $approvalRate = ($stats['total_applications'] ?? 0) > 0 
            ? round((($stats['approved_count'] ?? 0) / $stats['total_applications']) * 100, 2) 
            : 0;

        return $this->response->setJSON([
            'success' => true,
            'stats' => array_merge($stats, [
                'active_passes' => $activePasses,
                'approval_rate' => $approvalRate,
                'avg_processing_days' => $avgProcessingDays,
                'this_month_applications' => $thisMonthStats['this_month_applications'] ?? 0,
                'this_month_approved' => $thisMonthStats['this_month_approved'] ?? 0,
                'this_month_revenue' => $thisMonthStats['this_month_revenue'] ?? 0
            ]),
            'date_range' => $dates
        ]);
    }

    /**
     * Calculate date range based on selection
     */
    private function calculateDateRange($range, $startDate = null, $endDate = null)
    {
        if ($range === 'custom' && $startDate && $endDate) {
            return [
                'start' => $startDate,
                'end' => $endDate,
                'label' => date('M d, Y', strtotime($startDate)) . ' - ' . date('M d, Y', strtotime($endDate))
            ];
        }

        $end = date('Y-m-d');
        
        switch ($range) {
            case 'week':
                $start = date('Y-m-d', strtotime('-7 days'));
                $label = 'Last 7 Days';
                break;
            case 'month':
                $start = date('Y-m-01');
                $label = 'This Month';
                break;
            case 'quarter':
                $start = date('Y-m-d', strtotime('first day of -3 months'));
                $label = 'Last 3 Months';
                break;
            case 'year':
                $start = date('Y-01-01');
                $label = 'This Year';
                break;
            default:
                $start = date('Y-m-d', strtotime('-7 days'));
                $label = 'Last 7 Days';
        }

        return [
            'start' => $start,
            'end' => $end,
            'label' => $label
        ];
    }

    /**
     * Get applicant type breakdown data for charts
     */
    public function getApplicantBreakdown()
    {
        $authResult = $this->initializeAdmin();
        if ($authResult !== true) {
            return $this->response->setJSON(['error' => 'Authentication required'])->setStatusCode(401);
        }

        $dateRange = $this->request->getGet('range') ?? 'month';
        $startDate = $this->request->getGet('start_date');
        $endDate = $this->request->getGet('end_date');
        
        $dates = $this->calculateDateRange($dateRange, $startDate, $endDate);

        // Use model method instead of raw SQL
        $breakdown = $this->vehiclePassModel->getApplicantTypeBreakdown($dates['start'], $dates['end']);

        return $this->response->setJSON([
            'success' => true,
            'breakdown' => $breakdown
        ]);
    }

    /**
     * Get daily statistics for trend charts
     */
    public function getDailyTrends()
    {
        $authResult = $this->initializeAdmin();
        if ($authResult !== true) {
            return $this->response->setJSON(['error' => 'Authentication required'])->setStatusCode(401);
        }

        $dateRange = $this->request->getGet('range') ?? 'month';
        $startDate = $this->request->getGet('start_date');
        $endDate = $this->request->getGet('end_date');
        
        $dates = $this->calculateDateRange($dateRange, $startDate, $endDate);

        // Use model method instead of raw SQL
        $trends = $this->vehiclePassModel->getDailyTrends($dates['start'], $dates['end']);

        return $this->response->setJSON([
            'success' => true,
            'trends' => $trends
        ]);
    }

    /**
     * Get vehicle pass application modal HTML
     * @param int $id Vehicle pass ID
     * @return \CodeIgniter\HTTP\Response
     */
    public function viewModal($id)
    {
        $authResult = $this->initializeAdmin();
        if ($authResult !== true) {
            return $this->response->setJSON(['error' => 'Authentication required'])->setStatusCode(401);
        }

        try {
            if (!$id) {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Application ID is required'
                ])->setStatusCode(400);
            }

            // Use model method instead of raw SQL
            $application = $this->vehiclePassModel->getApplicationDetailsById((int)$id);

            if (!$application) {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Application not found'
                ])->setStatusCode(404);
            }

            // Generate HTML content for modal
            $html = $this->generateModalHTML($application);

            return $this->response->setJSON([
                'success' => true,
                'html' => $html,
                'application' => $application
            ]);

        } catch (\Exception $e) {
            log_message('error', '[VEHICLE-PASS-MODAL] Exception: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Failed to load application details: ' . $e->getMessage()
            ])->setStatusCode(500);
        }
    }

    /**
     * Generate modal HTML content
     * @param array $application
     * @return string
     */
    private function generateModalHTML($application)
    {
        $statusBadge = $this->getStatusBadgeHTML($application['status']);
        $typeBadge = $this->getTypeBadgeHTML($application['applicant_type']);
        $price = $application['price'] ? '₱' . number_format($application['price'], 2) : 'Not set';
        $approvalStage = $application['approval_stage'] ? ucfirst(str_replace('_', ' ', $application['approval_stage'])) : '-';

        $html = '<div class="container-fluid p-4">';
        
        // Application Header
        $html .= '<div class="row mb-4">';
        $html .= '<div class="col-md-6">';
        $html .= '<h5 class="mb-1">Application #' . esc($application['application_number']) . '</h5>';
        $html .= '<p class="text-muted mb-0">Applied: ' . date('M d, Y g:i A', strtotime($application['created_at'])) . '</p>';
        $html .= '</div>';
        $html .= '<div class="col-md-6 text-end">';
        $html .= $statusBadge . ' ' . $typeBadge;
        $html .= '</div>';
        $html .= '</div>';

        // Student Information
        $html .= '<div class="card mb-3">';
        $html .= '<div class="card-header bg-primary text-white"><h6 class="mb-0">Student Information</h6></div>';
        $html .= '<div class="card-body">';
        $html .= '<div class="row">';
        $html .= '<div class="col-md-6"><strong>Name:</strong> ' . esc($application['student_name'] ?? 'N/A') . '</div>';
        $html .= '<div class="col-md-6"><strong>Student ID:</strong> ' . esc($application['student_id_number'] ?? 'N/A') . '</div>';
        $html .= '<div class="col-md-6"><strong>Email:</strong> ' . esc($application['student_email'] ?? 'N/A') . '</div>';
        $html .= '<div class="col-md-6"><strong>Phone:</strong> ' . esc($application['student_phone'] ?? 'N/A') . '</div>';
        $html .= '<div class="col-md-6"><strong>College:</strong> ' . esc($application['college'] ?? 'N/A') . '</div>';
        $html .= '<div class="col-md-6"><strong>Program:</strong> ' . esc($application['program'] ?? 'N/A') . '</div>';
        $html .= '</div>';
        $html .= '</div>';
        $html .= '</div>';

        // Vehicle Information
        $html .= '<div class="card mb-3">';
        $html .= '<div class="card-header bg-info text-white"><h6 class="mb-0">Vehicle Information</h6></div>';
        $html .= '<div class="card-body">';
        $html .= '<div class="row">';
        $html .= '<div class="col-md-6"><strong>Make:</strong> ' . esc($application['vehicle_make']) . '</div>';
        $html .= '<div class="col-md-6"><strong>Model:</strong> ' . esc($application['vehicle_model']) . '</div>';
        $html .= '<div class="col-md-6"><strong>Plate Number:</strong> ' . esc($application['plate_number']) . '</div>';
        $html .= '<div class="col-md-6"><strong>Sticker Number:</strong> ' . esc($application['sticker_number'] ?? 'Not assigned') . '</div>';
        $html .= '</div>';
        $html .= '</div>';
        $html .= '</div>';

        // Application Details
        $html .= '<div class="card mb-3">';
        $html .= '<div class="card-header bg-success text-white"><h6 class="mb-0">Application Status</h6></div>';
        $html .= '<div class="card-body">';
        $html .= '<div class="row">';
        $html .= '<div class="col-md-4"><strong>Status:</strong> ' . $statusBadge . '</div>';
        $html .= '<div class="col-md-4"><strong>Approval Stage:</strong> ' . esc($approvalStage) . '</div>';
        $html .= '<div class="col-md-4"><strong>Price:</strong> ' . $price . '</div>';
        $html .= '</div>';
        $html .= '</div>';
        $html .= '</div>';

        $html .= '</div>';

        return $html;
    }

    /**
     * Get status badge HTML
     */
    private function getStatusBadgeHTML($status)
    {
        $badges = [
            'approved' => '<span class="badge badge-success">Approved</span>',
            'pending' => '<span class="badge badge-warning">Pending</span>',
            'rejected' => '<span class="badge badge-danger">Rejected</span>',
            'cancelled' => '<span class="badge badge-secondary">Cancelled</span>'
        ];
        return $badges[$status] ?? '<span class="badge badge-secondary">' . esc($status) . '</span>';
    }

    /**
     * Get type badge HTML
     */
    private function getTypeBadgeHTML($type)
    {
        $badges = [
            'student' => '<span class="badge badge-primary">Student</span>',
            'employee' => '<span class="badge badge-info">Employee</span>',
            'visitor' => '<span class="badge badge-warning">Visitor</span>',
            'non_cspcean' => '<span class="badge badge-warning">Non-CSPCean</span>'
        ];
        return $badges[$type] ?? '<span class="badge badge-secondary">' . esc($type) . '</span>';
    }

    /**
     * Export vehicle pass reports (CSV format)
     */
    public function export()
    {
        $authResult = $this->initializeAdmin();
        if ($authResult !== true) {
            return $authResult;
        }

        $filters = [
            'date_from' => $this->request->getGet('date_from') ?? '',
            'date_to' => $this->request->getGet('date_to') ?? '',
            'status' => $this->request->getGet('status') ?? ''
        ];

        // Use model method with specific CSV fields
        $csvFields = [
            'vehicle_passes.application_number',
            'vehicle_passes.applicant_type',
            'student_profiles.name as student_name',
            'student_profiles.student_id_number',
            'students_auth.email',
            'vehicle_passes.vehicle_make',
            'vehicle_passes.vehicle_model',
            'vehicle_passes.plate_number',
            'vehicle_passes.sticker_number',
            'vehicle_passes.status',
            'vehicle_passes.created_at'
        ];

        $reports = $this->vehiclePassModel->getExportData($filters, $csvFields);

        // Generate CSV
        $filename = 'vehicle_pass_reports_' . date('Y-m-d_His') . '.csv';
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $output = fopen('php://output', 'w');
        
        // CSV Headers
        fputcsv($output, [
            'Application Number',
            'Applicant Type',
            'Name',
            'ID Number',
            'Email',
            'Vehicle Make',
            'Vehicle Model',
            'Plate Number',
            'Sticker Number',
            'Status',
            'Applied Date'
        ]);

        // CSV Data
        foreach ($reports as $report) {
            fputcsv($output, [
                $report['application_number'],
                ucfirst($report['applicant_type']),
                $report['student_name'] ?? 'N/A',
                $report['student_id_number'] ?? 'N/A',
                $report['email'] ?? 'N/A',
                $report['vehicle_make'],
                $report['vehicle_model'],
                $report['plate_number'],
                $report['sticker_number'] ?? 'Not Assigned',
                ucfirst($report['status']),
                $report['created_at']
            ]);
        }

        fclose($output);
        exit;
    }

    /**
     * Export vehicle pass reports as PDF - Detailed Report
     */
    public function exportPDF()
    {
        $authResult = $this->initializeAdmin();
        if ($authResult !== true) {
            return $authResult;
        }

        try {
            $filters = [
                'date_from' => $this->request->getGet('date_from') ?? '',
                'date_to' => $this->request->getGet('date_to') ?? '',
                'status' => $this->request->getGet('status') ?? '',
                'applicant_type' => $this->request->getGet('applicant_type') ?? ''
            ];

            // Use model method instead of raw SQL
            $applications = $this->vehiclePassModel->getExportData($filters);

            // Calculate statistics
            $statistics = [
                'total' => count($applications),
                'approved' => count(array_filter($applications, fn($a) => ($a['status'] ?? '') === 'approved')),
                'pending' => count(array_filter($applications, fn($a) => ($a['status'] ?? '') === 'pending')),
                'rejected' => count(array_filter($applications, fn($a) => ($a['status'] ?? '') === 'rejected')),
                'total_revenue' => array_sum(array_map(
                    fn($a) => (($a['status'] ?? '') === 'approved' && !empty($a['sticker_number'])) ? floatval($a['price'] ?? 0) : 0,
                    $applications
                ))
            ];

            $dateRange = [
                'start' => $filters['date_from'] ?: date('Y-01-01'),
                'end' => $filters['date_to'] ?: date('Y-m-d')
            ];

            // Generate PDF using PDFService
            $pdfService = new \App\Services\PDFService();
            return $pdfService->generateVehiclePassDetailedReport($applications, $statistics, $dateRange);

        } catch (\Exception $e) {
            log_message('error', '[VEHICLE-PASS-REPORTS] PDF Export Error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Failed to generate PDF report: ' . $e->getMessage()
            ])->setStatusCode(500);
        }
    }
}
