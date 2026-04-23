<?php

namespace App\Models;

use CodeIgniter\Model;

class ShoppingCartModel extends Model
{
    protected $table = 'shopping_cart';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'student_id',
        'product_id',
        'quantity',
        'selected_variations',
        'variation_price_adjustment'
    ];
    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    /**
     * Get cart items with product information and variations
     */
    public function getCartItemsWithProduct($studentId)
    {
        $builder = $this->db->table($this->table);
        $builder->select('shopping_cart.*, products.name, products.price, products.image, products.stock, products.sku, categories.name as category_name');
        $builder->join('products', 'products.id = shopping_cart.product_id', 'left');
        $builder->join('categories', 'categories.id = products.category_id', 'left');
        $builder->where('shopping_cart.student_id', $studentId);
        $builder->orderBy('shopping_cart.created_at', 'DESC');
        
        $cartItems = $builder->get()->getResultArray();
        
        // Parse variations for each cart item
        foreach ($cartItems as &$item) {
            if (!empty($item['selected_variations'])) {
                $item['parsed_variations'] = json_decode($item['selected_variations'], true);
            } else {
                $item['parsed_variations'] = null;
            }
        }
        
        return $cartItems;
    }

    /**
     * Add item to cart with variations support
     * FIXED: Now properly handles multiple cart items for same product with different variations
     */
    public function addToCart($studentId, $productId, $quantity = 1, $selectedVariations = null, $variationPriceAdjustment = 0)
    {
        // Convert variations to JSON if provided (ensure null stays null)
        $variationsJson = null;
        if (!empty($selectedVariations) && $selectedVariations !== 'null') {
            if (is_string($selectedVariations)) {
                // Already JSON string
                $variationsJson = $selectedVariations;
            } else {
                $variationsJson = json_encode($selectedVariations);
            }
        }
        
        // Check for existing cart item with EXACT SAME product AND variations
        // This allows multiple cart items for same product with different variations
        $whereConditions = [
            'student_id' => $studentId,
            'product_id' => $productId
        ];
        
        // Handle NULL comparison properly for variations
        if ($variationsJson === null) {
            $existing = $this->where($whereConditions)
                            ->where('(selected_variations IS NULL OR selected_variations = "")')
                            ->first();
        } else {
            $existing = $this->where($whereConditions)
                            ->where('selected_variations', $variationsJson)
                            ->first();
        }
        
        if ($existing) {
            // Found exact match (same product + same variations) - UPDATE quantity
            log_message('info', '[CART-MODEL] Updating existing cart item ' . $existing['id'] . ' - adding ' . $quantity . ' more');
            return $this->update($existing['id'], [
                'quantity' => $existing['quantity'] + $quantity,
                'variation_price_adjustment' => $variationPriceAdjustment
            ]);
        } else {
            // No exact match found - INSERT new cart item
            // Different variations = different cart items (allowed with new UNIQUE constraint)
            log_message('info', '[CART-MODEL] Creating new cart item for product ' . $productId . ' with variations: ' . ($variationsJson ?: 'none'));
            return $this->insert([
                'student_id' => $studentId,
                'product_id' => $productId,
                'quantity' => $quantity,
                'selected_variations' => $variationsJson,
                'variation_price_adjustment' => $variationPriceAdjustment
            ]);
        }
    }

    /**
     * Update cart item quantity
     */
    public function updateQuantity($studentId, $productId, $quantity)
    {
        if ($quantity <= 0) {
            return $this->where(['student_id' => $studentId, 'product_id' => $productId])->delete();
        }
        
        return $this->where(['student_id' => $studentId, 'product_id' => $productId])
                   ->set(['quantity' => $quantity])
                   ->update();
    }

    /**
     * Update cart item quantity by cart item ID
     */
    public function updateCartItemQuantity($cartItemId, $quantity)
    {
        if ($quantity <= 0) {
            return $this->delete($cartItemId);
        }
        
        return $this->update($cartItemId, ['quantity' => $quantity]);
    }

    /**
     * Remove item from cart by cart item ID
     */
    public function removeFromCart($cartItemId)
    {
        return $this->delete($cartItemId);
    }

    /**
     * Remove item from cart by student and product ID (legacy method)
     */
    public function removeFromCartByProduct($studentId, $productId)
    {
        return $this->where(['student_id' => $studentId, 'product_id' => $productId])->delete();
    }

    /**
     * Clear cart
     */
    public function clearCart($studentId)
    {
        return $this->where('student_id', $studentId)->delete();
    }

    /**
     * Get cart total with variation price adjustments
     */
    public function getCartTotal($studentId)
    {
        $builder = $this->db->table($this->table);
        $builder->select('SUM(shopping_cart.quantity * (products.price + COALESCE(shopping_cart.variation_price_adjustment, 0))) as total');
        $builder->join('products', 'products.id = shopping_cart.product_id', 'left');
        $builder->where('shopping_cart.student_id', $studentId);
        
        $result = $builder->get()->getRowArray();
        return $result['total'] ?? 0;
    }

    /**
     * Get cart item count (unique products)
     */
    public function getCartItemCount($studentId)
    {
        $builder = $this->db->table($this->table);
        $builder->select('COUNT(*) as count');
        $builder->where('student_id', $studentId);
        
        $result = $builder->get()->getRowArray();
        return $result['count'] ?? 0;
    }

    /**
     * Get total quantity in cart (all quantities summed)
     */
    public function getCartTotalQuantity($studentId)
    {
        $builder = $this->db->table($this->table);
        $builder->select('SUM(quantity) as count');
        $builder->where('student_id', $studentId);
        
        $result = $builder->get()->getRowArray();
        return $result['count'] ?? 0;
    }
    
    /**
     * Get a specific cart item with optional variations matching
     */
    public function getCartItem($studentId, $productId, $selectedVariations = null)
    {
        // Convert variations to JSON if provided
        $variationsJson = null;
        if (!empty($selectedVariations) && $selectedVariations !== 'null') {
            if (is_string($selectedVariations)) {
                $variationsJson = $selectedVariations;
            } else {
                $variationsJson = json_encode($selectedVariations);
            }
        }
        
        // Use array-based where for atomic query building
        $whereConditions = [
            'student_id' => $studentId,
            'product_id' => $productId
        ];
        
        // Match variations if provided
        if ($variationsJson !== null) {
            $whereConditions['selected_variations'] = $variationsJson;
        }
        
        return $this->where($whereConditions)->first();
    }
    
    /**
     * Update cart item variations
     */
    public function updateItemVariations($cartItemId, $selectedVariations, $variationPriceAdjustment = 0)
    {
        $variationsJson = is_string($selectedVariations) ? $selectedVariations : json_encode($selectedVariations);
        
        return $this->update($cartItemId, [
            'selected_variations' => $variationsJson,
            'variation_price_adjustment' => $variationPriceAdjustment
        ]);
    }
    
    /**
     * Get cart item by ID with product details
     */
    public function getCartItemById($cartItemId)
    {
        $builder = $this->db->table($this->table);
        $builder->select('shopping_cart.*, products.name, products.price, products.image, products.stock, products.sku');
        $builder->join('products', 'products.id = shopping_cart.product_id', 'left');
        $builder->where('shopping_cart.id', $cartItemId);
        
        $item = $builder->get()->getRowArray();
        
        if ($item && !empty($item['selected_variations'])) {
            $item['parsed_variations'] = json_decode($item['selected_variations'], true);
        }
        
        return $item;
    }
}