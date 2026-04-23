<div class="text-center">
    <div class="mb-4">
        <?= $qrCode ?>
    </div>
    <div class="space-y-2 text-sm text-gray-600">
        <p><strong>Application #:</strong> <?= esc($application['application_number']) ?></p>
        <p><strong>Vehicle:</strong> <?= esc($application['vehicle_make']) ?> <?= esc($application['vehicle_model']) ?> (<?= esc($application['plate_number']) ?>)</p>
        <p><strong>Valid Until:</strong> <?= date('M j, Y', strtotime($application['valid_until'])) ?></p>
        <div class="mt-3 p-2 bg-blue-50 rounded text-xs text-blue-700">
            <i class="fas fa-info-circle mr-1"></i>
            Present this QR code with your Student ID to campus security
        </div>
    </div>
</div>