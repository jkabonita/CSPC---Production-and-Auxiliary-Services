<?= $this->extend("layouts/cashier/main_layout") ?> <?= $this->section("page_title")
?>Purchase history<?=
$this->endSection() ?>
<?= $this->section("content")
?>
<div class="staff-page-heading">
    <div>
        <p class="staff-eyebrow">CASHIER RECORDS</p>
        <h1>Purchase history</h1>
        <p>Find previous purchases by student, reference or date.</p>
    </div>
    <a class="staff-button secondary" href="<?= base_url(
    "cashier/pending-payments",
) ?>">Record a receipt</a>
</div>
<form class="staff-card staff-filters" method="get">
    <div class="staff-field search">
        <label for="search">Search records</label>
        <input
            id="search"
            name="search"
            value="<?= esc(
    $currentSearch ?? "",
    "attr",
) ?>"
            placeholder="Order reference, student name or ID"
        />
    </div>
    <div class="staff-field">
        <label for="date">Purchase date</label>
        <input id="date" type="date" name="date" value="<?= esc(
    $currentDate ?? "",
    "attr",
) ?>" />
    </div>
    <button class="staff-button" type="submit">Search</button>
    <a class="staff-button secondary" href="<?= base_url(
    "cashier/purchase-history",
) ?>">Reset</a>
</form>
<section class="staff-card">
    <div class="staff-card-header">
        <h2>Product orders</h2>
        <span class="staff-muted"><?= count(
    $orders ?? [],
) ?> records</span>
    </div>
    <?= view("cashier/partials/orders_table", [
     "orders" => $orders ?? [],
     "allowEntry" => false,
 ]) ?>
</section>
<?= $this->endSection() ?>
