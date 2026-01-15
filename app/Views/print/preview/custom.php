<?= $this->extend('print/preview/base_preview') ?>

<?= $this->section('preview_content') ?>
<div class="custom-preview bg-white p-8" style="min-height: 11in;">
    <!-- Custom Content Header -->
    <div class="text-center mb-8">
        <div class="bg-gradient-to-r from-gray-600 to-gray-800 text-white p-6 rounded-lg mb-6">
            <i class="fas fa-file-alt text-3xl mb-2"></i>
            <h1 class="text-2xl font-bold mb-1"><?= esc($title ?? 'Document Preview') ?></h1>
            <p class="text-sm opacity-90 mb-3">Production and Auxiliary Services System</p>
            <div class="bg-white bg-opacity-20 rounded p-3">
                <p class="text-lg font-bold">Generated on <?= date('F j, Y \a\t g:i A') ?></p>
            </div>
        </div>
    </div>

    <!-- Custom Content -->
    <div class="custom-content">
        <?php if (isset($content) && !empty($content)): ?>
            <?= $content ?>
        <?php else: ?>
            <div class="text-center py-16">
                <i class="fas fa-file-alt text-6xl text-gray-300 mb-4"></i>
                <h3 class="text-xl font-bold text-gray-600 mb-2">No Content Available</h3>
                <p class="text-gray-500">The document content is empty or not provided.</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- Footer -->
    <div class="text-center space-y-4 border-t-2 border-gray-200 pt-6 mt-8">
        <div class="bg-gray-600 text-white p-4 rounded-lg">
            <p class="font-bold">
                <i class="fas fa-file-alt mr-2"></i>PRODAXSYS DOCUMENT
            </p>
            <p class="text-sm opacity-90">Generated on <?= date('F j, Y \a\t g:i A') ?></p>
        </div>
        
        <p class="text-xs text-gray-500">
            Production and Auxiliary Services © <?= date('Y') ?> CSPC
        </p>
    </div>
</div>
<?= $this->endSection() ?>