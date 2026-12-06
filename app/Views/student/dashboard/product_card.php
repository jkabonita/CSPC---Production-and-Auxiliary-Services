<?php
$productId = (int) $product['id'];
$productName = (string) $product['name'];
?>
<article class="home-product-card">
    <a class="home-product-image" href="<?= base_url('/student/products/' . $productId) ?>" aria-label="<?= esc('View ' . $productName, 'attr') ?>">
        <img src="<?= esc(getProductImageUrl($product['image'] ?? null), 'attr') ?>" alt="<?= esc($productName, 'attr') ?>" loading="lazy" width="320" height="240" onerror="handleImageError(this)">
        <span class="home-stock <?= $inStock ? 'home-stock-available' : 'home-stock-unavailable' ?>"><span aria-hidden="true"></span><?= $inStock ? 'In stock' : 'Out of stock' ?></span>
    </a>
    <div class="home-product-info">
        <h3><a href="<?= base_url('/student/products/' . $productId) ?>"><?= esc($productName) ?></a></h3>
        <?php if (!empty($product['description'])): ?><p><?= esc($product['description']) ?></p><?php endif; ?>
        <div class="home-product-price"><strong>₱<?= number_format((float) $product['price'], 2) ?></strong></div>
        <div class="home-product-actions">
            <?php if ($inStock): ?>
                <button type="button" class="home-button home-button-navy" onclick="buyNow(<?= $productId ?>, 1, this)" aria-label="<?= esc('Buy ' . $productName . ' now', 'attr') ?>">Buy now</button>
                <button type="button" class="home-cart-button" onclick="addToCart(<?= $productId ?>)" aria-label="<?= esc('Add ' . $productName . ' to cart', 'attr') ?>" title="Add to cart"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3h2l3 12h10l3-9H6m4 3v4m-2-2h4"/><circle cx="9" cy="20" r="1"/><circle cx="18" cy="20" r="1"/></svg></button>
            <?php else: ?>
                <button type="button" class="home-button home-button-outline" onclick="addToPreOrder(<?= $productId ?>)" aria-label="<?= esc('Pre-order ' . $productName, 'attr') ?>">Pre-order</button>
                <a class="home-product-details" href="<?= base_url('/student/products/' . $productId) ?>" aria-label="<?= esc('View details for ' . $productName, 'attr') ?>">Details</a>
            <?php endif; ?>
        </div>
    </div>
</article>
