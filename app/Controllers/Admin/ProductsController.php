<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\ProductModel;
use App\Models\CategoryModel;
use App\Services\ImageUploadService;
use App\Services\NotificationService;

class ProductsController extends BaseController
{
    protected $productModel;
    protected $categoryModel;
    protected $imageUploadService;
    protected $notificationService;

    public function __construct()
    {
        $this->productModel = new ProductModel();
        $this->categoryModel = new CategoryModel();
        $this->imageUploadService = new ImageUploadService();
        $this->notificationService = new NotificationService();
    }

    /**
     * Products management page
     */
    public function index()
    {
        if (!session()->get('admin_logged_in')) {
            return redirect()->to('/admin/login');
        }

        $data = [
            'title' => 'Product Management'
        ];

        return view('admin/products/index', $data);
    }

    /**
     * Get products data for DataTable (status filtering removed)
     */
    public function getData()
    {
        if (!session()->get('admin_logged_in')) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized']);
        }

        // Handle both POST JSON and GET query parameters
        if ($this->request->getMethod() === 'POST') {
            $request = $this->request->getJSON(true) ?? [];
        } else {
            $request = $this->request->getGet() ?? [];
        }
        
        $page = $request['page'] ?? 1;
        $category = $request['category'] ?? '';
        $search = $request['search'] ?? '';
        $stock = $request['stock'] ?? '';

        $db = \Config\Database::connect();
        $builder = $db->table('products p');
        
        // Simplified query without status column references
        $builder->select('
            p.id,
            p.name,
            p.sku,
            p.description,
            p.price,
            p.cost_price,
            p.stock,
            p.image,
            p.category_id,
            p.created_at,
            c.name as category_name,
            COALESCE(SUM(oi.quantity), 0) as total_sold,
            COALESCE(SUM(oi.quantity * oi.price), 0) as total_revenue
        ');
        
        $builder->join('categories c', 'p.category_id = c.id', 'left');
        $builder->join('order_items oi', 'p.id = oi.product_id', 'left');
        $builder->join('orders o', 'oi.order_id = o.id AND o.status IN ("completed", "ready")', 'left');
        
        // Simple GROUP BY clause without status
        $builder->groupBy('p.id, p.name, p.sku, p.description, p.price, p.cost_price, p.stock, p.image, p.category_id, p.created_at, c.name');

        // Apply filters (status filtering removed)
        if (!empty($category)) {
            $builder->where('p.category_id', $category);
        }
        
        if (!empty($stock)) {
            if ($stock === 'low') {
                $builder->where('p.stock <=', 10);
            } elseif ($stock === 'out') {
                $builder->where('p.stock', 0);
            } elseif ($stock === 'normal') {
                $builder->where('p.stock >', 10);
            }
        }

        if (!empty($search)) {
            $builder->groupStart()
                ->like('p.name', $search)
                ->orLike('p.sku', $search)
                ->orLike('p.description', $search)
                ->orLike('c.name', $search)
                ->groupEnd();
        }

        // Get total count for pagination
        $totalQuery = clone $builder;
        $total = $totalQuery->countAllResults(false);

        // Apply pagination
        $limit = 10;
        $offset = ($page - 1) * $limit;
        $builder->orderBy('p.created_at', 'DESC');
        $builder->limit($limit, $offset);

        $products = $builder->get()->getResultArray();

        // Calculate derived fields after query
        foreach ($products as $key => &$product) {
            // Calculate profit metrics
            $costPrice = $product['cost_price'] ?? 0;
            $price = $product['price'] ?? 0;
            $product['profit_per_unit'] = $price - $costPrice;
            
            if ($costPrice > 0) {
                $product['profit_margin_percent'] = (($price - $costPrice) / $costPrice) * 100;
            } else {
                $product['profit_margin_percent'] = 0;
            }
            
            // Calculate total cost and profit
            $totalSold = $product['total_sold'] ?? 0;
            $totalRevenue = $product['total_revenue'] ?? 0;
            $product['total_cost'] = $totalSold * $costPrice;
            $product['total_profit'] = $totalRevenue - $product['total_cost'];
            
            // Format currency values
            $product['formatted_price'] = '₱' . number_format($product['price'], 2);
            $product['formatted_cost_price'] = '₱' . number_format($costPrice, 2);
            $product['formatted_profit_per_unit'] = '₱' . number_format($product['profit_per_unit'], 2);
            $product['formatted_total_revenue'] = '₱' . number_format($totalRevenue, 2);
            $product['formatted_total_cost'] = '₱' . number_format($product['total_cost'], 2);
            $product['formatted_total_profit'] = '₱' . number_format($product['total_profit'], 2);
            
            // Stock status
            $product['stock_status'] = $this->getStockStatus($product['stock']);
            
            // Round profit margin
            $product['profit_margin_percent'] = round($product['profit_margin_percent'], 2);
            
            // Profit status for color coding
            if ($product['profit_margin_percent'] >= 50) {
                $product['profit_status'] = ['status' => 'High Profit', 'class' => 'text-success'];
            } elseif ($product['profit_margin_percent'] >= 20) {
                $product['profit_status'] = ['status' => 'Good Profit', 'class' => 'text-info'];
            } elseif ($product['profit_margin_percent'] > 0) {
                $product['profit_status'] = ['status' => 'Low Profit', 'class' => 'text-warning'];
            } else {
                $product['profit_status'] = ['status' => 'No Profit/Loss', 'class' => 'text-danger'];
            }
        }
        
        // Reset array keys after potential filtering
        $products = array_values($products);

        $pagination = [
            'current_page' => $page,
            'total_pages' => ceil($total / $limit),
            'total' => $total,
            'from' => $offset + 1,
            'to' => min($offset + $limit, $total)
        ];

        return $this->response->setJSON([
            'success' => true,
            'products' => $products,
            'pagination' => $pagination
        ]);
    }

    /**
     * Get product statistics (status filtering removed)
     */
    public function getStats()
    {
        if (!session()->get('admin_logged_in')) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized']);
        }

        $db = \Config\Database::connect();

        // Get comprehensive product and profit statistics (without status filtering)
        $stats = [
            'total_products' => $db->table('products')->countAllResults(),
            'low_stock_products' => $db->table('products')->where('stock <=', 10)->countAllResults(),
            'out_of_stock' => $db->table('products')->where('stock', 0)->countAllResults()
        ];

        // Get profit analytics (without status filtering)
        $profitQuery = $db->query("
            SELECT 
                COUNT(*) as total_products_with_cost,
                SUM(CASE WHEN ((price - cost_price) / cost_price) * 100 >= 50 THEN 1 ELSE 0 END) as high_profit_products,
                SUM(CASE WHEN ((price - cost_price) / cost_price) * 100 < 20 AND ((price - cost_price) / cost_price) * 100 > 0 THEN 1 ELSE 0 END) as low_profit_products,
                AVG(CASE WHEN cost_price > 0 THEN ((price - cost_price) / cost_price) * 100 ELSE 0 END) as avg_profit_margin,
                SUM(price - cost_price) as total_potential_profit,
                SUM(stock * (price - cost_price)) as inventory_profit_value
            FROM products 
            WHERE cost_price > 0
        ");
        
        if ($profitQuery) {
            $profitData = $profitQuery->getRowArray();
            $stats = array_merge($stats, [
                'high_profit_products' => $profitData['high_profit_products'] ?? 0,
                'low_profit_products' => $profitData['low_profit_products'] ?? 0,
                'avg_profit_margin' => round($profitData['avg_profit_margin'] ?? 0, 2),
                'total_potential_profit' => $profitData['total_potential_profit'] ?? 0,
                'inventory_profit_value' => $profitData['inventory_profit_value'] ?? 0,
                'formatted_potential_profit' => '₱' . number_format($profitData['total_potential_profit'] ?? 0, 2),
                'formatted_inventory_value' => '₱' . number_format($profitData['inventory_profit_value'] ?? 0, 2)
            ]);
        }

        // Get actual sales profit (without status filtering)
        $salesProfitQuery = $db->query("
            SELECT 
                COALESCE(SUM(oi.quantity * (oi.price - p.cost_price)), 0) as total_profit_earned,
                COALESCE(SUM(oi.quantity * oi.price), 0) as total_revenue,
                COALESCE(SUM(oi.quantity * p.cost_price), 0) as total_cost
            FROM order_items oi
            JOIN orders o ON oi.order_id = o.id
            JOIN products p ON oi.product_id = p.id
            WHERE o.status IN ('completed', 'ready') AND p.cost_price > 0
        ");
        
        if ($salesProfitQuery) {
            $salesData = $salesProfitQuery->getRowArray();
            $stats = array_merge($stats, [
                'total_profit_earned' => $salesData['total_profit_earned'] ?? 0,
                'total_revenue' => $salesData['total_revenue'] ?? 0,
                'total_cost' => $salesData['total_cost'] ?? 0,
                'formatted_profit_earned' => '₱' . number_format($salesData['total_profit_earned'] ?? 0, 2),
                'formatted_revenue' => '₱' . number_format($salesData['total_revenue'] ?? 0, 2),
                'formatted_cost' => '₱' . number_format($salesData['total_cost'] ?? 0, 2)
            ]);
        }

        return $this->response->setJSON([
            'success' => true,
            'stats' => $stats
        ]);
    }

    /**
     * View single product details (status filtering removed)
     */
    public function view($productId)
    {
        if (!session()->get('admin_logged_in')) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized']);
        }

        $db = \Config\Database::connect();

        // Get product details with sales data (without status filtering)
        $product = $db->query("
            SELECT 
                p.*,
                c.name as category_name,
                COALESCE(SUM(oi.quantity), 0) as total_sold,
                COALESCE(SUM(oi.quantity * oi.price), 0) as total_revenue,
                COALESCE(SUM(oi.quantity * p.cost_price), 0) as total_cost_sold,
                COALESCE(SUM(oi.quantity * (oi.price - p.cost_price)), 0) as total_profit,
                (p.price - p.cost_price) as profit_per_unit,
                CASE 
                    WHEN p.cost_price > 0 THEN ((p.price - p.cost_price) / p.cost_price) * 100
                    ELSE 0
                END as profit_margin_percent,
                (p.stock * (p.price - p.cost_price)) as inventory_profit_value
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.id
            LEFT JOIN order_items oi ON p.id = oi.product_id
            LEFT JOIN orders o ON oi.order_id = o.id AND o.status IN ('completed', 'ready')
            WHERE p.id = ?
            GROUP BY p.id
        ", [$productId])->getRowArray();

        if (!$product) {
            return $this->response->setJSON(['success' => false, 'message' => 'Product not found']);
        }

        $product['formatted_price'] = '₱' . number_format($product['price'], 2);
        $product['formatted_cost_price'] = '₱' . number_format($product['cost_price'] ?? 0, 2);
        $product['formatted_profit_per_unit'] = '₱' . number_format($product['profit_per_unit'] ?? 0, 2);
        $product['formatted_total_revenue'] = '₱' . number_format($product['total_revenue'] ?? 0, 2);
        $product['formatted_total_cost_sold'] = '₱' . number_format($product['total_cost_sold'] ?? 0, 2);
        $product['formatted_total_profit'] = '₱' . number_format($product['total_profit'] ?? 0, 2);
        $product['formatted_inventory_profit_value'] = '₱' . number_format($product['inventory_profit_value'] ?? 0, 2);
        $product['stock_status'] = $this->getStockStatus($product['stock']);
        $product['profit_margin_percent'] = round($product['profit_margin_percent'] ?? 0, 2);
        
        // Profit status for color coding
        if ($product['profit_margin_percent'] >= 50) {
            $product['profit_status'] = ['status' => 'High Profit', 'class' => 'text-success'];
        } elseif ($product['profit_margin_percent'] >= 20) {
            $product['profit_status'] = ['status' => 'Good Profit', 'class' => 'text-info'];
        } elseif ($product['profit_margin_percent'] > 0) {
            $product['profit_status'] = ['status' => 'Low Profit', 'class' => 'text-warning'];
        } else {
            $product['profit_status'] = ['status' => 'No Profit/Loss', 'class' => 'text-danger'];
        }

        // Generate HTML for modal
        $html = view('admin/products/view_modal', ['product' => $product]);

        return $this->response->setJSON([
            'success' => true,
            'html' => $html
        ]);
    }

    /**
     * Update product stock (status auto-management removed)
     */
    public function bulkUpdateStock()
    {
        if (!session()->get('admin_logged_in')) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized']);
        }

        $request = $this->request->getJSON(true);
        $updates = $request['updates'] ?? [];

        if (empty($updates)) {
            return $this->response->setJSON(['success' => false, 'message' => 'No updates provided']);
        }

        $db = \Config\Database::connect();
        $db->transStart();

        try {
            $stockChanges = [];
            
            foreach ($updates as $update) {
                $productId = $update['product_id'] ?? null;
                $newStock = $update['stock_quantity'] ?? null;

                if ($productId && $newStock !== null) {
                    // Get current stock for comparison
                    $currentProduct = $this->productModel->find($productId);
                    $oldStock = $currentProduct ? $currentProduct['stock'] : 0;
                    
                    $updateData = [
                        'stock' => $newStock,
                        'updated_at' => date('Y-m-d H:i:s')
                    ];
                    
                    $db->table('products')
                        ->where('id', $productId)
                        ->update($updateData);
                    
                    // Track stock changes for notifications
                    if ($oldStock <= 0 && $newStock > 0) {
                        $stockChanges[] = [
                            'product_id' => $productId,
                            'old_stock' => $oldStock,
                            'new_stock' => $newStock
                        ];
                    }
                }
            }

            $db->transComplete();

            if ($db->transStatus() === false) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Failed to update stock quantities'
                ]);
            }
            
            // Send notifications for products that came back in stock
            foreach ($stockChanges as $change) {
                $this->notificationService->processStockAlerts(
                    $change['product_id'], 
                    $change['new_stock'], 
                    $change['old_stock']
                );
            }

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Stock quantities updated successfully'
            ]);
        } catch (\Exception $e) {
            $db->transRollback();
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error updating stock: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Export products to CSV (status filtering removed)
     */
    public function export()
    {
        if (!session()->get('admin_logged_in')) {
            return redirect()->to('/admin/login');
        }

        $category = $this->request->getGet('category') ?? '';
        $search = $this->request->getGet('search') ?? '';

        $db = \Config\Database::connect();
        $builder = $db->table('products p');
        $builder->select('
            p.name,
            p.description,
            p.price,
            p.stock,
            c.name as category_name,
            p.created_at
        ');
        $builder->join('categories c', 'p.category_id = c.id', 'left');

        // Apply filters (status filtering removed)
        if (!empty($category)) $builder->where('p.category_id', $category);
        if (!empty($search)) {
            $builder->groupStart()
                ->like('p.name', $search)
                ->orLike('p.description', $search)
                ->groupEnd();
        }

        $products = $builder->orderBy('p.created_at', 'DESC')->get()->getResultArray();

        // Generate CSV
        $filename = 'products_export_' . date('Y-m-d_H-i-s') . '.csv';
        
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        
        $output = fopen('php://output', 'w');
        
        // CSV headers (removed status column)
        fputcsv($output, [
            'Product Name',
            'Description',
            'Price',
            'Stock Quantity',
            'Category',
            'Created Date'
        ]);
        
        // CSV data
        foreach ($products as $product) {
            fputcsv($output, [
                $product['name'],
                $product['description'],
                '₱' . number_format($product['price'], 2),
                $product['stock'],
                $product['category_name'] ?? 'Uncategorized',
                date('M j, Y', strtotime($product['created_at']))
            ]);
        }
        
        fclose($output);
        exit;
    }

    /**
     * Get profit analytics data (status filtering removed)
     */
    public function getProfitAnalytics()
    {
        if (!session()->get('admin_logged_in')) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized']);
        }

        $db = \Config\Database::connect();

        // Get top profitable products (without status filtering)
        $topProfitableProducts = $db->query("
            SELECT 
                p.name,
                p.price,
                p.cost_price,
                (p.price - p.cost_price) as profit_per_unit,
                CASE 
                    WHEN p.cost_price > 0 THEN ((p.price - p.cost_price) / p.cost_price) * 100
                    ELSE 0
                END as profit_margin_percent,
                COALESCE(SUM(oi.quantity), 0) as total_sold,
                COALESCE(SUM(oi.quantity * (oi.price - p.cost_price)), 0) as total_profit_earned
            FROM products p
            LEFT JOIN order_items oi ON p.id = oi.product_id
            LEFT JOIN orders o ON oi.order_id = o.id AND o.status IN ('completed', 'ready')
            WHERE p.cost_price > 0
            GROUP BY p.id
            ORDER BY profit_margin_percent DESC, total_profit_earned DESC
            LIMIT 10
        ")->getResultArray();

        // Get profit by category (without status filtering)
        $profitByCategory = $db->query("
            SELECT 
                c.name as category_name,
                COUNT(p.id) as product_count,
                AVG(CASE WHEN p.cost_price > 0 THEN ((p.price - p.cost_price) / p.cost_price) * 100 ELSE 0 END) as avg_profit_margin,
                SUM(p.price - p.cost_price) as total_potential_profit,
                COALESCE(SUM(oi.quantity * (oi.price - p.cost_price)), 0) as total_profit_earned
            FROM categories c
            LEFT JOIN products p ON c.id = p.category_id AND p.cost_price > 0
            LEFT JOIN order_items oi ON p.id = oi.product_id
            LEFT JOIN orders o ON oi.order_id = o.id AND o.status IN ('completed', 'ready')
            GROUP BY c.id
            HAVING product_count > 0
            ORDER BY avg_profit_margin DESC
        ")->getResultArray();

        // Format data
        foreach ($topProfitableProducts as &$product) {
            $product['formatted_price'] = '₱' . number_format($product['price'], 2);
            $product['formatted_cost_price'] = '₱' . number_format($product['cost_price'], 2);
            $product['formatted_profit_per_unit'] = '₱' . number_format($product['profit_per_unit'], 2);
            $product['formatted_total_profit_earned'] = '₱' . number_format($product['total_profit_earned'], 2);
            $product['profit_margin_percent'] = round($product['profit_margin_percent'], 2);
        }

        foreach ($profitByCategory as &$category) {
            $category['formatted_potential_profit'] = '₱' . number_format($category['total_potential_profit'], 2);
            $category['formatted_profit_earned'] = '₱' . number_format($category['total_profit_earned'], 2);
            $category['avg_profit_margin'] = round($category['avg_profit_margin'], 2);
        }

        return $this->response->setJSON([
            'success' => true,
            'top_profitable_products' => $topProfitableProducts,
            'profit_by_category' => $profitByCategory
        ]);
    }

    /**
     * Update product cost price
     */
    public function updateCostPrice()
    {
        if (!session()->get('admin_logged_in')) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized']);
        }

        $request = $this->request->getJSON(true);
        $productId = $request['product_id'] ?? null;
        $costPrice = $request['cost_price'] ?? null;

        if (!$productId || $costPrice === null) {
            return $this->response->setJSON(['success' => false, 'message' => 'Product ID and cost price are required']);
        }

        if ($costPrice < 0) {
            return $this->response->setJSON(['success' => false, 'message' => 'Cost price cannot be negative']);
        }

        $db = \Config\Database::connect();
        
        try {
            $result = $db->table('products')
                ->where('id', $productId)
                ->update([
                    'cost_price' => $costPrice,
                    'updated_at' => date('Y-m-d H:i:s')
                ]);

            if ($result) {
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
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error updating cost price: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Show create product form
     */
    public function create()
    {
        if (!session()->get('admin_logged_in')) {
            return redirect()->to('/admin/login');
        }

        $data = [
            'title' => 'Add New Product',
            'categories' => $this->categoryModel->findAll()
        ];

        return view('admin/products/create', $data);
    }

    /**
     * Store new product (status field removed)
     */
    public function store()
    {
        if (!session()->get('admin_logged_in')) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized']);
        }

        $validation = \Config\Services::validation();
        $validation->setRules([
            'name' => 'required|min_length[3]|max_length[255]',
            'description' => 'permit_empty|max_length[1000]',
            'price' => 'required|decimal|greater_than[0]',
            'cost_price' => 'permit_empty|decimal|greater_than_equal_to[0]',
            'stock' => 'required|integer|greater_than_equal_to[0]',
            'category_id' => 'required|integer',
            'sku' => 'permit_empty|max_length[100]|is_unique[products.sku]'
        ]);

        if (!$validation->withRequest($this->request)->run()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validation->getErrors()
            ]);
        }
        
        $data = [
            'name' => $this->request->getPost('name'),
            'description' => $this->request->getPost('description'),
            'price' => $this->request->getPost('price'),
            'cost_price' => $this->request->getPost('cost_price') ?: 0,
            'stock' => $this->request->getPost('stock'),
            'category_id' => $this->request->getPost('category_id'),
            'sku' => $this->request->getPost('sku'),
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ];

        // Handle multiple image uploads
        $uploadedImages = [];
        $uploadErrors = [];
        
        // Get uploaded files
        $files = $this->request->getFiles();
        if (isset($files['images']) && !empty($files['images'])) {
            $imageFiles = $files['images'];
            
            // Handle single file or multiple files
            if (!is_array($imageFiles)) {
                $imageFiles = [$imageFiles];
            }
            
            // Filter out empty uploads
            $validFiles = [];
            foreach ($imageFiles as $file) {
                if ($file && $file->isValid() && $file->getError() !== UPLOAD_ERR_NO_FILE) {
                    $validFiles[] = $file;
                }
            }
            
            if (!empty($validFiles)) {
                $uploadResult = $this->imageUploadService->uploadMultipleImages($validFiles);
                
                if ($uploadResult['success'] === true || $uploadResult['success'] === 'partial') {
                    $uploadedImages = $uploadResult['all_images'];
                }
                
                if (!empty($uploadResult['errors'])) {
                    $uploadErrors = $uploadResult['errors'];
                }
            }
        }
        
        // Set images data
        if (!empty($uploadedImages)) {
            $data['images'] = json_encode($uploadedImages);
            // Keep backward compatibility with single image field
            $data['image'] = $uploadedImages[0];
        }

        try {
            $productId = $this->productModel->insert($data);
            
            if ($productId) {
                $response = [
                    'success' => true,
                    'message' => 'Product created successfully',
                    'product_id' => $productId
                ];
                
                // Add upload warnings if any
                if (!empty($uploadErrors)) {
                    $response['warnings'] = $uploadErrors;
                    $response['message'] .= ' (Some images failed to upload)';
                }
                
                return $this->response->setJSON($response);
            } else {
                // Clean up uploaded files if product creation failed
                if (!empty($uploadedImages)) {
                    $this->imageUploadService->deleteMultipleImages($uploadedImages);
                }
                
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Failed to create product'
                ]);
            }
        } catch (\Exception $e) {
            // Clean up uploaded files if product creation failed
            if (!empty($uploadedImages)) {
                $this->imageUploadService->deleteMultipleImages($uploadedImages);
            }
            
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error creating product: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Show edit product form
     */
    public function edit($productId)
    {
        if (!session()->get('admin_logged_in')) {
            return redirect()->to('/admin/login');
        }

        $product = $this->productModel->find($productId);
        if (!$product) {
            return redirect()->to('/admin/products')->with('error', 'Product not found');
        }

        $data = [
            'title' => 'Edit Product',
            'product' => $product,
            'categories' => $this->categoryModel->findAll()
        ];

        return view('admin/products/edit', $data);
    }

    /**
     * Update existing product (status field removed)
     */
    public function update($productId)
    {
        if (!session()->get('admin_logged_in')) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized']);
        }

        $product = $this->productModel->find($productId);
        if (!$product) {
            return $this->response->setJSON(['success' => false, 'message' => 'Product not found']);
        }

        $validation = \Config\Services::validation();
        $validation->setRules([
            'name' => 'required|min_length[3]|max_length[255]',
            'description' => 'permit_empty|max_length[1000]',
            'price' => 'required|decimal|greater_than[0]',
            'cost_price' => 'permit_empty|decimal|greater_than_equal_to[0]',
            'stock' => 'required|integer|greater_than_equal_to[0]',
            'category_id' => 'required|integer',
            'sku' => "permit_empty|max_length[100]|is_unique[products.sku,id,{$productId}]"
        ]);

        if (!$validation->withRequest($this->request)->run()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validation->getErrors()
            ]);
        }
        
        $data = [
            'name' => $this->request->getPost('name'),
            'description' => $this->request->getPost('description'),
            'price' => $this->request->getPost('price'),
            'cost_price' => $this->request->getPost('cost_price') ?: 0,
            'stock' => $this->request->getPost('stock'),
            'category_id' => $this->request->getPost('category_id'),
            'sku' => $this->request->getPost('sku'),
            'updated_at' => date('Y-m-d H:i:s')
        ];

        // Get existing images (with deletion support)
        $existingImages = [];
        if (!empty($product['images'])) {
            $existingImages = json_decode($product['images'], true) ?: [];
        } elseif (!empty($product['image'])) {
            // Backward compatibility: convert single image to array
            $existingImages = [$product['image']];
        }

        // Handle image removal
        $removedImages = $this->request->getPost('removed_images') ?: [];
        if (!empty($removedImages)) {
            foreach ($removedImages as $imageName) {
                // Remove from existing images array
                $existingImages = array_filter($existingImages, function($img) use ($imageName) {
                    return $img !== $imageName;
                });
                
                // Delete the actual image file
                $this->imageUploadService->deleteImage($imageName);
            }
            // Reset array keys
            $existingImages = array_values($existingImages);
        }

        // Handle new image uploads
        $uploadedImages = $existingImages;
        $uploadErrors = [];
        
        // Get uploaded files
        $files = $this->request->getFiles();
        if (isset($files['images']) && !empty($files['images'])) {
            $imageFiles = $files['images'];
            
            // Handle single file or multiple files
            if (!is_array($imageFiles)) {
                $imageFiles = [$imageFiles];
            }
            
            // Filter out empty uploads
            $validFiles = [];
            foreach ($imageFiles as $file) {
                if ($file && $file->isValid() && $file->getError() !== UPLOAD_ERR_NO_FILE) {
                    $validFiles[] = $file;
                }
            }
            
            if (!empty($validFiles)) {
                $uploadResult = $this->imageUploadService->uploadMultipleImages($validFiles, $existingImages);
                
                if ($uploadResult['success'] === true || $uploadResult['success'] === 'partial') {
                    $uploadedImages = $uploadResult['all_images'];
                }
                
                if (!empty($uploadResult['errors'])) {
                    $uploadErrors = $uploadResult['errors'];
                }
            }
        }
        
        // Update images data
        if (!empty($uploadedImages)) {
            $data['images'] = json_encode($uploadedImages);
            // Keep backward compatibility with single image field
            $data['image'] = $uploadedImages[0];
        } else {
            // No images left
            $data['images'] = null;
            $data['image'] = null;
        }

        try {
            // Get current stock for comparison
            $oldStock = $product['stock'];
            $newStock = $data['stock'];
            
            $result = $this->productModel->update($productId, $data);
            
            if ($result) {
                // Send stock alert notifications if product came back in stock
                if ($oldStock <= 0 && $newStock > 0) {
                    $this->notificationService->processStockAlerts($productId, $newStock, $oldStock);
                }
                
                $response = [
                    'success' => true,
                    'message' => 'Product updated successfully'
                ];
                
                // Add upload warnings if any
                if (!empty($uploadErrors)) {
                    $response['warnings'] = $uploadErrors;
                    $response['message'] .= ' (Some images failed to upload)';
                }
                
                return $this->response->setJSON($response);
            } else {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Failed to update product'
                ]);
            }
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error updating product: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Delete product
     */
    public function delete($productId)
    {
        if (!session()->get('admin_logged_in')) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized']);
        }

        $product = $this->productModel->find($productId);
        if (!$product) {
            return $this->response->setJSON(['success' => false, 'message' => 'Product not found']);
        }

        // Check if product has orders
        $db = \Config\Database::connect();
        $orderCount = $db->table('order_items')
            ->where('product_id', $productId)
            ->countAllResults();

        if ($orderCount > 0) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Cannot delete product. It has associated orders.'
            ]);
        }

        try {
            // Delete associated images
            if (!empty($product['images'])) {
                $images = json_decode($product['images'], true);
                if ($images) {
                    foreach ($images as $imageName) {
                        $this->imageUploadService->deleteImage($imageName);
                    }
                }
            } elseif (!empty($product['image'])) {
                // Backward compatibility - delete single image
                $this->imageUploadService->deleteImage($product['image']);
            }

            // Delete the product record
            $result = $this->productModel->delete($productId);
            
            if ($result) {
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
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error deleting product: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Get categories for dropdown (status filtering removed)
     */
    public function getCategories()
    {
        if (!session()->get('admin_logged_in')) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized']);
        }

        $categories = $this->categoryModel->findAll();

        return $this->response->setJSON([
            'success' => true,
            'categories' => $categories
        ]);
    }

    /**
     * Update single product stock (status auto-management removed)
     */
    public function updateStock()
    {
        if (!session()->get('admin_logged_in')) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized']);
        }

        $request = $this->request->getJSON(true);
        $productId = $request['product_id'] ?? null;
        $newStock = $request['stock_quantity'] ?? null;
        $note = $request['note'] ?? '';

        if (!$productId || $newStock === null) {
            return $this->response->setJSON(['success' => false, 'message' => 'Product ID and stock quantity are required']);
        }

        if ($newStock < 0) {
            return $this->response->setJSON(['success' => false, 'message' => 'Stock quantity cannot be negative']);
        }

        try {
            // Get current stock for comparison
            $currentProduct = $this->productModel->find($productId);
            $oldStock = $currentProduct ? $currentProduct['stock'] : 0;
            
            $updateData = [
                'stock' => $newStock,
                'updated_at' => date('Y-m-d H:i:s')
            ];
            
            $result = $this->productModel->update($productId, $updateData);

            if ($result) {
                // Send stock alert notifications if product came back in stock
                try {
                    if ($oldStock <= 0 && $newStock > 0) {
                        log_message('info', "[STOCK-UPDATE] Product {$productId} stock changed from {$oldStock} to {$newStock}, sending notifications...");
                        $notificationResult = $this->notificationService->processStockAlerts($productId, $newStock, $oldStock);
                        log_message('info', "[STOCK-UPDATE] Notification result: " . json_encode($notificationResult));
                    }
                } catch (\Exception $notifEx) {
                    // Log notification error but don't fail the stock update
                    log_message('error', "[STOCK-UPDATE] Notification error (non-fatal): " . $notifEx->getMessage());
                    log_message('error', "[STOCK-UPDATE] Notification error trace: " . $notifEx->getTraceAsString());
                }
                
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
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error updating stock: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Get stock status
     */
    private function getStockStatus($quantity)
    {
        if ($quantity == 0) {
            return ['status' => 'Out of Stock', 'class' => 'text-danger'];
        } elseif ($quantity <= 10) {
            return ['status' => 'Low Stock', 'class' => 'text-warning'];
        } else {
            return ['status' => 'In Stock', 'class' => 'text-success'];
        }
    }

    /**
     * Get product images (for API access)
     */
    public function getProductImages($productId)
    {
        if (!session()->get('admin_logged_in')) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized']);
        }

        $product = $this->productModel->find($productId);
        if (!$product) {
            return $this->response->setJSON(['success' => false, 'message' => 'Product not found']);
        }

        $images = [];
        
        // Get images from JSON field
        if (!empty($product['images'])) {
            $imageList = json_decode($product['images'], true);
            if ($imageList) {
                foreach ($imageList as $imageName) {
                    $images[] = [
                        'filename' => $imageName,
                        'url' => base_url('uploads/products/' . $imageName),
                        'thumbnail_url' => base_url('uploads/products/thumbnails/' . $imageName)
                    ];
                }
            }
        } elseif (!empty($product['image'])) {
            // Backward compatibility - single image
            $images[] = [
                'filename' => $product['image'],
                'url' => base_url('uploads/products/' . $product['image']),
                'thumbnail_url' => base_url('uploads/products/thumbnails/' . $product['image'])
            ];
        }

        return $this->response->setJSON([
            'success' => true,
            'images' => $images
        ]);
    }

    /**
     * Get single product details for API (status filtering removed)
     */
    public function getProductDetails($productId)
    {
        $db = \Config\Database::connect();

        // Get product details with sales data (without status filtering)
        $product = $db->query("
            SELECT 
                p.*,
                c.name as category_name
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.id
            WHERE p.id = ?
        ", [$productId])->getRowArray();

        if (!$product) {
            return $this->response->setJSON(['success' => false, 'message' => 'Product not found']);
        }

        // Format the response
        $product['formatted_price'] = '₱' . number_format($product['price'], 2);
        $product['formatted_cost_price'] = '₱' . number_format($product['cost_price'] ?? 0, 2);
        $product['stock_status'] = $this->getStockStatus($product['stock']);
        
        // Process images
        $productImages = [];
        if (!empty($product['images'])) {
            $imageList = json_decode($product['images'], true);
            if ($imageList) {
                $productImages = $imageList;
            }
        } elseif (!empty($product['image'])) {
            $productImages = [$product['image']];
        }
        $product['image_list'] = $productImages;

        return $this->response->setJSON([
            'success' => true,
            'product' => $product
        ]);
    }
}