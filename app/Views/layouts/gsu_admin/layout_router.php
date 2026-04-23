<?php 
// Real-time access level checking - always get fresh data from database
// FIXED: Do NOT call setUserSession() here to avoid clearing legacy session keys
// which causes redirect loops for partial access users
$sessionManager = new \App\Services\SessionManager();
$gsuAdminData = $sessionManager->getUserSession('gsu_admin');

if ($gsuAdminData && isset($gsuAdminData['id'])) {
    // Get fresh access level from database
    $adminModel = new \App\Models\AdminModel();
    $freshAdmin = $adminModel->find($gsuAdminData['id']);
    $gsu_access_level = $freshAdmin['access_level'] ?? 'partial';
    
    // REMOVED: Do NOT update session here - this was causing redirect loops
    // by clearing and resetting legacy session keys during page render
    // The access level is already in the controller's data
    
    // Only update the simple session key for immediate use (does not trigger legacy key reset)
    session()->set('gsu_access_level', $gsu_access_level);
} else {
    $gsu_access_level = 'partial'; // Default fallback
}

if ($gsu_access_level === 'partial'): 
    // Use partial access layout
    echo $this->include('layouts/gsu_admin/partial_access_layout');
else:
    // Use full access layout  
    echo $this->include('layouts/gsu_admin/main_layout');
endif;
?>