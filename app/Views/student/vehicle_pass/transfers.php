<?= $this->extend('layouts/student/main_layout') ?>

<?= $this->section('title') ?>Sticker Transfers - PRODAXSYS<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="max-w-280 mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Page Header -->
    <div class="mb-8">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between">
            <div class="mb-4 sm:mb-0">
                <div class="flex items-center mb-2">
                    <a href="<?= base_url('student/vehicle-pass') ?>" class="text-bodydark hover:text-primary transition-colors mr-3">
                        <i class="fas fa-arrow-left"></i>
                    </a>
                    <h1 class="text-title-lg font-bold text-black">
                        <i class="fas fa-exchange-alt text-primary mr-3"></i>Sticker Transfers
                    </h1>
                </div>
                <p class="text-bodydark">Manage your vehicle pass sticker transfer requests.</p>
            </div>
            
            <div class="flex-shrink-0">
                <button onclick="openTransferModal()" 
                   class="inline-flex items-center px-6 py-3 bg-primary text-white font-medium rounded-lg hover:bg-primary/90 transition-colors duration-200 shadow-card">
                    <i class="fas fa-plus mr-2"></i>
                    Request Transfer
                </button>
            </div>
        </div>
    </div>

    <!-- Alert Messages -->
    <?php if (session()->getFlashdata('success')): ?>
        <div class="mb-6 p-4 bg-meta-3 text-white rounded-lg shadow-card">
            <div class="flex items-center">
                <i class="fas fa-check-circle mr-3"></i>
                <span><?= esc(session()->getFlashdata('success')) ?></span>
            </div>
        </div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="mb-6 p-4 bg-meta-1 text-white rounded-lg shadow-card">
            <div class="flex items-center">
                <i class="fas fa-exclamation-circle mr-3"></i>
                <span><?= esc(session()->getFlashdata('error')) ?></span>
            </div>
        </div>
    <?php endif; ?>

    <!-- My Transfer Requests -->
    <div class="mb-8">
        <div class="bg-white rounded-lg shadow-card overflow-hidden">
            <div class="px-6 py-4 border-b border-stroke">
                <h2 class="text-lg font-semibold text-black flex items-center">
                    <i class="fas fa-paper-plane text-primary mr-2"></i>
                    My Transfer Requests
                </h2>
            </div>
            
            <div class="p-6">
                <?php if (empty($myTransfers)): ?>
                    <div class="text-center py-12">
                        <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-gray-2 mb-4">
                            <i class="fas fa-inbox text-2xl text-bodydark"></i>
                        </div>
                        <p class="text-bodydark text-lg mb-2">No transfer requests yet</p>
                        <p class="text-bodydark2 text-sm mb-4">You haven't submitted any sticker transfer requests.</p>
                        <button onclick="openTransferModal()" 
                           class="inline-flex items-center px-4 py-2 bg-primary text-white font-medium rounded-lg hover:bg-primary/90 transition-colors">
                            <i class="fas fa-plus mr-2"></i>Request Your First Transfer
                        </button>
                    </div>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead>
                                <tr class="border-b border-stroke">
                                    <th class="py-3 px-4 text-left text-sm font-semibold text-black">Transfer #</th>
                                    <th class="py-3 px-4 text-left text-sm font-semibold text-black">From Vehicle</th>
                                    <th class="py-3 px-4 text-left text-sm font-semibold text-black">To Vehicle</th>
                                    <th class="py-3 px-4 text-left text-sm font-semibold text-black">Type</th>
                                    <th class="py-3 px-4 text-left text-sm font-semibold text-black">Sticker</th>
                                    <th class="py-3 px-4 text-left text-sm font-semibold text-black">Status</th>
                                    <th class="py-3 px-4 text-left text-sm font-semibold text-black">Requested</th>
                                    <th class="py-3 px-4 text-left text-sm font-semibold text-black">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($myTransfers as $transfer): ?>
                                    <tr class="border-b border-stroke hover:bg-gray-2 transition-colors">
                                        <td class="py-4 px-4">
                                            <span class="font-mono text-sm font-semibold text-primary">
                                                <?= esc($transfer['transfer_number']) ?>
                                            </span>
                                        </td>
                                        <td class="py-4 px-4">
                                            <div class="text-sm">
                                                <div class="font-medium text-black">
                                                    <?= esc($transfer['from_vehicle_make']) ?> <?= esc($transfer['from_vehicle_model']) ?>
                                                </div>
                                                <div class="text-bodydark"><?= esc($transfer['from_plate_number']) ?></div>
                                            </div>
                                        </td>
                                        <td class="py-4 px-4">
                                            <div class="text-sm">
                                                <?php if ($transfer['to_vehicle_make']): ?>
                                                    <div class="font-medium text-black">
                                                        <?= esc($transfer['to_vehicle_make']) ?> <?= esc($transfer['to_vehicle_model']) ?>
                                                    </div>
                                                    <div class="text-bodydark"><?= esc($transfer['to_plate_number']) ?></div>
                                                <?php else: ?>
                                                    <div class="text-bodydark"><?= esc($transfer['to_plate_number']) ?></div>
                                                    <?php if ($transfer['to_student_name']): ?>
                                                        <div class="text-xs text-bodydark2"><?= esc($transfer['to_student_name']) ?></div>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td class="py-4 px-4">
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium
                                                <?= $transfer['transfer_type'] === 'own_vehicle' ? 'bg-blue-100 text-blue-800' : 'bg-purple-100 text-purple-800' ?>">
                                                <?= $transfer['transfer_type'] === 'own_vehicle' ? 'Own Vehicle' : 'Other User' ?>
                                            </span>
                                        </td>
                                        <td class="py-4 px-4">
                                            <span class="font-mono text-sm font-semibold text-black">
                                                <?= esc($transfer['sticker_number']) ?>
                                            </span>
                                        </td>
                                        <td class="py-4 px-4">
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium
                                                <?= match($transfer['status']) {
                                                    'pending' => 'bg-yellow-100 text-yellow-800',
                                                    'approved' => 'bg-green-100 text-green-800',
                                                    'rejected' => 'bg-red-100 text-red-800',
                                                    'cancelled' => 'bg-gray-100 text-gray-800',
                                                    default => 'bg-gray-100 text-gray-800'
                                                } ?>">
                                                <i class="fas fa-circle text-[6px] mr-1.5"></i>
                                                <?= ucfirst($transfer['status']) ?>
                                            </span>
                                        </td>
                                        <td class="py-4 px-4 text-sm text-bodydark">
                                            <?= date('M j, Y', strtotime($transfer['requested_at'])) ?>
                                        </td>
                                        <td class="py-4 px-4">
                                            <?php if ($transfer['status'] === 'pending'): ?>
                                                <button onclick="cancelTransfer(<?= $transfer['id'] ?>, '<?= esc($transfer['transfer_number']) ?>')"
                                                        class="text-red-600 hover:text-red-800 transition-colors">
                                                    <i class="fas fa-times-circle mr-1"></i>Cancel
                                                </button>
                                            <?php elseif ($transfer['status'] === 'rejected'): ?>
                                                <button onclick="viewRejectionReason('<?= esc($transfer['rejection_reason'] ?? 'No reason provided') ?>')"
                                                        class="text-bodydark hover:text-black transition-colors">
                                                    <i class="fas fa-info-circle mr-1"></i>View Reason
                                                </button>
                                            <?php else: ?>
                                                <span class="text-bodydark2 text-sm">—</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Incoming Transfers -->
    <?php if (!empty($incomingTransfers)): ?>
        <div class="mb-8">
            <div class="bg-white rounded-lg shadow-card overflow-hidden">
                <div class="px-6 py-4 border-b border-stroke">
                    <h2 class="text-lg font-semibold text-black flex items-center">
                        <i class="fas fa-inbox text-meta-5 mr-2"></i>
                        Incoming Transfers
                        <span class="ml-2 px-2 py-0.5 bg-meta-5 text-white text-xs rounded-full">
                            <?= count($incomingTransfers) ?>
                        </span>
                    </h2>
                </div>
                
                <div class="p-6">
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead>
                                <tr class="border-b border-stroke">
                                    <th class="py-3 px-4 text-left text-sm font-semibold text-black">Transfer #</th>
                                    <th class="py-3 px-4 text-left text-sm font-semibold text-black">From User</th>
                                    <th class="py-3 px-4 text-left text-sm font-semibold text-black">From Vehicle</th>
                                    <th class="py-3 px-4 text-left text-sm font-semibold text-black">Sticker</th>
                                    <th class="py-3 px-4 text-left text-sm font-semibold text-black">Status</th>
                                    <th class="py-3 px-4 text-left text-sm font-semibold text-black">Requested</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($incomingTransfers as $transfer): ?>
                                    <tr class="border-b border-stroke hover:bg-gray-2 transition-colors">
                                        <td class="py-4 px-4">
                                            <span class="font-mono text-sm font-semibold text-primary">
                                                <?= esc($transfer['transfer_number']) ?>
                                            </span>
                                        </td>
                                        <td class="py-4 px-4">
                                            <div class="text-sm">
                                                <div class="font-medium text-black"><?= esc($transfer['from_student_name']) ?></div>
                                                <div class="text-bodydark"><?= esc($transfer['from_student_id_number']) ?></div>
                                            </div>
                                        </td>
                                        <td class="py-4 px-4">
                                            <div class="text-sm">
                                                <div class="font-medium text-black">
                                                    <?= esc($transfer['from_vehicle_make']) ?> <?= esc($transfer['from_vehicle_model']) ?>
                                                </div>
                                                <div class="text-bodydark"><?= esc($transfer['from_plate_number']) ?></div>
                                            </div>
                                        </td>
                                        <td class="py-4 px-4">
                                            <span class="font-mono text-sm font-semibold text-black">
                                                <?= esc($transfer['sticker_number']) ?>
                                            </span>
                                        </td>
                                        <td class="py-4 px-4">
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium
                                                <?= match($transfer['status']) {
                                                    'pending' => 'bg-yellow-100 text-yellow-800',
                                                    'approved' => 'bg-green-100 text-green-800',
                                                    'rejected' => 'bg-red-100 text-red-800',
                                                    'cancelled' => 'bg-gray-100 text-gray-800',
                                                    default => 'bg-gray-100 text-gray-800'
                                                } ?>">
                                                <i class="fas fa-circle text-[6px] mr-1.5"></i>
                                                <?= ucfirst($transfer['status']) ?>
                                            </span>
                                        </td>
                                        <td class="py-4 px-4 text-sm text-bodydark">
                                            <?= date('M j, Y', strtotime($transfer['requested_at'])) ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Transfer Type Selection Modal -->
<div id="transferTypeModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50" onclick="if(event.target === this) closeTransferTypeModal()">
    <div class="bg-white rounded-lg shadow-xl max-w-2xl w-full mx-4" onclick="event.stopPropagation()">
        <div class="px-6 py-4 border-b border-stroke">
            <div class="flex items-center justify-between">
                <h3 class="text-lg font-semibold text-black">Choose Transfer Type</h3>
                <button onclick="closeTransferTypeModal()" class="text-bodydark hover:text-black transition-colors">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
        </div>
        <div class="p-6">
            <p class="text-bodydark mb-6">Select how you want to transfer your vehicle pass sticker:</p>
            
            <div class="grid sm:grid-cols-2 gap-4">
                <!-- Transfer to Own Vehicle -->
                <button type="button" 
                        onclick="selectTransferType('own_vehicle')" 
                        class="flex flex-col p-6 border-2 border-stroke rounded-lg hover:border-primary hover:bg-gray-2 transition-all text-left group">
                    <div class="flex items-center justify-center w-16 h-16 rounded-full bg-blue-100 text-blue-600 mb-4 group-hover:bg-primary group-hover:text-white transition-colors">
                        <i class="fas fa-car text-2xl"></i>
                    </div>
                    <h4 class="text-lg font-semibold text-black mb-2">My Own Vehicle</h4>
                    <p class="text-sm text-bodydark mb-3">Transfer the sticker to another vehicle pass that you own.</p>
                    <div class="mt-auto">
                        <span class="text-xs text-bodydark2">
                            <i class="fas fa-info-circle mr-1"></i>Both vehicles must have approved passes
                        </span>
                    </div>
                </button>

                <!-- Transfer to Other User -->
                <button type="button" 
                        onclick="selectTransferType('other_user')" 
                        class="flex flex-col p-6 border-2 border-stroke rounded-lg hover:border-primary hover:bg-gray-2 transition-all text-left group">
                    <div class="flex items-center justify-center w-16 h-16 rounded-full bg-purple-100 text-purple-600 mb-4 group-hover:bg-primary group-hover:text-white transition-colors">
                        <i class="fas fa-user-friends text-2xl"></i>
                    </div>
                    <h4 class="text-lg font-semibold text-black mb-2">Another User</h4>
                    <p class="text-sm text-bodydark mb-3">Transfer the sticker to another student's vehicle pass by entering their plate number.</p>
                    <div class="mt-auto">
                        <span class="text-xs text-bodydark2">
                            <i class="fas fa-info-circle mr-1"></i>Target vehicle must be approved
                        </span>
                    </div>
                </button>
            </div>
        </div>
        <div class="px-6 py-4 border-t border-stroke bg-gray-2">
            <p class="text-xs text-bodydark2">
                <i class="fas fa-shield-alt mr-1"></i>
                All transfer requests require admin approval before the sticker is moved.
            </p>
        </div>
    </div>
</div>

<!-- Rejection Reason Modal -->
<div id="rejectionModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
    <div class="bg-white rounded-lg shadow-xl max-w-md w-full mx-4">
        <div class="px-6 py-4 border-b border-stroke">
            <h3 class="text-lg font-semibold text-black">Rejection Reason</h3>
        </div>
        <div class="p-6">
            <p id="rejectionReasonText" class="text-bodydark"></p>
        </div>
        <div class="px-6 py-4 border-t border-stroke flex justify-end">
            <button onclick="closeRejectionModal()" 
                    class="px-4 py-2 bg-gray-200 text-black rounded-lg hover:bg-gray-300 transition-colors">
                Close
            </button>
        </div>
    </div>
</div>

<script>
function openTransferModal() {
    document.getElementById('transferTypeModal').classList.remove('hidden');
    document.getElementById('transferTypeModal').classList.add('flex');
}

function closeTransferTypeModal() {
    document.getElementById('transferTypeModal').classList.add('hidden');
    document.getElementById('transferTypeModal').classList.remove('flex');
}

function selectTransferType(type) {
    // Redirect to transfer form with type pre-selected
    window.location.href = '<?= base_url('student/vehicle-pass/request-transfer') ?>?type=' + type;
}

function cancelTransfer(transferId, transferNumber) {
    if (!confirm(`Are you sure you want to cancel transfer request ${transferNumber}?`)) {
        return;
    }

    // Create form and submit
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = '<?= base_url('student/vehicle-pass/cancel-transfer') ?>/' + transferId;
    
    // Add CSRF token if needed
    const csrfToken = document.querySelector('meta[name="csrf-token"]');
    if (csrfToken) {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'csrf_token';
        input.value = csrfToken.content;
        form.appendChild(input);
    }
    
    document.body.appendChild(form);
    form.submit();
}

function viewRejectionReason(reason) {
    document.getElementById('rejectionReasonText').textContent = reason;
    document.getElementById('rejectionModal').classList.remove('hidden');
    document.getElementById('rejectionModal').classList.add('flex');
}

function closeRejectionModal() {
    document.getElementById('rejectionModal').classList.add('hidden');
    document.getElementById('rejectionModal').classList.remove('flex');
}

// Close modal on ESC key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeRejectionModal();
        closeTransferTypeModal();
    }
});
</script>
<?= $this->endSection() ?>
