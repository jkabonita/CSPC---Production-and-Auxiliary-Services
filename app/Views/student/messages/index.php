<?= $this->extend('layouts/student/main_layout') ?>
<?= $this->section('title') ?>Messages - PAXS<?= $this->endSection() ?>
<?= $this->section('styles') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/student-messages.css') ?>?v=<?= filemtime(FCPATH . 'assets/css/student-messages.css') ?>">
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<section class="student-messages" aria-labelledby="messages-heading">
    <header class="messages-heading"><div><p class="messages-eyebrow">STUDENT SERVICES</p><h1 id="messages-heading">Messages</h1><p>Connect with the PAXS support team.</p></div><a href="<?= base_url('student/dashboard') ?>">Back to dashboard <span aria-hidden="true">↗</span></a></header>
    <div class="messages-panel" data-messages-app>
        <header class="messages-support"><img src="<?= base_url('images/branding/paxs-logo.png') ?>" alt="" width="44" height="44"><div><h2>PAXS Support</h2><p>Orders, requests, and campus services</p></div><span id="adminStatusBadge" class="messages-status" role="status"><span id="statusDot" aria-hidden="true"></span><span id="statusText">Checking status…</span></span></header>
        <div id="messagesContainer" role="log" aria-label="Conversation with PAXS support" aria-live="polite" aria-relevant="additions">
            <?php if (empty($messages)): ?>
                <div id="messagesEmpty" class="messages-empty"><span aria-hidden="true"><i class="fa-regular fa-comment-dots"></i></span><h3>How can we help?</h3><p>Send a message about your order or request.<br>Our support team will get back to you here.</p></div>
            <?php else: ?>
                <?php foreach ($messages as $msg): ?>
                    <article class="message-item <?= $msg['sender_type'] === 'student' ? 'student-message' : 'admin-message' ?>" data-message-id="<?= (int) $msg['id'] ?>">
                        <div class="message-bubble"><p class="message-author"><?= $msg['sender_type'] === 'student' ? 'You' : 'PAXS Support' ?></p><p class="message-text"><?= esc($msg['message']) ?></p><time class="message-time" datetime="<?= esc(date('c', strtotime($msg['created_at'])), 'attr') ?>"><?= esc(date('M j, Y g:i A', strtotime($msg['created_at']))) ?></time></div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
            <p id="typingIndicator" class="messages-typing" hidden>Support is typing…</p>
        </div>
        <div class="messages-composer">
            <form id="messageForm" action="<?= base_url('student/messages/send') ?>" method="post">
                <?= csrf_field() ?>
                <label class="sr-only" for="messageInput">Your message to support</label>
                <textarea id="messageInput" name="message" rows="2" placeholder="Write a message…" required aria-describedby="messageHint"></textarea>
                <button type="submit" class="student-action"><span>Send message</span><i class="fa-solid fa-arrow-up" aria-hidden="true"></i></button>
            </form>
            <div class="messages-composer-note"><p id="messageHint">Enter to send · Shift + Enter for a new line</p><p id="messageFeedback" role="status" aria-live="polite"></p></div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script src="<?= base_url('js/student-messages.js') ?>?v=<?= filemtime(FCPATH . 'js/student-messages.js') ?>"></script>
<?= $this->endSection() ?>
