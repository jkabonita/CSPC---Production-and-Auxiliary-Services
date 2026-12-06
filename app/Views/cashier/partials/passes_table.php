<div class="staff-table-wrap">
    <table class="staff-table">
        <caption class="sr-only">
            Vehicle pass payments
        </caption>
        <thead>
            <tr>
                <th>Application / student</th>
                <th>Vehicle</th>
                <th>Sticker</th>
                <th class="amount">Amount</th>
                <th>Official receipt</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php
foreach ($vehiclePasses ?? [] as $pass): ?>
            <tr>
                <td>
                    <strong><?= esc(
    $pass["application_number"],
) ?></strong>
                    <small><?= esc($pass["student_name"] ?? "Applicant") ?> · <?= esc(
     $pass["cspc_id"] ?? "—",
 ) ?></small>
                </td>
                <td><?= esc($pass["plate_number"] ?? "—") ?><small><?= esc(
    ($pass["vehicle_make"] ?? "") . " " . ($pass["vehicle_model"] ?? ""),
) ?></small></td>
                <td><?= esc(
    $pass["sticker_number"] ?? "Not assigned",
) ?></td>
                <td class="amount">₱<?= number_format(
    (float) ($pass["price"] ?? 0),
    2,
) ?></td>
                <td data-row-receipt><?= esc(
    $pass["or_number"] ?? "Not recorded",
) ?></td>
                <td>
                    <?php if (
    ($pass["status"] ?? "") === "approved" &&
    !empty($pass["sticker_number"])
): ?><button
                        type="button"
                        class="staff-button secondary"
                        data-receipt-entry
                        data-kind="vehicle-pass"
                        data-id="<?= (int) $pass[
    "id"
] ?>"
                        data-reference="<?= esc(
    $pass["application_number"],
    "attr",
) ?>"
                        data-amount="<?= esc($pass["price"] ?? 0, "attr") ?>"
                        data-or="<?= esc(
    $pass["or_number"] ?? "",
    "attr",
) ?>"
                    >
                        <?= empty($pass["or_number"])
    ? "Record OR"
    : "Edit OR" ?></button
                    ><?php else: ?><span class="staff-muted"
                        >Awaiting sticker assignment</span
                    ><?php endif; ?>
                </td>
            </tr>
            <?php endforeach;
if (
    empty($vehiclePasses)
): ?>
            <tr>
                <td colspan="6">
                    <div class="staff-empty">
                        <i class="fas fa-car" aria-hidden="true"> </i>
                        <h3>No vehicle passes to show</h3>
                        <p>Applications appear here when available for payment monitoring.</p>
                    </div>
                </td>
            </tr>
            <?php endif;
?>
        </tbody>
    </table>
</div>
