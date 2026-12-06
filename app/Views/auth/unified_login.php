<?php $asset = static fn($p) => base_url($p) .
    "?v=" .
    filemtime(FCPATH . $p); ?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <title>Staff sign in | CSPC PAXS</title>
        <link rel="icon" href="<?= base_url(
    "images/branding/paxs-icon-32.png",
) ?>" />
        <link rel="stylesheet" href="<?= $asset(
    "assets/css/staff-login.css",
) ?>" />
    </head>
    <body>
        <main class="login-shell">
            <section class="login-intro">
                <a class="login-brand" href="<?= base_url() ?>">
                    <img src="<?= base_url(
    "images/branding/paxs-logo.png",
) ?>" width="56" height="56" alt="PAXS" />
                    <span>CSPC PAXS<small>Production & Auxiliary Services</small> </span>
                </a>
                <div class="login-message">
                    <span class="eyebrow">STAFF WORKSPACE</span>
                    <h1>A clearer view of<br />your campus operations.</h1>
                    <p>
                        Manage applications, review vehicle passes, and keep campus payments moving.
                    </p>
                    <div class="workspace-list">
                        <div>
                            <span>01</span>
                            <p>
                                <strong>General Services Unit</strong>
                                <small>Application review and vehicle pass management</small>
                            </p>
                        </div>
                        <div>
                            <span>02</span>
                            <p>
                                <strong>Cashier services</strong>
                                <small>Official receipts and payment monitoring</small>
                            </p>
                        </div>
                    </div>
                </div>
                <small>Camarines Sur Polytechnic Colleges</small>
            </section>
            <section class="login-form-area">
                <div class="login-card">
                    <span class="eyebrow">WELCOME BACK</span>
                    <h2>Staff sign in</h2>
                    <p>Use your staff account. We’ll open the workspace assigned to your role.</p>
                    <?php if (
    $error = session()->getFlashdata("error")
): ?>
                    <div class="login-alert" role="alert"><?= esc(
    $error,
) ?></div>
                    <?php endif; ?> <?php if (
    $success = session()->getFlashdata("success")
): ?>
                    <div class="login-alert success" role="status"><?= esc(
    $success,
) ?></div>
                    <?php endif; ?> <?php if (
    !empty($active_sessions)
): ?>
                    <div class="active-sessions">
                        <strong>Already signed in on this browser</strong><?php foreach (
    $active_sessions
    as $role => $active
):
    $kind = $active["type"] ?? $role;
    $dest = match ($kind) {
        "cashier" => "cashier/dashboard",
        "gsu_admin", "gsu" => "gsu/dashboard",
        "admin" => "admin/dashboard",
        "student" => "student/dashboard",
        default => "",
    };
    if ($dest): ?><a
                            href="<?= base_url($dest) ?>"
                            ><?= esc(
    $active["name"] ?? ucfirst($kind),
) ?> · Open workspace
                            <span aria-hidden="true">↗</span> </a
                        ><?php endif;
endforeach; ?><small
                            >Sign out of an existing account before switching accounts in the same
                            role.</small
                        >
                    </div>
                    <?php endif; ?>
                    <form id="loginForm" action="<?= site_url(
    "staff/login",
) ?>" method="post">
                        <?= csrf_field() ?>
                        <div class="field">
                            <label for="username">Username or email</label>
                            <input
                                id="username"
                                name="username"
                                type="text"
                                required
                                minlength="3"
                                maxlength="50"
                                autocomplete="username"
                                autocapitalize="none"
                                spellcheck="false"
                                value="<?= esc(
    old("username") ?? "",
    "attr",
) ?>"
                                placeholder="Enter your username or email"
                            />
                        </div>
                        <div class="field">
                            <label for="password">Password</label>
                            <div class="password-field">
                                <input
                                    id="password"
                                    name="password"
                                    type="password"
                                    required
                                    minlength="6"
                                    maxlength="255"
                                    autocomplete="current-password"
                                    placeholder="Enter your password"
                                />
                                <button
                                    id="toggle-password"
                                    type="button"
                                    aria-controls="password"
                                    aria-pressed="false"
                                >
                                    Show
                                </button>
                            </div>
                        </div>
                        <div class="form-options">
                            <label>
                                <input type="checkbox" name="remember_me" value="1" /> Remember
                                me</label
                            >
                            <a href="<?= base_url(
    "staff/forgot-password",
) ?>">Forgot password?</a>
                        </div>
                        <button class="submit-button" type="submit">
                            Sign in to workspace <span aria-hidden="true">→</span>
                        </button>
                        <p id="login-status" role="status"></p>
                    </form>
                    <div class="login-help">Need access? Contact your system administrator.</div>
                    <a class="back-link" href="<?= base_url() ?>">← Back to campus portal</a>
                </div>
                <footer>For authorized CSPC staff</footer>
            </section>
        </main>
        <script src="<?= $asset(
    "js/staff-login.js",
) ?>"></script>
    </body>
</html>
