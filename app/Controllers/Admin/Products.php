<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\ProductModel;
use App\Models\CategoryModel;

class Products extends BaseController
{
    protected $session;
    protected $productModel;
    protected $categoryModel;

    public function __construct()
    {
        $this->session = session();
        $this->productModel = new ProductModel();
        $this->categoryModel = new CategoryModel();
    }

    public function index()
    {
        if (!$this->isAdminLoggedIn()) {
            return redirect()->to('/admin/login');
        }

        $products = $this->productModel->getProductsWithCategory();
        $lowStockProducts = $this->productModel->getLowStockProducts();

        return view('admin/products/index', [
            'title' => 'Product Management - PRODAXSYS',
            'products' => $products,
            'lowStockProducts' => $lowStockProducts
        ]);
    }

    public function create()
    {
        if (!$this->isAdminLoggedIn()) {
            return redirect()->to('/admin/login');
        }

        $categories = $this->categoryModel->getAllCategories();

        return view('admin/products/create', [
            'title' => 'Add New Product - PRODAXSYS',
            'categories' => $categories
        ]);
    }

    public function store()
    {
        if (!$this->isAdminLoggedIn()) {
            return redirect()->to('/admin/login');
        }

        $validation = \Config\Services::validation();
        $validation->setRules([
            'name' => 'required|min_length[3]|max_length[255]',
            'description' => 'required|min_length[10]',
            'price' => 'required|decimal|greater_than[0]',
            'cost_price' => 'permit_empty|decimal|greater_than_equal_to[0]',
            'stock' => 'required|integer|greater_than_equal_to[0]',
            'category_id' => 'required|integer',
            'image' => 'uploaded[image]|is_image[image]|max_size[image,2048]'
        ]);

        if (!$validation->withRequest($this->request)->run()) {
            return redirect()->back()->withInput()->with('errors', $validation->getErrors());
        }

        $imageFile = $this->request->getFile('image');
        $imageName = null;

        if ($imageFile && $imageFile->isValid() && !$imageFile->hasMoved()) {
            $imageName = $imageFile->getRandomName();
            $imageFile->move(FCPATH . 'assets/images/products/', $imageName);
        }

        // Calculate profit using the formula: Profit = Selling Price - Cost
        $sellingPrice = floatval($this->request->getPost('price'));
        $costPrice = floatval($this->request->getPost('cost_price') ?: 0);
        $profit = $sellingPrice - $costPrice;
        $profitMargin = $sellingPrice > 0 ? ($profit / $sellingPrice) * 100 : 0;

        $data = [
            'name' => $this->request->getPost('name'),
            'description' => $this->request->getPost('description'),
            'price' => $sellingPrice,
            'cost_price' => $costPrice,
            'profit' => $profit,
            'profit_margin' => $profitMargin,
            'stock' => $this->request->getPost('stock'),
            'category_id' => $this->request->getPost('category_id'),
            'image' => $imageName
            // Note: status is now auto-managed based on stock level
        ];

        if ($this->productModel->insert($data)) {
            return redirect()->to('/admin/products')->with('success', 'Product added successfully with profit calculation!');
        } else {
            return redirect()->back()->withInput()->with('error', 'Failed to add product.');
        }
    }

    public function edit($id)
    {
        if (!$this->isAdminLoggedIn()) {
            return redirect()->to('/admin/login');
        }

        $product = $this->productModel->find($id);
        if (!$product) {
            return redirect()->to('/admin/products')->with('error', 'Product not found.');
        }

        $categories = $this->categoryModel->getAllCategories();

        return view('admin/products/edit', [
            'title' => 'Edit Product - PRODAXSYS',
            'product' => $product,
            'categories' => $categories
        ]);
    }

    public function update($id)
    {
        if (!$this->isAdminLoggedIn()) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized access.']);
        }

        $product = $this->productModel->find($id);
        if (!$product) {
            return $this->response->setJSON(['success' => false, 'message' => 'Product not found.']);
        }

        $validation = \Config\Services::validation();
        $validation->setRules([
            'name' => 'required|min_length[3]|max_length[255]',
            'description' => 'permit_empty|min_length[10]',
            'price' => 'required|decimal|greater_than[0]',
            'stock' => 'required|integer|greater_than_equal_to[0]',
            'category_id' => 'required|integer'
        ]);

        if (!$validation->withRequest($this->request)->run()) {
            return $this->response->setJSON([
                'success' => false,
                'errors' => $validation->getErrors()
            ]);
        }

        try {
            // Start database transaction
            $db = \Config\Database::connect();
            $db->transStart();

            // Update basic product information
            $data = [
                'name' => $this->request->getPost('name'),
                'description' => $this->request->getPost('description'),
                'price' => $this->request->getPost('price'),
                'stock' => $this->request->getPost('stock'),
                'category_id' => $this->request->getPost('category_id'),
                // Note: status is now auto-managed based on stock level
                'cost_price' => $this->request->getPost('cost_price') ?: null,
                'sku' => $this->request->getPost('sku') ?: null
            ];

            if (!$this->productModel->update($id, $data)) {
                $db->transRollback();
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Failed to update product basic information'
                ]);
            }

            // Handle variations if provided
            $variationsData = $this->request->getPost('variations_data');
            if ($variationsData) {
                $variations = json_decode($variationsData, true);
                if ($variations !== null) {
                    $this->updateProductVariations($id, $variations);
                }
            }

            $db->transComplete();

            if ($db->transStatus() === false) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Failed to update product. Transaction failed.'
                ]);
            }

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Product updated successfully!'
            ]);
            
        } catch (\Exception $e) {
            log_message('error', 'Product update error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'An error occurred while updating the product: ' . $e->getMessage()
            ]);
        }
    }

    private function updateProductVariations($productId, $variations)
    {
        try {
            $variationModel = new \App\Models\ProductVariationModel();
            $optionModel = new \App\Models\ProductVariationOptionModel();
            
            log_message('debug', 'Updating variations for product ' . $productId . ': ' . json_encode($variations));

            // Get existing variations
            $existingVariations = $variationModel->where('product_id', $productId)->findAll();
            $existingVariationIds = array_column($existingVariations, 'id');
            
            $processedVariationIds = [];

            foreach ($variations as $variationData) {
                if (!empty($variationData['variation_name'])) {
                    if (!empty($variationData['id']) && is_numeric($variationData['id'])) {
                        // Update existing variation
                        $variationModel->updateVariationWithOptions(
                            $variationData['id'],
                            $variationData
                        );
                        $processedVariationIds[] = $variationData['id'];
                    } else {
                        // Create new variation
                        $newVariationId = $variationModel->createVariationWithOptions(
                            $productId,
                            $variationData
                        );
                        if ($newVariationId) {
                            $processedVariationIds[] = $newVariationId;
                        }
                    }
                }
            }

            // Delete variations that were not processed (removed from the form)
            $variationsToDelete = array_diff($existingVariationIds, $processedVariationIds);
            foreach ($variationsToDelete as $variationId) {
                // Delete options first
                $optionModel->where('variation_id', $variationId)->delete();
                // Delete variation
                $variationModel->delete($variationId);
            }

            log_message('debug', 'Successfully updated variations for product ' . $productId);
            
        } catch (\Exception $e) {
            log_message('error', 'Error updating variations: ' . $e->getMessage());
            throw $e;
        }
    }

    public function delete($id)
    {
        if (!$this->isAdminLoggedIn()) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized access.']);
        }

        $product = $this->productModel->find($id);
        if (!$product) {
            return $this->response->setJSON(['success' => false, 'message' => 'Product not found.']);
        }

        // Check if product has associated order items
        $db = \Config\Database::connect();
        $orderItemsCount = $db->table('order_items')
            ->where('product_id', $id)
            ->countAllResults();

        if ($orderItemsCount > 0) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Cannot delete this product because it has associated orders. Consider setting it to inactive instead.',
                'suggestion' => 'soft_delete'
            ]);
        }

        try {
            $db->transStart();

            // Delete product images if they exist
            if (!empty($product['images'])) {
                $images = json_decode($product['images'], true);
                if ($images && is_array($images)) {
                    foreach ($images as $imageName) {
                        $imagePath = FCPATH . 'uploads/products/' . $imageName;
                        if (file_exists($imagePath)) {
                            unlink($imagePath);
                        }
                        // Also try to delete thumbnails if they exist
                        $thumbnailPath = FCPATH . 'uploads/products/thumbnails/' . $imageName;
                        if (file_exists($thumbnailPath)) {
                            unlink($thumbnailPath);
                        }
                    }
                }
            } elseif (!empty($product['image'])) {
                // Handle single image (backward compatibility)
                $imagePath = FCPATH . 'uploads/products/' . $product['image'];
                if (file_exists($imagePath)) {
                    unlink($imagePath);
                }
                $thumbnailPath = FCPATH . 'uploads/products/thumbnails/' . $product['image'];
                if (file_exists($thumbnailPath)) {
                    unlink($thumbnailPath);
                }
            }

            // Delete product variations and options if they exist
            if (class_exists('\\App\\Models\\ProductVariationModel')) {
                $variationModel = new \App\Models\ProductVariationModel();
                $optionModel = new \App\Models\ProductVariationOptionModel();
                
                $variations = $variationModel->where('product_id', $id)->findAll();
                foreach ($variations as $variation) {
                    $optionModel->where('variation_id', $variation['id'])->delete();
                }
                $variationModel->where('product_id', $id)->delete();
            }

            // Delete the product record
            $result = $this->productModel->delete($id);
            
            $db->transComplete();

            if ($db->transStatus() === false || !$result) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Failed to delete product from database.'
                ]);
            }

            log_message('info', "[ADMIN-PRODUCT-DELETE] Product {$id} ({$product['name']}) successfully deleted by admin.");

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Product deleted successfully!'
            ]);
            
        } catch (\Exception $e) {
            $db->transRollback();
            log_message('error', '[ADMIN-PRODUCT-DELETE] Exception occurred: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'An error occurred while deleting the product: ' . $e->getMessage()
            ]);
        }
    }

    public function uploadImages($id)
    {
        if (!$this->isAdminLoggedIn()) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized access.']);
        }

        $product = $this->productModel->find($id);
        if (!$product) {
            return $this->response->setJSON(['success' => false, 'message' => 'Product not found.']);
        }

        $uploadedFiles = [];
        $errors = [];
        $images = $this->request->getFiles();
        
        if (empty($images['images'])) {
            return $this->response->setJSON(['success' => false, 'message' => 'No images provided.']);
        }

        // Create temp directory for staging
        $tempDir = FCPATH . 'uploads/temp/product_' . $id . '/';
        if (!is_dir($tempDir)) {
            mkdir($tempDir, 0755, true);
        }

        foreach ($images['images'] as $image) {
            if ($image->isValid() && !$image->hasMoved()) {
                // Get file info before any operations
                $originalName = $image->getName();
                $fileSize = $image->getSize();
                $fileExtension = $image->getExtension();
                
                // Validate file extension instead of MIME type to avoid finfo_file issues
                $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                if (!in_array(strtolower($fileExtension), $allowedExtensions)) {
                    $errors[] = $originalName . ' - Invalid file type. Allowed: ' . implode(', ', $allowedExtensions);
                    continue;
                }

                if ($fileSize > 5242880) { // 5MB
                    $errors[] = $originalName . ' - File too large (max 5MB)';
                    continue;
                }

                // Generate unique name
                $fileName = uniqid() . '_' . time() . '.' . $fileExtension;
                
                // Move to temp directory
                if ($image->move($tempDir, $fileName)) {
                    // Get MIME type after successful move to avoid temp file issues
                    $movedFilePath = $tempDir . $fileName;
                    $mimeType = 'image/' . strtolower($fileExtension);
                    
                    // Use finfo on the moved file if available and safe
                    if (function_exists('finfo_open') && file_exists($movedFilePath)) {
                        $finfo = finfo_open(FILEINFO_MIME_TYPE);
                        if ($finfo) {
                            $detectedMime = finfo_file($finfo, $movedFilePath);
                            if ($detectedMime) {
                                $mimeType = $detectedMime;
                            }
                            finfo_close($finfo);
                        }
                    }
                    
                    $uploadedFiles[] = [
                        'original_name' => $originalName,
                        'temp_name' => $fileName,
                        'size' => $fileSize,
                        'type' => $mimeType
                    ];
                } else {
                    $errors[] = $originalName . ' - Failed to upload';
                }
            } else {
                $errors[] = ($image->getName() ?: 'Unknown file') . ' - Invalid or already moved';
            }
        }

        // Store uploaded files info in session for later processing
        $this->session->set('temp_uploaded_images_' . $id, $uploadedFiles);

        $response = [
            'success' => true,
            'message' => count($uploadedFiles) . ' images uploaded successfully',
            'uploaded_files' => $uploadedFiles,
            'errors' => $errors
        ];

        if (!empty($errors)) {
            $response['warnings'] = $errors;
        }

        return $this->response->setJSON($response);
    }

    public function applyImageChanges($id)
    {
        if (!$this->isAdminLoggedIn()) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized access.']);
        }

        $product = $this->productModel->find($id);
        if (!$product) {
            return $this->response->setJSON(['success' => false, 'message' => 'Product not found.']);
        }

        try {
            log_message('debug', 'ApplyImageChanges: Starting for product ID ' . $id);
            
            // Get temp uploaded images
            $tempImages = $this->session->get('temp_uploaded_images_' . $id) ?: [];
            $imagesToRemove = $this->request->getPost('images_to_remove');
            
            log_message('debug', 'ApplyImageChanges: Temp images count: ' . count($tempImages));
            log_message('debug', 'ApplyImageChanges: Images to remove: ' . ($imagesToRemove ?: 'none'));
            
            // Parse removed images
            $removedImages = [];
            if ($imagesToRemove) {
                $removedImages = json_decode($imagesToRemove, true) ?: [];
            }

            // Get current images
            $currentImages = [];
            if (!empty($product['images'])) {
                $currentImages = json_decode($product['images'], true) ?: [];
            } elseif (!empty($product['image'])) {
                $currentImages = [$product['image']];
            }
            
            log_message('debug', 'ApplyImageChanges: Current images: ' . json_encode($currentImages));

            // Remove specified images
            foreach ($removedImages as $imageToRemove) {
                $key = array_search($imageToRemove, $currentImages);
                if ($key !== false) {
                    // Delete physical file
                    $imagePath = FCPATH . 'uploads/products/' . $imageToRemove;
                    if (file_exists($imagePath)) {
                        unlink($imagePath);
                        log_message('debug', 'ApplyImageChanges: Deleted image file: ' . $imageToRemove);
                    }
                    unset($currentImages[$key]);
                }
            }

            // Move temp images to final location and add to current images
            $finalDir = FCPATH . 'uploads/products/';
            if (!is_dir($finalDir)) {
                mkdir($finalDir, 0755, true);
            }

            $tempDir = FCPATH . 'uploads/temp/product_' . $id . '/';
            $newImages = [];
            
            log_message('debug', 'ApplyImageChanges: Temp directory: ' . $tempDir);
            log_message('debug', 'ApplyImageChanges: Final directory: ' . $finalDir);

            foreach ($tempImages as $tempImage) {
                $tempPath = $tempDir . $tempImage['temp_name'];
                $finalName = uniqid() . '_' . time() . '.' . pathinfo($tempImage['temp_name'], PATHINFO_EXTENSION);
                $finalPath = $finalDir . $finalName;
                
                log_message('debug', 'ApplyImageChanges: Moving ' . $tempPath . ' to ' . $finalPath);

                if (file_exists($tempPath) && rename($tempPath, $finalPath)) {
                    $newImages[] = $finalName;
                    log_message('debug', 'ApplyImageChanges: Successfully moved to: ' . $finalName);
                } else {
                    log_message('error', 'ApplyImageChanges: Failed to move temp file: ' . $tempPath);
                }
            }

            // Combine current and new images
            $allImages = array_merge(array_values($currentImages), $newImages);
            
            log_message('debug', 'ApplyImageChanges: All images after merge: ' . json_encode($allImages));
            
            // Limit to 10 images
            if (count($allImages) > 10) {
                $allImages = array_slice($allImages, 0, 10);
            }

            // Update product with new images
            $updateData = [];
            if (count($allImages) > 1) {
                $updateData['images'] = json_encode($allImages);
                $updateData['image'] = $allImages[0]; // Set first image as main
            } elseif (count($allImages) === 1) {
                $updateData['image'] = $allImages[0];
                $updateData['images'] = null;
            } else {
                $updateData['image'] = null;
                $updateData['images'] = null;
            }
            
            log_message('debug', 'ApplyImageChanges: Update data: ' . json_encode($updateData));

            if ($this->productModel->update($id, $updateData)) {
                // Clean up temp directory
                if (is_dir($tempDir)) {
                    $this->deleteDirectory($tempDir);
                    log_message('debug', 'ApplyImageChanges: Cleaned up temp directory');
                }

                // Clear session data
                $this->session->remove('temp_uploaded_images_' . $id);
                log_message('debug', 'ApplyImageChanges: Cleared session data');

                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Photo changes applied successfully!',
                    'total_images' => count($allImages)
                ]);
            } else {
                log_message('error', 'ApplyImageChanges: Failed to update product in database');
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Failed to update product images'
                ]);
            }
        } catch (\Exception $e) {
            log_message('error', 'ApplyImageChanges: Exception - ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error applying changes: ' . $e->getMessage()
            ]);
        }
    }

    private function deleteDirectory($dir)
    {
        if (!is_dir($dir)) {
            return;
        }

        $files = array_diff(scandir($dir), ['.', '..']);
        foreach ($files as $file) {
            $path = $dir . '/' . $file;
            is_dir($path) ? $this->deleteDirectory($path) : unlink($path);
        }
        rmdir($dir);
    }

    public function getVariations($id)
    {
        if (!$this->isAdminLoggedIn()) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized access.']);
        }

        try {
            // Load the variation models
            $variationModel = new \App\Models\ProductVariationModel();
            
            // Get variations with options for this product
            $variations = $variationModel->getProductVariationsWithOptions($id);
            
            return $this->response->setJSON([
                'success' => true,
                'variations' => $variations
            ]);
        } catch (\Exception $e) {
            log_message('error', 'Error loading variations: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Failed to load variations'
            ]);
        }
    }

    public function updateStock()
    {
        log_message('debug', '[ADMIN-PRODUCT-UPDATE-STOCK] Starting stock update request');
        
        if (!$this->isAdminLoggedIn()) {
            log_message('warning', '[ADMIN-PRODUCT-UPDATE-STOCK] Unauthorized access attempt');
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized access.']);
        }

        $input = $this->request->getJSON(true);
        $productId = $input['product_id'] ?? null;
        $newStock = $input['stock_quantity'] ?? null;
        $note = $input['note'] ?? '';
        
        log_message('debug', '[ADMIN-PRODUCT-UPDATE-STOCK] Request data - Product ID: ' . $productId . ', New Stock: ' . $newStock . ', Note: ' . $note);

        if (!$productId || $newStock === null || $newStock < 0) {
            log_message('error', '[ADMIN-PRODUCT-UPDATE-STOCK] Invalid input data');
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Invalid product ID or stock quantity.'
            ]);
        }

        try {
            // Get current product data
            $product = $this->productModel->find($productId);
            if (!$product) {
                log_message('error', '[ADMIN-PRODUCT-UPDATE-STOCK] Product not found: ' . $productId);
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Product not found.'
                ]);
            }

            $oldStock = $product['stock'] ?? 0;
            log_message('debug', '[ADMIN-PRODUCT-UPDATE-STOCK] Current stock for product ' . $productId . ': ' . $oldStock);

            // Update the stock
            $updateData = ['stock' => $newStock];
            if ($this->productModel->update($productId, $updateData)) {
                
                log_message('info', "[ADMIN-PRODUCT-UPDATE-STOCK] Stock updated successfully - Product ID: {$productId}, Old Stock: {$oldStock}, New Stock: {$newStock}, Note: {$note}");
                
                // Process pre-order notifications if stock went from 0 to > 0
                if ($oldStock <= 0 && $newStock > 0) {
                    log_message('debug', '[ADMIN-PRODUCT-UPDATE-STOCK] Product came back in stock, processing pre-order notifications');
                    try {
                        $notificationService = new \App\Services\NotificationService();
                        $notificationResult = $notificationService->processPreOrderStockAlerts($productId, $newStock, $oldStock);
                        
                        if ($notificationResult['success']) {
                            log_message('info', "[ADMIN-PRODUCT-UPDATE-STOCK] Successfully sent {$notificationResult['notifications_sent']} pre-order notifications for product {$productId} ({$notificationResult['product_name']})");
                        } else {
                            log_message('warning', "[ADMIN-PRODUCT-UPDATE-STOCK] Failed to send pre-order notifications: {$notificationResult['message']}");
                        }
                    } catch (\Exception $e) {
                        log_message('error', '[ADMIN-PRODUCT-UPDATE-STOCK] Exception while sending pre-order notifications: ' . $e->getMessage());
                        // Continue without failing the stock update
                    }
                } else {
                    log_message('debug', '[ADMIN-PRODUCT-UPDATE-STOCK] No pre-order notifications needed (old: ' . $oldStock . ', new: ' . $newStock . ')');
                }
                
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Stock updated successfully!',
                    'old_stock' => $oldStock,
                    'new_stock' => $newStock
                ]);
            } else {
                log_message('error', '[ADMIN-PRODUCT-UPDATE-STOCK] Database update failed for product ' . $productId);
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Failed to update stock.'
                ]);
            }
        } catch (\Exception $e) {
            log_message('error', '[ADMIN-PRODUCT-UPDATE-STOCK] Exception occurred: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'An error occurred while updating stock: ' . $e->getMessage()
            ]);
        }
    }

    public function data()
    {
        log_message('debug', '[ADMIN-PRODUCT-DATA] Starting product data request');
        
        if (!$this->isAdminLoggedIn()) {
            log_message('warning', '[ADMIN-PRODUCT-DATA] Unauthorized access attempt');
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized access.']);
        }

        $page = (int)($this->request->getGet('page') ?? 1);
        $perPage = 12;
        $category = $this->request->getGet('category');
        $status = $this->request->getGet('status');
        $stock = $this->request->getGet('stock');
        $search = $this->request->getGet('search');
        
        log_message('debug', "[ADMIN-PRODUCT-DATA] Request parameters - Page: {$page}, Category: {$category}, Status: {$status}, Stock: {$stock}, Search: {$search}");

        try {
            $builder = $this->productModel->builder();
            $builder->select('products.*, categories.name as category_name');
            $builder->join('categories', 'categories.id = products.category_id', 'left');

            // Apply filters
            if ($category) {
                $builder->where('products.category_id', $category);
                log_message('debug', '[ADMIN-PRODUCT-DATA] Applied category filter: ' . $category);
            }
            if ($status) {
                $builder->where('products.status', $status);
                log_message('debug', '[ADMIN-PRODUCT-DATA] Applied status filter: ' . $status);
            }
            if ($stock) {
                switch ($stock) {
                    case 'in_stock':
                        $builder->where('products.stock >', 10);
                        break;
                    case 'low_stock':
                        $builder->where('products.stock <=', 10);
                        $builder->where('products.stock >', 0);
                        break;
                    case 'out_of_stock':
                        $builder->where('products.stock', 0);
                        break;
                }
                log_message('debug', '[ADMIN-PRODUCT-DATA] Applied stock filter: ' . $stock);
            }
            if ($search) {
                $builder->groupStart();
                $builder->like('products.name', $search);
                $builder->orLike('products.sku', $search);
                $builder->orLike('products.description', $search);
                $builder->groupEnd();
                log_message('debug', '[ADMIN-PRODUCT-DATA] Applied search filter: ' . $search);
            }

            // Get total count for pagination
            $totalCount = $builder->countAllResults(false);
            log_message('debug', '[ADMIN-PRODUCT-DATA] Total products matching filters: ' . $totalCount);
            
            // Apply pagination
            $offset = ($page - 1) * $perPage;
            $builder->limit($perPage, $offset);
            $builder->orderBy('products.created_at', 'DESC');
            
            $products = $builder->get()->getResultArray();
            log_message('debug', '[ADMIN-PRODUCT-DATA] Retrieved ' . count($products) . ' products for page ' . $page);

            // Attach sales aggregates (total_sold and total_revenue) to each product
            try {
                $productIds = array_column($products, 'id');
                $salesMap = [];
                if (!empty($productIds)) {
                    $db2 = \Config\Database::connect();
                    $salesRows = $db2->table('order_items')
                        ->select("order_items.product_id, SUM(order_items.quantity) as total_sold, SUM(order_items.quantity * (order_items.price - COALESCE(products.cost_price, 0))) as total_revenue")
                        ->join('orders', 'orders.id = order_items.order_id', 'left')
                        ->join('products', 'products.id = order_items.product_id', 'left')
                        ->whereIn('order_items.product_id', $productIds)
                        ->where('orders.status !=', 'cancelled')
                        ->groupBy('order_items.product_id')
                        ->get()
                        ->getResultArray();

                    foreach ($salesRows as $s) {
                        $salesMap[$s['product_id']] = [
                            'total_sold' => (int) ($s['total_sold'] ?? 0),
                            'total_revenue' => (float) ($s['total_revenue'] ?? 0)
                        ];
                    }
                }

                // Attach values to products
                foreach ($products as &$p) {
                    $pid = $p['id'];
                    $p['total_sold'] = $salesMap[$pid]['total_sold'] ?? 0;
                    $p['total_revenue'] = isset($salesMap[$pid]['total_revenue']) ? round($salesMap[$pid]['total_revenue'], 2) : 0;
                }
                unset($p);

                log_message('debug', '[ADMIN-PRODUCT-DATA] Attached sales aggregates for products');
            } catch (\Exception $e) {
                log_message('error', '[ADMIN-PRODUCT-DATA] Failed to attach sales aggregates: ' . $e->getMessage());
                // Proceed without aggregates
            }

            // Calculate pagination info
            $totalPages = ceil($totalCount / $perPage);
            $from = $offset + 1;
            $to = min($offset + $perPage, $totalCount);
            
            log_message('debug', "[ADMIN-PRODUCT-DATA] Pagination info - Total pages: {$totalPages}, From: {$from}, To: {$to}");

            return $this->response->setJSON([
                'success' => true,
                'products' => $products,
                'pagination' => [
                    'current_page' => $page,
                    'total_pages' => $totalPages,
                    'per_page' => $perPage,
                    'total' => $totalCount,
                    'from' => $from,
                    'to' => $to
                ]
            ]);
        } catch (\Exception $e) {
            log_message('error', '[ADMIN-PRODUCT-DATA] Exception occurred: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Failed to load products: ' . $e->getMessage()
            ]);
        }
    }

    public function stats()
    {
        if (!$this->isAdminLoggedIn()) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized access.']);
        }

        try {
            $totalProducts = $this->productModel->countAll();
            $activeProducts = $this->productModel->where('status', 'active')->countAllResults();
            $lowStockProducts = $this->productModel->where('stock <=', 10)->where('stock >', 0)->countAllResults();
            $outOfStockProducts = $this->productModel->where('stock', 0)->countAllResults();

            return $this->response->setJSON([
                'success' => true,
                'stats' => [
                    'total_products' => $totalProducts,
                    'active_products' => $activeProducts,
                    'low_stock_products' => $lowStockProducts,
                    'out_of_stock' => $outOfStockProducts
                ]
            ]);
        } catch (\Exception $e) {
            log_message('error', 'Error loading product stats: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Failed to load stats'
            ]);
        }
    }

    public function getCategories()
    {
        if (!$this->isAdminLoggedIn()) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized access.']);
        }

        try {
            $categories = $this->categoryModel->findAll();
            return $this->response->setJSON([
                'success' => true,
                'categories' => $categories
            ]);
        } catch (\Exception $e) {
            log_message('error', 'Error loading categories: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Failed to load categories'
            ]);
        }
    }

    public function view($id)
    {
        if (!$this->isAdminLoggedIn()) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized access.']);
        }

        try {
            $product = $this->productModel->getProductWithCategory($id, true); // Include inactive
            if (!$product) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Product not found.'
                ]);
            }

            // Get product variations with pricing and stock information
            $db = \Config\Database::connect();
            $variations = $db->query("
                SELECT 
                    pv.id as variation_id,
                    pv.variation_name,
                    pvo.id as option_id,
                    pvo.option_name,
                    pvo.stock_adjustment as stock,
                    pvo.price_adjustment as selling_price,
                    ? as cost_price,
                    (pvo.price_adjustment - ?) as profit,
                    CASE 
                        WHEN ? > 0 
                        THEN ROUND(((pvo.price_adjustment - ?) / pvo.price_adjustment) * 100, 2)
                        ELSE 0
                    END as profit_margin,
                    CASE
                        WHEN pvo.price_adjustment > ? THEN 'profitable'
                        WHEN pvo.price_adjustment = ? THEN 'break-even'
                        ELSE 'loss'
                    END as profit_status
                FROM product_variations pv
                LEFT JOIN product_variation_options pvo ON pv.id = pvo.variation_id
                WHERE pv.product_id = ?
                  AND pvo.is_active = 1
                ORDER BY pv.variation_name, pvo.option_name
            ", [
                $product['cost_price'] ?? 0,
                $product['cost_price'] ?? 0,
                $product['cost_price'] ?? 0,
                $product['cost_price'] ?? 0,
                $product['cost_price'] ?? 0,
                $product['cost_price'] ?? 0,
                $id
            ])->getResultArray();

            $product['variations'] = $variations;

            // Calculate total stock from variations if they exist
            if (!empty($variations)) {
                $product['variation_total_stock'] = array_sum(array_column($variations, 'stock'));
                $product['variation_price_min'] = min(array_column($variations, 'selling_price'));
                $product['variation_price_max'] = max(array_column($variations, 'selling_price'));
                $product['has_variations'] = true;
            } else {
                $product['has_variations'] = false;
            }

            // Generate HTML for product details modal
            $html = $this->generateProductDetailsHtml($product);

            return $this->response->setJSON([
                'success' => true,
                'html' => $html,
                'product' => $product
            ]);
        } catch (\Exception $e) {
            log_message('error', 'Error loading product details: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Failed to load product details'
            ]);
        }
    }

    private function generateProductDetailsHtml($product)
    {
        $fallbackImage = base_url('images/branding/paxs-logo.png');
        $productImage = $product['image'] ? base_url('uploads/products/' . $product['image']) : $fallbackImage;
        
        $html = '<div class="row">';
        $html .= '<div class="col-md-4">';
        $html .= '<img src="' . $productImage . '" ';
        $html .= 'alt="' . esc($product['name']) . '" ';
        $html .= 'class="img-fluid rounded" ';
        $html .= 'style="width: 100%; max-height: 300px; object-fit: cover;" ';
        $html .= 'onerror="this.src=\'' . $fallbackImage . '\'">';
        $html .= '</div>';
        
        $html .= '<div class="col-md-8">';
        $html .= '<h4>' . esc($product['name']) . '</h4>';
        $html .= '<p class="text-muted mb-2">SKU: ' . esc($product['sku'] ?? 'N/A') . '</p>';
        $html .= '<p class="text-muted mb-2">Category: ' . esc($product['category_name'] ?? 'Uncategorized') . '</p>';
        
        $html .= '<div class="mb-3">';
        $html .= '<span class="badge ' . ($product['status'] === 'active' ? 'badge-success' : 'badge-secondary') . '">' . ucfirst($product['status']) . '</span>';
        
        // Show stock badge
        $stockDisplay = $product['stock'];
        if (!empty($product['has_variations'])) {
            $stockDisplay = $product['variation_total_stock'];
            $html .= '<span class="badge badge-info ml-2">' . count($product['variations']) . ' variations</span>';
        }
        $html .= '<span class="badge ' . ($stockDisplay > 10 ? 'badge-success' : ($stockDisplay > 0 ? 'badge-warning' : 'badge-danger')) . ' ml-2">' . $stockDisplay . ' in stock</span>';
        $html .= '</div>';
        
        // Show price information
        $html .= '<div class="mb-3">';
        if (!empty($product['has_variations'])) {
            $html .= '<h5 class="text-primary">₱' . number_format($product['variation_price_min'], 2) . ' - ₱' . number_format($product['variation_price_max'], 2) . '</h5>';
            $html .= '<p class="text-muted small">Base Price: ₱' . number_format($product['price'], 2) . '</p>';
        } else {
            $html .= '<h5 class="text-primary">₱' . number_format($product['price'], 2) . '</h5>';
        }
        if ($product['cost_price']) {
            $html .= '<p class="text-muted">Cost: ₱' . number_format($product['cost_price'], 2) . '</p>';
        }
        $html .= '</div>';
        
        // Show variations table if exists
        if (!empty($product['variations'])) {
            $html .= '<div class="mb-3">';
            $html .= '<h6 class="mb-2"><i class="mdi mdi-format-list-bulleted"></i> Variations</h6>';
            $html .= '<div class="table-responsive" style="max-height: 200px; overflow-y: auto;">';
            $html .= '<table class="table table-sm table-bordered">';
            $html .= '<thead class="thead-light">';
            $html .= '<tr>';
            $html .= '<th>Variation</th>';
            $html .= '<th class="text-center">Stock</th>';
            $html .= '<th class="text-right">Selling Price</th>';
            $html .= '<th class="text-right">Cost</th>';
            $html .= '<th class="text-right">Profit</th>';
            $html .= '<th class="text-center">Status</th>';
            $html .= '</tr>';
            $html .= '</thead>';
            $html .= '<tbody>';
            
            foreach ($product['variations'] as $variation) {
                $profitClass = $variation['profit_status'] === 'profitable' ? 'text-success' : ($variation['profit_status'] === 'loss' ? 'text-danger' : 'text-warning');
                $statusBadge = $variation['profit_status'] === 'profitable' ? 'badge-success' : ($variation['profit_status'] === 'loss' ? 'badge-danger' : 'badge-warning');
                
                $html .= '<tr>';
                $html .= '<td><strong>' . esc($variation['variation_name']) . ':</strong> ' . esc($variation['option_name']) . '</td>';
                $html .= '<td class="text-center">' . $variation['stock'] . '</td>';
                $html .= '<td class="text-right">₱' . number_format($variation['selling_price'], 2) . '</td>';
                $html .= '<td class="text-right">₱' . number_format($variation['cost_price'], 2) . '</td>';
                $html .= '<td class="text-right ' . $profitClass . '">₱' . number_format($variation['profit'], 2) . '<br><small>(' . $variation['profit_margin'] . '%)</small></td>';
                $html .= '<td class="text-center"><span class="badge ' . $statusBadge . '">' . ucfirst($variation['profit_status']) . '</span></td>';
                $html .= '</tr>';
            }
            
            $html .= '</tbody>';
            $html .= '</table>';
            $html .= '</div>';
            $html .= '</div>';
        }
        
        if ($product['description']) {
            $html .= '<div class="mb-3">';
            $html .= '<h6>Description</h6>';
            $html .= '<p>' . nl2br(esc($product['description'])) . '</p>';
            $html .= '</div>';
        }
        
        $html .= '<div class="mb-3">';
        $html .= '<h6>Product Information</h6>';
        $html .= '<ul class="list-unstyled">';
        $html .= '<li><strong>Created:</strong> ' . date('M d, Y H:i', strtotime($product['created_at'])) . '</li>';
        $html .= '<li><strong>Last Updated:</strong> ' . date('M d, Y H:i', strtotime($product['updated_at'])) . '</li>';
        $html .= '</ul>';
        $html .= '</div>';
        
        $html .= '</div>';
        $html .= '</div>';
        
        return $html;
    }

    /**
     * Sync all product statuses based on stock levels
     */
    public function syncProductStatuses()
    {
        if (!$this->isAdminLoggedIn()) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized access.']);
        }

        try {
            $result = $this->productModel->syncAllProductStatuses();
            
            if ($result['success']) {
                log_message('info', '[ADMIN-PRODUCT-SYNC] Successfully synced product statuses - Total updated: ' . $result['total_updated']);
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Product statuses synchronized successfully!',
                    'data' => [
                        'active_updated' => $result['active_updated'],
                        'inactive_updated' => $result['inactive_updated'],
                        'total_updated' => $result['total_updated']
                    ]
                ]);
            } else {
                log_message('error', '[ADMIN-PRODUCT-SYNC] Failed to sync product statuses: ' . $result['error']);
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Failed to synchronize product statuses: ' . $result['error']
                ]);
            }
        } catch (\Exception $e) {
            log_message('error', '[ADMIN-PRODUCT-SYNC] Exception during product sync: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'An error occurred while synchronizing product statuses.'
            ]);
        }
    }

    private function isAdminLoggedIn(): bool
    {
        return $this->session->get('admin_logged_in') && $this->session->get('admin_id');
    }
}