<?php

namespace App\Models;

use CodeIgniter\Model;

class PreOrderModel extends Model
{
    protected $table = 'pre_orders';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'student_id',
        'product_id',
        'quantity',
        'notify_when_available',
        'priority',
        'notes',
        'created_at',
        'updated_at'
    ];
    
    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';
    
    protected $validationRules = [
        'student_id' => 'required|integer',
        'product_id' => 'required|integer',
        'quantity' => 'permit_empty|integer|greater_than[0]',
        'notify_when_available' => 'permit_empty|in_list[0,1]',
        'priority' => 'permit_empty|in_list[low,medium,high]',
        'notes' => 'permit_empty|max_length[1000]'
    ];
    
    protected $validationMessages = [
        'student_id' => [
            'required' => 'Student ID is required',
            'integer' => 'Student ID must be a valid integer'
        ],
        'product_id' => [
            'required' => 'Product ID is required',
            'integer' => 'Product ID must be a valid integer'
        ],
        'quantity' => [
            'integer' => 'Quantity must be a valid number',
            'greater_than' => 'Quantity must be greater than 0'
        ],
        'priority' => [
            'in_list' => 'Priority must be low, medium, or high'
        ]
    ];

    /**
     * Get users who have pre-ordered a specific product (for stock alerts)
     */
    public function getUsersWithProductPreOrder($productId)
    {
        $builder = $this->db->table($this->table . ' po');
        $builder->select('po.*, sa.email, sp.first_name, sp.last_name, po.student_id');
        $builder->join('students_auth sa', 'po.student_id = sa.id');
        $builder->join('student_profiles sp', 'po.student_id = sp.user_id', 'left');
        $builder->where([
            'po.product_id' => $productId,
            'po.notify_when_available' => 1
        ]);
        
        return $builder->get()->getResultArray();
    }

    /**
     * Get user's pre-orders with product details
     */
    public function getUserPreOrders($userId, $limit = null, $offset = 0)
    {
        $builder = $this->db->table($this->table . ' po');
        $builder->select('
            po.*,
            p.name as product_name,
            p.price,
            p.stock,
            p.image,
            p.images,
            p.sku,
            c.name as category_name
        ');
        $builder->join('products p', 'po.product_id = p.id', 'left');
        $builder->join('categories c', 'p.category_id = c.id', 'left');
        $builder->where('po.student_id', $userId);
        $builder->orderBy('po.created_at', 'DESC');
        
        if ($limit) {
            $builder->limit($limit, $offset);
        }
        
        return $builder->get()->getResultArray();
    }

    /**
     * Check if product is in user's pre-orders
     */
    public function isInPreOrders($userId, $productId)
    {
        return $this->where([
            'student_id' => $userId,
            'product_id' => $productId
        ])->first() !== null;
    }

    /**
     * Add product to pre-orders (only for out-of-stock items) - NO quantity stacking
     * Checks BOTH base stock AND variation stock - if EITHER has stock, pre-order not allowed
     */
    public function addToPreOrders($userId, $productId, $data = [])
    {
        // Check if product exists
        $productModel = new \App\Models\ProductModel();
        $product = $productModel->find($productId);
        
        if (!$product) {
            return [
                'success' => false,
                'message' => 'Product not found'
            ];
        }
        
        // Check base stock first
        $baseStock = max(0, (int)($product['stock'] ?? 0));
        
        // Check variation stock
        $variationStock = 0;
        $db = \Config\Database::connect();
        
        // Query to sum all variation option stock for this product
        $query = $db->query("
            SELECT COALESCE(SUM(pvo.stock_adjustment), 0) as total_variation_stock
            FROM product_variations pv
            LEFT JOIN product_variation_options pvo ON pv.id = pvo.variation_id
            WHERE pv.product_id = ?
            AND pvo.stock_adjustment > 0
        ", [$productId]);
        
        $result = $query->getRow();
        if ($result) {
            $variationStock = max(0, (int)($result->total_variation_stock ?? 0));
        }
        
        // If EITHER base stock OR variation stock has inventory, don't allow pre-order
        if ($baseStock > 0 || $variationStock > 0) {
            return [
                'success' => false,
                'message' => 'This product is currently in stock. You can add it to your cart instead.'
            ];
        }
        
        // Check if already exists - return message that it's already pre-ordered
        $existingPreOrder = $this->where([
            'student_id' => $userId,
            'product_id' => $productId
        ])->first();
        
        if ($existingPreOrder) {
            return [
                'success' => false,
                'message' => 'This item is already in your pre-orders!',
                'pre_order_id' => $existingPreOrder['id'],
                'action' => 'already_exists'
            ];
        }
        
        // Create new pre-order with quantity = 1 (fixed)
        $preOrderData = [
            'student_id' => $userId,
            'product_id' => $productId,
            'quantity' => 1,  // Fixed quantity, no stacking
            'notify_when_available' => 1,
            'priority' => $data['priority'] ?? 'medium',
            'notes' => $data['notes'] ?? null
        ];
        
        $result = $this->insert($preOrderData);
        
        if ($result) {
            return [
                'success' => true,
                'message' => "Product added to pre-orders! You will be notified when it's back in stock.",
                'pre_order_id' => $result,
                'action' => 'created'
            ];
        }
        
        return [
            'success' => false,
            'message' => 'Failed to add product to pre-orders'
        ];
    }

    /**
     * Remove product from pre-orders
     */
    public function removeFromPreOrders($userId, $productId)
    {
        $result = $this->where([
            'student_id' => $userId,
            'product_id' => $productId
        ])->delete();
        
        if ($result) {
            return [
                'success' => true,
                'message' => 'Product removed from pre-orders'
            ];
        }
        
        return [
            'success' => false,
            'message' => 'Failed to remove product from pre-orders'
        ];
    }

    /**
     * Update pre-order quantity (comprehensive version)
     */
    public function updatePreOrderQuantity($userId, $productId, $quantity)
    {
        $preOrderItem = $this->where([
            'student_id' => $userId,
            'product_id' => $productId
        ])->first();
        
        if (!$preOrderItem) {
            return [
                'success' => false,
                'message' => 'Pre-order item not found'
            ];
        }
        
        // If quantity is 0 or negative, remove the pre-order
        if ($quantity <= 0) {
            $result = $this->delete($preOrderItem['id']);
            
            if ($result) {
                return [
                    'success' => true,
                    'message' => 'Pre-order item removed',
                    'quantity' => 0,
                    'action' => 'removed'
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Failed to remove pre-order item'
                ];
            }
        }
        
        // Update the quantity
        $result = $this->update($preOrderItem['id'], [
            'quantity' => $quantity
        ]);
        
        if ($result) {
            return [
                'success' => true,
                'message' => "Quantity updated to {$quantity}",
                'quantity' => $quantity,
                'action' => 'updated'
            ];
        }
        
        return [
            'success' => false,
            'message' => 'Failed to update pre-order quantity'
        ];
    }

    /**
     * Update pre-order item
     */
    public function updatePreOrderItem($userId, $productId, $data)
    {
        $preOrderItem = $this->where([
            'student_id' => $userId,
            'product_id' => $productId
        ])->first();
        
        if (!$preOrderItem) {
            return [
                'success' => false,
                'message' => 'Pre-order item not found'
            ];
        }
        
        $result = $this->update($preOrderItem['id'], $data);
        
        if ($result) {
            return [
                'success' => true,
                'message' => 'Pre-order item updated successfully'
            ];
        }
        
        return [
            'success' => false,
            'message' => 'Failed to update pre-order item'
        ];
    }

    /**
     * Get pre-orders count for user
     */
    public function getPreOrdersCount($userId)
    {
        return $this->where('student_id', $userId)->countAllResults();
    }

    /**
     * Get users who have product in pre-orders and want notifications
     */
    public function getUsersToNotify($productId)
    {
        $builder = $this->db->table($this->table . ' po');
        $builder->select('po.*, sa.email, sp.first_name, sp.last_name');
        $builder->join('students_auth sa', 'po.student_id = sa.id');
        $builder->join('student_profiles sp', 'po.student_id = sp.user_id', 'left');
        $builder->where([
            'po.product_id' => $productId,
            'po.notify_when_available' => 1
        ]);
        
        return $builder->get()->getResultArray();
    }

    /**
     * Get pre-orders statistics for user
     */
    public function getPreOrdersStats($userId)
    {
        $builder = $this->db->table($this->table . ' po');
        $builder->select('
            COUNT(*) as total_items,
            SUM(po.quantity) as total_quantity,
            SUM(CASE WHEN p.stock > 0 THEN 1 ELSE 0 END) as available_items,
            SUM(CASE WHEN p.stock > 0 THEN po.quantity ELSE 0 END) as available_quantity,
            SUM(CASE WHEN p.stock = 0 THEN 1 ELSE 0 END) as out_of_stock_items,
            SUM(CASE WHEN p.stock = 0 THEN po.quantity ELSE 0 END) as out_of_stock_quantity,
            AVG(p.price) as average_price,
            SUM(p.price * po.quantity) as total_value
        ');
        $builder->join('products p', 'po.product_id = p.id');
        $builder->where('po.student_id', $userId);
        
        return $builder->get()->getRowArray();
    }

    /**
     * Clear user's entire pre-orders
     */
    public function clearPreOrders($userId)
    {
        $result = $this->where('student_id', $userId)->delete();
        
        if ($result) {
            return [
                'success' => true,
                'message' => 'Pre-orders cleared successfully'
            ];
        }
        
        return [
            'success' => false,
            'message' => 'Failed to clear pre-orders'
        ];
    }

    /**
     * Get products that just came back in stock (for notifications)
     */
    public function getProductsBackInStock()
    {
        // This would be called when stock is updated
        // Returns products that have pre-orders and stock > 0
        $builder = $this->db->table($this->table . ' po');
        $builder->select('DISTINCT po.product_id, p.name, p.stock, p.price, p.image');
        $builder->join('products p', 'po.product_id = p.id');
        $builder->where([
            'p.stock >' => 0,
            'po.notify_when_available' => 1
        ]);
        
        return $builder->get()->getResultArray();
    }

    /**
     * Toggle notification for specific pre-order item
     */
    public function toggleNotification($userId, $productId)
    {
        $preOrderItem = $this->where([
            'student_id' => $userId,
            'product_id' => $productId
        ])->first();
        
        if (!$preOrderItem) {
            return [
                'success' => false,
                'message' => 'Pre-order item not found'
            ];
        }
        
        $newStatus = $preOrderItem['notify_when_available'] ? 0 : 1;
        
        $result = $this->update($preOrderItem['id'], [
            'notify_when_available' => $newStatus
        ]);
        
        if ($result) {
            return [
                'success' => true,
                'message' => $newStatus ? 'Notifications enabled' : 'Notifications disabled',
                'notify_when_available' => $newStatus
            ];
        }
        
        return [
            'success' => false,
            'message' => 'Failed to update notification preference'
        ];
    }

    /**
     * Process stock update notifications - Enhanced to handle both back in stock and out of stock
     * Call this when product stock is updated to notify users
     */
    public function processStockUpdateNotifications($productId, $newStock, $previousStock = null)
    {
        $notificationModel = new \App\Models\NotificationModel();
        $notifications = [];

        // Get product details
        $productModel = new \App\Models\ProductModel();
        $product = $productModel->find($productId);
        
        if (!$product) {
            return [];
        }

        // Handle back in stock notifications (when stock goes from 0 to >0)
        if ($newStock > 0 && ($previousStock === null || $previousStock <= 0)) {
            $usersToNotify = $this->getUsersToNotify($productId);
            
            foreach ($usersToNotify as $user) {
                $notificationData = [
                    'user_id' => $user['student_id'],
                    'type' => 'pre_order_back_in_stock',
                    'title' => 'Pre-ordered Item Back in Stock! 🎉',
                    'message' => "Good news! {$product['name']} is now back in stock. You can now add it to your cart.",
                    'data' => json_encode([
                        'product_id' => $productId,
                        'product_name' => $product['name'],
                        'stock' => $newStock,
                        'price' => $product['price'],
                        'action_url' => base_url('student/products/' . $productId)
                    ]),
                    'is_read' => 0
                ];
                
                try {
                    $notificationId = $notificationModel->insert($notificationData);
                    if ($notificationId) {
                        $notifications[] = $notificationId;
                    }
                } catch (\Exception $e) {
                    log_message('error', 'Failed to create back-in-stock notification: ' . $e->getMessage());
                }
            }
        }
        
        // Handle out of stock notifications (when stock goes from >0 to 0)
        if ($newStock <= 0 && $previousStock !== null && $previousStock > 0) {
            $usersToNotify = $this->getUsersToNotify($productId);
            
            foreach ($usersToNotify as $user) {
                $notificationData = [
                    'user_id' => $user['student_id'],
                    'type' => 'pre_order_out_of_stock',
                    'title' => 'Pre-ordered Item Out of Stock Again ⚠️',
                    'message' => "Unfortunately, {$product['name']} is out of stock again. We'll notify you when it's back in stock.",
                    'data' => json_encode([
                        'product_id' => $productId,
                        'product_name' => $product['name'],
                        'previous_stock' => $previousStock,
                        'action_url' => base_url('student/products/' . $productId)
                    ]),
                    'is_read' => 0
                ];
                
                try {
                    $notificationId = $notificationModel->insert($notificationData);
                    if ($notificationId) {
                        $notifications[] = $notificationId;
                    }
                } catch (\Exception $e) {
                    log_message('error', 'Failed to create out-of-stock notification: ' . $e->getMessage());
                }
            }
        }
        
        log_message('info', "[PRE-ORDER-NOTIFICATIONS] Created " . count($notifications) . " notifications for product {$productId} (stock: {$previousStock} -> {$newStock})");
        
        return $notifications;
    }

    /**
     * Get available pre-orders (products back in stock)
     */
    public function getAvailablePreOrders($userId)
    {
        $builder = $this->db->table($this->table . ' po');
        $builder->select('
            po.*,
            p.name as product_name,
            p.price,
            p.stock,
            p.image,
            p.images,
            p.sku,
            c.name as category_name
        ');
        $builder->join('products p', 'po.product_id = p.id', 'left');
        $builder->join('categories c', 'p.category_id = c.id', 'left');
        $builder->where([
            'po.student_id' => $userId,
            'p.stock >' => 0
        ]);
        $builder->orderBy('p.updated_at', 'DESC'); // Recently restocked first
        
        return $builder->get()->getResultArray();
    }

    /**
     * Get count of available pre-orders (products back in stock)
     */
    public function getAvailablePreOrdersCount($userId)
    {
        $builder = $this->db->table($this->table . ' po');
        $builder->join('products p', 'po.product_id = p.id', 'left');
        $builder->where([
            'po.student_id' => $userId,
            'p.stock >' => 0
        ]);
        
        return $builder->countAllResults();
    }
}