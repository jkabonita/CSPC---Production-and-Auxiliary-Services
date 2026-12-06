<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Models\ProductModel;
use App\Models\ProductVariationModel;

class ProductController extends BaseController
{
    protected $productModel;
    protected $variationModel;
    
    public function __construct()
    {
        helper(['form', 'url', 'ProductImage']);
        $this->productModel = new ProductModel();
        $this->variationModel = new ProductVariationModel();
    }

    /**
     * Get all available products with stock > 0 (for Add Products modal)
     * GET /api/products or GET /api/products/available
     */
    public function index()
    {
        try {
            $db = \Config\Database::connect();
            
            // Get all products with their categories
            // Note: production DB may not have 'status' column, so we don't filter by it
            $builder = $db->table('products');
            $builder->select('products.*, categories.name as category_name');
            $builder->join('categories', 'products.category_id = categories.id', 'left');
            $builder->orderBy('products.name', 'ASC');
            
            $query = $builder->get();
            
            // Check if query failed
            if ($query === false) {
                log_message('error', '[API-PRODUCTS] Query failed. DB Error: ' . print_r($db->error(), true));
                
                // Fallback: Try without join if categories table has issues
                $builder2 = $db->table('products');
                $builder2->select('products.*');
                $builder2->orderBy('products.name', 'ASC');
                $query = $builder2->get();
                
                if ($query === false) {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Database query failed',
                        'error' => $db->error(),
                        'timestamp' => date('c')
                    ])->setStatusCode(500);
                }
            }
            
            $products = $query->getResultArray();
            
            $formattedProducts = [];
            
            foreach ($products as $product) {
                // Get variations with options for this product
                $variations = $this->variationModel->getProductVariationsWithOptions($product['id']);
                $hasVariations = !empty($variations);
                
                // Calculate available stock
                $baseStock = (int)$product['stock'];
                $availableStock = $baseStock;
                
                // If product has variations, calculate minimum stock from variation options
                if ($hasVariations) {
                    $variationStocks = [];
                    foreach ($variations as $variation) {
                        if (!empty($variation['options'])) {
                            foreach ($variation['options'] as $option) {
                                if (isset($option['stock_adjustment'])) {
                                    $variationStocks[] = (int)$option['stock_adjustment'];
                                }
                            }
                        }
                    }
                    
                    // Sum all variation option stocks if available
                    if (!empty($variationStocks)) {
                        $availableStock = array_sum($variationStocks);
                    }
                }
                
                // Skip products with 0 stock
                if ($availableStock <= 0) {
                    continue;
                }
                
                // Format variations data
                $formattedVariations = [];
                foreach ($variations as $variation) {
                    $formattedOptions = [];
                    if (!empty($variation['options'])) {
                        foreach ($variation['options'] as $option) {
                            $formattedOptions[] = [
                                'id' => $option['id'],
                                'option_name' => $option['option_name'],
                                'price_adjustment' => (float)($option['price_adjustment'] ?? 0),
                                'stock_adjustment' => (int)($option['stock_adjustment'] ?? 0),
                                'sort_order' => (int)($option['sort_order'] ?? 0),
                                'is_active' => (bool)($option['is_active'] ?? true)
                            ];
                        }
                    }

                    $formattedVariations[] = [
                        'id' => $variation['id'],
                        'variation_name' => $variation['variation_name'],
                        'is_required' => (bool)($variation['is_required'] ?? false),
                        'sort_order' => (int)($variation['sort_order'] ?? 0),
                        'options' => $formattedOptions
                    ];
                }
                
                // Get image URL safely
                $imageUrl = base_url('images/branding/paxs-logo.png'); // Default placeholder
                if (function_exists('getProductImageUrl')) {
                    $imageUrl = getProductImageUrl($product['image'] ?? null);
                } elseif (!empty($product['image'])) {
                    $imageUrl = base_url('product-image/' . $product['image']);
                }
                
                $formattedProducts[] = [
                    'id' => $product['id'],
                    'name' => $product['name'],
                    'description' => $product['description'] ?? '',
                    'price' => (float)$product['price'],
                    'stock' => $availableStock,
                    'base_stock' => $baseStock,
                    'image' => $product['image'] ?? null,
                    'image_url' => $imageUrl,
                    'category_id' => $product['category_id'] ?? null,
                    'category_name' => $product['category_name'] ?? 'Uncategorized',
                    'has_variations' => $hasVariations,
                    'variations' => $formattedVariations
                ];
            }
            
            log_message('info', '[API-PRODUCTS] Returning ' . count($formattedProducts) . ' available products');
            
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Products retrieved successfully',
                'data' => $formattedProducts,
                'count' => count($formattedProducts),
                'timestamp' => date('c')
            ])->setStatusCode(200);
            
        } catch (\Exception $e) {
            log_message('error', '[API-PRODUCTS] Error listing products: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error retrieving products: ' . $e->getMessage(),
                'timestamp' => date('c')
            ])->setStatusCode(500);
        }
    }

    /**
     * Get product details by ID
     */
    public function getProduct($productId = null)
    {
        try {
            if (!$productId) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Product ID is required',
                    'timestamp' => date('c')
                ])->setStatusCode(400);
            }

            $product = $this->productModel->getProductWithCategory($productId);
            
            if (!$product) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Product not found',
                    'timestamp' => date('c')
                ])->setStatusCode(404);
            }

            // Get variations with options
            $variations = $this->variationModel->getProductVariationsWithOptions($productId);
            $hasVariations = !empty($variations);
            
            // Format variations data
            $formattedVariations = [];
            foreach ($variations as $variation) {
                $formattedOptions = [];
                if (!empty($variation['options'])) {
                    foreach ($variation['options'] as $option) {
                        $formattedOptions[] = [
                            'id' => $option['id'],
                            'option_name' => $option['option_name'],
                            'price_adjustment' => (float)($option['price_adjustment'] ?? 0),
                            'stock_adjustment' => (int)($option['stock_adjustment'] ?? 0),
                            'sort_order' => (int)($option['sort_order'] ?? 0),
                            'is_active' => (bool)($option['is_active'] ?? true)
                        ];
                    }
                }

                $formattedVariations[] = [
                    'id' => $variation['id'],
                    'variation_name' => $variation['variation_name'],
                    'is_required' => (bool)($variation['is_required'] ?? false),
                    'sort_order' => (int)($variation['sort_order'] ?? 0),
                    'options' => $formattedOptions
                ];
            }
            
            // Format product data
            $formattedProduct = [
                'id' => $product['id'],
                'name' => $product['name'],
                'description' => $product['description'],
                'price' => (float)$product['price'],
                'cost_price' => (float)($product['cost_price'] ?? 0),
                'stock' => (int)$product['stock'],
                'image' => $product['image'],
                'image_url' => getProductImageUrl($product['image']),
                'category_id' => $product['category_id'],
                'category_name' => $product['category_name'] ?? 'Uncategorized',
                'sku' => $product['sku'],
                'created_at' => $product['created_at'],
                'updated_at' => $product['updated_at'],
                'has_variations' => $hasVariations,
                'variations' => $formattedVariations
            ];

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Product retrieved successfully',
                'data' => $formattedProduct,
                'timestamp' => date('c')
            ])->setStatusCode(200);

        } catch (\Exception $e) {
            log_message('error', '[API] Get product error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Internal server error',
                'timestamp' => date('c')
            ])->setStatusCode(500);
        }
    }

    /**
     * Get product variations by product ID
     */
    public function getProductVariations($productId = null)
    {
        try {
            if (!$productId) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Product ID is required',
                    'timestamp' => date('c')
                ])->setStatusCode(400);
            }

            // Check if product exists
            $product = $this->productModel->find($productId);
            if (!$product) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Product not found',
                    'timestamp' => date('c')
                ])->setStatusCode(404);
            }

            // Get variations with options
            $variations = $this->variationModel->getProductVariationsWithOptions($productId);

            // Format variations data
            $formattedVariations = [];
            foreach ($variations as $variation) {
                $formattedOptions = [];
                if (!empty($variation['options'])) {
                    foreach ($variation['options'] as $option) {
                        $formattedOptions[] = [
                            'id' => $option['id'],
                            'option_name' => $option['option_name'],
                            'price_adjustment' => (float)($option['price_adjustment'] ?? 0),
                            'stock_adjustment' => (int)($option['stock_adjustment'] ?? 0),
                            'sort_order' => (int)($option['sort_order'] ?? 0),
                            'is_active' => (bool)($option['is_active'] ?? true)
                        ];
                    }
                }

                $formattedVariations[] = [
                    'id' => $variation['id'],
                    'variation_name' => $variation['variation_name'],
                    'is_required' => (bool)($variation['is_required'] ?? false),
                    'sort_order' => (int)($variation['sort_order'] ?? 0),
                    'options' => $formattedOptions
                ];
            }

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Product variations retrieved successfully',
                'data' => $formattedVariations,
                'timestamp' => date('c')
            ])->setStatusCode(200);

        } catch (\Exception $e) {
            log_message('error', '[API] Get product variations error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Internal server error',
                'timestamp' => date('c')
            ])->setStatusCode(500);
        }
    }

    /**
     * Check if product has variations
     */
    public function hasVariations($productId = null)
    {
        try {
            if (!$productId) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Product ID is required',
                    'timestamp' => date('c')
                ])->setStatusCode(400);
            }

            // Check if product exists
            $product = $this->productModel->find($productId);
            if (!$product) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Product not found',
                    'timestamp' => date('c')
                ])->setStatusCode(404);
            }

            // Get variations count
            $variationsCount = $this->variationModel->where('product_id', $productId)->countAllResults();
            $hasVariations = $variationsCount > 0;

            // Get required variations count
            $requiredVariationsCount = $this->variationModel->where('product_id', $productId)
                                                           ->where('is_required', 1)
                                                           ->countAllResults();
            $hasRequiredVariations = $requiredVariationsCount > 0;

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Product variation status retrieved successfully',
                'data' => [
                    'has_variations' => $hasVariations,
                    'variations_count' => $variationsCount,
                    'has_required_variations' => $hasRequiredVariations,
                    'required_variations_count' => $requiredVariationsCount
                ],
                'timestamp' => date('c')
            ])->setStatusCode(200);

        } catch (\Exception $e) {
            log_message('error', '[API] Check product variations error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Internal server error',
                'timestamp' => date('c')
            ])->setStatusCode(500);
        }
    }

    /**
     * Get available stock for product with selected variations
     * POST /api/products/{id}/stock
     * Body: { selected_variations: [{variation_id, option_id, option_name}] }
     * 
     * ABSOLUTE STOCK LOGIC:
     * - stock_adjustment IS the actual stock (not base + adjustment)
     * - Base stock is IGNORED when variations exist
     */
    public function getVariationStock($productId = null)
    {
        try {
            if (!$productId) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Product ID is required'
                ])->setStatusCode(400);
            }

            // Get product
            $product = $this->productModel->find($productId);
            if (!$product) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Product not found'
                ])->setStatusCode(404);
            }

            $baseStock = (int)$product['stock'];
            
            // Get selected variations from POST body
            $data = $this->request->getJSON(true);
            $selectedVariations = $data['selected_variations'] ?? [];

            log_message('info', '[PRODUCT-STOCK-API] Request for product ' . $productId . ', variations: ' . json_encode($selectedVariations));

            // If no variations selected, return base stock
            if (empty($selectedVariations)) {
                log_message('info', '[PRODUCT-STOCK-API] No variations, returning base stock: ' . $baseStock);
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Stock retrieved successfully',
                    'available_stock' => $baseStock,
                    'base_stock' => $baseStock,
                    'has_variations' => false
                ])->setStatusCode(200);
            }

            // Calculate stock with variations: stock_adjustment as ABSOLUTE value
            // NOTE: When variations exist, stock_adjustment represents the TOTAL available stock,
            // not an adjustment to base_stock. Base stock is ignored when variations are selected.
            $db = \Config\Database::connect();
            $stockAdjustments = [];
            
            foreach ($selectedVariations as $variation) {
                if (isset($variation['option_id'])) {
                    $optionId = (int)$variation['option_id'];
                    
                    log_message('info', '[PRODUCT-STOCK-API] Querying option_id: ' . $optionId);
                    
                    // Get stock_adjustment from variation option
                    $query = $db->query(
                        "SELECT id, stock_adjustment FROM product_variation_options WHERE id = ?",
                        [$optionId]
                    );
                    
                    $result = $query->getRow();
                    if ($result !== null) {
                        $adjustment = (int)($result->stock_adjustment ?? 0);
                        $stockAdjustments[] = $adjustment;
                        
                        log_message('info', '[PRODUCT-STOCK-API] Option ' . $optionId . ' absolute stock: ' . $adjustment);
                    } else {
                        log_message('warning', '[PRODUCT-STOCK-API] Option ' . $optionId . ' not found in database');
                    }
                } else {
                    log_message('warning', '[PRODUCT-STOCK-API] Variation missing option_id: ' . json_encode($variation));
                }
            }
            
            // When variations are selected, use stock_adjustment as ABSOLUTE value (not additive)
            // The minimum stock among all selected options determines availability (most restrictive)
            if (!empty($stockAdjustments)) {
                $minStock = min($stockAdjustments);
                $finalStock = $minStock; // ABSOLUTE value, not base + adjustment
                
                log_message('info', '[PRODUCT-STOCK-API] Product ' . $productId . ' - Variation absolute stock: ' . $minStock . ' (base stock ' . $baseStock . ' ignored)');
                
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Variation stock retrieved successfully',
                    'available_stock' => max(0, $finalStock), // Ensure non-negative
                    'base_stock' => 0, // Base stock not used when variations are selected
                    'stock_adjustment' => $minStock,
                    'has_variations' => true,
                    'note' => 'Stock from variation (absolute value, base stock ignored)'
                ])->setStatusCode(200);
            }
            
            // No stock adjustments found, return base stock
            log_message('warning', '[PRODUCT-STOCK-API] No stock adjustments found, returning base stock: ' . $baseStock);
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Stock retrieved successfully (no adjustments)',
                'available_stock' => $baseStock,
                'base_stock' => $baseStock,
                'has_variations' => true
            ])->setStatusCode(200);
            
        } catch (\Exception $e) {
            log_message('error', '[PRODUCT-STOCK-API] Error: ' . $e->getMessage());
            log_message('error', '[PRODUCT-STOCK-API] Stack trace: ' . $e->getTraceAsString());
            
            // Fallback to base stock on error
            $product = $this->productModel->find($productId);
            $baseStock = $product ? (int)$product['stock'] : 0;
            
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Stock retrieved (fallback to base)',
                'available_stock' => $baseStock,
                'error' => $e->getMessage()
            ])->setStatusCode(200);
        }
    }

    /**
     * Validate stock for multiple products at once (batch validation)
     * Used before submitting order to cashier to ensure stock is still available
     * 
     * CRITICAL: Aggregates quantities by product ID to catch duplicate product entries!
     * Example: If stock=185 and user has row1(185) + row2(10) for same product = 195 total = INVALID
     * 
     * POST /api/products/validate-stock
     * Body: { items: [{ product_id, quantity, variations: [{variation_id, option_id}] }] }
     * 
     * Returns: {
     *   success: true/false,
     *   valid: true/false,
     *   items: [{ product_id, product_name, requested_qty, available_stock, valid: true/false }],
     *   errors: ["Product X: only 5 available, you requested 10"]
     * }
     */
    public function validateStock()
    {
        try {
            log_message('info', '[VALIDATE-STOCK] Starting batch stock validation');
            
            $data = $this->request->getJSON(true);
            $items = $data['items'] ?? [];
            
            if (empty($items)) {
                return $this->response->setJSON([
                    'success' => true,
                    'valid' => true,
                    'message' => 'No items to validate',
                    'items' => [],
                    'errors' => [],
                    'timestamp' => date('c')
                ])->setStatusCode(200);
            }
            
            log_message('info', '[VALIDATE-STOCK] Validating ' . count($items) . ' items: ' . json_encode($items));
            
            $db = \Config\Database::connect();
            
            // *** CRITICAL FIX: Aggregate quantities by product_id ***
            // This catches cases where same product appears multiple times (original + added)
            $aggregatedByProduct = [];
            
            foreach ($items as $item) {
                $productId = (int)($item['product_id'] ?? 0);
                $requestedQty = (int)($item['quantity'] ?? 0);
                $variations = $item['variations'] ?? [];
                
                if ($productId <= 0) {
                    log_message('warning', '[VALIDATE-STOCK] Invalid product_id: ' . json_encode($item));
                    continue;
                }
                
                // Create a unique key for product+variation combination
                // If product has variations, include option IDs in key
                $variationKey = '';
                if (!empty($variations)) {
                    $optionIds = array_map(function($v) { return $v['option_id'] ?? 0; }, $variations);
                    sort($optionIds);
                    $variationKey = '_opt_' . implode('_', $optionIds);
                }
                
                $aggregateKey = $productId . $variationKey;
                
                if (!isset($aggregatedByProduct[$aggregateKey])) {
                    $aggregatedByProduct[$aggregateKey] = [
                        'product_id' => $productId,
                        'total_qty' => 0,
                        'variations' => $variations,
                        'item_indices' => [] // Track which original items this aggregation covers
                    ];
                }
                
                $aggregatedByProduct[$aggregateKey]['total_qty'] += $requestedQty;
                $aggregatedByProduct[$aggregateKey]['item_indices'][] = count($aggregatedByProduct[$aggregateKey]['item_indices']);
            }
            
            log_message('info', '[VALIDATE-STOCK] Aggregated into ' . count($aggregatedByProduct) . ' unique product/variation combos');
            
            $validationResults = [];
            $errors = [];
            $allValid = true;
            
            foreach ($aggregatedByProduct as $aggregateKey => $aggData) {
                $productId = $aggData['product_id'];
                $totalRequestedQty = $aggData['total_qty'];
                $variations = $aggData['variations'];
                
                // Get product info
                $product = $this->productModel->find($productId);
                if (!$product) {
                    log_message('warning', '[VALIDATE-STOCK] Product not found: ' . $productId);
                    $validationResults[] = [
                        'product_id' => $productId,
                        'product_name' => 'Unknown Product',
                        'requested_qty' => $totalRequestedQty,
                        'available_stock' => 0,
                        'valid' => false,
                        'error' => 'Product not found'
                    ];
                    $errors[] = "Product ID {$productId}: not found in system";
                    $allValid = false;
                    continue;
                }
                
                $productName = $product['name'];
                $baseStock = (int)$product['stock'];
                $availableStock = $baseStock;
                
                // If variations provided, calculate stock from variation options
                if (!empty($variations)) {
                    $stockAdjustments = [];
                    
                    foreach ($variations as $variation) {
                        $optionId = (int)($variation['option_id'] ?? 0);
                        
                        if ($optionId > 0) {
                            // Query variation option stock
                            $query = $db->query(
                                "SELECT pvo.stock_adjustment, pvo.option_name, pv.variation_name 
                                 FROM product_variation_options pvo 
                                 LEFT JOIN product_variations pv ON pvo.variation_id = pv.id 
                                 WHERE pvo.id = ?",
                                [$optionId]
                            );
                            
                            $optionResult = $query->getRow();
                            if ($optionResult) {
                                $stockAdjustments[] = (int)($optionResult->stock_adjustment ?? 0);
                                log_message('info', '[VALIDATE-STOCK] Product ' . $productId . ' option ' . $optionId . ' (' . $optionResult->option_name . '): stock=' . $optionResult->stock_adjustment);
                            }
                        }
                    }
                    
                    // Use minimum stock among selected options (most restrictive)
                    if (!empty($stockAdjustments)) {
                        $availableStock = min($stockAdjustments);
                    }
                }
                
                // Ensure stock is non-negative
                $availableStock = max(0, $availableStock);
                
                // Check if TOTAL requested quantity exceeds available stock
                $isValid = $totalRequestedQty <= $availableStock;
                
                if (!$isValid) {
                    $allValid = false;
                    if ($availableStock == 0) {
                        $errors[] = "{$productName}: Out of stock (you're trying to order {$totalRequestedQty} total)";
                    } else {
                        $errors[] = "{$productName}: Only {$availableStock} available, but you're trying to order {$totalRequestedQty} total (including duplicates)";
                    }
                    log_message('warning', '[VALIDATE-STOCK] AGGREGATED Stock exceeded: ' . $productName . ' - total_requested=' . $totalRequestedQty . ', available=' . $availableStock);
                }
                
                $validationResults[] = [
                    'product_id' => $productId,
                    'product_name' => $productName,
                    'requested_qty' => $totalRequestedQty,
                    'available_stock' => $availableStock,
                    'current_stock' => $availableStock, // Alias for client compatibility
                    'valid' => $isValid,
                    'error' => $isValid ? null : ($availableStock == 0 ? 'Out of stock' : 'Insufficient stock - aggregated total exceeds available'),
                    'aggregated_from_items' => count($aggData['item_indices'])
                ];
            }
            
            log_message('info', '[VALIDATE-STOCK] Validation complete. All valid: ' . ($allValid ? 'YES' : 'NO') . ', Errors: ' . count($errors));
            
            return $this->response->setJSON([
                'success' => true,
                'valid' => $allValid,
                'message' => $allValid ? 'All items have sufficient stock' : 'Some items have insufficient stock',
                'items' => $validationResults,
                'data' => $validationResults, // Alias for client compatibility
                'errors' => $errors,
                'timestamp' => date('c')
            ])->setStatusCode(200);
            
        } catch (\Exception $e) {
            log_message('error', '[VALIDATE-STOCK] Error: ' . $e->getMessage());
            log_message('error', '[VALIDATE-STOCK] Stack trace: ' . $e->getTraceAsString());
            
            return $this->response->setJSON([
                'success' => false,
                'valid' => false,
                'message' => 'Error validating stock: ' . $e->getMessage(),
                'items' => [],
                'data' => [],
                'errors' => ['Server error: ' . $e->getMessage()],
                'timestamp' => date('c')
            ])->setStatusCode(500);
        }
    }
}