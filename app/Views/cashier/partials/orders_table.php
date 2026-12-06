<div class="staff-table-wrap">
    <table class="staff-table">
        <caption class="sr-only">
            <?= esc(
    $tableTitle ?? "Product orders",
) ?>
        </caption>
        <thead>
            <tr>
                <th>Order / student / items</th>
                <th>Date</th>
                <th>Status</th>
                <th class="amount">Amount</th>
                <th>Official receipt</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($orders ?? [] as $order):
    $eligible =
        in_array($order["status"], ["ready", "awaiting_or", "completed"]) &&
        (!empty($order["or_number"]) || !empty($order["qr_scanned"])); ?>
            <tr>
                <td>
                    <strong><?= esc($order["order_number"]) ?></strong>
                    <small><?= esc(
    $order["student_name"] ?? "Student",
) ?> · <?= esc($order["cspc_id"] ?? "—") ?></small
                    ><?php
if (!empty($order["product_summary"])): ?><small><?= esc(
    $order["product_summary"],
) ?></small><?php endif;
if (
    empty($order["product_summary"]) &&
    !empty($order["products"]) &&
    is_string($order["products"])
): ?><small><?= esc($order["products"]) ?></small><?php endif;
?>
                </td>
                <td><?= esc(
    date("M j, Y", strtotime($order["created_at"])),
) ?></td>
                <td>
                    <span data-row-status class="staff-pill <?= esc(
    $order["status"],
    "attr",
) ?>"
                        ><?= esc(
    str_replace("_", " ", $order["status"]),
) ?></span
                    >
                </td>
                <td class="amount">₱<?= number_format(
    (float) $order["total_amount"],
    2,
) ?></td>
                <td data-row-receipt><?= esc(
    $order["or_number"] ?? "Not recorded",
) ?></td>
                <td>
                    <div class="staff-button-row">
                        <?php if (
    !empty($allowEntry) &&
    $eligible
): ?><button
                            type="button"
                            class="staff-button secondary"
                            data-receipt-entry
                            data-kind="order"
                            data-id="<?= (int) $order[
    "id"
] ?>"
                            data-reference="<?= esc(
    $order["order_number"],
    "attr",
) ?>"
                            data-amount="<?= esc($order["total_amount"], "attr") ?>"
                            data-or="<?= esc(
    $order["or_number"] ?? "",
    "attr",
) ?>"
                        >
                            <?= empty($order["or_number"])
    ? "Record OR"
    : "Edit OR" ?></button
                        ><?php elseif (
    !empty($allowEntry)
): ?><span class="staff-muted"
                            >Awaiting admin processing</span
                        ><?php endif; ?><a class="staff-link" href="<?= base_url(
    "cashier/receipt/" . (int) $order["id"],
) ?>"
                            >View receipt</a
                        >
                    </div>
                </td>
            </tr>
            <?php
endforeach; ?> <?php if (
    empty($orders)
): ?>
            <tr>
                <td colspan="6">
                    <div class="staff-empty">
                        <i class="fas fa-receipt" aria-hidden="true"> </i>
                        <h3>No orders to show</h3>
                        <p>Try another search or clear the filters to see available records.</p>
                    </div>
                </td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
