<?php

namespace App\Models;

use CodeIgniter\Model;

class OrderItemModel extends Model
{
    protected $table = 'order_items';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'order_id',
        'product_id',
        'quantity',
        'price',
        'selected_variations',
        'variation_price_adjustment',
        'qr_code',
        'status',
        'is_cancelled',
        'cancelled_reason',
        'original_quantity',
        'adjusted_quantity',
        'created_at'  // Add this to allow manual timestamp handling
    ];
    
    // Disable automatic timestamps since we only have created_at
    protected $useTimestamps = false;
    protected $createdField = '';
    protected $updatedField = '';
    
    // Override insert to handle created_at manually
    public function insert($data = null, bool $returnID = true)
    {
        if (is_array($data)) {
            // Add created_at timestamp if not present
            if (!isset($data['created_at'])) {
                $data['created_at'] = date('Y-m-d H:i:s');
            }
        }
        
        return parent::insert($data, $returnID);
    }

    /**
     * Override update method to ensure proper parameter handling
     */
    public function update($id = null, $data = null): bool
    {
        // Ensure $id is properly cast to integer
        if ($id !== null) {
            $id = (int) $id;
        }
        
        // Ensure $data is an associative array with string keys
        if (is_array($data)) {
            $cleanData = [];
            foreach ($data as $key => $value) {
                $cleanData[(string) $key] = $value;
            }
            $data = $cleanData;
        }
        
        return parent::update($id, $data);
    }

    /**
     * Get order items with product information
     */
    public function getOrderItemsWithProduct($orderId)
    {
        $builder = $this->db->table($this->table);
        $builder->select('order_items.*, products.name as product_name, products.image as product_image, products.sku as product_sku');
        $builder->join('products', 'products.id = order_items.product_id', 'left');
        $builder->where('order_items.order_id', $orderId);
        $builder->orderBy('order_items.created_at', 'ASC');
        
        return $builder->get()->getResultArray();
    }

    /**
     * Get order item by QR code
     */
    public function getOrderItemByQRCode($qrCode)
    {
        $builder = $this->db->table($this->table);
        $builder->select('order_items.*, products.name as product_name, products.image as product_image, products.sku as product_sku, orders.order_number, orders.student_id');
        $builder->join('products', 'products.id = order_items.product_id', 'left');
        $builder->join('orders', 'orders.id = order_items.order_id', 'left');
        $builder->where('order_items.qr_code', $qrCode);
        
        return $builder->get()->getRowArray();
    }
}