<?php
$staffRole = trim($this->renderSection("staff_role")) ?: "gsu";
$isCashier = $staffRole === "cashier";
$staffAccess =
    $access_level ?? (session()->get("gsu_access_level") ?? "partial");
$staffPartial = !$isCashier && $staffAccess !== "full";
$staffName = $isCashier
    ? $cashier["name"] ?? (session()->get("cashier_name") ?? "Cashier")
    : $gsu_admin["full_name"] ??
        ($gsu_admin["name"] ??
            (session()->get("gsu_admin_name") ?? "GSU staff"));
$staffTitle =
    trim($this->renderSection("page_title")) ?:
    $title ?? ($isCashier ? "Cashier workspace" : "GSU workspace");
$staffPath = trim(uri_string(), "/");
$staffNav = $isCashier
    ? [
        ["cashier/dashboard", "Overview", "fa-chart-pie"],
        ["cashier/pending-payments", "Awaiting receipt", "fa-receipt"],
        ["cashier/payment-status", "Payment status", "fa-wallet"],
        [
            "cashier/purchase-history",
            "Purchase history",
            "fa-clock-rotate-left",
        ],
    ]
    : ($staffPartial
        ? [["gsu/vehicle-pass/approved", "Approved passes", "fa-circle-check"]]
        : [
            ["gsu/dashboard", "Overview", "fa-chart-pie"],
            ["gsu/vehicle-pass", "Applications", "fa-car"],
            ["gsu/vehicle-pass/approved", "Approved passes", "fa-circle-check"],
            ["gsu/vehicle-pass/statistics", "Statistics", "fa-chart-column"],
        ]);
$staffConfig = [
    "baseUrl" => rtrim(base_url(), "/"),
    "csrfToken" => csrf_hash(),
    "csrfTokenName" => csrf_token(),
    "csrfHeader" => config("Security")->headerName,
    "role" => $staffRole,
    "accessLevel" => $staffAccess,
];
$staffAsset = static fn($path) => base_url($path) .
    "?v=" .
    (is_file(FCPATH . $path) ? filemtime(FCPATH . $path) : "1");
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <meta name="csrf-token-name" content="<?= csrf_token() ?>" />
        <meta name="csrf-token" content="<?= csrf_hash() ?>" />
        <title><?= esc($staffTitle) ?> | CSPC PAXS</title>
        <link rel="icon" href="<?= base_url("images/branding/paxs-icon-32.png") ?>" />
        <link rel="stylesheet" href="<?= $staffAsset(
        "assets/css/staff-utilities.css",
    ) ?>" />
        <link
            rel="stylesheet"
            href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"
        />
        <script>
            window.APP_CONFIG = <?= json_encode(
        $staffConfig,
        JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT,
    ) ?>;
            window.GSU_CONFIG = { ...window.APP_CONFIG, baseUrl: window.APP_CONFIG.baseUrl + "/" };
        </script>

        <?= $this->renderSection("page_styles") ?>
        <link rel="stylesheet" href="<?= $staffAsset(
        "assets/css/staff-shell.css",
    ) ?>" />
    </head>
    <body class="staff-app" data-staff-role="<?= esc($staffRole) ?>">
        <a class="staff-skip" href="#staff-main">Skip to content</a>
        <button
            id="staff-backdrop"
            class="staff-backdrop"
            type="button"
            aria-label="Close navigation"
            hidden
        ></button>
        <aside id="staff-sidebar" class="staff-sidebar" aria-label="Staff navigation">
            <a class="staff-brand" href="<?= base_url(
            $staffNav[0][0],
        ) ?>">
                <img src="<?= base_url(
    "images/branding/paxs-logo.png",
) ?>" width="44" height="44" alt="PAXS" />
                <span>
                    <strong>CSPC PAXS</strong>
                    <small>Production & Auxiliary Services</small>
                </span>
            </a>
            <div class="staff-workspace-label"><?= $isCashier
            ? "CASHIER WORKSPACE"
            : "GENERAL SERVICES UNIT" ?></div>
            <nav class="staff-nav" aria-label="<?= $isCashier
            ? "Cashier pages"
            : "GSU pages" ?>">
                <?php foreach ($staffNav as [$path, $label, $icon]):
                $active =
                    $staffPath === $path ||
                    ($path === "gsu/vehicle-pass" &&
                        str_starts_with(
                            $staffPath,
                            "gsu/vehicle-pass/view/",
                        )); ?>
                <a href="<?= base_url($path) ?>" <?= $active
    ? 'aria-current="page"'
    : "" ?>>
                    <i class="fas <?= esc(
    $icon,
) ?>" aria-hidden="true"> </i>
                    <span><?= esc($label) ?></span><?php if ($path === 'gsu/vehicle-pass'): $pendingCount=(int)($vehiclePassStats['pending'] ?? 0); ?><span
                        id="staff-pending-count"
                        class="staff-nav-count"
                        aria-label="<?= $pendingCount ?> awaiting review"
                        <?= $pendingCount ? '' : 'hidden' ?>
                        ><?= $pendingCount ?></span
                    ><?php endif; ?>
                </a>
                <?php
            endforeach; ?>
            </nav>
            <div class="staff-sidebar-bottom">
                <button id="staff-menu-close" class="staff-sidebar-close" type="button">
                    Close navigation <span aria-hidden="true">×</span>
                </button>
                <div class="staff-access">
                    <i class="fas fa-shield-halved" aria-hidden="true"> </i>
                    <span><?= $isCashier
            ? "Payment processing"
            : ($staffPartial
                ? "Approved passes access"
                : "Application management") ?></span>
                </div>
                <a href="<?= base_url(
    "staff/login",
) ?>">
                    <i class="fas fa-user-gear" aria-hidden="true"> </i> Staff accounts</a
                >
            </div>
        </aside>
        <div class="staff-workarea">
            <header class="staff-topbar">
                <div class="staff-topbar-start">
                    <button
                        id="staff-menu-toggle"
                        class="staff-icon-button"
                        type="button"
                        aria-controls="staff-sidebar"
                        aria-expanded="false"
                        aria-label="Open navigation"
                    >
                        <i class="fas fa-bars" aria-hidden="true"> </i>
                    </button>
                    <div class="staff-breadcrumb">
                        <span><?= $isCashier
                ? "Cashier"
                : "GSU" ?></span>
                        <span aria-hidden="true">/</span>
                        <strong><?= esc(
    trim(preg_replace("/ - .*/", "", $staffTitle)),
) ?></strong>
                    </div>
                </div>
                <div class="staff-account">
                    <span class="staff-avatar" aria-hidden="true"><?= esc(
                mb_strtoupper(mb_substr($staffName, 0, 1)),
            ) ?></span>
                    <span class="staff-account-name"><?= esc(
    $staffName,
) ?></span>
                    <button
                        class="staff-icon-button"
                        type="button"
                        onclick="confirmLogout()"
                        aria-label="Sign out"
                    >
                        <i class="fas fa-arrow-right-from-bracket" aria-hidden="true"> </i>
                    </button>
                </div>
            </header>
            <main id="staff-main" class="staff-content" tabindex="-1">
                <?php foreach (
                [
                    "error" => "error",
                    "success" => "success",
                    "message" => "info",
                    "info" => "info",
                ]
                as $flash => $type
            ):
                if ($notice = session()->getFlashdata($flash)): ?>
                <div
                    class="staff-notice"
                    data-type="<?= $type ?>"
                    role="<?= $type ===
"error"
    ? "alert"
    : "status" ?>"
                >
                    <?= esc($notice) ?>
                </div>
                <?php endif;
            endforeach; ?> <?= $this->renderSection("content") ?> <?= $this->renderSection("main_content") ?>
            </main>
            <footer class="staff-footer">
                <span>Camarines Sur Polytechnic Colleges</span>
                <span>Production and Auxiliary Services</span>
            </footer>
        </div>
        <div id="toast-container" class="staff-toasts" aria-live="polite"></div>
        <div
            id="logout-modal"
            class="staff-modal hidden"
            role="dialog"
            aria-modal="true"
            aria-labelledby="staff-logout-title"
        >
            <div class="staff-modal-panel">
                <h2 id="staff-logout-title">Sign out of this workspace?</h2>
                <p>You can sign in again through the staff portal.</p>
                <div class="staff-button-row">
                    <button
                        type="button"
                        class="staff-button secondary"
                        onclick="hideLogoutModal()"
                    >
                        Stay signed in
                    </button>
                    <a class="staff-button danger" href="<?= base_url(
        $isCashier ? "cashier/logout" : "gsu/logout",
    ) ?>">Sign out</a>
                </div>
            </div>
        </div>
        <script src="<?= $staffAsset("js/staff-shell.js") ?>"></script>
        <?= $this->renderSection("page_scripts") ?>
    </body>
</html>
