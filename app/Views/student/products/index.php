<?= $this->extend('layouts/student/main_layout') ?>
<?php
// Load required helpers
helper('dynamic_url');
helper('ProductImage');
$productExamples = \Config\PaxsProductExamples::all();
?>

<?= $this->section('title') ?>Campus shop · PAXS<?= $this->endSection() ?>
<?= $this->section('styles') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/student-pages.css') . '?v=' . filemtime(FCPATH . 'assets/css/student-pages.css') ?>">
<?= $this->endSection() ?>
<?= $this->section('content') ?>

<!-- Product Actions - Clean Implementation -->
<script>
(function() {
    'use strict';
    console.log('📦 [PRODUCTS] Initializing product actions...');
    
    /**
     * Buy Now - Always opens variation modal to select quantity and options
     * Then proceeds to checkout immediately
     */
    window.buyNow = async function(productId) {
        console.log('🔥 [BUY-NOW] Product:', productId);
        
        // Check authentication
        if (!window.APP_CONFIG?.isStudent) {
            if (window.Utils?.showToast) {
                window.Utils.showToast('Please log in to purchase items', 'warning');
            }
            setTimeout(() => window.location.href = (window.APP_CONFIG?.baseUrl || '') + '/login', 1500);
            return;
        }
        
        // Open variation modal with 'buy_now' action
        if (window.openVariationModal) {
            window.openVariationModal(productId, 'buy_now');
        } else {
            console.error('❌ [BUY-NOW] Variation modal not available');
            if (window.Utils?.showToast) {
                window.Utils.showToast('Failed to open product selection', 'error');
            }
        }
    };
    
    /**
     * Add to Cart - Always opens variation modal to select quantity and options
     * Then adds to cart
     */
    window.addToCart = async function(productId, quantity = 1) {
        console.log('🛍️ [ADD-CART] Product:', productId);
        
        if (!window.APP_CONFIG?.isStudent) {
            if (window.Utils?.showToast) {
                window.Utils.showToast('Please log in to add items', 'warning');
            }
            setTimeout(() => window.location.href = (window.APP_CONFIG?.baseUrl || '') + '/login', 1500);
            return;
        }
        
        // Open variation modal with 'cart' action
        if (window.openVariationModal) {
            window.openVariationModal(productId, 'cart');
        } else {
            console.error('❌ [ADD-CART] Variation modal not available');
            if (window.Utils?.showToast) {
                window.Utils.showToast('Failed to open product selection', 'error');
            }
        }
    };
    
    /**
     * Add to Pre-Order - Check if already pre-ordered first
     */
    window.addToPreOrder = async function(productId) {
        console.log('📦 [PREORDER] Product:', productId);
        
        if (!window.APP_CONFIG?.isStudent) {
            if (window.Utils?.showToast) {
                window.Utils.showToast('Please log in to pre-order items', 'warning');
            }
            setTimeout(() => window.location.href = (window.APP_CONFIG?.baseUrl || '') + '/login', 1500);
            return;
        }
        
        try {
            // First, check if already in pre-orders
            const checkResponse = await fetch(`${window.APP_CONFIG.baseUrl}/student/pre-orders/check`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    product_ids: [productId]
                })
            });
            
            const checkData = await checkResponse.json();
            
            if (checkData.success && checkData.results && checkData.results[productId]) {
                // Already in pre-orders
                if (window.Utils?.showToast) {
                    window.Utils.showToast('This item is already in your pre-orders!', 'info');
                }
                return;
            }
            
            // Not in pre-orders, add it directly (no quantity needed for pre-orders)
            const addResponse = await fetch(`${window.APP_CONFIG.baseUrl}/student/pre-orders/add`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    product_id: productId,
                    quantity: 1  // Default quantity for pre-orders
                })
            });
            
            const addData = await addResponse.json();
            
            if (addData.success) {
                if (window.Utils?.showToast) {
                    window.Utils.showToast(addData.message || 'Added to pre-orders!', 'success');
                }
                
                // Update pre-order badge count if available
                if (addData.pre_orders_count !== undefined) {
                    const badge = document.querySelector('[data-preorder-count]');
                    if (badge) {
                        badge.textContent = addData.pre_orders_count;
                        badge.classList.toggle('hidden', addData.pre_orders_count === 0);
                    }
                }
            } else {
                console.error('❌ [PREORDER] Failed:', addData.message);
                if (window.Utils?.showToast) {
                    window.Utils.showToast(addData.message || 'Failed to add to pre-orders', 'error');
                }
            }
        } catch (error) {
            console.error('🚨 [PREORDER] Error:', error);
            if (window.Utils?.showToast) {
                window.Utils.showToast('An error occurred. Please try again.', 'error');
            }
        }
    };
    
    console.log('✅ [PRODUCTS] Actions ready:', {
        buyNow: typeof window.buyNow,
        addToCart: typeof window.addToCart,
        addToPreOrder: typeof window.addToPreOrder
    });
})();
</script>

<?php
$currentAvailability = $currentAvailability ?? ($_GET['availability'] ?? '');
$catalogUrl = static function (array $overrides = []) use ($currentSearch, $currentCategory, $currentSort, $currentAvailability): string {
    $filters = array_replace(['search' => $currentSearch ?? '', 'category' => $currentCategory ?? '', 'sort' => $currentSort ?? 'name', 'availability' => $currentAvailability], $overrides);
    if (($filters['sort'] ?? '') === 'name') unset($filters['sort']);
    $query = http_build_query(array_filter($filters, static fn ($value) => $value !== '' && $value !== null));
    return base_url('student/products') . ($query ? '?' . $query : '');
};
?>
<div class="portal-page student-catalog">
    <h1 class="sr-only">Products</h1>
    <form id="catalog-filter-form" class="page-panel catalog-filters" action="<?= base_url('student/products') ?>" method="get" role="search">
        <div class="catalog-filter-fields">
            <label class="page-field" for="product-search">Find something you need<input type="search" id="product-search" name="search" data-products-search="true" placeholder="Search shirts, supplies, and more…" value="<?= esc($currentSearch ?? '', 'attr') ?>" autocomplete="off"></label>
            <label class="page-field" for="category-filter">Category<select id="category-filter" name="category"><option value="">All categories</option><?php foreach ($categories ?? [] as $category): ?><option value="<?= (int) $category['id'] ?>" <?= ($currentCategory ?? '') == $category['id'] ? 'selected' : '' ?>><?= esc($category['name']) ?></option><?php endforeach; ?></select></label>
            <label class="page-field" for="sort-filter">Sort by<select id="sort-filter" name="sort"><?php foreach (['name' => 'Name: A–Z', 'price_low' => 'Price: low to high', 'price_high' => 'Price: high to low', 'newest' => 'Newest first', 'stock' => 'Stock level'] as $value => $label): ?><option value="<?= $value ?>" <?= ($currentSort ?? 'name') === $value ? 'selected' : '' ?>><?= $label ?></option><?php endforeach; ?></select></label>
        </div>
        <input type="hidden" name="availability" id="availability-filter" value="<?= esc($currentAvailability, 'attr') ?>">
        <div class="catalog-filter-bottom"><nav class="catalog-availability" aria-label="Product availability"><?php foreach (['' => 'All products', 'active' => 'In stock', 'inactive' => 'Out of stock'] as $value => $label): ?><a href="<?= esc($catalogUrl(['availability' => $value]), 'attr') ?>" data-availability="<?= $value ?>" aria-current="<?= $currentAvailability === $value ? 'true' : 'false' ?>"><?= $label ?></a><?php endforeach; ?></nav><button type="button" class="page-reset" onclick="clearAllFilters()">Reset filters</button></div>
    </form>
    <section id="product-examples" class="product-examples page-panel" aria-labelledby="product-examples-title">
        <div class="product-examples-heading">
            <div>
                <p class="product-examples-kicker">ORSEM 2025 reference catalog</p>
                <h2 id="product-examples-title">Real product examples and prices</h2>
                <p>Explore PAXS goods and services with photos and prices from ORSEM 2025. For showcase only; confirm current prices and availability with the PAXS office.</p>
            </div>
            <span class="product-examples-count"><?= count($productExamples) ?> examples</span>
        </div>
        <div class="product-examples-grid">
            <?php foreach ($productExamples as $example): ?>
                <article class="product-example-card">
                    <div class="product-example-image"><img src="<?= esc(base_url('uploads/product-examples/' . $example['image']), 'attr') ?>" alt="<?= esc($example['name'], 'attr') ?> example" loading="lazy"></div>
                    <div class="product-example-body">
                        <span class="product-example-category"><?= esc($example['category']) ?></span>
                        <h3><?= esc($example['name']) ?></h3>
                        <p><?= esc($example['description']) ?></p>
                        <strong><?= esc($example['price']) ?></strong>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
    <div id="catalog-feedback" class="catalog-feedback" role="status" aria-live="polite"></div>
    <section id="catalog-results" aria-label="Products" aria-busy="false">
        <div class="catalog-results-heading"><h2><?= !empty($currentSearch) ? 'Results for “' . esc($currentSearch) . '”' : 'Explore the collection' ?></h2><p><?= number_format($totalProducts ?? count($products ?? [])) ?> products</p></div>
        <?php if (!empty($error)): ?>
            <div class="page-empty"><div class="page-empty-icon"><i class="fas fa-exclamation-circle" aria-hidden="true"></i></div><h2>Products couldn’t load</h2><p>Please try again in a moment.</p><button type="button" class="page-button" onclick="filterProducts()">Try again</button></div>
        <?php elseif (!empty($products)): ?>
            <div class="catalog-grid">
            <?php foreach ($products as $product): ?>
                <?php
                $hasVariations = ($product['variation_count'] ?? 0) > 0;
                $minPrice = $hasVariations ? ($product['min_price'] ?? $product['price']) : $product['price'];
                $maxPrice = $hasVariations ? ($product['max_price'] ?? $product['price']) : $product['price'];
                $available = $product['stock'] > 0;
                ?>
                <article class="catalog-card">
                    <a class="catalog-image" href="<?= base_url('student/products/' . (int) $product['id']) ?>" aria-label="View <?= esc($product['name'], 'attr') ?>"><img src="<?= esc(getProductImageUrl($product['image'] ?? null, true), 'attr') ?>" alt="<?= esc($product['name'], 'attr') ?>" loading="lazy" onerror="this.onerror=null;this.src='<?= base_url('images/branding/paxs-logo.png') ?>'"><span class="page-status <?= $available ? 'in-stock' : 'out-of-stock' ?>"><?= $available ? ($product['stock'] <= 5 ? 'Low stock' : 'In stock') : 'Out of stock' ?></span></a>
                    <div class="catalog-info">
                        <h3><a href="<?= base_url('student/products/' . (int) $product['id']) ?>"><?= esc($product['name']) ?></a></h3>
                        <p class="catalog-description"><?= esc($product['description'] ?? 'Explore this campus essential.') ?></p>
                        <div class="catalog-price"><strong>₱<?= number_format($minPrice, 2) ?><?= abs($maxPrice - $minPrice) >= .01 ? ' – ₱' . number_format($maxPrice, 2) : '' ?></strong><?php if (($product['option_count'] ?? 0) > 0): ?><small><?= (int) $product['option_count'] ?> options available</small><?php endif; ?></div>
                        <div class="catalog-actions"><?php if ($available): ?><button type="button" class="page-button" onclick="addToCart(<?= (int) $product['id'] ?>)"><i class="fas fa-plus" aria-hidden="true"></i> Add to cart</button><button type="button" class="page-button secondary" onclick="buyNow(<?= (int) $product['id'] ?>)">Buy now</button><?php else: ?><button type="button" class="page-button gold" onclick="addToPreOrder(<?= (int) $product['id'] ?>)">Pre-order</button><a class="page-button secondary" href="<?= base_url('student/products/' . (int) $product['id']) ?>">View details</a><?php endif; ?></div>
                    </div>
                </article>
            <?php endforeach; ?>
            </div>
            <?php if (($totalPages ?? 1) > 1): ?>
            <div class="catalog-pagination"><span>Page <?= (int) $currentPage ?> of <?= (int) $totalPages ?></span><nav aria-label="Product pages"><?php if ($currentPage > 1): ?><a href="<?= esc($catalogUrl(['page' => $currentPage - 1]), 'attr') ?>" data-catalog-page>Previous</a><?php endif; ?><?php for ($page = max(1, $currentPage - 2); $page <= min($totalPages, $currentPage + 2); $page++): ?><a href="<?= esc($catalogUrl(['page' => $page]), 'attr') ?>" data-catalog-page <?= $page == $currentPage ? 'aria-current="page"' : '' ?>><?= $page ?></a><?php endfor; ?><?php if ($currentPage < $totalPages): ?><a href="<?= esc($catalogUrl(['page' => $currentPage + 1]), 'attr') ?>" data-catalog-page>Next</a><?php endif; ?></nav></div>
            <?php endif; ?>
        <?php else: ?>
            <div class="page-empty"><div class="page-empty-icon"><i class="fas fa-search" aria-hidden="true"></i></div><h2><?= !empty($hasFilters) || !empty($currentSearch) || !empty($currentCategory) || $currentAvailability ? 'No matching products' : 'The shelves are being restocked' ?></h2><p>Try another search or check back soon for more campus essentials.</p><button type="button" class="page-button" onclick="clearAllFilters()">Browse all products</button></div>
        <?php endif; ?>
    </section>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script src="<?= base_url('js/student-catalog.js') . '?v=' . filemtime(FCPATH . 'js/student-catalog.js') ?>" defer></script>
<?= $this->endSection() ?>
