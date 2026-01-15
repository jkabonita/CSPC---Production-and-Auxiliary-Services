<?php

namespace App\Models;

use CodeIgniter\Model;

class UniversalNotificationPreferencesModel extends Model
{
    protected $table = 'universal_notification_preferences';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'user_id', 'user_type', 'stock_alerts', 'order_updates', 
        'promotional', 'inventory_alerts', 'user_activity', 
        'vehicle_pass', 'approval_required', 'email_notifications'
    ];
    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    /**
     * Get user preferences with defaults
     */
    public function getUserPreferences($userId, $userType)
    {
        $preferences = $this->where('user_id', $userId)
                           ->where('user_type', $userType)
                           ->first();
        
        if (!$preferences) {
            // Create default preferences
            $defaults = $this->getDefaultPreferences($userType);
            $defaults['user_id'] = $userId;
            $defaults['user_type'] = $userType;
            
            $this->insert($defaults);
            return $defaults;
        }
        
        return $preferences;
    }

    /**
     * Update user preferences
     */
    public function updatePreferences($userId, $userType, $preferences)
    {
        $existing = $this->where('user_id', $userId)
                        ->where('user_type', $userType)
                        ->first();
        
        if ($existing) {
            return $this->update($existing['id'], $preferences);
        } else {
            $preferences['user_id'] = $userId;
            $preferences['user_type'] = $userType;
            return $this->insert($preferences);
        }
    }

    /**
     * Get default preferences based on user type
     */
    public function getDefaultPreferences($userType)
    {
        $defaults = [
            'stock_alerts' => 1,
            'order_updates' => 1,
            'promotional' => 1,
            'inventory_alerts' => 1,
            'user_activity' => 1,
            'vehicle_pass' => 1,
            'approval_required' => 1,
            'email_notifications' => 1
        ];

        switch ($userType) {
            case 'student':
                $defaults['inventory_alerts'] = 0; // Students don't need inventory alerts
                $defaults['approval_required'] = 0; // Students don't need approval notifications
                break;
                
            case 'admin':
                $defaults['promotional'] = 0; // Admins don't need promotional notifications
                break;
                
            case 'cashier':
                $defaults['promotional'] = 0; // Cashiers don't need promotional notifications
                $defaults['stock_alerts'] = 1; // Cashiers need stock alerts for orders
                $defaults['vehicle_pass'] = 0; // Cashiers don't handle vehicle passes
                break;
                
            case 'gsu':
                $defaults['stock_alerts'] = 0; // GSU doesn't need stock alerts
                $defaults['promotional'] = 0; // GSU doesn't need promotional notifications
                $defaults['inventory_alerts'] = 0; // GSU doesn't handle inventory
                $defaults['order_updates'] = 0; // GSU doesn't handle orders
                $defaults['vehicle_pass'] = 1; // GSU handles vehicle passes
                $defaults['approval_required'] = 1; // GSU handles approvals
                break;
        }

        return $defaults;
    }

    /**
     * Check if user can receive specific notification type
     */
    public function canReceiveNotification($userId, $userType, $notificationType)
    {
        $preferences = $this->getUserPreferences($userId, $userType);
        
        if (!$preferences) {
            return true; // Default to allowing notifications
        }
        
        // Map notification types to preference fields
        $typeMapping = [
            'stock_alert' => 'stock_alerts',
            'wishlist' => 'stock_alerts',
            'order_update' => 'order_updates',
            'new_order' => 'order_updates',
            'payment_received' => 'order_updates',
            'promotional' => 'promotional',
            'system' => 'email_notifications', // System notifications respect email preference
            'inventory_alert' => 'inventory_alerts',
            'low_stock' => 'inventory_alerts',
            'user_activity' => 'user_activity',
            'vehicle_pass' => 'vehicle_pass',
            'approval_required' => 'approval_required'
        ];
        
        $preferenceField = $typeMapping[$notificationType] ?? 'email_notifications';
        
        return isset($preferences[$preferenceField]) ? (bool)$preferences[$preferenceField] : true;
    }

    /**
     * Get notification types available for user type
     */
    public function getAvailableNotificationTypes($userType)
    {
        $allTypes = [
            'stock_alerts' => 'Stock Alerts',
            'order_updates' => 'Order Updates',
            'promotional' => 'Promotional',
            'inventory_alerts' => 'Inventory Alerts',
            'user_activity' => 'User Activity',
            'vehicle_pass' => 'Vehicle Pass',
            'approval_required' => 'Approval Required',
            'email_notifications' => 'Email Notifications'
        ];

        switch ($userType) {
            case 'student':
                unset($allTypes['inventory_alerts']);
                unset($allTypes['approval_required']);
                break;
                
            case 'admin':
                // Admins get all notification types
                break;
                
            case 'cashier':
                unset($allTypes['promotional']);
                unset($allTypes['vehicle_pass']);
                break;
                
            case 'gsu':
                unset($allTypes['stock_alerts']);
                unset($allTypes['promotional']);
                unset($allTypes['inventory_alerts']);
                unset($allTypes['order_updates']);
                break;
        }

        return $allTypes;
    }

    /**
     * Bulk create default preferences for new users
     */
    public function createDefaultPreferencesForUser($userId, $userType)
    {
        $existing = $this->where('user_id', $userId)
                        ->where('user_type', $userType)
                        ->first();
        
        if (!$existing) {
            $defaults = $this->getDefaultPreferences($userType);
            $defaults['user_id'] = $userId;
            $defaults['user_type'] = $userType;
            
            return $this->insert($defaults);
        }
        
        return false; // Already exists
    }

    /**
     * Get preferences statistics for admin dashboard
     */
    public function getPreferencesStats()
    {
        $db = \Config\Database::connect();
        
        $stats = $db->query("
            SELECT 
                user_type,
                COUNT(*) as total_users,
                SUM(stock_alerts) as stock_alerts_enabled,
                SUM(order_updates) as order_updates_enabled,
                SUM(promotional) as promotional_enabled,
                SUM(inventory_alerts) as inventory_alerts_enabled,
                SUM(user_activity) as user_activity_enabled,
                SUM(vehicle_pass) as vehicle_pass_enabled,
                SUM(approval_required) as approval_required_enabled,
                SUM(email_notifications) as email_notifications_enabled
            FROM {$this->table}
            GROUP BY user_type
        ")->getResultArray();
        
        return $stats;
    }
}