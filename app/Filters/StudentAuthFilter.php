<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use App\Services\SessionManager;

class StudentAuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $sessionManager = \Config\Services::sessionManager(); // Use singleton service to prevent session conflicts
        
        log_message('debug', '[StudentAuthFilter] Checking session for: ' . $request->getUri()->getPath());
        
        // Check if student session exists
        if (!$sessionManager->isUserLoggedIn('student')) {
            log_message('warning', '[StudentAuthFilter] No student session - student_logged_in: ' . (session()->get('student_logged_in') ? 'true' : 'false'));
            
            // CRITICAL FIX: Don't immediately redirect. Check if user has other active sessions
            $activeSessions = $sessionManager->getActiveSessions();
            
            if (!empty($activeSessions)) {
                // User has other active sessions but not student - show context instead of forcing logout
                log_message('info', 'StudentAuthFilter - User has other active sessions: ' . json_encode(array_keys($activeSessions)) . ' but needs student access');
                
                // Set session data to help the login page understand the context
                session()->setFlashdata('auth_context', [
                    'requested_role' => 'student',
                    'current_sessions' => array_keys($activeSessions),
                    'message' => 'Please log in as Student to access this section. Your other sessions will remain active.'
                ]);
            }
            
            // Instead of forcing logout, preserve existing sessions and redirect to login
            log_message('info', 'StudentAuthFilter - Redirecting to login, preserving existing sessions');
            return redirect()->to('/login');
        }
        
        log_message('debug', '[StudentAuthFilter] Session valid for student ID: ' . session()->get('student_id'));
        
        // If student session exists, allow access without forcing session switching
        // This prevents session conflicts when users have multiple active sessions
        if ($sessionManager->getActiveSessionType() !== 'student') {
            // OPTIONAL: Could switch to student session, but not required for access
            // $sessionManager->switchToSession('student');
            log_message('info', 'StudentAuthFilter - User has valid student session, allowing access without switching active session');
        }
        
        // Check if setup is required (only for non-API routes to avoid infinite loops)
        $currentUri = $request->getUri()->getPath();
        $isApiCall = strpos($currentUri, '/api/') !== false;
        $isSetupRoute = strpos($currentUri, '/setup') !== false;
        $isProfileRoute = strpos($currentUri, '/student/profile') !== false;
        
        // Skip setup check for API calls, setup routes, and profile routes
        if (!$isApiCall && !$isSetupRoute && !$isProfileRoute) {
            $studentSession = $sessionManager->getUserSession('student');
            $studentId = $studentSession['id'] ?? null;
            
            if ($studentId) {
                $studentModel = new \App\Models\StudentModel();
                $student = $studentModel->find($studentId);
                
                if ($student) {
                    $setupRequired = [];
                    
                    // Check if password is missing
                    if (empty($student['password'])) {
                        $setupRequired[] = 'password';
                    }
                    
                    // Student ID setup is ONLY required for @my.cspc.edu.ph emails (students)
                    // @cspc.edu.ph = employees (no Student ID required)
                    // Other emails = visitors (no Student ID required)
                    $isStudentEmail = $this->isStudentEmail($student['email']);
                    $userType = $this->getUserType($student['email']);
                    log_message('info', 'AuthFilter email check: ' . $student['email'] . ' -> Type: ' . $userType);
                    
                    if ($isStudentEmail && empty($student['student_id_number'])) {
                        $setupRequired[] = 'student_id';
                    }
                    
                    // If setup is required, redirect with setup parameters
                    if (!empty($setupRequired)) {
                        $setupParam = implode(',', $setupRequired);
                        $redirectUrl = '/student/dashboard?setup=' . $setupParam;
                        
                        // Only redirect if not already on the dashboard with setup param
                        if ($currentUri !== '/student/dashboard' || !$request->getGet('setup')) {
                            log_message('info', 'Redirecting student ' . $studentId . ' (Type: ' . $userType . ') for setup: ' . $setupParam);
                            return redirect()->to($redirectUrl);
                        }
                    }
                }
            }
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Do nothing after the controller
    }
    
    /**
     * Check if email is from CSPC domain (students or employees)
     */
    private function isCspcEmail($email)
    {
        $email = strtolower(trim($email));
        return str_ends_with($email, '@cspc.edu.ph') || str_ends_with($email, '@my.cspc.edu.ph');
    }
    
    /**
     * Check if email is a student email (@my.cspc.edu.ph only)
     */
    private function isStudentEmail($email)
    {
        $email = strtolower(trim($email));
        return str_ends_with($email, '@my.cspc.edu.ph');
    }
    
    /**
     * Get user type based on email domain
     * @return string 'student', 'employee', or 'visitor'
     */
    private function getUserType($email)
    {
        $email = strtolower(trim($email));
        
        if (str_ends_with($email, '@my.cspc.edu.ph')) {
            return 'student';
        } elseif (str_ends_with($email, '@cspc.edu.ph')) {
            return 'employee';
        } else {
            return 'visitor';
        }
    }
} 
