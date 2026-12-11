<?php
$welcomeName = (string) ($loginWelcome['name'] ?? 'there');
$welcomePhoto = (string) ($loginWelcome['photo_url'] ?? '');
?>
<div id="login-welcome" class="login-welcome" <?= empty($loginWelcome) ? 'hidden' : '' ?>>
    <div class="login-welcome-backdrop" aria-hidden="true"></div>
    <section class="login-welcome-card" role="dialog" aria-modal="true" aria-labelledby="welcome-title" aria-describedby="welcome-description welcome-countdown" tabindex="-1">
        <div class="login-welcome-avatar">
            <span id="welcome-initial" aria-hidden="true"><?= esc(mb_strtoupper(mb_substr(trim($welcomeName), 0, 1))) ?></span>
            <img id="welcome-photo" <?= $welcomePhoto !== '' ? 'src="' . esc($welcomePhoto, 'attr') . '"' : 'hidden' ?> alt="Your profile photo" width="88" height="88" referrerpolicy="no-referrer">
            <svg class="login-welcome-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="m6 12 4 4 8-8"/></svg>
        </div>
        <p class="login-welcome-brand">PRODAXSYS</p>
        <h2 id="welcome-title">Welcome, <?= esc($welcomeName) ?>!</h2>
        <p id="welcome-description">You’re signed in. Your campus essentials and services are ready when you are.</p>
        <p class="login-welcome-continue"><span class="spinner" aria-hidden="true"></span> Opening your dashboard…</p>
        <p id="welcome-countdown" role="timer" aria-live="off">Continuing in <span id="welcome-seconds">3</span> seconds.</p>
        <div class="login-welcome-progress" aria-hidden="true"><span></span></div>
        <noscript><a class="login-welcome-fallback" href="<?= esc(dynamic_site_url('student/dashboard'), 'attr') ?>">Continue to your dashboard</a></noscript>
    </section>
</div>
