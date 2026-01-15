<?php

namespace App\Services;

use App\Models\StudentActivityModel;

class ActivityLogger
{
    protected $activityModel;
    
    public function __construct()
    {
        $this->activityModel = new StudentActivityModel();
    }
    
    /**
     * Log login activity
     */
    public function logLogin($studentId, $loginMethod = 'google')
    {
        return $this->activityModel->logActivity(
            $studentId,
            'login',
            "Signed in using {$loginMethod}",
            ['method' => $loginMethod]
        );
    }
    
    /**
     * Log logout activity
     */
    public function logLogout($studentId)
    {
        return $this->activityModel->logActivity(
            $studentId,
            'logout',
            'Signed out of account'
        );
    }
    
    /**
     * Log search activity
     */
    public function logSearch($studentId, $searchTerm, $resultsCount = 0)
    {
        return $this->activityModel->logActivity(
            $studentId,
            'search',
            "Searched for '{$searchTerm}'",
            [
                'search_term' => $searchTerm,
                'results_count' => $resultsCount
            ]
        );
    }
    
    /**
     * Log add to cart activity
     */
    public function logAddToCart($studentId, $productId, $productName, $quantity = 1, $price = 0)
    {
        return $this->activityModel->logActivity(
            $studentId,
            'add_to_cart',
            "Added {$productName} to cart",
            [
                'product_id' => $productId,
                'product_name' => $productName,
                'quantity' => $quantity,
                'price' => $price
            ]
        );
    }
    
    /**
     * Log remove from cart activity
     */
    public function logRemoveFromCart($studentId, $productId, $productName, $quantity = 1)
    {
        return $this->activityModel->logActivity(
            $studentId,
            'remove_from_cart',
            "Removed {$productName} from cart",
            [
                'product_id' => $productId,
                'product_name' => $productName,
                'quantity' => $quantity
            ]
        );
    }
    
    /**
     * Log update cart activity
     */
    public function logUpdateCart($studentId, $productId, $productName, $oldQuantity, $newQuantity)
    {
        $action = $newQuantity > $oldQuantity ? 'increased' : 'decreased';
        return $this->activityModel->logActivity(
            $studentId,
            'update_cart',
            "Updated {$productName} quantity in cart ({$oldQuantity} → {$newQuantity})",
            [
                'product_id' => $productId,
                'product_name' => $productName,
                'old_quantity' => $oldQuantity,
                'new_quantity' => $newQuantity,
                'action' => $action
            ]
        );
    }
    
    /**
     * Log order placement activity
     */
    public function logOrderPlaced($studentId, $orderId, $totalAmount, $itemCount)
    {
        return $this->activityModel->logActivity(
            $studentId,
            'order_placed',
            "Placed order #{$orderId} for ₱" . number_format($totalAmount, 2),
            [
                'order_id' => $orderId,
                'total_amount' => $totalAmount,
                'item_count' => $itemCount
            ]
        );
    }
    
    /**
     * Log order cancellation activity
     */
    public function logOrderCancelled($studentId, $orderId, $reason = null)
    {
        $description = "Cancelled order #{$orderId}";
        if ($reason) {
            $description .= " - Reason: {$reason}";
        }
        
        return $this->activityModel->logActivity(
            $studentId,
            'order_cancelled',
            $description,
            [
                'order_id' => $orderId,
                'reason' => $reason
            ]
        );
    }
    
    /**
     * Log profile update activity
     */
    public function logProfileUpdate($studentId, $updatedFields = [])
    {
        $fieldsText = !empty($updatedFields) ? implode(', ', $updatedFields) : 'profile information';
        
        return $this->activityModel->logActivity(
            $studentId,
            'profile_update',
            "Updated {$fieldsText}",
            ['updated_fields' => $updatedFields]
        );
    }
    
    /**
     * Log photo upload activity
     */
    public function logPhotoUpload($studentId, $photoType = 'profile')
    {
        return $this->activityModel->logActivity(
            $studentId,
            'photo_upload',
            "Updated {$photoType} photo",
            ['photo_type' => $photoType]
        );
    }
    
    /**
     * Log wishlist activity
     */
    public function logWishlistAdd($studentId, $productId, $productName)
    {
        return $this->activityModel->logActivity(
            $studentId,
            'wishlist_add',
            "Added {$productName} to wishlist",
            [
                'product_id' => $productId,
                'product_name' => $productName
            ]
        );
    }
    
    /**
     * Log wishlist removal activity
     */
    public function logWishlistRemove($studentId, $productId, $productName)
    {
        return $this->activityModel->logActivity(
            $studentId,
            'wishlist_remove',
            "Removed {$productName} from wishlist",
            [
                'product_id' => $productId,
                'product_name' => $productName
            ]
        );
    }
    
    /**
     * Get recent activities with proper formatting
     */
    public function getFormattedActivities($studentId, $limit = 20)
    {
        $activities = $this->activityModel->getRecentActivities($studentId, $limit);
        $formattedActivities = [];
        
        foreach ($activities as $activity) {
            $formattedActivities[] = [
                'id' => $activity['id'],
                'type' => $activity['activity_type'],
                'icon' => $this->getActivityIcon($activity['activity_type']),
                'color' => $this->getActivityColor($activity['activity_type']),
                'title' => $this->getActivityTitle($activity['activity_type']),
                'description' => $activity['activity_description'],
                'timestamp' => strtotime($activity['created_at']),
                'time_ago' => $this->timeAgo($activity['created_at']),
                'relative_time' => date('M j, Y g:i A', strtotime($activity['created_at'])),
                'data' => $activity['activity_data'] ? json_decode($activity['activity_data'], true) : null
            ];
        }
        
        return $formattedActivities;
    }
    
    /**
     * Get icon for activity type
     */
    private function getActivityIcon($activityType)
    {
        $icons = [
            'login' => 'login',
            'logout' => 'logout', 
            'search' => 'search',
            'add_to_cart' => 'shopping-cart-plus',
            'remove_from_cart' => 'shopping-cart-minus',
            'update_cart' => 'shopping-cart',
            'order_placed' => 'shopping-bag',
            'order_cancelled' => 'x-circle',
            'profile_update' => 'user',
            'photo_upload' => 'camera',
            'wishlist_add' => 'heart-plus',
            'wishlist_remove' => 'heart-minus'
        ];
        
        return $icons[$activityType] ?? 'activity';
    }
    
    /**
     * Get color for activity type
     */
    private function getActivityColor($activityType)
    {
        $colors = [
            'login' => 'green',
            'logout' => 'gray',
            'search' => 'blue',
            'add_to_cart' => 'green',
            'remove_from_cart' => 'red',
            'update_cart' => 'yellow',
            'order_placed' => 'green',
            'order_cancelled' => 'red',
            'profile_update' => 'blue',
            'photo_upload' => 'purple',
            'wishlist_add' => 'pink',
            'wishlist_remove' => 'gray'
        ];
        
        return $colors[$activityType] ?? 'gray';
    }
    
    /**
     * Get title for activity type
     */
    private function getActivityTitle($activityType)
    {
        $titles = [
            'login' => 'Signed In',
            'logout' => 'Signed Out',
            'search' => 'Searched',
            'add_to_cart' => 'Added to Cart',
            'remove_from_cart' => 'Removed from Cart',
            'update_cart' => 'Updated Cart',
            'order_placed' => 'Order Placed',
            'order_cancelled' => 'Order Cancelled',
            'profile_update' => 'Profile Updated',
            'photo_upload' => 'Photo Updated',
            'wishlist_add' => 'Added to Wishlist',
            'wishlist_remove' => 'Removed from Wishlist'
        ];
        
        return $titles[$activityType] ?? 'Activity';
    }
    
    /**
     * Calculate time ago from timestamp
     */
    private function timeAgo($datetime)
    {
        $time = time() - strtotime($datetime);
        
        if ($time < 60) {
            return 'just now';
        } elseif ($time < 3600) {
            $minutes = floor($time / 60);
            return $minutes . ' minute' . ($minutes > 1 ? 's' : '') . ' ago';
        } elseif ($time < 86400) {
            $hours = floor($time / 3600);
            return $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
        } elseif ($time < 2592000) {
            $days = floor($time / 86400);
            return $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
        } elseif ($time < 31536000) {
            $months = floor($time / 2592000);
            return $months . ' month' . ($months > 1 ? 's' : '') . ' ago';
        } else {
            $years = floor($time / 31536000);
            return $years . ' year' . ($years > 1 ? 's' : '') . ' ago';
        }
    }
}