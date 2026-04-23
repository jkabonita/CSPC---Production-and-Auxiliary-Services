<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\OrderModel;
use App\Models\OrderItemModel;
use App\Models\ProductModel;
use App\Models\StudentModel;
use App\Models\AdminModel;
use App\Services\PDFService;

class Reports extends BaseController
{
    protected $session;
    protected $orderModel;
    protected $orderItemModel;
    protected $productModel;
    protected $studentModel;
    protected $adminModel;
    protected $pdfService;

    public function __construct()
    {
        $this->session = session();
        $this->orderModel = new OrderModel();
        $this->orderItemModel = new OrderItemModel();
        $this->productModel = new ProductModel();
        $this->studentModel = new StudentModel();
        $this->adminModel = new AdminModel();
        $this->pdfService = new PDFService();
    }

    /**
     * Reports dashboard
     */
    public function index()
    {
        if (!$this->isAdminLoggedIn()) {
            return redirect()->to('/admin/login');
        }

        $adminId = $this->session->get('admin_id');
        $admin = $this->adminModel->find($adminId);

        $data = [
            'title' => 'Reports & Analytics - PRODAXSYS',
            'page' => 'reports',
            'admin' => $admin
        ];

        return view('admin/reports/index', $data);
    }

    /**
     * Get dashboard data via AJAX
     */
    public function getDashboardData()
    {
        if (!$this->isAdminLoggedIn()) {
            return $this->response->setJSON(['error' => 'Unauthorized'])->setStatusCode(401);
        }

        $dateRange = $this->request->getGet('range') ?? 'week';
        $startDate = $this->request->getGet('start_date');
        $endDate = $this->request->getGet('end_date');
        
        // Calculate date ranges based on selection
        $dates = $this->calculateDateRange($dateRange, $startDate, $endDate);
        
        $db = \Config\Database::connect();
        
        // Get sales metrics
        $salesData = $this->getRealSalesData($dates['start'], $dates['end']);
        
        // Get financial metrics
        $financialData = $this->getRealFinancialData($dates['start'], $dates['end']);
        
        // Get product performance
        $productData = $this->getRealProductData($dates['start'], $dates['end']);
        
        // Get customer analytics
        $customerData = $this->getRealCustomerData($dates['start'], $dates['end']);
        
        return $this->response->setJSON([
            'success' => true,
            'data' => [
                'sales' => $salesData,
                'financial' => $financialData,
                'products' => $productData,
                'customers' => $customerData,
                'date_range' => $dates
            ]
        ]);
    }
    
    /**
     * Get optimized product profit analysis - Cost, Selling Price, Profit with Variation Breakdown
     * OPTIMIZED: Shows each variation option separately with quantity sold, stock, unit price, cost, sales, profit
     * VERSION: 2025-12-06-v3 - Removed payment_completed_at IS NOT NULL filter (field is NULL for completed orders)
     */
    public function getProductProfitAnalysis()
    {
        if (!$this->isAdminLoggedIn()) {
            return $this->response->setJSON(['error' => 'Unauthorized'])->setStatusCode(401);
        }

        try {
            $dateRange = $this->request->getGet('range') ?? 'month';
            $startDate = $this->request->getGet('start_date');
            $endDate = $this->request->getGet('end_date');
            
            $dates = $this->calculateDateRange($dateRange, $startDate, $endDate);
            $db = \Config\Database::connect();
            
            // First, get all variation options with their stock and cost price for each product
            $variationStockQuery = $db->query(
                "SELECT 
                    pv.product_id,
                    pvo.id as option_id,
                    pvo.option_name,
                    pvo.price_adjustment,
                    pvo.cost_price as variation_cost_price,
                    pvo.stock_adjustment as stock,
                    pvo.is_active
                FROM product_variation_options pvo
                JOIN product_variations pv ON pvo.variation_id = pv.id
                WHERE pvo.is_active = 1
                ORDER BY pv.product_id, pvo.sort_order"
            );
            $variationStocks = $variationStockQuery->getResultArray();
            
            // Create lookup map for variation stocks and cost prices
            $variationStockMap = [];
            foreach ($variationStocks as $vs) {
                $key = $vs['product_id'] . '_' . $vs['option_name'];
                $variationStockMap[$key] = [
                    'option_id' => $vs['option_id'],
                    'stock' => intval($vs['stock']),
                    'price_adjustment' => floatval($vs['price_adjustment']),
                    'cost_price' => $vs['variation_cost_price'] !== null ? floatval($vs['variation_cost_price']) : null
                ];
            }
            
            // Get all order items with their variations for completed orders
            // VERSION: 2025-12-06-v4 - Simplified to only check status='completed' (matches financial summary logic)
            $query = $db->query(
                "SELECT 
                    p.id as product_id,
                    p.name as product_name,
                    p.price as base_selling_price,
                    p.stock as product_stock,
                    COALESCE(p.cost_price, 0) as cost_price,
                    c.name as category,
                    oi.quantity,
                    oi.price as unit_price,
                    oi.selected_variations,
                    (oi.quantity * oi.price) as line_total,
                    (oi.quantity * COALESCE(p.cost_price, 0)) as line_cost,
                    (oi.quantity * (oi.price - COALESCE(p.cost_price, 0))) as line_profit
                FROM order_items oi
                JOIN products p ON oi.product_id = p.id
                JOIN orders o ON oi.order_id = o.id
                LEFT JOIN categories c ON p.category_id = c.id
                WHERE o.status = 'completed'
                AND DATE(o.created_at) BETWEEN ? AND ?
                ORDER BY p.name, oi.selected_variations",
                [$dates['start'], $dates['end']]
            );
            
            log_message('info', '[REPORTS] Profit analysis query - Date range: ' . $dates['start'] . ' to ' . $dates['end']);
            
            $orderItems = $query->getResultArray();
            
            log_message('info', '[REPORTS] Order items found: ' . count($orderItems));
            
            // DEBUG: Log the actual query being run
            log_message('info', '[REPORTS] Last query: ' . $db->getLastQuery()->getQuery());
            
            // Process data: group by product, then by variation
            $productsMap = [];
            
            foreach ($orderItems as $item) {
                $productId = $item['product_id'];
                $productName = $item['product_name'];
                $lineTotal = floatval($item['line_total']);
                $lineCost = floatval($item['line_cost']);
                $lineProfit = floatval($item['line_profit']);
                $quantity = intval($item['quantity']);
                $unitPrice = floatval($item['unit_price']);
                $costPrice = floatval($item['cost_price']);
                
                // Initialize product if not exists
                if (!isset($productsMap[$productId])) {
                    $productsMap[$productId] = [
                        'id' => $productId,
                        'name' => $productName,
                        'category' => $item['category'] ?? 'Uncategorized',
                        'cost_price' => $costPrice,
                        'selling_price' => floatval($item['base_selling_price']),
                        'stock' => intval($item['product_stock']),
                        'profit_per_unit' => floatval($item['base_selling_price']) - $costPrice,
                        'profit_margin' => $costPrice > 0 && floatval($item['base_selling_price']) > 0 
                            ? round(((floatval($item['base_selling_price']) - $costPrice) / floatval($item['base_selling_price'])) * 100, 2) 
                            : 0,
                        'units_sold' => 0,
                        'total_revenue' => 0,
                        'total_cost' => 0,
                        'total_profit' => 0,
                        'has_variations' => false,
                        'variation_breakdown' => []
                    ];
                }
                
                // Add to product totals
                $productsMap[$productId]['units_sold'] += $quantity;
                $productsMap[$productId]['total_revenue'] += $lineTotal;
                $productsMap[$productId]['total_cost'] += $lineCost;
                $productsMap[$productId]['total_profit'] += $lineProfit;
                
                // Parse variations DYNAMICALLY from selected_variations JSON
                $variationKey = 'No Variation';
                $optionId = null;
                if (!empty($item['selected_variations'])) {
                    $variations = json_decode($item['selected_variations'], true);
                    if (is_array($variations) && !empty($variations)) {
                        $productsMap[$productId]['has_variations'] = true;
                        $varParts = [];
                        foreach ($variations as $var) {
                            if (isset($var['option_name'])) {
                                $varParts[] = $var['option_name'];
                            }
                            if (isset($var['option_id'])) {
                                $optionId = $var['option_id'];
                            }
                        }
                        if (!empty($varParts)) {
                            $variationKey = implode(' / ', $varParts);
                        }
                    }
                }
                
                // Get stock and cost price for this variation from lookup
                $stockKey = $productId . '_' . $variationKey;
                $variationStock = isset($variationStockMap[$stockKey]) ? $variationStockMap[$stockKey]['stock'] : 0;
                // Use variation-specific cost_price if available, otherwise fall back to product cost_price
                $effectiveCostPrice = (isset($variationStockMap[$stockKey]) && $variationStockMap[$stockKey]['cost_price'] !== null)
                    ? $variationStockMap[$stockKey]['cost_price']
                    : $costPrice;
                
                // Calculate actual cost and profit using effective cost price
                $actualLineCost = $quantity * $effectiveCostPrice;
                $actualLineProfit = $lineTotal - $actualLineCost;
                
                // Update product totals with recalculated values
                $productsMap[$productId]['total_cost'] = ($productsMap[$productId]['total_cost'] - $lineCost) + $actualLineCost;
                $productsMap[$productId]['total_profit'] = ($productsMap[$productId]['total_profit'] - $lineProfit) + $actualLineProfit;
                
                // Initialize variation if not exists
                if (!isset($productsMap[$productId]['variation_breakdown'][$variationKey])) {
                    $productsMap[$productId]['variation_breakdown'][$variationKey] = [
                        'name' => $variationKey,
                        'option_id' => $optionId,
                        'quantity' => 0,
                        'stock' => $variationStock,
                        'unit_price' => $unitPrice,
                        'cost_price' => $effectiveCostPrice,
                        'total_sales' => 0,
                        'total_cost' => 0,
                        'profit' => 0
                    ];
                }
                
                // Add to variation totals (using recalculated values)
                $productsMap[$productId]['variation_breakdown'][$variationKey]['quantity'] += $quantity;
                $productsMap[$productId]['variation_breakdown'][$variationKey]['total_sales'] += $lineTotal;
                $productsMap[$productId]['variation_breakdown'][$variationKey]['total_cost'] += $actualLineCost;
                $productsMap[$productId]['variation_breakdown'][$variationKey]['profit'] += $actualLineProfit;
            }
            
            // Convert variations from associative to indexed array
            foreach ($productsMap as &$product) {
                $product['variation_breakdown'] = array_values($product['variation_breakdown']);
            }
            unset($product); // CRITICAL: Unset reference to avoid variable reuse bugs
            
            // DEBUG: Capture state after order items processing
            $productsMapAfterOrderItems = json_decode(json_encode($productsMap), true);
            
            // Get all products (including those with no sales) and their variations
            $allProductsQuery = $db->query(
                "SELECT 
                    p.id,
                    p.name,
                    p.stock,
                    p.price as selling_price,
                    COALESCE(p.cost_price, 0) as cost_price,
                    (p.price - COALESCE(p.cost_price, 0)) as profit_per_unit,
                    CASE 
                        WHEN COALESCE(p.cost_price, 0) > 0 
                        THEN ROUND(((p.price - p.cost_price) / p.price) * 100, 2)
                        ELSE 0
                    END as profit_margin,
                    c.name as category
                FROM products p
                LEFT JOIN categories c ON p.category_id = c.id
                ORDER BY p.name"
            );
            $allProducts = $allProductsQuery->getResultArray();
            
            // Merge products with no sales and add their variations with stock
            foreach ($allProducts as $product) {
                if (!isset($productsMap[$product['id']])) {
                    // Get variations for this product
                    $productVariations = [];
                    $hasVariations = false;
                    
                    foreach ($variationStocks as $vs) {
                        if ($vs['product_id'] == $product['id']) {
                            $hasVariations = true;
                            // Use variation cost_price if set, otherwise fall back to product cost_price
                            $variationCostPrice = ($vs['variation_cost_price'] !== null) 
                                ? floatval($vs['variation_cost_price']) 
                                : floatval($product['cost_price']);
                            $productVariations[] = [
                                'name' => $vs['option_name'],
                                'option_id' => $vs['option_id'],
                                'quantity' => 0,
                                'stock' => intval($vs['stock']),
                                'unit_price' => floatval($vs['price_adjustment']),
                                'cost_price' => $variationCostPrice,
                                'total_sales' => 0,
                                'total_cost' => 0,
                                'profit' => 0
                            ];
                        }
                    }
                    
                    $productsMap[$product['id']] = [
                        'id' => $product['id'],
                        'name' => $product['name'],
                        'category' => $product['category'] ?? 'Uncategorized',
                        'cost_price' => floatval($product['cost_price']),
                        'selling_price' => floatval($product['selling_price']),
                        'stock' => intval($product['stock']),
                        'profit_per_unit' => floatval($product['profit_per_unit']),
                        'profit_margin' => floatval($product['profit_margin']),
                        'units_sold' => 0,
                        'total_revenue' => 0,
                        'total_cost' => 0,
                        'total_profit' => 0,
                        'has_variations' => $hasVariations,
                        'variation_breakdown' => $productVariations
                    ];
                } else {
                    // Product exists, but check if there are variations without sales
                    $variationBreakdown = $productsMap[$product['id']]['variation_breakdown'] ?? [];
                    $existingVariationNames = is_array($variationBreakdown) && !empty($variationBreakdown) 
                        ? array_column($variationBreakdown, 'name') 
                        : [];
                    
                    foreach ($variationStocks as $vs) {
                        if ($vs['product_id'] == $product['id'] && !in_array($vs['option_name'], $existingVariationNames)) {
                            // Use variation cost_price if set, otherwise fall back to product cost_price
                            $variationCostPrice = ($vs['variation_cost_price'] !== null) 
                                ? floatval($vs['variation_cost_price']) 
                                : floatval($product['cost_price']);
                            // This variation has no sales, add it with 0 quantity
                            $productsMap[$product['id']]['variation_breakdown'][] = [
                                'name' => $vs['option_name'],
                                'option_id' => $vs['option_id'],
                                'quantity' => 0,
                                'stock' => intval($vs['stock']),
                                'unit_price' => floatval($vs['price_adjustment']),
                                'cost_price' => $variationCostPrice,
                                'total_sales' => 0,
                                'total_cost' => 0,
                                'profit' => 0
                            ];
                            $productsMap[$product['id']]['has_variations'] = true;
                        }
                    }
                }
            }
            
            // Convert to array and sort by profit descending
            $products = array_values($productsMap);
            usort($products, function($a, $b) {
                return $b['total_profit'] <=> $a['total_profit'];
            });
            
            // Summary calculations
            $summary = [
                'total_revenue' => array_sum(array_column($products, 'total_revenue')),
                'total_cost' => array_sum(array_column($products, 'total_cost')),
                'total_profit' => array_sum(array_column($products, 'total_profit')),
                'units_sold' => array_sum(array_column($products, 'units_sold'))
            ];
            $summary['profit_margin'] = $summary['total_revenue'] > 0 
                ? round(($summary['total_profit'] / $summary['total_revenue']) * 100, 2) 
                : 0;
            
            return $this->response->setJSON([
                'success' => true,
                'version' => '2025-12-06-v7-unset-ref',
                'debug' => [
                    'order_items_found' => count($orderItems),
                    'order_items_raw' => array_slice($orderItems, 0, 5),
                    'variation_stocks_found' => count($variationStocks),
                    'variation_stocks_raw' => $variationStocks,
                    'products_map_after_order_items' => $productsMapAfterOrderItems,
                    'query_date_start' => $dates['start'],
                    'query_date_end' => $dates['end']
                ],
                'data' => [
                    'products' => $products,
                    'summary' => $summary,
                    'date_range' => $dates
                ]
            ]);
            
        } catch (\Exception $e) {
            log_message('error', '[REPORTS] Profit analysis error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Failed to load profit data'
            ])->setStatusCode(500);
        }
    }

    /**
     * Export Profit Analysis to PDF
     * VERSION: 2025-12-06-v7 - Updated to match getProductProfitAnalysis with variation breakdown
     */
    public function exportProfitAnalysis()
    {
        if (!$this->isAdminLoggedIn()) {
            return redirect()->to('/admin/login');
        }

        try {
            $dateRange = $this->request->getGet('range') ?? 'month';
            $startDate = $this->request->getGet('start_date');
            $endDate = $this->request->getGet('end_date');
            
            $dates = $this->calculateDateRange($dateRange, $startDate, $endDate);
            $db = \Config\Database::connect();
            
            log_message('info', '[REPORTS] Generating profit analysis PDF for range: ' . $dateRange);
            
            // First, get all variation options with their stock and cost price for each product
            $variationStockQuery = $db->query(
                "SELECT 
                    pv.product_id,
                    pvo.id as option_id,
                    pvo.option_name,
                    pvo.price_adjustment,
                    pvo.cost_price as variation_cost_price,
                    pvo.stock_adjustment as stock,
                    pvo.is_active
                FROM product_variation_options pvo
                JOIN product_variations pv ON pvo.variation_id = pv.id
                WHERE pvo.is_active = 1
                ORDER BY pv.product_id, pvo.sort_order"
            );
            $variationStocks = $variationStockQuery->getResultArray();
            
            // Create lookup map for variation stocks and cost prices
            $variationStockMap = [];
            foreach ($variationStocks as $vs) {
                $key = $vs['product_id'] . '_' . $vs['option_name'];
                $variationStockMap[$key] = [
                    'option_id' => $vs['option_id'],
                    'stock' => intval($vs['stock']),
                    'price_adjustment' => floatval($vs['price_adjustment']),
                    'cost_price' => $vs['variation_cost_price'] !== null ? floatval($vs['variation_cost_price']) : null
                ];
            }
            
            // Get all order items with their variations for completed orders
            $query = $db->query(
                "SELECT 
                    p.id as product_id,
                    p.name as product_name,
                    p.price as base_selling_price,
                    p.stock as product_stock,
                    COALESCE(p.cost_price, 0) as cost_price,
                    c.name as category,
                    oi.quantity,
                    oi.price as unit_price,
                    oi.selected_variations,
                    (oi.quantity * oi.price) as line_total,
                    (oi.quantity * COALESCE(p.cost_price, 0)) as line_cost,
                    (oi.quantity * (oi.price - COALESCE(p.cost_price, 0))) as line_profit
                FROM order_items oi
                JOIN products p ON oi.product_id = p.id
                JOIN orders o ON oi.order_id = o.id
                LEFT JOIN categories c ON p.category_id = c.id
                WHERE o.status = 'completed'
                AND DATE(o.created_at) BETWEEN ? AND ?
                ORDER BY p.name, oi.selected_variations",
                [$dates['start'], $dates['end']]
            );
            
            $orderItems = $query->getResultArray();
            
            // Process data: group by product, then by variation
            $productsMap = [];
            
            foreach ($orderItems as $item) {
                $productId = $item['product_id'];
                $productName = $item['product_name'];
                $lineTotal = floatval($item['line_total']);
                $lineCost = floatval($item['line_cost']);
                $lineProfit = floatval($item['line_profit']);
                $quantity = intval($item['quantity']);
                $unitPrice = floatval($item['unit_price']);
                $costPrice = floatval($item['cost_price']);
                
                // Initialize product if not exists
                if (!isset($productsMap[$productId])) {
                    $productsMap[$productId] = [
                        'id' => $productId,
                        'name' => $productName,
                        'category' => $item['category'] ?? 'Uncategorized',
                        'cost_price' => $costPrice,
                        'selling_price' => floatval($item['base_selling_price']),
                        'stock' => intval($item['product_stock']),
                        'profit_per_unit' => floatval($item['base_selling_price']) - $costPrice,
                        'profit_margin' => $costPrice > 0 && floatval($item['base_selling_price']) > 0 
                            ? round(((floatval($item['base_selling_price']) - $costPrice) / floatval($item['base_selling_price'])) * 100, 2) 
                            : 0,
                        'units_sold' => 0,
                        'total_revenue' => 0,
                        'total_cost' => 0,
                        'total_profit' => 0,
                        'has_variations' => false,
                        'variation_breakdown' => []
                    ];
                }
                
                // Add to product totals
                $productsMap[$productId]['units_sold'] += $quantity;
                $productsMap[$productId]['total_revenue'] += $lineTotal;
                $productsMap[$productId]['total_cost'] += $lineCost;
                $productsMap[$productId]['total_profit'] += $lineProfit;
                
                // Parse variations DYNAMICALLY from selected_variations JSON
                $variationKey = 'No Variation';
                $optionId = null;
                if (!empty($item['selected_variations'])) {
                    $variations = json_decode($item['selected_variations'], true);
                    if (is_array($variations) && !empty($variations)) {
                        $productsMap[$productId]['has_variations'] = true;
                        $varParts = [];
                        foreach ($variations as $var) {
                            if (isset($var['option_name'])) {
                                $varParts[] = $var['option_name'];
                            }
                            if (isset($var['option_id'])) {
                                $optionId = $var['option_id'];
                            }
                        }
                        if (!empty($varParts)) {
                            $variationKey = implode(' / ', $varParts);
                        }
                    }
                }
                
                // Get stock and cost price for this variation from lookup
                $stockKey = $productId . '_' . $variationKey;
                $variationStock = isset($variationStockMap[$stockKey]) ? $variationStockMap[$stockKey]['stock'] : 0;
                // Use variation-specific cost_price if available, otherwise fall back to product cost_price
                $effectiveCostPrice = (isset($variationStockMap[$stockKey]) && $variationStockMap[$stockKey]['cost_price'] !== null)
                    ? $variationStockMap[$stockKey]['cost_price']
                    : $costPrice;
                
                // Calculate actual cost and profit using effective cost price
                $actualLineCost = $quantity * $effectiveCostPrice;
                $actualLineProfit = $lineTotal - $actualLineCost;
                
                // Update product totals with recalculated values
                $productsMap[$productId]['total_cost'] = ($productsMap[$productId]['total_cost'] - $lineCost) + $actualLineCost;
                $productsMap[$productId]['total_profit'] = ($productsMap[$productId]['total_profit'] - $lineProfit) + $actualLineProfit;
                
                // Initialize variation if not exists
                if (!isset($productsMap[$productId]['variation_breakdown'][$variationKey])) {
                    $productsMap[$productId]['variation_breakdown'][$variationKey] = [
                        'name' => $variationKey,
                        'option_id' => $optionId,
                        'quantity' => 0,
                        'stock' => $variationStock,
                        'unit_price' => $unitPrice,
                        'cost_price' => $effectiveCostPrice,
                        'total_sales' => 0,
                        'total_cost' => 0,
                        'profit' => 0
                    ];
                }
                
                // Add to variation totals (using recalculated values)
                $productsMap[$productId]['variation_breakdown'][$variationKey]['quantity'] += $quantity;
                $productsMap[$productId]['variation_breakdown'][$variationKey]['total_sales'] += $lineTotal;
                $productsMap[$productId]['variation_breakdown'][$variationKey]['total_cost'] += $actualLineCost;
                $productsMap[$productId]['variation_breakdown'][$variationKey]['profit'] += $actualLineProfit;
            }
            
            // Convert variations from associative to indexed array
            foreach ($productsMap as &$product) {
                $product['variation_breakdown'] = array_values($product['variation_breakdown']);
            }
            unset($product); // CRITICAL: Unset reference to avoid variable reuse bugs
            
            // Get all products (including those with no sales) and their variations
            $allProductsQuery = $db->query(
                "SELECT 
                    p.id,
                    p.name,
                    p.stock,
                    p.price as selling_price,
                    COALESCE(p.cost_price, 0) as cost_price,
                    (p.price - COALESCE(p.cost_price, 0)) as profit_per_unit,
                    CASE 
                        WHEN COALESCE(p.cost_price, 0) > 0 
                        THEN ROUND(((p.price - p.cost_price) / p.price) * 100, 2)
                        ELSE 0
                    END as profit_margin,
                    c.name as category
                FROM products p
                LEFT JOIN categories c ON p.category_id = c.id
                ORDER BY p.name"
            );
            $allProducts = $allProductsQuery->getResultArray();
            
            // Merge products with no sales and add their variations with stock
            foreach ($allProducts as $product) {
                if (!isset($productsMap[$product['id']])) {
                    // Get variations for this product
                    $productVariations = [];
                    $hasVariations = false;
                    
                    foreach ($variationStocks as $vs) {
                        if ($vs['product_id'] == $product['id']) {
                            $hasVariations = true;
                            // Use variation cost_price if set, otherwise fall back to product cost_price
                            $variationCostPrice = ($vs['variation_cost_price'] !== null) 
                                ? floatval($vs['variation_cost_price']) 
                                : floatval($product['cost_price']);
                            $productVariations[] = [
                                'name' => $vs['option_name'],
                                'option_id' => $vs['option_id'],
                                'quantity' => 0,
                                'stock' => intval($vs['stock']),
                                'unit_price' => floatval($vs['price_adjustment']),
                                'cost_price' => $variationCostPrice,
                                'total_sales' => 0,
                                'total_cost' => 0,
                                'profit' => 0
                            ];
                        }
                    }
                    
                    $productsMap[$product['id']] = [
                        'id' => $product['id'],
                        'name' => $product['name'],
                        'category' => $product['category'] ?? 'Uncategorized',
                        'cost_price' => floatval($product['cost_price']),
                        'selling_price' => floatval($product['selling_price']),
                        'stock' => intval($product['stock']),
                        'profit_per_unit' => floatval($product['profit_per_unit']),
                        'profit_margin' => floatval($product['profit_margin']),
                        'units_sold' => 0,
                        'total_revenue' => 0,
                        'total_cost' => 0,
                        'total_profit' => 0,
                        'has_variations' => $hasVariations,
                        'variation_breakdown' => $productVariations
                    ];
                } else {
                    // Product exists, but check if there are variations without sales
                    $variationBreakdown = $productsMap[$product['id']]['variation_breakdown'] ?? [];
                    $existingVariationNames = is_array($variationBreakdown) && !empty($variationBreakdown) 
                        ? array_column($variationBreakdown, 'name') 
                        : [];
                    
                    foreach ($variationStocks as $vs) {
                        if ($vs['product_id'] == $product['id'] && !in_array($vs['option_name'], $existingVariationNames)) {
                            // Use variation cost_price if set, otherwise fall back to product cost_price
                            $variationCostPrice = ($vs['variation_cost_price'] !== null) 
                                ? floatval($vs['variation_cost_price']) 
                                : floatval($product['cost_price']);
                            // This variation has no sales, add it with 0 quantity
                            $productsMap[$product['id']]['variation_breakdown'][] = [
                                'name' => $vs['option_name'],
                                'option_id' => $vs['option_id'],
                                'quantity' => 0,
                                'stock' => intval($vs['stock']),
                                'unit_price' => floatval($vs['price_adjustment']),
                                'cost_price' => $variationCostPrice,
                                'total_sales' => 0,
                                'total_cost' => 0,
                                'profit' => 0
                            ];
                            $productsMap[$product['id']]['has_variations'] = true;
                        }
                    }
                }
            }
            
            // Convert to array and sort by profit descending
            $products = array_values($productsMap);
            usort($products, function($a, $b) {
                return $b['total_profit'] <=> $a['total_profit'];
            });
            
            // Get completed orders count
            $orderCountQuery = $db->query(
                "SELECT COUNT(*) as count FROM orders WHERE status = 'completed' AND DATE(created_at) BETWEEN ? AND ?",
                [$dates['start'], $dates['end']]
            );
            $completedOrders = $orderCountQuery->getRowArray()['count'] ?? 0;
            
            // Summary calculations
            $summary = [
                'total_revenue' => array_sum(array_column($products, 'total_revenue')),
                'total_cost' => array_sum(array_column($products, 'total_cost')),
                'total_profit' => array_sum(array_column($products, 'total_profit')),
                'units_sold' => array_sum(array_column($products, 'units_sold'))
            ];
            $summary['profit_margin'] = $summary['total_revenue'] > 0 
                ? round(($summary['total_profit'] / $summary['total_revenue']) * 100, 2) 
                : 0;
            
            $profitData = [
                'products' => $products,
                'summary' => $summary,
                'completed_orders' => $completedOrders
            ];
            
            log_message('info', '[REPORTS] Profit data prepared. Products: ' . count($products) . ', Orders: ' . $completedOrders);
            
            // Generate PDF
            return $this->pdfService->generateProfitAnalysisReport(
                $profitData,
                $dates['start'],
                $dates['end']
            );
            
        } catch (\Exception $e) {
            log_message('error', '[REPORTS] Profit analysis export failed: ' . $e->getMessage());
            log_message('error', '[REPORTS] Stack trace: ' . $e->getTraceAsString());
            return redirect()->back()->with('error', 'Profit analysis PDF export failed: ' . $e->getMessage());
        }
    }
    
    /**
     * Export Product Sales Billing Report (MNM Garments Format)
     * Groups products with DYNAMIC variation columns based on actual system data
     * Uses actual cost_price from products table for accurate profit calculation
     * OPTIMIZED: Shows each variation option separately with quantity, unit price, sales, cost, profit
     * VERSION: 2025-01-06-v2 - Uses same filter as getProductProfitAnalysis (status='completed' only)
     */
    public function exportProductSalesBilling()
    {
        if (!$this->isAdminLoggedIn()) {
            return redirect()->to('/admin/login');
        }

        try {
            $dateRange = $this->request->getGet('range') ?? 'month';
            $startDate = $this->request->getGet('start_date');
            $endDate = $this->request->getGet('end_date');
            
            $dates = $this->calculateDateRange($dateRange, $startDate, $endDate);
            $db = \Config\Database::connect();
            
            log_message('info', '[REPORTS] Generating Product Sales Billing PDF for range: ' . $dateRange . ' (' . $dates['start'] . ' to ' . $dates['end'] . ')');
            
            // First, get all variation options with their stock and cost price for each product
            // (matching getProductProfitAnalysis for consistent data)
            $variationStockQuery = $db->query(
                "SELECT 
                    pv.product_id,
                    pvo.id as option_id,
                    pvo.option_name,
                    pvo.price_adjustment,
                    pvo.cost_price as variation_cost_price,
                    pvo.stock_adjustment as stock,
                    pvo.is_active
                FROM product_variation_options pvo
                JOIN product_variations pv ON pvo.variation_id = pv.id
                WHERE pvo.is_active = 1
                ORDER BY pv.product_id, pvo.sort_order"
            );
            $variationStocks = $variationStockQuery->getResultArray();
            
            // Create lookup map for variation cost prices
            $variationCostMap = [];
            foreach ($variationStocks as $vs) {
                $key = $vs['product_id'] . '_' . $vs['option_name'];
                $variationCostMap[$key] = $vs['variation_cost_price'] !== null ? floatval($vs['variation_cost_price']) : null;
            }
            
            // Get all order items with their variations for completed orders
            // Uses ACTUAL cost_price from products table for accurate billing
            // VERSION: 2025-01-06-v2 - Simplified to only check status='completed' (matches getProductProfitAnalysis)
            $query = $db->query(
                "SELECT 
                    p.id as product_id,
                    p.name as product_name,
                    p.cost_price as product_cost_price,
                    oi.quantity,
                    oi.price as unit_price,
                    oi.selected_variations,
                    (oi.quantity * oi.price) as line_total,
                    (oi.quantity * COALESCE(p.cost_price, 0)) as line_cost,
                    (oi.quantity * (oi.price - COALESCE(p.cost_price, 0))) as line_profit
                FROM order_items oi
                JOIN products p ON oi.product_id = p.id
                JOIN orders o ON oi.order_id = o.id
                WHERE o.status = 'completed'
                AND DATE(o.created_at) BETWEEN ? AND ?
                ORDER BY p.name, oi.selected_variations",
                [$dates['start'], $dates['end']]
            );
            
            $orderItems = $query->getResultArray();
            
            // Process data: group by product, then by DYNAMIC variations
            // OPTIMIZED: Track quantity and unit_price per variation for accurate breakdown
            // VERSION: 2025-01-06-v2 - Uses variation-specific cost_price for accurate profit calculation
            $productsMap = [];
            $grandTotals = [
                'collection' => 0,
                'sales' => 0,
                'cost' => 0,
                'profit' => 0,
                'quantity' => 0
            ];
            
            foreach ($orderItems as $item) {
                $productId = $item['product_id'];
                $productName = $item['product_name'];
                $lineTotal = floatval($item['line_total']);
                $baseCostPrice = floatval($item['product_cost_price']);
                $quantity = intval($item['quantity']);
                $unitPrice = floatval($item['unit_price']);
                
                // Parse variations DYNAMICALLY from selected_variations JSON
                $variationKey = 'No Variation';
                if (!empty($item['selected_variations'])) {
                    $variations = json_decode($item['selected_variations'], true);
                    if (is_array($variations) && !empty($variations)) {
                        // Build variation key from all variation option names
                        $varParts = [];
                        foreach ($variations as $var) {
                            if (isset($var['option_name'])) {
                                $varParts[] = $var['option_name'];
                            }
                        }
                        if (!empty($varParts)) {
                            $variationKey = implode(' / ', $varParts);
                        }
                    }
                }
                
                // Get variation-specific cost price if available, otherwise fall back to product cost_price
                $lookupKey = $productId . '_' . $variationKey;
                $effectiveCostPrice = (isset($variationCostMap[$lookupKey]) && $variationCostMap[$lookupKey] !== null)
                    ? $variationCostMap[$lookupKey]
                    : $baseCostPrice;
                
                // Calculate actual cost and profit using effective cost price
                $lineCost = $quantity * $effectiveCostPrice;
                $lineProfit = $lineTotal - $lineCost;
                
                // Initialize product if not exists
                if (!isset($productsMap[$productName])) {
                    $productsMap[$productName] = [
                        'name' => $productName,
                        'cost_price' => $baseCostPrice,
                        'total_collection' => 0,
                        'total_sales' => 0,
                        'total_cost' => 0,
                        'total_profit' => 0,
                        'total_quantity' => 0,
                        'due_amount' => 0,
                        'has_variations' => false,
                        'variations' => []  // DYNAMIC - will be populated from actual data
                    ];
                }
                
                // Add to product totals
                $productsMap[$productName]['total_collection'] += $lineTotal;
                $productsMap[$productName]['total_sales'] += $lineTotal;
                $productsMap[$productName]['total_cost'] += $lineCost;
                $productsMap[$productName]['total_profit'] += $lineProfit;
                $productsMap[$productName]['total_quantity'] += $quantity;
                
                // Mark as having variations if not "No Variation"
                if ($variationKey !== 'No Variation') {
                    $productsMap[$productName]['has_variations'] = true;
                }
                
                // Initialize variation if not exists (DYNAMIC key)
                // OPTIMIZED: Include quantity and unit_price per variation
                if (!isset($productsMap[$productName]['variations'][$variationKey])) {
                    $productsMap[$productName]['variations'][$variationKey] = [
                        'name' => $variationKey,
                        'quantity' => 0,
                        'unit_price' => $unitPrice,  // Price at which this variation was sold
                        'cost_price' => $effectiveCostPrice,  // Effective cost price (variation or product)
                        'collection' => 0,
                        'sales' => 0,
                        'cost' => 0,
                        'profit' => 0
                    ];
                }
                
                // Add to variation totals
                $productsMap[$productName]['variations'][$variationKey]['quantity'] += $quantity;
                $productsMap[$productName]['variations'][$variationKey]['collection'] += $lineTotal;
                $productsMap[$productName]['variations'][$variationKey]['sales'] += $lineTotal;
                $productsMap[$productName]['variations'][$variationKey]['cost'] += $lineCost;
                $productsMap[$productName]['variations'][$variationKey]['profit'] += $lineProfit;
                
                // Update grand totals
                $grandTotals['collection'] += $lineTotal;
                $grandTotals['sales'] += $lineTotal;
                $grandTotals['cost'] += $lineCost;
                $grandTotals['profit'] += $lineProfit;
                $grandTotals['quantity'] += $quantity;
            }
            
            // Convert variations from associative to indexed array and calculate due amounts
            foreach ($productsMap as &$product) {
                $product['variations'] = array_values($product['variations']);
                $product['due_amount'] = $product['total_cost'];
            }
            
            // Convert to categories format (each product as its own section)
            $categories = array_values($productsMap);
            
            // If no data, get products from database for empty report
            if (empty($categories)) {
                $productsQuery = $db->query("SELECT name, cost_price FROM products ORDER BY name");
                $allProducts = $productsQuery->getResultArray();
                foreach ($allProducts as $prod) {
                    $categories[] = [
                        'name' => $prod['name'],
                        'cost_price' => floatval($prod['cost_price'] ?? 0),
                        'total_collection' => 0,
                        'total_sales' => 0,
                        'total_cost' => 0,
                        'total_profit' => 0,
                        'total_quantity' => 0,
                        'variations' => [],
                        'has_variations' => false,
                        'due_amount' => 0
                    ];
                }
            }
            
            $billingData = [
                'categories' => $categories,
                'grand_totals' => $grandTotals
            ];
            
            log_message('info', '[REPORTS] Billing data prepared. Products: ' . count($categories) . ', Total Qty: ' . $grandTotals['quantity']);
            
            // Generate PDF
            return $this->pdfService->generateProductSalesBillingReport(
                $billingData,
                $dates['start'],
                $dates['end']
            );
            
        } catch (\Exception $e) {
            log_message('error', '[REPORTS] Product Sales Billing export failed: ' . $e->getMessage());
            log_message('error', '[REPORTS] Stack trace: ' . $e->getTraceAsString());
            return redirect()->back()->with('error', 'Product Sales Billing PDF export failed: ' . $e->getMessage());
        }
    }
    
    /**
     * Export reports to PDF with Print Preview
     */
    public function exportReport()
    {
        if (!$this->isAdminLoggedIn()) {
            return redirect()->to('/admin/login');
        }

        $reportType = $this->request->getPost('report_type') ?? $this->request->getGet('report_type');
        $dateRange = $this->request->getPost('date_range') ?? $this->request->getGet('date_range') ?? 'month';
        $startDate = $this->request->getPost('start_date') ?? $this->request->getGet('start_date');
        $endDate = $this->request->getPost('end_date') ?? $this->request->getGet('end_date');
        $format = $this->request->getPost('format') ?? $this->request->getGet('format') ?? 'preview';

        try {
            // Calculate date ranges
            $dates = $this->calculateDateRange($dateRange, $startDate, $endDate);
            
            // Get report data based on type
            $reportData = $this->getReportData($reportType, $dates);
            
            // If format is 'preview' (default), show print preview
            if ($format === 'preview') {
                return $this->showReportPreview($reportType, $reportData, $dates);
            }
            
            // Otherwise, generate PDF directly (legacy support)
            return $this->generateReportPDF($reportType, $reportData, $dates);
            
        } catch (\Exception $e) {
            log_message('error', '[REPORTS] Export failed: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Report generation failed: ' . $e->getMessage());
        }
    }
    
    /**
     * Show report preview using Print Preview System
     */
    private function showReportPreview(string $reportType, array $reportData, array $dates)
    {
        $printPreviewService = new \App\Services\Print\PrintPreviewService();
        
        // Prepare data for preview
        $previewData = $this->prepareReportPreviewData($reportType, $reportData, $dates);
        
        // Set preview options based on report type
        $options = [
            'title' => $this->getReportTitle($reportType) . ' Preview',
            'orientation' => $this->getReportOrientation($reportType),
            'paperSize' => 'A4',
            'showPrintButton' => true,
            'showPDFButton' => true,
            'showCancelButton' => true
        ];
        
        // Generate and return preview
        return $printPreviewService->generatePreview($reportType, $previewData, $options);
    }
    
    /**
     * Prepare report data for preview
     */
    private function prepareReportPreviewData(string $reportType, array $reportData, array $dates): array
    {
        switch ($reportType) {
            case 'sales_report':
                return [
                    'salesData' => $reportData,
                    'startDate' => $dates['start'],
                    'endDate' => $dates['end']
                ];
            case 'financial_report':
                return [
                    'financialData' => $reportData,
                    'startDate' => $dates['start'],
                    'endDate' => $dates['end']
                ];
            case 'product_report':
                return [
                    'productData' => $reportData,
                    'startDate' => $dates['start'],
                    'endDate' => $dates['end']
                ];
            case 'customer_report':
                return [
                    'customerData' => $reportData,
                    'startDate' => $dates['start'],
                    'endDate' => $dates['end']
                ];
            default:
                return [
                    'reportData' => $reportData,
                    'startDate' => $dates['start'],
                    'endDate' => $dates['end']
                ];
        }
    }
    
    /**
     * Get report title based on type
     */
    private function getReportTitle(string $reportType): string
    {
        $titles = [
            'sales_report' => 'Sales Performance Report',
            'financial_report' => 'Financial Performance Report',
            'product_report' => 'Product Performance Report',
            'customer_report' => 'Customer Analytics Report',
            'vehicle_pass_report' => 'Vehicle Pass Applications Report'
        ];
        
        return $titles[$reportType] ?? 'System Report';
    }
    
    /**
     * Get report orientation based on type
     */
    private function getReportOrientation(string $reportType): string
    {
        $landscapeReports = ['sales_report', 'product_report', 'vehicle_pass_report'];
        return in_array($reportType, $landscapeReports) ? 'landscape' : 'portrait';
    }
    
    /**
     * Generate PDF directly (legacy support)
     */
    private function generateReportPDF(string $reportType, array $reportData, array $dates)
    {
        switch ($reportType) {
            case 'sales_report':
                return $this->pdfService->generateSalesReport(
                    $reportData,
                    $dates['start'],
                    $dates['end']
                );
            case 'financial_report':
                return $this->pdfService->generateFinancialReport(
                    $reportData,
                    $dates['start'],
                    $dates['end']
                );
            case 'product_report':
                return $this->pdfService->generateProductReport(
                    $reportData,
                    $dates['start'],
                    $dates['end']
                );
            case 'customer_report':
                return $this->pdfService->generateCustomerReport(
                    $reportData,
                    $dates['start'],
                    $dates['end']
                );
            default:
                throw new \InvalidArgumentException('Unsupported report type: ' . $reportType);
        }
    }
    
    /**
     * Get report data based on type and date range
     */
    private function getReportData(string $reportType, array $dates): array
    {
        switch ($reportType) {
            case 'sales_report':
                return $this->getRealSalesData($dates['start'], $dates['end']);
            case 'financial_report':
                return $this->getRealFinancialData($dates['start'], $dates['end']);
            case 'product_report':
                return $this->getRealProductData($dates['start'], $dates['end']);
            case 'customer_report':
                return $this->getRealCustomerData($dates['start'], $dates['end']);
            default:
                return [];
        }
    }
    
    /**
     * Export Sales Report to PDF
     */
    private function exportSalesReportPDF($dates)
    {
        $db = \Config\Database::connect();
        
        // Get detailed sales data for export
        $salesData = $db->query("
            SELECT 
                o.order_number,
                DATE_FORMAT(o.created_at, '%Y-%m-%d %H:%i:%s') as order_date,
                COALESCE(sp.name, 'Guest Customer') as customer_name,
                COALESCE(sa.email, 'No Email') as customer_email,
                COALESCE(sp.college, 'Not Specified') as college,
                o.total_amount,
                UPPER(o.status) as status,
                COALESCE(o.payment_method, 'Not Specified') as payment_method,
                GROUP_CONCAT(CONCAT(p.name, ' (Qty: ', oi.quantity, ', Price: PHP ', FORMAT(oi.price, 2), ')') SEPARATOR ' | ') as items
            FROM orders o
            LEFT JOIN students_auth sa ON o.student_id = sa.id
            LEFT JOIN student_profiles sp ON sa.id = sp.student_id
            LEFT JOIN order_items oi ON o.id = oi.order_id
            LEFT JOIN products p ON oi.product_id = p.id
            WHERE DATE(o.created_at) >= ? AND DATE(o.created_at) <= ?
            GROUP BY o.id
            ORDER BY o.created_at DESC
        ", [$dates['start'], $dates['end']])->getResultArray();
        
        return $this->pdfService->generateSalesReport($salesData, $dates['start'], $dates['end']);
    }
    
    /**
     * Export Financial Report to PDF
     */
    private function exportFinancialReportPDF($dates)
    {
        // Get financial summary
        $financialData = $this->getRealFinancialData($dates['start'], $dates['end']);
        
        return $this->pdfService->generateFinancialReport($financialData, $dates['start'], $dates['end']);
    }
    
    /**
     * Export Product Performance Report to PDF
     * OPTIMIZED 2025-12-15: Only requires status='completed' for consistency
     */
    private function exportProductReportPDF($dates)
    {
        $db = \Config\Database::connect();
        
        // Get product performance data - ONLY from completed orders
        $productData = $db->query("
            SELECT 
                p.name,
                COALESCE(c.name, 'Uncategorized') as category,
                p.price,
                p.stock,
                COALESCE(SUM(oi.quantity), 0) as total_sold,
                COALESCE(SUM(oi.quantity * oi.price), 0) as total_revenue,
                COUNT(DISTINCT o.id) as total_orders,
                CASE 
                    WHEN p.stock <= 0 THEN 'OUT OF STOCK'
                    WHEN p.stock <= 5 THEN 'LOW STOCK'
                    WHEN p.stock <= 20 THEN 'MODERATE STOCK'
                    ELSE 'GOOD STOCK'
                END as stock_status
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.id
            LEFT JOIN order_items oi ON p.id = oi.product_id
            LEFT JOIN orders o ON oi.order_id = o.id AND o.status = 'completed'
                AND DATE(o.created_at) >= ? AND DATE(o.created_at) <= ?
            GROUP BY p.id
            ORDER BY total_sold DESC, total_revenue DESC
        ", [$dates['start'], $dates['end']])->getResultArray();
        
        return $this->pdfService->generateProductReport($productData, $dates['start'], $dates['end']);
    }
    
    /**
     * Export Customer Analytics Report to PDF
     */
    private function exportCustomerReportPDF($dates)
    {
        $db = \Config\Database::connect();
        
        // Get customer data with their order history
        $customerData = $db->query("
            SELECT 
                COALESCE(sp.name, 'Guest Customer') as customer_name,
                COALESCE(sa.email, 'No Email') as email,
                COALESCE(sp.college, 'Not Specified') as college,
                COALESCE(sp.student_id_number, 'Not Available') as student_id_number,
                DATE_FORMAT(sa.created_at, '%Y-%m-%d') as registration_date,
                COUNT(o.id) as total_orders,
                COALESCE(SUM(CASE WHEN o.status = 'completed' AND o.or_number IS NOT NULL AND o.payment_completed_at IS NOT NULL THEN o.total_amount ELSE 0 END), 0) as total_spent,
                COALESCE(AVG(CASE WHEN o.status = 'completed' AND o.or_number IS NOT NULL AND o.payment_completed_at IS NOT NULL THEN o.total_amount ELSE NULL END), 0) as avg_order_value,
                DATE_FORMAT(MAX(o.created_at), '%Y-%m-%d %H:%i:%s') as last_order_date,
                CASE 
                    WHEN COALESCE(SUM(CASE WHEN o.status = 'completed' AND o.or_number IS NOT NULL AND o.payment_completed_at IS NOT NULL THEN o.total_amount ELSE 0 END), 0) >= 1000 THEN 'High Value'
                    WHEN COALESCE(SUM(CASE WHEN o.status = 'completed' AND o.or_number IS NOT NULL AND o.payment_completed_at IS NOT NULL THEN o.total_amount ELSE 0 END), 0) >= 500 THEN 'Medium Value'
                    WHEN COALESCE(SUM(CASE WHEN o.status = 'completed' AND o.or_number IS NOT NULL AND o.payment_completed_at IS NOT NULL THEN o.total_amount ELSE 0 END), 0) > 0 THEN 'Low Value'
                    ELSE 'No Orders'
                END as customer_segment,
                CASE 
                    WHEN COUNT(o.id) >= 10 THEN 'VIP Customer'
                    WHEN COUNT(o.id) >= 5 THEN 'Regular Customer'
                    WHEN COUNT(o.id) >= 2 THEN 'Repeat Customer'
                    WHEN COUNT(o.id) = 1 THEN 'New Customer'
                    ELSE 'No Orders'
                END as loyalty_status
            FROM students_auth sa
            LEFT JOIN student_profiles sp ON sa.id = sp.student_id
            LEFT JOIN orders o ON sa.id = o.student_id 
                AND DATE(o.created_at) >= ? AND DATE(o.created_at) <= ?
            GROUP BY sa.id
            ORDER BY total_spent DESC, total_orders DESC
        ", [$dates['start'], $dates['end']])->getResultArray();
        
        return $this->pdfService->generateCustomerReport($customerData, $dates['start'], $dates['end']);
    }
    
    /**
     * Calculate date range based on selection
     */
    private function calculateDateRange($range, $startDate = null, $endDate = null)
    {
        $now = new \DateTime();
        
        switch ($range) {
            case 'today':
                return [
                    'start' => $now->format('Y-m-d'),
                    'end' => $now->format('Y-m-d')
                ];
            case 'yesterday':
                $yesterday = clone $now;
                $yesterday->sub(new \DateInterval('P1D'));
                return [
                    'start' => $yesterday->format('Y-m-d'),
                    'end' => $yesterday->format('Y-m-d')
                ];
            case 'week':
                $startOfWeek = clone $now;
                $startOfWeek->sub(new \DateInterval('P' . ($now->format('w')) . 'D'));
                return [
                    'start' => $startOfWeek->format('Y-m-d'),
                    'end' => $now->format('Y-m-d')
                ];
            case 'month':
                return [
                    'start' => $now->format('Y-m-01'),
                    'end' => $now->format('Y-m-d')
                ];
            case 'quarter':
                $quarter = ceil($now->format('n') / 3);
                $startMonth = ($quarter - 1) * 3 + 1;
                return [
                    'start' => $now->format('Y-' . sprintf('%02d', $startMonth) . '-01'),
                    'end' => $now->format('Y-m-d')
                ];
            case 'year':
                return [
                    'start' => $now->format('Y-01-01'),
                    'end' => $now->format('Y-m-d')
                ];
            case 'custom':
                return [
                    'start' => $startDate ?? $now->format('Y-m-01'),
                    'end' => $endDate ?? $now->format('Y-m-d')
                ];
            default:
                return [
                    'start' => $now->format('Y-m-01'),
                    'end' => $now->format('Y-m-d')
                ];
        }
    }
    
    /**
     * Get real sales data
     */
    private function getRealSalesData($startDate, $endDate)
    {
        $db = \Config\Database::connect();
        
        // Sales summary
        $summary = $db->query("
            SELECT 
                COUNT(*) as total_orders,
                SUM(CASE WHEN status = 'completed' THEN total_amount ELSE 0 END) as total_sales,
                AVG(CASE WHEN status = 'completed' THEN total_amount ELSE NULL END) as avg_order_value,
                COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_orders,
                COUNT(CASE WHEN status = 'cancelled' THEN 1 END) as cancelled_orders,
                COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_orders
            FROM orders 
            WHERE DATE(created_at) >= ? AND DATE(created_at) <= ?
        ", [$startDate, $endDate])->getRowArray();
        
        // Daily sales trend for chart
        $dailySales = $db->query("
            SELECT 
                DATE(created_at) as date,
                COUNT(*) as order_count,
                SUM(CASE WHEN status = 'completed' THEN total_amount ELSE 0 END) as revenue
            FROM orders 
            WHERE DATE(created_at) >= ? AND DATE(created_at) <= ?
            GROUP BY DATE(created_at)
            ORDER BY date ASC
        ", [$startDate, $endDate])->getResultArray();
        
        // Fill missing dates with 0 values
        $chartData = $this->fillMissingDates($dailySales, $startDate, $endDate);
        
        return [
            'summary' => $summary,
            'chart_data' => $chartData,
            'profit_margin' => 25.5 // Calculated estimate
        ];
    }
    
    /**
     * Get optimized financial data focused on cost, selling price, and profit
     * Simplified Formula: Profit = Selling Price - Cost Price
     * FIXED 2025-12-15: Calculate revenue from order_items to avoid duplication
     * Uses variation-specific cost_price when available, falls back to product cost_price
     * This shows ONLY completed orders for accurate reporting
     */
    private function getRealFinancialData($startDate, $endDate)
    {
        $db = \Config\Database::connect();
        
        // Step 1: Get completed orders count (separate query to avoid duplication)
        $ordersCount = $db->query("
            SELECT COUNT(*) as completed_orders
            FROM orders
            WHERE status = 'completed'
            AND DATE(created_at) >= ? AND DATE(created_at) <= ?
        ", [$startDate, $endDate])->getRowArray();
        
        // Step 2: Get all order items from completed orders with variation cost lookup
        // Revenue = SUM(quantity * price) from order_items (actual sold price)
        // Cost = SUM(quantity * variation_cost_price OR product_cost_price)
        $orderItems = $db->query("
            SELECT 
                oi.quantity,
                oi.price as unit_price,
                oi.selected_variations,
                p.id as product_id,
                COALESCE(p.cost_price, 0) as product_cost_price
            FROM order_items oi
            JOIN orders o ON oi.order_id = o.id
            JOIN products p ON oi.product_id = p.id
            WHERE o.status = 'completed'
            AND DATE(o.created_at) >= ? AND DATE(o.created_at) <= ?
        ", [$startDate, $endDate])->getResultArray();
        
        // Step 3: Get variation cost prices lookup
        $variationCosts = $db->query("
            SELECT 
                pv.product_id,
                pvo.id as option_id,
                pvo.option_name,
                COALESCE(pvo.cost_price, 0) as variation_cost_price
            FROM product_variation_options pvo
            JOIN product_variations pv ON pvo.variation_id = pv.id
            WHERE pvo.is_active = 1
        ")->getResultArray();
        
        // Create lookup map: option_id => cost_price
        $variationCostMap = [];
        foreach ($variationCosts as $vc) {
            $variationCostMap[$vc['option_id']] = floatval($vc['variation_cost_price']);
        }
        
        // Step 4: Calculate totals with proper variation cost handling
        $totalRevenue = 0;
        $totalCost = 0;
        
        foreach ($orderItems as $item) {
            $quantity = intval($item['quantity']);
            $unitPrice = floatval($item['unit_price']);
            $productCostPrice = floatval($item['product_cost_price']);
            
            // Revenue: quantity × actual sold price
            $totalRevenue += $quantity * $unitPrice;
            
            // Determine effective cost price (variation-specific or product default)
            $effectiveCostPrice = $productCostPrice; // Default to product cost
            
            if (!empty($item['selected_variations'])) {
                $variations = json_decode($item['selected_variations'], true);
                if (is_array($variations) && !empty($variations)) {
                    // Use the first variation's cost price if available
                    foreach ($variations as $var) {
                        if (isset($var['option_id']) && isset($variationCostMap[$var['option_id']])) {
                            $variationCost = $variationCostMap[$var['option_id']];
                            // Use variation cost if it's set (non-zero or explicitly defined)
                            if ($variationCost > 0) {
                                $effectiveCostPrice = $variationCost;
                            }
                            break; // Use first variation's cost
                        }
                    }
                }
            }
            
            // Cost: quantity × effective cost price
            $totalCost += $quantity * $effectiveCostPrice;
        }
        
        $profit = $totalRevenue - $totalCost;
        $profitMargin = $totalRevenue > 0 ? ($profit / $totalRevenue) * 100 : 0;
        
        return [
            'revenue' => $totalRevenue,         // Total Selling Price (from order_items)
            'cost' => $totalCost,               // Total Cost Price (variation-aware)
            'profit' => $profit,                // Profit = Revenue - Cost
            'profit_margin' => $profitMargin,   // Profit Margin %
            'completed_orders' => $ordersCount['completed_orders'] ?? 0
        ];
    }
    
    /**
     * Get real product data
     * OPTIMIZED 2025-12-15: Only requires status='completed' for consistency
     */
    private function getRealProductData($startDate, $endDate)
    {
        $db = \Config\Database::connect();
        
        // Top selling products - ONLY from completed orders
        $topProducts = $db->query("
            SELECT 
                p.name,
                SUM(oi.quantity) as total_sold,
                SUM(oi.quantity * oi.price) as revenue
            FROM order_items oi
            JOIN products p ON p.id = oi.product_id
            JOIN orders o ON o.id = oi.order_id
            WHERE DATE(o.created_at) >= ? AND DATE(o.created_at) <= ?
            AND o.status = 'completed'
            GROUP BY oi.product_id
            ORDER BY total_sold DESC
            LIMIT 10
        ", [$startDate, $endDate])->getResultArray();
        
        // Low stock products
        $lowStock = $db->query("
            SELECT 
                p.name,
                p.stock as stock_quantity
            FROM products p
            WHERE p.stock < 20 AND p.stock > 0
            ORDER BY p.stock ASC
        ")->getResultArray();
        
        return [
            'top_products' => $topProducts,
            'low_stock' => $lowStock
        ];
    }
    
    /**
     * Get real customer data
     * OPTIMIZED 2025-12-15: Only requires status='completed' for consistency
     */
    private function getRealCustomerData($startDate, $endDate)
    {
        $db = \Config\Database::connect();
        
        // Customer metrics
        $totalCustomers = $db->query("SELECT COUNT(*) as count FROM students_auth")->getRowArray()['count'];
        
        $newCustomers = $db->query("
            SELECT COUNT(*) as count 
            FROM students_auth 
            WHERE DATE(created_at) >= ? AND DATE(created_at) <= ?
        ", [$startDate, $endDate])->getRowArray()['count'];
        
        $repeatCustomers = $db->query("
            SELECT COUNT(DISTINCT student_id) as count
            FROM orders o1
            WHERE EXISTS (
                SELECT 1 FROM orders o2 
                WHERE o2.student_id = o1.student_id 
                AND o2.id != o1.id 
                AND o2.status = 'completed'
            )
            AND o1.status = 'completed'
        ")->getRowArray()['count'];
        
        // Customer LTV - based on completed orders only
        $ltv = $db->query("
            SELECT AVG(customer_total) as ltv
            FROM (
                SELECT SUM(total_amount) as customer_total
                FROM orders 
                WHERE status = 'completed'
                GROUP BY student_id
            ) customer_totals
        ")->getRowArray()['ltv'] ?? 0;
        
        // College distribution
        $collegeDistribution = $db->query("
            SELECT 
                COALESCE(sp.college, 'Unknown') as name,
                COUNT(*) as count
            FROM students_auth sa
            LEFT JOIN student_profiles sp ON sp.student_id = sa.id
            GROUP BY sp.college
            ORDER BY count DESC
            LIMIT 5
        ")->getResultArray();
        
        // Customer segments by spending - only from completed orders
        $segments = $db->query("
            SELECT 
                CASE 
                    WHEN total_spent >= 1000 THEN 'high'
                    WHEN total_spent >= 500 THEN 'medium' 
                    WHEN total_spent > 0 THEN 'low'
                    ELSE 'none'
                END as segment,
                COUNT(*) as count
            FROM (
                SELECT 
                    sa.id,
                    COALESCE(SUM(CASE WHEN o.status = 'completed' THEN o.total_amount ELSE 0 END), 0) as total_spent
                FROM students_auth sa
                LEFT JOIN orders o ON o.student_id = sa.id
                GROUP BY sa.id
            ) customer_spending
            GROUP BY segment
        ")->getResultArray();
        
        $segmentCounts = [
            'high_value' => 0,
            'medium_value' => 0,
            'low_value' => 0,
            'no_orders' => 0
        ];
        
        foreach ($segments as $segment) {
            switch ($segment['segment']) {
                case 'high':
                    $segmentCounts['high_value'] = $segment['count'];
                    break;
                case 'medium':
                    $segmentCounts['medium_value'] = $segment['count'];
                    break;
                case 'low':
                    $segmentCounts['low_value'] = $segment['count'];
                    break;
                case 'none':
                    $segmentCounts['no_orders'] = $segment['count'];
                    break;
            }
        }
        
        return [
            'total_customers' => $totalCustomers,
            'new_customers' => $newCustomers,
            'repeat_customers' => $repeatCustomers,
            'customer_ltv' => floatval($ltv),
            'college_distribution' => $collegeDistribution,
            'segments' => $segmentCounts
        ];
    }
    
    /**
     * Fill missing dates in chart data
     */
    private function fillMissingDates($data, $startDate, $endDate)
    {
        $result = [];
        $current = new \DateTime($startDate);
        $end = new \DateTime($endDate);
        
        // Create lookup array from existing data
        $dataLookup = [];
        foreach ($data as $item) {
            $dataLookup[$item['date']] = $item;
        }
        
        while ($current <= $end) {
            $dateStr = $current->format('Y-m-d');
            $result[] = [
                'date' => $dateStr,
                'label' => $current->format('M j'),
                'order_count' => $dataLookup[$dateStr]['order_count'] ?? 0,
                'revenue' => floatval($dataLookup[$dateStr]['revenue'] ?? 0)
            ];
            $current->add(new \DateInterval('P1D'));
        }
        
        return $result;
    }

    /**
     * Sales report
     */
    public function sales()
    {
        if (!$this->isAdminLoggedIn()) {
            return redirect()->to('/admin/login');
        }

        $startDate = $this->request->getGet('start_date') ?: date('Y-m-01');
        $endDate = $this->request->getGet('end_date') ?: date('Y-m-t');

        $salesData = $this->getSalesReport($startDate, $endDate);

        $adminId = $this->session->get('admin_id');
        $admin = $this->adminModel->find($adminId);

        $data = [
            'title' => 'Sales Report - PRODAXSYS',
            'page' => 'reports',
            'admin' => $admin,
            'salesData' => $salesData,
            'startDate' => $startDate,
            'endDate' => $endDate
        ];

        return view('admin/reports/sales', $data);
    }

    /**
     * Product performance report
     */
    public function products()
    {
        if (!$this->isAdminLoggedIn()) {
            return redirect()->to('/admin/login');
        }

        $period = $this->request->getGet('period') ?: 'month';
        $productData = $this->getProductPerformanceReport($period);

        $adminId = $this->session->get('admin_id');
        $admin = $this->adminModel->find($adminId);

        $data = [
            'title' => 'Product Performance Report - PRODAXSYS',
            'page' => 'reports',
            'admin' => $admin,
            'productData' => $productData,
            'period' => $period
        ];

        return view('admin/reports/products', $data);
    }

    /**
     * Customer analysis report
     */
    public function customers()
    {
        if (!$this->isAdminLoggedIn()) {
            return redirect()->to('/admin/login');
        }

        $customerData = $this->getCustomerAnalysisReport();

        $adminId = $this->session->get('admin_id');
        $admin = $this->adminModel->find($adminId);

        $data = [
            'title' => 'Customer Analysis Report - PRODAXSYS',
            'page' => 'reports',
            'admin' => $admin,
            'customerData' => $customerData
        ];

        return view('admin/reports/customers', $data);
    }

    /**
     * Inventory report
     */
    public function inventory()
    {
        if (!$this->isAdminLoggedIn()) {
            return redirect()->to('/admin/login');
        }

        $inventoryData = $this->getInventoryReport();

        $adminId = $this->session->get('admin_id');
        $admin = $this->adminModel->find($adminId);

        $data = [
            'title' => 'Inventory Report - PRODAXSYS',
            'page' => 'reports',
            'admin' => $admin,
            'inventoryData' => $inventoryData
        ];

        return view('admin/reports/inventory', $data);
    }

    /**
     * Financial report
     */
    public function financial()
    {
        if (!$this->isAdminLoggedIn()) {
            return redirect()->to('/admin/login');
        }

        $startDate = $this->request->getGet('start_date') ?: date('Y-m-01');
        $endDate = $this->request->getGet('end_date') ?: date('Y-m-t');

        $financialData = $this->getFinancialReport($startDate, $endDate);

        $adminId = $this->session->get('admin_id');
        $admin = $this->adminModel->find($adminId);

        $data = [
            'title' => 'Financial Report - PRODAXSYS',
            'page' => 'reports',
            'admin' => $admin,
            'financialData' => $financialData,
            'startDate' => $startDate,
            'endDate' => $endDate
        ];

        return view('admin/reports/financial', $data);
    }

    /**
     * Export sales report to PDF
     */
    public function exportSales()
    {
        if (!$this->isAdminLoggedIn()) {
            return redirect()->to('/admin/login');
        }

        $startDate = $this->request->getGet('start_date') ?: date('Y-m-01');
        $endDate = $this->request->getGet('end_date') ?: date('Y-m-t');
        
        $dates = ['start' => $startDate, 'end' => $endDate];
        
        try {
            return $this->exportSalesReportPDF($dates);
        } catch (\Exception $e) {
            log_message('error', 'Sales PDF Export Error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Failed to generate sales PDF report');
        }
    }

    /**
     * Get sales report data
     */
    private function getSalesReport($startDate, $endDate)
    {
        $db = \Config\Database::connect();

        // Summary statistics
        $summary = $db->table('orders')
            ->select('COUNT(*) as total_orders,
                     SUM(CASE WHEN status != "cancelled" THEN total_amount ELSE 0 END) as total_revenue,
                     AVG(CASE WHEN status != "cancelled" THEN total_amount ELSE NULL END) as avg_order_value,
                     COUNT(CASE WHEN status = "completed" THEN 1 END) as completed_orders,
                     COUNT(CASE WHEN status = "cancelled" THEN 1 END) as cancelled_orders')
            ->where('DATE(created_at) >=', $startDate)
            ->where('DATE(created_at) <=', $endDate)
            ->get()
            ->getRowArray();

        // Daily sales trend
        $dailySales = $db->table('orders')
            ->select('DATE(created_at) as date,
                     COUNT(*) as order_count,
                     SUM(CASE WHEN status != "cancelled" THEN total_amount ELSE 0 END) as revenue')
            ->where('DATE(created_at) >=', $startDate)
            ->where('DATE(created_at) <=', $endDate)
            ->groupBy('DATE(created_at)')
            ->orderBy('date', 'ASC')
            ->get()
            ->getResultArray();

        // Payment method breakdown
        $paymentMethods = $db->table('orders')
            ->select('payment_method, COUNT(*) as count, SUM(total_amount) as total')
            ->where('DATE(created_at) >=', $startDate)
            ->where('DATE(created_at) <=', $endDate)
            ->where('status !=', 'cancelled')
            ->groupBy('payment_method')
            ->get()
            ->getResultArray();

        // Top selling products in period
        $topProducts = $db->table('order_items oi')
            ->select('p.name, SUM(oi.quantity) as quantity_sold, SUM(oi.quantity * oi.price) as revenue')
            ->join('products p', 'p.id = oi.product_id')
            ->join('orders o', 'o.id = oi.order_id')
            ->where('DATE(o.created_at) >=', $startDate)
            ->where('DATE(o.created_at) <=', $endDate)
            ->where('o.status !=', 'cancelled')
            ->groupBy('oi.product_id')
            ->orderBy('quantity_sold', 'DESC')
            ->limit(10)
            ->get()
            ->getResultArray();

        return [
            'summary' => $summary,
            'daily_sales' => $dailySales,
            'payment_methods' => $paymentMethods,
            'top_products' => $topProducts
        ];
    }

    /**
     * Get product performance report data
     */
    private function getProductPerformanceReport($period)
    {
        $db = \Config\Database::connect();

        // Determine date filter based on period
        $dateFilter = '';
        switch ($period) {
            case 'week':
                $dateFilter = 'o.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)';
                break;
            case 'month':
                $dateFilter = 'o.created_at >= DATE_SUB(NOW(), INTERVAL 1 MONTH)';
                break;
            case 'quarter':
                $dateFilter = 'o.created_at >= DATE_SUB(NOW(), INTERVAL 3 MONTH)';
                break;
            case 'year':
                $dateFilter = 'o.created_at >= DATE_SUB(NOW(), INTERVAL 1 YEAR)';
                break;
            default:
                $dateFilter = 'o.created_at >= DATE_SUB(NOW(), INTERVAL 1 MONTH)';
        }

        // Product performance with profit analysis
        $productPerformance = $db->query("
            SELECT 
                p.id,
                p.name,
                p.price,
                p.cost_price,
                p.stock,
                c.name as category,
                COALESCE(SUM(oi.quantity), 0) as quantity_sold,
                COALESCE(SUM(oi.quantity * oi.price), 0) as revenue,
                COALESCE(SUM(oi.quantity * (oi.price - COALESCE(p.cost_price, 0))), 0) as profit,
                CASE 
                    WHEN p.price > 0 AND p.cost_price > 0 
                    THEN ROUND(((p.price - p.cost_price) / p.price) * 100, 2)
                    ELSE 0 
                END as profit_margin,
                COUNT(DISTINCT o.id) as order_count
            FROM products p
            LEFT JOIN categories c ON c.id = p.category_id
            LEFT JOIN order_items oi ON oi.product_id = p.id
            LEFT JOIN orders o ON o.id = oi.order_id AND o.status != 'cancelled' AND {$dateFilter}
            WHERE p.status = 'active'
            GROUP BY p.id
            ORDER BY quantity_sold DESC
        ")->getResultArray();

        // Category performance
        $categoryPerformance = $db->query("
            SELECT 
                c.name as category,
                COUNT(DISTINCT p.id) as product_count,
                COALESCE(SUM(oi.quantity), 0) as quantity_sold,
                COALESCE(SUM(oi.quantity * oi.price), 0) as revenue
            FROM categories c
            LEFT JOIN products p ON p.category_id = c.id AND p.status = 'active'
            LEFT JOIN order_items oi ON oi.product_id = p.id
            LEFT JOIN orders o ON o.id = oi.order_id AND o.status != 'cancelled' AND {$dateFilter}
            GROUP BY c.id
            ORDER BY revenue DESC
        ")->getResultArray();

        return [
            'product_performance' => $productPerformance,
            'category_performance' => $categoryPerformance,
            'period' => $period
        ];
    }

    /**
     * Get customer analysis report data
     */
    private function getCustomerAnalysisReport()
    {
        $db = \Config\Database::connect();

        // Customer segments by spending
        $customerSegments = $db->query("
            SELECT 
                CASE 
                    WHEN total_spent >= 5000 THEN 'VIP (₱5000+)'
                    WHEN total_spent >= 2000 THEN 'Premium (₱2000-₱4999)'
                    WHEN total_spent >= 500 THEN 'Regular (₱500-₱1999)'
                    ELSE 'New (Under ₱500)'
                END as segment,
                COUNT(*) as customer_count,
                AVG(total_spent) as avg_spent,
                SUM(total_spent) as total_revenue
            FROM (
                SELECT 
                    sa.id,
                    COALESCE(SUM(CASE WHEN o.status != 'cancelled' THEN o.total_amount ELSE 0 END), 0) as total_spent
                FROM students_auth sa
                LEFT JOIN orders o ON o.student_id = sa.id
                GROUP BY sa.id
            ) customer_totals
            GROUP BY segment
            ORDER BY avg_spent DESC
        ")->getResultArray();

        // Top customers
        $topCustomers = $db->query("
            SELECT 
                sp.name,
                sa.email,
                sp.student_id_number as cspc_id,
                COUNT(o.id) as order_count,
                SUM(CASE WHEN o.status != 'cancelled' THEN o.total_amount ELSE 0 END) as total_spent,
                AVG(CASE WHEN o.status != 'cancelled' THEN o.total_amount ELSE NULL END) as avg_order_value,
                MAX(o.created_at) as last_order_date
            FROM students_auth sa
            LEFT JOIN student_profiles sp ON sa.id = sp.student_id
            LEFT JOIN orders o ON o.student_id = sa.id
            GROUP BY sa.id
            HAVING total_spent > 0
            ORDER BY total_spent DESC
            LIMIT 20
        ")->getResultArray();

        // College/Program analysis
        $collegeAnalysis = $db->query("
            SELECT 
                sp.college,
                COUNT(DISTINCT sa.id) as student_count,
                COUNT(o.id) as order_count,
                SUM(CASE WHEN o.status != 'cancelled' THEN o.total_amount ELSE 0 END) as total_revenue,
                AVG(CASE WHEN o.status != 'cancelled' THEN o.total_amount ELSE NULL END) as avg_order_value
            FROM students_auth sa
            LEFT JOIN student_profiles sp ON sa.id = sp.student_id
            LEFT JOIN orders o ON o.student_id = sa.id
            WHERE sp.college IS NOT NULL AND sp.college != ''
            GROUP BY sp.college
            ORDER BY total_revenue DESC
        ")->getResultArray();

        return [
            'customer_segments' => $customerSegments,
            'top_customers' => $topCustomers,
            'college_analysis' => $collegeAnalysis
        ];
    }

    /**
     * Get inventory report data
     */
    private function getInventoryReport()
    {
        $db = \Config\Database::connect();

        // Inventory status
        $inventoryStatus = $db->query("
            SELECT 
                COUNT(*) as total_products,
                COUNT(CASE WHEN stock = 0 THEN 1 END) as out_of_stock,
                COUNT(CASE WHEN stock < 10 AND stock > 0 THEN 1 END) as low_stock,
                COUNT(CASE WHEN stock >= 10 THEN 1 END) as in_stock,
                SUM(stock * COALESCE(cost_price, 0)) as total_inventory_value,
                AVG(stock) as avg_stock_level
            FROM products 
            WHERE status = 'active'
        ")->getRowArray();

        // Products needing attention
        $productsNeedingAttention = $db->table('products p')
            ->select('p.name, p.stock, p.price, p.cost_price, c.name as category,
                     COALESCE(SUM(oi.quantity), 0) as total_sold')
            ->join('categories c', 'c.id = p.category_id', 'left')
            ->join('order_items oi', 'oi.product_id = p.id', 'left')
            ->join('orders o', 'o.id = oi.order_id AND o.status != "cancelled"', 'left')
            ->where('p.status', 'active')
            ->where('p.stock <', 10)
            ->groupBy('p.id')
            ->orderBy('p.stock', 'ASC')
            ->get()
            ->getResultArray();

        // Slow moving products (no sales in last 30 days)
        $slowMovingProducts = $db->query("
            SELECT 
                p.name,
                p.stock,
                p.price,
                c.name as category,
                COALESCE(MAX(o.created_at), 'Never') as last_sold
            FROM products p
            LEFT JOIN categories c ON c.id = p.category_id
            LEFT JOIN order_items oi ON oi.product_id = p.id
            LEFT JOIN orders o ON o.id = oi.order_id AND o.status != 'cancelled'
            WHERE p.status = 'active' 
            AND p.stock > 0
            AND (o.created_at IS NULL OR o.created_at < DATE_SUB(NOW(), INTERVAL 30 DAY))
            GROUP BY p.id
            ORDER BY last_sold ASC
        ")->getResultArray();

        return [
            'inventory_status' => $inventoryStatus,
            'products_needing_attention' => $productsNeedingAttention,
            'slow_moving_products' => $slowMovingProducts
        ];
    }

    /**
     * Get financial report data
     */
    private function getFinancialReport($startDate, $endDate)
    {
        $db = \Config\Database::connect();

        // Revenue and profit summary
        $financialSummary = $db->query("
            SELECT 
                SUM(CASE WHEN o.status != 'cancelled' THEN o.total_amount ELSE 0 END) as total_revenue,
                SUM(CASE WHEN o.status != 'cancelled' THEN oi.quantity * COALESCE(p.cost_price, 0) ELSE 0 END) as total_cost,
                SUM(CASE WHEN o.status != 'cancelled' THEN oi.quantity * (oi.price - COALESCE(p.cost_price, 0)) ELSE 0 END) as total_profit,
                COUNT(CASE WHEN o.status != 'cancelled' THEN 1 END) as successful_orders,
                COUNT(CASE WHEN o.status = 'cancelled' THEN 1 END) as cancelled_orders
            FROM orders o
            LEFT JOIN order_items oi ON oi.order_id = o.id
            LEFT JOIN products p ON p.id = oi.product_id
            WHERE DATE(o.created_at) >= ? AND DATE(o.created_at) <= ?
        ", [$startDate, $endDate])->getRowArray();

        // Monthly trend
        $monthlyTrend = $db->query("
            SELECT 
                DATE_FORMAT(o.created_at, '%Y-%m') as month,
                SUM(CASE WHEN o.status != 'cancelled' THEN o.total_amount ELSE 0 END) as revenue,
                SUM(CASE WHEN o.status != 'cancelled' THEN oi.quantity * COALESCE(p.cost_price, 0) ELSE 0 END) as cost,
                SUM(CASE WHEN o.status != 'cancelled' THEN oi.quantity * (oi.price - COALESCE(p.cost_price, 0)) ELSE 0 END) as profit
            FROM orders o
            LEFT JOIN order_items oi ON oi.order_id = o.id
            LEFT JOIN products p ON p.id = oi.product_id
            WHERE DATE(o.created_at) >= ? AND DATE(o.created_at) <= ?
            GROUP BY DATE_FORMAT(o.created_at, '%Y-%m')
            ORDER BY month ASC
        ", [$startDate, $endDate])->getResultArray();

        // Product profitability
        $productProfitability = $db->query("
            SELECT 
                p.name,
                SUM(oi.quantity) as quantity_sold,
                SUM(oi.quantity * oi.price) as revenue,
                SUM(oi.quantity * COALESCE(p.cost_price, 0)) as cost,
                SUM(oi.quantity * (oi.price - COALESCE(p.cost_price, 0))) as profit,
                CASE 
                    WHEN SUM(oi.quantity * oi.price) > 0 
                    THEN ROUND((SUM(oi.quantity * (oi.price - COALESCE(p.cost_price, 0))) / SUM(oi.quantity * oi.price)) * 100, 2)
                    ELSE 0 
                END as profit_margin
            FROM order_items oi
            JOIN products p ON p.id = oi.product_id
            JOIN orders o ON o.id = oi.order_id
            WHERE DATE(o.created_at) >= ? AND DATE(o.created_at) <= ?
            AND o.status != 'cancelled'
            GROUP BY oi.product_id
            ORDER BY profit DESC
            LIMIT 20
        ", [$startDate, $endDate])->getResultArray();

        return [
            'financial_summary' => $financialSummary,
            'monthly_trend' => $monthlyTrend,
            'product_profitability' => $productProfitability
        ];
    }

    private function isAdminLoggedIn(): bool
    {
        return $this->session->get('admin_logged_in') && $this->session->get('admin_id');
    }
    
    /**
     * Test endpoint to check current data
     */
    public function testData()
    {
        if (!$this->isAdminLoggedIn()) {
            return $this->response->setJSON(['error' => 'Unauthorized'])->setStatusCode(401);
        }

        $db = \Config\Database::connect();
        
        $testData = [
            'orders' => $db->query("SELECT COUNT(*) as count, status FROM orders GROUP BY status")->getResultArray(),
            'products' => $db->query("SELECT COUNT(*) as count FROM products")->getRowArray(),
            'students' => $db->query("SELECT COUNT(*) as count FROM students_auth")->getRowArray(),
            'recent_orders' => $db->query("SELECT order_number, total_amount, status, created_at FROM orders ORDER BY created_at DESC LIMIT 5")->getResultArray()
        ];
        
        return $this->response->setJSON($testData);
    }
}