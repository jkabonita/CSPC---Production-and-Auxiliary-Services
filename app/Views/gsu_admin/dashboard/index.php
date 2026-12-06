<?= $this->extend("layouts/gsu_admin/main_layout") ?> <?= $this->section("page_title")
?>Overview<?=
$this->endSection() ?>
<?= $this->section("content")
?>
<div class="staff-page-heading">
    <div>
        <p class="staff-eyebrow">GENERAL SERVICES UNIT</p>
        <h1>Vehicle pass overview</h1>
        <p>Review the application queue and keep track of campus vehicle passes.</p>
    </div>
    <div class="staff-button-row">
        <span id="gsu-refresh-status" class="staff-refresh-status" role="status"
            >Updated on page load</span
        >
        <button id="gsu-refresh" class="staff-button secondary" type="button">Refresh</button>
        <a class="staff-button" href="<?= base_url(
    "gsu/vehicle-pass",
) ?>">View applications</a>
    </div>
</div>
<div class="staff-metrics">
    <?php foreach (
    [
        [
            "Awaiting review",
            "pending",
            "fa-inbox",
            "Applications waiting for initial review",
        ],
        [
            "Under review",
            "under_review",
            "fa-magnifying-glass",
            "Applications being assessed",
        ],
        [
            "Approved passes",
            "approved",
            "fa-circle-check",
            "Approved across all dates",
        ],
        ["Total applications", "total", "fa-car", "All submitted applications"],
    ]
    as [$label, $key, $icon, $note]
): ?>
    <div class="staff-metric <?= $key === "pending"
    ? "priority"
    : "" ?>">
        <div class="staff-metric-top">
            <span class="staff-metric-label"><?= $label ?></span>
            <span class="staff-metric-icon">
                <i class="fas <?= $icon ?>" aria-hidden="true"> </i>
            </span>
        </div>
        <div class="staff-metric-value" data-gsu-stat="<?= $key ?>">
            <?= number_format(
    $vehiclePassStats[$key] ?? 0,
) ?>
        </div>
        <div class="staff-metric-note"><?= $note ?></div>
    </div>
    <?php endforeach; ?>
</div>
<div class="staff-grid">
    <div class="staff-stack">
        <section class="staff-card">
            <div class="staff-card-header">
                <div>
                    <h2>Review queue</h2>
                    <p>Oldest pending applications first</p>
                </div>
                <a class="staff-link" href="<?= base_url(
    "gsu/vehicle-pass",
) ?>">View all →</a>
            </div>
            <div class="staff-table-wrap">
                <table class="staff-table">
                    <caption class="sr-only">
                        Applications awaiting review
                    </caption>
                    <thead>
                        <tr>
                            <th>Applicant / reference</th>
                            <th>Submitted</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody id="gsu-review-queue">
                        <?php
foreach ($pendingApprovals ?? [] as $app): ?>
                        <tr>
                            <td>
                                <strong><?= esc(
    $app["student_name"] ?? "Applicant",
) ?></strong>
                                <small><?= esc(
    $app["application_number"],
) ?></small>
                            </td>
                            <td><?= date(
    "M j, Y",
    strtotime($app["created_at"]),
) ?></td>
                            <td>
                                <span class="staff-pill <?= esc(
    $app["status"],
    "attr",
) ?>"
                                    ><?= esc(
    str_replace("_", " ", $app["status"]),
) ?></span
                                >
                            </td>
                            <td>
                                <a class="staff-link" href="<?= base_url(
    "gsu/vehicle-pass/view/" . (int) $app["id"],
) ?>">Review →</a>
                            </td>
                        </tr>
                        <?php endforeach;
if (
    empty($pendingApprovals)
): ?>
                        <tr>
                            <td colspan="4">
                                <div class="staff-empty">
                                    <i class="fas fa-inbox" aria-hidden="true"> </i>
                                    <h3>No applications waiting</h3>
                                    <p>New submissions will appear here for review.</p>
                                </div>
                            </td>
                        </tr>
                        <?php endif;
?>
                    </tbody>
                </table>
            </div>
        </section>
        <section class="staff-card">
            <div class="staff-card-header">
                <div>
                    <h2>Application trend</h2>
                    <p>Monthly submissions over the past year</p>
                </div>
                <a class="staff-link" href="<?= base_url(
    "gsu/vehicle-pass/statistics",
) ?>">Statistics →</a>
            </div>
            <div class="staff-card-body">
                <div class="staff-chart">
                    <canvas
                        id="gsu-monthly-chart"
                        role="img"
                        aria-label="Monthly vehicle pass application counts"
                    >
                    </canvas>
                </div>
                <p id="gsu-chart-summary" class="staff-muted"></p>
            </div>
        </section>
    </div>
    <section class="staff-card" style="align-self: start">
        <div class="staff-card-header">
            <div>
                <h2>Recent applications</h2>
                <p>Latest submitted records</p>
            </div>
        </div>
        <div id="gsu-recent" class="staff-timeline">
            <?php
foreach (
    array_slice($recentApplications ?? [], 0, 6)
    as $app
): ?><a href="<?= base_url(
    "gsu/vehicle-pass/view/" . (int) $app["id"],
) ?>">
                <span class="staff-metric-icon">
                    <i class="fas fa-car" aria-hidden="true"> </i>
                </span>
                <span class="details">
                    <strong><?= esc(
    $app["student_name"] ?? "Applicant",
) ?></strong>
                    <small><?= esc($app["application_number"]) ?> · <?= date(
     "M j",
     strtotime($app["created_at"]),
 ) ?></small>
                </span>
                <span class="staff-pill <?= esc(
    $app["status"],
    "attr",
) ?>"><?= esc(
    str_replace("_", " ", $app["status"]),
) ?></span> </a
            ><?php endforeach;
if (
    empty($recentApplications)
): ?>
            <div class="staff-empty">
                <h3>No recent activity</h3>
                <p>Submitted applications will appear here.</p>
            </div>
            <?php endif;
?>
        </div>
        <div class="staff-card-foot">Review application details before changing a status.</div>
    </section>
</div>
<?=
$this->endSection() ?> <?= $this->section("page_scripts")
?>
<script id="gsu-monthly-data" type="application/json">
    <?= json_encode(
    $monthlyApplications ?? [],
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT,
) ?>
</script>
<script src="<?= base_url(
    "assets/admin/vendors/chart.js/chart.umd.js",
) ?>"></script>
<script src="<?= base_url(
    "js/staff-gsu-dashboard.js",
) ?>?v=<?= filemtime(
    FCPATH . "js/staff-gsu-dashboard.js",
) ?>"></script>
<?= $this->endSection() ?>
