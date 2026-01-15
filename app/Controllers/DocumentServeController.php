<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\VehiclePassModel;

class DocumentServeController extends BaseController
{
    protected $vehiclePassModel;

    public function __construct()
    {
        $this->vehiclePassModel = new VehiclePassModel();
    }

    /**
     * Serve vehicle pass documents with universal authentication
     * This method checks for any admin authentication (admin or gsu_admin)
     */
    public function serveVehiclePassDocument($applicationId, $documentType)
    {
        // Log the request for debugging
        log_message('info', '[DOCUMENT-SERVE] Request: App=' . $applicationId . ', Type=' . $documentType);
        log_message('info', '[DOCUMENT-SERVE] Session: ' . json_encode(session()->get()));
        
        // Check for any admin authentication (admin OR gsu_admin)
        $adminLoggedIn = session()->get('admin_logged_in');
        $gsuAdminLoggedIn = session()->get('gsu_admin_logged_in');
        $studentLoggedIn = session()->get('student_logged_in');
        
        log_message('info', '[DOCUMENT-SERVE] Auth check - Admin: ' . ($adminLoggedIn ? 'YES' : 'NO') . 
                          ', GSU Admin: ' . ($gsuAdminLoggedIn ? 'YES' : 'NO') . 
                          ', Student: ' . ($studentLoggedIn ? 'YES' : 'NO'));
        
        // Require at least one form of authentication
        if (!$adminLoggedIn && !$gsuAdminLoggedIn && !$studentLoggedIn) {
            log_message('warning', '[DOCUMENT-SERVE] No authentication found');
            return $this->response->setStatusCode(401)
                ->setJSON(['error' => 'Authentication required', 'debug' => 'No admin or student authentication found']);
        }
        
        // Get application from database
        $application = $this->vehiclePassModel->find($applicationId);
        if (!$application) {
            log_message('error', '[DOCUMENT-SERVE] Application not found: ' . $applicationId);
            return $this->response->setStatusCode(404)
                ->setJSON(['error' => 'Application not found', 'id' => $applicationId]);
        }
        
        log_message('info', '[DOCUMENT-SERVE] Application found for student_id: ' . $application['student_id']);
        
        // If student is logged in, verify ownership
        if ($studentLoggedIn && !$adminLoggedIn && !$gsuAdminLoggedIn) {
            $sessionStudentId = session()->get('student_id');
            if ($application['student_id'] != $sessionStudentId) {
                log_message('warning', '[DOCUMENT-SERVE] Student ownership mismatch. App student: ' . 
                           $application['student_id'] . ', Session student: ' . $sessionStudentId);
                return $this->response->setStatusCode(403)
                    ->setJSON(['error' => 'Access denied - not your document']);
            }
        }
        
        // Validate document type
        $validTypes = ['or_document', 'cr_document', 'id_document', 'student_id_scan'];
        if (!in_array($documentType, $validTypes)) {
            log_message('error', '[DOCUMENT-SERVE] Invalid document type: ' . $documentType);
            return $this->response->setStatusCode(400)
                ->setJSON(['error' => 'Invalid document type', 'type' => $documentType, 'valid_types' => $validTypes]);
        }
        
        // Get filename from database
        $filename = $application[$documentType];
        if (!$filename) {
            log_message('error', '[DOCUMENT-SERVE] No filename for type: ' . $documentType);
            return $this->response->setStatusCode(404)
                ->setJSON(['error' => 'Document filename not found', 'type' => $documentType]);
        }
        
        log_message('info', '[DOCUMENT-SERVE] Filename from DB: ' . $filename);
        
        // Check if file exists on disk
        $filePath = WRITEPATH . 'uploads/vehicle_pass_documents/' . $filename;
        log_message('info', '[DOCUMENT-SERVE] Full file path: ' . $filePath);
        
        if (!file_exists($filePath)) {
            log_message('error', '[DOCUMENT-SERVE] File not found on disk: ' . $filePath);
            
            // List directory contents for debugging
            $uploadDir = WRITEPATH . 'uploads/vehicle_pass_documents/';
            $dirContents = is_dir($uploadDir) ? scandir($uploadDir) : ['Directory not found'];
            
            return $this->response->setStatusCode(404)
                ->setJSON([
                    'error' => 'File not found on disk', 
                    'path' => $filePath,
                    'filename' => $filename,
                    'upload_directory' => $uploadDir,
                    'directory_exists' => is_dir($uploadDir),
                    'directory_contents' => array_slice($dirContents, 0, 10) // First 10 files for debugging
                ]);
        }
        
        // Determine MIME type
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $mimeTypes = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg', 
            'png' => 'image/png',
            'gif' => 'image/gif',
            'pdf' => 'application/pdf'
        ];
        $mimeType = $mimeTypes[$extension] ?? 'application/octet-stream';
        
        log_message('info', '[DOCUMENT-SERVE] Serving file with MIME: ' . $mimeType . ', size: ' . filesize($filePath));
        
        // Set headers and serve the file
        $this->response->setHeader('Content-Type', $mimeType);
        $this->response->setHeader('Content-Disposition', 'inline; filename="' . $filename . '"');
        $this->response->setHeader('Content-Length', filesize($filePath));
        $this->response->setHeader('Cache-Control', 'public, max-age=3600');
        $this->response->setHeader('X-Served-By', 'DocumentServeController');
        $this->response->setHeader('X-Auth-Type', $adminLoggedIn ? 'admin' : ($gsuAdminLoggedIn ? 'gsu_admin' : 'student'));
        
        return $this->response->setBody(file_get_contents($filePath));
    }
    
    /**
     * Test endpoint to verify controller-based routing works
     */
    public function testRouting()
    {
        log_message('info', '[DOCUMENT-SERVE-TEST] Controller-based routing test accessed');
        
        return $this->response->setJSON([
            'success' => true,
            'message' => 'Controller-based routing works!',
            'timestamp' => date('Y-m-d H:i:s'),
            'controller' => self::class,
            'method' => __METHOD__,
            'session_admin' => session()->get('admin_logged_in') ? 'YES' : 'NO',
            'session_gsu_admin' => session()->get('gsu_admin_logged_in') ? 'YES' : 'NO',
            'session_student' => session()->get('student_logged_in') ? 'YES' : 'NO'
        ]);
    }
}