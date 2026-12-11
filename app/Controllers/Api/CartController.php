<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Models\ShoppingCartModel;
use App\Models\ProductModel;
use App\Services\ActivityLogger;
use CodeIgniter\HTTP\ResponseInterface;

class CartController extends BaseController
{
    protected $cartModel;
    protected $productModel;
    protected $activityLogger;
    
    public function __construct()
    {
        helper(['form', 'url', 'ProductImage']);
        $this->cartModel = new ShoppingCartModel();
        $this->productModel = new ProductModel();
        $this->activityLogger = new ActivityLogger();
    }

    /**
     * Get cart items (alias for getItems for route compatibility)
     */
    public function index()
    {
        return $this->getItems();
    }

    private function ownsItem($cartItemId, $studentId): bool
    {
        $item = $this->cartModel->find($cartItemId);
        return $item && (int) $item['student_id'] === (int) $studentId;
    }

    public function getCartCount()
    {
        $studentId = session()->get('student_id');
        if (!$studentId) return $this->response->setStatusCode(401)->setJSON(['success' => false, 'cart_count' => 0]);
        $count = $this->cartModel->getCartItemCount($studentId);
        return $this->response->setJSON(['success' => true, 'cart_count' => $count, 'count' => $count]);
    }

    public function clearCart()
    {
        $studentId = session()->get('student_id');
        if (!$studentId) return $this->response->setStatusCode(401)->setJSON(['success' => false]);
        if (!$this->cartModel->clearCart($studentId)) return $this->response->setStatusCode(500)->setJSON(['success' => false]);
        session()->set('cart_count', 0);
        return $this->response->setJSON(['success' => true, 'cart_count' => 0]);
    }

    /**
     * Add item to cart - Enhanced for real-time updates
     */
    public function addItem()
    {
        try {
            log_message('debug', '[CART-ADD] ========== START ADD ITEM REQUEST ==========');
            
            $studentId = session()->get('student_id');
            
            log_message('info', '[CART] Add item request - Student ID: ' . ($studentId ?: 'not logged in'));
            
            if (!$studentId || $studentId == '0' || $studentId === 0) {
                log_message('warning', '[CART] Add item failed - User not authenticated or invalid ID (id=' . $studentId . ')');
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Please log in to add items to cart',
                    'cart_count' => 0,
                    'cartCount' => 0
                ])->setStatusCode(401);
            }
            
            // Get data from both JSON and form post for compatibility
            $data = $this->request->getJSON(true);
            if (!$data) {
                $data = [
                    'product_id' => $this->request->getPost('product_id'),
                    'quantity' => $this->request->getPost('quantity') ?? 1,
                    'selected_variations' => $this->request->getPost('selected_variations'),
                    'variation_price_adjustment' => $this->request->getPost('variation_price_adjustment')
                ];
            }
            
            // Validate required fields
            if (empty($data['product_id'])) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Product ID is required',
                    'cart_count' => $this->cartCountForStudent($studentId),
                    'cartCount' => $this->cartCountForStudent($studentId)
                ])->setStatusCode(400);
            }

            $productId = $data['product_id'];
            $quantity = max(1, (int)($data['quantity'] ?? 1));
            
            // Handle variations data - support multiple formats
            $selectedVariations = $data['selected_variations'] ?? $data['variations'] ?? null;
            $variationPriceAdjustment = (float)($data['variation_price_adjustment'] ?? 0);
            
            // Convert variations array format to JSON string if needed
            $variationsJson = null;
            if (!empty($selectedVariations)) {
                if (is_string($selectedVariations)) {
                    $variationsJson = $selectedVariations;
                } elseif (is_array($selectedVariations)) {
                    // Check if it's an array of variation objects (from modal)
                    if (isset($selectedVariations[0]['variation_id'])) {
                        // Simply store the variation data as JSON
                        // The data already contains variation_id, option_id, and option_name
                        $variationsJson = json_encode($selectedVariations);
                        
                        log_message('info', '[CART] Processing variation objects for product ' . $productId);
                    } else {
                        // Already in key-value format
                        $variationsJson = json_encode($selectedVariations);
                    }
                } else {
                    $variationsJson = json_encode($selectedVariations);
                }
                
                log_message('info', '[CART] Processed variations for product ' . $productId . ': ' . $variationsJson);
            }

            // Validate product exists
            $product = $this->productModel->find($productId);
            if (!$product) {
                log_message('warning', '[CART] Add item failed - Product not found: ' . $productId);
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Product not found or unavailable',
                    'cart_count' => $this->cartCountForStudent($studentId),
                    'cartCount' => $this->cartCountForStudent($studentId)
                ])->setStatusCode(404);
            }

            // Check stock availability - UPDATED TO SUPPORT VARIATION-SPECIFIC STOCK
            $existingCartItem = $this->cartModel->getCartItem($studentId, $productId, $variationsJson);
            $existingQuantity = $existingCartItem ? $existingCartItem['quantity'] : 0;
            $totalRequestedQuantity = $existingQuantity + $quantity;
            
            // Get available stock (consider variation stock if variations selected)
            $availableStock = $this->getAvailableStock($productId, $variationsJson);
            
            if ($availableStock < $totalRequestedQuantity) {
                $availableToAdd = max(0, $availableStock - $existingQuantity);
                log_message('warning', '[CART] Add failed - Insufficient stock. Product: ' . $productId . ', Existing: ' . $existingQuantity . ', Requested: ' . $quantity . ', Available to add: ' . $availableToAdd . ', Total stock: ' . $availableStock);
                
                if ($availableToAdd == 0) {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Cannot add more items. You already have the maximum available quantity (' . $availableStock . ') in your cart.',
                        'cart_count' => $this->cartCountForStudent($studentId),
                        'cartCount' => $this->cartCountForStudent($studentId)
                    ])->setStatusCode(409);
                } else {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Cannot add ' . $quantity . ' items. Only ' . $availableToAdd . ' more can be added (Total stock: ' . $availableStock . ', You have: ' . $existingQuantity . ').',
                        'cart_count' => $this->cartCountForStudent($studentId),
                        'cartCount' => $this->cartCountForStudent($studentId)
                    ])->setStatusCode(409);
                }
            }

            // Add to cart using database
            if ($this->cartModel->addToCart($studentId, $productId, $quantity, $variationsJson, $variationPriceAdjustment)) {
                // Log activity
                try {
                    $this->activityLogger->logAddToCart(
                        $studentId,
                        $productId,
                        $product['name'],
                        $quantity,
                        $product['price']
                    );
                } catch (\Exception $e) {
                    log_message('error', 'Failed to log add to cart activity: ' . $e->getMessage());
                }
                
                $cartCount = $this->cartModel->getCartItemCount($studentId);
                
                // Update session cart count for immediate access
                session()->set('cart_count', $cartCount);
                
                log_message('info', '[CART] Item added successfully - Student: ' . $studentId . ', Product: ' . $productId . ', Quantity: ' . $quantity . ', New Cart Count: ' . $cartCount);
                
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Item added to cart successfully!',
                    'data' => [
                        'product_name' => $product['name'],
                        'quantity_added' => $quantity
                    ],
                    'cart_count' => $cartCount,
                    'cartCount' => $cartCount
                ])->setStatusCode(200);
            } else {
                log_message('error', '[CART] Database error adding item - Student: ' . $studentId . ', Product: ' . $productId);
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Failed to add item to cart',
                    'cart_count' => $this->cartCountForStudent($studentId),
                    'cartCount' => $this->cartCountForStudent($studentId)
                ])->setStatusCode(500);
            }

        } catch (\Exception $e) {
            log_message('error', '[CART] Exception adding item: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'An error occurred while adding item to cart',
                'cart_count' => $this->cartCountForStudent($studentId ?? null),
                'cartCount' => $this->cartCountForStudent($studentId ?? null)
            ])->setStatusCode(500);
        }
    }

    /**
     * Get cart items
     */
    public function getItems()
    {
        try {
            // ====================================================================
            // COMPREHENSIVE SESSION DEBUGGING FOR CART API
            // ====================================================================
            $sessionId = session_id();
            $studentId = session()->get('student_id');
            $studentLoggedIn = session()->get('student_logged_in');
            $studentEmail = session()->get('student_email');
            
            log_message('info', '[CART-API-AUTH] === SESSION DEBUG ===');
            log_message('info', '[CART-API-AUTH] Session ID: ' . $sessionId);
            log_message('info', '[CART-API-AUTH] student_id: ' . ($studentId ?? 'NULL'));
            log_message('info', '[CART-API-AUTH] student_logged_in: ' . ($studentLoggedIn ? 'TRUE' : 'FALSE'));
            log_message('info', '[CART-API-AUTH] student_email: ' . ($studentEmail ?? 'NULL'));
            log_message('info', '[CART-API-AUTH] Request headers: ' . json_encode($this->request->getHeaders()));
            log_message('info', '[CART-API-AUTH] Session cookie: ' . ($_COOKIE['ci_session'] ?? 'NOT SET'));
            
            // Check if session is properly initialized
            if (!session()->has('student_id') && session()->has('student_logged_in')) {
                log_message('warning', '[CART-API-AUTH] Session mismatch: student_logged_in set but student_id missing!');
            }
            
            // IMPORTANT: Check for both empty student_id AND invalid id=0
            // student_id=0 can occur when database table had no AUTO_INCREMENT
            if (!$studentId || $studentId == '0' || $studentId === 0) {
                $reason = !$studentId ? 'student_id is empty' : 'student_id is 0 (invalid)';
                log_message('warning', '[CART-API-AUTH] Cart access denied - ' . $reason);
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Please log in to view cart',
                    'cart_items' => [],
                    'cart_count' => 0,
                    'total' => 0,
                    'debug' => [
                        'session_id' => substr($sessionId, 0, 16),
                        'student_logged_in' => $studentLoggedIn,
                        'student_id' => $studentId,
                        'reason' => $reason
                    ]
                ])->setStatusCode(401);
            }
            
            log_message('info', '[CART-API-AUTH] Access granted for student ID: ' . $studentId);

            $cartItems = $this->cartModel->getCartItemsWithProduct($studentId);
            $cartCount = $this->cartModel->getCartItemCount($studentId);
            // Note: We'll recalculate the total using ABSOLUTE pricing logic below

            // Format cart items for frontend WITH VARIATION DATA AND VARIATION-SPECIFIC STOCK
            $formattedItems = [];
            foreach ($cartItems as $item) {
                // Get variation-specific stock if variations exist
                $stockCount = (int)$item['stock']; // Default to base product stock
                if (!empty($item['selected_variations'])) {
                    $variationStock = $this->getAvailableStock($item['product_id'], $item['selected_variations']);
                    if ($variationStock >= 0) {
                        $stockCount = $variationStock;
                    }
                }
                
                $formattedItem = [
                    'id' => $item['id'],
                    'product_id' => $item['product_id'],
                    'name' => $item['name'],
                    'sku' => $item['sku'] ?? 'N/A',
                    'category' => $item['category_name'] ?? 'Uncategorized',
                    'price' => (float)$item['price'],
                    'image' => $item['image'] ?? 'productplaceholder.png',
                    'image_path' => getProductImageUrl($item['image'], true),
                    'quantity' => (int)$item['quantity'],
                    'subtotal' => (float)$item['price'] * (int)$item['quantity'],
                    'stock' => $stockCount, // UPDATED: Now returns variation-specific stock
                    'added_at' => $item['created_at'],
                    // VARIATION DATA
                    'selected_variations' => $item['selected_variations'] ?? null,
                    'parsed_variations' => $item['parsed_variations'] ?? null,
                    'variation_price_adjustment' => (float)($item['variation_price_adjustment'] ?? 0)
                ];
                
                // ABSOLUTE PRICING: If variation has price_adjustment > 0, use it as final price
                // Otherwise, use base product price
                // Do NOT add base price to variation price
                if (!empty($item['variation_price_adjustment']) && $item['variation_price_adjustment'] > 0) {
                    // ABSOLUTE pricing - variation price IS the final price
                    $finalPrice = (float)$item['variation_price_adjustment'];
                    $formattedItem['adjusted_price'] = $finalPrice;
                    $formattedItem['subtotal'] = $finalPrice * (int)$item['quantity'];
                } else {
                    // No variation price or price = 0, use base price
                    $formattedItem['adjusted_price'] = (float)$item['price'];
                    $formattedItem['subtotal'] = (float)$item['price'] * (int)$item['quantity'];
                }
                
                $formattedItems[] = $formattedItem;
            }
            
            // Calculate cart total using ABSOLUTE pricing (sum of corrected subtotals)
            $cartTotal = array_sum(array_column($formattedItems, 'subtotal'));

            return $this->response->setJSON([
                'success' => true,
                'cart_items' => $formattedItems,
                'items' => $formattedItems,
                'cart_count' => $cartCount,
                'count' => $cartCount,
                'total' => $cartTotal,
                'formatted_total' => '₱' . number_format($cartTotal, 2)
            ])->setStatusCode(200);

        } catch (\Exception $e) {
            log_message('error', '[CART] Exception getting cart items: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Failed to retrieve cart items',
                'cart_items' => [],
                'cart_count' => 0,
                'total' => 0
            ])->setStatusCode(500);
        }
    }

    /**
     * Update cart item quantity
     */
    public function updateItem()
    {
        try {
            $studentId = session()->get('student_id');
            
            if (!$studentId) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Please log in to update cart'
                ])->setStatusCode(401);
            }

            $data = $this->request->getJSON(true);
            $cartItemId = $data['cart_item_id'] ?? null;
            $quantity = (int)($data['quantity'] ?? 1);

            if (!$cartItemId || $quantity < 1) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Invalid cart item ID or quantity'
                ])->setStatusCode(400);
            }

            if (!$this->ownsItem($cartItemId, $studentId)) {
                return $this->response->setStatusCode(404)->setJSON(['success' => false, 'message' => 'Cart item not found']);
            }
            if ($this->cartModel->updateCartItemQuantity($cartItemId, $quantity)) {
                $cartCount = $this->cartModel->getCartItemCount($studentId);
                session()->set('cart_count', $cartCount);
                
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Cart updated successfully',
                    'cart_count' => $cartCount
                ])->setStatusCode(200);
            } else {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Failed to update cart item'
                ])->setStatusCode(500);
            }

        } catch (\Exception $e) {
            log_message('error', '[CART] Exception updating item: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'An error occurred while updating cart'
            ])->setStatusCode(500);
        }
    }
    
    /**
     * Update cart item variations
     */
    public function updateItemVariations()
    {
        try {
            $studentId = session()->get('student_id');
            
            if (!$studentId) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Please log in to update cart'
                ])->setStatusCode(401);
            }

            $data = $this->request->getJSON(true);
            $cartItemId = $data['cart_item_id'] ?? null;
            $selectedVariations = $data['selected_variations'] ?? $data['variations'] ?? null;
            $variationPriceAdjustment = (float)($data['variation_price_adjustment'] ?? 0);

            if (!$cartItemId) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Cart item ID is required'
                ])->setStatusCode(400);
            }
            
            if (empty($selectedVariations)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Variation data is required'
                ])->setStatusCode(400);
            }

            if (!$this->ownsItem($cartItemId, $studentId)) {
                return $this->response->setStatusCode(404)->setJSON(['success' => false, 'message' => 'Cart item not found']);
            }
            // Update the cart item variations
            if ($this->cartModel->updateItemVariations($cartItemId, $selectedVariations, $variationPriceAdjustment)) {
                // Get updated cart info
                $cartCount = $this->cartModel->getCartItemCount($studentId);
                $cartTotal = $this->cartModel->getCartTotal($studentId);
                $updatedItem = $this->cartModel->getCartItemById($cartItemId);
                
                session()->set('cart_count', $cartCount);
                
                log_message('info', '[CART] Variations updated successfully - Cart Item: ' . $cartItemId);
                
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Product variations updated successfully',
                    'data' => [
                        'cart_item' => $updatedItem,
                        'cart_total' => $cartTotal,
                        'formatted_total' => '₱' . number_format($cartTotal, 2)
                    ],
                    'cart_count' => $cartCount
                ])->setStatusCode(200);
            } else {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Failed to update variations'
                ])->setStatusCode(500);
            }

        } catch (\Exception $e) {
            log_message('error', '[CART] Exception updating variations: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'An error occurred while updating variations'
            ])->setStatusCode(500);
        }
    }

    /**
     * Remove item from cart
     */
    public function removeItem($cartItemId = null)
    {
        try {
            $studentId = session()->get('student_id');
            
            if (!$studentId) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Please log in to modify cart'
                ])->setStatusCode(401);
            }

            if (!$cartItemId) {
                $data = str_contains($this->request->getHeaderLine('Content-Type'), 'application/json')
                    ? ($this->request->getJSON(true) ?? []) : $this->request->getPost();
                $cartItemId = $data['cart_item_id'] ?? $data['id'] ?? null;
            }
            if (!$cartItemId) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Cart item ID is required'
                ])->setStatusCode(400);
            }

            if (!$this->ownsItem($cartItemId, $studentId)) {
                return $this->response->setStatusCode(404)->setJSON(['success' => false, 'message' => 'Cart item not found']);
            }
            if ($this->cartModel->removeFromCart($cartItemId)) {
                $cartCount = $this->cartModel->getCartItemCount($studentId);
                session()->set('cart_count', $cartCount);
                
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Item removed from cart',
                    'cart_count' => $cartCount
                ])->setStatusCode(200);
            } else {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Failed to remove item from cart'
                ])->setStatusCode(500);
            }

        } catch (\Exception $e) {
            log_message('error', '[CART] Exception removing item: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'An error occurred while removing item'
            ])->setStatusCode(500);
        }
    }

    /**
     * Validate cart stock
     */
    public function validateCartStock()
    {
        try {
            $studentId = session()->get('student_id');
            
            if (!$studentId) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Please log in to validate cart',
                    'items' => []
                ])->setStatusCode(401);
            }

            $cartItems = $this->cartModel->getCartItemsWithProduct($studentId);
            $validItems = [];
            $hasStockIssues = false;

            foreach ($cartItems as $item) {
                $stockStatus = 'available';
                $message = '';
                
                if ($item['stock'] < $item['quantity']) {
                    $stockStatus = 'insufficient';
                    $message = 'Only ' . $item['stock'] . ' available';
                    $hasStockIssues = true;
                } elseif ($item['stock'] == 0) {
                    $stockStatus = 'out_of_stock';
                    $message = 'Out of stock';
                    $hasStockIssues = true;
                }

                $validItems[] = [
                    'cart_item_id' => $item['id'],
                    'product_id' => $item['product_id'],
                    'name' => $item['name'],
                    'quantity' => (int)$item['quantity'],
                    'available_stock' => (int)$item['stock'],
                    'stock_status' => $stockStatus,
                    'message' => $message
                ];
            }

            return $this->response->setJSON([
                'success' => true,
                'has_stock_issues' => $hasStockIssues,
                'items' => $validItems
            ])->setStatusCode(200);

        } catch (\Exception $e) {
            log_message('error', '[CART] Exception validating stock: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Failed to validate cart stock',
                'items' => []
            ])->setStatusCode(500);
        }
    }

    /**
     * Get available stock for a product considering variations
     * ABSOLUTE LOGIC:
     * - If variations exist: stock = stock_adjustment (ABSOLUTE value)
     * - If NO variations: stock = base product stock
     * - Base stock is DISABLED when variations exist
     * 
     * SUPPORTS BOTH FORMATS:
     * - New format: [{"variation_id":6,"option_id":15,"option_name":"Small"}]
     * - Old format: {"Size":"Small","Color":"Red"}
     */
    private function getAvailableStock($productId, $variationsJson = null)
    {
        try {
            $product = $this->productModel->find($productId);
            if (!$product) {
                return 0;
            }
            
            $baseStock = (int)$product['stock'];
            
            // If no variations selected, return base product stock
            if (empty($variationsJson) || $variationsJson === 'null') {
                log_message('info', '[CART-STOCK] No variations - returning base stock: ' . $baseStock);
                return $baseStock;
            }
            
            // Parse variations JSON
            $variations = json_decode($variationsJson, true);
            if (!is_array($variations) || empty($variations)) {
                log_message('info', '[CART-STOCK] Invalid variations JSON - returning base stock: ' . $baseStock);
                return $baseStock;
            }
            
            // ABSOLUTE STOCK LOGIC: When variations exist, use stock_adjustment as ABSOLUTE value
            // For products with multiple variation types, we use the MINIMUM stock (most restrictive)
            $db = \Config\Database::connect();
            $stockValues = [];
            
            // Detect format: New format has numeric keys, old format has string keys (variation names)
            $isNewFormat = isset($variations[0]) && is_array($variations[0]) && isset($variations[0]['option_id']);
            
            if ($isNewFormat) {
                // NEW FORMAT: [{"variation_id":6,"option_id":15,"option_name":"Small"}]
                log_message('info', '[CART-STOCK] Using NEW format for product ' . $productId);
                
                foreach ($variations as $variation) {
                    if (isset($variation['option_id'])) {
                        $optionId = $variation['option_id'];
                        
                        // Get stock_adjustment from variation option
                        $query = $db->query(
                            "SELECT stock_adjustment FROM product_variation_options WHERE id = ?",
                            [$optionId]
                        );
                        
                        $result = $query->getRow();
                        if ($result !== null) {
                            // ABSOLUTE value - this IS the stock, not an adjustment
                            $stock = (int)($result->stock_adjustment ?? 0);
                            $stockValues[] = $stock;
                            
                            log_message('info', '[CART-STOCK] Variation option ' . $optionId . ' has ABSOLUTE stock: ' . $stock);
                        }
                    }
                }
            } else {
                // OLD FORMAT: {"Size":"Small","Color":"Red"}
                log_message('info', '[CART-STOCK] Using OLD format for product ' . $productId);
                
                foreach ($variations as $variationName => $optionName) {
                    // Skip non-variation keys
                    if (in_array($variationName, ['_availableStock', 'variation_id', 'option_id'])) {
                        continue;
                    }
                    
                    // Look up variation_id from variation_name
                    $variationQuery = $db->query(
                        "SELECT id FROM product_variations WHERE product_id = ? AND variation_name = ? LIMIT 1",
                        [$productId, $variationName]
                    );
                    
                    $variationRow = $variationQuery->getRow();
                    if ($variationRow) {
                        $variationId = $variationRow->id;
                        
                        // Look up option_id and stock from option_name
                        $optionQuery = $db->query(
                            "SELECT id, stock_adjustment FROM product_variation_options WHERE variation_id = ? AND option_name = ? LIMIT 1",
                            [$variationId, $optionName]
                        );
                        
                        $optionRow = $optionQuery->getRow();
                        if ($optionRow) {
                            // ABSOLUTE value - this IS the stock, not an adjustment
                            $stock = (int)($optionRow->stock_adjustment ?? 0);
                            $stockValues[] = $stock;
                            
                            log_message('info', '[CART-STOCK] OLD FORMAT - Variation "' . $variationName . '" option "' . $optionName . '" has ABSOLUTE stock: ' . $stock);
                        } else {
                            log_message('warning', '[CART-STOCK] OLD FORMAT - Option not found: ' . $variationName . ' = ' . $optionName);
                        }
                    } else {
                        log_message('warning', '[CART-STOCK] OLD FORMAT - Variation not found: ' . $variationName);
                    }
                }
            }
            
            // Use MINIMUM stock from all selected variations (most restrictive)
            if (!empty($stockValues)) {
                $finalStock = min($stockValues);
                
                log_message('info', '[CART-STOCK] Product ' . $productId . ' - Variation stock (ABSOLUTE): ' . $finalStock . ', Base stock IGNORED');
                return max(0, $finalStock); // Ensure non-negative
            }
            
            log_message('info', '[CART-STOCK] No stock values found in variations - returning base stock: ' . $baseStock);
            return $baseStock;
            
        } catch (\Exception $e) {
            log_message('error', '[CART-STOCK] Error getting available stock: ' . $e->getMessage());
            // Fallback to product base stock on error
            $product = $this->productModel->find($productId);
            return $product ? (int)$product['stock'] : 0;
        }
    }
    
    /**
     * Get cart count helper
     */
    private function cartCountForStudent($studentId)
    {
        if (!$studentId) {
            return 0;
        }
        try {
            return $this->cartModel->getCartItemCount($studentId);
        } catch (\Exception $e) {
            log_message('error', 'Error getting cart count: ' . $e->getMessage());
            return 0;
        }
    }
}
