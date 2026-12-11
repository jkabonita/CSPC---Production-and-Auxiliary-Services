<?php
helper('dynamic_url');
$assetVersion = '20261212-welcome';
$loginConfig = [
    'csrfHash' => csrf_hash(),
    'passwordUrl' => dynamic_site_url('attempt-login'),
    'emailCodeUrl' => dynamic_site_url('attempt-email-login'),
    'googleUrl' => dynamic_site_url('auth/firebaseAuth'),
    'dashboardUrl' => dynamic_site_url('student/dashboard'),
    'welcome' => $loginWelcome ?? null,
    'verifyCodeUrl' => dynamic_site_url('verify-email-code'),
    'firebase' => [
        'apiKey' => (string) env('FIREBASE_API_KEY', ''),
        'authDomain' => (string) env('FIREBASE_AUTH_DOMAIN', ''),
        'projectId' => (string) env('FIREBASE_PROJECT_ID', ''),
        'storageBucket' => (string) env('FIREBASE_STORAGE_BUCKET', ''),
        'messagingSenderId' => (string) env('FIREBASE_MESSAGING_SENDER_ID', ''),
        'appId' => (string) env('FIREBASE_APP_ID', ''),
        'measurementId' => (string) env('FIREBASE_MEASUREMENT_ID', ''),
    ],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#102444">
    <title>Sign in - PRODAXSYS | CSPC Campus Store</title>
    <meta name="description" content="Sign in to PRODAXSYS. Access your CSPC Campus Store orders and campus services.">
    <link rel="icon" type="image/png" href="<?= base_url('images/branding/paxs-icon-32.png') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/auth-login.css') ?>?v=<?= $assetVersion ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/login-welcome.css') ?>?v=<?= $assetVersion ?>">
    <?php if (!empty($loginWelcome)): ?>
        <noscript><meta http-equiv="refresh" content="3;url=<?= esc($loginConfig['dashboardUrl'], 'attr') ?>"></noscript>
    <?php endif; ?>
    <script id="loginConfig" type="application/json"><?= json_encode($loginConfig, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES) ?></script>
    <script src="<?= base_url('assets/js/auth-login.js') ?>?v=<?= $assetVersion ?>" defer></script>
</head>
<body>
    <a class="skip-link" href="#sign-in">Skip to sign in</a>
    <header class="site-header">
        <div class="institution">
            <img class="cspc-seal" src="<?= base_url('images/branding/cspc-seal-160.png') ?>" alt="CSPC seal" width="56" height="56" fetchpriority="high">
            <div><span class="institution-name">Camarines Sur Polytechnic Colleges</span><span class="institution-caption">Production and Auxiliary Services</span></div>
        </div>
        <div class="app-brand">
            <img src="<?= base_url('images/branding/paxs-icon-192.png') ?>" alt="PAXS" width="44" height="44">
            <div><span class="app-name">PRODAXSYS</span><span class="app-caption">CSPC Campus Store</span></div>
        </div>
    </header>
    <main class="login-shell">
        <aside class="welcome-panel" aria-label="Welcome to the CSPC Campus Store">
            <div class="welcome-top"><span class="brand-dot" aria-hidden="true"></span> YOUR CAMPUS, CONNECTED</div>
            <div class="welcome-content">
                <span class="welcome-eyebrow">THE CSPC CAMPUS STORE</span>
                <h2>Campus life.<br><span>All in one place.</span></h2>
                <p>Your everyday campus essentials and services, a little closer.</p>
                <ul class="benefits">
                    <li><span class="benefit-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M5 8h14l1 13H4L5 8Z"/><path d="M8 8V6a4 4 0 0 1 8 0v2"/></svg></span><div><strong>Shop campus essentials</strong><span>Find what you need for your day.</span></div></li>
                    <li><span class="benefit-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="m12 3 9 5-9 5-9-5 9-5Z"/><path d="M3 8v9l9 5 9-5V8M12 13v9M7.5 5.5l9 5"/></svg></span><div><strong>Keep up with your orders</strong><span>View updates from your account.</span></div></li>
                    <li><span class="benefit-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M6 3h9l4 4v14H6V3Z"/><path d="M14 3v5h5M9 12h7M9 16h5"/></svg></span><div><strong>Access campus services</strong><span>Manage your requests in one place.</span></div></li>
                </ul>
            </div>
            <div class="welcome-bottom"><span class="bottom-line" aria-hidden="true"></span> Made for the CSPC community.</div>
        </aside>
        <section id="sign-in" class="sign-in-panel" aria-labelledby="signInHeading" tabindex="-1">
            <div class="request-progress" aria-hidden="true"><span></span></div>
            <div class="form-content">
                <div class="form-heading">
                    <p class="eyebrow">WELCOME TO PRODAXSYS</p>
                    <h1 id="signInHeading">Sign in to your account</h1>
                    <p>Everything you need for your campus day.</p>
                </div>
                <div id="alertContainer" aria-live="polite" aria-atomic="true">
                    <?php foreach (empty($loginWelcome) ? ['error', 'success'] : [] as $type): ?>
                        <?php if ($message = session()->getFlashdata($type)): ?>
                            <div class="alert alert-<?= $type ?>"><p><?= esc($message) ?></p></div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
                <noscript><div class="alert alert-error"><p>Enable JavaScript to use Google or email code sign-in. You can still sign in with your password below.</p></div></noscript>
                <button id="googleSignInBtn" class="button google-button" type="button" disabled aria-describedby="googleAvailability">
                    <svg class="google-icon" viewBox="0 0 24 24" aria-hidden="true"><path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/><path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/><path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/><path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/></svg>
                    <span id="googleBtnText">Loading Google…</span><span id="googleLoader" class="spinner" aria-hidden="true"></span>
                </button>
                <p id="googleAvailability" class="field-hint" role="status" hidden></p>
                <div class="divider"><span>or sign in with email</span></div>
                <div class="login-tabs" role="tablist" aria-label="Email sign-in method">
                    <button id="passwordTab" type="button" role="tab" aria-selected="true" aria-controls="passwordPanel">Password</button>
                    <button id="emailCodeTab" type="button" role="tab" aria-selected="false" aria-controls="emailCodePanel" tabindex="-1">Email code</button>
                </div>
                <div id="passwordPanel" role="tabpanel" aria-labelledby="passwordTab">
                    <form id="passwordForm" method="post" action="<?= esc(dynamic_site_url('attempt-login'), 'attr') ?>" class="login-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="login_method" value="traditional">
                        <div class="field">
                            <label for="email">Email address</label>
                            <input id="email" type="email" name="email" autocomplete="username" inputmode="email" autocapitalize="none" spellcheck="false" placeholder="you@my.cspc.edu.ph" required>
                        </div>
                        <div class="field">
                            <div class="field-label-row"><label for="password">Password</label><a href="<?= dynamic_site_url('forgot-password') ?>">Forgot password?</a></div>
                            <div class="password-field">
                                <input id="password" type="password" name="password" autocomplete="current-password" placeholder="Enter your password" required>
                                <button id="togglePassword" type="button" aria-controls="password" aria-label="Show password" aria-pressed="false">Show</button>
                            </div>
                        </div>
                        <button id="passwordSubmit" type="submit" class="button primary-button"><span class="spinner" aria-hidden="true" hidden></span><span class="button-label">Sign in</span><svg class="button-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M5 12h14m-5-5 5 5-5 5"/></svg></button>
                    </form>
                </div>
                <div id="emailCodePanel" role="tabpanel" aria-labelledby="emailCodeTab" hidden>
                    <form id="emailCodeForm" method="post" action="<?= esc(dynamic_site_url('attempt-email-login'), 'attr') ?>" class="login-form">
                        <?= csrf_field() ?>
                        <div class="field">
                            <label for="emailCode">Email address</label>
                            <input id="emailCode" type="email" name="email" autocomplete="email" inputmode="email" autocapitalize="none" spellcheck="false" placeholder="you@my.cspc.edu.ph" aria-describedby="emailCodeHint" required>
                            <p id="emailCodeHint" class="field-hint">We’ll email you a 6-digit code. No password needed.</p>
                        </div>
                        <button id="sendCodeBtn" type="submit" class="button primary-button"><span id="sendCodeLoader" class="spinner" aria-hidden="true" hidden></span><span id="sendCodeText" class="button-label">Send verification code</span><svg class="button-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M5 12h14m-5-5 5 5-5 5"/></svg></button>
                    </form>
                </div>
                <div class="sign-in-status"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3M12 14v3"/></svg><p id="authStatus" role="status" aria-live="polite">Secure access to your campus account.</p></div>
            </div>
        </section>
    </main>
    <footer class="site-footer">Camarines Sur Polytechnic Colleges <span aria-hidden="true">·</span> PRODAXSYS</footer>
    <?= view('auth/components/login_welcome', ['loginWelcome' => $loginWelcome ?? null]) ?>
</body>
</html>
