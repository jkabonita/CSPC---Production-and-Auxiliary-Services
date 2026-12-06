<?= $this->extend("layouts/cashier/main_layout") ?> <?= $this->section("page_title")
?>Awaiting receipt<?=
$this->endSection() ?>
<?= $this->section("content")
?>
<div class="staff-page-heading">
    <div>
        <p class="staff-eyebrow">PAYMENT QUEUE</p>
        <h1>Awaiting official receipt</h1>
        <p>
            Record the OR issued for scanned product orders and approved passes with assigned
            stickers.
        </p>
    </div>
    <a class="staff-button secondary" href="<?= base_url(
    "cashier/pending-payments",
) ?>">Refresh queue</a>
</div>
<form class="staff-card staff-filters" method="get">
    <div class="staff-field search">
        <label for="search">Find a payment</label>
        <input
            id="search"
            name="search"
            placeholder="Reference, student or plate number"
            value="<?= esc(
    $currentSearch ?? "",
    "attr",
) ?>"
        />
    </div>
    <div class="staff-field">
        <label for="type">Type</label>
        <select id="type" name="type">
            <?php foreach (
    [
        "all" => "All payments",
        "orders" => "Product orders",
        "vehicle_passes" => "Vehicle passes",
    ]
    as $key => $label
): ?>
            <option value="<?= $key ?>" <?= ($currentType ?? "all") === $key
    ? "selected"
    : "" ?>>
                <?= $label ?>
            </option>
            <?php endforeach; ?>
        </select>
    </div>
    <button class="staff-button" type="submit">Search</button>
    <a class="staff-button secondary" href="<?= base_url(
    "cashier/pending-payments",
) ?>">Reset</a>
</form>
<div class="staff-stack">
    <?php
if (
    ($currentType ?? "all") !==
    "vehicle_passes"
): ?>
    <section class="staff-card" data-receipt-queue>
        <div class="staff-card-header">
            <h2>
                Product orders
                <span class="staff-pill pending" data-queue-count><?= count(
    $pending_orders ?? [],
) ?></span>
            </h2>
        </div>
        <?= view("cashier/partials/orders_table", [
    "orders" => $pending_orders ?? [],
    "allowEntry" => true,
]) ?>
    </section>
    <?php endif;
if (
    ($currentType ?? "all") !==
    "orders"
): ?>
    <section class="staff-card" data-receipt-queue>
        <div class="staff-card-header">
            <h2>
                Vehicle passes
                <span class="staff-pill pending" data-queue-count><?= count(
    $pending_vehicle_passes ?? [],
) ?></span>
            </h2>
        </div>
        <?= view("cashier/partials/passes_table", [
    "vehiclePasses" => $pending_vehicle_passes ?? [],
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
