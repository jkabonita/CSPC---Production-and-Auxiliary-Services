<?php if (session()->get('student_logged_in')): ?>
<div class="modal-buttons-container">
    <button type="button" class="modal-button notification-btn" aria-label="Notifications" title="Notifications" onclick="openNotificationModal()"><i class="fa-regular fa-bell" aria-hidden="true"></i><span class="modal-badge hidden" data-notification-count>0</span></button>
    <a href="<?= base_url('student/messages') ?>" class="modal-button messages-btn" aria-label="Messages" title="Messages"><i class="fa-regular fa-comment-dots" aria-hidden="true"></i><span class="modal-badge hidden" data-messages-count>0</span></a>
    <button type="button" class="modal-button preorder-btn" aria-label="Pre-orders" title="Pre-orders" onclick="openPreOrdersModal()"><i class="fa-regular fa-bookmark" aria-hidden="true"></i><span class="preorder-count-badge modal-badge hidden">0</span></button>
</div>
<?php endif; ?>
