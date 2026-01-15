<div class="row">
    <div class="col-md-4">
        <?php if (!empty($product['image'])): ?>
            <img src="<?= base_url('uploads/products/' . $product['image']) ?>" 
                 alt="<?= esc($product['name'] ?? 'Product') ?>" 
                 class="img-fluid rounded" 
                 style="max-height: 300px; width: 100%; object-fit: cover;"
                 onerror="this.src='https://i.ibb.co/nqW8J7D4/prodaxsys.png'">
        <?php else: ?>
            <img src="https://i.ibb.co/nqW8J7D4/prodaxsys.png" 
                 alt="<?= esc($product['name'] ?? 'Product') ?>" 
                 class="img-fluid rounded" 
                 style="max-height: 300px; width: 100%; object-fit: cover;">
        <?php endif; ?>
    </div>
    <div class="col-md-8">
        <h5><?= esc($product['name'] ?? 'Unnamed Product') ?></h5>
        <p class="text-muted"><?= esc($product['description'] ?? 'No description available') ?></p>
        
        <div class="row">
            <div class="col-sm-6">
                <table class="table table-borderless">
                    <tr>
                        <td><strong>Price:</strong></td>
                        <td><?= $product['formatted_price'] ?? '₱0.00' ?></td>
                    </tr>
                    <tr>
                        <td><strong>Cost Price:</strong></td>
                        <td><?= $product['formatted_cost_price'] ?? '₱0.00' ?></td>
                    </tr>
                    <tr>
                        <td><strong>Stock:</strong></td>
                        <td>
                            <span class="<?= ($product['stock_status']['class'] ?? 'text-muted') ?>">
                                <?= ($product['stock'] ?? 0) ?> units
                                (<?= ($product['stock_status']['status'] ?? 'Unknown') ?>)
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <td><strong>Category:</strong></td>
                        <td><?= esc($product['category_name'] ?? 'Uncategorized') ?></td>
                    </tr>
                    <tr>
                        <td><strong>Status:</strong></td>
                        <td>
                            <span class="badge <?= ($product['is_active'] ?? false) ? 'badge-success' : 'badge-secondary' ?>">
                                <?= ($product['is_active'] ?? false) ? 'Active' : 'Inactive' ?>
                            </span>
                        </td>
                    </tr>
                    <?php if (!empty($product['sku'])): ?>
                    <tr>
                        <td><strong>SKU:</strong></td>
                        <td><?= esc($product['sku']) ?></td>
                    </tr>
                    <?php endif; ?>
                </table>
            </div>
            <div class="col-sm-6">
                <table class="table table-borderless">
                    <tr>
                        <td><strong>Total Sold:</strong></td>
                        <td><?= ($product['total_sold'] ?? 0) ?> units</td>
                    </tr>
                    <tr>
                        <td><strong>Revenue:</strong></td>
                        <td>₱<?= number_format($product['total_revenue'] ?? 0, 2) ?></td>
                    </tr>
                    <tr>
                        <td><strong>Profit per Unit:</strong></td>
                        <td><?= $product['formatted_profit_per_unit'] ?? '₱0.00' ?></td>
                    </tr>
                    <tr>
                        <td><strong>Profit Margin:</strong></td>
                        <td>
                            <span class="<?= ($product['profit_status']['class'] ?? 'text-muted') ?>">
                                <?= number_format($product['profit_margin_percent'] ?? 0, 2) ?>%
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <td><strong>Created:</strong></td>
                        <td><?= !empty($product['created_at']) ? date('M j, Y', strtotime($product['created_at'])) : 'Unknown' ?></td>
                    </tr>
                    <tr>
                        <td><strong>Last Updated:</strong></td>
                        <td><?= !empty($product['updated_at']) ? date('M j, Y', strtotime($product['updated_at'])) : 'Unknown' ?></td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</div>

<?php if (($product['stock'] ?? 0) <= 10): ?>
    <div class="alert alert-warning mt-3">
        <i class="mdi mdi-alert-circle me-2"></i>
        <strong>Low Stock Alert:</strong> This product is running low on inventory. Consider restocking soon.
    </div>
<?php endif; ?>

<?php if (!($product['is_active'] ?? false)): ?>
    <div class="alert alert-info mt-3">
        <i class="mdi mdi-information me-2"></i>
        <strong>Product Inactive:</strong> This product is currently not visible to customers.
    </div>
<?php endif; ?>