<?= $this->extend('layouts/student/main_layout') ?>

<?= $this->section('title') ?>Request Sticker Transfer - PRODAXSYS<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Page Header -->
    <div class="mb-8">
        <div class="flex items-center mb-2">
            <a href="<?= base_url('student/vehicle-pass/transfers') ?>" class="text-bodydark hover:text-primary transition-colors mr-3">
                <i class="fas fa-arrow-left"></i>
            </a>
            <h1 class="text-title-lg font-bold text-black">
                <i class="fas fa-exchange-alt text-primary mr-3"></i>Request Sticker Transfer
            </h1>
        </div>
        <p class="text-bodydark ml-11">Transfer your vehicle pass sticker to another vehicle.</p>
    </div>

    <!-- Alert Messages -->
    <?php if (session()->getFlashdata('error')): ?>
        <div class="mb-6 p-4 bg-meta-1 text-white rounded-lg shadow-card">
            <div class="flex items-center">
                <i class="fas fa-exclamation-circle mr-3"></i>
                <span><?= esc(session()->getFlashdata('error')) ?></span>
            </div>
        </div>
    <?php endif; ?>

    <!-- Transfer Form -->
    <form action="<?= base_url('student/vehicle-pass/submit-transfer') ?>" method="POST" id="transferForm" class="bg-white rounded-lg shadow-card overflow-hidden">
        <!-- Step 1: Select Source Vehicle -->
        <div class="px-6 py-4 border-b border-stroke bg-gray-2">
            <h2 class="text-lg font-semibold text-black flex items-center">
                <span class="flex items-center justify-center w-8 h-8 rounded-full bg-primary text-white font-semibold text-sm mr-3">1</span>
                Select Source Vehicle (with sticker)
            </h2>
        </div>
        
        <div class="p-6 space-y-4">
            <?php if (empty($vehiclePassesWithStickers)): ?>
                <div class="text-center py-8">
                    <i class="fas fa-car-side text-4xl text-bodydark mb-3"></i>
                    <p class="text-bodydark text-lg">No vehicles with assigned stickers found.</p>
                    <a href="<?= base_url('student/vehicle-pass') ?>" class="text-primary hover:underline mt-2 inline-block">
                        Go back to vehicle passes
                    </a>
                </div>
            <?php else: ?>
                <div class="grid gap-4">
                    <?php foreach ($vehiclePassesWithStickers as $vehiclePass): 
                        $isApproved = $vehiclePass['status'] === 'approved';
                        $statusColors = [
                            'approved' => 'bg-meta-3 text-white',
                            'pending' => 'bg-warning text-white',
                            'under_review' => 'bg-meta-5 text-white',
                            'rejected' => 'bg-meta-1 text-white',
                            'expired' => 'bg-bodydark text-white',
                            'cancelled' => 'bg-bodydark1 text-white'
                        ];
                        $statusText = ucwords(str_replace('_', ' ', $vehiclePass['status']));
                        $statusClass = $statusColors[$vehiclePass['status']] ?? 'bg-bodydark text-white';
                    ?>
                        <label class="flex items-start p-4 border-2 border-stroke rounded-lg transition-all <?= $isApproved ? 'cursor-pointer hover:border-primary hover:bg-gray-2' : 'opacity-60 cursor-not-allowed bg-gray-50' ?>">
                            <input type="radio" name="from_vehicle_pass_id" value="<?= $vehiclePass['id'] ?>" 
                                   class="mt-1 mr-4 w-4 h-4 text-primary" 
                                   <?= $isApproved ? 'required' : 'disabled' ?>
                                   data-sticker="<?= esc($vehiclePass['sticker_number']) ?>"
                                   data-plate="<?= esc($vehiclePass['plate_number']) ?>">
                            <div class="flex-1">
                                <div class="flex items-start justify-between mb-2">
                                    <div>
                                        <div class="font-semibold text-black text-lg">
                                            <?= esc($vehiclePass['vehicle_make']) ?> <?= esc($vehiclePass['vehicle_model']) ?>
                                            <span class="text-sm text-bodydark">(<?= esc($vehiclePass['vehicle_year']) ?>)</span>
                                        </div>
                                        <div class="text-bodydark mt-1">
                                            <i class="fas fa-hashtag text-xs"></i> 
                                            <?= esc($vehiclePass['plate_number']) ?>
                                        </div>
                                    </div>
                                    <div class="text-right space-y-2">
                                        <div class="inline-flex items-center px-2.5 py-1 <?= $statusClass ?> rounded-full text-xs font-semibold">
                                            <?= $statusText ?>
                                        </div>
                                        <div class="inline-flex items-center px-3 py-1 bg-primary text-white rounded-full text-sm font-semibold">
                                            <i class="fas fa-ticket-alt mr-2"></i>
                                            <?= esc($vehiclePass['sticker_number']) ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="flex items-center gap-4 text-sm text-bodydark">
                                    <span><i class="fas fa-paint-brush text-xs mr-1"></i> <?= esc($vehiclePass['vehicle_color']) ?></span>
                                    <span><i class="fas fa-id-card text-xs mr-1"></i> <?= esc($vehiclePass['application_number']) ?></span>
                                </div>
                                <?php if (!$isApproved): ?>
                                    <div class="mt-2 text-xs text-meta-1">
                                        <i class="fas fa-info-circle mr-1"></i> Only approved vehicle passes can be used for transfer
                                    </div>
                                <?php endif; ?>
                            </div>
                        </label>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Step 2: Select Transfer Type -->
        <div class="px-6 py-4 border-b border-stroke border-t bg-gray-2">
            <h2 class="text-lg font-semibold text-black flex items-center">
                <span class="flex items-center justify-center w-8 h-8 rounded-full bg-primary text-white font-semibold text-sm mr-3">2</span>
                Select Transfer Type
            </h2>
        </div>
        
        <div class="p-6 space-y-4">
            <div class="grid sm:grid-cols-2 gap-4">
                <label class="flex flex-col p-4 border-2 border-stroke rounded-lg cursor-pointer hover:border-primary hover:bg-gray-2 transition-all transfer-type-option">
                    <div class="flex items-center mb-3">
                        <input type="radio" name="transfer_type" value="own_vehicle" 
                               class="w-4 h-4 text-primary mr-3" required>
                        <span class="font-semibold text-black text-lg">My Own Vehicle</span>
                    </div>
                    <p class="text-sm text-bodydark ml-7">Transfer sticker to another vehicle I own that has an approved vehicle pass.</p>
                </label>

                <label class="flex flex-col p-4 border-2 border-stroke rounded-lg cursor-pointer hover:border-primary hover:bg-gray-2 transition-all transfer-type-option">
                    <div class="flex items-center mb-3">
                        <input type="radio" name="transfer_type" value="other_user" 
                               class="w-4 h-4 text-primary mr-3" required>
                        <span class="font-semibold text-black text-lg">Another User</span>
                    </div>
                    <p class="text-sm text-bodydark ml-7">Transfer sticker to another user's approved vehicle pass by searching for their email, name, or ID.</p>
                </label>
            </div>
        </div>

        <!-- Step 3: Select Destination -->
        <div class="px-6 py-4 border-b border-stroke border-t bg-gray-2">
            <h2 class="text-lg font-semibold text-black flex items-center">
                <span class="flex items-center justify-center w-8 h-8 rounded-full bg-primary text-white font-semibold text-sm mr-3">3</span>
                Select Destination Vehicle
            </h2>
        </div>
        
        <div class="p-6 space-y-6">
            <!-- Own Vehicle Selection -->
            <div id="ownVehicleSection" class="hidden">
                <label class="block text-sm font-medium text-black mb-3">Select your vehicle to receive the sticker:</label>
                <?php if (empty($vehiclePassesWithoutStickers)): ?>
                    <div class="p-4 bg-yellow-50 border border-yellow-200 rounded-lg">
                        <div class="flex items-start">
                            <i class="fas fa-info-circle text-yellow-600 mt-0.5 mr-3"></i>
                            <div>
                                <p class="text-sm text-yellow-800 font-medium">No available vehicles</p>
                                <p class="text-sm text-yellow-700 mt-1">You don't have any approved vehicle passes without stickers. All your approved vehicles already have stickers assigned.</p>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="grid gap-4">
                        <?php foreach ($vehiclePassesWithoutStickers as $vehiclePass): ?>
                            <label class="flex items-start p-4 border-2 border-stroke rounded-lg cursor-pointer hover:border-primary hover:bg-gray-2 transition-all">
                                <input type="radio" name="to_vehicle_pass_id" value="<?= $vehiclePass['id'] ?>" 
                                       class="mt-1 mr-4 w-4 h-4 text-primary target-vehicle-radio">
                                <div class="flex-1">
                                    <div class="font-semibold text-black text-lg mb-1">
                                        <?= esc($vehiclePass['vehicle_make']) ?> <?= esc($vehiclePass['vehicle_model']) ?>
                                        <span class="text-sm text-bodydark">(<?= esc($vehiclePass['vehicle_year']) ?>)</span>
                                    </div>
                                    <div class="flex items-center gap-4 text-sm text-bodydark">
                                        <span><i class="fas fa-hashtag text-xs mr-1"></i> <?= esc($vehiclePass['plate_number']) ?></span>
                                        <span><i class="fas fa-paint-brush text-xs mr-1"></i> <?= esc($vehiclePass['vehicle_color']) ?></span>
                                        <span><i class="fas fa-id-card text-xs mr-1"></i> <?= esc($vehiclePass['application_number']) ?></span>
                                    </div>
                                </div>
                            </label>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Other User Selection -->
            <div id="otherUserSection" class="hidden">
                <label class="block text-sm font-medium text-black mb-2">Search for user and select their vehicle:</label>
                <button type="button" 
                        onclick="openUserSearchModal()"
                        id="searchUserButton"
                        class="w-full inline-flex items-center justify-center px-6 py-3 border-2 border-dashed border-stroke bg-gray-2 text-black font-medium rounded-lg hover:border-primary hover:bg-primary/5 transition-colors">
                    <i class="fas fa-search mr-2"></i>Search for User
                </button>
                <p class="text-xs text-bodydark mt-2"><i class="fas fa-info-circle mr-1"></i> Search by email, name, or ID number.</p>
                
                <!-- Hidden input to store selected vehicle pass ID -->
                <input type="hidden" name="to_plate_number" id="selectedPlateNumber">
                
                <!-- Selected User Display -->
                <div id="selectedUserDisplay" class="mt-4 hidden"></div>
            </div>

            <!-- Transfer Reason -->
            <div id="reasonSection" class="hidden">
                <label class="block text-sm font-medium text-black mb-2">Reason for Transfer <span class="text-meta-1">*</span></label>
                <textarea name="transfer_reason" 
                          id="transferReason"
                          rows="4" 
                          placeholder="Please explain why you need to transfer this sticker..."
                          class="w-full rounded-lg border-stroke bg-transparent py-3 px-5 text-black outline-none transition focus:border-primary active:border-primary disabled:cursor-default disabled:bg-whiter"></textarea>
                <p class="text-xs text-bodydark mt-2">This will be reviewed by an administrator.</p>
            </div>
        </div>

        <!-- Submit Button -->
        <div class="px-6 py-4 border-t border-stroke bg-gray-2 flex justify-between items-center">
            <a href="<?= base_url('student/vehicle-pass/transfers') ?>" 
               class="text-bodydark hover:text-primary transition-colors">
                <i class="fas fa-arrow-left mr-2"></i>Cancel
            </a>
            <button type="submit" 
                    id="submitButton"
                    disabled
                    class="inline-flex items-center px-6 py-3 bg-primary text-white font-medium rounded-lg hover:bg-primary/90 transition-colors disabled:opacity-50 disabled:cursor-not-allowed">
                <i class="fas fa-paper-plane mr-2"></i>Submit Transfer Request
            </button>
        </div>
    </form>
</div>

<!-- User Search Modal -->
<div id="userSearchModal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-lg shadow-card max-w-3xl w-full max-h-[90vh] overflow-hidden flex flex-col">
        <!-- Modal Header -->
        <div class="px-6 py-4 border-b border-stroke flex items-center justify-between bg-gray-2">
            <h3 class="text-lg font-semibold text-black flex items-center">
                <i class="fas fa-search text-primary mr-3"></i>
                Search for User
            </h3>
            <button type="button" onclick="closeUserSearchModal()" class="text-bodydark hover:text-black transition-colors">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        
        <!-- Search Input -->
        <div class="px-6 py-4 border-b border-stroke">
            <div class="relative">
                <input type="text" 
                       id="userSearchInput"
                       placeholder="Enter email, name, Student ID, or Employee ID..."
                       class="w-full rounded-lg border-stroke bg-transparent py-3 px-5 pr-12 text-black outline-none transition focus:border-primary active:border-primary">
                <button type="button" 
                        onclick="searchUsers()"
                        id="modalSearchButton"
                        class="absolute right-2 top-1/2 -translate-y-1/2 px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary/90 transition-colors">
                    <i class="fas fa-search"></i>
                </button>
            </div>
                <p class="text-xs text-bodydark mt-2">
                    <i class="fas fa-info-circle mr-1"></i> 
                    Search for users with approved vehicle passes without stickers
                </p>
        </div>
        
        <!-- Search Results -->
        <div id="userSearchResults" class="flex-1 overflow-y-auto px-6 py-4">
            <div class="text-center py-12 text-bodydark">
                <i class="fas fa-search text-4xl mb-3"></i>
                <p>Enter a search term to find users</p>
            </div>
        </div>
    </div>
</div>

<script>
// Auto-select transfer type from URL parameter
const urlParams = new URLSearchParams(window.location.search);
const preselectedType = urlParams.get('type');

if (preselectedType) {
    const typeRadio = document.querySelector(`input[name="transfer_type"][value="${preselectedType}"]`);
    if (typeRadio) {
        typeRadio.checked = true;
        typeRadio.dispatchEvent(new Event('change'));
        
        // Scroll to step 2
        setTimeout(() => {
            const step2 = document.querySelector('input[name="transfer_type"]:checked')?.closest('.p-6');
            if (step2) {
                step2.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        }, 300);
    }
}

// Show/hide sections based on transfer type
document.querySelectorAll('input[name="transfer_type"]').forEach(radio => {
    radio.addEventListener('change', function() {
        const ownVehicleSection = document.getElementById('ownVehicleSection');
        const otherUserSection = document.getElementById('otherUserSection');
        const reasonSection = document.getElementById('reasonSection');
        const reasonTextarea = document.getElementById('transferReason');
        
        // Clear previous selections
        document.querySelectorAll('.target-vehicle-radio').forEach(r => r.checked = false);
        document.getElementById('selectedPlateNumber').value = '';
        document.getElementById('selectedUserDisplay').classList.add('hidden');
        document.getElementById('selectedUserDisplay').innerHTML = '';
        
        if (this.value === 'own_vehicle') {
            ownVehicleSection.classList.remove('hidden');
            otherUserSection.classList.add('hidden');
            document.getElementById('selectedPlateNumber').removeAttribute('required');
            reasonTextarea.setAttribute('required', 'required');
        } else {
            ownVehicleSection.classList.add('hidden');
            otherUserSection.classList.remove('hidden');
            document.getElementById('selectedPlateNumber').setAttribute('required', 'required');
            reasonTextarea.setAttribute('required', 'required');
        }
        
        reasonSection.classList.remove('hidden');
        validateForm();
    });
});

// User Search Modal Functions
function openUserSearchModal() {
    document.getElementById('userSearchModal').classList.remove('hidden');
    document.getElementById('userSearchModal').classList.add('flex');
    document.getElementById('userSearchInput').focus();
}

function closeUserSearchModal() {
    document.getElementById('userSearchModal').classList.remove('flex');
    document.getElementById('userSearchModal').classList.add('hidden');
    document.getElementById('userSearchInput').value = '';
    document.getElementById('userSearchResults').innerHTML = `
        <div class="text-center py-12 text-bodydark">
            <i class="fas fa-search text-4xl mb-3"></i>
            <p>Enter a search term to find users</p>
        </div>
    `;
}

// Search for users
function searchUsers() {
    const searchTerm = document.getElementById('userSearchInput').value.trim();
    const resultsContainer = document.getElementById('userSearchResults');
    const searchButton = document.getElementById('modalSearchButton');
    
    if (!searchTerm) {
        alert('Please enter a search term');
        return;
    }
    
    // Show loading
    searchButton.disabled = true;
    searchButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
    resultsContainer.innerHTML = `
        <div class="text-center py-12 text-bodydark">
            <i class="fas fa-spinner fa-spin text-4xl mb-3"></i>
            <p>Searching users...</p>
        </div>
    `;
    
    // Make AJAX request - Create new endpoint for user search
    fetch('<?= base_url('student/vehicle-pass/search-users') ?>?search=' + encodeURIComponent(searchTerm))
        .then(response => response.json())
        .then(data => {
            if (data.success && data.users && data.users.length > 0) {
                // Display users with their vehicle passes
                let html = '<div class="space-y-3">';
                data.users.forEach(user => {
                    html += `
                        <div class="border-2 border-stroke rounded-lg p-4 hover:border-primary/30 transition-all">
                            <div class="flex items-start justify-between mb-3">
                                <div class="flex-1">
                                    <div class="font-semibold text-black text-lg">${user.name}</div>
                                    <div class="text-sm text-bodydark">${user.email}</div>
                                    <div class="text-xs text-bodydark mt-1">
                                        <i class="fas fa-id-badge mr-1"></i>${user.id_number || 'No ID'}
                                    </div>
                                </div>
                                <div class="text-right">
                                    ${user.total_passes > 0 ? `
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium ${user.available_passes > 0 ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'}">
                                            <i class="fas fa-car mr-1"></i>${user.total_passes} Vehicle${user.total_passes > 1 ? 's' : ''}
                                        </span>
                                    ` : `
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-red-100 text-red-800">
                                            <i class="fas fa-times-circle mr-1"></i>No Vehicles
                                        </span>
                                    `}
                                </div>
                            </div>
                            
                            ${user.total_passes > 0 ? `
                                <div class="mt-3 pt-3 border-t border-stroke">
                                    ${user.available_passes > 0 ? `
                                        <div class="space-y-2">
                                            <p class="text-xs font-medium text-green-700 mb-2">
                                                <i class="fas fa-check-circle mr-1"></i>Available for Transfer (${user.available_passes}):
                                            </p>
                                            ${user.vehicle_passes.map(vp => `
                                                <button type="button" 
                                                        onclick='selectUserVehicle(${JSON.stringify(vp)}, ${JSON.stringify(user)})'
                                                        class="w-full flex items-start p-3 bg-green-50 rounded-lg hover:bg-primary/10 hover:border-primary border-2 border-green-200 transition-all text-left group">
                                                    <div class="flex-1">
                                                        <div class="font-medium text-black group-hover:text-primary transition-colors">
                                                            ${vp.vehicle_make} ${vp.vehicle_model}
                                                            <span class="text-sm text-bodydark">(${vp.vehicle_year})</span>
                                                        </div>
                                                        <div class="text-sm text-bodydark mt-1">
                                                            <i class="fas fa-hashtag text-xs mr-1"></i>${vp.plate_number}
                                                            <span class="ml-3"><i class="fas fa-paint-brush text-xs mr-1"></i>${vp.vehicle_color}</span>
                                                        </div>
                                                        <div class="text-xs text-green-700 mt-1">
                                                            <i class="fas fa-check-circle mr-1"></i>Approved • No Sticker
                                                        </div>
                                                    </div>
                                                    <i class="fas fa-chevron-right text-primary mt-2 group-hover:translate-x-1 transition-transform"></i>
                                                </button>
                                            `).join('')}
                                        </div>
                                    ` : `
                                        <div class="space-y-3">
                                            <div class="text-sm text-amber-700 bg-amber-50 px-3 py-2.5 rounded-lg border border-amber-200">
                                                <div class="flex items-start">
                                                    <i class="fas fa-exclamation-triangle mr-2 mt-0.5"></i>
                                                    <div class="flex-1">
                                                        <strong>No vehicles available for transfer</strong>
                                                        <div class="text-xs mt-1.5 text-amber-600">
                                                            ${user.total_passes === 1 ? 'This user has 1 vehicle pass, but it' : `This user has ${user.total_passes} vehicle passes, but they`} cannot be selected for the following reasons:
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            ${user.unavailable_vehicles && user.unavailable_vehicles.length > 0 ? `
                                                <div class="space-y-2">
                                                    <p class="text-xs font-medium text-bodydark mb-2">
                                                        <i class="fas fa-info-circle mr-1"></i>Vehicle Status Details:
                                                    </p>
                                                    ${user.unavailable_vehicles.map(uv => `
                                                        <div class="flex items-start p-2.5 bg-gray-50 rounded border border-gray-200 text-xs">
                                                            <i class="fas fa-times-circle text-red-500 mr-2 mt-0.5"></i>
                                                            <div class="flex-1">
                                                                <div class="font-medium text-black">${uv.vehicle}</div>
                                                                <div class="text-bodydark mt-0.5">${uv.reason}</div>
                                                            </div>
                                                        </div>
                                                    `).join('')}
                                                </div>
                                            ` : ''}
                                            
                                            ${user.status_breakdown ? `
                                                <div class="text-xs bg-gray-50 px-3 py-2 rounded border border-gray-200">
                                                    <div class="font-medium text-black mb-1.5">Summary:</div>
                                                    <div class="space-y-1 text-bodydark">
                                                        ${user.status_breakdown.approved_with_sticker > 0 ? `
                                                            <div><i class="fas fa-ticket-alt text-blue-600 mr-1.5 w-3"></i>${user.status_breakdown.approved_with_sticker} approved with sticker assigned</div>
                                                        ` : ''}
                                                        ${user.status_breakdown.pending > 0 ? `
                                                            <div><i class="fas fa-clock text-yellow-600 mr-1.5 w-3"></i>${user.status_breakdown.pending} pending approval</div>
                                                        ` : ''}
                                                        ${user.status_breakdown.under_review > 0 ? `
                                                            <div><i class="fas fa-search text-blue-600 mr-1.5 w-3"></i>${user.status_breakdown.under_review} under review</div>
                                                        ` : ''}
                                                        ${user.status_breakdown.rejected > 0 ? `
                                                            <div><i class="fas fa-ban text-red-600 mr-1.5 w-3"></i>${user.status_breakdown.rejected} rejected</div>
                                                        ` : ''}
                                                        ${user.status_breakdown.expired > 0 ? `
                                                            <div><i class="fas fa-calendar-times text-gray-600 mr-1.5 w-3"></i>${user.status_breakdown.expired} expired</div>
                                                        ` : ''}
                                                        ${user.status_breakdown.cancelled > 0 ? `
                                                            <div><i class="fas fa-times text-gray-600 mr-1.5 w-3"></i>${user.status_breakdown.cancelled} cancelled</div>
                                                        ` : ''}
                                                    </div>
                                                </div>
                                            ` : ''}
                                        </div>
                                    `}
                                </div>
                            ` : `
                                <div class="text-sm text-red-700 bg-red-50 px-3 py-2 rounded-lg mt-3 border-t border-stroke pt-3">
                                    <i class="fas fa-exclamation-circle mr-1"></i>
                                    <strong>No vehicle pass applications submitted.</strong>
                                    <div class="text-xs mt-1 text-red-600">
                                        This user has not applied for any vehicle passes yet.
                                    </div>
                                </div>
                            `}
                        </div>
                    `;
                });
                html += '</div>';
                resultsContainer.innerHTML = html;
            } else {
                resultsContainer.innerHTML = `
                    <div class="text-center py-12">
                        <i class="fas fa-user-slash text-4xl text-bodydark mb-3"></i>
                        <p class="text-black font-medium mb-1">No users found</p>
                        <p class="text-sm text-bodydark">${data.message || 'Try a different search term'}</p>
                    </div>
                `;
            }
        })
        .catch(error => {
            console.error('Search error:', error);
            resultsContainer.innerHTML = `
                <div class="text-center py-12">
                    <i class="fas fa-exclamation-triangle text-4xl text-meta-1 mb-3"></i>
                    <p class="text-black font-medium mb-1">Error</p>
                    <p class="text-sm text-bodydark">An error occurred while searching. Please try again.</p>
                </div>
            `;
        })
        .finally(() => {
            searchButton.disabled = false;
            searchButton.innerHTML = '<i class="fas fa-search"></i>';
        });
}

// Select a user's vehicle
function selectUserVehicle(vehiclePass, user) {
    // Set the hidden input value
    document.getElementById('selectedPlateNumber').value = vehiclePass.plate_number;
    
    // Display the selected user and vehicle
    document.getElementById('selectedUserDisplay').innerHTML = `
        <div class="p-4 border-2 border-green-500 bg-green-50 rounded-lg">
            <div class="flex items-start justify-between mb-3">
                <div>
                    <p class="font-semibold text-black mb-1">Selected User</p>
                    <div class="font-medium text-black">${user.name}</div>
                    <div class="text-sm text-bodydark">${user.email}</div>
                    <div class="text-xs text-bodydark mt-1">
                        <i class="fas fa-id-badge mr-1"></i>${user.id_number}
                    </div>
                </div>
                <button type="button" 
                        onclick="clearUserSelection()"
                        class="text-meta-1 hover:text-meta-1/80 transition-colors">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            <div class="bg-white p-3 rounded border border-green-200 mt-3">
                <p class="text-xs font-medium text-bodydark mb-2">Selected Vehicle:</p>
                <div class="font-medium text-black">
                    ${vehiclePass.vehicle_make} ${vehiclePass.vehicle_model}
                    <span class="text-sm text-bodydark">(${vehiclePass.vehicle_year})</span>
                </div>
                <div class="text-sm text-bodydark mt-1">
                    <i class="fas fa-hashtag text-xs mr-1"></i>${vehiclePass.plate_number}
                    <span class="ml-3"><i class="fas fa-paint-brush text-xs mr-1"></i>${vehiclePass.vehicle_color}</span>
                </div>
                <div class="text-xs text-bodydark mt-1">
                    <i class="fas fa-id-card text-xs mr-1"></i>${vehiclePass.application_number}
                </div>
            </div>
        </div>
    `;
    document.getElementById('selectedUserDisplay').classList.remove('hidden');
    
    // Close modal
    closeUserSearchModal();
    
    // Validate form
    validateForm();
}

// Clear user selection
function clearUserSelection() {
    document.getElementById('selectedPlateNumber').value = '';
    document.getElementById('selectedUserDisplay').classList.add('hidden');
    document.getElementById('selectedUserDisplay').innerHTML = '';
    validateForm();
}

// Form validation
function validateForm() {
    const fromVehicle = document.querySelector('input[name="from_vehicle_pass_id"]:checked');
    const transferType = document.querySelector('input[name="transfer_type"]:checked');
    const submitButton = document.getElementById('submitButton');
    
    let isValid = false;
    
    if (fromVehicle && transferType) {
        if (transferType.value === 'own_vehicle') {
            const toVehicle = document.querySelector('input[name="to_vehicle_pass_id"]:checked');
            const reason = document.getElementById('transferReason').value.trim();
            isValid = toVehicle && reason;
        } else {
            const plateNumber = document.getElementById('selectedPlateNumber').value.trim();
            const reason = document.getElementById('transferReason').value.trim();
            isValid = plateNumber && reason;
        }
    }
    
    submitButton.disabled = !isValid;
}

// Add event listeners for validation
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('input[name="from_vehicle_pass_id"], input[name="to_vehicle_pass_id"]').forEach(input => {
        input.addEventListener('change', validateForm);
    });
    
    document.getElementById('transferReason')?.addEventListener('input', validateForm);
});

// ESC key to close modal
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeUserSearchModal();
    }
});

// Enter key to search in modal
document.getElementById('userSearchInput')?.addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
        e.preventDefault();
        searchUsers();
    }
});
</script>
<?= $this->endSection() ?>
