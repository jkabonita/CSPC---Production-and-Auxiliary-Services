<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\ProductModel;
use App\Models\CategoryModel;
use App\Models\ProductVariationModel;
use App\Models\ProductVariationOptionModel;
use App\Services\SessionManager;

class Inventory extends BaseController
{
    protected $productModel;
    protected $categoryModel;
    protected $productVariationModel;
    protected $productVariationOptionModel;
    protected $sessionManager;

    public function __construct()
    {
        $this->productModel = new ProductModel();
        $this->categoryModel = new CategoryModel();
        $this->productVariationModel = new ProductVariationModel();
        $this->productVariationOptionModel = new ProductVariationOptionModel();
        $this->sessionManager = new SessionManager();
    }

    /**
     * Get product statistics for detailed view
     */
    public function getStatistics($productId)
    {
        if (!$this->sessionManager->isUserLoggedIn('admin')) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized']);
        }

        try {
            $db = \Config\Database::connect();
            
            // Get product details with variation info for correct stock calculation
            $productQuery = $db->query("
                SELECT 
                    p.*,
                    c.name as category_name,
                    COUNT(DISTINCT pv.id) as variation_count,
                    CASE WHEN COUNT(DISTINCT pv.id) > 0 THEN 1 ELSE 0 END as has_variations,
                    CASE 
                        WHEN COUNT(DISTINCT pv.id) > 0 THEN COALESCE(SUM(pvo.stock_adjustment), 0)
                        ELSE p.stock 
                    END as total_stock
                FROM products p
                LEFT JOIN categories c ON p.category_id = c.id
                LEFT JOIN product_variations pv ON p.id = pv.product_id
                LEFT JOIN product_variation_options pvo ON pv.id = pvo.variation_id
                WHERE p.id = ?
                GROUP BY p.id
            ", [$productId])->getRowArray();
            
            if (!$productQuery) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Product not found'
                ]);
            }
            
            $product = $productQuery;
            
            // Add proper image URL using helper function
            helper('ProductImage');
            $product['image_url'] = getProductImageUrl($product['image']);
            
            // Parse additional images if they exist
            $additionalImages = [];
            if (!empty($product['images'])) {
                try {
                    $images = json_decode($product['images'], true);
                    if (is_array($images)) {
                        foreach ($images as $img) {
                            $additionalImages[] = [
                                'filename' => $img,
                                'url' => getProductImageUrl($img)
                            ];
                        }
                    }
                } catch (Exception $e) {
                    // Ignore JSON parsing errors
                }
            }
            $product['additional_images'] = $additionalImages;
            
            // Get order statistics
            $orderStats = $db->query("
                SELECT 
                    COUNT(DISTINCT o.id) as times_ordered,
                    COALESCE(SUM(oi.quantity), 0) as total_units_sold,
                    COALESCE(SUM(oi.quantity * oi.price), 0) as total_revenue,
                    COALESCE(AVG(oi.price), 0) as avg_selling_price,
                    MAX(o.created_at) as last_sold
                FROM order_items oi
                JOIN orders o ON oi.order_id = o.id
                WHERE oi.product_id = ? AND o.status IN ('completed', 'ready')
            ", [$productId])->getRow();
            
            // Format last sold date
            $lastSoldFormatted = 'Never';
            if ($orderStats->last_sold) {
                $lastSoldFormatted = date('M d, Y', strtotime($orderStats->last_sold));
            }
            
            // Get most popular variation
            $popularVariation = $db->query("
                SELECT 
                    JSON_EXTRACT(oi.selected_variations, '$[0].option_name') as option_name,
                    SUM(oi.quantity) as total_quantity
                FROM order_items oi
                JOIN orders o ON oi.order_id = o.id
                WHERE oi.product_id = ? 
                    AND o.status IN ('completed', 'ready')
                    AND oi.selected_variations IS NOT NULL
                    AND oi.selected_variations != '[]'
                GROUP BY JSON_EXTRACT(oi.selected_variations, '$[0].option_name')
                ORDER BY total_quantity DESC
                LIMIT 1
            ", [$productId])->getRow();
            
            $mostPopularVariation = '-';
            if ($popularVariation && $popularVariation->option_name) {
                $mostPopularVariation = trim($popularVariation->option_name, '"');
            }
            
            return $this->response->setJSON([
                'success' => true,
                'product' => $product,
                'order_stats' => [
                    'times_ordered' => (int)$orderStats->times_ordered,
                    'total_units_sold' => (int)$orderStats->total_units_sold,
                    'total_revenue' => (float)$orderStats->total_revenue,
                    'avg_selling_price' => (float)$orderStats->avg_selling_price,
                    'last_sold_formatted' => $lastSoldFormatted,
                    'most_popular_variation' => $mostPopularVariation
                ]
            ]);
            
        } catch (\Exception $e) {
            log_message('error', 'Product statistics error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error loading product statistics: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Inventory management page
     */
    public function index()
    {
        if (!$this->sessionManager->isUserLoggedIn('admin')) {
            return redirect()->to('/admin/login');
        }

        $data = [
            'title' => 'Inventory Management'
        ];

        return view('admin/inventory/index', $data);
    }

    /**
     * Get inventory data for DataTable
     */
    public function getData()
    {
        if (!$this->sessionManager->isUserLoggedIn('admin')) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized']);
        }

        $request = $this->request->getJSON(true);
        $page = $request['page'] ?? 1;
        $category = $request['category'] ?? '';
        $status = $request['status'] ?? '';
        $search = $request['search'] ?? '';

        try {
            $db = \Config\Database::connect();
            
            // First, get basic product info with correct stock calculation
            $builder = $db->table('products p');
            $builder->select('
                p.id,
                p.name,
                p.sku,
                p.description,
                p.price,
                COALESCE(p.cost_price, 0) as cost_price,
                (p.price - COALESCE(p.cost_price, 0)) as profit,
                p.stock,
                CASE 
                    WHEN COUNT(DISTINCT pv.id) > 0 THEN COALESCE(SUM(pvo.stock_adjustment), 0)
                    ELSE p.stock 
                END as total_stock,
                p.image,
                p.category_id,
                c.name as category_name,
                p.updated_at,
                COUNT(DISTINCT pv.id) as variation_count,
                CASE WHEN COUNT(DISTINCT pv.id) > 0 THEN 1 ELSE 0 END as has_variations
            ');
            $builder->join('categories c', 'p.category_id = c.id', 'left');
            $builder->join('product_variations pv', 'p.id = pv.product_id', 'left');
            $builder->join('product_variation_options pvo', 'pv.id = pvo.variation_id', 'left');
            $builder->groupBy('p.id');

            // Apply filters
            if (!empty($category)) {
                $builder->where('p.category_id', $category);
            }

            if (!empty($status)) {
                switch ($status) {
                    case 'low_stock':
                        $builder->having('total_stock <=', 10);
                        break;
                    case 'out_of_stock':
                        $builder->having('total_stock', 0);
                        break;
                    case 'overstock':
                        $builder->having('total_stock >=', 100);
                        break;
                }
            }

            if (!empty($search)) {
                $builder->groupStart()
                    ->like('p.name', $search)
                    ->orLike('c.name', $search)
                    ->groupEnd();
            }

            // Get total count for pagination
            $totalQuery = clone $builder;
            $total = $totalQuery->countAllResults(false);

            // Apply pagination
            $limit = 15;
            $offset = ($page - 1) * $limit;
            $builder->orderBy('total_stock', 'ASC'); // Show low stock first
            $builder->limit($limit, $offset);

            $inventory = $builder->get()->getResultArray();
            
            // Separately get sales data to avoid duplication
            foreach ($inventory as &$item) {
                $salesQuery = $db->query("
                    SELECT 
                        COALESCE(SUM(oi.quantity), 0) as total_sold,
                        COALESCE(SUM(CASE WHEN o.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN oi.quantity END), 0) as sold_this_month
                    FROM order_items oi
                    JOIN orders o ON oi.order_id = o.id AND o.status IN ('completed', 'ready')
                    WHERE oi.product_id = ?
                ", [$item['id']]);
                
                $salesData = $salesQuery->getRow();
                $item['total_sold'] = $salesData->total_sold ?? 0;
                $item['sold_this_month'] = $salesData->sold_this_month ?? 0;
                
                // Calculate other fields
                $item['stock_status'] = $this->getStockStatus($item['total_stock']);
                $item['reorder_needed'] = $item['total_stock'] <= 10;
                $item['value'] = $item['total_stock'] * $item['price'];
                
                // Add proper image URL using helper function
                helper('ProductImage');
                $item['image_url'] = getProductImageUrl($item['image']);
            }

            log_message('info', 'Inventory query executed successfully');
            log_message('info', 'Inventory results count: ' . count($inventory));

            $pagination = [
                'current_page' => $page,
                'total_pages' => ceil($total / $limit),
                'total' => $total,
                'from' => $offset + 1,
                'to' => min($offset + $limit, $total)
            ];

            return $this->response->setJSON([
                'success' => true,
                'inventory' => $inventory,
                'pagination' => $pagination
            ]);

        } catch (\Exception $e) {
            log_message('error', 'Inventory getData error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Database error: ' . $e->getMessage(),
                'inventory' => [],
                'pagination' => ['current_page' => 1, 'total_pages' => 0, 'total' => 0, 'from' => 0, 'to' => 0]
            ]);
        }
    }

    /**
     * Get inventory statistics with profit calculations
     */
    public function getStats()
    {
        if (!$this->sessionManager->isUserLoggedIn('admin')) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized']);
        }

        $db = \Config\Database::connect();

        // Total inventory value using selling price (market value)
        $inventoryValue = $db->query("SELECT SUM(stock * price) as value FROM products")->getRow()->value ?? 0;
        
        // Total cost value (what we paid for the inventory)
        $inventoryCostValue = $db->query("SELECT SUM(stock * COALESCE(cost_price, 0)) as value FROM products")->getRow()->value ?? 0;
        
        // Total potential profit (if all inventory is sold)
        $totalPotentialProfit = $db->query("SELECT SUM(stock * (price - COALESCE(cost_price, 0))) as profit FROM products")->getRow()->profit ?? 0;
        
        // Average profit margin across all products
        $avgProfitMargin = $db->query("
            SELECT AVG(
                CASE 
                    WHEN price > 0 THEN ((price - COALESCE(cost_price, 0)) / price) * 100
                    ELSE 0
                END
            ) as avg_margin 
            FROM products 
            WHERE stock > 0
        ")->getRow()->avg_margin ?? 0;

        // Total products count
        $totalProducts = $db->table('products')->countAllResults();

        // Low stock count
        $lowStockCount = $db->table('products')->where('stock <=', 10)->countAllResults();

        // Out of stock count
        $outOfStockCount = $db->table('products')->where('stock', 0)->countAllResults();

        // Categories count
        $categoriesCount = $db->table('categories')->countAllResults();
        
        // Products with high profit margin (>50%)
        $highProfitCount = $db->query("
            SELECT COUNT(*) as count 
            FROM products 
            WHERE stock > 0 
            AND price > 0 
            AND ((price - COALESCE(cost_price, 0)) / price) * 100 > 50
        ")->getRow()->count ?? 0;
        
        // Products with low/no profit margin (<20%)
        $lowProfitCount = $db->query("
            SELECT COUNT(*) as count 
            FROM products 
            WHERE stock > 0 
            AND price > 0 
            AND ((price - COALESCE(cost_price, 0)) / price) * 100 < 20
        ")->getRow()->count ?? 0;

        // Top selling products this month with profit analysis
        $topSellingQuery = $db->query("
            SELECT 
                p.name,
                p.price,
                COALESCE(p.cost_price, 0) as cost_price,
                (p.price - COALESCE(p.cost_price, 0)) as profit_per_unit,
                CASE 
                    WHEN p.price > 0 THEN ((p.price - COALESCE(p.cost_price, 0)) / p.price) * 100
                    ELSE 0
                END as profit_margin,
                SUM(oi.quantity) as sold,
                SUM(oi.quantity * (p.price - COALESCE(p.cost_price, 0))) as total_profit
            FROM products p
            JOIN order_items oi ON p.id = oi.product_id
            JOIN orders o ON oi.order_id = o.id
            WHERE o.status IN ('completed', 'ready')
            AND o.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            GROUP BY p.id, p.name, p.price, p.cost_price
            ORDER BY sold DESC
            LIMIT 5
        ")->getResultArray();

        return $this->response->setJSON([
            'success' => true,
            'total_products' => $totalProducts,
            'total_value' => number_format($inventoryValue, 2),
            'total_cost_value' => number_format($inventoryCostValue, 2),
            'total_potential_profit' => number_format($totalPotentialProfit, 2),
            'avg_profit_margin' => number_format($avgProfitMargin, 2),
            'low_stock_count' => $lowStockCount,
            'out_of_stock_count' => $outOfStockCount,
            'high_profit_count' => $highProfitCount,
            'low_profit_count' => $lowProfitCount,
            'categories_count' => $categoriesCount,
            'top_selling' => $topSellingQuery
        ]);
    }

    /**
     * Get categories for filter
     */
    public function getCategories()
    {
        if (!$this->sessionManager->isUserLoggedIn('admin')) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized']);
        }

        $db = \Config\Database::connect();
        $categories = $db->table('categories')->select('id, name')->get()->getResultArray();

        return $this->response->setJSON([
            'success' => true,
            'categories' => $categories
        ]);
    }

    /**
     * Update stock for a product (supports both simple and variation-based updates)
     */
    public function updateStock()
    {
        if (!$this->isLoggedIn()) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized access']);
        }

        $request = $this->request->getJSON(true);
        $productId = $request['id'] ?? $this->request->getPost('id');
        
        // Check if product exists
        $product = $this->productModel->find($productId);
        if (!$product) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Product not found'
            ]);
        }

        try {
            // Check if this is a variation-based update
            if (isset($request['variation_stocks']) && is_array($request['variation_stocks'])) {
                // Update variation option stocks
                $db = \Config\Database::connect();
                $db->transStart();
                
                foreach ($request['variation_stocks'] as $optionId => $stock) {
                    if (!is_numeric($stock) || floatval($stock) < 0) {
                        continue; // Skip invalid stock values
                    }
                    
                    $db->table('product_variation_options')
                        ->where('id', $optionId)
                        ->update([
                            'stock_adjustment' => intval($stock),
                            'updated_at' => date('Y-m-d H:i:s')
                        ]);
                }
                
                // Also update base product stock if provided
                if (isset($request['base_stock'])) {
                    $this->productModel->update($productId, [
                        'stock' => intval($request['base_stock']),
                        'updated_at' => date('Y-m-d H:i:s')
                    ]);
                }
                
                $db->transComplete();
                
                if ($db->transStatus() === false) {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Failed to update variation stocks'
                    ]);
                }
                
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Variation stocks updated successfully'
                ]);
            } else {
                // Simple stock update (no variations)
                $newStock = $request['stock'] ?? $this->request->getPost('stock');
                
                // Validate inputs
                if ($newStock === null || $newStock === '') {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Stock quantity is required'
                    ]);
                }
                
                // Validate stock is a non-negative number
                if (!is_numeric($newStock) || floatval($newStock) < 0) {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Stock must be a non-negative number'
                    ]);
                }
                
                $updateData = [
                    'stock' => intval($newStock),
                    'updated_at' => date('Y-m-d H:i:s')
                ];

                $updated = $this->productModel->update($productId, $updateData);
                
                if ($updated) {
                    return $this->response->setJSON([
                        'success' => true,
                        'message' => 'Stock updated successfully',
                        'new_stock' => intval($newStock)
                    ]);
                } else {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Failed to update stock'
                    ]);
                }
            }
        } catch (\Exception $e) {
            log_message('error', 'Stock update error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Failed to update stock: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Get stock history for a product
     */
    public function stockHistory($productId)
    {
        if (!$this->sessionManager->isUserLoggedIn('admin')) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized']);
        }

        $db = \Config\Database::connect();
        
        // Get recent order items for this product (as stock movement history)
        $history = $db->query("
            SELECT 
                'sale' as type,
                oi.quantity,
                o.created_at,
                CONCAT('Order #', o.order_number) as reference,
                s.name as reference_user
            FROM order_items oi
            JOIN orders o ON oi.order_id = o.id
            JOIN students s ON o.student_id = s.id
            WHERE oi.product_id = ?
            AND o.status IN ('completed', 'ready', 'preparing')
            ORDER BY o.created_at DESC
            LIMIT 20
        ", [$productId])->getResultArray();

        return $this->response->setJSON([
            'success' => true,
            'history' => $history
        ]);
    }

    /**
     * Preview bulk stock update from CSV
     */
    public function previewBulkUpdate()
    {
        if (!$this->sessionManager->isUserLoggedIn('admin')) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized']);
        }

        $request = $this->request->getJSON(true);
        $csvData = $request['csv_data'] ?? '';

        if (empty($csvData)) {
            return $this->response->setJSON(['success' => false, 'message' => 'No CSV data provided']);
        }

        $lines = explode("\n", trim($csvData));
        $header = str_getcsv(array_shift($lines));
        
        $preview = [];
        $errors = [];
        
        foreach ($lines as $lineNum => $line) {
            if (empty(trim($line))) continue;
            
            $data = str_getcsv($line);
            if (count($data) < 2) continue;
            
            $productName = trim($data[0]);
            $newStock = trim($data[1]);
            
            // Validate stock quantity
            if (!is_numeric($newStock) || $newStock < 0) {
                $errors[] = "Line " . ($lineNum + 2) . ": Invalid stock quantity '$newStock'";
                continue;
            }
            
            // Find product
            $db = \Config\Database::connect();
            $product = $db->table('products')->where('name', $productName)->get()->getRowArray();
            
            if (!$product) {
            $errors[] = "Line " . ($lineNum + 2) . ": Product '$productName' not found";
            continue;
            }
            
            $preview[] = [
            'product_id' => $product['id'],
            'product_name' => $product['name'],
            'current_stock' => $product['stock'],
            'new_stock' => intval($newStock),
            'difference' => intval($newStock) - $product['stock']
            ];
        }

        return $this->response->setJSON([
            'success' => true,
            'preview' => $preview,
            'errors' => $errors,
            'total_updates' => count($preview)
        ]);
    }

    /**
     * Apply bulk stock update
     */
    public function applyBulkUpdate()
    {
        if (!$this->sessionManager->isUserLoggedIn('admin')) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized']);
        }

        $request = $this->request->getJSON(true);
        $updates = $request['updates'] ?? [];

        if (empty($updates)) {
            return $this->response->setJSON(['success' => false, 'message' => 'No updates provided']);
        }

        $db = \Config\Database::connect();
        $db->transStart();

        $successCount = 0;
        $errors = [];

        try {
            foreach ($updates as $update) {
                $productId = $update['product_id'] ?? null;
                $newStock = $update['new_stock'] ?? null;

                if ($productId && $newStock !== null) {
                    $updated = $db->table('products')
                        ->where('id', $productId)
                        ->update([
                            'stock' => $newStock,
                            'updated_at' => date('Y-m-d H:i:s')
                        ]);
                    
                    if ($updated) {
                        $successCount++;
                    } else {
                        $errors[] = "Failed to update product ID: $productId";
                    }
                }
            }

            $db->transComplete();

            if ($db->transStatus() === false) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Transaction failed',
                    'errors' => $errors
                ]);
            }

            return $this->response->setJSON([
                'success' => true,
                'message' => "Successfully updated $successCount products",
                'updated_count' => $successCount,
                'errors' => $errors
            ]);

        } catch (\Exception $e) {
            $db->transRollback();
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error during bulk update: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Download CSV template for bulk update
     */
    public function downloadTemplate()
    {
        if (!$this->sessionManager->isUserLoggedIn('admin')) {
            return redirect()->to('/admin/login');
        }

        $filename = 'inventory_template.csv';
        
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        
        $output = fopen('php://output', 'w');
        
        // CSV headers
        fputcsv($output, ['Product Name', 'New Stock Quantity']);
        
        // Sample data
        fputcsv($output, ['Sample Product 1', '50']);
        fputcsv($output, ['Sample Product 2', '25']);
        
        fclose($output);
        exit;
    }

    /**
     * Export inventory to CSV
     */
    public function export()
    {
        if (!$this->sessionManager->isUserLoggedIn('admin')) {
            return redirect()->to('/admin/login');
        }

        $category = $this->request->getGet('category') ?? '';
        $status = $this->request->getGet('status') ?? '';
        $search = $this->request->getGet('search') ?? '';

        $db = \Config\Database::connect();
        $builder = $db->table('products p');
        $builder->select('
            p.name,
            p.price,
            p.stock,
            c.name as category_name,
            p.updated_at
        ');
        $builder->join('categories c', 'p.category_id = c.id', 'left');

        // Apply same filters as getData
        if (!empty($category)) $builder->where('p.category_id', $category);
        if (!empty($status)) {
            switch ($status) {
                case 'low_stock':
                    $builder->where('p.stock <=', 10);
                    break;
                case 'out_of_stock':
                    $builder->where('p.stock', 0);
                    break;
                case 'overstock':
                    $builder->where('p.stock >=', 100);
                    break;
            }
        }
        if (!empty($search)) {
            $builder->groupStart()
                ->like('p.name', $search)
                ->orLike('c.name', $search)
                ->groupEnd();
        }

        $inventory = $builder->orderBy('p.stock', 'ASC')->get()->getResultArray();

        // Generate CSV
        $filename = 'inventory_export_' . date('Y-m-d_H-i-s') . '.csv';
        
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        
        $output = fopen('php://output', 'w');
        
        // CSV headers
        fputcsv($output, [
            'Product Name',
            'Category',
            'Stock Quantity',
            'Unit Price',
            'Total Value',
            'Last Updated'
        ]);
        
        // CSV data
        foreach ($inventory as $item) {
            fputcsv($output, [
                $item['name'],
                $item['category_name'] ?? 'Uncategorized',
                $item['stock'],
                '₱' . number_format($item['price'], 2),
                '₱' . number_format($item['stock'] * $item['price'], 2),
                date('M j, Y', strtotime($item['updated_at']))
            ]);
        }
        
        fclose($output);
        exit;
    }

    /**
     * Get stock status
     */
    private function getStockStatus($quantity)
    {
        if ($quantity == 0) {
            return ['label' => 'Out of Stock', 'class' => 'badge-danger'];
        } elseif ($quantity <= 10) {
            return ['label' => 'Low Stock', 'class' => 'badge-warning'];
        } elseif ($quantity >= 100) {
            return ['label' => 'Overstock', 'class' => 'badge-info'];
        } else {
            return ['label' => 'In Stock', 'class' => 'badge-success'];
        }
    }

    /**
     * Category Management - Get categories with product count
     */
    public function categoriesManage()
    {
        if (!$this->isLoggedIn()) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized access']);
        }

        try {
            $categories = $this->categoryModel->getCategoriesWithProductCount();
            
            // Get products for each category for dropdown display
            foreach ($categories as &$category) {
                $products = $this->productModel->where('category_id', $category['id'])
                                              ->select('id, name, sku, price, stock')
                                              ->findAll();
                $category['products'] = $products;
            }
            
            return $this->response->setJSON([
                'success' => true,
                'categories' => $categories
            ]);
        } catch (\Exception $e) {
            log_message('error', 'Categories manage error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Failed to load categories'
            ]);
        }
    }

    /**
     * Category Management - Store new category
     */
    public function categoriesStore()
    {
        if (!$this->isLoggedIn()) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized access']);
        }

        $input = $this->request->getJSON(true);
        $name = trim($input['name'] ?? '');
        $description = trim($input['description'] ?? '');

        if (empty($name)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Category name is required'
            ]);
        }

        // Check if category name already exists
        $existingCategory = $this->categoryModel->where('name', $name)->first();
        if ($existingCategory) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Category name already exists'
            ]);
        }

        try {
            $data = [
                'name' => $name,
                'description' => $description ?: null
            ];

            $categoryId = $this->categoryModel->insert($data);
            if ($categoryId) {
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Category created successfully',
                    'category_id' => $categoryId
                ]);
            } else {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Failed to create category'
                ]);
            }
        } catch (\Exception $e) {
            log_message('error', 'Category store error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Failed to create category: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Category Management - Update category
     */
    public function categoriesUpdate($id)
    {
        if (!$this->isLoggedIn()) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized access']);
        }

        $category = $this->categoryModel->find($id);
        if (!$category) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Category not found'
            ]);
        }

        $input = $this->request->getJSON(true);
        $name = trim($input['name'] ?? '');
        $description = trim($input['description'] ?? '');

        if (empty($name)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Category name is required'
            ]);
        }

        // Check if category name already exists (excluding current category)
        $existingCategory = $this->categoryModel->where('name', $name)->where('id !=', $id)->first();
        if ($existingCategory) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Category name already exists'
            ]);
        }

        try {
            $data = [
                'name' => $name,
                'description' => $description ?: null
            ];

            $updated = $this->categoryModel->update($id, $data);
            if ($updated) {
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Category updated successfully'
                ]);
            } else {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Failed to update category'
                ]);
            }
        } catch (\Exception $e) {
            log_message('error', 'Category update error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Failed to update category: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Category Management - Delete category
     */
    public function categoriesDelete($id)
    {
        if (!$this->isLoggedIn()) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized access']);
        }

        $category = $this->categoryModel->find($id);
        if (!$category) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Category not found'
            ]);
        }

        // Check if category has products
        $productCount = $this->productModel->where('category_id', $id)->countAllResults();
        if ($productCount > 0) {
            return $this->response->setJSON([
                'success' => false,
                'message' => "Cannot delete category because it has {$productCount} product(s). Please move or delete those products first."
            ]);
        }

        try {
            $deleted = $this->categoryModel->delete($id);
            if ($deleted) {
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Category deleted successfully'
                ]);
            } else {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Failed to delete category'
                ]);
            }
        } catch (\Exception $e) {
            log_message('error', 'Category delete error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Failed to delete category: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Get product details for editing
     */
    public function getProduct($id)
    {
        if (!$this->isLoggedIn()) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized access']);
        }

        $product = $this->productModel->find($id);
        if (!$product) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Product not found'
            ]);
        }

        return $this->response->setJSON([
            'success' => true,
            'product' => $product
        ]);
    }

    /**
     * Update product details with enhanced image handling
     */
    public function updateProduct()
    {
        if (!$this->isLoggedIn()) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized access']);
        }

        $input = $this->request->getPost();
        $productId = $input['id'] ?? null;
        
        if (!$productId) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Product ID is required'
            ]);
        }

        $product = $this->productModel->find($productId);
        if (!$product) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Product not found'
            ]);
        }

        // Validate required fields - ONLY PRICING IS REQUIRED
        $name = trim($input['name'] ?? '');
        $description = trim($input['description'] ?? '');
        $categoryId = $input['category_id'] ?? null;
        $cost_price = $input['cost_price'] ?? null;
        $price = $input['price'] ?? null;
        $stock = $input['stock'] ?? null;
        
        // Only cost price and selling price are required
        if ($cost_price === null || $cost_price === '') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Cost price is required'
            ]);
        }
        
        if ($price === null || $price === '') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Selling price is required'
            ]);
        }
        
        // Validate that selling price >= cost price
        if (floatval($price) < floatval($cost_price)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Selling price must be greater than or equal to cost price'
            ]);
        }

        try {
            // Build update data - send all fields to database
            $updateData = [
                'cost_price' => floatval($cost_price),
                'price' => floatval($price),
                'updated_at' => date('Y-m-d H:i:s')
            ];
            
            // Name is NOT NULL in database, so keep existing if empty
            if (!empty($name)) {
                $updateData['name'] = $name;
            }
            
            // Description can be null
            $updateData['description'] = !empty($description) ? $description : null;
            
            // Category can be null
            $updateData['category_id'] = (!empty($categoryId) && $categoryId !== '') ? $categoryId : null;
            
            // Stock - keep existing if not provided
            if ($stock !== null && $stock !== '') {
                $updateData['stock'] = intval($stock);
            }
            
            // Calculate profit dynamically: Profit = Selling Price - Cost Price
            $profit = floatval($price) - floatval($cost_price);
            $updateData['profit'] = $profit;
            
            // Handle image actions (replacements and removals)
            $imageActionsJson = $input['image_actions'] ?? null;
            $imageUploadService = new \App\Services\ImageUploadService();
            $processedImages = [];
            
            if ($imageActionsJson) {
                $imageActions = json_decode($imageActionsJson, true);
                
                foreach ($imageActions as $action) {
                    if ($action['action'] === 'remove') {
                        // Delete the image file
                        $imageUploadService->deleteImage($action['filename']);
                        
                        if ($action['type'] === 'main') {
                            $updateData['image'] = null;
                        } else {
                            // Remove from additional images
                            $currentImages = [];
                            if (!empty($product['images'])) {
                                try {
                                    $currentImages = json_decode($product['images'], true) ?: [];
                                } catch (\Exception $e) {
                                    $currentImages = [];
                                }
                            }
                            
                            $currentImages = array_filter($currentImages, function($img) use ($action) {
                                return $img !== $action['filename'];
                            });
                            
                            $updateData['images'] = json_encode(array_values($currentImages));
                        }
                    } elseif ($action['action'] === 'replace') {
                        // Handle replacement
                        $replacementFile = $this->request->getFile("replacement_image_{$action['index']}");
                        
                        if ($replacementFile && $replacementFile->isValid()) {
                            // Delete old image
                            $imageUploadService->deleteImage($action['original_filename']);
                            
                            // Upload new image
                            $uploadResult = $imageUploadService->uploadSingleImage($replacementFile);
                            
                            if ($uploadResult['success']) {
                                if ($action['type'] === 'main') {
                                    $updateData['image'] = $uploadResult['filename'];
                                } else {
                                    // Replace in additional images
                                    $currentImages = [];
                                    if (!empty($product['images'])) {
                                        try {
                                            $currentImages = json_decode($product['images'], true) ?: [];
                                        } catch (\Exception $e) {
                                            $currentImages = [];
                                        }
                                    }
                                    
                                    // Replace the specific image
                                    for ($i = 0; $i < count($currentImages); $i++) {
                                        if ($currentImages[$i] === $action['original_filename']) {
                                            $currentImages[$i] = $uploadResult['filename'];
                                            break;
                                        }
                                    }
                                    
                                    $updateData['images'] = json_encode($currentImages);
                                }
                                
                                $processedImages[] = $uploadResult['filename'];
                            }
                        }
                    }
                }
            }
            
            // Handle new image uploads if present
            $newImages = [];
            if ($this->request->getFileMultiple('new_images')) {
                // Get existing images
                $existingImages = [];
                if (!empty($updateData['image'])) {
                    $existingImages[] = $updateData['image'];
                } elseif (!empty($product['image'])) {
                    $existingImages[] = $product['image'];
                }
                
                if (isset($updateData['images'])) {
                    try {
                        $additionalImages = json_decode($updateData['images'], true) ?: [];
                        $existingImages = array_merge($existingImages, $additionalImages);
                    } catch (\Exception $e) {
                        // Continue with current existing images
                    }
                } elseif (!empty($product['images'])) {
                    try {
                        $additionalImages = json_decode($product['images'], true) ?: [];
                        $existingImages = array_merge($existingImages, $additionalImages);
                    } catch (\Exception $e) {
                        // Continue with current existing images
                    }
                }
                
                // Upload new images
                $uploadResult = $imageUploadService->uploadMultipleImages(
                    $this->request->getFileMultiple('new_images'),
                    $existingImages
                );
                
                if ($uploadResult['success'] || $uploadResult['success'] === 'partial') {
                    $newImages = $uploadResult['uploaded_files'];
                    
                    // Update main image if this is the first image and no main image exists
                    if (empty($updateData['image']) && empty($product['image']) && !empty($newImages)) {
                        $updateData['image'] = $newImages[0];
                        array_shift($newImages); // Remove first image from additional images
                    }
                    
                    // Update additional images
                    if (!empty($newImages)) {
                        $currentAdditionalImages = [];
                        if (isset($updateData['images'])) {
                            try {
                                $currentAdditionalImages = json_decode($updateData['images'], true) ?: [];
                            } catch (\Exception $e) {
                                $currentAdditionalImages = [];
                            }
                        } elseif (!empty($product['images'])) {
                            try {
                                $currentAdditionalImages = json_decode($product['images'], true) ?: [];
                            } catch (\Exception $e) {
                                $currentAdditionalImages = [];
                            }
                        }
                        
                        $allAdditionalImages = array_merge($currentAdditionalImages, $newImages);
                        $updateData['images'] = json_encode($allAdditionalImages);
                    }
                }
            }

            $updated = $this->productModel->update($productId, $updateData);
            
            if ($updated) {
                $totalProcessed = count($processedImages) + count($newImages);
                $message = 'Product updated successfully';
                if ($totalProcessed > 0) {
                    $message .= " with {$totalProcessed} image(s) processed";
                }
                
                return $this->response->setJSON([
                    'success' => true,
                    'message' => $message,
                    'profit' => $profit,
                    'images_processed' => $totalProcessed
                ]);
            } else {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Failed to update product'
                ]);
            }
        } catch (\Exception $e) {
            log_message('error', 'Product update error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Failed to update product: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Check if product has active orders before deletion
     */
    public function checkProductOrders($productId)
    {
        if (!$this->isLoggedIn()) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized access']);
        }

        if (!$productId) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Product ID is required'
            ]);
        }

        try {
            // Load order model
            $orderModel = new \App\Models\OrderModel();
            
            // Check for active orders (not completed or cancelled)
            $activeStatuses = ['pending', 'ready_for_pickup', 'processing', 'confirmed'];
            
            $builder = $orderModel->builder();
            $builder->join('order_items oi', 'orders.id = oi.order_id')
                   ->where('oi.product_id', $productId)
                   ->whereIn('orders.status', $activeStatuses);
            
            $activeOrders = $builder->get()->getResultArray();
            $activeOrderCount = count($activeOrders);
            
            if ($activeOrderCount > 0) {
                // Format order details for display
                $orderDetails = [];
                foreach ($activeOrders as $order) {
                    $orderDetails[] = [
                        'id' => $order['id'],
                        'status' => ucfirst(str_replace('_', ' ', $order['status'])),
                        'created_at' => date('M j, Y', strtotime($order['created_at']))
                    ];
                }
                
                return $this->response->setJSON([
                    'success' => true,
                    'has_active_orders' => true,
                    'active_order_count' => $activeOrderCount,
                    'order_details' => $orderDetails
                ]);
            } else {
                return $this->response->setJSON([
                    'success' => true,
                    'has_active_orders' => false,
                    'active_order_count' => 0
                ]);
            }
        } catch (\Exception $e) {
            log_message('error', 'Order check error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Failed to check product orders: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Delete product from inventory
     */
    public function delete($id)
    {
        if (!$this->isLoggedIn()) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized access']);
        }

        $product = $this->productModel->find($id);
        if (!$product) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Product not found'
            ]);
        }

        try {
            $deleted = $this->productModel->delete($id);
            if ($deleted) {
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Product deleted successfully'
                ]);
            } else {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Failed to delete product'
                ]);
            }
        } catch (\Exception $e) {
            log_message('error', 'Product delete error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Failed to delete product: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Store new product from inventory interface with profit calculations
     * OPTIMIZED: Now handles variation options with individual pricing during creation
     */
    public function store()
    {
        if (!$this->isLoggedIn()) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized access']);
        }

        // Handle multipart form data for file uploads - UPDATED VERSION
        $input = $this->request->getPost();
        
        // TEST: Force immediate return to verify cache is cleared
        log_message('error', 'CACHE TEST: Store method called at ' . date('Y-m-d H:i:s'));
        
        // Log the incoming data for debugging
        log_message('debug', 'Store method - POST data: ' . json_encode($input));
        log_message('debug', 'Store method - FILES data: ' . json_encode($_FILES));
        
        // Check if variations are enabled
        $hasVariations = isset($input['has_variations']) && $input['has_variations'] === 'on';
        $variationOptionsJson = $input['variation_options_data'] ?? '[]';
        $variationOptions = json_decode($variationOptionsJson, true) ?: [];
        
        // Validate required fields
        $name = trim($input['name'] ?? '');
        $description = trim($input['description'] ?? '');
        $categoryId = $input['category_id'] ?? null;
        $sellingPrice = floatval($input['price'] ?? 0);
        $costPrice = floatval($input['cost_price'] ?? 0);
        $stock = intval($input['stock'] ?? 0);
        $sku = trim($input['sku'] ?? '');
        
        // If variations are enabled, validate variation options instead of base price
        if ($hasVariations) {
            if (empty($variationOptions)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'At least one variation option with pricing is required when variations are enabled'
                ]);
            }
            
            // Validate each option has a selling price
            foreach ($variationOptions as $index => $opt) {
                if (empty($opt['name'])) {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Option name is required for all variation options'
                    ]);
                }
                if (empty($opt['selling_price']) || floatval($opt['selling_price']) <= 0) {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => "Selling price is required for option: {$opt['name']}"
                    ]);
                }
            }
            
            // Set base price to the first option's selling price (for display purposes)
            $sellingPrice = floatval($variationOptions[0]['selling_price']);
            $costPrice = floatval($variationOptions[0]['cost_price'] ?? 0);
        } else {
            // Standard validation for non-variation products
            if (empty($name) || empty($description) || !$categoryId || $sellingPrice <= 0 || $stock < 0) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'All required fields must be filled and valid'
                ]);
            }
        }
        
        // Basic validation for both types
        if (empty($name) || empty($description) || !$categoryId) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Product name, description, and category are required'
            ]);
        }
        
        // Generate SKU if not provided
        if (empty($sku)) {
            $sku = 'PRD-' . strtoupper(substr($name, 0, 3)) . '-' . date('YmdHis');
        }
        
        // Calculate basic profit using the formula: Profit = Selling Price - Cost
        $profit = $sellingPrice - $costPrice;
        
        try {
            // Handle multiple image uploads using ImageUploadService
            $imageName = null;
            $additionalImages = [];
            $imageFiles = $this->request->getFileMultiple('images');
            
            if ($imageFiles && !empty($imageFiles)) {
                // Filter out empty files
                $validFiles = array_filter($imageFiles, function($file) {
                    return $file && $file->isValid() && $file->getError() !== UPLOAD_ERR_NO_FILE;
                });
                
                if (!empty($validFiles)) {
                    $imageUploadService = new \App\Services\ImageUploadService();
                    $uploadResult = $imageUploadService->uploadMultipleImages($validFiles);
                    
                    if ($uploadResult['success'] || $uploadResult['success'] === 'partial') {
                        $uploadedFiles = $uploadResult['uploaded_files'];
                        
                        if (!empty($uploadedFiles)) {
                            // Set first image as main image
                            $imageName = $uploadedFiles[0];
                            
                            // Store additional images as JSON if there are more than 1
                            if (count($uploadedFiles) > 1) {
                                $additionalImages = array_slice($uploadedFiles, 1);
                            }
                            
                            log_message('info', 'Multiple images uploaded successfully: ' . implode(', ', $uploadedFiles));
                        }
                    } else {
                        log_message('error', 'Image upload failed: ' . implode(', ', $uploadResult['errors']));
                    }
                }
            }
            
            $data = [
                'name' => $name,
                'description' => $description,
                'category_id' => $categoryId,
                'price' => $sellingPrice,
                'cost_price' => $costPrice,
                'profit' => $profit,
                'stock' => $hasVariations ? 0 : $stock, // If variations enabled, stock is per-option
                'sku' => $sku,
                'image' => $imageName,
                'images' => !empty($additionalImages) ? json_encode($additionalImages) : null,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ];
            
            $productId = $this->productModel->insert($data);
            
            if ($productId) {
                // Handle variation types and options if provided
                $variationsCreated = 0;
                $optionsCreated = 0;
                $variationTypesJson = $input['variation_types'] ?? '';
                
                if (!empty($variationTypesJson)) {
                    try {
                        $variationTypes = json_decode($variationTypesJson, true);
                        
                        if (is_array($variationTypes) && !empty($variationTypes)) {
                            $sortOrder = 0;
                            $adminId = session()->get('admin_id');
                            
                            foreach ($variationTypes as $variationType) {
                                $variationData = [
                                    'product_id' => $productId,
                                    'variation_name' => trim($variationType),
                                    'is_required' => 1, // All variations are required by default
                                    'sort_order' => $sortOrder++
                                ];
                                
                                if ($adminId) {
                                    $variationData['created_by'] = $adminId;
                                }
                                
                                $variationId = $this->productVariationModel->insert($variationData);
                                
                                if ($variationId) {
                                    $variationsCreated++;
                                    
                                    // Now add the variation options with pricing
                                    if (!empty($variationOptions) && $hasVariations) {
                                        $optionSortOrder = 0;
                                        foreach ($variationOptions as $opt) {
                                            $optionData = [
                                                'variation_id' => $variationId,
                                                'option_name' => trim($opt['name']),
                                                'cost_price' => floatval($opt['cost_price'] ?? 0),
                                                'selling_price' => floatval($opt['selling_price'] ?? 0),
                                                'price_adjustment' => floatval($opt['selling_price'] ?? 0), // For backward compatibility
                                                'stock_adjustment' => intval($opt['stock'] ?? 0),
                                                'sort_order' => $optionSortOrder++,
                                                'is_active' => 1
                                            ];
                                            
                                            if ($adminId) {
                                                $optionData['created_by'] = $adminId;
                                            }
                                            
                                            if ($this->productVariationOptionModel->insert($optionData)) {
                                                $optionsCreated++;
                                            }
                                        }
                                    }
                                }
                            }
                            
                            log_message('info', "Created {$variationsCreated} variation types and {$optionsCreated} options for product ID: {$productId}");
                        }
                    } catch (\Exception $e) {
                        log_message('error', 'Failed to parse variation types: ' . $e->getMessage());
                    }
                }
                
                $imageCount = ($imageName ? 1 : 0) + count($additionalImages);
                $imageMessage = $imageCount > 0 ? " with {$imageCount} image(s)" : '';
                $variationMessage = $variationsCreated > 0 ? " and {$variationsCreated} variation type(s)" : '';
                $optionsMessage = $optionsCreated > 0 ? " ({$optionsCreated} options)" : '';
                
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Product created successfully' . $imageMessage . $variationMessage . $optionsMessage . '!',
                    'product_id' => $productId,
                    'profit' => $profit,
                    'images_uploaded' => $imageCount,
                    'variations_created' => $variationsCreated,
                    'options_created' => $optionsCreated
                ]);
            } else {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Failed to create product'
                ]);
            }
        } catch (\Exception $e) {
            log_message('error', 'Product store error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Failed to create product: ' . $e->getMessage()
            ]);
        }
    }

    // ========================
    // PRODUCT VARIATIONS MANAGEMENT
    // ========================

    
    /**
     * Get product variations with options
     */
    public function getVariations($productId)
    {
        if (!$this->sessionManager->isUserLoggedIn('admin')) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized']);
        }

        try {
            $variations = $this->productVariationModel->getProductVariationsWithOptions($productId);
            
            return $this->response->setJSON([
                'success' => true,
                'variations' => $variations
            ]);
        } catch (\Exception $e) {
            log_message('error', 'Get variations error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Failed to load variations'
            ]);
        }
    }
    
    /**
     * Store new variation type
     */
    public function storeVariation()
    {
        if (!$this->sessionManager->isUserLoggedIn('admin')) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized']);
        }

        $input = $this->request->getJSON(true);
        
        try {
            $data = [
                'product_id' => $input['product_id'],
                'variation_name' => $input['variation_name'],
                'is_required' => $input['is_required'] ?? 0,
                'sort_order' => $input['sort_order'] ?? 0,
                'created_by' => session()->get('admin_id')
            ];
            
            if ($this->productVariationModel->insert($data)) {
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Variation type added successfully'
                ]);
            } else {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Failed to add variation type',
                    'errors' => $this->productVariationModel->errors()
                ]);
            }
        } catch (\Exception $e) {
            log_message('error', 'Store variation error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Failed to add variation type'
            ]);
        }
    }
    
    /**
     * Delete variation
     */
    public function deleteVariation($variationId)
    {
        if (!$this->sessionManager->isUserLoggedIn('admin')) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized']);
        }

        try {
            if ($this->productVariationModel->deleteVariationWithOptions($variationId)) {
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Variation deleted successfully'
                ]);
            } else {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Failed to delete variation'
                ]);
            }
        } catch (\Exception $e) {
            log_message('error', 'Delete variation error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Failed to delete variation'
            ]);
        }
    }
    
    /**
     * Store variation option
     */
    public function storeVariationOption()
    {
        if (!$this->sessionManager->isUserLoggedIn('admin')) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized']);
        }

        $input = $this->request->getJSON(true);
        
        try {
            // Get admin ID safely
            $adminId = session()->get('admin_id');
            
            // Get the product's cost_price to initialize the variation's cost_price
            // This ensures new variations inherit the product's cost for accurate profit calculations
            $variationId = $input['variation_id'];
            $variation = $this->productVariationModel->find($variationId);
            
            $defaultCostPrice = 0;
            if ($variation && !empty($variation['product_id'])) {
                $product = $this->productModel->find($variation['product_id']);
                if ($product && isset($product['cost_price'])) {
                    $defaultCostPrice = (float) $product['cost_price'];
                }
            }
            
            $data = [
                'variation_id' => $variationId,
                'option_name' => $input['option_name'],
                'price_adjustment' => 0, // All products same price regardless of variation
                'cost_price' => $defaultCostPrice, // Initialize with product's cost_price for accurate profit tracking
                'stock_adjustment' => 0, // No stock adjustment by default
                'sort_order' => $input['sort_order'] ?? 0,
                'is_active' => 1
            ];
            
            // Only add created_by if admin_id exists
            if ($adminId) {
                $data['created_by'] = $adminId;
            }
            
            // Log the data being inserted for debugging
            log_message('debug', 'Attempting to insert variation option: ' . json_encode($data));
            
            if ($this->productVariationOptionModel->insert($data)) {
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Option added successfully'
                ]);
            } else {
                $errors = $this->productVariationOptionModel->errors();
                log_message('error', 'Validation errors: ' . json_encode($errors));
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Failed to add option',
                    'errors' => $errors
                ]);
            }
        } catch (\Exception $e) {
            log_message('error', 'Store variation option error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Failed to add option: ' . $e->getMessage()
            ]);
        }
    }
    
    /**
     * Delete variation option
     */
    public function deleteVariationOption($optionId)
    {
        if (!$this->sessionManager->isUserLoggedIn('admin')) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized']);
        }

        try {
            if ($this->productVariationOptionModel->delete($optionId)) {
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Option deleted successfully'
                ]);
            } else {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Failed to delete option'
                ]);
            }
        } catch (\Exception $e) {
            log_message('error', 'Delete variation option error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Failed to delete option'
            ]);
        }
    }
    
    /**
     * Update variation option stock
     */
    public function updateVariationStock($optionId)
    {
        if (!$this->sessionManager->isUserLoggedIn('admin')) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized']);
        }

        $input = $this->request->getJSON(true);
        $stockAdjustment = $input['stock_adjustment'] ?? null;
        
        if ($stockAdjustment === null || $stockAdjustment < 0) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Stock must be a non-negative number'
            ]);
        }

        try {
            $adminId = session()->get('admin_id');
            
            $data = [
                'stock_adjustment' => (int)$stockAdjustment
            ];
            
            if ($adminId) {
                $data['updated_by'] = $adminId;
            }
            
            if ($this->productVariationOptionModel->update($optionId, $data)) {
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Stock updated successfully'
                ]);
            } else {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Failed to update stock'
                ]);
            }
        } catch (\Exception $e) {
            log_message('error', 'Update variation stock error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Failed to update stock: ' . $e->getMessage()
            ]);
        }
    }
    
    /**
     * Update variation option price adjustment
     */
    public function updateVariationPrice($optionId)
    {
        if (!$this->sessionManager->isUserLoggedIn('admin')) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized']);
        }

        $input = $this->request->getJSON(true);
        $priceAdjustment = $input['price_adjustment'] ?? null;
        
        if ($priceAdjustment === null) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Price adjustment is required'
            ]);
        }

        try {
            $adminId = session()->get('admin_id');
            
            $data = [
                'price_adjustment' => (float)$priceAdjustment
            ];
            
            if ($adminId) {
                $data['updated_by'] = $adminId;
            }
            
            if ($this->productVariationOptionModel->update($optionId, $data)) {
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Price adjustment updated successfully'
                ]);
            } else {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Failed to update price adjustment'
                ]);
            }
        } catch (\Exception $e) {
            log_message('error', 'Update variation price error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Failed to update price: ' . $e->getMessage()
            ]);
        }
    }
    
    /**
     * Update variation option cost price
     */
    public function updateVariationCostPrice($optionId)
    {
        if (!$this->sessionManager->isUserLoggedIn('admin')) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized']);
        }

        $input = $this->request->getJSON(true);
        $costPrice = $input['cost_price'] ?? null;
        
        if ($costPrice === null) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Cost price is required'
            ]);
        }

        try {
            $adminId = session()->get('admin_id');
            
            $data = [
                'cost_price' => (float)$costPrice
            ];
            
            if ($adminId) {
                $data['updated_by'] = $adminId;
            }
            
            if ($this->productVariationOptionModel->update($optionId, $data)) {
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Cost price updated successfully'
                ]);
            } else {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Failed to update cost price'
                ]);
            }
        } catch (\Exception $e) {
            log_message('error', 'Update variation cost price error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Failed to update cost price: ' . $e->getMessage()
            ]);
        }
    }
    
    /**
     * Update variation option selling price
     */
    public function updateVariationSellingPrice($optionId)
    {
        if (!$this->sessionManager->isUserLoggedIn('admin')) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized']);
        }

        $input = $this->request->getJSON(true);
        $sellingPrice = $input['selling_price'] ?? null;
        
        if ($sellingPrice === null) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Selling price is required'
            ]);
        }

        try {
            $adminId = session()->get('admin_id');
            
            $data = [
                'selling_price' => (float)$sellingPrice
            ];
            
            if ($adminId) {
                $data['updated_by'] = $adminId;
            }
            
            if ($this->productVariationOptionModel->update($optionId, $data)) {
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Selling price updated successfully'
                ]);
            } else {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Failed to update selling price'
                ]);
            }
        } catch (\Exception $e) {
            log_message('error', 'Update variation selling price error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Failed to update selling price: ' . $e->getMessage()
            ]);
        }
    }
    
    /**
     * Get comprehensive product statistics with variation sales data
     * Provides adaptive pricing, per-variation sales, and meaningful metrics
     */
    public function statistics($productId)
    {
        if (!$this->sessionManager->isUserLoggedIn('admin')) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized']);
        }

        try {
            $db = \Config\Database::connect();
            
            // 1. Get product base information
            $product = $db->table('products p')
                ->select('p.id, p.name, p.sku, p.description, p.price as base_price, p.cost_price, p.stock, p.profit_margin, c.name as category_name')
                ->join('categories c', 'p.category_id = c.id', 'left')
                ->where('p.id', $productId)
                ->get()->getRowArray();
            
            if (!$product) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Product not found'
                ]);
            }
            
            // 2. Get all variation options with pricing and profit calculations
            $variations = $db->query("
                SELECT 
                    pv.id as variation_id,
                    pv.variation_name,
                    pvo.id as option_id,
                    pvo.option_name,
                    pvo.price_adjustment,
                    pvo.stock_adjustment,
                    pvo.is_active,
                    p.price as base_price,
                    p.cost_price,
                    (p.price + pvo.price_adjustment) as final_price,
                    ((p.price + pvo.price_adjustment) - p.cost_price) as profit_per_unit,
                    CASE 
                        WHEN (p.price + pvo.price_adjustment) > 0 
                        THEN (((p.price + pvo.price_adjustment) - p.cost_price) / (p.price + pvo.price_adjustment)) * 100
                        ELSE 0
                    END as profit_margin_percent
                FROM product_variation_options pvo
                JOIN product_variations pv ON pvo.variation_id = pv.id
                JOIN products p ON pv.product_id = p.id
                WHERE p.id = ?
                  AND pvo.is_active = 1
                ORDER BY pv.sort_order, pv.id, pvo.sort_order
            ", [$productId])->getResultArray();
            
            // 3. Calculate price range for adaptive display
            $priceRange = null;
            $profitRange = null;
            if (!empty($variations)) {
                $prices = array_column($variations, 'final_price');
                $profits = array_column($variations, 'profit_per_unit');
                $minPrice = min($prices);
                $maxPrice = max($prices);
                $minProfit = min($profits);
                $maxProfit = max($profits);
                
                if (abs($minPrice - $maxPrice) < 0.01) { // Same price
                    $priceRange = '₱' . number_format($minPrice, 2);
                } else {
                    $priceRange = '₱' . number_format($minPrice, 2) . ' - ₱' . number_format($maxPrice, 2);
                }
                
                if (abs($minProfit - $maxProfit) < 0.01) { // Same profit
                    $profitRange = '₱' . number_format($minProfit, 2);
                } else {
                    $profitRange = '₱' . number_format($minProfit, 2) . ' - ₱' . number_format($maxProfit, 2);
                }
            } else {
                $priceRange = '₱' . number_format($product['base_price'], 2);
                $baseProfit = $product['base_price'] - $product['cost_price'];
                $profitRange = '₱' . number_format($baseProfit, 2);
            }
            
            // 4. Get overall order statistics for this product
            $orderStats = $db->query("
                SELECT 
                    COUNT(DISTINCT oi.order_id) as times_ordered,
                    SUM(oi.quantity) as total_units_sold,
                    SUM(oi.quantity * oi.price) as total_revenue,
                    AVG(oi.price) as avg_selling_price,
                    MAX(o.created_at) as last_sold_date
                FROM order_items oi
                JOIN orders o ON oi.order_id = o.id
                WHERE oi.product_id = ?
                  AND o.status IN ('completed', 'ready')
            ", [$productId])->getRowArray();
            
            // 5. Get per-variation sales statistics using JSON extraction
            $variationSalesRaw = $db->query("
                SELECT 
                    JSON_EXTRACT(oi.selected_variations, '$[0].option_id') as option_id_json,
                    JSON_EXTRACT(oi.selected_variations, '$[0].option_name') as option_name_json,
                    SUM(oi.quantity) as units_sold,
                    COUNT(DISTINCT oi.order_id) as times_ordered,
                    SUM(oi.quantity * oi.price) as revenue,
                    AVG(oi.price) as avg_price
                FROM order_items oi
                JOIN orders o ON oi.order_id = o.id
                WHERE oi.product_id = ?
                  AND o.status IN ('completed', 'ready')
                  AND oi.selected_variations IS NOT NULL
                  AND oi.selected_variations != '[]'
                  AND oi.selected_variations != ''
                GROUP BY JSON_EXTRACT(oi.selected_variations, '$[0].option_id')
            ", [$productId])->getResultArray();
            
            // 6. Parse and map variation sales data to option IDs
            $variationSalesMap = [];
            foreach ($variationSalesRaw as $sale) {
                // Remove quotes from JSON_EXTRACT results
                $optionId = (int)str_replace('"', '', $sale['option_id_json']);
                $variationSalesMap[$optionId] = [
                    'units_sold' => (int)$sale['units_sold'],
                    'times_ordered' => (int)$sale['times_ordered'],
                    'revenue' => (float)$sale['revenue'],
                    'avg_price' => (float)$sale['avg_price']
                ];
            }
            
            // 7. Enrich variations with sales data
            foreach ($variations as &$variation) {
                $optionId = $variation['option_id'];
                if (isset($variationSalesMap[$optionId])) {
                    $variation['units_sold'] = $variationSalesMap[$optionId]['units_sold'];
                    $variation['times_ordered'] = $variationSalesMap[$optionId]['times_ordered'];
                    $variation['revenue'] = $variationSalesMap[$optionId]['revenue'];
                    $variation['avg_price'] = $variationSalesMap[$optionId]['avg_price'];
                } else {
                    $variation['units_sold'] = 0;
                    $variation['times_ordered'] = 0;
                    $variation['revenue'] = 0;
                    $variation['avg_price'] = 0;
                }
            }
            
            // 8. Find most popular variation
            $mostPopular = null;
            if (!empty($variations)) {
                $sorted = $variations;
                usort($sorted, function($a, $b) {
                    return $b['units_sold'] - $a['units_sold'];
                });
                if ($sorted[0]['units_sold'] > 0) {
                    $mostPopular = $sorted[0]['variation_name'] . ': ' . $sorted[0]['option_name'];
                }
            }
            
            // 9. Format last sold date
            $lastSoldFormatted = null;
            if (!empty($orderStats['last_sold_date'])) {
                $lastSold = strtotime($orderStats['last_sold_date']);
                $now = time();
                $diffDays = floor(($now - $lastSold) / (60 * 60 * 24));
                
                if ($diffDays === 0) {
                    $lastSoldFormatted = 'Today';
                } elseif ($diffDays === 1) {
                    $lastSoldFormatted = 'Yesterday';
                } elseif ($diffDays < 7) {
                    $lastSoldFormatted = $diffDays . ' days ago';
                } elseif ($diffDays < 30) {
                    $weeks = floor($diffDays / 7);
                    $lastSoldFormatted = $weeks . ' week' . ($weeks > 1 ? 's' : '') . ' ago';
                } else {
                    $lastSoldFormatted = date('M j, Y', $lastSold);
                }
            } else {
                $lastSoldFormatted = 'Never sold';
            }
            
            // 10. Return comprehensive statistics
            return $this->response->setJSON([
                'success' => true,
                'product' => $product,
                'price_range' => $priceRange,
                'profit_range' => $profitRange,
                'has_variations' => !empty($variations),
                'variations' => $variations,
                'order_stats' => [
                    'times_ordered' => (int)($orderStats['times_ordered'] ?? 0),
                    'total_units_sold' => (int)($orderStats['total_units_sold'] ?? 0),
                    'total_revenue' => (float)($orderStats['total_revenue'] ?? 0),
                    'avg_selling_price' => (float)($orderStats['avg_selling_price'] ?? 0),
                    'most_popular_variation' => $mostPopular,
                    'last_sold_date' => $orderStats['last_sold_date'] ?? null,
                    'last_sold_formatted' => $lastSoldFormatted
                ]
            ]);
            
        } catch (\Exception $e) {
            log_message('error', 'Product statistics error: ' . $e->getMessage());
            log_message('error', 'Stack trace: ' . $e->getTraceAsString());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Failed to load product statistics: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Check if user is logged in
     */
    private function isLoggedIn(): bool
    {
        return session()->get('admin_logged_in') && session()->get('admin_id');
    }
}