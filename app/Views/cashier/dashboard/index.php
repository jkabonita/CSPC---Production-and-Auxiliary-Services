<?= $this->extend("layouts/cashier/main_layout") ?> <?= $this->section("page_title") ?>Overview<?= $this->endSection() ?>
<?= $this->section("content") ?>
<div class="staff-page-heading">
    <div>
        <p class="staff-eyebrow">CASHIER SERVICES</p>
        <h1>Payment overview</h1>
        <p>Monitor campus purchases and vehicle pass payments in one workspace.</p>
    </div>
    <a class="staff-button" href="<?= base_url(
    "cashier/pending-payments",
) ?>">
        <i class="fas fa-receipt" aria-hidden="true"> </i> Awaiting receipt</a
    >
</div>
<div class="staff-metrics">
    <?php foreach (
    [
        ["Today’s orders", "today_transactions", false, "Orders placed today"],
        [
            "Completed revenue",
            "completed_revenue",
            true,
            "Completed product payments",
        ],
        [
            "Awaiting payment",
            "pending_transactions",
            false,
            "Product orders in the payment queue",
        ],
        [
            "All transactions",
            "total_transactions",
            false,
            "Product orders across all dates",
        ],
    ]
    as [$label, $key, $money, $note]
): ?>
    <div class="staff-metric">
        <div class="staff-metric-label"><?= esc(
    $label,
) ?></div>
        <div
            class="staff-metric-value"
            data-cashier-stat="<?= esc($key, 'attr') ?>"
            data-money="<?= $money ? '1' : '0' ?>"
        >
            <?= $money
    ? "₱" . number_format((float) ($stats[$key] ?? 0), 2)
    : number_format(
        $stats[$key] ?? 0,
    ) ?>
        </div>
        <div class="staff-metric-note"><?= esc(
    $note,
) ?></div>
    </div>
    <?php endforeach; ?>
</div>
<form class="staff-card staff-filters" method="get">
    <div class="staff-field search">
        <label for="search">Search transactions</label>
        <input
            id="search"
            name="search"
            value="<?= esc(
    $currentSearch ?? "",
    "attr",
) ?>"
            placeholder="Reference, student name or ID"
        />
    </div>
    <div class="staff-field">
        <label for="type">Transaction type</label>
        <select id="type" name="type">
            <?php foreach (
    [
        "all" => "All transactions",
        "orders" => "Product orders",
        "vehicle_passes" => "Vehicle passes",
    ]
    as $v => $label
): ?>
            <option value="<?= $v ?>" <?= ($currentType ?? "all") === $v
    ? "selected"
    : "" ?>>
                <?= $label ?>
            </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="staff-field">
        <label for="status">Status</label>
        <select id="status" name="status">
            <?php foreach (
    [
        "all" => "All statuses",
        "awaiting_or" => "Awaiting OR",
        "completed" => "Completed orders",
        "pending" => "Pending",
        "approved" => "Approved passes",
        "paid" => "Paid passes",
    ]
    as $v => $label
): ?>
            <option value="<?= $v ?>" <?= ($currentStatus ?? "all") === $v
    ? "selected"
    : "" ?>>
                <?= $label ?>
            </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="staff-field">
        <label for="date">Date placed</label>
        <input id="date" type="date" name="date" value="<?= esc(
    $currentDate ?? "",
    "attr",
) ?>" />
    </div>
    <div class="staff-button-row">
        <button class="staff-button" type="submit">Apply filters</button>
        <a class="staff-button secondary" href="<?= base_url(
    "cashier/dashboard",
) ?>">Reset</a>
    </div>
</form>
<div class="staff-stack">
    <?php
if (
    ($currentType ?? "all") !==
    "vehicle_passes"
): ?>
    <section class="staff-card">
        <div class="staff-card-header">
            <div>
                <h2>Product orders</h2>
                <p>
                    Recent 50 matching records. Receipt entry becomes available after admin
                    processing.
                </p>
            </div>
            <a class="staff-link" href="<?= base_url(
    "cashier/export/products",
) .
    "?" .
    http_build_query([
        "status" => $currentStatus ?? "all",
        "date" => $currentDate ?? "",
        "search" => $currentSearch ?? "",
    ]) ?>">Export report</a>
        </div>
        <?= view("cashier/partials/orders_table", [
    "orders" => $transactions ?? [],
    "allowEntry" => true,
]) ?>
    </section>
    <?php endif;
if (
    ($currentType ?? "all") !==
    "orders"
): ?>
    <section class="staff-card">
        <div class="staff-card-header">
            <div>
                <h2>Vehicle pass payments</h2>
                <p>Recent 50 matching records. Admin must assign a sticker before receipt entry.</p>
            </div>
            <a class="staff-link" href="<?= base_url(
    "cashier/export/vehicle-passes",
) .
    "?" .
    http_build_query([
        "status" =>
            ($currentStatus ?? "all") === "awaiting_or"
                ? "pending"
                : $currentStatus ?? "all",
        "date" => $currentDate ?? "",
        "search" => $currentSearch ?? "",
    ]) ?>">Export report</a>
        </div>
        <?= view("cashier/partials/passes_table", [
    "vehiclePasses" => $vehiclePasses ?? [],
]) ?>
    </section>
    <?php endif;
?>
</div>
<?= view("cashier/partials/receipt_dialog") ?> <?=
$this->endSection() ?> <?= $this->section("page_scripts")
?>
<script src="<?= base_url("js/staff-cashier.js") ?>?v=<?= filemtime(
    FCPATH . "js/staff-cashier.js",
) ?>"></script>
<?= $this->endSection() ?>
