<?php
// Emergency notification fix for GSU Vehicle Pass Controller
// This code should be added to the GSUAdmin\VehiclePassController.php file

/**
 * Emergency notification creation - Direct database insertion
 * Used when ComprehensiveNotificationService fails
 */
private function createEmergencyNotification($applicationId, $studentId, $status, $remarks, $application)
{
    try {
        log_message('info', "[GSU-EMERGENCY] Creating emergency notification for app {$applicationId}, student {$studentId}, status {$status}");
        
        $db = \Config\Database::connect();
        $applicationNumber = $application['application_number'] ?? '#' . $application['id'];
        $vehicleInfo = trim(($application['vehicle_make'] ?? '') . ' ' . ($application['vehicle_model'] ?? ''));
        $plateNumber = $application['plate_number'] ?? 'N/A';
        
        // Get status-specific notification content
        switch ($status) {
            case 'approved':
                $title = '🎉 Vehicle Pass Approved';
                $message = "Congratulations! Your vehicle pass application {$applicationNumber} has been approved!";
                if ($vehicleInfo && $plateNumber !== 'N/A') {
                    $message .= " You can now bring your {$vehicleInfo} ({$plateNumber}) to campus.";
                }
                $actionText = 'View Vehicle Pass';
                $priority = 'high';
                break;
                
            case 'rejected':
                $title = '⚠️ Vehicle Pass Needs Attention';
                $reason = $remarks ?: 'Requirements not met';
                $message = "Your vehicle pass application {$applicationNumber} requires attention. Reason: {$reason}. Please review and resubmit if needed.";
                $actionText = 'View Details';
                $priority = 'high';
                break;
                
            case 'under_review':
                $title = '👀 Vehicle Pass Under Review';
                $message = "Your vehicle pass application {$applicationNumber} is now under review by the GSU office. We'll notify you once it's processed.";
                $actionText = 'Check Status';
                $priority = 'normal';
                break;
                
            default:
                $title = '🚗 Vehicle Pass Update';
                $message = "Your vehicle pass application {$applicationNumber} status has been updated to: " . ucfirst(str_replace('_', ' ', $status));
                $actionText = 'View Details';
                $priority = 'normal';
                break;
        }
        
        $insertData = [
            'user_id' => $studentId,
            'type' => 'vehicle_pass_update',
            'title' => $title,
            'message' => $message,
            'data' => json_encode([
                'application_id' => $applicationId,
                'application_number' => $applicationNumber,
                'status' => $status,
                'vehicle_info' => $vehicleInfo,
                'plate_number' => $plateNumber,
                'priority' => $priority,
                'remarks' => $remarks,
                'emergency_created' => true,
                'notification_source' => 'gsu_to_student',
                'status_changed_at' => date('Y-m-d H:i:s')
            ]),
            'action_url' => '/student/vehicle-pass/view/' . $applicationId,
            'action_text' => $actionText,
            'is_read' => 0,
            'created_at' => date('Y-m-d H:i:s')
        ];
        
        $result = $db->table('notifications')->insert($insertData);
        
        if ($result) {
            log_message('info', "[GSU-EMERGENCY] ✅ Emergency notification created successfully (ID: {$result})");
            return true;
        } else {
            log_message('error', "[GSU-EMERGENCY] ❌ Emergency notification insertion failed");
            return false;
        }
        
    } catch (\Exception $e) {
        log_message('error', '[GSU-EMERGENCY] Exception: ' . $e->getMessage());
        return false;
    }

}

?>