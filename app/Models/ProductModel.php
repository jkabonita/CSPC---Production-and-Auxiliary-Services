<?php

namespace App\Models;

use CodeIgniter\Model;

class ProductModel extends Model
{
    protected $table = 'products';
    protected $primaryKey = 'id';
    
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    
    protected $allowedFields = [
        'name',
        'description',
        'price',
        'cost_price',
        'profit',
        'profit_margin',
        'image',
        'images',
        'category_id',
        'stock',
        'sku',
        'sizes',
        'created_by',
        'updated_by',
        'created_at',
        'updated_at'
    ];
    
    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';
    
    protected $validationRules = [
        'name' => 'required|min_length[2]|max_length[255]',
        'description' => 'permit_empty|max_length[1000]',
        'price' => 'required|decimal|greater_than[0]',
        'category_id' => 'permit_empty|integer',
        'stock' => 'permit_empty|integer|greater_than_equal_to[0]'
    ];
    
    protected $validationMessages = [
        'name' => [
            'required' => 'Product name is required',
            'min_length' => 'Product name must be at least 2 characters',
            'max_length' => 'Product name cannot exceed 255 characters'
        ],
        'price' => [
            'required' => 'Product price is required',
            'decimal' => 'Product price must be a valid decimal number',
            'greater_than' => 'Product price must be greater than 0'
        ],
        'stock' => [
            'integer' => 'Stock quantity must be a valid number',
            'greater_than_equal_to' => 'Stock quantity cannot be negative'
        ]
    ];
    
    protected $skipValidation = false;
    protected $cleanValidationRules = true;

    /**
     * Get all products (previously getActiveProducts)
     * Uses clean query builder to avoid state issues
     */
    public function getProducts()
    {
        $builder = $this->db->table($this->table);
        return $builder->get()->getResultArray();
    }

    /**
     * Get products by category with variation stock calculation
     */
    public function getProductsByCategory($categoryId, $limit = null)
    {
        $builder = $this->db->table($this->table);
        
        // Include variation stock calculation
        $builder->select('
            products.id,
            products.name,
            products.description,
            products.price,
            products.cost_price,
            products.profit,
            products.profit_margin,
            products.image,
            products.images,
            products.category_id,
            products.sku,
            products.created_at,
            products.updated_at,
            categories.name as category_name,
            CASE 
                WHEN COUNT(DISTINCT pv.id) > 0 THEN COALESCE(SUM(pvo.stock_adjustment), 0)
                ELSE products.stock
            END as stock,
            CASE
                WHEN COUNT(DISTINCT pv.id) > 0 THEN COALESCE(
                    MIN(CASE WHEN pvo.price_adjustment > 0 THEN pvo.price_adjustment ELSE NULL END),
                    products.price
                )
                ELSE products.price
            END as min_price,
            CASE
                WHEN COUNT(DISTINCT pv.id) > 0 THEN COALESCE(
                    MAX(CASE WHEN pvo.price_adjustment > 0 THEN pvo.price_adjustment ELSE NULL END),
                    products.price
                )
                ELSE products.price
            END as max_price,
            COUNT(DISTINCT pv.id) as variation_count,
            COUNT(DISTINCT pvo.id) as option_count
        ');
        
        $builder->join('categories', 'categories.id = products.category_id', 'left');
        $builder->join('product_variations pv', 'pv.product_id = products.id', 'left');
        $builder->join('product_variation_options pvo', 'pvo.variation_id = pv.id', 'left');
        
        $builder->where('products.category_id', $categoryId);
        $builder->groupBy('products.id, products.name, products.description, products.price, products.cost_price, products.profit, products.profit_margin, products.image, products.images, products.category_id, products.sku, products.created_at, products.updated_at, categories.name');
        $builder->orderBy('products.created_at', 'DESC');
        
        if ($limit) {
            $builder->limit($limit);
        }
        
        return $builder->get()->getResultArray();
    }

    /**
     * Search products with variation stock calculation
     */
    public function searchProducts($searchTerm)
    {
        $builder = $this->db->table($this->table);
        
        // Include variation stock calculation
        $builder->select('
            products.id,
            products.name,
            products.description,
            products.price,
            products.cost_price,
            products.profit,
            products.profit_margin,
            products.image,
            products.images,
            products.category_id,
            products.sku,
            products.created_at,
            products.updated_at,
            categories.name as category_name,
            CASE 
                WHEN COUNT(DISTINCT pv.id) > 0 THEN COALESCE(SUM(pvo.stock_adjustment), 0)
                ELSE products.stock
            END as stock,
            CASE
                WHEN COUNT(DISTINCT pv.id) > 0 THEN COALESCE(
                    MIN(CASE WHEN pvo.price_adjustment > 0 THEN pvo.price_adjustment ELSE NULL END),
                    products.price
                )
                ELSE products.price
            END as min_price,
            CASE
                WHEN COUNT(DISTINCT pv.id) > 0 THEN COALESCE(
                    MAX(CASE WHEN pvo.price_adjustment > 0 THEN pvo.price_adjustment ELSE NULL END),
                    products.price
                )
                ELSE products.price
            END as max_price,
            COUNT(DISTINCT pv.id) as variation_count,
            COUNT(DISTINCT pvo.id) as option_count
        ');
        
        $builder->join('categories', 'categories.id = products.category_id', 'left');
        $builder->join('product_variations pv', 'pv.product_id = products.id', 'left');
        $builder->join('product_variation_options pvo', 'pvo.variation_id = pv.id', 'left');
        
        $builder->groupStart()
                ->like('products.name', $searchTerm)
                ->orLike('products.description', $searchTerm)
                ->orLike('categories.name', $searchTerm)
                ->groupEnd();
        
        $builder->groupBy('products.id, products.name, products.description, products.price, products.cost_price, products.profit, products.profit_margin, products.image, products.images, products.category_id, products.sku, products.created_at, products.updated_at, categories.name');
        $builder->orderBy('products.created_at', 'DESC');
        
        return $builder->get()->getResultArray();
    }

    /**
     * Get products with low stock
     * Uses clean query builder to avoid state issues
     */
    public function getLowStockProducts($threshold = 10)
    {
        $builder = $this->db->table($this->table);
        $builder->where('stock <=', $threshold);
        return $builder->get()->getResultArray();
    }

    /**
     * Get product purchase count (how many times it was purchased)
     */
    public function getProductPurchaseCount($productId)
    {
        $builder = $this->db->table('order_items');
        $builder->select('SUM(quantity) as total_purchased');
        $builder->join('orders', 'orders.id = order_items.order_id');
        $builder->where('order_items.product_id', $productId);
        $builder->where('orders.status !=', 'cancelled');
        
        $result = $builder->get()->getRowArray();
        return $result['total_purchased'] ?? 0;
    }

    /**
     * Update stock quantity with pre-order notifications
     */
    public function updateStock($productId, $quantity, $operation = 'subtract')
    {
        $product = $this->find($productId);
        
        if (!$product) {
            return false;
        }
        
        $currentStock = $product['stock'] ?? 0;
        
        if ($operation === 'subtract') {
            $newStock = $currentStock - $quantity;
        } else {
            $newStock = $currentStock + $quantity;
        }
        
        // Prevent negative stock
        if ($newStock < 0) {
            $newStock = 0;
        }
        
        // Update the stock
        $result = $this->update($productId, ['stock' => $newStock]);
        
        // Process pre-order notifications if stock changed
        if ($result && $newStock !== $currentStock) {
            try {
                $preOrderModel = new \App\Models\PreOrderModel();
                $preOrderModel->processStockUpdateNotifications($productId, $newStock, $currentStock);
            } catch (\Exception $e) {
                log_message('error', '[PRODUCT-STOCK-UPDATE] Pre-order notification failed: ' . $e->getMessage());
            }
        }
        
        return $result;
    }

    /**
     * Get featured products (most recent products)
     * Uses clean query builder to avoid state issues
     */
    public function getFeaturedProducts($limit = 8)
    {
        $builder = $this->db->table($this->table);
        $builder->orderBy('created_at', 'DESC');
        $builder->limit($limit);
        return $builder->get()->getResultArray();
    }

    /**
     * Get related products (same category, excluding current product)
     * Uses clean query builder to avoid state issues
     */
    public function getRelatedProducts($productId, $categoryId, $limit = 4)
    {
        $builder = $this->db->table($this->table);
        $builder->where('category_id', $categoryId);
        $builder->where('id !=', $productId);
        $builder->limit($limit);
        return $builder->get()->getResultArray();
    }

    /**
     * Get products with category information and calculated stock from variations
     * ABSOLUTE PRICING & STOCK LOGIC:
     * - If product has variations: stock = SUM of all variation stocks (stock_adjustment values)
     * - If product has NO variations: stock = base stock
     * - If product has variations: price = LOWEST price_adjustment (where > 0), fallback to base price
     * - If product has NO variations: price = base price
     */
    public function getProductsWithCategory($limit = null)
    {
        $builder = $this->db->table($this->table);
        
        // Select products with calculated stock and price based on variations
        // ABSOLUTE LOGIC: stock_adjustment IS the stock, price_adjustment IS the price
        $builder->select('
            products.id,
            products.name,
            products.description,
            products.price,
            products.cost_price,
            products.profit,
            products.profit_margin,
            products.image,
            products.images,
            products.category_id,
            products.sku,
            products.created_at,
            products.updated_at,
            categories.name as category_name,
            CASE 
                WHEN COUNT(DISTINCT pv.id) > 0 THEN COALESCE(SUM(pvo.stock_adjustment), 0)
                ELSE products.stock
            END as stock,
            CASE
                WHEN COUNT(DISTINCT pv.id) > 0 THEN COALESCE(
                    MIN(CASE WHEN pvo.price_adjustment > 0 THEN pvo.price_adjustment ELSE NULL END),
                    products.price
                )
                ELSE products.price
            END as min_price,
            CASE
                WHEN COUNT(DISTINCT pv.id) > 0 THEN COALESCE(
                    MAX(CASE WHEN pvo.price_adjustment > 0 THEN pvo.price_adjustment ELSE NULL END),
                    products.price
                )
                ELSE products.price
            END as max_price,
            COUNT(DISTINCT pv.id) as variation_count,
            COUNT(DISTINCT pvo.id) as option_count
        ');
        
        $builder->join('categories', 'categories.id = products.category_id', 'left');
        $builder->join('product_variations pv', 'pv.product_id = products.id', 'left');
        $builder->join('product_variation_options pvo', 'pvo.variation_id = pv.id', 'left');
        
        // Note: products.stock intentionally excluded from GROUP BY to allow CASE statement to calculate variation stock
        $builder->groupBy('products.id, products.name, products.description, products.price, products.cost_price, products.profit, products.profit_margin, products.image, products.images, products.category_id, products.sku, products.created_at, products.updated_at, categories.name');
        $builder->orderBy('products.created_at', 'DESC');
        
        if ($limit) {
            $builder->limit($limit);
        }
        
        return $builder->get()->getResultArray();
    }

    /**
     * Get products filtered by stock availability with variation stock calculation
     * ABSOLUTE LOGIC: 
     * - If product has variations: stock = SUM of all variation option stocks (stock_adjustment)
     * - If product has NO variations: stock = base stock
     * @param string $availability 'in_stock' => stock > 0, 'out_of_stock' => stock <= 0
     */
    public function getProductsByStockAvailability($availability = 'in_stock', $limit = null)
    {
        $builder = $this->db->table($this->table);
        
        // Include variation stock calculation
        $builder->select('
            products.id,
            products.name,
            products.description,
            products.price,
            products.cost_price,
            products.profit,
            products.profit_margin,
            products.image,
            products.images,
            products.category_id,
            products.sku,
            products.created_at,
            products.updated_at,
            categories.name as category_name,
            CASE 
                WHEN COUNT(DISTINCT pv.id) > 0 THEN COALESCE(SUM(pvo.stock_adjustment), 0)
                ELSE products.stock
            END as stock,
            CASE
                WHEN COUNT(DISTINCT pv.id) > 0 THEN COALESCE(
                    MIN(CASE WHEN pvo.price_adjustment > 0 THEN pvo.price_adjustment ELSE NULL END),
                    products.price
                )
                ELSE products.price
            END as min_price,
            CASE
                WHEN COUNT(DISTINCT pv.id) > 0 THEN COALESCE(
                    MAX(CASE WHEN pvo.price_adjustment > 0 THEN pvo.price_adjustment ELSE NULL END),
                    products.price
                )
                ELSE products.price
            END as max_price,
            COUNT(DISTINCT pv.id) as variation_count,
            COUNT(DISTINCT pvo.id) as option_count
        ');
        
        $builder->join('categories', 'categories.id = products.category_id', 'left');
        $builder->join('product_variations pv', 'pv.product_id = products.id', 'left');
        $builder->join('product_variation_options pvo', 'pvo.variation_id = pv.id', 'left');
        
        $builder->groupBy('products.id, products.name, products.description, products.price, products.cost_price, products.profit, products.profit_margin, products.image, products.images, products.category_id, products.sku, products.created_at, products.updated_at, categories.name');
        
        // Filter by calculated stock (AFTER grouping)
        if ($availability === 'in_stock') {
            $builder->having('stock >', 0);
        } else {
            $builder->having('stock <=', 0);
        }

        $builder->orderBy('products.created_at', 'DESC');

        if ($limit) {
            $builder->limit($limit);
        }

        return $builder->get()->getResultArray();
    }

    /**
     * Alias for getProductsByStockAvailability (for backward compatibility)
     * @param string $availability 'in_stock' => stock > 0, 'out_of_stock' => stock <= 0
     */
    public function getProductsByAvailability($availability = 'in_stock', $limit = null)
    {
        return $this->getProductsByStockAvailability($availability, $limit);
    }

    /**
     * Get single product with category information and calculated stock from variations
     * ABSOLUTE LOGIC:
     * - If product has variations: stock = SUM of all variation option stocks (stock_adjustment)
     * - If product has NO variations: stock = base stock
     */
    public function getProductWithCategory($productId)
    {
        try {
            $builder = $this->db->table($this->table);
            
            // Select product with calculated stock based on variations
            $builder->select('
                products.id,
                products.name,
                products.description,
                products.price,
                products.cost_price,
                products.profit,
                products.profit_margin,
                products.image,
                products.images,
                products.category_id,
                products.sku,
                products.created_at,
                products.updated_at,
                categories.name as category_name,
                CASE 
                    WHEN COUNT(DISTINCT pv.id) > 0 THEN COALESCE(SUM(pvo.stock_adjustment), 0)
                    ELSE products.stock
                END as stock,
                COUNT(DISTINCT pv.id) as variation_count,
                COUNT(DISTINCT pvo.id) as option_count
            ');
            
            $builder->join('categories', 'categories.id = products.category_id', 'left');
            $builder->join('product_variations pv', 'pv.product_id = products.id', 'left');
            $builder->join('product_variation_options pvo', 'pvo.variation_id = pv.id', 'left');
            $builder->where('products.id', $productId);
            
            // Group by all non-aggregated columns (excluding products.stock to allow CASE calculation)
            $builder->groupBy('products.id, products.name, products.description, products.price, products.cost_price, products.profit, products.profit_margin, products.image, products.images, products.category_id, products.sku, products.created_at, products.updated_at, categories.name');
            
            $result = $builder->get()->getRowArray();
            
            if ($result) {
                return $result;
            }
        } catch (\Exception $e) {
            log_message('error', '[ProductModel::getProductWithCategory] Advanced query failed: ' . $e->getMessage());
        }
        
        // Fallback: Simple query without variation joins
        try {
            log_message('info', '[ProductModel::getProductWithCategory] Using fallback simple query for product ID: ' . $productId);
            
            $builder = $this->db->table($this->table);
            $builder->select('products.*, categories.name as category_name');
            $builder->join('categories', 'categories.id = products.category_id', 'left');
            $builder->where('products.id', $productId);
            
            $result = $builder->get()->getRowArray();
            
            if ($result) {
                // Add default variation fields
                $result['variation_count'] = 0;
                $result['option_count'] = 0;
                return $result;
            }
        } catch (\Exception $e) {
            log_message('error', '[ProductModel::getProductWithCategory] Fallback query also failed: ' . $e->getMessage());
        }
        
        return null;
    }
}