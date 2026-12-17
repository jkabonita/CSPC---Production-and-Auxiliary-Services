<?php
$productName = (string) ($product['name'] ?? 'Product example');
$productImage = (string) ($product['image'] ?? '');
$examplesUrl = base_url('student/products#product-examples');
?>
<article class="home-product-card home-reference-card">
    <a class="home-product-image" href="<?= esc($examplesUrl, 'attr') ?>" aria-label="<?= esc('View ' . $productName . ' in the reference catalog', 'attr') ?>">
        <img src="<?= esc(base_url('uploads/product-examples/' . $productImage), 'attr') ?>" alt="<?= esc($productName, 'attr') ?> example" loading="lazy" width="320" height="240" onerror="this.onerror=null;this.src='<?= base_url('images/branding/paxs-logo.png') ?>'">
        <span class="home-stock home-stock-reference"><span aria-hidden="true"></span>Reference example</span>
    </a>
    <div class="home-product-info">
        <span class="home-reference-category"><?= esc((string) ($product['category'] ?? 'PAXS')) ?></span>
        <h3><a href="<?= esc($examplesUrl, 'attr') ?>"><?= esc($productName) ?></a></h3>
        <?php if (!empty($product['description'])): ?><p><?= esc((string) $product['description']) ?></p><?php endif; ?>
        <div class="home-product-price"><strong><?= esc((string) ($product['price'] ?? 'Price available from PAXS')) ?></strong></div>
        <div class="home-product-actions"><a class="home-button home-button-navy" href="<?= esc($examplesUrl, 'attr') ?>">View collection</a></div>
    </div>
</article>
