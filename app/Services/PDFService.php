<?php

namespace App\Services;

// Ensure autoloader is loaded
require_once ROOTPATH . 'vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

class PDFService
{
    private $engine;
    private $options;
    private $orientation;
    private $size;
    
    const ENGINE_DOMPDF = 'dompdf';
    
    public function __construct($engine = self::ENGINE_DOMPDF)
    {
        // Check if DOMPDF classes are available
        if (!class_exists('Dompdf\Dompdf')) {
            throw new \RuntimeException('DOMPDF library is not installed. Please run: composer require dompdf/dompdf');
        }
        
        if (!class_exists('Dompdf\Options')) {
            throw new \RuntimeException('DOMPDF Options class is not available. Please check DOMPDF installation.');
        }
        $this->engine = $engine;
        $this->orientation = 'portrait';
        $this->size = 'A4';
        $this->setupOptions();
    }
    
    /**
     * Setup DOMPDF options
     */
    private function setupOptions()
    {
        $this->options = new Options();
        $this->options->set('defaultFont', 'DejaVu Sans');
        $this->options->set('isRemoteEnabled', false);
        $this->options->set('isPhpEnabled', false);
        $this->options->set('isFontSubsettingEnabled', true);
        $this->options->set('isHtml5ParserEnabled', true);
        $this->options->set('debugKeepTemp', false);
    }
    
    // ================================
    // VEHICLE PASS REPORTS
    // ================================
    
    /**
     * Generate Vehicle Pass Applications Report - 8.5x13 Folio Size
     */
    public function generateVehiclePassReport($applications, $statistics = null)
    {
        try {
            log_message('info', '[PDFSERVICE] Starting Vehicle Pass Report generation - 8.5x13 folio');
            
            $dompdf = new Dompdf($this->options);
            $html = $this->generateVehiclePassHTMLPlain($applications, $statistics);
            
            $dompdf->loadHtml($html);
            // 8.5 x 13 inches folio = 612 x 936 points (landscape for wide tables)
            $dompdf->setPaper([0, 0, 936, 612], 'landscape');
            $dompdf->render();
            
            $pdfOutput = $dompdf->output();
            $filename = 'CSPC_Vehicle_Pass_Report_' . date('Y-m-d_H-i-s') . '.pdf';
            
            return $this->createPDFResponse($pdfOutput, $filename);
            
        } catch (\Exception $e) {
            log_message('error', '[PDFSERVICE] Vehicle Pass Report generation failed: ' . $e->getMessage());
            throw $e;
        }
    }
    
    // ================================
    // SALES REPORTS
    // ================================
    
    /**
     * Generate Sales Report - 8.5x13 Folio Size
     */
    public function generateSalesReport($salesData, $startDate, $endDate)
    {
        try {
            log_message('info', '[PDFSERVICE] Starting Sales Report generation - 8.5x13 folio');
            
            $dompdf = new Dompdf($this->options);
            $html = $this->generateSalesHTMLPlain($salesData, $startDate, $endDate);
            
            $dompdf->loadHtml($html);
            // 8.5 x 13 inches folio = 612 x 936 points (landscape)
            $dompdf->setPaper([0, 0, 936, 612], 'landscape');
            $dompdf->render();
            
            $pdfOutput = $dompdf->output();
            $filename = 'CSPC_Sales_Report_' . date('Y-m-d_H-i-s') . '.pdf';
            
            return $this->createPDFResponse($pdfOutput, $filename);
            
        } catch (\Exception $e) {
            log_message('error', '[PDFSERVICE] Sales Report generation failed: ' . $e->getMessage());
            throw $e;
        }
    }
    
    // ================================
    // FINANCIAL REPORTS
    // ================================
    
    /**
     * Generate Financial Report - 8.5x13 Folio Size
     */
    public function generateFinancialReport($financialData, $startDate, $endDate)
    {
        try {
            log_message('info', '[PDFSERVICE] Starting Financial Report generation - 8.5x13 folio');
            
            $dompdf = new Dompdf($this->options);
            $html = $this->generateFinancialHTMLPlain($financialData, $startDate, $endDate);
            
            $dompdf->loadHtml($html);
            // 8.5 x 13 inches folio = 612 x 936 points (portrait)
            $dompdf->setPaper([0, 0, 612, 936], 'portrait');
            $dompdf->render();
            
            $pdfOutput = $dompdf->output();
            $filename = 'CSPC_Financial_Report_' . date('Y-m-d_H-i-s') . '.pdf';
            
            return $this->createPDFResponse($pdfOutput, $filename);
            
        } catch (\Exception $e) {
            log_message('error', '[PDFSERVICE] Financial Report generation failed: ' . $e->getMessage());
            throw $e;
        }
    }
    
    // ================================
    // PRODUCT REPORTS
    // ================================
    
    /**
     * Generate Product Performance Report - 8.5x13 Folio Size
     */
    public function generateProductReport($productData, $startDate, $endDate)
    {
        try {
            log_message('info', '[PDFSERVICE] Starting Product Report generation - 8.5x13 folio');
            
            $dompdf = new Dompdf($this->options);
            $html = $this->generateProductHTMLPlain($productData, $startDate, $endDate);
            
            $dompdf->loadHtml($html);
            // 8.5 x 13 inches folio = 612 x 936 points (landscape)
            $dompdf->setPaper([0, 0, 936, 612], 'landscape');
            $dompdf->render();
            
            $pdfOutput = $dompdf->output();
            $filename = 'CSPC_Product_Report_' . date('Y-m-d_H-i-s') . '.pdf';
            
            return $this->createPDFResponse($pdfOutput, $filename);
            
        } catch (\Exception $e) {
            log_message('error', '[PDFSERVICE] Product Report generation failed: ' . $e->getMessage());
            throw $e;
        }
    }
    
    // ================================
    // PROFIT ANALYSIS REPORTS
    // ================================
    
    /**
     * Generate Profit Analysis Report - 8.5x13 Folio Size
     */
    public function generateProfitAnalysisReport($profitData, $startDate, $endDate)
    {
        try {
            log_message('info', '[PDFSERVICE] Starting Profit Analysis Report generation - 8.5x13 folio');
            
            $dompdf = new Dompdf($this->options);
            $html = $this->generateProfitAnalysisHTMLPlain($profitData, $startDate, $endDate);
            
            $dompdf->loadHtml($html);
            // 8.5 x 13 inches folio = 612 x 936 points (portrait)
            $dompdf->setPaper([0, 0, 612, 936], 'portrait');
            $dompdf->render();
            
            $pdfOutput = $dompdf->output();
            $filename = 'CSPC_Profit_Analysis_' . date('Y-m-d_H-i-s') . '.pdf';
            
            return $this->createPDFResponse($pdfOutput, $filename);
            
        } catch (\Exception $e) {
            log_message('error', '[PDFSERVICE] Profit Analysis Report generation failed: ' . $e->getMessage());
            throw $e;
        }
    }
    
    // ================================
    // CUSTOMER REPORTS
    // ================================
    
    /**
     * Generate Customer Analytics Report
     */
    public function generateCustomerReport($customerData, $startDate, $endDate)
    {
        try {
            log_message('info', '[PDFSERVICE] Starting Customer Report generation');
            
            $dompdf = new Dompdf($this->options);
            $html = $this->generateCustomerHTML($customerData, $startDate, $endDate);
            
            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();
            
            $pdfOutput = $dompdf->output();
            $filename = 'CSPC_Customer_Report_' . date('Y-m-d_H-i-s') . '.pdf';
            
            return $this->createPDFResponse($pdfOutput, $filename);
            
        } catch (\Exception $e) {
            log_message('error', '[PDFSERVICE] Customer Report generation failed: ' . $e->getMessage());
            throw $e;
        }
    }
    
    // ================================
    // VEHICLE PASS DETAILED REPORTS
    // ================================
    
    /**
     * Generate Comprehensive Vehicle Pass Report - Detailed PDF
     */
    public function generateVehiclePassDetailedReport($applications, $statistics = null, $dateRange = [])
    {
        try {
            log_message('info', '[PDFSERVICE] Starting Detailed Vehicle Pass Report generation');
            
            $dompdf = new Dompdf($this->options);
            $html = $this->generateVehiclePassDetailedHTML($applications, $statistics, $dateRange);
            
            $dompdf->loadHtml($html);
            // 8.5 x 13 inches folio = 612 x 936 points (landscape for wide tables)
            $dompdf->setPaper([0, 0, 936, 612], 'landscape');
            $dompdf->render();
            
            $pdfOutput = $dompdf->output();
            $filename = 'CSPC_Vehicle_Pass_Detailed_Report_' . date('Y-m-d_H-i-s') . '.pdf';
            
            return $this->createPDFResponse($pdfOutput, $filename);
            
        } catch (\Exception $e) {
            log_message('error', '[PDFSERVICE] Detailed Vehicle Pass Report generation failed: ' . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Generate Vehicle Pass Detailed Report HTML
     */
    private function generateVehiclePassDetailedHTML($applications, $statistics, $dateRange)
    {
        $generatedDate = date('F j, Y g:i A');
        $dateRangeStr = !empty($dateRange['start']) && !empty($dateRange['end']) 
            ? date('M j, Y', strtotime($dateRange['start'])) . ' - ' . date('M j, Y', strtotime($dateRange['end']))
            : 'All Time';
        
        // Calculate statistics
        $totalApplications = count($applications);
        $approvedCount = count(array_filter($applications, fn($a) => ($a['status'] ?? '') === 'approved'));
        $pendingCount = count(array_filter($applications, fn($a) => ($a['status'] ?? '') === 'pending'));
        $rejectedCount = count(array_filter($applications, fn($a) => ($a['status'] ?? '') === 'rejected'));
        $totalRevenue = array_sum(array_map(fn($a) => floatval($a['price'] ?? 0), 
            array_filter($applications, fn($a) => ($a['status'] ?? '') === 'approved' && !empty($a['sticker_number']))));
        $approvalRate = $totalApplications > 0 ? round(($approvedCount / $totalApplications) * 100, 1) : 0;
        
        // Student revenue
        $studentRevenue = array_sum(array_map(fn($a) => floatval($a['price'] ?? 0),
            array_filter($applications, fn($a) => ($a['status'] ?? '') === 'approved' && ($a['applicant_type'] ?? '') === 'student' && !empty($a['sticker_number']))));
        $employeeRevenue = array_sum(array_map(fn($a) => floatval($a['price'] ?? 0),
            array_filter($applications, fn($a) => ($a['status'] ?? '') === 'approved' && ($a['applicant_type'] ?? '') === 'employee' && !empty($a['sticker_number']))));
        $visitorRevenue = array_sum(array_map(fn($a) => floatval($a['price'] ?? 0),
            array_filter($applications, fn($a) => ($a['status'] ?? '') === 'approved' && ($a['applicant_type'] ?? '') === 'visitor' && !empty($a['sticker_number']))));
        
        // Type counts
        $studentCount = count(array_filter($applications, fn($a) => ($a['applicant_type'] ?? '') === 'student'));
        $employeeCount = count(array_filter($applications, fn($a) => ($a['applicant_type'] ?? '') === 'employee'));
        $visitorCount = count(array_filter($applications, fn($a) => ($a['applicant_type'] ?? '') === 'visitor'));

        // Generate applications table rows
        $applicationsHTML = '';
        $rowNum = 1;
        foreach ($applications as $app) {
            $status = strtoupper($app['status'] ?? 'N/A');
            $statusStyle = $status === 'APPROVED' ? 'background:#e6ffe6;color:#155724;' : 
                          ($status === 'PENDING' ? 'background:#fff3cd;color:#856404;' : 
                          ($status === 'REJECTED' ? 'background:#f8d7da;color:#721c24;' : ''));
            
            $applicationType = ucfirst($app['applicant_type'] ?? 'N/A');
            $price = ($app['status'] === 'approved' && !empty($app['price'])) ? 'PHP ' . number_format(floatval($app['price']), 2) : '-';
            
            // Validity period
            $validityPeriod = '-';
            if (!empty($app['sticker_assigned_at'])) {
                $assignedDate = date('M j, Y', strtotime($app['sticker_assigned_at']));
                $validUntil = !empty($app['sticker_valid_until']) 
                    ? date('M j, Y', strtotime($app['sticker_valid_until']))
                    : date('M j, Y', strtotime($app['sticker_assigned_at'] . ' +2 years'));
                $validityPeriod = $assignedDate . ' - ' . $validUntil;
            }
            
            $applicationsHTML .= '<tr>
                <td align="center" style="font-size:7pt;">' . $rowNum++ . '</td>
                <td style="font-size:7pt;">' . htmlspecialchars($app['application_number'] ?? 'N/A') . '</td>
                <td style="font-size:7pt;font-weight:bold;">' . htmlspecialchars($app['student_name'] ?? $app['applicant_name'] ?? 'N/A') . '</td>
                <td style="font-size:7pt;">' . htmlspecialchars($app['student_id_number'] ?? 'N/A') . '</td>
                <td style="font-size:7pt;">' . $applicationType . '</td>
                <td style="font-size:7pt;">' . htmlspecialchars(($app['vehicle_make'] ?? '') . ' ' . ($app['vehicle_model'] ?? '')) . '</td>
                <td style="font-size:7pt;font-family:monospace;">' . htmlspecialchars($app['plate_number'] ?? 'N/A') . '</td>
                <td style="font-size:7pt;">' . htmlspecialchars($app['sticker_number'] ?? '-') . '</td>
                <td align="right" style="font-size:7pt;">' . $price . '</td>
                <td style="font-size:7pt;">' . $validityPeriod . '</td>
                <td align="center" style="font-size:7pt;' . $statusStyle . 'padding:2px 4px;border-radius:3px;">' . $status . '</td>
                <td style="font-size:7pt;">' . date('M j, Y', strtotime($app['created_at'] ?? 'now')) . '</td>
            </tr>';
        }

        return '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Vehicle Pass Applications - Detailed Report</title>
    <style>
        @page { margin: 0.3in; size: 13in 8.5in; }
        body { font-family: Arial, sans-serif; font-size: 8pt; margin: 0; padding: 0; }
        h1 { font-size: 14pt; margin: 0 0 3px 0; color: #1a56db; }
        h2 { font-size: 10pt; margin: 0 0 2px 0; font-weight: normal; color: #374151; }
        h3 { font-size: 9pt; margin: 10px 0 5px 0; color: #1f2937; border-bottom: 1px solid #d1d5db; padding-bottom: 3px; }
        p { margin: 2px 0; font-size: 7pt; color: #6b7280; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #d1d5db; padding: 4px 5px; font-size: 7pt; }
        th { background: linear-gradient(180deg, #f3f4f6 0%, #e5e7eb 100%); font-weight: bold; color: #374151; text-transform: uppercase; font-size: 6pt; }
        .header { text-align: center; margin-bottom: 12px; border-bottom: 2px solid #1a56db; padding-bottom: 8px; }
        .header-logo { font-size: 12pt; font-weight: bold; color: #1a56db; margin-bottom: 2px; }
        .summary { margin-bottom: 12px; background: #f9fafb; border-radius: 4px; padding: 8px; }
        .summary-grid { display: table; width: 100%; table-layout: fixed; }
        .summary-cell { display: table-cell; text-align: center; padding: 8px; border: 1px solid #e5e7eb; background: white; }
        .summary-value { font-size: 14pt; font-weight: bold; color: #1f2937; }
        .summary-label { font-size: 7pt; color: #6b7280; text-transform: uppercase; margin-top: 2px; }
        .revenue-cell { background: linear-gradient(135deg, #059669 0%, #10b981 100%); color: white; }
        .revenue-cell .summary-value { color: white; }
        .revenue-cell .summary-label { color: rgba(255,255,255,0.9); }
        .type-breakdown { margin-bottom: 12px; }
        .type-breakdown table { width: 50%; margin: 0 auto; }
        .footer { margin-top: 15px; text-align: center; font-size: 7pt; border-top: 1px solid #d1d5db; padding-top: 8px; color: #6b7280; }
        .footer strong { color: #1a56db; }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-logo">CAMARINES SUR POLYTECHNIC COLLEGES</div>
        <h1>VEHICLE PASS APPLICATIONS REPORT</h1>
        <h2>Production and Auxiliary Services - GSU Office</h2>
        <p>Report Period: ' . $dateRangeStr . ' | Generated: ' . $generatedDate . '</p>
    </div>

    <div class="summary">
        <h3>📊 EXECUTIVE SUMMARY</h3>
        <div class="summary-grid">
            <div class="summary-cell">
                <div class="summary-value" style="color:#1a56db;">' . $totalApplications . '</div>
                <div class="summary-label">Total Applications</div>
            </div>
            <div class="summary-cell">
                <div class="summary-value" style="color:#059669;">' . $approvedCount . '</div>
                <div class="summary-label">Approved</div>
            </div>
            <div class="summary-cell">
                <div class="summary-value" style="color:#d97706;">' . $pendingCount . '</div>
                <div class="summary-label">Pending</div>
            </div>
            <div class="summary-cell">
                <div class="summary-value" style="color:#dc2626;">' . $rejectedCount . '</div>
                <div class="summary-label">Rejected</div>
            </div>
            <div class="summary-cell">
                <div class="summary-value" style="color:#7c3aed;">' . $approvalRate . '%</div>
                <div class="summary-label">Approval Rate</div>
            </div>
            <div class="summary-cell revenue-cell">
                <div class="summary-value">PHP ' . number_format($totalRevenue, 2) . '</div>
                <div class="summary-label">Total Revenue</div>
            </div>
        </div>
    </div>
    
    <div class="type-breakdown">
        <h3>📈 REVENUE BY APPLICANT TYPE</h3>
        <table>
            <tr>
                <th>Applicant Type</th>
                <th>Applications</th>
                <th>Revenue</th>
            </tr>
            <tr>
                <td style="font-weight:bold;color:#1a56db;">Student</td>
                <td align="center">' . $studentCount . '</td>
                <td align="right" style="font-weight:bold;">PHP ' . number_format($studentRevenue, 2) . '</td>
            </tr>
            <tr>
                <td style="font-weight:bold;color:#059669;">Employee</td>
                <td align="center">' . $employeeCount . '</td>
                <td align="right" style="font-weight:bold;">PHP ' . number_format($employeeRevenue, 2) . '</td>
            </tr>
            <tr>
                <td style="font-weight:bold;color:#d97706;">Visitor</td>
                <td align="center">' . $visitorCount . '</td>
                <td align="right" style="font-weight:bold;">PHP ' . number_format($visitorRevenue, 2) . '</td>
            </tr>
            <tr style="background:#f3f4f6;">
                <td style="font-weight:bold;">TOTAL</td>
                <td align="center" style="font-weight:bold;">' . $totalApplications . '</td>
                <td align="right" style="font-weight:bold;color:#059669;">PHP ' . number_format($totalRevenue, 2) . '</td>
            </tr>
        </table>
    </div>

    <h3>📋 DETAILED APPLICATION RECORDS</h3>
    <table>
        <thead>
            <tr>
                <th width="2%">#</th>
                <th width="9%">App Number</th>
                <th width="14%">Applicant Name</th>
                <th width="8%">ID Number</th>
                <th width="6%">Type</th>
                <th width="12%">Vehicle</th>
                <th width="8%">Plate No.</th>
                <th width="7%">Sticker #</th>
                <th width="6%">Price</th>
                <th width="14%">Validity Period</th>
                <th width="6%">Status</th>
                <th width="8%">Applied</th>
            </tr>
        </thead>
        <tbody>' . $applicationsHTML . '</tbody>
    </table>

    <div class="footer">
        <p><strong>ProdAxSys</strong> - Production and Auxiliary Services Management System</p>
        <p>Camarines Sur Polytechnic Colleges | GSU Vehicle Pass Management</p>
        <p>This is a system-generated report. Page 1 of 1 | Confidential Document</p>
    </div>
</body>
</html>';
    }
    
    // ================================
    // DETAILED SALES REPORT
    // ================================
    
    /**
     * Generate Detailed Sales Report - Comprehensive PDF
     */
    public function generateSalesDetailedReport($salesData, $summary, $startDate, $endDate)
    {
        try {
            log_message('info', '[PDFSERVICE] Starting Detailed Sales Report generation');
            
            $dompdf = new Dompdf($this->options);
            $html = $this->generateSalesDetailedHTML($salesData, $summary, $startDate, $endDate);
            
            $dompdf->loadHtml($html);
            // 8.5 x 13 inches folio = 612 x 936 points (landscape)
            $dompdf->setPaper([0, 0, 936, 612], 'landscape');
            $dompdf->render();
            
            $pdfOutput = $dompdf->output();
            $filename = 'CSPC_Sales_Detailed_Report_' . date('Y-m-d_H-i-s') . '.pdf';
            
            return $this->createPDFResponse($pdfOutput, $filename);
            
        } catch (\Exception $e) {
            log_message('error', '[PDFSERVICE] Detailed Sales Report generation failed: ' . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Generate Detailed Sales Report HTML
     */
    private function generateSalesDetailedHTML($salesData, $summary, $startDate, $endDate)
    {
        $generatedDate = date('F j, Y g:i A');
        $dateRange = date('M j, Y', strtotime($startDate)) . ' - ' . date('M j, Y', strtotime($endDate));
        
        // Calculate additional metrics
        $totalRevenue = floatval($summary['total_revenue'] ?? 0);
        $totalOrders = intval($summary['total_orders'] ?? count($salesData));
        $completedOrders = intval($summary['completed_orders'] ?? 0);
        $avgOrderValue = $totalOrders > 0 ? $totalRevenue / $totalOrders : 0;
        $itemsSold = intval($summary['items_sold'] ?? 0);
        
        // Status breakdown
        $statusCounts = [];
        foreach ($salesData as $sale) {
            $status = $sale['status'] ?? 'unknown';
            $statusCounts[$status] = ($statusCounts[$status] ?? 0) + 1;
        }

        // Generate sales table
        $salesHTML = '';
        $rowNum = 1;
        foreach ($salesData as $sale) {
            $status = strtoupper($sale['status'] ?? 'N/A');
            $statusStyle = $status === 'COMPLETED' ? 'background:#e6ffe6;color:#155724;' : 
                          ($status === 'PENDING' ? 'background:#fff3cd;color:#856404;' : 
                          ($status === 'CANCELLED' ? 'background:#f8d7da;color:#721c24;' : ''));
            
            $orNumber = !empty($sale['or_number']) ? $sale['or_number'] : '-';
            $paymentDate = !empty($sale['payment_completed_at']) ? date('M j, Y', strtotime($sale['payment_completed_at'])) : '-';
            
            $salesHTML .= '<tr>
                <td align="center" style="font-size:7pt;">' . $rowNum++ . '</td>
                <td style="font-size:7pt;font-family:monospace;">' . htmlspecialchars($sale['order_number'] ?? 'N/A') . '</td>
                <td style="font-size:7pt;">' . date('M j, Y g:i A', strtotime($sale['order_date'] ?? $sale['created_at'] ?? 'now')) . '</td>
                <td style="font-size:7pt;font-weight:bold;">' . htmlspecialchars($sale['customer_name'] ?? 'Guest') . '</td>
                <td style="font-size:7pt;">' . htmlspecialchars($sale['student_id_number'] ?? 'N/A') . '</td>
                <td style="font-size:7pt;">' . htmlspecialchars($sale['college'] ?? 'N/A') . '</td>
                <td align="right" style="font-size:7pt;font-weight:bold;color:#059669;">PHP ' . number_format(floatval($sale['total_amount'] ?? 0), 2) . '</td>
                <td style="font-size:7pt;">' . htmlspecialchars($sale['payment_method'] ?? 'N/A') . '</td>
                <td style="font-size:7pt;font-family:monospace;">' . $orNumber . '</td>
                <td align="center" style="font-size:7pt;' . $statusStyle . 'padding:2px 4px;border-radius:3px;">' . $status . '</td>
                <td style="font-size:7pt;">' . htmlspecialchars(substr($sale['items'] ?? 'N/A', 0, 35)) . '...</td>
            </tr>';
        }

        return '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Sales Detailed Report</title>
    <style>
        @page { margin: 0.3in; size: 13in 8.5in; }
        body { font-family: Arial, sans-serif; font-size: 8pt; margin: 0; padding: 0; }
        h1 { font-size: 14pt; margin: 0 0 3px 0; color: #1a56db; }
        h2 { font-size: 10pt; margin: 0 0 2px 0; font-weight: normal; color: #374151; }
        h3 { font-size: 9pt; margin: 10px 0 5px 0; color: #1f2937; border-bottom: 1px solid #d1d5db; padding-bottom: 3px; }
        p { margin: 2px 0; font-size: 7pt; color: #6b7280; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #d1d5db; padding: 4px 5px; font-size: 7pt; }
        th { background: linear-gradient(180deg, #f3f4f6 0%, #e5e7eb 100%); font-weight: bold; color: #374151; text-transform: uppercase; font-size: 6pt; }
        .header { text-align: center; margin-bottom: 12px; border-bottom: 2px solid #1a56db; padding-bottom: 8px; }
        .header-logo { font-size: 12pt; font-weight: bold; color: #1a56db; margin-bottom: 2px; }
        .summary { margin-bottom: 12px; background: #f9fafb; border-radius: 4px; padding: 8px; }
        .summary-grid { display: table; width: 100%; table-layout: fixed; }
        .summary-cell { display: table-cell; text-align: center; padding: 8px; border: 1px solid #e5e7eb; background: white; }
        .summary-value { font-size: 14pt; font-weight: bold; color: #1f2937; }
        .summary-label { font-size: 7pt; color: #6b7280; text-transform: uppercase; margin-top: 2px; }
        .revenue-cell { background: linear-gradient(135deg, #059669 0%, #10b981 100%); color: white; }
        .revenue-cell .summary-value { color: white; }
        .revenue-cell .summary-label { color: rgba(255,255,255,0.9); }
        .footer { margin-top: 15px; text-align: center; font-size: 7pt; border-top: 1px solid #d1d5db; padding-top: 8px; color: #6b7280; }
        .footer strong { color: #1a56db; }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-logo">CAMARINES SUR POLYTECHNIC COLLEGES</div>
        <h1>SALES PERFORMANCE REPORT</h1>
        <h2>Production and Auxiliary Services</h2>
        <p>Report Period: ' . $dateRange . ' | Generated: ' . $generatedDate . '</p>
    </div>

    <div class="summary">
        <h3>💰 SALES SUMMARY</h3>
        <div class="summary-grid">
            <div class="summary-cell revenue-cell">
                <div class="summary-value">PHP ' . number_format($totalRevenue, 2) . '</div>
                <div class="summary-label">Total Revenue</div>
            </div>
            <div class="summary-cell">
                <div class="summary-value" style="color:#1a56db;">' . $totalOrders . '</div>
                <div class="summary-label">Total Orders</div>
            </div>
            <div class="summary-cell">
                <div class="summary-value" style="color:#059669;">' . $completedOrders . '</div>
                <div class="summary-label">Completed</div>
            </div>
            <div class="summary-cell">
                <div class="summary-value" style="color:#7c3aed;">PHP ' . number_format($avgOrderValue, 2) . '</div>
                <div class="summary-label">Avg Order Value</div>
            </div>
            <div class="summary-cell">
                <div class="summary-value" style="color:#d97706;">' . $itemsSold . '</div>
                <div class="summary-label">Items Sold</div>
            </div>
        </div>
    </div>

    <h3>📋 DETAILED ORDER RECORDS</h3>
    <table>
        <thead>
            <tr>
                <th width="3%">#</th>
                <th width="10%">Order Number</th>
                <th width="12%">Order Date</th>
                <th width="14%">Customer Name</th>
                <th width="8%">Student ID</th>
                <th width="10%">College</th>
                <th width="8%">Amount</th>
                <th width="8%">Payment</th>
                <th width="8%">OR Number</th>
                <th width="6%">Status</th>
                <th width="13%">Items</th>
            </tr>
        </thead>
        <tbody>' . $salesHTML . '</tbody>
    </table>

    <div class="footer">
        <p><strong>ProdAxSys</strong> - Production and Auxiliary Services Management System</p>
        <p>Camarines Sur Polytechnic Colleges | Sales Management System</p>
        <p>This is a system-generated report. Confidential Document</p>
    </div>
</body>
</html>';
    }
    
    // ================================
    // COMPREHENSIVE CUSTOMER REPORT
    // ================================
    
    /**
     * Generate Detailed Customer Analytics Report
     */
    public function generateCustomerDetailedReport($customerData, $startDate, $endDate)
    {
        try {
            log_message('info', '[PDFSERVICE] Starting Detailed Customer Report generation');
            
            $dompdf = new Dompdf($this->options);
            $html = $this->generateCustomerDetailedHTML($customerData, $startDate, $endDate);
            
            $dompdf->loadHtml($html);
            // 8.5 x 13 inches folio portrait
            $dompdf->setPaper([0, 0, 612, 936], 'portrait');
            $dompdf->render();
            
            $pdfOutput = $dompdf->output();
            $filename = 'CSPC_Customer_Analytics_Report_' . date('Y-m-d_H-i-s') . '.pdf';
            
            return $this->createPDFResponse($pdfOutput, $filename);
            
        } catch (\Exception $e) {
            log_message('error', '[PDFSERVICE] Detailed Customer Report generation failed: ' . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Generate Customer Detailed Report HTML
     */
    private function generateCustomerDetailedHTML($customerData, $startDate, $endDate)
    {
        $generatedDate = date('F j, Y g:i A');
        $dateRange = date('M j, Y', strtotime($startDate)) . ' - ' . date('M j, Y', strtotime($endDate));
        
        $totalCustomers = count($customerData);
        $totalSpent = array_sum(array_column($customerData, 'total_spent'));
        $avgSpent = $totalCustomers > 0 ? $totalSpent / $totalCustomers : 0;
        $totalOrders = array_sum(array_column($customerData, 'total_orders'));
        
        // Customer segments
        $highValue = count(array_filter($customerData, fn($c) => floatval($c['total_spent']) >= 1000));
        $mediumValue = count(array_filter($customerData, fn($c) => floatval($c['total_spent']) >= 500 && floatval($c['total_spent']) < 1000));
        $lowValue = count(array_filter($customerData, fn($c) => floatval($c['total_spent']) > 0 && floatval($c['total_spent']) < 500));
        $noOrders = count(array_filter($customerData, fn($c) => floatval($c['total_spent']) == 0));
        
        // Generate customer table
        $customersHTML = '';
        $rowNum = 1;
        foreach ($customerData as $customer) {
            $segment = $customer['customer_segment'] ?? 'No Orders';
            $segmentStyle = $segment === 'High Value' ? 'background:#e6ffe6;color:#155724;' : 
                           ($segment === 'Medium Value' ? 'background:#cce5ff;color:#004085;' : 
                           ($segment === 'Low Value' ? 'background:#fff3cd;color:#856404;' : 'background:#f8f9fa;color:#6c757d;'));
            
            $customersHTML .= '<tr>
                <td align="center">' . $rowNum++ . '</td>
                <td style="font-weight:bold;">' . htmlspecialchars($customer['customer_name'] ?? 'N/A') . '</td>
                <td style="font-size:8pt;">' . htmlspecialchars($customer['email'] ?? 'N/A') . '</td>
                <td>' . htmlspecialchars($customer['student_id_number'] ?? 'N/A') . '</td>
                <td>' . htmlspecialchars($customer['college'] ?? 'N/A') . '</td>
                <td align="center">' . intval($customer['total_orders'] ?? 0) . '</td>
                <td align="right" style="font-weight:bold;color:#059669;">PHP ' . number_format(floatval($customer['total_spent'] ?? 0), 2) . '</td>
                <td align="right">PHP ' . number_format(floatval($customer['avg_order_value'] ?? 0), 2) . '</td>
                <td style="' . $segmentStyle . 'padding:2px 6px;border-radius:3px;text-align:center;font-size:8pt;">' . $segment . '</td>
                <td>' . ($customer['last_order_date'] ? date('M j, Y', strtotime($customer['last_order_date'])) : 'Never') . '</td>
            </tr>';
        }

        return '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Customer Analytics Report</title>
    <style>
        @page { margin: 0.4in; size: 8.5in 13in; }
        body { font-family: Arial, sans-serif; font-size: 9pt; margin: 0; padding: 0; }
        h1 { font-size: 14pt; margin: 0 0 3px 0; color: #1a56db; }
        h2 { font-size: 10pt; margin: 0 0 2px 0; font-weight: normal; color: #374151; }
        h3 { font-size: 9pt; margin: 12px 0 6px 0; color: #1f2937; border-bottom: 1px solid #d1d5db; padding-bottom: 3px; }
        p { margin: 2px 0; font-size: 8pt; color: #6b7280; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #d1d5db; padding: 5px 6px; font-size: 8pt; }
        th { background: linear-gradient(180deg, #f3f4f6 0%, #e5e7eb 100%); font-weight: bold; color: #374151; text-transform: uppercase; font-size: 7pt; }
        .header { text-align: center; margin-bottom: 15px; border-bottom: 2px solid #1a56db; padding-bottom: 10px; }
        .header-logo { font-size: 12pt; font-weight: bold; color: #1a56db; margin-bottom: 2px; }
        .summary { margin-bottom: 12px; background: #f9fafb; border-radius: 4px; padding: 10px; }
        .summary-grid { display: table; width: 100%; table-layout: fixed; }
        .summary-cell { display: table-cell; text-align: center; padding: 10px; border: 1px solid #e5e7eb; background: white; }
        .summary-value { font-size: 16pt; font-weight: bold; color: #1f2937; }
        .summary-label { font-size: 8pt; color: #6b7280; text-transform: uppercase; margin-top: 3px; }
        .segment-grid { display: table; width: 100%; margin-top: 8px; }
        .segment-cell { display: table-cell; text-align: center; padding: 8px; border: 1px solid #e5e7eb; }
        .segment-value { font-size: 14pt; font-weight: bold; }
        .segment-label { font-size: 7pt; color: #6b7280; }
        .high-value { background: #e6ffe6; }
        .high-value .segment-value { color: #155724; }
        .medium-value { background: #cce5ff; }
        .medium-value .segment-value { color: #004085; }
        .low-value { background: #fff3cd; }
        .low-value .segment-value { color: #856404; }
        .no-orders { background: #f8f9fa; }
        .no-orders .segment-value { color: #6c757d; }
        .footer { margin-top: 15px; text-align: center; font-size: 7pt; border-top: 1px solid #d1d5db; padding-top: 8px; color: #6b7280; }
        .footer strong { color: #1a56db; }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-logo">CAMARINES SUR POLYTECHNIC COLLEGES</div>
        <h1>CUSTOMER ANALYTICS REPORT</h1>
        <h2>Production and Auxiliary Services</h2>
        <p>Report Period: ' . $dateRange . ' | Generated: ' . $generatedDate . '</p>
    </div>

    <div class="summary">
        <h3>👥 CUSTOMER OVERVIEW</h3>
        <div class="summary-grid">
            <div class="summary-cell">
                <div class="summary-value" style="color:#1a56db;">' . $totalCustomers . '</div>
                <div class="summary-label">Total Customers</div>
            </div>
            <div class="summary-cell">
                <div class="summary-value" style="color:#059669;">PHP ' . number_format($totalSpent, 2) . '</div>
                <div class="summary-label">Total Spent</div>
            </div>
            <div class="summary-cell">
                <div class="summary-value" style="color:#7c3aed;">PHP ' . number_format($avgSpent, 2) . '</div>
                <div class="summary-label">Avg per Customer</div>
            </div>
            <div class="summary-cell">
                <div class="summary-value" style="color:#d97706;">' . $totalOrders . '</div>
                <div class="summary-label">Total Orders</div>
            </div>
        </div>
        
        <h3>📊 CUSTOMER SEGMENTS</h3>
        <div class="segment-grid">
            <div class="segment-cell high-value">
                <div class="segment-value">' . $highValue . '</div>
                <div class="segment-label">High Value (>=PHP 1,000)</div>
            </div>
            <div class="segment-cell medium-value">
                <div class="segment-value">' . $mediumValue . '</div>
                <div class="segment-label">Medium Value (PHP 500-999)</div>
            </div>
            <div class="segment-cell low-value">
                <div class="segment-value">' . $lowValue . '</div>
                <div class="segment-label">Low Value (<PHP 500)</div>
            </div>
            <div class="segment-cell no-orders">
                <div class="segment-value">' . $noOrders . '</div>
                <div class="segment-label">No Orders</div>
            </div>
        </div>
    </div>

    <h3>📋 DETAILED CUSTOMER LIST</h3>
    <table>
        <thead>
            <tr>
                <th width="3%">#</th>
                <th width="15%">Customer Name</th>
                <th width="18%">Email</th>
                <th width="10%">Student ID</th>
                <th width="12%">College</th>
                <th width="6%">Orders</th>
                <th width="10%">Total Spent</th>
                <th width="10%">Avg Order</th>
                <th width="8%">Segment</th>
                <th width="8%">Last Order</th>
            </tr>
        </thead>
        <tbody>' . $customersHTML . '</tbody>
    </table>

    <div class="footer">
        <p><strong>ProdAxSys</strong> - Production and Auxiliary Services Management System</p>
        <p>Camarines Sur Polytechnic Colleges | Customer Analytics</p>
        <p>This is a system-generated report. Confidential Document</p>
    </div>
</body>
</html>';
    }
    
    // ================================
    // STUDENT RECEIPTS
    // ================================
    
    /**
     * Generate Student Receipt (for orders)
     */
    public function generateStudentReceipt($orderData, $customerData = null)
    {
        try {
            log_message('info', '[PDFSERVICE] Starting Student Receipt generation');
            
            $dompdf = new Dompdf($this->options);
            $html = $this->generateReceiptHTML($orderData, $customerData);
            
            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();
            
            $pdfOutput = $dompdf->output();
            $filename = 'CSPC_Receipt_' . ($orderData['order_number'] ?? date('Y-m-d_H-i-s')) . '.pdf';
            
            return $this->createPDFResponse($pdfOutput, $filename);
            
        } catch (\Exception $e) {
            log_message('error', '[PDFSERVICE] Student Receipt generation failed: ' . $e->getMessage());
            throw $e;
        }
    }
    
    // ================================
    // HTML GENERATORS - PLAIN 8.5x13 FOLIO
    // ================================
    
    /**
     * Generate Vehicle Pass Report HTML - Plain Tables for 8.5x13 Folio
     */
    private function generateVehiclePassHTMLPlain($applications, $statistics)
    {
        $generatedDate = date('F j, Y g:i A');
        $totalApplications = count($applications);
        $approvalRate = isset($statistics['total_applications']) && $statistics['total_applications'] > 0 
            ? round(($statistics['approved'] / $statistics['total_applications']) * 100, 1) 
            : 0;

        // Generate applications table rows
        $applicationsHTML = '';
        $rowNum = 1;
        foreach ($applications as $app) {
            $applicationsHTML .= '<tr>
                <td align="center">' . $rowNum++ . '</td>
                <td>' . htmlspecialchars($app['Application Number'] ?? '') . '</td>
                <td>' . htmlspecialchars($app['Student Name'] ?? '') . '</td>
                <td>' . htmlspecialchars($app['Student ID'] ?? '') . '</td>
                <td>' . htmlspecialchars($app['Department'] ?? '') . '</td>
                <td>' . htmlspecialchars(($app['Vehicle Manufacturer'] ?? '') . ' ' . ($app['Vehicle Model'] ?? '')) . '</td>
                <td>' . htmlspecialchars($app['Plate Number'] ?? '') . '</td>
                <td align="center">' . htmlspecialchars($app['Status'] ?? '') . '</td>
                <td align="center">' . htmlspecialchars($app['Applied Date'] ?? '') . '</td>
            </tr>';
        }

        return '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Vehicle Pass Applications Report</title>
    <style>
        @page { margin: 0.4in; size: 13in 8.5in; }
        body { font-family: Arial, sans-serif; font-size: 9pt; margin: 0; padding: 0; }
        h1 { font-size: 14pt; margin: 0 0 5px 0; }
        h2 { font-size: 11pt; margin: 0 0 3px 0; font-weight: normal; }
        h3 { font-size: 10pt; margin: 10px 0 5px 0; }
        p { margin: 2px 0; font-size: 8pt; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #000; padding: 4px 6px; font-size: 8pt; }
        th { background-color: #f0f0f0; font-weight: bold; }
        .header { text-align: center; margin-bottom: 15px; border-bottom: 2px solid #000; padding-bottom: 10px; }
        .summary { margin-bottom: 15px; }
        .summary table { width: auto; margin: 0 auto; }
        .summary td { border: 1px solid #000; padding: 8px 15px; text-align: center; }
        .footer { margin-top: 20px; text-align: center; font-size: 8pt; border-top: 1px solid #000; padding-top: 10px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>VEHICLE PASS APPLICATIONS REPORT</h1>
        <h2>Camarines Sur Polytechnic Colleges</h2>
        <h2>Production and Auxiliary Services</h2>
        <p>Generated: ' . $generatedDate . '</p>
    </div>

    <div class="summary">
        <h3>SUMMARY</h3>
        <table>
            <tr>
                <td><strong>Total</strong><br>' . ($statistics['total_applications'] ?? $totalApplications) . '</td>
                <td><strong>Pending</strong><br>' . ($statistics['pending'] ?? 0) . '</td>
                <td><strong>Under Review</strong><br>' . ($statistics['under_review'] ?? 0) . '</td>
                <td><strong>Approved</strong><br>' . ($statistics['approved'] ?? 0) . '</td>
                <td><strong>Rejected</strong><br>' . ($statistics['rejected'] ?? 0) . '</td>
                <td><strong>Approval Rate</strong><br>' . $approvalRate . '%</td>
            </tr>
        </table>
    </div>

    <h3>APPLICATION DETAILS</h3>
    <table>
        <thead>
            <tr>
                <th width="3%">#</th>
                <th width="12%">App Number</th>
                <th width="18%">Student Name</th>
                <th width="10%">Student ID</th>
                <th width="12%">Department</th>
                <th width="15%">Vehicle</th>
                <th width="10%">Plate No.</th>
                <th width="10%">Status</th>
                <th width="10%">Applied</th>
            </tr>
        </thead>
        <tbody>' . $applicationsHTML . '</tbody>
    </table>

    <div class="footer">
        <p><strong>ProdAxSys</strong> - Production and Auxiliary Services System</p>
        <p>Camarines Sur Polytechnic Colleges | Vehicle Pass Management System</p>
        <p>This is a system-generated report.</p>
    </div>
</body>
</html>';
    }

    /**
     * Generate Sales Report HTML - Plain Tables for 8.5x13 Folio
     */
    private function generateSalesHTMLPlain($salesData, $startDate, $endDate)
    {
        $generatedDate = date('F j, Y g:i A');
        $dateRange = date('M j, Y', strtotime($startDate)) . ' - ' . date('M j, Y', strtotime($endDate));
        
        // Calculate totals
        $totalRevenue = array_sum(array_column($salesData, 'total_amount'));
        $totalOrders = count($salesData);
        $avgOrderValue = $totalOrders > 0 ? $totalRevenue / $totalOrders : 0;

        // Generate sales table
        $salesHTML = '';
        $rowNum = 1;
        foreach ($salesData as $sale) {
            $salesHTML .= '<tr>
                <td align="center">' . $rowNum++ . '</td>
                <td>' . htmlspecialchars($sale['order_number'] ?? '') . '</td>
                <td>' . date('M j, Y g:i A', strtotime($sale['order_date'] ?? 'now')) . '</td>
                <td>' . htmlspecialchars($sale['customer_name'] ?? '') . '</td>
                <td>' . htmlspecialchars($sale['college'] ?? 'N/A') . '</td>
                <td align="right">PHP ' . number_format($sale['total_amount'] ?? 0, 2) . '</td>
                <td align="center">' . htmlspecialchars($sale['status'] ?? '') . '</td>
                <td>' . htmlspecialchars(substr($sale['items'] ?? '', 0, 40)) . '...</td>
            </tr>';
        }

        return '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Sales Report</title>
    <style>
        @page { margin: 0.4in; size: 13in 8.5in; }
        body { font-family: Arial, sans-serif; font-size: 9pt; margin: 0; padding: 0; }
        h1 { font-size: 14pt; margin: 0 0 5px 0; }
        h2 { font-size: 11pt; margin: 0 0 3px 0; font-weight: normal; }
        h3 { font-size: 10pt; margin: 10px 0 5px 0; }
        p { margin: 2px 0; font-size: 8pt; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #000; padding: 4px 6px; font-size: 8pt; }
        th { background-color: #f0f0f0; font-weight: bold; }
        .header { text-align: center; margin-bottom: 15px; border-bottom: 2px solid #000; padding-bottom: 10px; }
        .summary { margin-bottom: 15px; }
        .summary table { width: auto; margin: 0 auto; }
        .summary td { border: 1px solid #000; padding: 8px 15px; text-align: center; }
        .footer { margin-top: 20px; text-align: center; font-size: 8pt; border-top: 1px solid #000; padding-top: 10px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>SALES PERFORMANCE REPORT</h1>
        <h2>Camarines Sur Polytechnic Colleges</h2>
        <h2>Production and Auxiliary Services</h2>
        <p>Period: ' . $dateRange . '</p>
        <p>Generated: ' . $generatedDate . '</p>
    </div>

    <div class="summary">
        <h3>SALES SUMMARY</h3>
        <table>
            <tr>
                <td><strong>Total Revenue</strong><br>PHP ' . number_format($totalRevenue, 2) . '</td>
                <td><strong>Total Orders</strong><br>' . $totalOrders . '</td>
                <td><strong>Average Order</strong><br>PHP ' . number_format($avgOrderValue, 2) . '</td>
            </tr>
        </table>
    </div>

    <h3>ORDER DETAILS</h3>
    <table>
        <thead>
            <tr>
                <th width="3%">#</th>
                <th width="12%">Order #</th>
                <th width="15%">Date</th>
                <th width="18%">Customer</th>
                <th width="12%">College</th>
                <th width="12%">Amount</th>
                <th width="10%">Status</th>
                <th width="18%">Items</th>
            </tr>
        </thead>
        <tbody>' . $salesHTML . '</tbody>
    </table>

    <div class="footer">
        <p><strong>ProdAxSys</strong> - Production and Auxiliary Services System</p>
        <p>Camarines Sur Polytechnic Colleges | Sales Management System</p>
    </div>
</body>
</html>';
    }

    /**
     * Generate Financial Report HTML - Plain Tables for 8.5x13 Folio
     */
    private function generateFinancialHTMLPlain($financialData, $startDate, $endDate)
    {
        $generatedDate = date('F j, Y g:i A');
        $dateRange = date('M j, Y', strtotime($startDate)) . ' - ' . date('M j, Y', strtotime($endDate));

        return '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Financial Report</title>
    <style>
        @page { margin: 0.5in; size: 8.5in 13in; }
        body { font-family: Arial, sans-serif; font-size: 10pt; margin: 0; padding: 0; }
        h1 { font-size: 16pt; margin: 0 0 5px 0; }
        h2 { font-size: 12pt; margin: 0 0 3px 0; font-weight: normal; }
        h3 { font-size: 11pt; margin: 15px 0 8px 0; }
        p { margin: 3px 0; font-size: 9pt; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #000; padding: 8px 10px; font-size: 10pt; }
        th { background-color: #f0f0f0; font-weight: bold; }
        .header { text-align: center; margin-bottom: 20px; border-bottom: 2px solid #000; padding-bottom: 15px; }
        .footer { margin-top: 30px; text-align: center; font-size: 9pt; border-top: 1px solid #000; padding-top: 15px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>FINANCIAL PERFORMANCE REPORT</h1>
        <h2>Camarines Sur Polytechnic Colleges</h2>
        <h2>Production and Auxiliary Services</h2>
        <p>Period: ' . $dateRange . '</p>
        <p>Generated: ' . $generatedDate . '</p>
    </div>

    <h3>FINANCIAL OVERVIEW</h3>
    <table>
        <tr>
            <th width="50%">Description</th>
            <th width="50%">Amount</th>
        </tr>
        <tr>
            <td>Total Revenue</td>
            <td align="right"><strong>PHP ' . number_format($financialData['total_revenue'] ?? 0, 2) . '</strong></td>
        </tr>
        <tr>
            <td>Total Orders</td>
            <td align="right">' . number_format($financialData['total_orders'] ?? 0) . '</td>
        </tr>
        <tr>
            <td>Average Order Value</td>
            <td align="right">PHP ' . number_format($financialData['avg_order_value'] ?? 0, 2) . '</td>
        </tr>
    </table>

    <div class="footer">
        <p><strong>ProdAxSys</strong> - Production and Auxiliary Services System</p>
        <p>Camarines Sur Polytechnic Colleges | Financial Management</p>
    </div>
</body>
</html>';
    }

    /**
     * Generate Product Report HTML - Plain Tables for 8.5x13 Folio
     */
    private function generateProductHTMLPlain($productData, $startDate, $endDate)
    {
        $generatedDate = date('F j, Y g:i A');
        $dateRange = date('M j, Y', strtotime($startDate)) . ' - ' . date('M j, Y', strtotime($endDate));
        
        // Generate product table
        $productsHTML = '';
        $rowNum = 1;
        foreach ($productData as $product) {
            $productsHTML .= '<tr>
                <td align="center">' . $rowNum++ . '</td>
                <td>' . htmlspecialchars($product['name'] ?? '') . '</td>
                <td>' . htmlspecialchars($product['category'] ?? 'N/A') . '</td>
                <td align="center">' . ($product['units_sold'] ?? 0) . '</td>
                <td align="right">PHP ' . number_format($product['total_revenue'] ?? 0, 2) . '</td>
                <td align="center">' . ($product['stock'] ?? 0) . '</td>
                <td align="center">' . htmlspecialchars($product['status'] ?? 'Active') . '</td>
            </tr>';
        }

        return '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Product Performance Report</title>
    <style>
        @page { margin: 0.4in; size: 13in 8.5in; }
        body { font-family: Arial, sans-serif; font-size: 9pt; margin: 0; padding: 0; }
        h1 { font-size: 14pt; margin: 0 0 5px 0; }
        h2 { font-size: 11pt; margin: 0 0 3px 0; font-weight: normal; }
        h3 { font-size: 10pt; margin: 10px 0 5px 0; }
        p { margin: 2px 0; font-size: 8pt; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #000; padding: 4px 6px; font-size: 8pt; }
        th { background-color: #f0f0f0; font-weight: bold; }
        .header { text-align: center; margin-bottom: 15px; border-bottom: 2px solid #000; padding-bottom: 10px; }
        .footer { margin-top: 20px; text-align: center; font-size: 8pt; border-top: 1px solid #000; padding-top: 10px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>PRODUCT PERFORMANCE REPORT</h1>
        <h2>Camarines Sur Polytechnic Colleges</h2>
        <h2>Production and Auxiliary Services</h2>
        <p>Period: ' . $dateRange . '</p>
        <p>Generated: ' . $generatedDate . '</p>
    </div>

    <h3>PRODUCT DETAILS</h3>
    <table>
        <thead>
            <tr>
                <th width="5%">#</th>
                <th width="30%">Product Name</th>
                <th width="15%">Category</th>
                <th width="12%">Units Sold</th>
                <th width="15%">Revenue</th>
                <th width="10%">Stock</th>
                <th width="13%">Status</th>
            </tr>
        </thead>
        <tbody>' . $productsHTML . '</tbody>
    </table>

    <div class="footer">
        <p><strong>ProdAxSys</strong> - Production and Auxiliary Services System</p>
        <p>Camarines Sur Polytechnic Colleges | Product Management</p>
    </div>
</body>
</html>';
    }

    /**
     * Generate Profit Analysis Report HTML - Plain Tables for 8.5x13 Folio
     * Updated 2025-12-06-v1: Added variation breakdown display
     * Updated 2025-01-06: Added Selling Price column to match web view
     */
    private function generateProfitAnalysisHTMLPlain($profitData, $startDate, $endDate)
    {
        $generatedDate = date('F j, Y g:i A');
        $dateRange = date('M j, Y', strtotime($startDate)) . ' - ' . date('M j, Y', strtotime($endDate));
        
        $products = $profitData['products'] ?? [];
        $summary = $profitData['summary'] ?? [];
        
        $totalRevenue = $summary['total_revenue'] ?? 0;
        $totalCost = $summary['total_cost'] ?? 0;
        $totalProfit = $summary['total_profit'] ?? 0;
        $profitMargin = $summary['profit_margin'] ?? 0;
        $unitsSold = $summary['units_sold'] ?? 0;
        
        // Filter products with sales and build table
        $productsWithSales = array_filter($products, fn($p) => ($p['units_sold'] ?? 0) > 0);
        
        $productsHTML = '';
        $rowNum = 1;
        foreach ($productsWithSales as $product) {
            $revenue = floatval($product['total_revenue'] ?? 0);
            $cost = floatval($product['total_cost'] ?? 0);
            $profit = floatval($product['total_profit'] ?? 0);
            $margin = floatval($product['profit_margin'] ?? 0);
            $units = intval($product['units_sold'] ?? 0);
            $sellingPrice = floatval($product['selling_price'] ?? 0);
            $costPrice = floatval($product['cost_price'] ?? 0);
            $variationBreakdown = $product['variation_breakdown'] ?? [];
            $hasVariations = !empty($variationBreakdown) && count($variationBreakdown) > 0;
            
            // Product main row
            $productsHTML .= '<tr style="background:#f7f7f7;">
                <td align="center" style="font-weight:bold;">' . $rowNum++ . '</td>
                <td style="font-weight:bold;">' . htmlspecialchars($product['name'] ?? '') . '</td>
                <td>' . htmlspecialchars($product['category'] ?? 'N/A') . '</td>
                <td align="center" style="font-weight:bold;">' . $units . '</td>
                <td align="right" style="color:#0056b3;">PHP ' . number_format($sellingPrice, 2) . '</td>
                <td align="right" style="color:#dc3545;">PHP ' . number_format($costPrice, 2) . '</td>
                <td align="right" style="font-weight:bold;">PHP ' . number_format($revenue, 2) . '</td>
                <td align="right" style="font-weight:bold;">PHP ' . number_format($cost, 2) . '</td>
                <td align="right" style="font-weight:bold;color:#28a745;">PHP ' . number_format($profit, 2) . '</td>
                <td align="center" style="font-weight:bold;">' . number_format($margin, 1) . '%</td>
            </tr>';
            
            // Add variation breakdown rows if available
            if ($hasVariations) {
                foreach ($variationBreakdown as $variation) {
                    $varName = $variation['name'] ?? 'Unknown';
                    $varQty = intval($variation['quantity'] ?? 0);
                    $varUnitPrice = floatval($variation['unit_price'] ?? 0);
                    $varCostPrice = floatval($variation['cost_price'] ?? 0);
                    $varSales = floatval($variation['total_sales'] ?? 0);
                    $varCost = floatval($variation['total_cost'] ?? 0);
                    $varProfit = floatval($variation['profit'] ?? 0);
                    $varMargin = $varSales > 0 ? ($varProfit / $varSales) * 100 : 0;
                    
                    // Only show variations with sales
                    if ($varQty > 0) {
                        $productsHTML .= '<tr style="background:#ffffff;">
                            <td></td>
                            <td style="padding-left:20px;color:#555;font-style:italic;">↳ ' . htmlspecialchars($varName) . '</td>
                            <td style="color:#888;">-</td>
                            <td align="center" style="color:#555;">' . $varQty . '</td>
                            <td align="right" style="color:#0056b3;">PHP ' . number_format($varUnitPrice, 2) . '</td>
                            <td align="right" style="color:#dc3545;">PHP ' . number_format($varCostPrice, 2) . '</td>
                            <td align="right" style="color:#555;">PHP ' . number_format($varSales, 2) . '</td>
                            <td align="right" style="color:#555;">PHP ' . number_format($varCost, 2) . '</td>
                            <td align="right" style="color:#28a745;">PHP ' . number_format($varProfit, 2) . '</td>
                            <td align="center" style="color:#555;">' . number_format($varMargin, 1) . '%</td>
                        </tr>';
                    }
                }
            }
        }

        return '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Profit Analysis Report</title>
    <style>
        @page { margin: 0.4in; size: 13in 8.5in; }
        body { font-family: Arial, sans-serif; font-size: 8pt; margin: 0; padding: 0; }
        h1 { font-size: 14pt; margin: 0 0 5px 0; }
        h2 { font-size: 11pt; margin: 0 0 3px 0; font-weight: normal; }
        h3 { font-size: 10pt; margin: 12px 0 5px 0; }
        p { margin: 2px 0; font-size: 8pt; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #000; padding: 4px 6px; font-size: 7pt; }
        th { background-color: #f0f0f0; font-weight: bold; }
        .header { text-align: center; margin-bottom: 15px; border-bottom: 2px solid #000; padding-bottom: 10px; }
        .summary { margin-bottom: 15px; }
        .summary table { width: auto; margin: 0 auto; }
        .summary td { border: 1px solid #000; padding: 10px 20px; text-align: center; }
        .footer { margin-top: 20px; text-align: center; font-size: 8pt; border-top: 1px solid #000; padding-top: 10px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>PROFIT ANALYSIS REPORT</h1>
        <h2>Camarines Sur Polytechnic Colleges</h2>
        <h2>Production and Auxiliary Services</h2>
        <p>Period: ' . $dateRange . '</p>
        <p>Generated: ' . $generatedDate . '</p>
    </div>

    <div class="summary">
        <h3>PROFIT SUMMARY</h3>
        <table>
            <tr>
                <td><strong>Total Revenue</strong><br>PHP ' . number_format($totalRevenue, 2) . '</td>
                <td><strong>Total Cost</strong><br>PHP ' . number_format($totalCost, 2) . '</td>
                <td><strong>Total Profit</strong><br>PHP ' . number_format($totalProfit, 2) . '</td>
                <td><strong>Profit Margin</strong><br>' . number_format($profitMargin, 1) . '%</td>
                <td><strong>Units Sold</strong><br>' . number_format($unitsSold) . '</td>
            </tr>
        </table>
    </div>

    <h3>PRODUCT PROFIT BREAKDOWN</h3>
    <table>
        <thead>
            <tr>
                <th width="3%">#</th>
                <th width="18%">Product / Variation</th>
                <th width="10%">Category</th>
                <th width="6%">Units</th>
                <th width="10%">Selling Price</th>
                <th width="10%">Cost Price</th>
                <th width="12%">Total Revenue</th>
                <th width="12%">Total Cost</th>
                <th width="10%">Profit</th>
                <th width="9%">Margin</th>
            </tr>
        </thead>
        <tbody>' . $productsHTML . '</tbody>
    </table>

    <div class="footer">
        <p><strong>ProdAxSys</strong> - Production and Auxiliary Services System</p>
        <p>Camarines Sur Polytechnic Colleges | Profit Analysis</p>
    </div>
</body>
</html>';
    }

    // ================================
    // LEGACY HTML GENERATORS (kept for backwards compatibility)
    // ================================
    
    /**
     * Generate Vehicle Pass Report HTML with CSPC Design (Legacy)
     */
    private function generateVehiclePassHTML($applications, $statistics)
    {
        $generatedDate = date('F j, Y \\a\\t g:i A');
        $totalApplications = count($applications);
        $approvalRate = isset($statistics['total_applications']) && $statistics['total_applications'] > 0 
            ? round(($statistics['approved'] / $statistics['total_applications']) * 100, 1) 
            : 0;

        // Generate applications table
        $applicationsHTML = '';
        foreach ($applications as $app) {
            $statusClass = $this->getStatusClass($app['Status']);
            $applicationsHTML .= '<tr>
                <td class="text-sm">' . htmlspecialchars($app['Application Number']) . '</td>
                <td class="text-sm font-medium">' . htmlspecialchars($app['Student Name']) . '</td>
                <td class="text-sm">' . htmlspecialchars($app['Student ID']) . '</td>
                <td class="text-sm">' . htmlspecialchars($app['Department']) . '</td>
                <td class="text-sm">' . htmlspecialchars($app['Vehicle Manufacturer'] . ' ' . $app['Vehicle Model']) . '</td>
                <td class="text-sm font-mono">' . htmlspecialchars($app['Plate Number']) . '</td>
                <td class="text-sm"><span class="' . $statusClass . '">' . htmlspecialchars($app['Status']) . '</span></td>
                <td class="text-xs">' . htmlspecialchars($app['Applied Date']) . '</td>
            </tr>';
        }

        return '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vehicle Pass Applications Report - CSPC</title>
    <style>' . $this->getCSPCBaseCSS() . '</style>
</head>
<body>
    <!-- Header with CSPC Branding -->
    <div class="cspc-header">
        <div class="header-content">
            <h1 class="main-title">Vehicle Pass Applications Report</h1>
            <h2 class="sub-title">Camarines Sur Polytechnic Colleges</h2>
            <p class="generated-date">Generated: ' . $generatedDate . '</p>
        </div>
    </div>

    <!-- Executive Summary -->
    <div class="summary-section">
        <h3 class="section-title">📊 Executive Summary</h3>
        <div class="summary-grid">
            <div class="summary-card total">
                <div class="card-header">Total Applications</div>
                <div class="card-value">' . ($statistics['total_applications'] ?? $totalApplications) . '</div>
            </div>
            <div class="summary-card pending">
                <div class="card-header">Pending</div>
                <div class="card-value">' . ($statistics['pending'] ?? 0) . '</div>
            </div>
            <div class="summary-card review">
                <div class="card-header">Under Review</div>
                <div class="card-value">' . ($statistics['under_review'] ?? 0) . '</div>
            </div>
            <div class="summary-card approved">
                <div class="card-header">Approved</div>
                <div class="card-value">' . ($statistics['approved'] ?? 0) . '</div>
            </div>
            <div class="summary-card rejected">
                <div class="card-header">Rejected</div>
                <div class="card-value">' . ($statistics['rejected'] ?? 0) . '</div>
            </div>
            <div class="summary-card rate">
                <div class="card-header">Approval Rate</div>
                <div class="card-value">' . $approvalRate . '%</div>
            </div>
        </div>
    </div>

    <!-- Applications Table -->
    <div class="table-section">
        <h3 class="section-title">📋 Application Details</h3>
        <div class="table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th width="12%">App Number</th>
                        <th width="18%">Student Name</th>
                        <th width="12%">Student ID</th>
                        <th width="15%">Department</th>
                        <th width="15%">Vehicle</th>
                        <th width="10%">Plate No.</th>
                        <th width="10%">Status</th>
                        <th width="8%">Applied</th>
                    </tr>
                </thead>
                <tbody>' . $applicationsHTML . '</tbody>
            </table>
        </div>
    </div>

    <!-- Footer -->
    <div class="cspc-footer">
        <div class="footer-content">
            <p><strong>ProdAxSys</strong> - Production and Auxiliary Services System</p>
            <p>Camarines Sur Polytechnic Colleges | Vehicle Pass Management System</p>
            <p class="footer-note">This is a system-generated report. For questions, contact the GSU Office.</p>
        </div>
    </div>
</body>
</html>';
    }

    /**
     * Generate Sales Report HTML
     */
    private function generateSalesHTML($salesData, $startDate, $endDate)
    {
        $generatedDate = date('F j, Y \\a\\t g:i A');
        $dateRange = date('M j, Y', strtotime($startDate)) . ' - ' . date('M j, Y', strtotime($endDate));
        
        // Calculate totals
        $totalRevenue = array_sum(array_column($salesData, 'total_amount'));
        $totalOrders = count($salesData);
        $avgOrderValue = $totalOrders > 0 ? $totalRevenue / $totalOrders : 0;

        // Generate sales table
        $salesHTML = '';
        foreach ($salesData as $sale) {
            $statusClass = $this->getStatusClass($sale['status']);
            $salesHTML .= '<tr>
                <td class="text-sm font-mono">' . htmlspecialchars($sale['order_number']) . '</td>
                <td class="text-xs">' . date('M j, Y g:i A', strtotime($sale['order_date'])) . '</td>
                <td class="text-sm">' . htmlspecialchars($sale['customer_name']) . '</td>
                <td class="text-sm">' . htmlspecialchars($sale['college'] ?? 'N/A') . '</td>
                <td class="text-right font-bold">PHP ' . number_format($sale['total_amount'], 2) . '</td>
                <td class="text-sm"><span class="' . $statusClass . '">' . htmlspecialchars($sale['status']) . '</span></td>
                <td class="text-xs">' . htmlspecialchars(substr($sale['items'], 0, 50)) . '...</td>
            </tr>';
        }

        return '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Sales Report - CSPC</title>
    <style>' . $this->getCSPCBaseCSS() . '</style>
</head>
<body>
    <div class="cspc-header">
        <div class="header-content">
            <h1 class="main-title">Sales Performance Report</h1>
            <h2 class="sub-title">Camarines Sur Polytechnic Colleges</h2>
            <p class="date-range">Period: ' . $dateRange . '</p>
            <p class="generated-date">Generated: ' . $generatedDate . '</p>
        </div>
    </div>

    <div class="summary-section">
        <h3 class="section-title">💰 Sales Summary</h3>
        <div class="summary-grid">
            <div class="summary-card total">
                <div class="card-header">Total Revenue</div>
                <div class="card-value">PHP ' . number_format($totalRevenue, 2) . '</div>
            </div>
            <div class="summary-card approved">
                <div class="card-header">Total Orders</div>
                <div class="card-value">' . $totalOrders . '</div>
            </div>
            <div class="summary-card rate">
                <div class="card-header">Average Order</div>
                <div class="card-value">PHP ' . number_format($avgOrderValue, 2) . '</div>
            </div>
        </div>
    </div>

    <div class="table-section">
        <h3 class="section-title">📊 Order Details</h3>
        <div class="table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th width="12%">Order #</th>
                        <th width="15%">Date</th>
                        <th width="20%">Customer</th>
                        <th width="15%">College</th>
                        <th width="12%">Amount</th>
                        <th width="10%">Status</th>
                        <th width="16%">Items</th>
                    </tr>
                </thead>
                <tbody>' . $salesHTML . '</tbody>
            </table>
        </div>
    </div>

    <div class="cspc-footer">
        <div class="footer-content">
            <p><strong>ProdAxSys</strong> - Production and Auxiliary Services System</p>
            <p>Camarines Sur Polytechnic Colleges | Sales Management System</p>
        </div>
    </div>
</body>
</html>';
    }

    /**
     * Generate Financial Report HTML
     */
    private function generateFinancialHTML($financialData, $startDate, $endDate)
    {
        $generatedDate = date('F j, Y \\a\\t g:i A');
        $dateRange = date('M j, Y', strtotime($startDate)) . ' - ' . date('M j, Y', strtotime($endDate));

        return '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Financial Report - CSPC</title>
    <style>' . $this->getCSPCBaseCSS() . '</style>
</head>
<body>
    <div class="cspc-header">
        <div class="header-content">
            <h1 class="main-title">Financial Performance Report</h1>
            <h2 class="sub-title">Camarines Sur Polytechnic Colleges</h2>
            <p class="date-range">Period: ' . $dateRange . '</p>
            <p class="generated-date">Generated: ' . $generatedDate . '</p>
        </div>
    </div>

    <div class="summary-section">
        <h3 class="section-title">💼 Financial Overview</h3>
        <div class="financial-grid">
            <div class="financial-item">
                <div class="item-label">Total Revenue</div>
                <div class="item-value revenue">PHP ' . number_format($financialData['total_revenue'] ?? 0, 2) . '</div>
            </div>
            <div class="financial-item">
                <div class="item-label">Total Orders</div>
                <div class="item-value">PHP ' . number_format($financialData['total_orders'] ?? 0, 2) . '</div>
            </div>
            <div class="financial-item">
                <div class="item-label">Average Order Value</div>
                <div class="item-value">PHP ' . number_format($financialData['avg_order_value'] ?? 0, 2) . '</div>
            </div>
        </div>
    </div>

    <div class="cspc-footer">
        <div class="footer-content">
            <p><strong>ProdAxSys</strong> - Production and Auxiliary Services System</p>
            <p>Camarines Sur Polytechnic Colleges | Financial Management</p>
        </div>
    </div>
</body>
</html>';
    }

    /**
     * Generate Profit Analysis Report HTML with Charts
     */
    private function generateProfitAnalysisHTML($profitData, $startDate, $endDate)
    {
        $generatedDate = date('F j, Y \\a\\t g:i A');
        $dateRange = date('M j, Y', strtotime($startDate)) . ' - ' . date('M j, Y', strtotime($endDate));
        
        $products = $profitData['products'] ?? [];
        $summary = $profitData['summary'] ?? [];
        
        $totalRevenue = $summary['total_revenue'] ?? 0;
        $totalCost = $summary['total_cost'] ?? 0;
        $totalProfit = $summary['total_profit'] ?? 0;
        $profitMargin = $summary['profit_margin'] ?? 0;
        $unitsSold = $summary['units_sold'] ?? 0;
        $completedOrders = $profitData['completed_orders'] ?? 0;
        
        // Calculate profit margin distribution
        $highMargin = count(array_filter($products, fn($p) => ($p['profit_margin'] ?? 0) >= 30));
        $mediumMargin = count(array_filter($products, fn($p) => ($p['profit_margin'] ?? 0) >= 15 && ($p['profit_margin'] ?? 0) < 30));
        $lowMargin = count(array_filter($products, fn($p) => ($p['profit_margin'] ?? 0) < 15));
        
        // Filter products that have sales (units_sold > 0) and get top 10 by profit
        $productsWithSales = array_filter($products, fn($p) => ($p['units_sold'] ?? 0) > 0);
        $topProducts = array_slice($productsWithSales, 0, 10);
        
        // Build Top Products Chart HTML
        $topProductsHTML = '';
        if (count($topProducts) > 0) {
            $topProductsHTML .= '<table class="chart-table">
                <thead>
                    <tr>
                        <th width="35%">Product</th>
                        <th width="10%" class="text-right">Units</th>
                        <th width="18%" class="text-right">Revenue</th>
                        <th width="18%" class="text-right">Cost</th>
                        <th width="19%" class="text-right">Profit</th>
                    </tr>
                </thead>
                <tbody>';
            
            foreach ($topProducts as $product) {
                $revenue = floatval($product['total_revenue'] ?? 0);
                $cost = floatval($product['total_cost'] ?? 0);
                $profit = floatval($product['total_profit'] ?? 0);
                $units = intval($product['units_sold'] ?? 0);
                $maxValue = max($revenue, 1);
                
                $topProductsHTML .= '<tr>
                    <td class="text-sm font-medium">' . htmlspecialchars(substr($product['name'], 0, 25)) . '</td>
                    <td class="text-right text-xs">' . $units . '</td>
                    <td class="text-right text-xs text-primary">&#8369;' . number_format($revenue, 0) . '</td>
                    <td class="text-right text-xs text-danger">&#8369;' . number_format($cost, 0) . '</td>
                    <td class="text-right text-xs font-bold text-success">&#8369;' . number_format($profit, 0) . '</td>
                </tr>
                <tr class="chart-row">
                    <td colspan="5">
                        <div class="bar-container">
                            <div class="bar revenue-bar" style="width: ' . ($maxValue > 0 ? min(100, ($revenue / $maxValue * 100)) : 0) . '%" title="Revenue"></div>
                            <div class="bar cost-bar" style="width: ' . ($maxValue > 0 ? min(100, ($cost / $maxValue * 100)) : 0) . '%" title="Cost"></div>
                            <div class="bar profit-bar" style="width: ' . ($maxValue > 0 ? min(100, ($profit / $maxValue * 100)) : 0) . '%" title="Profit"></div>
                        </div>
                    </td>
                </tr>';
            }
            
            $topProductsHTML .= '</tbody>
            </table>';
        } else {
            $topProductsHTML .= '<div class="no-data">No sales data available for the selected period</div>';
        }
        
        // Build Detailed Product Table HTML
        $detailedTableHTML = '';
        if (count($productsWithSales) > 0) {
            $detailedTableHTML .= '<table class="data-table">
                <thead>
                    <tr>
                        <th width="20%">Product</th>
                        <th width="10%">Category</th>
                        <th width="8%" class="text-right">Cost</th>
                        <th width="8%" class="text-right">Selling</th>
                        <th width="8%" class="text-right">Profit/Unit</th>
                        <th width="7%" class="text-center">Margin</th>
                        <th width="6%" class="text-center">Units</th>
                        <th width="11%" class="text-right">Total Cost</th>
                        <th width="11%" class="text-right">Revenue</th>
                        <th width="11%" class="text-right">Profit</th>
                    </tr>
                </thead>
                <tbody>';
            
            foreach ($productsWithSales as $product) {
                $profitMarginVal = floatval($product['profit_margin'] ?? 0);
                $marginBadge = $profitMarginVal >= 30 ? 'badge-profit-high' : 
                              ($profitMarginVal >= 15 ? 'badge-profit-medium' : 'badge-profit-low');
                
                $detailedTableHTML .= '<tr>
                    <td class="text-xs font-medium">' . htmlspecialchars(substr($product['name'], 0, 25)) . '</td>
                    <td class="text-xs">' . htmlspecialchars(substr($product['category'] ?? 'N/A', 0, 12)) . '</td>
                    <td class="text-right text-xs text-danger">&#8369;' . number_format(floatval($product['cost_price'] ?? 0), 2) . '</td>
                    <td class="text-right text-xs text-primary">&#8369;' . number_format(floatval($product['selling_price'] ?? 0), 2) . '</td>
                    <td class="text-right text-xs text-success">&#8369;' . number_format(floatval($product['profit_per_unit'] ?? 0), 2) . '</td>
                    <td class="text-center"><span class="' . $marginBadge . '">' . number_format($profitMarginVal, 1) . '%</span></td>
                    <td class="text-center text-xs">' . intval($product['units_sold'] ?? 0) . '</td>
                    <td class="text-right text-xs">&#8369;' . number_format(floatval($product['total_cost'] ?? 0), 0) . '</td>
                    <td class="text-right text-xs font-bold">&#8369;' . number_format(floatval($product['total_revenue'] ?? 0), 0) . '</td>
                    <td class="text-right text-xs font-bold text-success">&#8369;' . number_format(floatval($product['total_profit'] ?? 0), 0) . '</td>
                </tr>';
            }
            
            $detailedTableHTML .= '</tbody>
            </table>';
        } else {
            $detailedTableHTML .= '<div class="no-data">No products with sales for the selected period</div>';
        }

        // Build complete HTML
        return '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Profit Analysis - CSPC</title>
    <style>' . $this->getProfitAnalysisCSS() . '</style>
</head>
<body>
    <!-- Header -->
    <div class="cspc-header">
        <div class="header-content">
            <h1 class="main-title">Profit Analysis Report</h1>
            <h2 class="sub-title">Camarines Sur Polytechnic Colleges</h2>
            <p class="date-range">Period: ' . $dateRange . '</p>
            <p class="generated-date">Generated: ' . $generatedDate . '</p>
        </div>
    </div>

    <!-- Financial Summary -->
    <div class="summary-section">
        <h3 class="section-title">💰 Financial Summary</h3>
        <div class="summary-grid">
            <div class="summary-card revenue">
                <div class="card-header">Total Selling Price</div>
                <div class="card-value">PHP ' . number_format($totalRevenue, 2) . '</div>
                <div class="card-footer">' . $completedOrders . ' completed orders</div>
            </div>
            <div class="summary-card cost">
                <div class="card-header">Total Cost Price</div>
                <div class="card-value">PHP ' . number_format($totalCost, 2) . '</div>
                <div class="card-footer">' . $unitsSold . ' units sold</div>
            </div>
            <div class="summary-card profit">
                <div class="card-header">Total Profit</div>
                <div class="card-value">PHP ' . number_format($totalProfit, 2) . '</div>
                <div class="card-footer">' . number_format($profitMargin, 1) . '% margin</div>
            </div>
        </div>
    </div>

    <!-- Profit Margin Distribution -->
    <div class="chart-section">
        <h3 class="section-title">📊 Profit Margin Distribution</h3>
        <div class="margin-distribution">
            <div class="margin-item high">
                <div class="margin-label">High Margin (≥30%)</div>
                <div class="margin-count">' . $highMargin . '</div>
                <div class="margin-bar" style="width: ' . ($highMargin > 0 ? min(100, $highMargin * 10) : 0) . '%"></div>
            </div>
            <div class="margin-item medium">
                <div class="margin-label">Medium Margin (15-30%)</div>
                <div class="margin-count">' . $mediumMargin . '</div>
                <div class="margin-bar" style="width: ' . ($mediumMargin > 0 ? min(100, $mediumMargin * 10) : 0) . '%"></div>
            </div>
            <div class="margin-item low">
                <div class="margin-label">Low Margin (<15%)</div>
                <div class="margin-count">' . $lowMargin . '</div>
                <div class="margin-bar" style="width: ' . ($lowMargin > 0 ? min(100, $lowMargin * 10) : 0) . '%"></div>
            </div>
        </div>
    </div>

    <!-- Top Products Chart -->
    <div class="chart-section">
        <h3 class="section-title">🏆 Top 10 Products by Profit</h3>
        ' . $topProductsHTML . '
    </div>

    <!-- Detailed Product Table -->
    <div class="table-section">
        <h3 class="section-title">📋 Detailed Product Profit Analysis (' . count($productsWithSales) . ' products with sales)</h3>
        <div class="table-container">
            ' . $detailedTableHTML . '
        </div>
    </div>

    <!-- Footer -->
    <div class="cspc-footer">
        <div class="footer-content">
            <p><strong>ProdAxSys</strong> - Production and Auxiliary Services System</p>
            <p>Camarines Sur Polytechnic Colleges | Profit Analysis & Financial Tracking</p>
            <p class="footer-note">This is a confidential financial report. For authorized use only.</p>
        </div>
    </div>
</body>
</html>';
    }
    
    /**
     * Generate Product Report HTML
     */
    private function generateProductHTML($productData, $startDate, $endDate)
    {
        $generatedDate = date('F j, Y \\a\\t g:i A');
        $dateRange = date('M j, Y', strtotime($startDate)) . ' - ' . date('M j, Y', strtotime($endDate));

        $productsHTML = '';
        foreach ($productData as $product) {
            $stockClass = $this->getStockClass($product['stock_status']);
            $productsHTML .= '<tr>
                <td class="text-sm font-medium">' . htmlspecialchars($product['name']) . '</td>
                <td class="text-sm">' . htmlspecialchars($product['category']) . '</td>
                <td class="text-right">PHP ' . number_format($product['price'], 2) . '</td>
                <td class="text-center">' . $product['stock'] . '</td>
                <td class="text-center font-bold">' . $product['total_sold'] . '</td>
                <td class="text-right font-bold">PHP ' . number_format($product['total_revenue'], 2) . '</td>
                <td class="text-sm"><span class="' . $stockClass . '">' . $product['stock_status'] . '</span></td>
            </tr>';
        }

        return '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Product Report - CSPC</title>
    <style>' . $this->getCSPCBaseCSS() . '</style>
</head>
<body>
    <div class="cspc-header">
        <div class="header-content">
            <h1 class="main-title">Product Performance Report</h1>
            <h2 class="sub-title">Camarines Sur Polytechnic Colleges</h2>
            <p class="date-range">Period: ' . $dateRange . '</p>
            <p class="generated-date">Generated: ' . $generatedDate . '</p>
        </div>
    </div>

    <div class="table-section">
        <h3 class="section-title">📦 Product Analysis</h3>
        <div class="table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th width="25%">Product Name</th>
                        <th width="15%">Category</th>
                        <th width="10%">Price</th>
                        <th width="8%">Stock</th>
                        <th width="8%">Sold</th>
                        <th width="12%">Revenue</th>
                        <th width="12%">Status</th>
                    </tr>
                </thead>
                <tbody>' . $productsHTML . '</tbody>
            </table>
        </div>
    </div>

    <div class="cspc-footer">
        <div class="footer-content">
            <p><strong>ProdAxSys</strong> - Production and Auxiliary Services System</p>
            <p>Camarines Sur Polytechnic Colleges | Product Management</p>
        </div>
    </div>
</body>
</html>';
    }

    /**
     * Generate Customer Report HTML
     */
    private function generateCustomerHTML($customerData, $startDate, $endDate)
    {
        $generatedDate = date('F j, Y \\a\\t g:i A');
        $dateRange = date('M j, Y', strtotime($startDate)) . ' - ' . date('M j, Y', strtotime($endDate));

        return '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Customer Report - CSPC</title>
    <style>' . $this->getCSPCBaseCSS() . '</style>
</head>
<body>
    <div class="cspc-header">
        <div class="header-content">
            <h1 class="main-title">Customer Analytics Report</h1>
            <h2 class="sub-title">Camarines Sur Polytechnic Colleges</h2>
            <p class="date-range">Period: ' . $dateRange . '</p>
            <p class="generated-date">Generated: ' . $generatedDate . '</p>
        </div>
    </div>

    <div class="summary-section">
        <h3 class="section-title">👥 Customer Overview</h3>
        <div class="summary-grid">
            <div class="summary-card total">
                <div class="card-header">Total Customers</div>
                <div class="card-value">' . ($customerData['total_customers'] ?? 0) . '</div>
            </div>
            <div class="summary-card approved">
                <div class="card-header">Active Customers</div>
                <div class="card-value">' . ($customerData['active_customers'] ?? 0) . '</div>
            </div>
            <div class="summary-card rate">
                <div class="card-header">Avg Order/Customer</div>
                <div class="card-value">' . number_format($customerData['avg_orders_per_customer'] ?? 0, 1) . '</div>
            </div>
        </div>
    </div>

    <div class="cspc-footer">
        <div class="footer-content">
            <p><strong>ProdAxSys</strong> - Production and Auxiliary Services System</p>
            <p>Camarines Sur Polytechnic Colleges | Customer Management</p>
        </div>
    </div>
</body>
</html>';
    }

    /**
     * Generate Student Receipt HTML (like the original receipt design)
     */
    private function generateReceiptHTML($orderData, $customerData)
    {
        $generatedDate = date('F j, Y g:i A');
        $orderDate = date('M j, Y g:i A', strtotime($orderData['created_at'] ?? 'now'));

        $itemsHTML = '';
        $totalAmount = 0;
        if (isset($orderData['items'])) {
            foreach ($orderData['items'] as $item) {
                $itemTotal = $item['quantity'] * $item['price'];
                $totalAmount += $itemTotal;
                $itemsHTML .= '<tr>
                    <td class="item-name">' . htmlspecialchars($item['product_name']) . '</td>
                    <td class="item-qty">' . $item['quantity'] . '</td>
                    <td class="item-price">PHP ' . number_format($item['price'], 2) . '</td>
                    <td class="item-total">PHP ' . number_format($itemTotal, 2) . '</td>
                </tr>';
            }
        }

        return '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Receipt - ' . ($orderData['order_number'] ?? 'CSPC') . '</title>
    <style>' . $this->getReceiptCSS() . '</style>
</head>
<body>
    <div class="receipt-container">
        <div class="receipt-header">
            <h1 class="receipt-title">ProdAxSys</h1>
            <h2 class="receipt-subtitle">Production and Auxiliary Services</h2>
            <p class="receipt-college">Camarines Sur Polytechnic Colleges</p>
        </div>

        <div class="receipt-info">
            <div class="info-row">
                <span class="info-label">Receipt #:</span>
                <span class="info-value">' . ($orderData['order_number'] ?? 'N/A') . '</span>
            </div>
            <div class="info-row">
                <span class="info-label">Date:</span>
                <span class="info-value">' . $orderDate . '</span>
            </div>
            <div class="info-row">
                <span class="info-label">Customer:</span>
                <span class="info-value">' . htmlspecialchars($customerData['name'] ?? 'Guest') . '</span>
            </div>
            <div class="info-row">
                <span class="info-label">Status:</span>
                <span class="info-value receipt-status">' . strtoupper($orderData['status'] ?? 'PENDING') . '</span>
            </div>
        </div>

        <div class="receipt-items">
            <table class="items-table">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Qty</th>
                        <th>Price</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>' . $itemsHTML . '</tbody>
            </table>
        </div>

        <div class="receipt-total">
            <div class="total-row">
                <span class="total-label">Total Amount:</span>
                <span class="total-value">PHP ' . number_format($orderData['total_amount'] ?? $totalAmount, 2) . '</span>
            </div>
        </div>

        <div class="receipt-footer">
            <p><strong>Thank you for your purchase!</strong></p>
            <p>Keep this receipt for your records</p>
            <p class="footer-note">Generated: ' . $generatedDate . '</p>
        </div>
    </div>
</body>
</html>';
    }

    // ================================
    // CSS STYLES
    // ================================

    /**
     * Get Professional CSPC Base CSS (matching student receipt design)
     */
    private function getCSPCBaseCSS()
    {
        return '
        @page { 
            margin: 10mm; 
            size: A4; 
        }
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body { 
            font-family: "DejaVu Sans", "Arial", sans-serif;
            font-size: 11px;
            line-height: 1.4;
            color: #1a202c;
            background: #ffffff;
        }
        
        /* Header Styling - CSPC Blue Gradient */
        .cspc-header {
            background: linear-gradient(135deg, #0056b3 0%, #007bff 100%);
            color: white;
            padding: 25px;
            text-align: center;
            margin-bottom: 25px;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        .main-title {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 5px;
            letter-spacing: 0.5px;
        }
        .sub-title {
            font-size: 16px;
            margin-bottom: 8px;
            opacity: 0.95;
            font-weight: 500;
        }
        .date-range {
            font-size: 13px;
            margin-bottom: 5px;
            opacity: 0.9;
            font-weight: 500;
        }
        .generated-date {
            font-size: 11px;
            opacity: 0.8;
        }
        
        /* Summary Section */
        .summary-section {
            margin-bottom: 25px;
            background: #f8f9fa;
            border-radius: 8px;
            padding: 20px;
        }
        .section-title {
            font-size: 16px;
            font-weight: bold;
            color: #2d3748;
            margin-bottom: 15px;
            padding-bottom: 5px;
            border-bottom: 2px solid #0056b3;
        }
        .summary-grid {
            display: table;
            width: 100%;
            table-layout: fixed;
        }
        .summary-card {
            display: table-cell;
            padding: 12px;
            text-align: center;
            border: 1px solid #e2e8f0;
            background: white;
            vertical-align: top;
        }
        .summary-card:first-child { border-radius: 6px 0 0 6px; }
        .summary-card:last-child { border-radius: 0 6px 6px 0; }
        .card-header {
            font-size: 10px;
            color: #64748b;
            margin-bottom: 5px;
            font-weight: 500;
        }
        .card-value {
            font-size: 18px;
            font-weight: bold;
            color: #1a202c;
        }
        .summary-card.total .card-value { color: #0056b3; }
        .summary-card.pending .card-value { color: #d69e2e; }
        .summary-card.review .card-value { color: #3182ce; }
        .summary-card.approved .card-value { color: #38a169; }
        .summary-card.rejected .card-value { color: #e53e3e; }
        .summary-card.rate .card-value { color: #805ad5; }
        
        /* Table Section */
        .table-section {
            margin-bottom: 25px;
        }
        .table-container {
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10px;
        }
        .data-table th {
            background: linear-gradient(135deg, #edf2f7 0%, #e2e8f0 100%);
            color: #2d3748;
            padding: 10px 8px;
            text-align: left;
            font-weight: bold;
            font-size: 9px;
            border-bottom: 2px solid #cbd5e0;
        }
        .data-table td {
            padding: 8px;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: top;
        }
        .data-table tbody tr:nth-child(even) {
            background: #f7fafc;
        }
        .data-table tbody tr:hover {
            background: #edf2f7;
        }
        
        /* Status Badges */
        .status-pending { 
            background: #fef5e7; 
            color: #744210; 
            padding: 2px 6px; 
            border-radius: 12px; 
            font-size: 8px;
            font-weight: bold;
        }
        .status-under-review { 
            background: #ebf4ff; 
            color: #2c5282; 
            padding: 2px 6px; 
            border-radius: 12px; 
            font-size: 8px;
            font-weight: bold;
        }
        .status-approved, .status-completed, .status-confirmed, .status-ready { 
            background: #f0fff4; 
            color: #22543d; 
            padding: 2px 6px; 
            border-radius: 12px; 
            font-size: 8px;
            font-weight: bold;
        }
        .status-rejected, .status-cancelled { 
            background: #fed7d7; 
            color: #742a2a; 
            padding: 2px 6px; 
            border-radius: 12px; 
            font-size: 8px;
            font-weight: bold;
        }
        
        /* Stock Status */
        .stock-out { 
            background: #fed7d7; 
            color: #742a2a; 
            padding: 2px 6px; 
            border-radius: 12px; 
            font-size: 8px;
            font-weight: bold;
        }
        .stock-low { 
            background: #fef5e7; 
            color: #744210; 
            padding: 2px 6px; 
            border-radius: 12px; 
            font-size: 8px;
            font-weight: bold;
        }
        .stock-moderate { 
            background: #ebf4ff; 
            color: #2c5282; 
            padding: 2px 6px; 
            border-radius: 12px; 
            font-size: 8px;
            font-weight: bold;
        }
        .stock-good { 
            background: #f0fff4; 
            color: #22543d; 
            padding: 2px 6px; 
            border-radius: 12px; 
            font-size: 8px;
            font-weight: bold;
        }
        
        /* Financial Styling */
        .financial-grid {
            display: table;
            width: 100%;
        }
        .financial-item {
            display: table-row;
        }
        .item-label {
            display: table-cell;
            padding: 10px;
            font-weight: 500;
            color: #4a5568;
            border-bottom: 1px solid #e2e8f0;
        }
        .item-value {
            display: table-cell;
            padding: 10px;
            font-weight: bold;
            text-align: right;
            border-bottom: 1px solid #e2e8f0;
        }
        .item-value.revenue {
            color: #38a169;
            font-size: 14px;
        }
        
        /* Typography Helpers */
        .text-xs { font-size: 9px; }
        .text-sm { font-size: 10px; }
        .font-mono { font-family: "Courier New", monospace; }
        .font-medium { font-weight: 500; }
        .font-bold { font-weight: bold; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        
        /* Footer */
        .cspc-footer {
            margin-top: 30px;
            padding: 20px;
            background: linear-gradient(135deg, #edf2f7 0%, #e2e8f0 100%);
            border-radius: 8px;
            text-align: center;
        }
        .footer-content p {
            margin: 3px 0;
            color: #4a5568;
        }
        .footer-content p:first-child {
            font-weight: bold;
            color: #2d3748;
        }
        .footer-note {
            font-size: 9px;
            color: #718096;
            margin-top: 8px;
        }
        ';
    }

    /**
     * Get Profit Analysis CSS for 8.5x11 Letter Size
     */
    private function getProfitAnalysisCSS()
    {
        return '
        @page { 
            margin: 0.4in 0.5in; 
            size: 8.5in 11in; 
        }
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body { 
            font-family: "DejaVu Sans", "Arial", sans-serif;
            font-size: 8px;
            line-height: 1.2;
            color: #1a202c;
            background: #ffffff;
        }
        
        /* Header */
        .cspc-header {
            background: linear-gradient(135deg, #0056b3 0%, #007bff 100%);
            color: white;
            padding: 10px;
            text-align: center;
            margin-bottom: 10px;
            border-radius: 4px;
        }
        .main-title {
            font-size: 16px;
            font-weight: bold;
            margin-bottom: 2px;
        }
        .sub-title {
            font-size: 11px;
            margin-bottom: 3px;
            opacity: 0.95;
        }
        .date-range {
            font-size: 9px;
            margin-bottom: 2px;
            font-weight: 500;
        }
        .generated-date {
            font-size: 7px;
            opacity: 0.8;
        }
        
        /* Summary Section */
        .summary-section {
            margin-bottom: 10px;
        }
        .section-title {
            font-size: 11px;
            font-weight: bold;
            color: #2d3748;
            margin-bottom: 6px;
            padding-bottom: 2px;
            border-bottom: 2px solid #0056b3;
        }
        .summary-grid {
            display: table;
            width: 100%;
        }
        .summary-card {
            display: table-cell;
            padding: 8px;
            text-align: center;
            border: 1px solid #e2e8f0;
            background: #f8f9fa;
        }
        .summary-card.revenue { background: #e6f3ff; }
        .summary-card.cost { background: #ffe6e6; }
        .summary-card.profit { background: #e6ffe6; }
        .card-header {
            font-size: 7px;
            color: #64748b;
            margin-bottom: 3px;
            font-weight: 500;
        }
        .card-value {
            font-size: 13px;
            font-weight: bold;
        }
        .summary-card.revenue .card-value { color: #0056b3; }
        .summary-card.cost .card-value { color: #dc3545; }
        .summary-card.profit .card-value { color: #28a745; }
        .card-footer {
            font-size: 6px;
            color: #718096;
            margin-top: 2px;
        }
        
        /* Chart Section */
        .chart-section {
            margin-bottom: 10px;
            background: #f8f9fa;
            padding: 8px;
            border-radius: 4px;
            page-break-inside: avoid;
        }
        .margin-distribution {
            margin-top: 5px;
        }
        .margin-item {
            margin-bottom: 6px;
            position: relative;
        }
        .margin-label {
            font-size: 7px;
            font-weight: 500;
            margin-bottom: 2px;
        }
        .margin-count {
            font-size: 11px;
            font-weight: bold;
            margin-bottom: 2px;
        }
        .margin-item.high .margin-count { color: #28a745; }
        .margin-item.medium .margin-count { color: #fd7e14; }
        .margin-item.low .margin-count { color: #dc3545; }
        .margin-bar {
            height: 10px;
            border-radius: 5px;
        }
        .margin-item.high .margin-bar { background: #28a745; }
        .margin-item.medium .margin-bar { background: #fd7e14; }
        .margin-item.low .margin-bar { background: #dc3545; }
        
        /* Chart Table */
        .chart-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 7px;
        }
        .chart-table th {
            background: #edf2f7;
            padding: 4px 3px;
            text-align: left;
            font-weight: bold;
            border-bottom: 2px solid #cbd5e0;
            font-size: 7px;
        }
        .chart-table td {
            padding: 3px 2px;
        }
        .chart-row td {
            padding: 1px 2px 4px 2px;
        }
        .bar-container {
            height: 6px;
            position: relative;
            display: flex;
            gap: 1px;
            background: #e2e8f0;
            border-radius: 3px;
            overflow: hidden;
        }
        .bar {
            height: 100%;
        }
        .revenue-bar { background: #0056b3; }
        .cost-bar { background: #dc3545; }
        .profit-bar { background: #28a745; }
        
        /* Table Section */
        .table-section {
            margin-bottom: 10px;
            page-break-inside: avoid;
        }
        .table-container {
            max-height: 280px;
            overflow: hidden;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 6px;
        }
        .data-table th {
            background: #edf2f7;
            color: #2d3748;
            padding: 3px 2px;
            text-align: left;
            font-weight: bold;
            border-bottom: 2px solid #cbd5e0;
            font-size: 6px;
        }
        .data-table td {
            padding: 2px 2px;
            border-bottom: 1px solid #e2e8f0;
        }
        .data-table tbody tr:nth-child(even) {
            background: #f7fafc;
        }
        
        /* Badges */
        .badge-profit-high { 
            background: #28a745;
            color: white;
            padding: 1px 3px;
            border-radius: 6px;
            font-size: 6px;
            font-weight: bold;
        }
        .badge-profit-medium { 
            background: #fd7e14;
            color: white;
            padding: 1px 3px;
            border-radius: 6px;
            font-size: 6px;
            font-weight: bold;
        }
        .badge-profit-low { 
            background: #dc3545;
            color: white;
            padding: 1px 3px;
            border-radius: 6px;
            font-size: 6px;
            font-weight: bold;
        }
        
        /* Typography */
        .text-xs { font-size: 6px; }
        .text-sm { font-size: 7px; }
        .font-medium { font-weight: 500; }
        .font-bold { font-weight: bold; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-primary { color: #0056b3; }
        .text-danger { color: #dc3545; }
        .text-success { color: #28a745; }
        
        /* No Data Message */
        .no-data {
            text-align: center;
            padding: 20px;
            color: #718096;
            font-size: 9px;
            background: #f7fafc;
            border-radius: 4px;
        }
        
        /* Footer */
        .cspc-footer {
            margin-top: 10px;
            padding: 8px;
            background: #edf2f7;
            border-radius: 4px;
            text-align: center;
        }
        .footer-content p {
            margin: 1px 0;
            color: #4a5568;
            font-size: 7px;
        }
        .footer-content p:first-child {
            font-weight: bold;
            color: #2d3748;
        }
        .footer-note {
            font-size: 6px;
            color: #718096;
            margin-top: 3px;
        }
        ';
    }
    
    /**
     * Get Receipt CSS (matching student receipt design)
     */
    private function getReceiptCSS()
    {
        return '
        @page { 
            margin: 15mm; 
            size: A4 portrait; 
        }
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body { 
            font-family: "DejaVu Sans", "Arial", sans-serif;
            font-size: 12px;
            line-height: 1.4;
            color: #1a202c;
        }
        .receipt-container {
            max-width: 400px;
            margin: 0 auto;
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            overflow: hidden;
        }
        .receipt-header {
            background: linear-gradient(135deg, #0056b3 0%, #007bff 100%);
            color: white;
            padding: 20px;
            text-align: center;
        }
        .receipt-title {
            font-size: 20px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        .receipt-subtitle {
            font-size: 14px;
            margin-bottom: 5px;
            opacity: 0.9;
        }
        .receipt-college {
            font-size: 11px;
            opacity: 0.8;
        }
        .receipt-info {
            padding: 15px;
            background: #f8f9fa;
        }
        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
        }
        .info-label {
            font-weight: 500;
            color: #4a5568;
        }
        .info-value {
            font-weight: bold;
            color: #2d3748;
        }
        .receipt-status {
            color: #38a169 !important;
        }
        .receipt-items {
            padding: 15px;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11px;
        }
        .items-table th {
            background: #edf2f7;
            padding: 8px 5px;
            text-align: left;
            font-weight: bold;
            border-bottom: 2px solid #cbd5e0;
        }
        .items-table td {
            padding: 6px 5px;
            border-bottom: 1px solid #e2e8f0;
        }
        .item-qty, .item-price, .item-total {
            text-align: right;
        }
        .receipt-total {
            padding: 15px;
            background: #f8f9fa;
            border-top: 2px solid #0056b3;
        }
        .total-row {
            display: flex;
            justify-content: space-between;
            font-size: 14px;
        }
        .total-label {
            font-weight: bold;
            color: #2d3748;
        }
        .total-value {
            font-weight: bold;
            color: #0056b3;
            font-size: 16px;
        }
        .receipt-footer {
            padding: 15px;
            text-align: center;
            background: #edf2f7;
        }
        .receipt-footer p {
            margin: 3px 0;
            color: #4a5568;
        }
        .receipt-footer p:first-child {
            font-weight: bold;
            color: #2d3748;
        }
        .footer-note {
            font-size: 9px;
            color: #718096;
            margin-top: 8px;
        }
        ';
    }

    // ================================
    // UTILITY METHODS
    // ================================

    /**
     * Get status CSS class based on status value
     */
    private function getStatusClass($status)
    {
        $statusLower = strtolower(str_replace(' ', '-', $status));
        return 'status-' . $statusLower;
    }

    /**
     * Get stock status CSS class
     */
    private function getStockClass($stockStatus)
    {
        $statusMap = [
            'OUT OF STOCK' => 'stock-out',
            'LOW STOCK' => 'stock-low', 
            'MODERATE STOCK' => 'stock-moderate',
            'GOOD STOCK' => 'stock-good'
        ];
        return $statusMap[$stockStatus] ?? 'stock-good';
    }

    // ================================
    // PRODUCT SALES BILLING REPORT (MNM Format)
    // ================================
    
    /**
     * Generate Product Sales Billing Report - MNM Garments Format
     * Groups products by category with: Period, Collection, Sales, Cost of Goods, Profit
     */
    public function generateProductSalesBillingReport($billingData, $startDate, $endDate)
    {
        try {
            log_message('info', '[PDFSERVICE] Starting Product Sales Billing Report generation');
            
            $dompdf = new Dompdf($this->options);
            $html = $this->generateProductSalesBillingHTML($billingData, $startDate, $endDate);
            
            $dompdf->loadHtml($html);
            // A4 portrait for billing report format
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();
            
            $pdfOutput = $dompdf->output();
            $filename = 'CSPC_Product_Sales_Billing_' . date('Y-m-d_His') . '.pdf';
            
            return $this->createPDFResponse($pdfOutput, $filename);
            
        } catch (\Exception $e) {
            log_message('error', '[PDFSERVICE] Product Sales Billing Report generation failed: ' . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Generate Product Sales Billing Report HTML (MNM Garments Format)
     * EXACT MATCH to the screenshot: Period | Total Collection | Total Sales | Cost of Goods | Profit | Remarks
     * "DUE TO MNM GARMENTS" = Cost of Goods (what's owed to supplier)
     */
    private function generateProductSalesBillingHTML($billingData, $startDate, $endDate)
    {
        $generatedDate = date('F j, Y g:i A');
        $periodStr = date('F', strtotime($startDate)) . ' to ' . date('F j, Y', strtotime($endDate));
        
        // Group data by category
        $categories = $billingData['categories'] ?? [];
        $grandTotals = $billingData['grand_totals'] ?? [
            'collection' => 0,
            'sales' => 0,
            'cost' => 0,
            'profit' => 0
        ];
        
        log_message('debug', '[PDFSERVICE] Billing data categories: ' . json_encode(array_keys($categories)));
        
        // Build HTML for each category section matching exact screenshot format
        $sectionsHTML = '';
        $sectionLetter = 'A';
        
        foreach ($categories as $category) {
            $categoryName = htmlspecialchars($category['name'] ?? 'Uncategorized');
            $sectionsHTML .= $this->generateMNMBillingSection(
                $sectionLetter,
                $categoryName,
                $category,
                $periodStr
            );
            $sectionLetter++;
        }
        
        // Grand totals section - shows TOTAL profit (revenue for PAXS)
        $grandTotalHTML = '
        <div class="grand-total-section">
            <table class="summary-table">
                <tr class="grand-total-row">
                    <td colspan="4" class="grand-total-label">GRAND TOTAL DUE TO PAXS FOR THIS BILLING</td>
                    <td class="grand-total-value">Php ' . number_format($grandTotals['profit'], 2) . '</td>
                </tr>
            </table>
        </div>';

        return '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Product Sales Billing Report</title>
    <style>
        @page { margin: 0.5in; }
        body { 
            font-family: Arial, sans-serif; 
            font-size: 10pt; 
            margin: 0; 
            padding: 0;
            color: #1a1a1a;
            background: #fff;
        }
        
        .header {
            text-align: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 3px solid #1a365d;
        }
        .header-logo {
            font-size: 14pt;
            font-weight: bold;
            color: #1a365d;
            margin-bottom: 5px;
        }
        .header-title {
            font-size: 16pt;
            font-weight: bold;
            color: #2d3748;
            margin: 5px 0;
        }
        .header-subtitle {
            font-size: 10pt;
            color: #4a5568;
        }
        
        .section {
            margin-bottom: 25px;
            page-break-inside: avoid;
        }
        .section-header {
            background-color: #e2e8f0;
            color: #1a365d;
            padding: 10px 12px;
            font-weight: bold;
            font-size: 12pt;
            border-left: 4px solid #1a365d;
            border-bottom: 2px solid #1a365d;
        }
        
        .billing-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 0;
        }
        .billing-table th {
            background: #edf2f7;
            border: 1px solid #cbd5e0;
            padding: 8px 10px;
            font-size: 8pt;
            font-weight: bold;
            color: #2d3748;
            text-align: center;
        }
        .billing-table td {
            border: 1px solid #cbd5e0;
            padding: 8px 10px;
            font-size: 9pt;
        }
        .billing-table .period-col { width: 16%; }
        .billing-table .product-col { width: 16%; font-weight: 500; }
        .billing-table .collection-col { width: 14%; text-align: right; }
        .billing-table .sales-col { width: 12%; text-align: center; }
        .billing-table .sales-amount-col { width: 12%; text-align: right; }
        .billing-table .cost-col { width: 14%; text-align: right; }
        .billing-table .profit-col { width: 12%; text-align: right; }
        .billing-table .remarks-col { width: 10%; text-align: center; }
        
        .billing-table .total-row {
            background: #f7fafc;
            font-weight: bold;
        }
        .billing-table .total-row td {
            border-top: 2px solid #4a5568;
        }
        
        .due-row {
            background: linear-gradient(180deg, #c53030 0%, #9b2c2c 100%);
            color: white;
        }
        .due-row td {
            font-weight: bold;
            padding: 10px;
            font-size: 10pt;
        }
        
        .placeholder-row td {
            color: #a0aec0;
            font-style: italic;
        }
        
        /* Variation table styles (Male/Female columns) */
        .variation-table th.sub-header {
            background: #e2e8f0;
            font-size: 8pt;
        }
        .variation-table .male-col { background: #ebf8ff; }
        .variation-table .female-col { background: #fef3f8; }
        
        .summary-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .grand-total-section {
            margin-top: 30px;
            page-break-inside: avoid;
        }
        .grand-total-row {
            background: linear-gradient(180deg, #1a365d 0%, #2a4365 100%);
            color: white;
        }
        .grand-total-row td {
            padding: 12px 15px;
            font-size: 11pt;
            font-weight: bold;
            border: none;
        }
        .grand-total-label {
            text-align: left;
        }
        .grand-total-value {
            text-align: right;
            font-size: 14pt;
        }
        
        .footer {
            margin-top: 30px;
            text-align: center;
            font-size: 8pt;
            color: #718096;
            border-top: 1px solid #e2e8f0;
            padding-top: 15px;
        }
        .footer strong {
            color: #1a365d;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-logo">CAMARINES SUR POLYTECHNIC COLLEGES</div>
        <div class="header-title">PRODUCT SALES BILLING REPORT</div>
        <div class="header-subtitle">Production and Auxiliary Services (PAXS)</div>
        <div class="header-subtitle">Report Period: ' . $periodStr . '</div>
    </div>
    
    ' . $sectionsHTML . '
    
    ' . $grandTotalHTML . '
    
    <div class="footer">
        <p><strong>ProdAxSys</strong> - Production and Auxiliary Services Management System</p>
        <p>Generated: ' . $generatedDate . ' | Camarines Sur Polytechnic Colleges</p>
        <p>This is a system-generated billing report for internal use only.</p>
    </div>
</body>
</html>';
    }
    
    /**
     * Generate billing section based on whether product has variations or not
     * - WITH variations: Split columns by variation (Male/Female format) - max 2 per row
     * - WITHOUT variations: Simple format (Period | Collection | Sales | Cost | Profit | Remarks)
     */
    private function generateMNMBillingSection($letter, $categoryName, $category, $periodStr)
    {
        $variations = $category['variations'] ?? [];
        $hasVariations = !empty($variations) && count($variations) > 0;
        
        if ($hasVariations) {
            return $this->generateVariationBillingSection($letter, $categoryName, $category, $periodStr);
        } else {
            return $this->generateSimpleBillingSection($letter, $categoryName, $category, $periodStr);
        }
    }
    
    /**
     * Generate billing section for products WITH variations (Male/Female columns)
     * If more than 2 variations, splits into multiple tables (2 variations per table)
     * Example: 4 variations → 2 tables under same section letter
     */
    private function generateVariationBillingSection($letter, $categoryName, $category, $periodStr)
    {
        $variations = $category['variations'] ?? [];
        $totalCollection = floatval($category['total_collection'] ?? 0);
        $totalCost = floatval($category['total_cost'] ?? 0);
        
        // Split variations into chunks of 2
        $variationChunks = array_chunk($variations, 2);
        $sectionsHTML = '';
        $isFirstChunk = true;
        
        foreach ($variationChunks as $chunkIndex => $chunk) {
            // Calculate totals for this chunk
            $chunkTotalSales = 0;
            $chunkTotalCost = 0;
            $chunkTotalProfit = 0;
            
            foreach ($chunk as $var) {
                $chunkTotalSales += floatval($var['total_sales'] ?? 0);
                $chunkTotalCost += floatval($var['total_cost'] ?? 0);
                $chunkTotalProfit += floatval($var['total_profit'] ?? 0);
            }
            
            // Section header - only show letter on first chunk
            $sectionTitle = $isFirstChunk 
                ? $letter . '. For ' . $categoryName . ':'
                : $categoryName . ' (continued):';
            
            // Build variation headers
            $var1 = $chunk[0] ?? null;
            $var2 = $chunk[1] ?? null;
            
            $var1Name = $var1 ? htmlspecialchars($var1['name'] ?? 'Variation 1') : '';
            $var2Name = $var2 ? htmlspecialchars($var2['name'] ?? '') : '';
            $var1Cost = $var1 ? floatval($var1['cost_price'] ?? 0) : 0;
            $var2Cost = $var2 ? floatval($var2['cost_price'] ?? 0) : 0;
            
            // Determine column count based on variations in chunk
            $hasSecondVar = !empty($var2);
            $colSpan = $hasSecondVar ? 8 : 5;
            
            // Build header row
            $headerHTML = '
            <tr>
                <th rowspan="2" style="width:12%;vertical-align:middle;">MONTH</th>
                <th rowspan="2" style="width:12%;vertical-align:middle;text-align:center;">Total<br>Collection</th>
                <th colspan="' . ($hasSecondVar ? '2' : '1') . '" style="text-align:center;">Total Sales based on<br>released items</th>
                <th colspan="' . ($hasSecondVar ? '2' : '1') . '" style="text-align:center;">Cost of Goods based on<br>Sales/Released</th>
                <th colspan="' . ($hasSecondVar ? '2' : '1') . '" style="text-align:center;">Profit</th>
            </tr>
            <tr>
                <th style="text-align:center;background:#ebf8ff;">' . $var1Name . '</th>';
            
            if ($hasSecondVar) {
                $headerHTML .= '
                <th style="text-align:center;background:#fef3f8;">' . $var2Name . '</th>';
            }
            
            $headerHTML .= '
                <th style="text-align:center;background:#ebf8ff;">' . $var1Name . '<br>(' . number_format($var1Cost, 0) . ')</th>';
            
            if ($hasSecondVar) {
                $headerHTML .= '
                <th style="text-align:center;background:#fef3f8;">' . $var2Name . '<br>(' . number_format($var2Cost, 0) . ')</th>';
            }
            
            $headerHTML .= '
                <th style="text-align:center;background:#ebf8ff;">' . $var1Name . '</th>';
            
            if ($hasSecondVar) {
                $headerHTML .= '
                <th style="text-align:center;background:#fef3f8;">' . $var2Name . '</th>';
            }
            
            $headerHTML .= '</tr>';
            
            // Data values - support both naming conventions (total_sales OR sales)
            $var1Sales = $var1 ? floatval($var1['total_sales'] ?? $var1['sales'] ?? 0) : 0;
            $var2Sales = $var2 ? floatval($var2['total_sales'] ?? $var2['sales'] ?? 0) : 0;
            $var1TotalCost = $var1 ? floatval($var1['total_cost'] ?? $var1['cost'] ?? 0) : 0;
            $var2TotalCost = $var2 ? floatval($var2['total_cost'] ?? $var2['cost'] ?? 0) : 0;
            $var1Profit = $var1 ? floatval($var1['total_profit'] ?? $var1['profit'] ?? 0) : 0;
            $var2Profit = $var2 ? floatval($var2['total_profit'] ?? $var2['profit'] ?? 0) : 0;
            
            // Use chunk collection for first chunk, 0 for subsequent
            $displayCollection = $isFirstChunk ? $totalCollection : 0;
            
            // Data row
            $dataRowHTML = '
            <tr>
                <td>' . $periodStr . '</td>
                <td style="text-align:right;">' . number_format($displayCollection, 2) . '</td>
                <td style="text-align:right;background:#ebf8ff;">' . number_format($var1Sales, 2) . '</td>';
            
            if ($hasSecondVar) {
                $dataRowHTML .= '
                <td style="text-align:right;background:#fef3f8;">' . number_format($var2Sales, 2) . '</td>';
            }
            
            $dataRowHTML .= '
                <td style="text-align:right;background:#ebf8ff;">' . number_format($var1TotalCost, 2) . '</td>';
            
            if ($hasSecondVar) {
                $dataRowHTML .= '
                <td style="text-align:right;background:#fef3f8;">' . number_format($var2TotalCost, 2) . '</td>';
            }
            
            $dataRowHTML .= '
                <td style="text-align:right;background:#ebf8ff;">' . number_format($var1Profit, 2) . '</td>';
            
            if ($hasSecondVar) {
                $dataRowHTML .= '
                <td style="text-align:right;background:#fef3f8;">' . number_format($var2Profit, 2) . '</td>';
            }
            
            $dataRowHTML .= '</tr>';
            
            // Placeholder row
            $dataRowHTML .= '
            <tr class="placeholder-row">
                <td style="font-style:italic;color:#a0aec0;">X-X-X-X</td>
                <td colspan="' . ($hasSecondVar ? '7' : '4') . '"></td>
            </tr>';
            
            // Total row with highlighted cells
            $totalRowHTML = '
            <tr class="total-row">
                <td><strong>TOTAL:</strong></td>
                <td style="text-align:right;font-weight:bold;">' . number_format($displayCollection, 2) . '</td>
                <td style="text-align:right;font-weight:bold;background:#ebf8ff;">' . number_format($var1Sales, 2) . '</td>';
            
            if ($hasSecondVar) {
                $totalRowHTML .= '
                <td style="text-align:right;font-weight:bold;background:#fef3f8;">' . number_format($var2Sales, 2) . '</td>';
            }
            
            // Cost cells with orange/highlight background
            $totalRowHTML .= '
                <td style="text-align:right;font-weight:bold;background:#f6ad55;color:#744210;">' . number_format($var1TotalCost, 2) . '</td>';
            
            if ($hasSecondVar) {
                $totalRowHTML .= '
                <td style="text-align:right;font-weight:bold;background:#fc8181;color:#742a2a;">' . number_format($var2TotalCost, 2) . '</td>';
            }
            
            $totalRowHTML .= '
                <td style="text-align:right;font-weight:bold;background:#ebf8ff;">' . number_format($var1Profit, 2) . '</td>';
            
            if ($hasSecondVar) {
                $totalRowHTML .= '
                <td style="text-align:right;font-weight:bold;background:#fef3f8;">' . number_format($var2Profit, 2) . '</td>';
            }
            
            $totalRowHTML .= '</tr>';
            
            // Due to MNM row - shows combined cost for this chunk
            $dueRowHTML = '
            <tr class="due-row">
                <td colspan="' . ($hasSecondVar ? '5' : '3') . '" style="text-align:left;">DUE TO MNM GARMENTS FOR THIS BILLING BASED ON SALES</td>
                <td colspan="' . ($hasSecondVar ? '3' : '2') . '" style="text-align:right;">Php ' . number_format($chunkTotalCost, 2) . '</td>
            </tr>';
            
            $sectionsHTML .= '
            <div class="section">
                <div class="section-header">' . $sectionTitle . '</div>
                <table class="billing-table variation-table">
                    <thead>
                        ' . $headerHTML . '
                    </thead>
                    <tbody>
                        ' . $dataRowHTML . '
                        ' . $totalRowHTML . '
                        ' . $dueRowHTML . '
                    </tbody>
                </table>
            </div>';
            
            $isFirstChunk = false;
        }
        
        return $sectionsHTML;
    }
    
    /**
     * Generate billing section for products WITHOUT variations (simple format)
     * Format: Period | Total Collection at PAXS Office | Total Sales | Cost of Goods | Profit | Remarks
     */
    private function generateSimpleBillingSection($letter, $categoryName, $category, $periodStr)
    {
        $totalCollection = floatval($category['total_collection'] ?? 0);
        $totalSales = floatval($category['total_sales'] ?? 0);
        $totalCost = floatval($category['total_cost'] ?? 0);
        $totalProfit = floatval($category['total_profit'] ?? 0);
        
        // Build the main data row
        $rowsHTML = '
        <tr>
            <td>' . $periodStr . '</td>
            <td style="text-align:right;">' . number_format($totalCollection, 2) . '</td>
            <td style="text-align:right;">' . number_format($totalSales, 2) . '</td>
            <td style="text-align:right;">' . number_format($totalCost, 2) . '</td>
            <td style="text-align:right;">' . number_format($totalProfit, 2) . '</td>
            <td></td>
        </tr>';
        
        // Placeholder row (X-X-X-X) as shown in screenshot
        $rowsHTML .= '
        <tr class="placeholder-row">
            <td style="font-style:italic;color:#a0aec0;">X-X-X-X</td>
            <td colspan="5"></td>
        </tr>';
        
        // Totals row
        $rowsHTML .= '
        <tr class="total-row">
            <td><strong>TOTAL</strong></td>
            <td style="text-align:right;font-weight:bold;">' . number_format($totalCollection, 2) . '</td>
            <td style="text-align:right;font-weight:bold;">' . number_format($totalSales, 2) . '</td>
            <td style="text-align:right;font-weight:bold;">' . number_format($totalCost, 2) . '</td>
            <td style="text-align:right;font-weight:bold;">' . number_format($totalProfit, 2) . '</td>
            <td></td>
        </tr>';
        
        // Due to MNM Garments row - THIS IS THE COST (what's owed to supplier)
        $rowsHTML .= '
        <tr class="due-row">
            <td colspan="4" style="text-align:left;">DUE TO MNM GARMENTS FOR THIS BILLING BASED ON SALES</td>
            <td style="text-align:right;">Php ' . number_format($totalCost, 2) . '</td>
            <td></td>
        </tr>';

        return '
        <div class="section">
            <div class="section-header">' . $letter . '. For ' . $categoryName . ':</div>
            <table class="billing-table">
                <thead>
                    <tr>
                        <th style="width:16%;">Period</th>
                        <th style="width:16%;text-align:center;">Total Collection<br>at PAXS Office</th>
                        <th style="width:16%;text-align:center;">Total Sales<br>based on released items<br>for this billing</th>
                        <th style="width:16%;text-align:center;">Cost of Goods<br>based on<br>Sales/Released</th>
                        <th style="width:14%;text-align:center;">Profit</th>
                        <th style="width:12%;text-align:center;">Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    ' . $rowsHTML . '
                </tbody>
            </table>
        </div>';
    }
    
    /**
     * Legacy method - redirects to appropriate format based on variations
     */
    private function generateVariationCategorySection($letter, $categoryName, $category, $periodStr)
    {
        return $this->generateMNMBillingSection($letter, $categoryName, $category, $periodStr);
    }
    
    /**
     * Legacy method - redirects to appropriate format based on variations
     */
    private function generateStandardCategorySection($letter, $categoryName, $category, $periodStr)
    {
        return $this->generateMNMBillingSection($letter, $categoryName, $category, $periodStr);
    }

    /**
     * Create PDF response with proper headers
     */
    private function createPDFResponse($pdfOutput, $filename)
    {
        $response = service('response');
        $response->setHeader('Content-Type', 'application/pdf');
        $response->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"');
        $response->setHeader('Content-Length', (string)strlen($pdfOutput));
        $response->setHeader('Cache-Control', 'no-cache, must-revalidate');
        $response->setHeader('Expires', 'Thu, 01 Jan 1970 00:00:00 GMT');
        
        return $response->setBody($pdfOutput);
    }
}