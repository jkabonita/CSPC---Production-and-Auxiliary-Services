<?php
// Extract stats data
$total_orders = $stats['total_orders'] ?? 0;
$total_revenue = $stats['total_revenue'] ?? 0;
$total_students = $stats['total_students'] ?? 0;
$low_stock_items = $stats['low_stock_items'] ?? 0;
$pending_orders = $stats['pending_orders'] ?? 0;
$completed_orders = $stats['completed_orders'] ?? 0;
$average_order_value = $stats['average_order_value'] ?? 0;
$monthly_growth = $stats['monthly_growth'] ?? 0;
?>

<div class="stats-grid">
    <!-- Total Revenue Card -->
    <div class="stat-card primary">
        <div class="stat-content">
            <div class="stat-icon">
                <i class="fi fi-rr-dollar"></i>
            </div>
            <div class="stat-details">
                <h3 class="stat-value">₱<?= number_format($total_revenue, 2) ?></h3>
                <p class="stat-label">Total Revenue</p>
                <div class="stat-change <?= $monthly_growth >= 0 ? 'positive' : 'negative' ?>">
                    <i class="fi fi-rr-arrow-<?= $monthly_growth >= 0 ? 'up' : 'down' ?>"></i>
                    <span><?= abs($monthly_growth) ?>% vs last month</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Total Orders Card -->
    <div class="stat-card info">
        <div class="stat-content">
            <div class="stat-icon">
                <i class="fi fi-rr-shopping-cart"></i>
            </div>
            <div class="stat-details">
                <h3 class="stat-value"><?= number_format($total_orders) ?></h3>
                <p class="stat-label">Total Orders</p>
                <div class="stat-meta">
                    <span class="pending"><?= $pending_orders ?> pending</span>
                    <span class="completed"><?= $completed_orders ?> completed</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Total Students Card -->
    <div class="stat-card success">
        <div class="stat-content">
            <div class="stat-icon">
                <i class="fi fi-rr-users"></i>
            </div>
            <div class="stat-details">
                <h3 class="stat-value"><?= number_format($total_students) ?></h3>
                <p class="stat-label">Registered Students</p>
                <div class="stat-meta">
                    <span>Active user base</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Average Order Value Card -->
    <div class="stat-card warning">
        <div class="stat-content">
            <div class="stat-icon">
                <i class="fi fi-rr-receipt"></i>
            </div>
            <div class="stat-details">
                <h3 class="stat-value">₱<?= number_format($average_order_value, 2) ?></h3>
                <p class="stat-label">Average Order Value</p>
                <div class="stat-meta">
                    <span>Per transaction</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Low Stock Alert Card -->
    <?php if ($low_stock_items > 0): ?>
    <div class="stat-card danger">
        <div class="stat-content">
            <div class="stat-icon">
                <i class="fi fi-rr-exclamation-triangle"></i>
            </div>
            <div class="stat-details">
                <h3 class="stat-value"><?= $low_stock_items ?></h3>
                <p class="stat-label">Low Stock Items</p>
                <div class="stat-meta">
                    <a href="<?= base_url() ?>/admin/products?filter=low_stock" class="alert-link">
                        View items
                    </a>
                </div>
            </div>
        </div>
    </div>
    <?php else: ?>
    <div class="stat-card success">
        <div class="stat-content">
            <div class="stat-icon">
                <i class="fi fi-rr-check-circle"></i>
            </div>
            <div class="stat-details">
                <h3 class="stat-value">All Good</h3>
                <p class="stat-label">Inventory Status</p>
                <div class="stat-meta">
                    <span>Stock levels healthy</span>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<style>
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.stat-card {
    background: white;
    border-radius: 0.75rem;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
    border: 1px solid var(--color-border);
    overflow: hidden;
    position: relative;
    transition: all 0.3s ease;
}

.stat-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
}

.stat-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
}

.stat-card.primary::before {
    background: var(--color-primary-500);
}

.stat-card.info::before {
    background: var(--color-info-500);
}

.stat-card.success::before {
    background: var(--color-success-500);
}

.stat-card.warning::before {
    background: var(--color-warning-500);
}

.stat-card.danger::before {
    background: var(--color-danger-500);
}

.stat-content {
    padding: 1.5rem;
    display: flex;
    align-items: center;
    gap: 1rem;
}

.stat-icon {
    width: 60px;
    height: 60px;
    border-radius: 0.75rem;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    flex-shrink: 0;
}

.stat-card.primary .stat-icon {
    background: var(--color-primary-100);
    color: var(--color-primary-600);
}

.stat-card.info .stat-icon {
    background: var(--color-info-100);
    color: var(--color-info-600);
}

.stat-card.success .stat-icon {
    background: var(--color-success-100);
    color: var(--color-success-600);
}

.stat-card.warning .stat-icon {
    background: var(--color-warning-100);
    color: var(--color-warning-600);
}

.stat-card.danger .stat-icon {
    background: var(--color-danger-100);
    color: var(--color-danger-600);
}

.stat-details {
    flex: 1;
}

.stat-value {
    margin: 0 0 0.25rem 0;
    font-size: 1.875rem;
    font-weight: 700;
    color: var(--color-text);
    line-height: 1.2;
}

.stat-label {
    margin: 0 0 0.5rem 0;
    font-size: 0.875rem;
    color: var(--color-text-muted);
    font-weight: 500;
}

.stat-change {
    display: flex;
    align-items: center;
    gap: 0.25rem;
    font-size: 0.75rem;
    font-weight: 600;
}

.stat-change.positive {
    color: var(--color-success-600);
}

.stat-change.negative {
    color: var(--color-danger-600);
}

.stat-meta {
    display: flex;
    gap: 0.75rem;
    font-size: 0.75rem;
    color: var(--color-text-muted);
}

.stat-meta .pending {
    color: var(--color-warning-600);
}

.stat-meta .completed {
    color: var(--color-success-600);
}

.alert-link {
    color: var(--color-danger-600);
    text-decoration: none;
    font-weight: 600;
    transition: color 0.2s ease;
}

.alert-link:hover {
    color: var(--color-danger-700);
    text-decoration: underline;
}

/* Responsive Design */
@media (max-width: 768px) {
    .stats-grid {
        grid-template-columns: 1fr;
        gap: 1rem;
    }
    
    .stat-content {
        padding: 1rem;
    }
    
    .stat-icon {
        width: 48px;
        height: 48px;
        font-size: 1.25rem;
    }
    
    .stat-value {
        font-size: 1.5rem;
    }
}

@media (max-width: 1024px) and (min-width: 769px) {
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}
</style>