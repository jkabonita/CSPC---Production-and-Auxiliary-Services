<?php

namespace App\Models;

use CodeIgniter\Model;

class NotificationPreferencesModel extends Model
{
    protected $table = 'notification_preferences';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'user_id',
        'stock_alerts',
        'order_updates',
        'system_notifications',
        'promotions',
        'wishlist_notifications',
        'email_notifications',
        'push_notifications',
        'created_at',
        'updated_at'
    ];
    
    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';
    
    protected $validationRules = [
        'user_id' => 'required|integer|is_unique[notification_preferences.user_id]',
        'stock_alerts' => 'permit_empty|in_list[0,1]',
        'order_updates' => 'permit_empty|in_list[0,1]',
        'system_notifications' => 'permit_empty|in_list[0,1]',
        'promotions' => 'permit_empty|in_list[0,1]',
        'wishlist_notifications' => 'permit_empty|in_list[0,1]',
        'email_notifications' => 'permit_empty|in_list[0,1]',
        'push_notifications' => 'permit_empty|in_list[0,1]'
    ];
    
    protected $validationMessages = [
        'user_id' => [
            'required' => 'User ID is required',
            'integer' => 'User ID must be a valid integer',
            'is_unique' => 'Notification preferences already exist for this user'
        ]
    ];

    /**
     * Get user's notification preferences
     */
    public function getUserPreferences($userId)
    {
        $preferences = $this->where('user_id', $userId)->first();
        
        // If no preferences exist, create default ones
        if (!$preferences) {
            $preferences = $this->createDefaultPreferences($userId);
        }
        
        return $preferences;
    }

    /**
     * Create default notification preferences for a user
     */
    public function createDefaultPreferences($userId)
    {
        $defaultPreferences = [
            'user_id' => $userId,
            'stock_alerts' => 1,
            'order_updates' => 1,
            'system_notifications' => 1,
            'promotions' => 1,
            'wishlist_notifications' => 1,
            'email_notifications' => 0,
            'push_notifications' => 1
        ];
        
        $result = $this->insert($defaultPreferences);
        
        if ($result) {
            return $this->find($result);
        }
        
        return null;
    }

    /**
     * Update user's notification preferences
     */
    public function updatePreferences($userId, $preferences)
    {
        $existingPreferences = $this->where('user_id', $userId)->first();
        
        if ($existingPreferences) {
            // Update existing preferences
            $result = $this->update($existingPreferences['id'], $preferences);
            
            if ($result) {
                return [
                    'success' => true,
                    'message' => 'Notification preferences updated successfully'
                ];
            }
        } else {
            // Create new preferences
            $preferences['user_id'] = $userId;
            $result = $this->insert($preferences);
            
            if ($result) {
                return [
                    'success' => true,
                    'message' => 'Notification preferences created successfully'
                ];
            }
        }
        
        return [
            'success' => false,
            'message' => 'Failed to update notification preferences'
        ];
    }

    /**
     * Check if user wants specific type of notifications
     */
    public function userWantsNotification($userId, $notificationType)
    {
        $preferences = $this->getUserPreferences($userId);
        
        if (!$preferences) {
            return true; // Default to enabled if no preferences
        }
        
        $typeMap = [
            'stock_alert' => 'stock_alerts',
            'order_update' => 'order_updates',
            'system' => 'system_notifications',
            'promotion' => 'promotions',
            'wishlist' => 'wishlist_notifications'
        ];
        
        $preferenceKey = $typeMap[$notificationType] ?? null;
        
        if ($preferenceKey && isset($preferences[$preferenceKey])) {
            return (bool) $preferences[$preferenceKey];
        }
        
        return true; // Default to enabled for unknown types
    }

    /**
     * Get users who want specific type of notifications
     */
    public function getUsersWantingNotification($notificationType, $userIds = null)
    {
        $typeMap = [
            'stock_alert' => 'stock_alerts',
            'order_update' => 'order_updates',
            'system' => 'system_notifications',
            'promotion' => 'promotions',
            'wishlist' => 'wishlist_notifications'
        ];
        
        $preferenceKey = $typeMap[$notificationType] ?? null;
        
        if (!$preferenceKey) {
            return []; // Unknown notification type
        }
        
        $builder = $this->where($preferenceKey, 1);
        
        if ($userIds && is_array($userIds)) {
            $builder->whereIn('user_id', $userIds);
        }
        
        $result = $builder->get()->getResultArray();
        
        // Extract user IDs
        return array_column($result, 'user_id');
    }

    /**
     * Toggle specific notification type for user
     */
    public function toggleNotificationType($userId, $notificationType)
    {
        $typeMap = [
            'stock_alert' => 'stock_alerts',
            'order_update' => 'order_updates',
            'system' => 'system_notifications',
            'promotion' => 'promotions',
            'wishlist' => 'wishlist_notifications',
            'email' => 'email_notifications',
            'push' => 'push_notifications'
        ];
        
        $preferenceKey = $typeMap[$notificationType] ?? null;
        
        if (!$preferenceKey) {
            return [
                'success' => false,
                'message' => 'Invalid notification type'
            ];
        }
        
        $preferences = $this->getUserPreferences($userId);
        
        if (!$preferences) {
            return [
                'success' => false,
                'message' => 'User preferences not found'
            ];
        }
        
        $currentValue = $preferences[$preferenceKey];
        $newValue = $currentValue ? 0 : 1;
        
        $result = $this->update($preferences['id'], [
            $preferenceKey => $newValue
        ]);
        
        if ($result) {
            return [
                'success' => true,
                'message' => $newValue ? 'Notifications enabled' : 'Notifications disabled',
                'enabled' => (bool) $newValue
            ];
        }
        
        return [
            'success' => false,
            'message' => 'Failed to update notification preference'
        ];
    }

    /**
     * Get notification preferences summary
     */
    public function getPreferencesSummary($userId)
    {
        $preferences = $this->getUserPreferences($userId);
        
        if (!$preferences) {
            return null;
        }
        
        $summary = [
            'total_enabled' => 0,
            'total_disabled' => 0,
            'enabled_types' => [],
            'disabled_types' => []
        ];
        
        $typeLabels = [
            'stock_alerts' => 'Stock Alerts',
            'order_updates' => 'Order Updates',
            'system_notifications' => 'System Notifications',
            'promotions' => 'Promotions',
            'wishlist_notifications' => 'Wishlist Notifications',
            'email_notifications' => 'Email Notifications',
            'push_notifications' => 'Push Notifications'
        ];
        
        foreach ($typeLabels as $key => $label) {
            if ($preferences[$key]) {
                $summary['total_enabled']++;
                $summary['enabled_types'][] = $label;
            } else {
                $summary['total_disabled']++;
                $summary['disabled_types'][] = $label;
            }
        }
        
        return $summary;
    }

    /**
     * Reset preferences to default
     */
    public function resetToDefault($userId)
    {
        $preferences = $this->where('user_id', $userId)->first();
        
        if (!$preferences) {
            return $this->createDefaultPreferences($userId);
        }
        
        $defaultValues = [
            'stock_alerts' => 1,
            'order_updates' => 1,
            'system_notifications' => 1,
            'promotions' => 1,
            'wishlist_notifications' => 1,
            'email_notifications' => 0,
            'push_notifications' => 1
        ];
        
        $result = $this->update($preferences['id'], $defaultValues);
        
        if ($result) {
            return [
                'success' => true,
                'message' => 'Notification preferences reset to default'
            ];
        }
        
        return [
            'success' => false,
            'message' => 'Failed to reset notification preferences'
        ];
    }

    /**
     * Bulk update preferences for multiple users
     */
    public function bulkUpdatePreferences($userIds, $preferences)
    {
        $updateData = [];
        
        foreach ($userIds as $userId) {
            $userPreferences = $this->where('user_id', $userId)->first();
            
            if ($userPreferences) {
                $updateData[] = array_merge(
                    ['id' => $userPreferences['id']],
                    $preferences
                );
            }
        }
        
        if (empty($updateData)) {
            return [
                'success' => false,
                'message' => 'No users found to update'
            ];
        }
        
        $result = $this->updateBatch($updateData, 'id');
        
        if ($result) {
            return [
                'success' => true,
                'message' => 'Bulk preferences updated successfully',
                'updated_count' => count($updateData)
            ];
        }
        
        return [
            'success' => false,
            'message' => 'Failed to update bulk preferences'
        ];
    }

    /**
     * Get statistics about notification preferences
     */
    public function getPreferencesStats()
    {
        $builder = $this->db->table($this->table);
        $builder->select('
            COUNT(*) as total_users,
            SUM(stock_alerts) as stock_alerts_enabled,
            SUM(order_updates) as order_updates_enabled,
            SUM(system_notifications) as system_notifications_enabled,
            SUM(promotions) as promotions_enabled,
            SUM(wishlist_notifications) as wishlist_notifications_enabled,
            SUM(email_notifications) as email_notifications_enabled,
            SUM(push_notifications) as push_notifications_enabled
        ');
        
        return $builder->get()->getRowArray();
    }
}