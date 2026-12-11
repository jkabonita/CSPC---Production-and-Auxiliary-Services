<?php

namespace App\Controllers\Student;

use App\Controllers\BaseController;
use App\Models\ShoppingCartModel;
use App\Models\StudentProfileModel;
use App\Models\StudentAuthModel;
use App\Models\ProductModel;
use App\Models\OrderModel;
use App\Models\OrderItemModel;
use App\Services\QRCodeService;
use App\Services\ComprehensiveNotificationService;
use App\Services\OrderEmailService;

class CheckoutController extends BaseController
{
    protected $cartModel;
    protected $profileModel;
    protected $authModel;
    protected $productModel;
    protected $orderModel;
    protected $orderItemModel;
    protected $qrCodeService;
    protected $notificationService;

    public function __construct()
    {
        $this->cartModel = new ShoppingCartModel();
        $this->profileModel = new StudentProfileModel();
        $this->authModel = new StudentAuthModel();
        $this->productModel = new ProductModel();
        $this->orderModel = new OrderModel();
        $this->orderItemModel = new OrderItemModel();
        $this->qrCodeService = new QRCodeService();
        $this->notificationService = new ComprehensiveNotificationService();
    }

    /**
     * Show checkout page
     */
    public function index()
    {
        log_message('info', '==============================================');
        log_message('info', 'CHECKOUT INDEX CALLED - COMPREHENSIVE DEBUG');
        log_message('info', '==============================================');
        
        // Check if user is authenticated
        if (!session()->has('student_id')) {
            log_message('info', 'Checkout: User not authenticated, redirecting to login');
            return redirect()->to('/login')->with('error', 'Please log in to continue');
        }

        $studentId = session('student_id');
        log_message('info', 'Checkout: User authenticated, student_id=' . $studentId);
        
        // DEBUG: Dump ALL session data related to buy now
        log_message('info', '=== SESSION STATE BEFORE ANY PROCESSING ===');
        log_message('info', 'buy_now_product_id raw: ' . var_export(session()->get('buy_now_product_id'), true));
        log_message('info', 'buy_now_quantity raw: ' . var_export(session()->get('buy_now_quantity'), true));
        log_message('info', 'buy_now_variations raw: ' . var_export(session()->get('buy_now_variations'), true));
        log_message('info', 'buy_now_variation_price_adjustment raw: ' . var_export(session()->get('buy_now_variation_price_adjustment'), true));
        log_message('info', '===========================================');
        
        // Get student profile and auth info for auto-fill
        $studentProfile = $this->profileModel->findByStudentId($studentId);
        $studentAuth = $this->authModel->find($studentId);
        
        // Check if this is a "Buy Now" checkout from session
        // IMPORTANT: Check for 'cart_checkout' query param - if present, this is a cart checkout, not Buy Now
        $forceCartCheckout = $this->request->getGet('source') === 'cart';
        
        if ($forceCartCheckout) {
            log_message('info', 'Checkout: Forced cart checkout - clearing any stale Buy Now session data');
            // Clear any stale Buy Now session data when coming from cart
            session()->remove('buy_now_product_id');
            session()->remove('buy_now_quantity');
            session()->remove('buy_now_variations');
            session()->remove('buy_now_variation_price_adjustment');
        }
        
        $buyNowProductId = session()->get('buy_now_product_id');
        $buyNowQuantity = session()->get('buy_now_quantity');
        $isBuyNow = $buyNowProductId !== null && $buyNowQuantity !== null;
        
        log_message('info', '=== CHECKOUT INDEX START ===');
        log_message('info', 'Checkout: isBuyNow=' . ($isBuyNow ? 'true' : 'false'));
        log_message('info', 'Checkout: Session data retrieval:');
        log_message('info', '  - buy_now_product_id: ' . ($buyNowProductId ?? 'NULL'));
        log_message('info', '  - buy_now_quantity: ' . ($buyNowQuantity ?? 'NULL'));
        log_message('info', '  - buy_now_variations: ' . json_encode(session()->get('buy_now_variations')));
        log_message('info', '  - buy_now_variation_price_adjustment: ' . session()->get('buy_now_variation_price_adjustment'));

        $data = [
            'page_title' => 'Checkout',
            'student_id' => $studentId,
            'isBuyNow' => $isBuyNow,
            'student_profile' => $studentProfile,
            'student_email' => $studentAuth['email'] ?? '',
        ];

        if ($isBuyNow) {
            log_message('info', 'Checkout: Processing Buy Now for product ' . $buyNowProductId);
            
            // Handle Buy Now checkout - use explicit query to ensure all fields
            $product = $this->productModel->select('id, name, description, price, stock, image, images, category_id')
                                          ->where('id', $buyNowProductId)
                                          ->first();
            
            log_message('info', 'Checkout: Product lookup result: ' . json_encode($product));
            
            if (!$product) {
                log_message('info', 'Checkout: Product not found, redirecting to dashboard');
                // Clear session data
                session()->remove('buy_now_product_id');
                session()->remove('buy_now_quantity');
                session()->remove('buy_now_variations');
                session()->remove('buy_now_variation_price_adjustment');
                return redirect()->to('/student/dashboard')->with('error', 'Product not found');
            }

            // Get variations from session
            $selectedVariations = session()->get('buy_now_variations');
            $variationPriceAdjustment = session()->get('buy_now_variation_price_adjustment');
            
            log_message('info', 'Checkout: Raw variation session data:');
            log_message('info', '  - selectedVariations type: ' . gettype($selectedVariations));
            log_message('info', '  - selectedVariations value: ' . json_encode($selectedVariations));
            log_message('info', '  - selectedVariations is_array: ' . (is_array($selectedVariations) ? 'YES' : 'NO'));
            log_message('info', '  - selectedVariations count: ' . (is_array($selectedVariations) ? count($selectedVariations) : 'N/A'));
            log_message('info', '  - variationPriceAdjustment: ' . $variationPriceAdjustment);
            
            // Determine available stock (variation-specific or base stock)
            $availableStock = (int)$product['stock']; // Default to base stock
            
            log_message('info', "Checkout index: Initial stock check - base_stock={$product['stock']}, quantity={$buyNowQuantity}");
            
            // CRITICAL FIX: If variations were provided, fetch variation-specific stock AND validate price
            log_message('info', 'VARIATION CHECK START ==================');
            log_message('info', 'selectedVariations check: ' . ($selectedVariations ? 'truthy' : 'falsy'));
            log_message('info', 'is_array check: ' . (is_array($selectedVariations) ? 'YES' : 'NO'));
            log_message('info', 'empty check: ' . (empty($selectedVariations) ? 'EMPTY' : 'NOT EMPTY'));
            
            if ($selectedVariations && is_array($selectedVariations) && !empty($selectedVariations)) {
                log_message('info', 'ENTERING VARIATION STOCK LOOKUP BRANCH ✓');
                log_message('info', 'Checkout index: Checking variation-specific stock for variations: ' . json_encode($selectedVariations));
                
                $db = \Config\Database::connect();
                
                // Get stock AND price from variation options
                foreach ($selectedVariations as $variationIndex => $variation) {
                    log_message('info', "Processing variation index {$variationIndex}: " . json_encode($variation));
                    log_message('info', "variation['option_id'] isset: " . (isset($variation['option_id']) ? 'YES=' . $variation['option_id'] : 'NO'));
                    
                    if (isset($variation['option_id'])) {
                        $optionId = $variation['option_id'];
                        log_message('info', "Querying product_variation_options for option_id={$optionId}");
                        
                        $query = $db->query(
                            "SELECT stock_adjustment, price_adjustment FROM product_variation_options WHERE id = ?",
                            [$optionId]
                        );
                        
                        $result = $query->getRow();
                        log_message('info', "Query result: " . json_encode($result));
                        
                        if ($result) {
                            log_message('info', "Result found! stock_adjustment={$result->stock_adjustment}, price_adjustment={$result->price_adjustment}");
                            
                            // ABSOLUTE STOCK LOGIC: Use variation stock directly
                            if (isset($result->stock_adjustment)) {
                                $availableStock = (int)$result->stock_adjustment;
                                log_message('info', "✓✓✓ STOCK UPDATED: Using ABSOLUTE variation stock: {$availableStock} (base stock {$product['stock']} ignored)");
                            }
                            
                            // ABSOLUTE PRICE LOGIC: If variation has price > 0, use it
                            if (isset($result->price_adjustment) && floatval($result->price_adjustment) > 0) {
                                $variationPriceAdjustment = floatval($result->price_adjustment);
                                log_message('info', "✓✓✓ PRICE UPDATED: Using ABSOLUTE variation price: {$variationPriceAdjustment}");
                            }
                            break; // Use first variation's stock and price
                        } else {
                            log_message('info', "No result found for option_id={$optionId}");
                        }
                    }
                }
            } else {
                log_message('info', 'SKIPPING VARIATION LOOKUP - No variations or not valid array');
                log_message('info', 'Checkout index: Using base stock: ' . $availableStock);
            }
            log_message('info', 'VARIATION CHECK END ==================');
            log_message('info', 'Final availableStock value: ' . $availableStock);

            if ($availableStock < $buyNowQuantity) {
                log_message('error', "Checkout: STOCK CHECK FAILED - available={$availableStock}, requested={$buyNowQuantity}, product_id={$buyNowProductId}");
                log_message('error', 'Checkout: Redirecting to dashboard with error message');
                // Clear session data
                session()->remove('buy_now_product_id');
                session()->remove('buy_now_quantity');
                session()->remove('buy_now_variations');
                session()->remove('buy_now_variation_price_adjustment');
                return redirect()->to('/student/dashboard')->with('error', 'Insufficient stock available. Only ' . $availableStock . ' items in stock.');
            }
            
            log_message('info', "Checkout: Stock check PASSED - available={$availableStock}, requested={$buyNowQuantity}");
            
            // Load product variations with options
            $variationModel = new \App\Models\ProductVariationModel();
            $variations = $variationModel->getProductVariationsWithOptions($buyNowProductId);
            
            // IMPORTANT: If product has NO variations, clear any stale variation data from session
            // This prevents displaying variations from a previous product
            if (empty($variations)) {
                log_message('info', 'Checkout: Product has no variations, clearing stale variation session data');
                $selectedVariations = null;
                $variationPriceAdjustment = 0;
                session()->remove('buy_now_variations');
                session()->remove('buy_now_variation_price_adjustment');
            } else {
                // Validate that selected variations belong to this product's available variations
                if ($selectedVariations && is_array($selectedVariations)) {
                    $validVariationIds = array_column($variations, 'id');
                    $filteredVariations = [];
                    
                    foreach ($selectedVariations as $selected) {
                        if (isset($selected['variation_id']) && in_array($selected['variation_id'], $validVariationIds)) {
                            $filteredVariations[] = $selected;
                        }
                    }
                    
                    // If no valid variations remain, clear the data
                    if (empty($filteredVariations)) {
                        log_message('info', 'Checkout: No valid variations for this product, clearing stale data');
                        $selectedVariations = null;
                        $variationPriceAdjustment = 0;
                    } else {
                        $selectedVariations = $filteredVariations;
                    }
                }
            }
            
            // Add image_url to product data for frontend display
            helper('ProductImage');
            $product['image_url'] = getProductImageUrl($product['image']);
            
            $data['buyNowProduct'] = [
                'product_id' => $buyNowProductId,
                'quantity' => (int)$buyNowQuantity,
                'product' => $product,
                'variations' => $variations,
                'selected_variations' => $selectedVariations,
                'variation_price_adjustment' => $variationPriceAdjustment,
                'available_stock' => $availableStock // CRITICAL: Use variation-specific stock if applicable
            ];
            
            log_message('info', 'Checkout: FINAL buyNowProduct data being sent to view:');
            log_message('info', '  - product_id: ' . $buyNowProductId);
            log_message('info', '  - quantity: ' . $buyNowQuantity);
            log_message('info', '  - available_stock: ' . $availableStock);
            log_message('info', '  - variation_price_adjustment: ' . $variationPriceAdjustment);
            log_message('info', '  - selected_variations: ' . json_encode($selectedVariations));
            log_message('info', '  - variations count (from DB): ' . count($variations));
            
            log_message('info', 'Checkout: Buy Now product data prepared successfully with ' . count($variations) . ' variations');
        } else {
            log_message('info', 'Checkout: Regular cart checkout, checking cart items');
            
            // Handle regular cart checkout
            $cartItems = $this->cartModel->getCartItemsWithProduct($studentId);
            
            log_message('info', 'Checkout: Cart items count: ' . count($cartItems));
            
            if (empty($cartItems)) {
                log_message('info', 'Checkout: Cart is empty, redirecting to dashboard');
                return redirect()->to('/student/dashboard')->with('error', 'Your cart is empty');
            }
            
            // Check if specific cart items were selected (from checkbox selection)
            $selectedCartIds = $this->request->getGet('selected');
            if ($selectedCartIds) {
                log_message('info', 'Checkout: Selected cart IDs parameter: ' . $selectedCartIds);
                $selectedIds = explode(',', $selectedCartIds);
                $selectedIds = array_map('intval', $selectedIds);
                $selectedIds = array_filter($selectedIds); // Remove zeros/invalid
                
                if (!empty($selectedIds)) {
                    log_message('info', 'Checkout: Filtering cart items by selected IDs: ' . implode(',', $selectedIds));
                    $cartItems = array_filter($cartItems, function($item) use ($selectedIds) {
                        return in_array((int)$item['id'], $selectedIds);
                    });
                    $cartItems = array_values($cartItems); // Re-index array
                    
                    log_message('info', 'Checkout: Filtered cart items count: ' . count($cartItems));
                    
                    if (empty($cartItems)) {
                        log_message('info', 'Checkout: No matching cart items found for selected IDs');
                        return redirect()->to('/student/dashboard')->with('error', 'No valid items selected for checkout');
                    }
                }
            }

            $data['cartItems'] = $cartItems;
            $data['selectedCartIds'] = $selectedCartIds ?? null; // Pass to view for reference
        }

        log_message('info', 'Checkout: Rendering checkout view');
        return view('student/checkout', $data);
    }

    /**
     * Process checkout and create order
     */
    public function processOrder()
    {
        $transactionOpen = false;
        try {
            // Check if user is authenticated
            if (!session()->has('student_id')) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Please log in to continue'
                ]);
            }

            $studentId = session('student_id');
            $input = $this->request->getJSON(true);

            // Validation rules
            $validationRules = [
                'first_name' => 'required|min_length[2]|max_length[50]',
                'middle_name' => 'permit_empty|min_length[2]|max_length[50]',
                'last_name' => 'required|min_length[2]|max_length[50]',
                'email' => 'required|valid_email',
                'phone' => 'required|min_length[10]|max_length[15]',
                'pickup_notes' => 'permit_empty|max_length[500]'
            ];

            if (!$this->validate($validationRules)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Please check your input',
                    'errors' => $this->validator->getErrors()
                ]);
            }

            // Check if this is a Buy Now order
            $isBuyNow = isset($input['product_id']) && isset($input['quantity']);
            $orderItems = [];
            $totalAmount = 0;

            if ($isBuyNow) {
                // Handle Buy Now order - use explicit query to ensure stock field
                $product = $this->productModel->select('id, name, description, price, stock')
                                              ->where('id', $input['product_id'])
                                              ->first();
                
                if (!$product) {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Product not found'
                    ]);
                }

                $quantity = filter_var($input['quantity'], FILTER_VALIDATE_INT);
                if (!$quantity || $quantity < 1 || $quantity > 10000) {
                    return $this->response->setStatusCode(422)->setJSON(['success' => false, 'message' => 'Choose a positive whole quantity.']);
                }
                
                // Determine available stock (variation-specific or base stock)
                $availableStock = (int)$product['stock']; // Default to base stock
                
                // If variations were provided, fetch variation-specific stock
                if (isset($input['variations'])) {
                    $variations = is_string($input['variations']) ? json_decode($input['variations'], true) : $input['variations'];
                    
                    if (is_array($variations) && !empty($variations)) {
                        log_message('info', 'processOrder: Checking variation-specific stock for variations: ' . json_encode($variations));
                        
                        $db = \Config\Database::connect();
                        
                        // Get stock from variation options
                        foreach ($variations as $variation) {
                            if (isset($variation['option_id'])) {
                                $query = $db->query(
                                    "SELECT stock_adjustment FROM product_variation_options WHERE id = ?",
                                    [$variation['option_id']]
                                );
                                
                                $result = $query->getRow();
                                if ($result && isset($result->stock_adjustment)) {
                                    // ABSOLUTE STOCK LOGIC: Use variation stock directly
                                    $availableStock = (int)$result->stock_adjustment;
                                    log_message('info', "processOrder: Using ABSOLUTE variation stock: {$availableStock} (base stock {$product['stock']} ignored)");
                                    break; // Use first variation's stock
                                }
                            }
                        }
                    }
                } else {
                    log_message('info', 'processOrder: No variations provided, using base stock: ' . $availableStock);
                }
                
                if ($availableStock < $quantity) {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Insufficient stock available. Only ' . $availableStock . ' items in stock.'
                    ]);
                }

                // Calculate price with variation logic (ABSOLUTE pricing)
                $basePrice = (float)$product['price'];
                $finalPrice = $basePrice; // Default to base price
                
                // Check if variations were provided in the request
                if (isset($input['variations'])) {
                    $variations = is_string($input['variations']) ? json_decode($input['variations'], true) : $input['variations'];
                    
                    if (is_array($variations) && !empty($variations)) {
                        log_message('info', 'Processing variations for order: ' . json_encode($variations));
                        
                        // Get database connection for variation price lookup
                        $db = \Config\Database::connect();
                        
                        // Look through all selected variations to find variation price
                        foreach ($variations as $variation) {
                            if (isset($variation['option_id'])) {
                                $query = $db->query(
                                    "SELECT price_adjustment FROM product_variation_options WHERE id = ? AND is_active = 1",
                                    [$variation['option_id']]
                                );
                                
                                $result = $query->getRow();
                                if ($result && $result->price_adjustment > 0) {
                                    // ABSOLUTE PRICE LOGIC: Use variation price directly
                                    $finalPrice = (float)$result->price_adjustment;
                                    log_message('info', "Using ABSOLUTE variation price: {$finalPrice} (base price {$basePrice} ignored)");
                                    break; // Use first non-zero variation price
                                }
                            }
                        }
                        
                        // If all variations have price_adjustment = 0, finalPrice stays as basePrice
                        if ($finalPrice == $basePrice) {
                            log_message('info', "No variation price set (all 0), using base price: {$basePrice}");
                        }
                    }
                }

                $itemTotal = $finalPrice * $quantity;
                $totalAmount = $itemTotal;

                log_message('info', "Buy Now order price calculation: base={$basePrice}, final={$finalPrice}, qty={$quantity}, total={$itemTotal}");

                $orderItems[] = [
                    'product_id' => $product['id'],
                    'product_name' => $product['name'],
                    'quantity' => $quantity,
                    'price' => $finalPrice, // Use calculated final price (ABSOLUTE)
                    'subtotal' => $itemTotal,
                    'selected_variations' => isset($input['variations']) ? (is_string($input['variations']) ? $input['variations'] : json_encode($input['variations'])) : null,
                    'variation_price_adjustment' => $finalPrice // Store variation price
                ];
            } else {
                // Handle cart order
                $cartItems = $this->cartModel->getCartItemsWithProduct($studentId);
                
                if (empty($cartItems)) {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Your cart is empty'
                    ]);
                }
                
                // Filter by selected cart item IDs if provided
                if (isset($input['selected_cart_ids']) && !empty($input['selected_cart_ids'])) {
                    $selectedIds = is_array($input['selected_cart_ids']) 
                        ? $input['selected_cart_ids'] 
                        : explode(',', $input['selected_cart_ids']);
                    $selectedIds = array_map('intval', $selectedIds);
                    $selectedIds = array_filter($selectedIds);
                    
                    if (!empty($selectedIds)) {
                        log_message('info', 'processOrder: Filtering cart items by selected IDs: ' . implode(',', $selectedIds));
                        $cartItems = array_filter($cartItems, function($item) use ($selectedIds) {
                            return in_array((int)$item['id'], $selectedIds);
                        });
                        $cartItems = array_values($cartItems);
                        
                        if (empty($cartItems)) {
                            return $this->response->setJSON([
                                'success' => false,
                                'message' => 'No valid items selected for checkout'
                            ]);
                        }
                    }
                }

                foreach ($cartItems as $item) {
                    $product = $this->productModel->select('id, name, description, price, stock')
                                                  ->where('id', $item['product_id'])
                                                  ->first();
                    
                    if (!$product) {
                        return $this->response->setJSON([
                            'success' => false,
                            'message' => "Product not found: {$item['product_name']}"
                        ]);
                    }

                    // Determine available stock (variation-specific or base stock)
                    $availableStock = (int)$product['stock']; // Default to base stock
                    $finalPrice = (float)$product['price']; // Default to base price
                    
                    // If item has variations, fetch variation-specific stock and price
                    if (!empty($item['selected_variations'])) {
                        $variations = is_string($item['selected_variations']) ? json_decode($item['selected_variations'], true) : $item['selected_variations'];
                        
                        if (is_array($variations) && !empty($variations)) {
                            log_message('info', 'processOrder cart: Checking variation-specific stock for product ' . $product['id'] . ', variations: ' . json_encode($variations));
                            
                            $db = \Config\Database::connect();
                            
                            // Get stock and price from variation options
                            foreach ($variations as $variation) {
                                if (isset($variation['option_id'])) {
                                    $query = $db->query(
                                        "SELECT stock_adjustment, price_adjustment FROM product_variation_options WHERE id = ?",
                                        [$variation['option_id']]
                                    );
                                    
                                    $result = $query->getRow();
                                    if ($result) {
                                        // ABSOLUTE STOCK LOGIC: Use variation stock directly
                                        if (isset($result->stock_adjustment)) {
                                            $availableStock = (int)$result->stock_adjustment;
                                            log_message('info', "processOrder cart: Using ABSOLUTE variation stock: {$availableStock} (base stock {$product['stock']} ignored)");
                                        }
                                        
                                        // ABSOLUTE PRICE LOGIC: Use variation price if set
                                        if (isset($result->price_adjustment) && $result->price_adjustment > 0) {
                                            $finalPrice = (float)$result->price_adjustment;
                                            log_message('info', "processOrder cart: Using ABSOLUTE variation price: {$finalPrice} (base price {$product['price']} ignored)");
                                        }
                                        
                                        break; // Use first variation's stock and price
                                    }
                                }
                            }
                        }
                    }
                    
                    // Check stock availability
                    if ($availableStock < $item['quantity']) {
                        return $this->response->setJSON([
                            'success' => false,
                            'message' => "Insufficient stock for {$product['name']}. Only {$availableStock} available."
                        ]);
                    }

                    $itemTotal = $finalPrice * $item['quantity'];
                    $totalAmount += $itemTotal;

                    $orderItems[] = [
                        'product_id' => $product['id'],
                        'product_name' => $product['name'],
                        'quantity' => $item['quantity'],
                        'price' => $finalPrice, // Use calculated final price (ABSOLUTE)
                        'subtotal' => $itemTotal,
                        'selected_variations' => !empty($item['selected_variations']) ? (is_string($item['selected_variations']) ? $item['selected_variations'] : json_encode($item['selected_variations'])) : null,
                        'variation_price_adjustment' => $finalPrice // Store variation price
                    ];
                }
            }

            $db = \Config\Database::connect();
            try {
                $orderItems = (new \App\Services\CheckoutItems($db))->resolve($orderItems);
            } catch (\InvalidArgumentException | \JsonException $e) {
                return $this->response->setStatusCode(422)->setJSON(['success' => false, 'message' => $e->getMessage()]);
            }
            $totalAmount = array_sum(array_column($orderItems, 'subtotal'));
            if (!$db->transBegin()) throw new \RuntimeException('Could not begin order transaction.');
            $transactionOpen = true;

            // Create order
            $orderData = [
                'student_id' => $studentId,
                'order_number' => $this->generateOrderNumber(),
                'customer_first_name' => $input['first_name'],
                'customer_middle_name' => $input['middle_name'] ?? null,
                'customer_last_name' => $input['last_name'],
                'customer_email' => $input['email'],
                'customer_phone' => $input['phone'],
                'special_instructions' => $input['pickup_notes'] ?? '',
                'total_amount' => $totalAmount,
                'status' => 'pending',
                'payment_method' => 'cash', // Cash on pickup
                'pickup_location' => 'CSPC - Production and Auxiliary Services', // Default pickup location
                'order_type' => $isBuyNow ? 'buy_now' : 'cart',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ];

            $orderId = $this->orderModel->insert($orderData);

            if (!$orderId) throw new \RuntimeException('Failed to create order.');

            // Add order items
            foreach ($orderItems as $item) {
                $orderItemData = [
                    'order_id' => $orderId,
                    'product_id' => $item['product_id'],
                    'product_name' => $item['product_name'],
                    'quantity' => $item['quantity'],
                    'price' => $item['price'],
                    'subtotal' => $item['subtotal'],
                    'selected_variations' => $item['selected_variations'] ?? null,
                    'variation_price_adjustment' => $item['variation_price_adjustment'] ?? $item['price'],
                    'created_at' => date('Y-m-d H:i:s')
                ];

                if (!$this->orderItemModel->insert($orderItemData)) {
                    throw new \RuntimeException('Failed to save order item.');
                }
                // Inventory is deducted once by the staff completion workflow.

            }

            // Clear cart items (only selected items, or all if no selection)
            if (!$isBuyNow) {
                // Check if specific items were selected for checkout
                if (isset($input['selected_cart_ids']) && !empty($input['selected_cart_ids'])) {
                    $selectedIds = is_array($input['selected_cart_ids']) 
                        ? $input['selected_cart_ids'] 
                        : explode(',', $input['selected_cart_ids']);
                    $selectedIds = array_map('intval', $selectedIds);
                    $selectedIds = array_filter($selectedIds);
                    
                    if (!empty($selectedIds)) {
                        // Only delete selected cart items, keep unselected items
                        log_message('info', 'processOrder: Deleting only selected cart items: ' . implode(',', $selectedIds));
                        if (!$this->cartModel->whereIn('id', $selectedIds)->where('student_id', $studentId)->delete()) throw new \RuntimeException('Failed to clear selected cart items.');
                    } else {
                        // No specific selection, delete all cart items
                        if (!$this->cartModel->where('student_id', $studentId)->delete()) throw new \RuntimeException('Failed to clear cart.');
                    }
                } else {
                    // No selection data, delete all cart items
                    if (!$this->cartModel->where('student_id', $studentId)->delete()) throw new \RuntimeException('Failed to clear cart.');
                }
            }
            if (!$db->transStatus() || !$db->transCommit()) throw new \RuntimeException('Could not commit order.');
            $transactionOpen = false;
            if ($isBuyNow) {
                session()->remove(['buy_now_product_id', 'buy_now_quantity', 'buy_now_variations', 'buy_now_variation_price_adjustment']);
            }

            // Send comprehensive notification to all admins about new order
            try {
                $notificationResult = $this->notificationService->notifyAdminsNewOrder($orderId, $studentId);
                
                if ($notificationResult) {
                    log_message('info', "New order notification sent to admins for order {$orderId}");
                } else {
                    log_message('warning', "Failed to send new order notification for order {$orderId}");
                }
            } catch (\Throwable $e) {
                log_message('error', "Error sending new order notification for order {$orderId}: " . $e->getMessage());
                // Don't fail the order creation if notification fails
            }

            // Send notification and email to STUDENT about order placement (async)
            try {
                $student = $this->profileModel->findByStudentId($studentId);
                $studentAuth = $this->authModel->find($studentId);
                $studentName = $student['name'] ?? ($input['first_name'] . ' ' . $input['last_name']);
                $studentEmail = $studentAuth['email'] ?? $input['email'];
                
                $orderDataForEmail = $orderData;
                $orderDataForEmail['id'] = $orderId;
                $orderDataForEmail['items'] = $orderItems;
                
                log_message('info', "[CHECKOUT] Async order placed notification initiated for student {$studentId}");
            } catch (\Throwable $e) {
                log_message('error', "[CHECKOUT] Error preparing async order placed notification: " . $e->getMessage());
                // Don't fail the order creation if notification fails
            }

            // ===================================================================
            // CRITICAL ASYNC FIX: Send response FIRST, then execute background tasks
            // ===================================================================
            // Prepare response data
            $responseData = [
                'success' => true,
                'message' => 'Order placed successfully! You will receive a notification when your order is confirmed.',
                'data' => [
                    'order_id' => $orderId,
                    'order_number' => $orderData['order_number'],
                    'total_amount' => $totalAmount,
                    'redirect_url' => base_url("/student/orders/view/{$orderId}")
                ]
            ];
            
            // Check if we can use async processing
            if (function_exists('fastcgi_finish_request')) {
                // Send HTTP response immediately (instant button response)
                $this->response->setJSON($responseData);
                $this->response->send();
                fastcgi_finish_request();
                
                // NOW execute background tasks (client already received response)
                if (isset($studentId) && isset($studentEmail) && isset($studentName) && isset($orderDataForEmail)) {
                    $this->sendOrderPlacedNotificationsAsync($orderId, $studentId, $studentEmail, $studentName, $orderDataForEmail);
                }
                
                exit(0); // Terminate script after async tasks
            } else {
                // Fallback: Execute notifications synchronously before returning response
                if (isset($studentId) && isset($studentEmail) && isset($studentName) && isset($orderDataForEmail)) {
                    $this->sendOrderPlacedNotificationsAsync($orderId, $studentId, $studentEmail, $studentName, $orderDataForEmail);
                }
                
                // Return JSON response normally
                return $this->response->setJSON($responseData);
            }
            // ===================================================================

        } catch (\Throwable $e) {
            if ($transactionOpen) $db->transRollback();
            log_message('error', 'Checkout error: ' . $e->getMessage());
            
            return $this->response->setJSON([
                'success' => false,
                'message' => 'An error occurred while processing your order'
            ]);
        }
    }

    /**
     * Handle Buy Now direct checkout - Store data in session and redirect to checkout form
     */
    public function buyNow()
    {
        try {
            $rawInput = $this->request->getJSON(true);
            log_message('info', '=== BUY NOW START ===');
            log_message('info', 'Buy Now: Raw input received: ' . json_encode($rawInput));
            log_message('info', 'Buy Now: Input keys: ' . implode(', ', array_keys($rawInput ?? [])));
            
            // Check if user is authenticated
            if (!session()->has('student_id')) {
                log_message('info', 'Buy Now: User not authenticated');
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Please log in to continue',
                    'redirect' => '/login'
                ]);
            }

            $input = $rawInput;
            $productId = $input['product_id'] ?? null;
            $quantity = filter_var($input['quantity'] ?? 1, FILTER_VALIDATE_INT);
            if (!$quantity || $quantity < 1 || $quantity > 10000) {
                return $this->response->setStatusCode(422)->setJSON(['success' => false, 'message' => 'Choose a positive whole quantity.']);
            }
            // Check both 'selected_variations' and 'variations' parameter names
            $variations = $input['selected_variations'] ?? $input['variations'] ?? null;
            $variationPriceAdjustment = $input['variation_price_adjustment'] ?? null;
            
            log_message('info', 'Buy Now: Extracted values:');
            log_message('info', '  - product_id: ' . $productId);
            log_message('info', '  - quantity: ' . $quantity);
            log_message('info', '  - variations type: ' . gettype($variations));
            log_message('info', '  - variations data: ' . json_encode($variations));
            log_message('info', '  - variations count: ' . (is_array($variations) ? count($variations) : 'N/A'));
            log_message('info', '  - price_adjustment: ' . $variationPriceAdjustment);

            if (!$productId) {
                log_message('info', 'Buy Now: Product ID not provided');
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Product not specified'
                ]);
            }

            // Validate product exists and has stock
            $product = $this->productModel->select('id, name, price, stock')
                                          ->where('id', $productId)
                                          ->first();
            
            log_message('info', 'Buy Now: Product lookup result: ' . json_encode($product));
            
            if (!$product) {
                log_message('info', 'Buy Now: Product not found in database');
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Product not found'
                ]);
            }

            // Determine available stock (variation-specific or base stock)
            $availableStock = (int)$product['stock']; // Default to base stock
            
            // If variations are provided, fetch variation-specific stock
            if ($variations && is_array($variations) && !empty($variations)) {
                log_message('info', 'Buy Now: Checking variation-specific stock for variations: ' . json_encode($variations));
                
                $db = \Config\Database::connect();
                
                // Get stock from variation options
                foreach ($variations as $variation) {
                    if (isset($variation['option_id'])) {
                        $query = $db->query(
                            "SELECT stock_adjustment FROM product_variation_options WHERE id = ?",
                            [$variation['option_id']]
                        );
                        
                        $result = $query->getRow();
                        if ($result && isset($result->stock_adjustment)) {
                            // ABSOLUTE STOCK LOGIC: Use variation stock directly
                            $availableStock = (int)$result->stock_adjustment;
                            log_message('info', "Buy Now: Using ABSOLUTE variation stock: {$availableStock} (base stock {$product['stock']} ignored)");
                            break; // Use first variation's stock
                        }
                    }
                }
            } else {
                log_message('info', 'Buy Now: No variations provided, using base stock: ' . $availableStock);
            }

            if ($availableStock < $quantity) {
                log_message('info', 'Buy Now: Insufficient stock, available=' . $availableStock . ', requested=' . $quantity);
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Insufficient stock available. Only ' . $availableStock . ' items in stock.'
                ]);
            }

            // ===================================================================
            // NEW APPROACH: Store ALL data in session (like cart does)
            // Then redirect to clean /student/checkout URL without query params
            // ===================================================================
            
            // CRITICAL FIX: Always clear previous Buy Now session data first to prevent stale data
            session()->remove('buy_now_product_id');
            session()->remove('buy_now_quantity');
            session()->remove('buy_now_variations');
            session()->remove('buy_now_variation_price_adjustment');
            log_message('info', 'Buy Now: Cleared previous session data');
            
            // Now set new data
            session()->set('buy_now_product_id', $productId);
            session()->set('buy_now_quantity', $quantity);
            
            // CRITICAL FIX: Store variations even if empty array (to prevent stale data issues)
            if ($variations && is_array($variations) && count($variations) > 0) {
                session()->set('buy_now_variations', $variations);
                session()->set('buy_now_variation_price_adjustment', $variationPriceAdjustment);
                log_message('info', 'Buy Now: Stored NEW variations in session:');
                log_message('info', '  - variations: ' . json_encode($variations));
                log_message('info', '  - price_adjustment: ' . $variationPriceAdjustment);
            } else {
                // Explicitly set null for products without variations
                session()->set('buy_now_variations', null);
                session()->set('buy_now_variation_price_adjustment', 0);
                log_message('info', 'Buy Now: Product has no variations, cleared variation session data');
            }
            
            // Verify session was written correctly
            log_message('info', 'Buy Now: Session verification:');
            log_message('info', '  - stored product_id: ' . session()->get('buy_now_product_id'));
            log_message('info', '  - stored quantity: ' . session()->get('buy_now_quantity'));
            log_message('info', '  - stored variations: ' . json_encode(session()->get('buy_now_variations')));
            log_message('info', '  - stored price_adjustment: ' . session()->get('buy_now_variation_price_adjustment'));
            
            // Clean redirect URL - NO query parameters
            $redirectUrl = base_url('/student/checkout');
            
            log_message('info', 'Buy Now: Success, redirecting to clean URL: ' . $redirectUrl);
            log_message('info', 'Buy Now: Session data stored - product_id=' . $productId . ', quantity=' . $quantity);

            // Return success response with clean redirect URL
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Redirecting to checkout...',
                'redirect_url' => $redirectUrl
            ]);

        } catch (\Exception $e) {
            log_message('error', 'Buy Now error: ' . $e->getMessage());
            log_message('error', 'Buy Now error trace: ' . $e->getTraceAsString());
            
            return $this->response->setJSON([
                'success' => false,
                'message' => 'An error occurred while processing your request',
                'error_details' => ENVIRONMENT === 'development' ? $e->getMessage() : null
            ]);
        }
    }

    /**
     * Send order placed notifications and email asynchronously
     * Connection already closed by parent method
     * 
     * @param int $orderId Order ID
     * @param int $studentId Student ID
     * @param string $studentEmail Student email
     * @param string $studentName Student full name
     * @param array $orderData Order data including items
     * @return void
     */
    private function sendOrderPlacedNotificationsAsync(int $orderId, int $studentId, string $studentEmail, string $studentName, array $orderData): void
    {
        log_message('info', "[CHECKOUT-ASYNC] Starting async notification/email for order {$orderId}, student {$studentId}");
        
        try {
            // Send in-app notification to student
            log_message('info', "[CHECKOUT-ASYNC] Creating in-app notification for student {$studentId}");
            
            $orderNumber = $orderData['order_number'] ?? '#' . $orderId;
            $totalAmount = $orderData['total_amount'] ?? 0;
            
            // Create notification directly using NotificationModel
            $notificationModel = new \App\Models\NotificationModel();
            $notificationCreated = $notificationModel->insert([
                'student_id' => $studentId,
                'admin_id' => null,
                'related_id' => $orderId,
                'type' => 'order_placed',
                'title' => 'Order Placed Successfully',
                'message' => "Your order {$orderNumber} has been placed successfully! Total: ₱" . number_format($totalAmount, 2) . ". We'll notify you once it's confirmed by our team.",
                'data' => json_encode([
                    'order_id' => $orderId,
                    'order_number' => $orderNumber,
                    'total_amount' => $totalAmount,
                    'order_type' => $orderData['order_type'] ?? 'cart',
                    'priority' => 'high',
                    'notification_source' => 'system_to_student'
                ]),
                'action_url' => base_url('student/orders/view/' . $orderId),
                'action_text' => 'View Order',
                'is_read' => 0,
                'created_at' => date('Y-m-d H:i:s')
            ]);
            
            if ($notificationCreated) {
                log_message('info', "[CHECKOUT-ASYNC] ✅ In-app notification created successfully");
            } else {
                log_message('warning', "[CHECKOUT-ASYNC] ⚠️ In-app notification creation returned false");
            }
            
        } catch (\Exception $e) {
            log_message('error', "[CHECKOUT-ASYNC] ❌ Exception creating in-app notification: " . $e->getMessage());
            log_message('error', "[CHECKOUT-ASYNC] Stack trace: " . $e->getTraceAsString());
        }
        
        // Send email notification to student
        try {
            log_message('info', "[CHECKOUT-ASYNC] Sending order placed email to {$studentEmail}");
            
            $orderEmailService = new OrderEmailService();
            $emailSent = $orderEmailService->sendOrderPlacedEmail(
                $studentEmail,
                $studentName,
                $orderData
            );
            
            if ($emailSent) {
                log_message('info', "[CHECKOUT-ASYNC] ✅ Order placed email sent successfully to {$studentEmail}");
            } else {
                log_message('error', "[CHECKOUT-ASYNC] ❌ Order placed email sending failed for {$studentEmail}");
            }
            
        } catch (\Exception $e) {
            log_message('error', "[CHECKOUT-ASYNC] ❌ Exception sending order placed email: " . $e->getMessage());
            log_message('error', "[CHECKOUT-ASYNC] Stack trace: " . $e->getTraceAsString());
        }
        
        log_message('info', "[CHECKOUT-ASYNC] Async processing complete for order {$orderId}");
    }

    /**
     * Generate unique order number
     * Format: PAXSMMDDYY + 6 digit random number
     * Example: PAXS100525123456
     */
    private function generateOrderNumber()
    {
        $prefix = 'PAXS';
        $dateFormat = date('mdY'); // MMDDYYYY format
        
        // Generate 6 digit random number (100000-999999)
        $randomNumber = str_pad(mt_rand(100000, 999999), 6, '0', STR_PAD_LEFT);
        
        return $prefix . $dateFormat . $randomNumber;
    }
}
