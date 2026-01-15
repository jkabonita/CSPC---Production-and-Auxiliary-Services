<?php

namespace App\Controllers\Student;

use App\Controllers\BaseController;
use App\Models\ProductModel;
use App\Models\ProductVariationModel;

class ProductsController extends BaseController
{
    protected $productModel;
    protected $productVariationModel;

    public function __construct()
    {
        $this->productModel = new ProductModel();
        $this->productVariationModel = new ProductVariationModel();
    }

    private function getProductsFromModel($search = null, $category = null, $sortBy = 'name', $page = 1, $perPage = 12)
    {
        try {
            // Get ALL products (no status filtering)
            if (empty($search) && empty($category)) {
                // No filters - get all products
                $products = $this->productModel->getProductsWithCategory(null);
                
                // DEBUG: Log what we're getting
                log_message('info', 'getProductsFromModel: Retrieved ' . count($products) . ' products (no filters)');
                
            } elseif (!empty($category) && empty($search)) {
                // Category filter only
                $products = $this->productModel->getProductsByCategory($category, null);
                
                // DEBUG: Log what we're getting
                log_message('info', 'getProductsFromModel: Retrieved ' . count($products) . ' products (category filter)');
                
            } elseif (!empty($search)) {
                // Search filter
                $products = $this->productModel->searchProducts($search);
                
                // Apply category filter to search results if needed
                if (!empty($category)) {
                    $products = array_filter($products, function($product) use ($category) {
                        return $product['category_id'] == $category;
                    });
                }
                
                // DEBUG: Log what we're getting
                log_message('info', 'getProductsFromModel: Retrieved ' . count($products) . ' products (search filter)');
                
            } else {
                $products = $this->productModel->getProductsWithCategory(null);
                
                // DEBUG: Log what we're getting
                log_message('info', 'getProductsFromModel: Retrieved ' . count($products) . ' products (fallback)');
            }
            
            // DEBUG: Log stock levels of products
            $stockInfo = [];
            foreach ($products as $product) {
                $stockInfo[] = $product['name'] . ' (stock: ' . $product['stock'] . ')';
            }
            log_message('info', 'Products stock info: ' . implode(', ', array_slice($stockInfo, 0, 5)));
            
            // Apply sorting
            $products = $this->sortProducts($products, $sortBy);
            
            // Apply pagination
            $offset = ($page - 1) * $perPage;
            $products = array_slice($products, $offset, $perPage);
            
            return $products;
            
        } catch (\Exception $e) {
            log_message('error', 'Error in getProductsFromModel: ' . $e->getMessage());
            // Fallback to original method
            return $this->getProducts($search, $category, $sortBy, $page, $perPage);
        }
    }
    
    private function sortProducts($products, $sortBy)
    {
        switch ($sortBy) {
            case 'price_low':
                usort($products, function($a, $b) {
                    return $a['price'] <=> $b['price'];
                });
                break;
            case 'price_high':
                usort($products, function($a, $b) {
                    return $b['price'] <=> $a['price'];
                });
                break;
            case 'newest':
                usort($products, function($a, $b) {
                    return strtotime($b['created_at']) <=> strtotime($a['created_at']);
                });
                break;
            case 'stock':
                usort($products, function($a, $b) {
                    return ($b['stock'] ?? 0) <=> ($a['stock'] ?? 0);
                });
                break;
            case 'name':
            default:
                usort($products, function($a, $b) {
                    return strcasecmp($a['name'], $b['name']);
                });
                break;
        }
        return $products;
    }

    public function index()
    {
        // Check if student is logged in (but don't redirect - allow public access)
        $isLoggedIn = session()->get('student_logged_in') ?? false;

        // Add debugging
        log_message('info', 'ProductsController::index() called. Logged in: ' . ($isLoggedIn ? 'yes' : 'no'));

        try {
            // Get search parameters
            $search = $this->request->getGet('search');
            $category = $this->request->getGet('category');
            $sortBy = $this->request->getGet('sort') ?? 'name';
            $page = (int) ($this->request->getGet('page') ?? 1);
            $perPage = 12;
            $availability = $this->request->getGet('availability'); // 'active' or 'inactive'

            // If availability filter provided, use stock-based filtering
            if (!empty($availability) && in_array($availability, ['active', 'inactive'])) {
                // Map availability to stock status
                $stockFilter = ($availability === 'active') ? 'in_stock' : 'out_of_stock';
                
                // Get products based on stock availability
                $allProducts = $this->productModel->getProductsByStockAvailability($stockFilter, null);

                // Apply category/search filters on top if provided
                if (!empty($search)) {
                    $allProducts = array_filter($allProducts, function($p) use ($search) {
                        return stripos($p['name'] ?? '', $search) !== false || stripos($p['description'] ?? '', $search) !== false;
                    });
                }
                if (!empty($category)) {
                    $allProducts = array_filter($allProducts, function($p) use ($category) {
                        return ($p['category_id'] ?? null) == $category;
                    });
                }

                // Apply sorting
                $allProducts = $this->sortProducts(array_values($allProducts), $sortBy);

                // Pagination
                $offset = ($page - 1) * $perPage;
                $products = array_slice($allProducts, $offset, $perPage);

                // Totals
                $totalProducts = count($allProducts);

            } else {
                // Get products using ProductModel methods (include all products)
                $products = $this->getProductsFromModel($search, $category, $sortBy, $page, $perPage);
                
                // Get total count for pagination
                $totalProducts = $this->getTotalProducts($search, $category);
            }
            
            // Get categories for filter
            $categories = $this->getCategories();            
            // Calculate pagination
            $totalPages = ceil($totalProducts / $perPage);
            
            $data = [
                'title' => 'All Products - PRODAXSYS',
                'products' => $products,
                'categories' => $categories,
                'currentSearch' => $search,
                'currentCategory' => $category,
                'currentSort' => $sortBy,
                'currentAvailability' => $availability ?? null,
                'currentPage' => $page,
                'totalPages' => $totalPages,
                'totalProducts' => $totalProducts,
                'perPage' => $perPage,
                'hasFilters' => !empty($search) || !empty($category) || $sortBy !== 'name' || !empty($availability),
                'isLoggedIn' => $isLoggedIn, // Pass login status
                'isPublicView' => !$isLoggedIn // Flag for public viewing mode
            ];

            return view('student/products/index', $data);

        } catch (\Exception $e) {
            log_message('error', 'Error loading products page: ' . $e->getMessage());
            
            // Fallback: Try to get products using simpler ProductModel methods
            $fallbackProducts = [];
            try {
                $fallbackProducts = $this->productModel->getFeaturedProducts(12);
                log_message('info', 'Using fallback featured products, count: ' . count($fallbackProducts));
            } catch (\Exception $fe) {
                log_message('error', 'Fallback products also failed: ' . $fe->getMessage());
            }
            
            return view('student/products/index', [
                'title' => 'All Products - PRODAXSYS',
                'products' => $fallbackProducts,
                'categories' => [],
                'currentSearch' => '',
                'currentCategory' => '',
                'currentSort' => 'name',
                'currentPage' => 1,
                'totalPages' => 1,
                'totalProducts' => count($fallbackProducts),
                'perPage' => 12,
                'hasFilters' => false,
                'error' => 'Some features may be limited. Showing available products.'
            ]);
        }
    }

    private function getProducts($search = null, $category = null, $sortBy = 'name', $page = 1, $perPage = 12)
    {
        $builder = $this->productModel->builder();
        
        // Basic query - show all products
        $builder->select('products.*, categories.name as category_name')
                ->join('categories', 'categories.id = products.category_id', 'left');

        // Apply search filter
        if (!empty($search)) {
            $builder->groupStart()
                    ->like('products.name', $search)
                    ->orLike('products.description', $search)
                    ->orLike('categories.name', $search)
                    ->groupEnd();
        }

        // Apply category filter
        if (!empty($category)) {
            $builder->where('products.category_id', $category);
        }

        // Apply sorting
        switch ($sortBy) {
            case 'price_low':
                $builder->orderBy('products.price', 'ASC');
                break;
            case 'price_high':
                $builder->orderBy('products.price', 'DESC');
                break;
            case 'newest':
                $builder->orderBy('products.created_at', 'DESC');
                break;
            case 'stock':
                $builder->orderBy('products.stock', 'DESC');
                break;
            case 'name':
            default:
                $builder->orderBy('products.name', 'ASC');
                break;
        }

        // Apply pagination
        $offset = ($page - 1) * $perPage;
        $builder->limit($perPage, $offset);

        return $builder->get()->getResultArray();
    }

    private function getTotalProducts($search = null, $category = null)
    {
        try {
            // Try using ProductModel methods first (include all products)
            if (empty($search) && empty($category)) {
                $products = $this->productModel->getProductsWithCategory(null);
            } elseif (!empty($category) && empty($search)) {
                $products = $this->productModel->getProductsByCategory($category, null);
            } elseif (!empty($search)) {
                $products = $this->productModel->searchProducts($search);
                if (!empty($category)) {
                    $products = array_filter($products, function($product) use ($category) {
                        return $product['category_id'] == $category;
                    });
                }
            } else {
                $products = $this->productModel->getProductsWithCategory(null);
            }
            
            return count($products);
            
        } catch (\Exception $e) {
            log_message('error', 'Error in getTotalProducts: ' . $e->getMessage());
            
            // Fallback to database query
            try {
                $builder = $this->productModel->builder();
                
                $builder->select('COUNT(*) as total')
                        ->join('categories', 'categories.id = products.category_id', 'left');

                // Apply same filters
                if (!empty($search)) {
                    $builder->groupStart()
                            ->like('products.name', $search)
                            ->orLike('products.description', $search)
                            ->orLike('categories.name', $search)
                            ->groupEnd();
                }

                if (!empty($category)) {
                    $builder->where('products.category_id', $category);
                }

                $result = $builder->get()->getRowArray();
                return $result['total'] ?? 0;
                
            } catch (\Exception $e2) {
                log_message('error', 'Fallback getTotalProducts also failed: ' . $e2->getMessage());
                return 0;
            }
        }
    }

    private function getCategories()
    {
        $db = \Config\Database::connect();
        
        try {
            // First check if categories table exists
            if (!$db->tableExists('categories')) {
                log_message('warning', 'Categories table does not exist');
                return [];
            }
            
            $categories = $db->table('categories')
                            ->select('id, name')
                            ->orderBy('name', 'ASC')
                            ->get()
                            ->getResultArray();
                            
            log_message('info', 'Found ' . count($categories) . ' categories');
            return $categories;
            
        } catch (\Exception $e) {
            log_message('error', 'Error fetching categories: ' . $e->getMessage());
            return [];
        }
    }

    public function show($id)
    {
        // Check if student is logged in
        if (!session()->get('student_logged_in')) {
            return redirect()->to('/login')->with('error', 'Please log in to access this page.');
        }
        
        log_message('info', '[SHOW] Loading product ID: ' . $id);

        try {
            // Try to get product with the advanced method first
            $product = null;
            $variations = [];
            
            try {
                $product = $this->productModel->getProductWithCategory($id);
                log_message('info', '[SHOW] getProductWithCategory result: ' . ($product ? 'found' : 'null'));
            } catch (\Exception $e) {
                log_message('error', '[SHOW] getProductWithCategory failed: ' . $e->getMessage());
            }
            
            // Fallback: Simple query if advanced method fails
            if (!$product) {
                log_message('info', '[SHOW] Trying fallback simple query...');
                $db = \Config\Database::connect();
                
                $product = $db->table('products')
                    ->select('products.*, categories.name as category_name')
                    ->join('categories', 'categories.id = products.category_id', 'left')
                    ->where('products.id', $id)
                    ->get()
                    ->getRowArray();
                    
                log_message('info', '[SHOW] Fallback query result: ' . ($product ? 'found' : 'null'));
                
                if ($product) {
                    // Add default values for variation fields
                    $product['variation_count'] = 0;
                    $product['option_count'] = 0;
                }
            }

            if (!$product) {
                log_message('error', '[SHOW] Product not found with ID: ' . $id);
                throw new \CodeIgniter\Exceptions\PageNotFoundException('Product not found');
            }
            
            // Try to load product variations (with fallback to empty array)
            try {
                $variations = $this->productVariationModel->getProductVariationsWithOptions($id);
            } catch (\Exception $e) {
                log_message('error', '[SHOW] Failed to load variations: ' . $e->getMessage());
                $variations = [];
            }

            // Get related products (simple query, no variation complexity)
            $relatedProducts = [];
            try {
                $db = \Config\Database::connect();
                $relatedProducts = $db->table('products')
                    ->select('products.*, categories.name as category_name')
                    ->join('categories', 'categories.id = products.category_id', 'left')
                    ->where('products.category_id', $product['category_id'])
                    ->where('products.id !=', $id)
                    ->orderBy('RAND()')
                    ->limit(4)
                    ->get()
                    ->getResultArray();
                    
                // Add default variation fields to related products
                foreach ($relatedProducts as &$relatedProduct) {
                    $relatedProduct['variation_count'] = 0;
                    $relatedProduct['variation_total_stock'] = (int)($relatedProduct['stock'] ?? 0);
                }
                unset($relatedProduct);
            } catch (\Exception $e) {
                log_message('error', '[SHOW] Failed to load related products: ' . $e->getMessage());
            }

            $data = [
                'title' => esc($product['name']) . ' - PRODAXSYS',
                'product' => $product,
                'variations' => $variations,
                'relatedProducts' => $relatedProducts
            ];

            return view('student/products/show', $data);

        } catch (\CodeIgniter\Exceptions\PageNotFoundException $e) {
            throw $e;
        } catch (\Exception $e) {
            log_message('error', '[SHOW] Unexpected error: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Product not found');
        }
    }

    /**
     * Search endpoint for real-time product page updates
     */
    public function search()
    {
        // Check if student is logged in
        if (!session()->get('student_logged_in')) {
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Unauthorized'
            ])->setStatusCode(401);
        }

        $search = $this->request->getGet('q') ?? '';
        $limit = (int) ($this->request->getGet('limit') ?? 20);
        $category = $this->request->getGet('category');
        $sortBy = $this->request->getGet('sort') ?? 'name';
        
        try {
            // Get products using the same logic as index method
            $products = $this->getProductsFromModel($search, $category, $sortBy, 1, $limit);
            
            // Format results for frontend
            $results = [];
            foreach ($products as $product) {
                $imageUrl = !empty($product['image']) ? base_url('uploads/products/' . $product['image']) : base_url('placeholder.png');
                
                $results[] = [
                    'id' => $product['id'],
                    'name' => $product['name'],
                    'description' => $product['description'] ?? '',
                    'price' => $product['price'],
                    'image_url' => $imageUrl,
                    'stock' => $product['stock'] ?? 0,
                    'category' => $product['category_name'] ?? 'Uncategorized',
                    'category_id' => $product['category_id'] ?? null
                ];
            }
            
            return $this->response->setJSON([
                'success' => true,
                'products' => $results,
                'total' => count($results),
                'query' => $search
            ]);
            
        } catch (\Exception $e) {
            log_message('error', 'Search endpoint error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Search failed',
                'message' => $e->getMessage()
            ])->setStatusCode(500);
        }
    }

    /**
     * Search API endpoint for dropdown results
     */
    public function searchApi()
    {
        // Check if student is logged in
        if (!session()->get('student_logged_in')) {
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Unauthorized'
            ])->setStatusCode(401);
        }

        $search = $this->request->getGet('q') ?? $this->request->getPost('q');
        $limit = (int) ($this->request->getGet('limit') ?? 10); // Default to 10, but allow override
        
        if (empty($search)) {
            // If no search query, return recent/featured products
            try {
                $products = $this->productModel->getProducts();
                $products = array_slice($products, 0, $limit);
            } catch (\Exception $e) {
                $products = [];
            }
        } else {
            if (strlen(trim($search)) < 1) {
                return $this->response->setJSON([
                    'success' => true,
                    'results' => []
                ]);
            }

            try {
                // Get search results using existing model method
                $products = $this->productModel->searchProducts($search);
                
                // For dropdown, limit to 5; for products page, use the limit parameter
                $isDropdownRequest = $limit <= 5;
                $maxResults = $isDropdownRequest ? 5 : $limit;
                $products = array_slice($products, 0, $maxResults);
                
            } catch (\Exception $e) {
                log_message('error', 'Search API error: ' . $e->getMessage());
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Search failed'
                ])->setStatusCode(500);
            }
        }
            
        // Format results for frontend
        $results = [];
        foreach ($products as $product) {
            $results[] = [
                'id' => $product['id'],
                'name' => $product['name'],
                'price' => number_format($product['price'], 2),
                'image_url' => !empty($product['image']) ? base_url('uploads/products/' . $product['image']) : base_url('placeholder.png'),
                'stock' => $product['stock'] ?? 0,
                'in_stock' => ($product['stock'] ?? 0) > 0,
                'url' => base_url('student/products/show/' . $product['id']),
                'category' => $product['category_name'] ?? 'Uncategorized'
            ];
        }
        
        return $this->response->setJSON([
            'success' => true,
            'products' => $results,
            'total' => count($results),
            'search_url' => base_url('student/products?search=' . urlencode($search))
        ]);
    }

    // Debug method to test if controller is accessible
    public function test()
    {
        log_message('info', 'ProductsController::test() method called');
        
        // Test basic model access
        try {
            $products = $this->productModel->getFeaturedProducts(3);
            $productCount = count($products);
            log_message('info', 'Found ' . $productCount . ' featured products');
            
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Products controller is working',
                'product_count' => $productCount,
                'products' => $products,
                'student_id' => session()->get('student_id'),
                'student_logged_in' => session()->get('student_logged_in')
            ]);
            
        } catch (\Exception $e) {
            log_message('error', 'Test method error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'error' => $e->getMessage(),
                'student_id' => session()->get('student_id'),
                'student_logged_in' => session()->get('student_logged_in')
            ]);
        }
    }

    /**
     * Show product details page - PUBLIC VERSION for any product
     * Allows viewing without login, but requires login for cart/purchase actions
     */
    public function showPublic($id)
    {
        // Check if student is logged in (but don't redirect)
        $isLoggedIn = session()->get('student_logged_in') ?? false;
        
        log_message('info', '[SHOW-PUBLIC] Loading product ID: ' . $id);

        try {
            // Try to get product with the advanced method first
            $product = null;
            $variations = [];
            
            try {
                $product = $this->productModel->getProductWithCategory($id);
                log_message('info', '[SHOW-PUBLIC] getProductWithCategory result: ' . ($product ? 'found' : 'null'));
            } catch (\Exception $e) {
                log_message('error', '[SHOW-PUBLIC] getProductWithCategory failed: ' . $e->getMessage());
            }
            
            // Fallback: Simple query if advanced method fails
            if (!$product) {
                log_message('info', '[SHOW-PUBLIC] Trying fallback simple query...');
                $db = \Config\Database::connect();
                
                $product = $db->table('products')
                    ->select('products.*, categories.name as category_name')
                    ->join('categories', 'categories.id = products.category_id', 'left')
                    ->where('products.id', $id)
                    ->get()
                    ->getRowArray();
                    
                log_message('info', '[SHOW-PUBLIC] Fallback query result: ' . ($product ? 'found' : 'null'));
                
                if ($product) {
                    // Add default values for variation fields
                    $product['variation_count'] = 0;
                    $product['option_count'] = 0;
                }
            }

            if (!$product) {
                log_message('error', '[SHOW-PUBLIC] Product not found with ID: ' . $id);
                throw new \CodeIgniter\Exceptions\PageNotFoundException('Product not found');
            }
            
            // Try to load product variations (with fallback to empty array)
            try {
                $variations = $this->productVariationModel->getProductVariationsWithOptions($id);
            } catch (\Exception $e) {
                log_message('error', '[SHOW-PUBLIC] Failed to load variations: ' . $e->getMessage());
                $variations = [];
            }

            // Get related products (simple query, no variation complexity)
            $relatedProducts = [];
            try {
                $db = \Config\Database::connect();
                $relatedProducts = $db->table('products')
                    ->select('products.*, categories.name as category_name')
                    ->join('categories', 'categories.id = products.category_id', 'left')
                    ->where('products.category_id', $product['category_id'])
                    ->where('products.id !=', $id)
                    ->orderBy('RAND()')
                    ->limit(4)
                    ->get()
                    ->getResultArray();
                    
                // Add default variation fields to related products
                foreach ($relatedProducts as &$relatedProduct) {
                    $relatedProduct['variation_count'] = 0;
                    $relatedProduct['variation_total_stock'] = (int)($relatedProduct['stock'] ?? 0);
                }
                unset($relatedProduct);
            } catch (\Exception $e) {
                log_message('error', '[SHOW-PUBLIC] Failed to load related products: ' . $e->getMessage());
            }

            $data = [
                'title' => esc($product['name']) . ' - PRODAXSYS',
                'product' => $product,
                'variations' => $variations,
                'relatedProducts' => $relatedProducts,
                'isLoggedIn' => $isLoggedIn, // Pass login status to view
                'isPublicView' => true // Flag to indicate public viewing mode
            ];

            return view('student/products/show', $data);

        } catch (\CodeIgniter\Exceptions\PageNotFoundException $e) {
            throw $e;
        } catch (\Exception $e) {
            log_message('error', '[SHOW-PUBLIC] Unexpected error: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Product not found');
        }
    }
    
    /**
     * Product listing page - PUBLIC VERSION
     * Allows browsing without login
     */
    public function indexPublic()
    {
        // Check if student is logged in (but don't redirect)
        $isLoggedIn = session()->get('student_logged_in') ?? false;
        
        // If logged in, redirect to the protected version
        if ($isLoggedIn) {
            return redirect()->to('/student/products');
        }
        
        // For non-logged in users, show public product listing
        // Redirect to login to browse products
        return redirect()->to('/login')->with('info', 'Please sign in to browse products');
    }
}