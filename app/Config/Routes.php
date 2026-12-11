<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

// ========================
// STUDENT LOGIN (Original)
// ========================
$routes->get('login', 'Auth::login');
$routes->post('login', 'Auth::attemptLogin');
$routes->get('logout', 'Auth::logout');
$routes->get('register', 'Auth::register');
$routes->post('register', 'Auth::processRegistration');
$routes->get('verify-email', 'Auth::verifyEmail');
$routes->get('forgot-password', 'Auth::showForgotPassword');
$routes->post('forgot-password', 'Auth::processForgotPassword');
$routes->get('reset-password/(:segment)', 'Auth::resetPassword/$1');
$routes->post('reset-password', 'Auth::processResetPassword');

// ========================
// UNIFIED STAFF LOGIN SYSTEM
// ========================
// New unified login that auto-detects Admin, Cashier, or GSU based on credentials
$routes->get('staff/login', 'UnifiedAuth::login');
$routes->post('staff/login', 'UnifiedAuth::attemptLogin');
$routes->get('staff/check-active-sessions', 'UnifiedAuth::checkActiveSessions'); // AJAX endpoint for real-time session checking
$routes->post('staff/check-user-type', 'UnifiedAuth::checkUserType'); // AJAX endpoint for real-time user type detection
$routes->get('staff/forgot-password', 'UnifiedAuth::forgotPassword');
$routes->post('staff/forgot-password', 'UnifiedAuth::processForgotPassword');
$routes->get('staff/reset-password/(:segment)', 'UnifiedAuth::resetPassword/$1');
$routes->post('staff/reset-password', 'UnifiedAuth::processResetPassword');
$routes->get('staff/logout', 'UnifiedAuth::logout');

// Redirect old staff login pages to unified staff login
$routes->get('admin/login', function() {
    return redirect()->to('/staff/login')->with('message', 'Please use the unified staff login portal.');
});
$routes->get('cashier/login', function() {
    return redirect()->to('/staff/login')->with('message', 'Please use the unified staff login portal.');
});
$routes->get('gsu/login', function() {
    return redirect()->to('/staff/login')->with('message', 'Please use the unified staff login portal.');
});

// Product Image Serving Routes
$routes->get('product-image/(:segment)', 'ProductImage::serve/$1');
$routes->get('product-thumbnail/(:segment)', 'ProductImage::thumbnail/$1');

// Return Image Serving Routes - REMOVED (Feature disabled)

// Profile Photo Serving Route
$routes->get('profile-photo/(:segment)', 'ProfilePhotoController::serve/$1');

// Sticker Proof Serving Route
$routes->get('serve-sticker-proof/(:segment)', function($filename) {
    // Security check: ensure filename contains only safe characters
    if (!preg_match('/^[a-zA-Z0-9._-]+\.(jpg|jpeg|png|gif|webp)$/i', $filename)) {
        throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
    }
    
    $filePath = WRITEPATH . 'uploads/sticker_proof/' . $filename;
    
    if (!file_exists($filePath)) {
        throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
    }
    
    // Get MIME type
    $mimeType = mime_content_type($filePath);
    if (!$mimeType || !str_starts_with($mimeType, 'image/')) {
        throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
    }
    
    // Set headers for image serving
    $response = service('response');
    $response->setHeader('Content-Type', $mimeType);
    $response->setHeader('Content-Length', filesize($filePath));
    $response->setHeader('Cache-Control', 'public, max-age=3600'); // Cache for 1 hour
    $response->setHeader('Last-Modified', gmdate('D, d M Y H:i:s', filemtime($filePath)) . ' GMT');
    
    // Send file contents
    $response->setBody(file_get_contents($filePath));
    return $response;
});

// Student ID Card Serving Route (moved to student namespace to match filter)
$routes->get('student/id-card/(:any)', 'Student\ProfileController::serveStudentIDCard/$1');

// TEST ROUTE - Direct file access
$routes->get('test-student-id', function() {
    log_message('info', '[TEST-ROUTE] Test student ID route accessed');
    $filePath = WRITEPATH . 'uploads/student_id_cards/student_id_8_1762183628.jpg';
    log_message('info', '[TEST-ROUTE] File path: ' . $filePath);
    log_message('info', '[TEST-ROUTE] File exists: ' . (file_exists($filePath) ? 'YES' : 'NO'));
    
    if (!file_exists($filePath)) {
        return response()->setStatusCode(404)->setBody('File not found at: ' . $filePath);
    }
    
    return response()
        ->setHeader('Content-Type', 'image/jpeg')
        ->setHeader('Content-Length', filesize($filePath))
        ->setBody(file_get_contents($filePath));
});

// Debug Photo Routes (Remove in production)
$routes->get('debug/photo/session', 'DebugPhotoController::checkSession');
$routes->get('debug/photo/student', 'DebugPhotoController::checkStudent');

// Print Preview System Routes
$routes->group('print', function($routes) {
    $routes->post('preview', 'PrintPreviewController::preview');
    $routes->get('preview', 'PrintPreviewController::preview');
    $routes->post('preview/action/(:segment)/(:segment)', 'PrintPreviewController::action/$1/$2');
    $routes->get('preview/receipt', 'PrintPreviewController::receiptPreview');
    $routes->post('preview/receipt', 'PrintPreviewController::receiptPreview');
    $routes->get('preview/report', 'PrintPreviewController::reportPreview');
    $routes->post('preview/report', 'PrintPreviewController::reportPreview');
    $routes->post('cleanup', 'PrintPreviewController::cleanup');
});

// Photo Cache Management Routes (Admin/Localhost only)
$routes->get('cache/photos/status', 'PhotoCacheController::status');
$routes->post('cache/photos/all', 'PhotoCacheController::cacheAll');
$routes->post('cache/photos/user', 'PhotoCacheController::cacheUserPhoto');

// Simple test route to verify routing works
$routes->get('test-direct-route', function() {
    log_message('debug', '[TEST-DIRECT-ROUTE] Test route accessed successfully');
    return response()->setJSON([
        'success' => true,
        'message' => 'Direct routing works!',
        'timestamp' => date('Y-m-d H:i:s'),
        'writepath' => WRITEPATH,
        'uploads_dir_exists' => is_dir(WRITEPATH . 'uploads/vehicle_pass_documents/'),
        'sample_files' => array_slice(scandir(WRITEPATH . 'uploads/vehicle_pass_documents/') ?: [], 0, 5)
    ]);
});

// Test GSU Vehicle Pass Notification
$routes->get('test-gsu-notification', function() {
    try {
        log_message('debug', '[TEST-GSU-NOTIFICATION] Starting test...');
        
        $notificationService = new \App\Services\ComprehensiveNotificationService();
        
        // Test data
        $applicationId = 25; // VP20250018
        $studentId = 21;
        $status = 'approved';
        
        $additionalData = [
            'remarks' => 'Test approval notification',
            'valid_from' => date('Y-m-d'),
            'valid_until' => date('Y-m-d', strtotime('+1 year'))
        ];
        
        log_message('debug', '[TEST-GSU-NOTIFICATION] Calling notifyStudentVehiclePassUpdate...');
        
        $result = $notificationService->notifyStudentVehiclePassUpdate(
            $applicationId,
            $studentId,
            $status,
            $additionalData
        );
        
        log_message('debug', '[TEST-GSU-NOTIFICATION] Result: ' . ($result ? 'SUCCESS' : 'FAILED'));
        
        // Check database
        $db = \Config\Database::connect();
        $latestNotification = $db->table('notifications')
            ->where('user_id', $studentId)
            ->orderBy('created_at', 'DESC')
            ->limit(1)
            ->get()
            ->getRowArray();
        
        return response()->setJSON([
            'success' => $result,
            'message' => $result ? 'Notification created successfully' : 'Notification creation failed',
            'timestamp' => date('Y-m-d H:i:s'),
            'test_params' => [
                'application_id' => $applicationId,
                'student_id' => $studentId,
                'status' => $status
            ],
            'latest_notification' => $latestNotification
        ]);
        
    } catch (\Exception $e) {
        log_message('error', '[TEST-GSU-NOTIFICATION] Exception: ' . $e->getMessage());
        return response()->setJSON([
            'success' => false,
            'error' => $e->getMessage(),
            'file' => $e->getFile() . ':' . $e->getLine()
        ]);
    }
});

// ========================
// UNIVERSAL API ROUTES (for modal system)
// ========================
$routes->group('api', ['namespace' => 'App\Controllers\Api'], function ($routes) {
    // Notification API endpoints (supports all user types)
    $routes->get('notifications', 'NotificationController::index');
    $routes->get('notifications/unread-count', 'NotificationController::unreadCount');
    $routes->get('notifications/recent', 'NotificationController::recent');
    $routes->post('notifications/mark-read/(:num)', 'NotificationController::markAsRead/$1');
    $routes->post('notifications/mark-all-read', 'NotificationController::markAllAsRead');
    
    // Messages API endpoints (students only) - for header badge
    $routes->get('messages/unread-count', 'MessagesController::unreadCount');
    
    // Pre-orders API endpoints (students only)
    $routes->get('pre-orders', 'PreOrderController::index');
    $routes->get('pre-orders/count', 'PreOrderController::count');
    $routes->post('pre-orders/add', 'PreOrderController::add');
    $routes->post('pre-orders/remove', 'PreOrderController::remove');
    $routes->post('pre-orders/toggle', 'PreOrderController::toggle');
    $routes->post('pre-orders/update-quantity', 'PreOrderController::updateQuantity');
    $routes->post('pre-orders/toggle-notification', 'PreOrderController::toggleNotification');
    
    // Profile API endpoints (students only)
    $routes->post('profile/update', 'ProfileController::update');
    
    // Cart API endpoints (real-time stock validation)
    $routes->get('cart', 'CartController::index');
    $routes->post('cart', 'CartController::addItem');
    $routes->post('cart/add', 'CartController::addItem'); // Alternative route for variation modal
    $routes->put('cart', 'CartController::updateItem');
    $routes->post('cart/update-variations', 'CartController::updateItemVariations');
    $routes->delete('cart/(:num)', 'CartController::removeItem/$1');
    $routes->post('cart/remove/(:num)', 'CartController::removeItem/$1'); // Workaround for hosts that block DELETE method
    $routes->get('cart/validate-stock', 'CartController::validateCartStock');
    
    // Product API endpoints
    $routes->get('products/(:num)', 'ProductController::getProduct/$1');
    $routes->get('products/(:num)/variations', 'ProductController::getProductVariations/$1');
    $routes->get('products/(:num)/has-variations', 'ProductController::hasVariations/$1');
    $routes->post('products/(:num)/stock', 'ProductController::getVariationStock/$1');
});

// ========================
// UNIVERSAL NOTIFICATION API ROUTES (NEW UNIFIED SYSTEM)
// ========================
$routes->group('api/universal-notifications', ['namespace' => 'App\Controllers\Api'], function ($routes) {
    // Universal notification endpoints (all user types: Student, Admin, GSU Admin, Cashier)
    $routes->get('/', 'UniversalNotificationController::index');
    $routes->get('unread-count', 'UniversalNotificationController::unreadCount');
    $routes->get('check-recent', 'UniversalNotificationController::checkRecent');
    $routes->get('checkForUpdates', 'UniversalNotificationController::checkForUpdates'); // Backward compatibility
    $routes->post('mark-read/(:num)', 'UniversalNotificationController::markAsRead/$1');
    $routes->post('mark-all-read', 'UniversalNotificationController::markAllAsRead');
    
    // Debug endpoint to check user type detection
    $routes->get('user-type', 'UniversalNotificationController::getUserType');
    
    // Test toast notification endpoint
    $routes->post('test-toast', 'UniversalNotificationController::testToast');
});

// ========================
// UNIVERSAL ROUTER ROUTES (Cross-User Navigation System)
// ========================
$routes->group('route', ['namespace' => 'App\Controllers'], function ($routes) {
    // Smart redirect handler for cross-user navigation
    $routes->get('(:any)', 'UniversalRouterController::smartRedirect/$1');
    $routes->get('(:any)/(:any)', 'UniversalRouterController::smartRedirect/$1/$2');
    $routes->get('(:any)/(:any)/(:any)', 'UniversalRouterController::smartRedirect/$1/$2/$3');
    $routes->get('(:any)/(:any)/(:any)/(:any)', 'UniversalRouterController::smartRedirect/$1/$2/$3/$4');
    
    // Notification-specific redirect handler
    $routes->get('notification/(:num)/(:any)', 'UniversalRouterController::notificationRedirect/$1/$2');
    $routes->get('notification/(:num)/(:any)/(:any)', 'UniversalRouterController::notificationRedirect/$1/$2/$3');
    $routes->get('notification/(:num)/(:any)/(:any)/(:any)', 'UniversalRouterController::notificationRedirect/$1/$2/$3/$4');
});

// Universal router API endpoints
$routes->get('api/router/info', 'UniversalRouterController::getRoutingInfo');
$routes->get('universal/notifications', 'UniversalRouterController::notifications');
$routes->get('universal/dashboard-switch', 'UniversalRouterController::switchDashboard');
$routes->get('universal/dashboard-switch/(:segment)', 'UniversalRouterController::switchDashboard/$1');

// Legacy URL handler for old notification links
$routes->group('legacy-redirect', ['namespace' => 'App\Controllers'], function ($routes) {
    $routes->get('(:any)', 'UniversalRouterController::handleLegacyUrl/$1');
    $routes->get('(:any)/(:any)', 'UniversalRouterController::handleLegacyUrl/$1/$2');
    $routes->get('(:any)/(:any)/(:any)', 'UniversalRouterController::handleLegacyUrl/$1/$2/$3');
    $routes->get('(:any)/(:any)/(:any)/(:any)', 'UniversalRouterController::handleLegacyUrl/$1/$2/$3/$4');
});

// Controller-based document serving route (should be more reliable than closure)
$routes->get('document-serve/vehicle-pass/(:num)/(:segment)', 'DocumentServeController::serveVehiclePassDocument/$1/$2');
$routes->get('document-serve/test', 'DocumentServeController::testRouting');

// Direct document serving route (outside admin group for testing)
$routes->get('serve-vehicle-pass-document/(:num)/(:segment)', function($applicationId, $documentType) {
    // Simple logging
    log_message('debug', '[DIRECT-DOCUMENT-SERVE] Request: ' . $applicationId . '/' . $documentType);
    
    // Load models directly
    $vehiclePassModel = new \App\Models\VehiclePassModel();
    
    $application = $vehiclePassModel->find($applicationId);
    if (!$application) {
        log_message('error', '[DIRECT-DOCUMENT-SERVE] Application not found: ' . $applicationId);
        return response()->setJSON(['error' => 'Application not found', 'id' => $applicationId])->setStatusCode(404);
    }
    
    log_message('debug', '[DIRECT-DOCUMENT-SERVE] Application found: ' . json_encode($application));
    
    $validTypes = ['or_document', 'cr_document', 'id_document', 'student_id_scan'];
    if (!in_array($documentType, $validTypes)) {
        log_message('error', '[DIRECT-DOCUMENT-SERVE] Invalid document type: ' . $documentType);
        return response()->setJSON(['error' => 'Invalid document type', 'type' => $documentType, 'valid_types' => $validTypes])->setStatusCode(400);
    }
    
    $filename = $application[$documentType];
    if (!$filename) {
        log_message('error', '[DIRECT-DOCUMENT-SERVE] No filename for type: ' . $documentType);
        return response()->setJSON(['error' => 'Document filename not found', 'type' => $documentType, 'application' => $application])->setStatusCode(404);
    }
    
    log_message('debug', '[DIRECT-DOCUMENT-SERVE] Filename from DB: ' . $filename);
    
    $filePath = WRITEPATH . 'uploads/vehicle_pass_documents/' . $filename;
    log_message('debug', '[DIRECT-DOCUMENT-SERVE] Full file path: ' . $filePath);
    
    if (!file_exists($filePath)) {
        log_message('error', '[DIRECT-DOCUMENT-SERVE] File not found on disk: ' . $filePath);
        return response()->setJSON([
            'error' => 'File not found on disk', 
            'path' => $filePath,
            'filename' => $filename,
            'writepath' => WRITEPATH,
            'directory_exists' => is_dir(WRITEPATH . 'uploads/vehicle_pass_documents/'),
            'directory_contents' => scandir(WRITEPATH . 'uploads/vehicle_pass_documents/')
        ])->setStatusCode(404);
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
    
    log_message('debug', '[DIRECT-DOCUMENT-SERVE] Serving file with MIME: ' . $mimeType . ', size: ' . filesize($filePath));
    
    // Serve the file
    $response = service('response');
    $response->setHeader('Content-Type', $mimeType);
    $response->setHeader('Content-Disposition', 'inline; filename="' . $filename . '"');
    $response->setHeader('Content-Length', filesize($filePath));
    $response->setHeader('Cache-Control', 'public, max-age=3600');
    $response->setBody(file_get_contents($filePath));
    
    return $response;
});

// ========================
// EMERGENCY SYSTEM TEST ROUTES
// ========================
// Simple test route to verify system is working after emergency reset
$routes->get('emergency-test', function() {
    log_message('info', 'Emergency test route accessed - system appears to be working');
    return response()->setJSON([
        'success' => true,
        'message' => '✅ EMERGENCY TEST PASSED - System is responding normally',
        'timestamp' => date('Y-m-d H:i:s'),
        'memory_usage' => memory_get_usage(true),
        'server_time' => time(),
        'status' => 'System operational after emergency reset'
    ]);
});

// Simple database test without SSE
$routes->get('emergency-db-test', function() {
    try {
        $db = \Config\Database::connect();
        $result = $db->query('SELECT 1 as test')->getRow();
        
        return response()->setJSON([
            'success' => true,
            'message' => '✅ DATABASE TEST PASSED - Database connection working',
            'test_result' => $result->test,
            'timestamp' => date('Y-m-d H:i:s')
        ]);
    } catch (Exception $e) {
        log_message('error', 'Emergency DB test failed: ' . $e->getMessage());
        return response()->setJSON([
            'success' => false,
            'message' => '❌ DATABASE TEST FAILED',
            'error' => $e->getMessage(),
            'timestamp' => date('Y-m-d H:i:s')
        ]);
    }
});

// ========================
// DISABLED SSE ROUTES (To prevent system freezing)
// ========================
// Block any attempts to access SSE notification endpoints
$routes->get('gsu-admin/notifications/stream', function() {
    log_message('warning', 'Blocked SSE stream request - SSE disabled to prevent system freezing');
    return response()->setJSON([
        'success' => false,
        'error' => 'SSE notifications have been disabled',
        'reason' => 'Prevented MySQL connection timeouts and system freezing',
        'alternative' => 'Use simple polling system in layout'
    ])->setStatusCode(410); // 410 Gone - resource permanently removed
});

$routes->get('notifications/stream', function() {
    log_message('warning', 'Blocked legacy SSE stream request');
    return response()->setJSON([
        'success' => false,
        'error' => 'Legacy SSE endpoint disabled',
        'redirect' => 'Please use the updated system'
    ])->setStatusCode(410);
});

// ========================
// ADMIN ROUTES (Admin Dashboard and Management)
// ========================
$routes->group('admin', ['namespace' => 'App\Controllers\Admin'], function ($routes) {
    // Admin Authentication
    $routes->get('/', 'Auth::login'); // /admin -> admin login
    $routes->get('login', 'Auth::login'); // /admin/login
    $routes->post('login', 'Auth::attemptLogin');
    $routes->get('logout', 'Auth::logout');
    
    // Admin Password Reset Routes
    $routes->get('forgot-password', 'Auth::forgotPassword'); // Show forgot password form
    $routes->post('send-reset-link', 'Auth::sendResetLink'); // Process forgot password request
    $routes->get('reset-password', 'Auth::resetPassword'); // Show verification code input form
    $routes->get('verify-reset-code', 'Auth::redirectToForgotPassword'); // SECURITY: Block direct access
    $routes->post('verify-reset-code', 'Auth::verifyResetCode'); // Verify 6-digit code
    $routes->post('update-password', 'Auth::updatePassword'); // Process new password submission
    
    // Admin Dashboard (protected)
    $routes->get('dashboard', 'Dashboard::index', ['filter' => 'adminAuth']); // /admin/dashboard
    
    // Orders Management
    $routes->get('orders', 'Orders::index', ['filter' => 'adminAuth']);
    $routes->get('orders/api/list', 'Orders::apiList', ['filter' => 'adminAuth']);
    $routes->post('orders/api/list', 'Orders::apiList', ['filter' => 'adminAuth']);
    $routes->get('orders/api/stats', 'Orders::apiStats', ['filter' => 'adminAuth']);
    $routes->get('orders/view/(:num)', 'Orders::view/$1', ['filter' => 'adminAuth']);
    $routes->post('orders/update-status', 'Orders::updateOrderStatus', ['filter' => 'adminAuth']); // Fixed route mapping
    $routes->post('orders/updateOrderStatus', 'Orders::updateOrderStatus', ['filter' => 'adminAuth']); // Alternative route
    $routes->post('orders/delete', 'Orders::delete', ['filter' => 'adminAuth']);
    $routes->get('orders/data', 'Orders::apiList', ['filter' => 'adminAuth']); // Alternative endpoint for DataTables
    $routes->post('orders/data', 'Orders::apiList', ['filter' => 'adminAuth']); // DataTables server-side processing
    
    // Return Requests Management - REMOVED (Feature disabled)
    
    // Products Management
    $routes->get('products', 'Products::index', ['filter' => 'adminAuth']);
    $routes->get('products/create', 'Products::create', ['filter' => 'adminAuth']);
    $routes->post('products/store', 'Products::store', ['filter' => 'adminAuth']);
    $routes->get('products/edit/(:num)', 'Products::edit/$1', ['filter' => 'adminAuth']);
    $routes->post('products/update/(:num)', 'Products::update/$1', ['filter' => 'adminAuth']);
    $routes->post('products/delete/(:num)', 'Products::delete/$1', ['filter' => 'adminAuth']);
    
    // Students Management
    $routes->get('students', 'Students::index', ['filter' => 'adminAuth']);
    $routes->get('students/view/(:num)', 'Students::view/$1', ['filter' => 'adminAuth']);
    
    // Vehicle Pass Management (Admin - Read Only)
    $routes->get('vehicle-passes', 'VehiclePassController::index', ['filter' => 'adminAuth']);
    $routes->get('vehicle-passes/view/(:num)', 'VehiclePassController::view/$1', ['filter' => 'adminAuth']);
    $routes->get('vehicle-passes/view-modal/(:num)', 'VehiclePassController::viewModal/$1', ['filter' => 'adminAuth']);
    $routes->get('vehicle-passes/download/(:num)/(:segment)', 'VehiclePassController::downloadDocument/$1/$2', ['filter' => 'adminAuth']);
    $routes->get('vehicle-passes/view-document/(:num)/(:segment)', 'VehiclePassController::viewDocument/$1/$2', ['filter' => 'adminAuth']);
    $routes->post('vehicle-passes/assign-sticker', 'VehiclePassController::assignSticker', ['filter' => 'adminAuth']);
    $routes->post('vehicle-passes/update-sticker', 'VehiclePassController::updateStickerNumber', ['filter' => 'adminAuth']);
    $routes->post('vehicle-passes/update-status', 'VehiclePassController::updateStatus', ['filter' => 'adminAuth']);
    $routes->post('vehicle-passes/bulk-update-status', 'VehiclePassController::bulkUpdateStatus', ['filter' => 'adminAuth']);
    $routes->post('vehicle-passes/lookup-application', 'VehiclePassController::lookupApplication', ['filter' => 'adminAuth']);
    $routes->post('vehicle-pass/send-to-cashier', 'VehiclePassController::sendToCashier', ['filter' => 'adminAuth']);
    
    // Sticker Transfer Management Routes (REMOVED - Feature disabled)
    
    // Sticker Numbers Management
    $routes->get('sticker-numbers', 'StickerNumbers::index', ['filter' => 'adminAuth']);
    $routes->match(['get', 'post'], 'sticker-numbers/data', 'StickerNumbers::getData', ['filter' => 'adminAuth']);
    $routes->match(['get', 'post'], 'sticker-numbers/stats', 'StickerNumbers::getStats', ['filter' => 'adminAuth']);
    $routes->match(['get', 'post'], 'sticker-numbers/removed', 'StickerNumbers::getRemovedStickers', ['filter' => 'adminAuth']);
    $routes->match(['get', 'post'], 'sticker-numbers/removed-stats', 'StickerNumbers::getRemovedStats', ['filter' => 'adminAuth']);
    $routes->post('sticker-numbers/remove', 'StickerNumbers::removeSticker', ['filter' => 'adminAuth']);
    $routes->post('sticker-numbers/edit-sticker', 'StickerNumbers::editSticker', ['filter' => 'adminAuth']);
    $routes->post('sticker-numbers/renew', 'StickerNumbers::renewSticker', ['filter' => 'adminAuth']);
    $routes->post('sticker-numbers/cancel-consent-request/(:num)', 'StickerNumbers::cancelConsentRequest/$1', ['filter' => 'adminAuth']);
    
    // Pre-Assigned Sticker Management Routes
    $routes->match(['get', 'post'], 'sticker-numbers/pre-assigned', 'StickerNumbers::getPreAssignedStickers', ['filter' => 'adminAuth']);
    $routes->match(['get', 'post'], 'sticker-numbers/pre-assigned-stats', 'StickerNumbers::getPreAssignedStats', ['filter' => 'adminAuth']);
    $routes->get('sticker-numbers/next-numbers', 'StickerNumbers::getNextStickerNumbers', ['filter' => 'adminAuth']);
    $routes->post('sticker-numbers/add-single', 'StickerNumbers::addSingleSticker', ['filter' => 'adminAuth']);
    $routes->post('sticker-numbers/add-bulk', 'StickerNumbers::addBulkStickers', ['filter' => 'adminAuth']);
    $routes->get('sticker-numbers/next-available', 'StickerNumbers::getNextAvailableSticker', ['filter' => 'adminAuth']);
    $routes->post('sticker-numbers/assign-pre-assigned', 'StickerNumbers::assignPreAssignedSticker', ['filter' => 'adminAuth']);
    $routes->post('sticker-numbers/return-to-pool', 'StickerNumbers::returnStickerToPool', ['filter' => 'adminAuth']);
    $routes->post('sticker-numbers/mark-status', 'StickerNumbers::markStickerStatus', ['filter' => 'adminAuth']);
    $routes->post('sticker-numbers/delete-pre-assigned', 'StickerNumbers::deletePreAssignedSticker', ['filter' => 'adminAuth']);
    
    // Sticker QR Code Routes
    $routes->get('sticker-numbers/qr/(:segment)', 'StickerNumbers::stickerQrCode/$1'); // No filter - public for printing
    $routes->get('sticker-numbers/print-qr/(:segment)', 'StickerNumbers::printStickerQr/$1', ['filter' => 'adminAuth']);
    $routes->get('sticker-numbers/bulk-print-qr', 'StickerNumbers::bulkPrintQr', ['filter' => 'adminAuth']);
    
    // Sticker QR Scanner API Routes
    $routes->get('sticker-numbers/lookup', 'StickerNumbers::lookupSticker', ['filter' => 'adminAuth']);
    $routes->post('sticker-numbers/assign-to-cashier', 'StickerNumbers::assignAndSendToCashier', ['filter' => 'adminAuth']);
    $routes->get('sticker-numbers/application-details/(:num)', 'StickerNumbers::getApplicationDetails/$1', ['filter' => 'adminAuth']);
    
    // Vehicle Pass Reports
    $routes->get('vehicle-pass-reports', 'VehiclePassReports::index', ['filter' => 'adminAuth']);
    $routes->match(['get', 'post'], 'vehicle-pass-reports/data', 'VehiclePassReports::getData', ['filter' => 'adminAuth']);
    $routes->match(['get', 'post'], 'vehicle-pass-reports/stats', 'VehiclePassReports::getStats', ['filter' => 'adminAuth']);
    $routes->get('vehicle-pass-reports/applicant-breakdown', 'VehiclePassReports::getApplicantBreakdown', ['filter' => 'adminAuth']);
    $routes->get('vehicle-pass-reports/daily-trends', 'VehiclePassReports::getDailyTrends', ['filter' => 'adminAuth']);
    $routes->get('vehicle-pass-reports/export', 'VehiclePassReports::export', ['filter' => 'adminAuth']);
    $routes->get('vehicle-pass-reports/export-pdf', 'VehiclePassReports::exportPDF', ['filter' => 'adminAuth']); // NEW: PDF Export
    
    // Vehicle Pass Reports Modal (FIXED: Added missing route)
    $routes->get('vehicle-passes/modal/(:num)', 'VehiclePassReports::viewModal/$1', ['filter' => 'adminAuth']);
    
    // User Management Routes (GSU and Cashier)
    $routes->get('users', 'UserManagementController::index', ['filter' => 'adminAuth']);
    $routes->get('users/create-gsu', 'UserManagementController::createGSU', ['filter' => 'adminAuth']);
    $routes->post('users/create-gsu', 'UserManagementController::storeGSU', ['filter' => 'adminAuth']); // Updated for modal AJAX
    $routes->post('users/store-gsu', 'UserManagementController::storeGSU', ['filter' => 'adminAuth']); // Legacy
    $routes->get('users/edit-gsu/(:num)', 'UserManagementController::editGSU/$1', ['filter' => 'adminAuth']);
    $routes->post('users/update-gsu/(:num)', 'UserManagementController::updateGSU/$1', ['filter' => 'adminAuth']);
    $routes->post('users/update-gsu-modal', 'UserManagementController::updateGSUModal', ['filter' => 'adminAuth']); // Modal update endpoint
    $routes->get('users/create-cashier', 'UserManagementController::createCashier', ['filter' => 'adminAuth']);
    $routes->post('users/create-cashier', 'UserManagementController::storeCashier', ['filter' => 'adminAuth']); // Updated for modal AJAX
    $routes->post('users/store-cashier', 'UserManagementController::storeCashier', ['filter' => 'adminAuth']); // Legacy
    $routes->get('users/edit-cashier/(:num)', 'UserManagementController::editCashier/$1', ['filter' => 'adminAuth']);
    $routes->post('users/update-cashier/(:num)', 'UserManagementController::updateCashier/$1', ['filter' => 'adminAuth']);
    $routes->post('users/update-cashier-modal', 'UserManagementController::updateCashierModal', ['filter' => 'adminAuth']); // Modal update endpoint
    $routes->post('users/toggle-status', 'UserManagementController::toggleStatus', ['filter' => 'adminAuth']);
    $routes->post('users/delete', 'UserManagementController::deleteUser', ['filter' => 'adminAuth']);
    $routes->get('users/stats', 'UserManagementController::getStats', ['filter' => 'adminAuth']);
    
    // Admin Messages Routes
    $routes->group('messages', ['namespace' => 'App\Controllers\Admin'], function ($routes) {
        $routes->get('/', 'MessagesController::index', ['filter' => 'adminAuth']);
        $routes->get('conversations-data', 'MessagesController::conversationsData', ['filter' => 'adminAuth']);
        $routes->get('conversation/(:num)', 'MessagesController::conversation/$1', ['filter' => 'adminAuth']);
        $routes->post('send', 'MessagesController::sendMessage', ['filter' => 'adminAuth']);
        $routes->get('new-messages/(:num)/(:num)', 'MessagesController::getNewMessages/$1/$2', ['filter' => 'adminAuth']);
        $routes->get('unread-count', 'MessagesController::getUnreadCount', ['filter' => 'adminAuth']);
        $routes->post('typing', 'MessagesController::setTypingStatus', ['filter' => 'adminAuth']);
        $routes->get('student-info/(:num)', 'MessagesController::getStudentInfo/$1', ['filter' => 'adminAuth']);
    });
    
    // Reports
    $routes->get('reports', 'Reports::index', ['filter' => 'adminAuth']);
    $routes->get('reports/financial-summary', 'Reports::getDashboardData', ['filter' => 'adminAuth']); // Financial summary API
    $routes->get('reports/product-profit-analysis', 'Reports::getProductProfitAnalysis', ['filter' => 'adminAuth']); // Product profit analysis API
});

// ========================
// GSU ROUTES (Main GSU Admin Routes)
// ========================
// Primary GSU Admin routes - these are the main routes, not redirects
$routes->group('gsu', ['namespace' => 'App\Controllers\GSUAdmin'], function ($routes) {
    // GSU Admin Authentication
    $routes->get('/', 'Auth::login'); // /gsu -> gsu admin login
    $routes->get('login', 'Auth::login'); // /gsu/login
    $routes->post('login', 'Auth::attemptLogin');
    $routes->get('logout', 'Auth::logout');
    
    // GSU Admin Password Reset Routes
    $routes->get('forgot-password', 'Auth::forgotPassword'); // Show forgot password form
    $routes->post('send-reset-link', 'Auth::sendResetLink'); // Process forgot password request
    $routes->get('reset-password', 'Auth::resetPassword'); // Show verification code input form
    $routes->get('verify-reset-code', 'Auth::redirectToForgotPassword'); // SECURITY: Block direct access
    $routes->post('verify-reset-code', 'Auth::verifyResetCode'); // Verify 6-digit code
    $routes->get('resend-reset-code', 'Auth::resendResetCode'); // Resend verification code
    $routes->post('update-password', 'Auth::updatePassword'); // Process new password submission
    $routes->get('clear-reset-cache', 'Auth::clearResetCache'); // Clear rate limiting cache (debug)
    
    // GSU Admin Dashboard (protected)
    $routes->get('dashboard', 'Dashboard::index', ['filter' => 'gsuAdminAuth']); // /gsu/dashboard
    $routes->get('analytics', 'Dashboard::analytics', ['filter' => 'gsuAdminAuth']);
    
    // API Routes for Dashboard
    $routes->get('api/dashboard-stats', 'Dashboard::dashboardStats', ['filter' => 'gsuAdminAuth']);
    $routes->get('dashboard/dashboard-stats', 'Dashboard::dashboardStats', ['filter' => 'gsuAdminAuth']);
    $routes->get('api/vehicle-pass-applications', 'Dashboard::vehiclePassApplications', ['filter' => 'gsuAdminAuth']);
    $routes->get('api/check-access-level', 'Dashboard::checkAccessLevel', ['filter' => 'gsuAdminAuth']);
    $routes->get('api/get-approved-applications', 'VehiclePassController::getApprovedApplications', ['filter' => 'gsuAdminAuth']); // AJAX refresh for approved table
    
    // Vehicle Pass Management
    $routes->get('vehicle-pass', 'VehiclePassController::index', ['filter' => 'gsuAdminAuth']);
    $routes->get('vehicle-pass/approved', 'VehiclePassController::approved', ['filter' => 'gsuAdminAuth']); // Partial access endpoint
    $routes->get('vehicle-pass/view/(:num)', 'VehiclePassController::view/$1', ['filter' => 'gsuAdminAuth']);
    $routes->post('vehicle-pass/update-status', 'VehiclePassController::updateStatus', ['filter' => 'gsuAdminAuth']);
    $routes->get('vehicle-pass/download/(:num)/(:segment)', 'VehiclePassController::downloadDocument/$1/$2', ['filter' => 'gsuAdminAuth']);
    $routes->get('vehicle-pass/view-document/(:num)/(:segment)', 'VehiclePassController::viewDocument/$1/$2', ['filter' => 'gsuAdminAuth']);
    $routes->get('vehicle-pass/export', 'VehiclePassController::export', ['filter' => 'gsuAdminAuth']);
    $routes->get('vehicle-pass/statistics', 'VehiclePassController::statistics', ['filter' => 'gsuAdminAuth']);
    $routes->get('vehicle-pass/test-statistics', 'VehiclePassController::testStatistics', ['filter' => 'gsuAdminAuth']); // Debug route - remove in production
    $routes->get('vehicle-pass/test-pdf', 'VehiclePassController::testPDF', ['filter' => 'gsuAdminAuth']); // PDF test route
    $routes->post('vehicle-pass/request-edit-consent/(:num)', 'VehiclePassController::requestEditConsent/$1', ['filter' => 'gsuAdminAuth']); // Request consent to edit
    $routes->post('vehicle-pass/cancel-consent-request/(:num)', 'VehiclePassController::cancelConsentRequest/$1', ['filter' => 'gsuAdminAuth']); // Cancel consent request
    
    // Sticker Proof Verification Routes (FIXED: Added missing route that was causing 500 error)
    $routes->post('vehicle-pass/verify-sticker-proof', 'VehiclePassController::verifyStickerProof', ['filter' => 'gsuAdminAuth']); // Approve/reject sticker proof (THIS WAS ALREADY HERE)
    $routes->get('vehicle-pass/view-sticker-proof/(:num)', 'VehiclePassController::viewStickerProof/$1', ['filter' => 'gsuAdminAuth']); // View sticker proof image
    $routes->get('vehicle-pass/pending-verification', 'VehiclePassController::getPendingVerification', ['filter' => 'gsuAdminAuth']); // Get list of pending verifications
    $routes->post('vehicle-pass/update-sticker-number/(:num)', 'VehiclePassController::updateStickerNumber/$1', ['filter' => 'gsuAdminAuth']); // Update sticker number after consent granted
    $routes->post('vehicle-pass/send-to-cashier/(:num)', 'VehiclePassController::sendToCashier/$1', ['filter' => 'gsuAdminAuth']); // Send approved application to cashier queue
    
    // System Management
    $routes->get('users', 'Users::index', ['filter' => 'gsuAdminAuth']);
    $routes->get('settings', 'Settings::index', ['filter' => 'gsuAdminAuth']);
    $routes->get('reports', 'Reports::index', ['filter' => 'gsuAdminAuth']);
    $routes->get('logs', 'Logs::index', ['filter' => 'gsuAdminAuth']);
    
    // QR Scanner API for Vehicle Pass Lookup
    $routes->post('api/lookup-vehicle-pass', 'VehiclePassController::lookupVehiclePass', ['filter' => 'gsuAdminAuth']);
    
    // Sticker QR Scanner Lookup API (for partial access users)
    $routes->post('api/lookup-sticker', 'VehiclePassController::lookupSticker', ['filter' => 'gsuAdminAuth']);
});

// ========================
// GSU-ADMIN ROUTES (Legacy/Alternative Routes - redirect to main GSU routes)
// ========================
// Legacy GSU-Admin routes that redirect to the main /gsu/ routes for consistency
$routes->get('gsu-admin', function() {
    return redirect()->to('/gsu/dashboard');
});
$routes->get('gsu-admin/login', function() {
    return redirect()->to('/gsu/login');
});
$routes->get('gsu-admin/logout', function() {
    return redirect()->to('/gsu/logout');
});
$routes->get('gsu-admin/dashboard', function() {
    return redirect()->to('/gsu/dashboard');
});
$routes->get('gsu-admin/vehicle-pass', function() {
    return redirect()->to('/gsu/vehicle-pass');
});
$routes->get('gsu-admin/vehicle-pass/view/(:num)', function($id) {
    return redirect()->to('/gsu/vehicle-pass/view/' . $id);
});
$routes->get('gsu-admin/vehicle-pass/statistics', function() {
    return redirect()->to('/gsu/vehicle-pass/statistics');
});
$routes->get('gsu-admin/vehicle-pass/view-document/(:num)/(:segment)', function($applicationId, $documentType) {
    return redirect()->to('/gsu/vehicle-pass/view-document/' . $applicationId . '/' . $documentType);
});
$routes->get('gsu-admin/api/dashboard-stats', function() {
    return redirect()->to('/gsu/api/dashboard-stats');
});

// Keep POST routes for forms that might still reference the old URLs
$routes->post('gsu-admin/login', function() {
    $request = service('request');
    $response = service('response');
    
    // Forward POST data to new endpoint
    $client = \Config\Services::curlrequest();
    $newUrl = base_url('gsu/login');
    
    try {
        $result = $client->post($newUrl, [
            'form_params' => $request->getPost(),
            'cookies' => $request->getCookieStore(),
            'allow_redirects' => false
        ]);
        
        // Forward the response
        return redirect()->to('/gsu/dashboard');
    } catch (Exception $e) {
        return redirect()->to('/gsu/login')->with('error', 'Login failed. Please try again.');
    }
});

$routes->post('gsu-admin/vehicle-pass/update-status', function() {
    return redirect()->to('/gsu/vehicle-pass');
});

// ========================
// LEGACY GSU-ADMIN ROUTES (Minimal - Most functionality moved to /gsu/)
// ========================
// Keep minimal GSU-Admin controller group for backward compatibility
$routes->group('gsu-admin', ['namespace' => 'App\Controllers\GSUAdmin'], function ($routes) {
    // Authentication endpoints that might be referenced by old forms
    $routes->post('login', 'Auth::attemptLogin');
    $routes->get('logout', 'Auth::logout');
    
    // DEBUGGING ROUTES (REMOVE AFTER TESTING)
    $routes->get('api/test', function() {
        return response()->setJSON([
            'success' => true,
            'message' => 'Legacy GSU Admin API - Please use /gsu/ routes instead',
            'redirect' => base_url('gsu/'),
            'timestamp' => date('Y-m-d H:i:s')
        ]);
    });
});

// ========================
// ROOT ROUTES
// ========================
$routes->get('/', 'Home::index'); // Main homepage - public product display

// CORS Preflight Handling
$routes->options('attempt-login', 'Auth::handlePreflight');
$routes->options('attempt-email-login', 'Auth::handlePreflight');

$routes->options('auth/firebaseAuth', 'Auth::handlePreflight');

// ========================
// AUTHENTICATION ROUTES
// ========================
$routes->get('login', 'Auth::login');
$routes->get('auth/google', 'Auth::googleAuth'); // Google OAuth redirect
$routes->post('auth/firebaseAuth', 'Auth::firebaseAuth');
$routes->post('auth/authenticate', 'Auth::authenticate');
$routes->post('attempt-login', 'Auth::attemptEmailLogin'); // Traditional and email verification login
$routes->get('logout', 'Auth::logout');



// ========================
// API ROUTES (for AJAX requests)
// ========================
$routes->group('api', function ($routes) {
    // Notification API (for real-time updates)
    $routes->get('notifications/unread-count', 'NotificationController::getUnreadCount');
    $routes->get('notifications', 'NotificationController::getUserNotifications');
    $routes->post('notifications/mark-read/(:num)', 'NotificationController::markAsRead/$1');
    $routes->post('notifications/mark-all-read', 'NotificationController::markAllAsRead');
    $routes->get('notifications/recent', 'NotificationController::getRecentNotifications');
    
    // Pre-order API (for real-time updates)
    $routes->get('pre-orders/count', 'Student\PreOrderController::count');
    
    // Cart API (for real-time updates)
    $routes->get('cart/count', 'CartController::getCartCount');
});

// Cashier Login Routes
$routes->get('cashier', 'Cashier\Auth::login');
$routes->get('cashier/login', 'Cashier\Auth::login');
$routes->post('cashier/login', 'Cashier\Auth::attemptLogin');
$routes->get('cashier/logout', 'Cashier\Auth::logout');

// Cashier Dashboard & OR Number Entry Routes
$routes->get('cashier/dashboard', 'Cashier\Dashboard::index');
$routes->get('cashier/pending-payments', 'Cashier\Dashboard::pendingPayments');
$routes->post('cashier/submit-order-or-number', 'Cashier\Dashboard::submitOrderORNumber');
$routes->post('cashier/submit-vehicle-pass-or-number', 'Cashier\Dashboard::submitVehiclePassORNumber');
$routes->post('cashier/complete-order-with-adjustments', 'Cashier\Dashboard::completeOrderWithAdjustments');
$routes->post('cashier/order/(:num)/add-or', 'Cashier\Dashboard::addOrNumberToOrder/$1');
$routes->post('cashier/vehicle-pass/(:num)/add-or', 'Cashier\Dashboard::addOrNumberToVehiclePass/$1');
$routes->post('cashier/ajax-login', 'Cashier\Auth::ajaxLogin');

// Email Verification Routes
$routes->post('attempt-email-login', 'Auth::attemptEmailLogin');
$routes->get('verify-email-code', 'Auth::showVerifyEmailCode');
$routes->post('verify-email-code', 'Auth::verifyEmailCode');
$routes->post('resend-email-code', 'Auth::resendEmailCode');

// ========================
// EMAIL TESTING ROUTES (Development Only)
// ========================
$routes->get('test/email/config', 'EmailTest::testConfig');
$routes->get('test/email/verification', 'EmailTest::testVerification');
$routes->get('test/email/order', 'EmailTest::testOrder');
$routes->get('test/email/vehicle-pass', 'EmailTest::testVehiclePass');
$routes->get('test/email/all', 'EmailTest::testAll');

// ========================
// STATIC FILE SERVING
// ========================
// Serve product images from uploads directory (Public directory - new uploads)
$routes->get('uploads/products/(:segment)', function($filename) {
    // Try public directory first (new uploads)
    $publicPath = FCPATH . 'uploads/products/' . $filename;
    // Fallback to writable directory (existing uploads)
    $writablePath = WRITEPATH . 'uploads/products/' . $filename;
    
    // Security check: ensure filename contains only safe characters
    if (!preg_match('/^[a-zA-Z0-9._-]+\.(jpg|jpeg|png|gif|webp)$/i', $filename)) {
        throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
    }
    
    // Determine which path to use
    $filePath = null;
    if (file_exists($publicPath)) {
        $filePath = $publicPath;
    } elseif (file_exists($writablePath)) {
        $filePath = $writablePath;
    } else {
        throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
    }
    
    // Get MIME type
    $mimeType = mime_content_type($filePath);
    if (!$mimeType || !str_starts_with($mimeType, 'image/')) {
        throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
    }
    
    // Set headers for image serving
    $response = service('response');
    $response->setHeader('Content-Type', $mimeType);
    $response->setHeader('Content-Length', filesize($filePath));
    $response->setHeader('Cache-Control', 'public, max-age=3600'); // Cache for 1 hour
    $response->setHeader('Last-Modified', gmdate('D, d M Y H:i:s', filemtime($filePath)) . ' GMT');
    
    // Send file contents
    $response->setBody(file_get_contents($filePath));
    return $response;
});

// Debug route (remove in production)
$routes->get('debug-verification/(:num)/(:segment)', function($userId, $code) {
    $verificationModel = new \App\Models\UserVerificationCodeModel();
    $debugResult = $verificationModel->debugVerifyCode($userId, $code);
    
    return '<pre>' . json_encode($debugResult, JSON_PRETTY_PRINT) . '</pre>';
});

// Simple test route to verify CSRF is disabled
$routes->get('test-csrf-disabled', function() {
    return response()->setJSON([
        'success' => true,
        'message' => 'CSRF is disabled - this route is accessible',
        'timestamp' => date('Y-m-d H:i:s'),
        'method' => 'GET'
    ]);
});

$routes->post('test-csrf-disabled', function() {
    return response()->setJSON([
        'success' => true,
        'message' => 'CSRF is disabled - POST requests work without token',
        'timestamp' => date('Y-m-d H:i:s'),
        'method' => 'POST',
        'post_data' => request()->getPost(),
        'csrf_config' => config('Security')->csrfProtection
    ]);
});

// Test route with no filters at all
$routes->post('test-no-csrf', 'Auth::testNoCSRF');

// Debug route to check what filters are active
$routes->get('debug-filters', function() {
    $filters = config('Filters');
    $security = config('Security');
    
    return response()->setJSON([
        'success' => true,
        'message' => 'Filter debug information',
        'timestamp' => date('Y-m-d H:i:s'),
        'filters' => [
            'globals' => $filters->globals,
            'methods' => $filters->methods,
            'filters' => $filters->filters,
            'aliases' => $filters->aliases
        ],
        'security' => [
            'csrf_protection' => config('Security')->csrfProtection,
            'csrf_enabled' => (!empty(config('Security')->csrfProtection)),
            'csrf_token_name' => csrf_token(),
            'csrf_hash' => csrf_hash(),
            'session_csrf' => session('csrf_test_name')
        ],
        'session' => [
            'csrf_token' => session('csrf_test_name'),
            'session_data' => session()->get()
        ]
    ]);
});

// Direct test verification (remove in production)
$routes->get('test-verify/(:segment)', function($code) {
    // Test with the known user for abonita.jancee@gmail.com
    $verificationModel = new \App\Models\UserVerificationCodeModel();
    
    echo "<h3>Testing Verification for Code: {$code}</h3>";
    
    // Test with user ID 7 (abonita.jancee@gmail.com)
    $result = $verificationModel->verifyCode(7, $code);
    
    echo "<p><strong>Verification Result:</strong> " . ($result ? 'SUCCESS' : 'FAILED') . "</p>";
    
    // Check logs
    $logFile = WRITEPATH . 'logs/log-' . date('Y-m-d') . '.log';
    if (file_exists($logFile)) {
        $logs = file_get_contents($logFile);
        $recentLogs = array_slice(explode("\n", $logs), -50); // Last 50 lines
        echo "<h4>Recent Logs:</h4>";
        echo "<pre>" . implode("\n", $recentLogs) . "</pre>";
    }
});

// Password Setup Routes (for Google OAuth users)
$routes->post('setup-password', 'Auth::setupPassword');
$routes->post('setup-student-id', 'Auth::setupStudentId');

// Forgot Password Routes
$routes->get('forgot-password', 'Auth::showForgotPassword');
$routes->post('forgot-password', 'Auth::processForgotPassword');
$routes->post('get-user-profile-by-email', 'Auth::getUserProfileByEmail');

// Password reset CSRF token endpoint
$routes->get('csrf-token', 'Auth::getCsrfToken');

// DEBUG: Test CSRF bypass (remove in production)
$routes->post('debug-password-reset-csrf', 'Auth::debugPasswordResetCSRF');

// Two-Step Password Reset Routes
$routes->get('verify-password-reset', 'Auth::showPasswordResetVerification');
$routes->get('verify-reset-code', 'Auth::redirectToForgotPassword'); // SECURITY: Block direct access
$routes->post('verify-password-reset', 'Auth::processPasswordResetVerification'); // Step 1: Verify code (main endpoint)
$routes->post('verify-reset-code', 'Auth::processPasswordResetVerification'); // Step 1: Verify code (legacy)
$routes->post('resend-password-reset-code', 'Auth::resendPasswordResetCode'); // Resend reset code
$routes->get('set-new-password', 'Auth::showSetNewPassword'); // Step 2: Password form (with enhanced security)
$routes->post('set-new-password', 'Auth::processSetNewPassword'); // Step 2: Process password

// Legacy password reset routes (keep for backward compatibility)
$routes->get('reset-password/(:segment)', 'Auth::showResetPassword/$1');
$routes->post('reset-password', 'Auth::processResetPassword');

// ========================
// REDIRECT LEGACY ROUTES TO STUDENT PREFIX
// ========================
// Legacy dashboard and profile routes - redirect to student prefix
$routes->get('dashboard', 'Student\Dashboard::index');
$routes->get('students', 'Student\Dashboard::index');
$routes->get('students/dashboard', 'Student\Dashboard::index');
$routes->get('orders', 'Student\OrdersController::index');
$routes->get('profile', 'Student\ProfileController::index');

// ========================
// STUDENT ROUTES (With /student/ prefix)
// ========================

// Public routes for product viewing (viewable without login) - MUST BE FIRST
$routes->get('student/products/(:num)', 'Student\ProductsController::showPublic/$1');

// Redirect /student to /student/dashboard
$routes->get('student', function() {
    return redirect()->to('/student/dashboard');
});

$routes->group('student', ['namespace' => 'App\Controllers\Student'], function ($routes) {
    // Dashboard
    $routes->get('dashboard', 'Dashboard::index');
    
    // Test Navigation (for development)
    $routes->get('test-navigation', function() {
        return view('student/test_navigation', [
            'page_title' => 'Navigation Test'
        ]);
    });
    
    // Pre-Order Routes (formerly Wishlist)
    $routes->get('pre-orders', 'PreOrderController::index');
    $routes->post('pre-orders/add', 'PreOrderController::add');
    $routes->post('pre-orders/remove', 'PreOrderController::remove');
    $routes->post('pre-orders/toggle', 'PreOrderController::toggle');
    $routes->post('pre-orders/update-quantity', 'PreOrderController::updateQuantity');
    $routes->get('pre-orders/items', 'PreOrderController::getPreOrderItems');
    $routes->post('pre-orders/toggle-notification', 'PreOrderController::toggleNotification');
    $routes->post('pre-orders/check', 'PreOrderController::checkProducts'); // Check if products are in pre-orders
    
    // Notification Routes
    $routes->get('notifications', 'NotificationController::index');
    $routes->get('notifications/api', 'NotificationController::getNotifications');
    $routes->post('notifications/mark-read', 'NotificationController::markAsRead');
    $routes->post('notifications/mark-all-read', 'NotificationController::markAllAsRead');
    $routes->get('notifications/preferences', 'NotificationController::preferences');
    $routes->post('notifications/update-preferences', 'NotificationController::updatePreferences');
    $routes->get('notifications/count', 'NotificationController::getUnreadCount');
    
    // Orders
    $routes->get('orders', 'OrdersController::index');
    $routes->get('orders/data', 'OrdersController::data');
    $routes->get('orders/view/(:num)', 'OrdersController::view/$1');
    $routes->get('orders/details/(:num)', 'OrdersController::getOrderDetails/$1');
    $routes->get('orders/status/(:num)', 'OrdersController::getOrderStatus/$1'); // Real-time status polling
    // CSRF token endpoint removed - using built-in CodeIgniter helpers instead
    $routes->post('orders/cancel/(:num)', 'OrdersController::cancelOrder/$1');
    $routes->post('orders/reorder/(:num)', 'OrdersController::reorder/$1');
    $routes->get('orders/qr/(:num)', 'OrdersController::generateQR/$1');
    $routes->get('orders/download-qr/(:num)', 'OrdersController::downloadQR/$1');
    $routes->get('orders/view-qr/(:num)', 'OrdersController::viewQR/$1');
    $routes->get('orders/process-expired', 'OrdersController::processExpiredOrders'); // Batch process expired orders
    $routes->get('orders/(:num)', 'OrdersController::view/$1'); // Fallback route for direct order ID access
    
    // Return Requests - REMOVED (Feature disabled)
    
    // QR Test endpoint (for debugging)
    $routes->get('qr-test/(:num)', 'QRTestController::testQR/$1');
    $routes->get('qr-test/view/(:num)', 'QRTestController::view/$1');
    
    // Profile
    $routes->get('profile', 'ProfileController::index');
    $routes->get('profile/stats', 'ProfileController::stats');
    $routes->get('profile/recent-activities', 'ProfileController::getRecentActivities');
    $routes->post('profile/update', 'ProfileController::updateProfile');
    $routes->post('profile/upload-photo', 'ProfileController::uploadPhoto');
    $routes->post('profile/sync-google-photo', 'ProfileController::syncGooglePhoto');
    $routes->post('profile/change-password', 'ProfileController::changePassword');
    $routes->post('profile/delete-account', 'ProfileController::deleteAccount');
    
    // Vehicle Pass
    $routes->get('vehicle-pass', 'VehiclePassController::index');
    $routes->get('vehicle-pass/create', 'VehiclePassController::create');
    $routes->post('vehicle-pass/store', 'VehiclePassController::store');
    $routes->get('vehicle-pass/view/(:num)', 'VehiclePassController::view/$1');
    $routes->post('vehicle-pass/reupload/(:num)', 'VehiclePassController::reupload/$1');
    $routes->post('vehicle-pass/cancel-application/(:num)', 'VehiclePassController::cancel/$1');
    $routes->get('vehicle-pass/download/(:num)/(:segment)', 'VehiclePassController::downloadDocument/$1/$2');
    $routes->get('vehicle-pass/view-document/(:num)/(:segment)', 'VehiclePassController::viewDocument/$1/$2');
    $routes->get('vehicle-pass/qr/(:num)', 'VehiclePassController::viewQR/$1');
    $routes->get('vehicle-pass/qr-page/(:num)', 'VehiclePassController::qrPage/$1');
    $routes->get('vehicle-pass/download-qr/(:num)', 'VehiclePassController::downloadQR/$1');
    
    // Sticker Proof Upload Routes (for partially approved applications)
    $routes->post('vehicle-pass/upload-sticker-proof/(:num)', 'VehiclePassController::uploadStickerProof/$1'); // Upload sticker placement proof
    $routes->post('vehicle-pass/upload-proof/(:num)', 'VehiclePassController::uploadStickerProof/$1'); // Upload sticker placement proof (alias)
    $routes->get('vehicle-pass/view-sticker-proof/(:num)', 'VehiclePassController::viewStickerProof/$1'); // View uploaded sticker proof
    
    // Activity Routes
    $routes->get('activities', 'ActivityController::getActivities');
    $routes->get('activities/stats', 'ActivityController::getStats');
    
    // Student Messages Routes
    $routes->get('messages', 'MessagesController::index', ['filter' => 'studentAuth']);
    $routes->post('messages/send', 'MessagesController::sendMessage', ['filter' => 'studentAuth']);
    $routes->get('messages/new/(:num)', 'MessagesController::getNewMessages/$1', ['filter' => 'studentAuth']);
    $routes->get('messages/unread-count', 'MessagesController::getUnreadCount', ['filter' => 'studentAuth']);
    $routes->post('messages/typing', 'MessagesController::setTypingStatus', ['filter' => 'studentAuth']);
    
    // Test Activity Routes (for development)
    $routes->get('test-activities/create', 'TestActivityController::createSampleActivities');
    $routes->get('test-activities/clear', 'TestActivityController::clearActivities');
    
    // Checkout Routes
    $routes->get('checkout', 'CheckoutController::index');
    $routes->post('checkout/process', 'CheckoutController::processOrder');
    $routes->post('checkout/buy-now', 'CheckoutController::buyNow');
    
    // Products - Protected routes for logged-in actions only
    // Note: Product viewing (/products/{id}) is PUBLIC - see routes outside this group
    $routes->get('products', 'ProductsController::index');
    $routes->get('products/search', 'ProductsController::search'); // Real-time search endpoint for products page
    $routes->get('products/searchApi', 'ProductsController::searchApi'); // Search API endpoint for dropdown
    $routes->get('products/test', 'ProductsController::test'); // Debug route
    // REMOVED: products/show/(:num) and products/(:num) - now handled by public route
    
    // Shopping redirect routes (redirect removed shopping functionality to products page)
    $routes->get('shopping', 'ProductsController::index');
    $routes->get('shopping/products', 'ProductsController::index');
    $routes->get('shopping/product/(:num)', function($productId) {
        return redirect()->to('/student/products/' . $productId);
    });
    $routes->get('shopping/category/(:num)', function($categoryId) {
        return redirect()->to('/student/products?category=' . $categoryId);
    });
    $routes->get('shopping/cart', function() {
        return redirect()->to('/student/dashboard');
    });
    $routes->get('shopping/checkout', function() {
        return redirect()->to('/student/checkout');
    });
});

// ========================
// QR CODE AND IMAGE SERVING ROUTES (No auth required)
// ========================
$routes->get('profile-photo/(:segment)', 'Student\ProfileController::servePhoto/$1');
$routes->get('product-image/(:segment)', 'Api\ProductController::serveImage/$1');

// Static file serving for uploads (for PHP built-in server)
$routes->get('uploads/products/(:segment)', function($filename) {
    $filePath = FCPATH . 'uploads/products/' . $filename;
    
    if (!file_exists($filePath) || !is_file($filePath)) {
        throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
    }
    
    $mimeType = mime_content_type($filePath);
    $response = service('response');
    
    $response->setHeader('Content-Type', $mimeType);
    $response->setHeader('Content-Length', filesize($filePath));
    $response->setHeader('Cache-Control', 'public, max-age=31536000'); // 1 year cache
    $response->setHeader('Expires', gmdate('D, d M Y H:i:s', time() + 31536000) . ' GMT');
    
    $response->setBody(file_get_contents($filePath));
    return $response;
});

// QR Debug routes (for testing)
$routes->get('qr-debug', 'QRDebugController::index');
$routes->get('qr-debug/simple/(:num)', 'QRDebugController::simple/$1');
$routes->get('qr-debug/test/(:num)', 'QRDebugController::testOrder/$1');
$routes->get('qr-debug/view/(:num)', 'QRDebugController::viewQR/$1');

// QR File Download Routes
$routes->get('qr/download/(:segment)', 'QRFileController::download/$1');
$routes->get('qr/view/(:segment)', 'QRFileController::view/$1');

// QR System Test Page
$routes->get('qr-system-test', function() {
    return view('qr_system_test');
});

// QR System Status
$routes->get('qr-system-status', 'QRSystemStatus::index');

// Dynamic Base URL Test
$routes->get('test-dynamic-base-url', function() {
    return view('test_dynamic_base_url');
});

// QR Configuration Test
$routes->get('qr-config-test', 'QRConfigTest::index');
$routes->post('qr-config-test/test-generation', 'QRConfigTest::testGeneration');
$routes->post('qr-config-test/test-scanning', 'QRConfigTest::testScanning');
$routes->post('qr-config-test/test-round-trip', 'QRConfigTest::testRoundTrip');
$routes->get('qr-config-test/library-status', 'QRConfigTest::libraryStatus');

// ========================
// DEBUG ROUTES (TEMPORARY)
// ========================
$routes->get('debug/test-pre-orders-api', 'DebugController::testPreOrdersAPI');
$routes->get('debug/test-notifications-api', 'DebugController::testNotificationsAPI');
$routes->get('debug/test-database-tables', 'DebugController::testDatabaseTables');
$routes->get('debug/test-pre-orders-controller', 'DebugController::testPreOrdersController');

// Session Debug Route
$routes->get('debug/session', function() {
    $sessionManager = new \App\Services\SessionManager();
    
    return response()->setJSON([
        'success' => true,
        'timestamp' => date('Y-m-d H:i:s'),
        'session_id' => session_id(),
        'raw_session_data' => session()->get(),
        'active_sessions' => $sessionManager->getActiveSessions(),
        'active_session_type' => $sessionManager->getActiveSessionType(),
        'is_student_logged_in' => $sessionManager->isUserLoggedIn('student'),
        'is_admin_logged_in' => $sessionManager->isUserLoggedIn('admin'),
        'is_cashier_logged_in' => $sessionManager->isUserLoggedIn('cashier'),
        'student_session' => $sessionManager->getUserSession('student'),
        'admin_session' => $sessionManager->getUserSession('admin'),
        'cashier_session' => $sessionManager->getUserSession('cashier'),
        'session_config' => [
            'expiration' => config('Session')->expiration,
            'cookie_name' => config('Session')->cookieName,
            'match_ip' => config('Session')->matchIP,
            'time_to_update' => config('Session')->timeToUpdate
        ]
    ]);
});

// Fix Student Session Route (if they get logged out)
$routes->get('fix-student-session', function() {
    $sessionManager = new \App\Services\SessionManager();
    $session = session();
    
    // Check if there's a student session that was lost
    $studentSession = $sessionManager->getUserSession('student');
    
    if (!$studentSession) {
        // Try to restore from raw session data
        $rawSession = $session->get();
        log_message('info', 'Attempting to fix student session from raw data: ' . json_encode($rawSession));
        
        // Look for student data in raw session
        if (isset($rawSession['student_logged_in']) && $rawSession['student_logged_in']) {
            $studentData = [
                'logged_in' => true,
                'id' => $rawSession['student_id'] ?? null,
                'email' => $rawSession['student_email'] ?? null,
                'name' => $rawSession['student_name'] ?? null,
                'google_id' => $rawSession['student_google_id'] ?? null
            ];
            
            if ($studentData['id']) {
                $sessionManager->setUserSession('student', $studentData);
                log_message('info', 'Student session restored successfully for ID: ' . $studentData['id']);
                
                return response()->setJSON([
                    'success' => true,
                    'message' => 'Student session restored successfully',
                    'student_data' => $studentData,
                    'redirect' => '/student/dashboard'
                ]);
            }
        }
    }
    
    return response()->setJSON([
        'success' => false,
        'message' => 'No student session data found to restore',
        'raw_session' => $session->get(),
        'redirect' => '/login'
    ]);
});

// Debug Homepage Session Route
$routes->get('debug-homepage-session', function() {
    $session = session();
    $sessionManager = new \App\Services\SessionManager();
    
    return response()->setJSON([
        'success' => true,
        'timestamp' => date('Y-m-d H:i:s'),
        'message' => 'Homepage session debug - checking if homepage causes logout',
        'session_id' => session_id(),
        'raw_session_data' => $session->get(),
        'student_logged_in' => $session->get('student_logged_in'),
        'student_id' => $session->get('student_id'),
        'student_name' => $session->get('student_name'),
        'active_sessions' => $sessionManager->getActiveSessions(),
        'active_session_type' => $sessionManager->getActiveSessionType(),
        'session_stats' => $sessionManager->getSessionStats(),
        'session_file_path' => session_save_path() . '/ci_session' . session_id(),
        'session_file_exists' => file_exists(session_save_path() . '/ci_session' . session_id()),
        'test' => 'If you see this data, the homepage is not directly clearing sessions'
    ]);
});

// Debug Admin Dashboard Session Route  
$routes->get('debug-admin-session', function() {
    $session = session();
    $sessionManager = new \App\Services\SessionManager();
    
    return response()->setJSON([
        'success' => true,
        'timestamp' => date('Y-m-d H:i:s'),
        'message' => 'Admin session debug - checking session state when accessing admin area',
        'session_id' => session_id(),
        'raw_session_data' => $session->get(),
        'student_logged_in' => $session->get('student_logged_in'),
        'student_id' => $session->get('student_id'),
        'admin_logged_in' => $session->get('admin_logged_in'),
        'admin_id' => $session->get('admin_id'),
        'active_sessions' => $sessionManager->getActiveSessions(),
        'active_session_type' => $sessionManager->getActiveSessionType(),
        'session_stats' => $sessionManager->getSessionStats(),
        'test' => 'This route mimics accessing admin area to see if sessions get cleared'
    ]);
});

// ========================
// API ROUTES
// ========================
// Universal Notification API Routes (works for all user types)
$routes->group('api/notifications', ['namespace' => 'App\Controllers\Api'], function ($routes) {
    // Add OPTIONS support for CORS
    $routes->options('/', 'NotificationModalController::handlePreflight');
    $routes->options('modal', 'NotificationModalController::handlePreflight');
    $routes->options('unread-count', 'NotificationModalController::handlePreflight');
    $routes->options('mark-read', 'NotificationModalController::handlePreflight');
    $routes->options('mark-all-read', 'NotificationModalController::handlePreflight');
    $routes->options('preferences', 'NotificationModalController::handlePreflight');
    $routes->options('stats', 'NotificationModalController::handlePreflight');
    
    $routes->get('/', 'NotificationModalController::getNotifications');
    $routes->get('unread-count', 'NotificationModalController::getUnreadCount');
    $routes->post('mark-read', 'NotificationModalController::markAsRead');
    $routes->post('mark-all-read', 'NotificationModalController::markAllRead');
    $routes->get('preferences', 'NotificationModalController::getPreferences');
    $routes->post('preferences', 'NotificationModalController::updatePreferences');
    $routes->get('stats', 'NotificationModalController::getStats');
    $routes->get('modal', 'NotificationModalController::getNotifications'); // For modal content
});



// Universal Pre-Orders API Routes (for modal functionality) - formerly Wishlist
$routes->group('api/pre-orders', ['namespace' => 'App\Controllers\Student'], function ($routes) {
    $routes->get('/', 'PreOrderController::getPreOrderItems');
    $routes->get('modal', 'PreOrderController::getPreOrdersModal');
    $routes->get('count', 'PreOrderController::count'); // Add this line for the count endpoint
    $routes->post('add', 'PreOrderController::add');
    $routes->post('remove', 'PreOrderController::remove');
    $routes->post('toggle', 'PreOrderController::toggle');
});

// Products API Routes (accessible by both admin and students)
$routes->group('api/products', ['namespace' => 'App\Controllers\Api'], function ($routes) {
    $routes->get('/', 'ProductController::index'); // Get all available products
    $routes->get('(:num)', 'ProductController::getProduct/$1'); // Get single product details
    $routes->get('(:num)/variations', 'ProductController::getProductVariations/$1'); // Get product variations
    $routes->get('(:num)/has-variations', 'ProductController::hasVariations/$1'); // Check if product has variations
    $routes->post('validate-stock', 'ProductController::validateStock'); // Batch stock validation before order submission
});

// Cart API Routes (needed for dashboard functionality)
$routes->group('api/cart', ['namespace' => 'App\Controllers\Api'], function ($routes) {
    $routes->get('/', 'CartController::getItems');
    $routes->post('add', 'CartController::addItem');
    $routes->post('update', 'CartController::updateItem');
    $routes->post('remove', 'CartController::removeItem');
    $routes->post('clear', 'CartController::clearCart');
    $routes->get('count', 'CartController::getCartCount');
});

// Student Test Routes
$routes->group('student', ['namespace' => 'App\Controllers\Student'], function ($routes) {
    $routes->get('test-optimized-navigation', function() {
        return view('student/test_optimized_navigation', [
            'title' => 'Optimized Navigation Test',
            'description' => 'Testing the new optimized student navigation system'
        ]);
    });
});

// Orders API Routes
$routes->group('api/order', ['namespace' => 'App\Controllers\Api'], function ($routes) {
    $routes->post('create', 'OrderController::create');
    $routes->get('(:num)', 'OrderController::getOrder/$1');
});

// Legacy Orders API Routes
$routes->group('api/orders', ['namespace' => 'App\Controllers\Api'], function ($routes) {
    $routes->get('recent', 'OrdersController::recent');
    $routes->get('stats', 'OrdersController::stats');
    $routes->post('create', 'OrderController::create'); // Redirect to new controller
});

// Student API Routes
$routes->group('api/student', ['namespace' => 'App\Controllers\Student'], function ($routes) {
    $routes->get('dashboard-stats', 'Dashboard::getStats');
    $routes->get('stats', 'Dashboard::getStats'); // Alias for dashboard-stats
    
    // Student Notification API Routes (for real-time notifications)
    $routes->get('notifications/unread-count', 'NotificationApiController::getUnreadCount', ['filter' => 'studentAuth']);
    $routes->get('notifications/check', 'NotificationApiController::checkForUpdates', ['filter' => 'studentAuth']);
    $routes->get('notifications/recent', 'NotificationApiController::getRecentNotifications', ['filter' => 'studentAuth']);
    $routes->post('notifications/mark-read', 'NotificationApiController::markAsRead', ['filter' => 'studentAuth']);
    $routes->post('notifications/mark-all-read', 'NotificationApiController::markAllAsRead', ['filter' => 'studentAuth']);
    $routes->get('notifications/stats', 'NotificationApiController::getStats', ['filter' => 'studentAuth']);
});

// Profile API Routes
$routes->group('api/profile', ['namespace' => 'App\Controllers\Student', 'filter' => 'studentAuth'], function ($routes) {
    $routes->get('check-setup-status', 'ProfileController::checkSetupStatus');
    $routes->post('sync-google-photo', 'ProfileController::syncGooglePhoto');
    $routes->post('update', 'ProfileController::updateProfile');
    $routes->post('setup-password', 'ProfileController::setupPassword');
    $routes->post('setup-student-id', 'ProfileController::setupStudentId');
    $routes->post('defer-student-id', 'ProfileController::deferStudentId');
    $routes->get('export', 'ProfileController::exportData');
    $routes->post('clear-activity', 'ProfileController::clearActivity');
    $routes->delete('delete', 'ProfileController::deleteAccount');
    
    // Enhanced Profile API Routes
    $routes->get('active-sessions', 'ProfileController::getActiveSessions');
    $routes->post('terminate-session', 'ProfileController::terminateSession');
    $routes->post('change-password', 'ProfileController::changePassword');
    
    // Student ID OCR Routes (NEW)
    $routes->post('process-student-id-ocr', 'ProfileController::processStudentIDOCR');
    $routes->post('check-student-id', 'ProfileController::checkStudentId'); // Check for duplicate Student ID
    $routes->post('setup-student-id-with-ocr', 'ProfileController::setupStudentId'); // Uses same method with OCR support
});

// ========================
// ADMIN ROUTES (Admin Prefix)
// ========================
$routes->group('admin', ['namespace' => 'App\Controllers\Admin'], function ($routes) {
    // Admin Authentication
    $routes->get('/', 'Auth::login'); // /admin -> admin login
    $routes->get('login', 'Auth::login'); // /admin/login
    $routes->post('login', 'Auth::attemptLogin');
    $routes->get('logout', 'Auth::logout');
    
    // Admin Dashboard (protected)
    $routes->get('dashboard', 'Dashboard::index', ['filter' => 'adminAuth']); // /admin/dashboard
    
    // Preline UI Demo Dashboard (for testing)
    $routes->get('preline-demo', function() {
        return view('admin/dashboard_preline_demo', [
            'page_title' => 'Preline UI Demo Dashboard'
        ]);
    }, ['filter' => 'adminAuth']); // /admin/preline-demo
    $routes->get('dashboard/revenueData', 'Dashboard::revenueData', ['filter' => 'adminAuth']); // API endpoint
    $routes->get('dashboard/orderStatusData', 'Dashboard::orderStatusData', ['filter' => 'adminAuth']); // API endpoint
    $routes->get('dashboard/systemStatus', 'Dashboard::systemStatus', ['filter' => 'adminAuth']); // API endpoint
    $routes->get('dashboard/quick-stats', 'Dashboard::getQuickStats', ['filter' => 'adminAuth']); // Quick stats for navbar
    $routes->get('dashboard/recent-orders-data', 'Dashboard::getRecentOrdersData', ['filter' => 'adminAuth']); // Recent orders data
    $routes->get('dashboard/notifications', 'Dashboard::notifications', ['filter' => 'adminAuth']); // Real-time notifications
    $routes->get('dashboard/notificationCounts', 'Dashboard::notificationCounts', ['filter' => 'adminAuth']); // For sidebar badges
    $routes->get('dashboard/profit-analytics', 'Dashboard::profitAnalytics', ['filter' => 'adminAuth']); // Profit analytics data
    $routes->get('dashboard/cost-analysis', 'Dashboard::costAnalysis', ['filter' => 'adminAuth']); // Cost analysis data
    $routes->post('dashboard/validate-qr', 'Dashboard::validateQR', ['filter' => 'adminAuth']); // QR validation endpoint
    
    // Admin Dashboard API Endpoints
    $routes->get('api/revenue-data', 'Dashboard::revenueData', ['filter' => 'adminAuth']);
    $routes->get('api/order-status-data', 'Dashboard::orderStatusData', ['filter' => 'adminAuth']);
    $routes->get('api/system-status', 'Dashboard::systemStatus', ['filter' => 'adminAuth']);
    $routes->get('api/quick-stats', 'Dashboard::quickStats', ['filter' => 'adminAuth']);
    $routes->get('api/notification-counts', 'Dashboard::notificationCounts', ['filter' => 'adminAuth']);
    
    // Order Management
    $routes->get('orders', 'Orders::index', ['filter' => 'adminAuth']);
    $routes->post('orders/data', 'Orders::getData', ['filter' => 'adminAuth']);
    $routes->get('orders/data', 'Orders::getData', ['filter' => 'adminAuth']);
    
    // Order API endpoints for AJAX (MISSING - FIXED!)
    $routes->get('orders/api/list', 'Orders::apiList', ['filter' => 'adminAuth']); // Card view data
    $routes->post('orders/api/list', 'Orders::apiList', ['filter' => 'adminAuth']); // Card view data POST
    $routes->get('orders/api/stats', 'Orders::apiStats', ['filter' => 'adminAuth']); // Statistics for dashboard cards
    $routes->post('orders/api/stats', 'Orders::apiStats', ['filter' => 'adminAuth']); // Statistics for dashboard cards POST
    $routes->get('orders/pending-count', 'Orders::getPendingCount', ['filter' => 'adminAuth']); // Sidebar badge count
    
    // Other order routes
    $routes->get('orders/export', 'Orders::export', ['filter' => 'adminAuth']); // CSV export
    $routes->get('orders/view/(:num)', 'Orders::view/$1', ['filter' => 'adminAuth']);
    $routes->get('orders/receipt/(:num)', 'Orders::receipt/$1', ['filter' => 'adminAuth']);
    $routes->get('orders/receipt-pdf/(:num)', 'Orders::receiptPDF/$1', ['filter' => 'adminAuth']); // PDF receipt generation
    $routes->post('orders/update-status', 'Orders::updateOrderStatus', ['filter' => 'adminAuth']);
    $routes->post('orders/update-order-status', 'Orders::updateOrderStatus', ['filter' => 'adminAuth']); // Kebab-case version
    $routes->post('orders/process-completion', 'Orders::processCompletion', ['filter' => 'adminAuth']);
    $routes->post('orders/cancel', 'Orders::cancel', ['filter' => 'adminAuth']);
    $routes->post('orders/delete', 'Orders::delete', ['filter' => 'adminAuth']); // New delete route
    $routes->delete('orders/delete/(:num)', 'Orders::delete/$1', ['filter' => 'adminAuth']); // DELETE method route
    $routes->post('orders/complete-via-qr', 'Orders::completeViaQR', ['filter' => 'adminAuth']);
    $routes->post('orders/process-vehicle-pass-qr', 'Orders::processVehiclePassQR', ['filter' => 'adminAuth']);
    $routes->post('orders/update-status-direct', 'Orders::updateStatusDirect'); // No filter for testing
    $routes->get('orders/debug-session', 'Orders::debugSession', ['filter' => 'adminAuth']); // Debug endpoint
    $routes->get('orders/test-endpoint', 'Orders::testEndpoint', ['filter' => 'adminAuth']); // Test endpoint
    $routes->post('orders/test-endpoint', 'Orders::testEndpoint', ['filter' => 'adminAuth']); // Test endpoint POST
    $routes->post('orders/bulk-action', 'Orders::bulkAction', ['filter' => 'adminAuth']);
    $routes->get('orders/stats', 'Orders::getStats', ['filter' => 'adminAuth']);
    
    // QR Scanner Order Processing Routes
    $routes->get('orders/scan-result', 'Orders::scanResult', ['filter' => 'adminAuth']); // QR scan result handler
    $routes->post('orders/process-completion', 'Orders::processCompletion', ['filter' => 'adminAuth']); // Process completion
    
    // Debug route for testing lookup routing (remove after debugging)
    $routes->get('orders/lookup-debug', function() {
        log_message('info', '[LOOKUP-DEBUG] Route reached successfully');
        return response()->setJSON([
            'success' => true,
            'message' => 'Lookup debug route works',
            'timestamp' => date('Y-m-d H:i:s'),
            'uri' => service('request')->getUri()->getPath()
        ]);
    });
    
    $routes->get('orders/lookup', 'Orders::lookup', ['filter' => 'adminAuth']); // Manual order lookup
    $routes->post('orders/lookup', 'Orders::lookup', ['filter' => 'adminAuth']); // Manual order lookup POST
    $routes->post('orders/lookup-application', 'Orders::lookupApplication', ['filter' => 'adminAuth']); // Application number lookup
    
    // Enhanced QR Scanner Workflow - Application Number Validation
    $routes->post('validate-application-number', 'AdminQRController::lookupApplication', ['filter' => 'adminAuth']);
    
    // Database Lookup Endpoints for QR Scanner
    $routes->post('lookup-application', 'AdminQRController::lookupApplication', ['filter' => 'adminAuth']);
    $routes->post('lookup-order', 'AdminQRController::lookupOrder', ['filter' => 'adminAuth']);
    
    // Product Management
    $routes->get('products', 'Products::index', ['filter' => 'adminAuth']);
    $routes->get('products/data', 'Products::data', ['filter' => 'adminAuth']); // Add data endpoint
    $routes->get('products/stats', 'Products::stats', ['filter' => 'adminAuth']); // Add stats endpoint
    $routes->get('products/get-categories', 'Products::getCategories', ['filter' => 'adminAuth']); // Add categories endpoint
    $routes->get('products/view/(:num)', 'Products::view/$1', ['filter' => 'adminAuth']); // Add view endpoint
    $routes->post('products/data', 'Products::data', ['filter' => 'adminAuth']);
    $routes->get('products/create', 'Products::create', ['filter' => 'adminAuth']);
    $routes->post('products/store', 'Products::store', ['filter' => 'adminAuth']);
    $routes->get('products/edit/(:num)', 'Products::edit/$1', ['filter' => 'adminAuth']);
    $routes->post('products/update/(:num)', 'Products::update/$1', ['filter' => 'adminAuth']);
    $routes->delete('products/delete/(:num)', 'Products::delete/$1', ['filter' => 'adminAuth']);
    
    // New Image Upload Routes
    $routes->post('products/upload-images/(:num)', 'Products::uploadImages/$1', ['filter' => 'adminAuth']);
    $routes->post('products/apply-image-changes/(:num)', 'Products::applyImageChanges/$1', ['filter' => 'adminAuth']);
    
    // Product Variation Routes
    $routes->get('products/get-variations/(:num)', 'Products::getVariations/$1', ['filter' => 'adminAuth']);
    
    // Product Stock Management
    $routes->post('products/update-stock', 'Products::updateStock', ['filter' => 'adminAuth']); // Add stock update endpoint
    $routes->post('products/sync-statuses', 'Products::syncProductStatuses', ['filter' => 'adminAuth']); // Sync all product statuses based on stock
    
    // Student Management
    $routes->get('students', 'Students::index', ['filter' => 'adminAuth']);
    $routes->get('students/add', 'Students::create', ['filter' => 'adminAuth']);
    $routes->post('students/store', 'Students::store', ['filter' => 'adminAuth']);
    $routes->get('students/edit/(:num)', 'Students::edit/$1', ['filter' => 'adminAuth']);
    $routes->post('students/update/(:num)', 'Students::update/$1', ['filter' => 'adminAuth']);
    $routes->post('students/data', 'Students::getData', ['filter' => 'adminAuth']);
    $routes->get('students/data', 'Students::getData', ['filter' => 'adminAuth']);
    $routes->get('students/view/(:num)', 'Students::view/$1', ['filter' => 'adminAuth']);
    $routes->post('students/update-status', 'Students::updateStatus', ['filter' => 'adminAuth']);
    $routes->post('students/bulk-action', 'Students::bulkAction', ['filter' => 'adminAuth']);
    $routes->get('students/stats', 'Students::getStats', ['filter' => 'adminAuth']);
    $routes->get('students/export', 'Students::export', ['filter' => 'adminAuth']);
    // New student editing routes
    $routes->get('students/get-data/(:num)', 'Students::getStudentData/$1', ['filter' => 'adminAuth']);
    $routes->post('students/update-student/(:num)', 'Students::updateStudent/$1', ['filter' => 'adminAuth']);
    // Duplicate student number check endpoint
    $routes->post('students/check-student-id-number', 'Students::checkStudentIdNumber', ['filter' => 'adminAuth']);
    $routes->get('students/check-student-id-number', 'Students::checkStudentIdNumber', ['filter' => 'adminAuth']);
    
    // Inventory Management
    $routes->get('inventory', 'Inventory::index', ['filter' => 'adminAuth']);
    $routes->post('inventory/store', 'Inventory::store', ['filter' => 'adminAuth']); // Add new product
    $routes->post('inventory/data', 'Inventory::getData', ['filter' => 'adminAuth']);
    $routes->get('inventory/stats', 'Inventory::getStats', ['filter' => 'adminAuth']); // Add this line
    $routes->get('inventory/categories', 'Inventory::getCategories', ['filter' => 'adminAuth']);
    $routes->get('inventory/suppliers', 'Inventory::getSuppliers', ['filter' => 'adminAuth']);
    $routes->post('inventory/update-stock', 'Inventory::updateStock', ['filter' => 'adminAuth']); // Updated for simplified stock
    $routes->get('inventory/history/(:num)', 'Inventory::stockHistory/$1', ['filter' => 'adminAuth']);
    $routes->post('inventory/preview-bulk', 'Inventory::previewBulkUpdate', ['filter' => 'adminAuth']);
    $routes->post('inventory/apply-bulk', 'Inventory::applyBulkUpdate', ['filter' => 'adminAuth']);
    $routes->get('inventory/template', 'Inventory::downloadTemplate', ['filter' => 'adminAuth']);
    $routes->get('inventory/stats', 'Inventory::getStats', ['filter' => 'adminAuth']);
    $routes->get('inventory/export', 'Inventory::export', ['filter' => 'adminAuth']);
    
    // Product Variations Management
    $routes->get('inventory/variations/(:num)', 'Inventory::getVariations/$1', ['filter' => 'adminAuth']);
    $routes->post('inventory/variations/store', 'Inventory::storeVariation', ['filter' => 'adminAuth']);
    $routes->delete('inventory/variations/delete/(:num)', 'Inventory::deleteVariation/$1', ['filter' => 'adminAuth']);
    $routes->post('inventory/variations/delete/(:num)', 'Inventory::deleteVariation/$1', ['filter' => 'adminAuth']); // POST workaround for hosts that block DELETE method
    $routes->post('inventory/variation-options/store', 'Inventory::storeVariationOption', ['filter' => 'adminAuth']);
    $routes->post('inventory/variation-options/update-stock/(:num)', 'Inventory::updateVariationStock/$1', ['filter' => 'adminAuth']);
    $routes->post('inventory/variation-options/update-price/(:num)', 'Inventory::updateVariationPrice/$1', ['filter' => 'adminAuth']);
    $routes->post('inventory/variation-options/update-cost-price/(:num)', 'Inventory::updateVariationCostPrice/$1', ['filter' => 'adminAuth']);
    $routes->post('inventory/variation-options/update-selling-price/(:num)', 'Inventory::updateVariationSellingPrice/$1', ['filter' => 'adminAuth']);
    $routes->delete('inventory/variation-options/delete/(:num)', 'Inventory::deleteVariationOption/$1', ['filter' => 'adminAuth']);
    $routes->post('inventory/variation-options/delete/(:num)', 'Inventory::deleteVariationOption/$1', ['filter' => 'adminAuth']); // POST workaround for hosts that block DELETE method
    
    // Category Management Routes
    $routes->get('inventory/categories/manage', 'Inventory::categoriesManage', ['filter' => 'adminAuth']);
    $routes->post('inventory/categories/store', 'Inventory::categoriesStore', ['filter' => 'adminAuth']);
    $routes->put('inventory/categories/update/(:num)', 'Inventory::categoriesUpdate/$1', ['filter' => 'adminAuth']);
    $routes->delete('inventory/categories/delete/(:num)', 'Inventory::categoriesDelete/$1', ['filter' => 'adminAuth']);
    $routes->post('inventory/categories/delete/(:num)', 'Inventory::categoriesDelete/$1', ['filter' => 'adminAuth']); // POST workaround for hosts that block DELETE method
    
    // Product Management Routes (for inventory management)
    $routes->get('inventory/get-product/(:num)', 'Inventory::getProduct/$1', ['filter' => 'adminAuth']);
    $routes->post('inventory/update-product', 'Inventory::updateProduct', ['filter' => 'adminAuth']);
    $routes->delete('inventory/delete/(:num)', 'Inventory::delete/$1', ['filter' => 'adminAuth']);
    $routes->post('inventory/delete/(:num)', 'Inventory::delete/$1', ['filter' => 'adminAuth']); // POST workaround for hosts that block DELETE method
    $routes->get('inventory/check-product-orders/(:num)', 'Inventory::checkProductOrders/$1', ['filter' => 'adminAuth']); // Order validation for deletion
    $routes->get('inventory/statistics/(:num)', 'Inventory::getStatistics/$1', ['filter' => 'adminAuth']); // Product statistics endpoint
    
    // Reports
    $routes->get('reports', 'Reports::index', ['filter' => 'adminAuth']);
    $routes->get('reports/dashboard-data', 'Reports::getDashboardData', ['filter' => 'adminAuth']); // API endpoint for real data
    $routes->get('reports/profit-analysis', function() {
        return view('admin/reports/profit_analysis', [
            'title' => 'Product Profit Analysis - PRODAXSYS',
            'page' => 'reports'
        ]);
    }, ['filter' => 'adminAuth']); // Product profit analysis page
    $routes->get('reports/profit-analysis-data', 'Reports::getProductProfitAnalysis', ['filter' => 'adminAuth']); // Product profit analysis API
    $routes->get('reports/export-profit-analysis', 'Reports::exportProfitAnalysis', ['filter' => 'adminAuth']); // NEW: Profit Analysis PDF Export
    $routes->get('reports/export-product-sales-billing', 'Reports::exportProductSalesBilling', ['filter' => 'adminAuth']); // NEW: MNM Garments-style Billing Report PDF
    $routes->get('reports/export', 'Reports::exportReport', ['filter' => 'adminAuth']); // Export functionality
    $routes->get('reports/export-alt', 'Reports::exportReportAlt', ['filter' => 'adminAuth']); // Alternative export method
    $routes->get('reports/sales', 'Reports::sales', ['filter' => 'adminAuth']);
    $routes->get('reports/products', 'Reports::products', ['filter' => 'adminAuth']);
    $routes->get('reports/customers', 'Reports::customers', ['filter' => 'adminAuth']);
    $routes->get('reports/inventory', 'Reports::inventory', ['filter' => 'adminAuth']);
    $routes->get('reports/financial', 'Reports::financial', ['filter' => 'adminAuth']);
    $routes->get('reports/export-sales', 'Reports::exportSales', ['filter' => 'adminAuth']);
    
    // Analytics
    $routes->get('analytics', 'Analytics::index', ['filter' => 'adminAuth']);
    $routes->get('analytics/realtime-data', 'Analytics::realtimeData', ['filter' => 'adminAuth']);
    $routes->get('analytics/sales-trends', 'Analytics::salesTrends', ['filter' => 'adminAuth']);
    $routes->get('analytics/product-analytics', 'Analytics::productAnalytics', ['filter' => 'adminAuth']);
    $routes->get('analytics/customer-analytics', 'Analytics::customerAnalytics', ['filter' => 'adminAuth']);
    $routes->get('analytics/financial-analytics', 'Analytics::financialAnalytics', ['filter' => 'adminAuth']);
    $routes->get('analytics/performance-metrics', 'Analytics::performanceMetrics', ['filter' => 'adminAuth']);
    $routes->get('analytics/predictive-analytics', 'Analytics::predictiveAnalytics', ['filter' => 'adminAuth']);
    
    // QR Scanner (API endpoints only - UI is modal-based)
    // QR scanner endpoints for modal functionality - Updated for admin order management
    $routes->post('qr-scanner/scan-file', 'Orders::processQRUpload', ['filter' => 'adminAuth']); // File upload QR processing
    $routes->post('qr-scanner/scan-text', 'Orders::processQRText', ['filter' => 'adminAuth']); // Manual text entry QR processing
    $routes->post('qr-scanner/camera-scan', 'Orders::processQRCamera', ['filter' => 'adminAuth']); // Camera QR processing
    $routes->post('qr-scanner/save-vehicle-pass-sticker', 'QRScannerController::saveVehiclePassSticker', ['filter' => 'adminAuth']);
    $routes->get('qr-scanner/system-status', 'QRScannerController::systemStatus', ['filter' => 'adminAuth']);
    $routes->post('qr_scanner/process', 'QRScannerController::process', ['filter' => 'adminAuth']); // QR processing endpoint
    
    // Missing Dashboard API Endpoints
    $routes->get('dashboard/recent-activity', 'Dashboard::getRecentActivity', ['filter' => 'adminAuth']);
    $routes->get('dashboard/recent-orders-data', 'Dashboard::getRecentOrdersData', ['filter' => 'adminAuth']);
    $routes->get('dashboard/notifications', 'Dashboard::notifications', ['filter' => 'adminAuth']);
    $routes->get('dashboard/quick-stats', 'Dashboard::getQuickStats', ['filter' => 'adminAuth']);
    
    // QR Modal Test
    $routes->get('test-qr-modal', function() {
        return view('admin/test_qr_modal', [
            'page_title' => 'QR Scanner Modal Test'
        ]);
    }, ['filter' => 'adminAuth']);
    
    // QR Scanner Global Test
    $routes->get('test-qr-global', function() {
        return view('admin/test_qr_global');
    }, ['filter' => 'adminAuth']);
    
    // QR Scanner Order Flow Test (direct HTML file)
    $routes->get('test-qr-order-flow', function() {
        return redirect()->to('/admin-qr-scanner-test.html');
    }, ['filter' => 'adminAuth']);
    
    // Order Update Test (for debugging notifications)
    $routes->get('test-order-update', function() {
        return redirect()->to('/test-order-update.html');
    }, ['filter' => 'adminAuth']);
    
    // GSU Vehicle Pass Notification Test (for debugging GSU notifications)
    $routes->get('test-gsu-notifications', function() {
        return redirect()->to('/test-gsu-notifications.html');
    }, ['filter' => 'gsuAdminAuth']);
    
    // TEST ROUTE FOR DEBUGGING ADMIN AUTH (Remove after debugging)
    $routes->get('vehicle-passes/test-auth', function() {
        $session = session();
        return response()->setJSON([
            'admin_logged_in' => $session->get('admin_logged_in'),
            'admin_id' => $session->get('admin_id'),
            'session_data' => $session->get(),
            'timestamp' => date('Y-m-d H:i:s')
        ]);
    });
    
    // SIMPLE TEST ROUTE FOR DOCUMENT SERVING (Remove after debugging)
    $routes->get('vehicle-passes/test-serve-image', function() {
        $filePath = WRITEPATH . 'uploads/vehicle_pass_documents/cr_document_7_1756967737.png';
        
        if (!file_exists($filePath)) {
            return response()->setJSON([
                'success' => false,
                'error' => 'File not found',
                'path' => $filePath,
                'writepath' => WRITEPATH,
                'exists' => file_exists($filePath)
            ]);
        }
        
        $response = service('response');
        $response->setHeader('Content-Type', 'image/png');
        $response->setHeader('Content-Length', filesize($filePath));
        $response->setBody(file_get_contents($filePath));
        return $response;
    });
    
    // SIMPLE ROUTE TEST (Remove after debugging)
    $routes->get('vehicle-passes/route-test', function() {
        log_message('debug', '[ROUTE-TEST] Simple route test accessed');
        return response()->setJSON([
            'success' => true,
            'message' => 'Route test successful',
            'timestamp' => date('Y-m-d H:i:s'),
            'uri' => service('request')->getUri()
        ]);
    });
    
    // Vehicle Pass Management (Read-only for Admins)
    $routes->get('vehicle-passes', 'VehiclePassController::index', ['filter' => 'adminAuth']);
    $routes->get('vehicle-passes/data', 'VehiclePassController::getData', ['filter' => 'adminAuth']); // AJAX data endpoint
    $routes->get('vehicle-passes/pending-count', 'VehiclePassController::getPendingCount', ['filter' => 'adminAuth']); // Sidebar badge count
    $routes->get('vehicle-passes/details/(:num)', 'VehiclePassController::getApplicationDetails/$1', ['filter' => 'adminAuth']); // Modal details endpoint
    $routes->get('vehicle_pass', 'VehiclePassController::index', ['filter' => 'adminAuth']); // Alternative route with underscore
    $routes->get('vehicle-passes/view/(:num)', 'VehiclePassController::view/$1', ['filter' => 'adminAuth']);
    $routes->get('vehicle_pass/view/(:num)', 'VehiclePassController::view/$1', ['filter' => 'adminAuth']); // Alternative route with underscore
    $routes->get('vehicle-passes/modal/(:num)', 'VehiclePassController::viewModal/$1', ['filter' => 'adminAuth']); // Modal view endpoint
    // TEMPORARY: Document viewing without auth filter for debugging (Remove after debugging)
    $routes->get('vehicle-passes/view-document-debug/(:num)/(:segment)', 'VehiclePassController::viewDocument/$1/$2');
    
    $routes->get('vehicle-passes/view-document/(:num)/(:segment)', 'VehiclePassController::viewDocument/$1/$2', ['filter' => 'adminAuth']); // Document viewing
    $routes->post('vehicle-passes/assign-sticker', 'VehiclePassController::assignSticker', ['filter' => 'adminAuth']);
    $routes->post('vehicle-passes/update-sticker', 'VehiclePassController::updateStickerNumber', ['filter' => 'adminAuth']); // Edit sticker number
    $routes->post('vehicle-passes/request-edit-consent/(:num)', 'VehiclePassController::requestEditConsent/$1', ['filter' => 'adminAuth']); // Request consent to edit
    $routes->post('vehicle-passes/cancel-consent-request/(:num)', 'VehiclePassController::cancelConsentRequest/$1', ['filter' => 'adminAuth']); // Cancel consent request
    // REMOVED DUPLICATE - Already defined above with proper Admin namespace
    
    // Admin Consent Request Routes (for Vehicle Pass sticker editing)
    $routes->post('admin/vehicle-pass/request-edit-consent/(:num)', 'Admin\VehiclePassController::requestEditConsent/$1', ['filter' => 'adminAuth']);
    $routes->post('admin/vehicle-pass/cancel-consent-request/(:num)', 'Admin\VehiclePassController::cancelConsentRequest/$1', ['filter' => 'adminAuth']);
    $routes->post('vehicle_pass/lookupApplication', 'Admin\VehiclePassController::lookupApplication', ['filter' => 'adminAuth']);
    
    // Vehicle Pass Status Update Routes (with Notifications)
    $routes->post('vehicle-passes/update-status', 'VehiclePassController::updateStatus', ['filter' => 'adminAuth']);
    $routes->post('vehicle-passes/bulk-update-status', 'VehiclePassController::bulkUpdateStatus', ['filter' => 'adminAuth']);
    
    // Vehicle Pass Lookup Route (for QR Scanner and Manual Entry)
    $routes->post('vehicle_pass/lookup', 'Admin\VehiclePassController::lookupApplication', ['filter' => 'adminAuth']);
});

// ========================
// ADMIN QR MANAGEMENT ROUTES (COMMENTED OUT TO PREVENT CONFLICTS)
// ========================
/*
$routes->group('admin/qr', ['namespace' => 'App\Controllers'], function ($routes) {
    // QR Dashboard
    $routes->get('dashboard', 'AdminQRController::dashboard');
    
    // QR Scanner Interface
    $routes->get('scanner', 'AdminQRController::scanner');
    
    // QR Scanning Actions
    $routes->post('upload-scan', 'AdminQRController::uploadScan');
    $routes->post('scan-file', 'AdminQRController::scanFile');
    $routes->post('batch-scan', 'AdminQRController::batchScan');
    
    // QR Verification
    $routes->post('verify-order', 'AdminQRController::verifyOrder');
    
    // Enhanced QR Generation
    $routes->post('generate-enhanced', 'AdminQRController::generateEnhanced');
});
*/

// ========================
// CASHIER ROUTES (Cashier Prefix)
// ========================
$routes->group('cashier', ['namespace' => 'App\Controllers\Cashier'], function ($routes) {
    // Cashier Authentication
    $routes->get('/', 'Auth::login'); // /cashier -> cashier login
    $routes->get('login', 'Auth::login'); // /cashier/login
    $routes->post('login', 'Auth::attemptLogin');
    $routes->post('ajax-login', 'Auth::ajaxLogin'); // AJAX login endpoint (no filter)
    $routes->get('logout', 'Auth::logout');
    
    // Cashier Dashboard (protected) - Updated for requirements compliance
    $routes->get('dashboard', 'Dashboard::index', ['filter' => 'cashierAuth']); // /cashier/dashboard
    
    // Payment Monitoring (Read-only - Requirements compliant)
    $routes->get('payment-status', 'Dashboard::paymentStatus', ['filter' => 'cashierAuth']);
    $routes->get('purchase-history', 'Dashboard::purchaseHistory', ['filter' => 'cashierAuth']);
    
    // Official Receipt Generation
    $routes->get('receipt/(:num)', 'Dashboard::printReceipt/$1', ['filter' => 'cashierAuth']);
    $routes->get('receipt/pdf/(:num)', 'Dashboard::downloadReceiptPDF/$1', ['filter' => 'cashierAuth']);
    $routes->get('receipt/print-pdf/(:num)', 'Dashboard::printReceiptPDF/$1', ['filter' => 'cashierAuth']);
    
    // Export functionality
    $routes->get('export/transactions', 'Dashboard::exportTransactions', ['filter' => 'cashierAuth']);
    $routes->get('export/products', 'Dashboard::exportProducts', ['filter' => 'cashierAuth']);
    $routes->get('export/orders', 'Dashboard::exportProducts', ['filter' => 'cashierAuth']); // Alias for export/products
    $routes->get('export/vehicle-passes', 'Dashboard::exportVehiclePasses', ['filter' => 'cashierAuth']);
    
    // API Endpoints for real-time monitoring
    $routes->get('api/stats', 'Dashboard::apiStats', ['filter' => 'cashierAuth']);
    $routes->get('api/transactions', 'Dashboard::apiTransactions', ['filter' => 'cashierAuth']);
    
    // Pending Payments & OR Number Entry
    $routes->get('pending-payments', 'Dashboard::pendingPayments', ['filter' => 'cashierAuth']);
    $routes->post('order/(:num)/add-or', 'Dashboard::addOrNumberToOrder/$1', ['filter' => 'cashierAuth']);
    $routes->post('vehicle-pass/(:num)/add-or', 'Dashboard::addOrNumberToVehiclePass/$1', ['filter' => 'cashierAuth']);
    $routes->post('submit-order-or', 'Dashboard::submitOrderORNumber', ['filter' => 'cashierAuth']);
    $routes->post('submit-vehicle-pass-or', 'Dashboard::submitVehiclePassORNumber', ['filter' => 'cashierAuth']);
    $routes->post('complete-order-adjusted', 'Dashboard::completeOrderWithAdjustments', ['filter' => 'cashierAuth']);
    
    // REMOVED FUNCTIONS (Not allowed per requirements):
    // - QR Scanner functionality (admin-only)
    // - Order status updates (admin-only)
    // - Inventory management (admin-only)
});

// ========================
// STUDENT NOTIFICATION API ROUTES
// ========================
$routes->group('student/api/notifications', ['namespace' => 'App\Controllers\Student'], function ($routes) {
    // Real-time notification checking endpoint
    $routes->get('check', 'NotificationApiController::check', ['filter' => 'studentAuth']);
    
    // Mark notifications as read
    $routes->post('mark-read/(:num)', 'NotificationApiController::markAsRead/$1', ['filter' => 'studentAuth']);
    $routes->post('mark-all-read', 'NotificationApiController::markAllAsRead', ['filter' => 'studentAuth']);
    
    // Get notification preferences
    $routes->get('preferences', 'NotificationApiController::getPreferences', ['filter' => 'studentAuth']);
    
    // Test endpoint for creating sample notifications (remove in production)
    $routes->post('create-test', 'NotificationApiController::createTestNotifications', ['filter' => 'studentAuth']);
});

// ========================
// STUDENT VEHICLE PASS ROUTES
// ========================
$routes->group('student', ['namespace' => 'App\Controllers\Student'], function ($routes) {
    // Student Profile Setup Routes
    $routes->get('profile/setup-status', 'ProfileController::checkSetupStatus', ['filter' => 'studentAuth']);
    $routes->post('profile/setup-password', 'ProfileController::setupPassword', ['filter' => 'studentAuth']);
    $routes->post('profile/setup-student-id', 'ProfileController::setupStudentId', ['filter' => 'studentAuth']);
    $routes->post('profile/process-student-id-ocr', 'ProfileController::processStudentIDOCR', ['filter' => 'studentAuth']);
    
    // Vehicle Pass routes
    $routes->get('vehicle-pass', 'VehiclePassController::index', ['filter' => 'studentAuth']);
    $routes->get('vehicle-pass/create', 'VehiclePassController::create', ['filter' => 'studentAuth']);
    $routes->post('vehicle-pass/store', 'VehiclePassController::store', ['filter' => 'studentAuth']);
    $routes->get('vehicle-pass/view/(:num)', 'VehiclePassController::view/$1', ['filter' => 'studentAuth']);
    $routes->get('vehicle-pass/qr/(:num)', 'VehiclePassController::qrPage/$1', ['filter' => 'studentAuth']);
    $routes->get('vehicle-pass/view-qr/(:num)', 'VehiclePassController::viewQR/$1', ['filter' => 'studentAuth']);
    $routes->get('vehicle-pass/download-qr/(:num)', 'VehiclePassController::downloadQR/$1', ['filter' => 'studentAuth']);
    $routes->post('vehicle-pass/upload-proof/(:num)', 'VehiclePassController::uploadStickerProof/$1', ['filter' => 'studentAuth']);
    $routes->get('vehicle-pass/view-sticker-proof/(:num)', 'VehiclePassController::viewStickerProof/$1', ['filter' => 'studentAuth']);
    
    // Document Reupload Routes (for GSU-requested resubmissions)
    $routes->get('vehicle-pass/reupload/(:num)', 'VehiclePassController::showReuploadForm/$1', ['filter' => 'studentAuth']);
    $routes->post('vehicle-pass/process-reupload/(:num)', 'VehiclePassController::processReupload/$1', ['filter' => 'studentAuth']);
    
    // OCR Processing Routes (NEW)
    $routes->post('vehicle-pass/process-id-ocr', 'VehiclePassController::processIDOCR', ['filter' => 'studentAuth']);
    $routes->post('vehicle-pass/process-or-ocr', 'VehiclePassController::processORWithOCR', ['filter' => 'studentAuth']);
    $routes->post('vehicle-pass/process-cr-ocr', 'VehiclePassController::processCRWithOCR', ['filter' => 'studentAuth']);
    $routes->post('vehicle-pass/process-plate-ocr', 'VehiclePassController::processPlateWithOCR', ['filter' => 'studentAuth']);
    $routes->post('vehicle-pass/validate-documents', 'VehiclePassController::validateDocuments', ['filter' => 'studentAuth']);
    
    // Edit Consent Routes (Student approval/denial of sticker edit requests)
    $routes->post('vehicle-pass/approve-consent/(:num)', 'VehiclePassController::approveEditConsent/$1', ['filter' => 'studentAuth']);
    $routes->post('vehicle-pass/deny-consent/(:num)', 'VehiclePassController::denyEditConsent/$1', ['filter' => 'studentAuth']);
    
    // Sticker Transfer Routes (REMOVED - Feature disabled)
    
    // Checkout routes
    $routes->get('checkout', 'CheckoutController::index', ['filter' => 'studentAuth']);
    $routes->post('checkout/process', 'CheckoutController::processOrder', ['filter' => 'studentAuth']);
    $routes->post('checkout/buy-now', 'CheckoutController::buyNow', ['filter' => 'studentAuth']);
    
    // Return Request Routes - REMOVED (Feature disabled)
    
    // Messages Routes (Student-Admin Chat)
    $routes->get('messages', 'MessagesController::index', ['filter' => 'studentAuth']);
    $routes->post('messages/send', 'MessagesController::sendMessage', ['filter' => 'studentAuth|nocsrf']); // CSRF bypass - messages are already authenticated
    $routes->get('messages/new/(:num)', 'MessagesController::getNewMessages/$1', ['filter' => 'studentAuth']);
    $routes->post('messages/typing', 'MessagesController::setTypingStatus', ['filter' => 'studentAuth']);
    $routes->get('messages/unread-count', 'MessagesController::getUnreadCount', ['filter' => 'studentAuth']);
    $routes->get('messages/admin-status', 'MessagesController::getAdminStatus', ['filter' => 'studentAuth']);
});

// Vehicle Pass Lookup API - REMOVED: These were conflicting with admin routes and had no auth
// Moved functionality to proper admin routes with adminAuth filter

// Comprehensive Notification System Test Routes (DEVELOPMENT ONLY - Remove in Production)
$routes->group('test/notifications', function($routes) {
    $routes->get('all', 'TestNotifications::testAllFlows');
    $routes->get('specific/(:any)', 'TestNotifications::testSpecific/$1');
    $routes->get('stats', 'TestNotifications::getStats');
    $routes->get('cleanup', 'TestNotifications::cleanup');
    $routes->get('system-wide', 'TestNotifications::systemWide');
});

// Notification Test Page (remove in production)
$routes->get('student/test-notifications', function() {
    if (!session()->get('student_logged_in')) {
        return redirect()->to('/login');
    }
    
    $data = [
        'title' => 'Notification System Test'
    ];
    
    return view('student/test_notifications', $data);
});

// ========================
// ADDRESS VERIFICATION API ROUTES (OpenAI)
// ========================
$routes->group('api/address', ['namespace' => 'App\Controllers\Api'], function ($routes) {
    // Verify single address
    $routes->post('verify', 'AddressVerificationController::verify');
    
    // Verify multiple addresses in batch
    $routes->post('verify-batch', 'AddressVerificationController::verifyBatch');
    
    // Check service status
    $routes->get('status', 'AddressVerificationController::status');
});

// ========================
// DEBUG ROUTES - Configuration Verification
// ========================
$routes->get('debug-filters-config', function() {
    $filters = config('Filters');
    return response()->setJSON([
        'csrf_exceptions' => $filters->globals['before']['csrf']['except'] ?? [],
        'messages_exception_exists' => in_array('student/messages/send', $filters->globals['before']['csrf']['except'] ?? []),
        'cache_cleared' => !file_exists(WRITEPATH . 'cache/config_Filters.php'),
        'writable_cache_files' => array_diff(scandir(WRITEPATH . 'cache/'), ['.', '..']),
        'timestamp' => date('Y-m-d H:i:s')
    ]);
});

$routes->get('debug-security-config', function() {
    $security = config('Security');
    return response()->setJSON([
        'csrfProtection' => $security->csrfProtection,
        'regenerate' => $security->regenerate,
        'tokenName' => $security->tokenName,
        'cookieName' => $security->cookieName,
        'expires' => $security->expires,
        'config_file_exists' => file_exists(APPPATH . 'Config/Security.php'),
        'cached_config_file' => file_exists(WRITEPATH . 'cache/config_Security.php'),
        'timestamp' => date('Y-m-d H:i:s')
    ]);
});

// ========================
// END OF ROUTES CONFIGURATION
// ========================
