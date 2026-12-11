<?php
$welcomeName = (string) (session()->get('student_name') ?: 'there');
$welcomePhoto = getStudentPhotoSafe([
    'photo' => session()->get('student_photo'),
    'name' => $welcomeName,
    'email' => session()->get('student_email'),
]);
?>
<div id="login-welcome" class="login-welcome hidden">
    <div class="login-welcome-backdrop" aria-hidden="true"></div>
    <section class="login-welcome-card" role="dialog" aria-modal="true" aria-labelledby="welcome-title" aria-describedby="welcome-description">
        <button type="button" class="login-welcome-close" data-dismiss-welcome aria-label="Close welcome">×</button>
        <div class="login-welcome-avatar">
            <span aria-hidden="true"><?= esc(mb_strtoupper(mb_substr(trim($welcomeName), 0, 1))) ?></span>
            <img data-student-photo src="<?= esc($welcomePhoto, 'attr') ?>" alt="Your profile photo" width="88" height="88">
            <svg class="login-welcome-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="m6 12 4 4 8-8"/></svg>
        </div>
        <p class="login-welcome-brand">PRODAXSYS</p>
        <h2 id="welcome-title">Welcome, <?= esc($welcomeName) ?>!</h2>
        <p id="welcome-description">You’re signed in. Your campus essentials and services are ready when you are.</p>
        <button type="button" class="login-welcome-continue" data-dismiss-welcome>Continue to campus store <span aria-hidden="true">→</span></button>
    </section>
</div>
