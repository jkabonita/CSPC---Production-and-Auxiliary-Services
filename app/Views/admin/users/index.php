<?= $this->extend('layouts/admin/skydash_admin_layout') ?>

<?= $this->section('page_title') ?><?= $title ?><?= $this->endSection() ?>

<?= $this->section('breadcrumb') ?>
<span class="breadcrumb-item">System Management</span>
<span class="breadcrumb-item active">GSU and Cashier</span>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="content-wrapper">
    <div class="row">
        <div class="col-md-12 grid-margin">
            <div class="row">
                <div class="col-12 col-xl-8 mb-4 mb-xl-0">
                    <h3 class="font-weight-bold">User Management</h3>
                    <h6 class="font-weight-normal mb-0">Manage GSU and Cashier user accounts</h6>
                </div>
                <div class="col-12 col-xl-4">
                    <div class="justify-content-end d-flex">
                        <div class="dropdown flex-md-grow-1 flex-xl-grow-0">
                            <button class="btn btn-sm btn-light bg-white dropdown-toggle" type="button" id="dropdownMenuDate2" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="true">
                                <i class="mdi mdi-calendar"></i> Actions
                            </button>
                            <div class="dropdown-menu dropdown-menu-right" aria-labelledby="dropdownMenuDate2">
                                <a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#addGSUModal"><i class="mdi mdi-account-plus"></i> Create GSU User</a>
                                <a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#addCashierModal"><i class="mdi mdi-account-plus"></i> Create Cashier</a>
                                <div class="dropdown-divider"></div>
                                <a class="dropdown-item" href="#" onclick="refreshStats()"><i class="mdi mdi-refresh"></i> Refresh Stats</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Statistics Cards -->
    <div class="row">
        <div class="col-md-6 grid-margin stretch-card">
            <div class="card tale-bg">
                <div class="card-body text-white">
                    <div class="d-flex">
                        <div class="flex-grow-1">
                            <p class="mb-2">GSU Users</p>
                            <h4 class="mb-2 font-weight-bold"><?= $active_gsu ?> / <?= $gsu_count ?></h4>
                            <p class="mb-0 text-white-50">Active / Total</p>
                        </div>
                        <div class="align-self-center">
                            <i class="mdi mdi-shield-account icon-lg text-white-50"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6 grid-margin stretch-card">
            <div class="card tale-bg">
                <div class="card-body text-white">
                    <div class="d-flex">
                        <div class="flex-grow-1">
                            <p class="mb-2">Cashiers</p>
                            <h4 class="mb-2 font-weight-bold"><?= $active_cashiers ?> / <?= $cashier_count ?></h4>
                            <p class="mb-0 text-white-50">Active / Total</p>
                        </div>
                        <div class="align-self-center">
                            <i class="mdi mdi-cash-register icon-lg text-white-50"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- GSU Users Section -->
    <div class="row">
        <div class="col-md-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h4 class="card-title mb-0">GSU Users</h4>
                        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addGSUModal">
                            <i class="mdi mdi-plus"></i> Add GSU User
                        </button>
                    </div>
                    
                    <?php if(empty($gsu_users)): ?>
                        <div class="text-center py-4">
                            <i class="mdi mdi-account-off icon-lg text-muted"></i>
                            <p class="text-muted mt-2">No GSU users found</p>
                            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addGSUModal">
                                <i class="mdi mdi-plus"></i> Create First GSU User
                            </button>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover table-sm">
                                <thead>
                                    <tr>
                                        <th>Username</th>
                                        <th>Full Name</th>
                                        <th>Email</th>
                                        <th>Access Level</th>
                                        <th>Last Login</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($gsu_users as $user): ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <span class="badge bg-secondary me-2">#<?= $user['id'] ?></span>
                                                    <i class="mdi mdi-shield-account text-primary me-2"></i>
                                                    <strong><?= esc($user['username']) ?></strong>
                                                </div>
                                            </td>
                                            <td><?= esc($user['full_name']) ?></td>
                                            <td><small><?= esc($user['email']) ?></small></td>
                                            <td>
                                                <?php if ($user['access_level'] === 'full'): ?>
                                                    <span class="badge bg-success">Full</span>
                                                <?php else: ?>
                                                    <span class="badge bg-warning">Partial</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if($user['last_login']): ?>
                                                    <small class="text-muted">
                                                        <?= date('M j, Y g:i A', strtotime($user['last_login'])) ?>
                                                    </small>
                                                <?php else: ?>
                                                    <small class="text-muted">Never</small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm float-end" role="group">
                                                    <button type="button" 
                                                            class="btn btn-outline-primary" 
                                                            onclick="editGSUUser(<?= $user['id'] ?>, '<?= esc($user['username']) ?>', '<?= esc($user['full_name']) ?>', '<?= esc($user['email']) ?>', '<?= $user['access_level'] ?>')" 
                                                            title="Edit User">
                                                        <i class="mdi mdi-pencil"></i>
                                                    </button>
                                                    <button type="button" 
                                                            class="btn btn-outline-danger" 
                                                            onclick="deleteUser(<?= $user['id'] ?>, 'gsu', '<?= esc($user['username']) ?>')" 
                                                            title="Delete User">
                                                        <i class="mdi mdi-delete"></i>
                                                    </button>
                                                </div>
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
    </div>
    
    <!-- Cashiers Section -->
    <div class="row">
        <div class="col-md-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h4 class="card-title mb-0">Cashiers</h4>
                        <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#addCashierModal">
                            <i class="mdi mdi-plus"></i> Add Cashier
                        </button>
                    </div>
                    
                    <?php if(empty($cashiers)): ?>
                        <div class="text-center py-4">
                            <i class="mdi mdi-cash-register icon-lg text-muted"></i>
                            <p class="text-muted mt-2">No cashiers found</p>
                            <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#addCashierModal">
                                <i class="mdi mdi-plus"></i> Create First Cashier
                            </button>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover table-sm">
                                <thead>
                                    <tr>
                                        <th>Username</th>
                                        <th>Full Name</th>
                                        <th>Email</th>
                                        <th>Last Login</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($cashiers as $cashier): ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <span class="badge bg-secondary me-2">#<?= $cashier['id'] ?></span>
                                                    <i class="mdi mdi-cash-register text-success me-2"></i>
                                                    <strong><?= esc($cashier['username']) ?></strong>
                                                </div>
                                            </td>
                                            <td><?= esc($cashier['full_name']) ?></td>
                                            <td><small><?= esc($cashier['email']) ?></small></td>
                                            <td>
                                                <?php if($cashier['last_login']): ?>
                                                    <small class="text-muted">
                                                        <?= date('M j, Y g:i A', strtotime($cashier['last_login'])) ?>
                                                    </small>
                                                <?php else: ?>
                                                    <small class="text-muted">Never</small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm float-end" role="group">
                                                    <button type="button" 
                                                            class="btn btn-outline-primary" 
                                                            onclick="editCashier(<?= $cashier['id'] ?>, '<?= esc($cashier['username']) ?>', '<?= esc($cashier['full_name']) ?>', '<?= esc($cashier['email']) ?>')" 
                                                            title="Edit Cashier">
                                                        <i class="mdi mdi-pencil"></i>
                                                    </button>
                                                    <button type="button" 
                                                            class="btn btn-outline-danger" 
                                                            onclick="deleteUser(<?= $cashier['id'] ?>, 'cashier', '<?= esc($cashier['username']) ?>')" 
                                                            title="Delete Cashier">
                                                        <i class="mdi mdi-delete"></i>
                                                    </button>
                                                </div>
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
    </div>
</div>

<!-- Edit Cashier Modal -->
<div class="modal fade" id="editCashierModal" tabindex="-1" aria-labelledby="editCashierModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editCashierModalLabel">
                    <i class="mdi mdi-cash-register text-success"></i> Edit Cashier
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editCashierForm" action="<?= base_url('admin/users/update-cashier-modal') ?>" method="POST">
                <input type="hidden" id="edit_cashier_id" name="user_id">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="edit_cashier_username" class="form-label">Username <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="edit_cashier_username" name="username" required
                               placeholder="Enter username" autocomplete="off">
                        <div class="form-text">Username must be unique and contain only letters, numbers, and underscores.</div>
                    </div>
                    <div class="mb-3">
                        <label for="edit_cashier_full_name" class="form-label">Full Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="edit_cashier_full_name" name="full_name" required
                               placeholder="Enter full name">
                    </div>
                    <div class="mb-3">
                        <label for="edit_cashier_email" class="form-label">Email <span class="text-danger">*</span></label>
                        <input type="email" class="form-control" id="edit_cashier_email" name="email" required
                               placeholder="Enter email address">
                    </div>
                    <div class="alert alert-warning d-flex align-items-center" role="alert">
                        <i class="mdi mdi-information me-2"></i>
                        <div>
                            <strong>Note:</strong> To change the password, leave the fields empty. Only fill them if you want to update the password.
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="edit_cashier_password" class="form-label">New Password (optional)</label>
                        <div class="input-group">
                            <input type="password" class="form-control" id="edit_cashier_password" name="password"
                                   placeholder="Leave empty to keep current password" autocomplete="new-password">
                            <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('edit_cashier_password')">
                                <i class="mdi mdi-eye" id="edit_cashier_password_icon"></i>
                            </button>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="edit_cashier_password_confirm" class="form-label">Confirm New Password</label>
                        <div class="input-group">
                            <input type="password" class="form-control" id="edit_cashier_password_confirm" name="password_confirm"
                                   placeholder="Confirm new password" autocomplete="new-password">
                            <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('edit_cashier_password_confirm')">
                                <i class="mdi mdi-eye" id="edit_cashier_password_confirm_icon"></i>
                            </button>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="mdi mdi-close"></i> Cancel
                    </button>
                    <button type="submit" class="btn btn-success" id="editCashierBtn">
                        <i class="mdi mdi-check"></i> Update Cashier
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit GSU User Modal -->
<div class="modal fade" id="editGSUModal" tabindex="-1" aria-labelledby="editGSUModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editGSUModalLabel">
                    <i class="mdi mdi-shield-account text-primary"></i> Edit GSU User
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editGSUForm" action="<?= base_url('admin/users/update-gsu-modal') ?>" method="POST">
                <input type="hidden" id="edit_gsu_id" name="user_id">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="edit_gsu_username" class="form-label">Username <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="edit_gsu_username" name="username" required
                               placeholder="Enter username" autocomplete="off">
                        <div class="form-text">Username must be unique and contain only letters, numbers, and underscores.</div>
                    </div>
                    <div class="mb-3">
                        <label for="edit_gsu_full_name" class="form-label">Full Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="edit_gsu_full_name" name="full_name" required
                               placeholder="Enter full name">
                    </div>
                    <div class="mb-3">
                        <label for="edit_gsu_email" class="form-label">Email <span class="text-danger">*</span></label>
                        <input type="email" class="form-control" id="edit_gsu_email" name="email" required
                               placeholder="Enter email address">
                    </div>
                    <div class="mb-3">
                        <label for="edit_gsu_access_level" class="form-label">Access Level <span class="text-danger">*</span></label>
                        <select class="form-select" id="edit_gsu_access_level" name="access_level" required>
                            <option value="full">Full Access - Complete GSU portal access</option>
                            <option value="partial">Partial Access - Approved applications only</option>
                        </select>
                        <div class="form-text">
                            <strong>Full Access:</strong> Complete access to all GSU portal features including pending, approved, cancelled applications.<br>
                            <strong>Partial Access:</strong> Limited access - can only view approved vehicle pass applications.
                        </div>
                    </div>
                    <div class="alert alert-warning d-flex align-items-center" role="alert">
                        <i class="mdi mdi-information me-2"></i>
                        <div>
                            <strong>Note:</strong> To change the password, leave the fields empty. Only fill them if you want to update the password.
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="edit_gsu_password" class="form-label">New Password (optional)</label>
                        <div class="input-group">
                            <input type="password" class="form-control" id="edit_gsu_password" name="password"
                                   placeholder="Leave empty to keep current password" autocomplete="new-password">
                            <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('edit_gsu_password')">
                                <i class="mdi mdi-eye" id="edit_gsu_password_icon"></i>
                            </button>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="edit_gsu_password_confirm" class="form-label">Confirm New Password</label>
                        <div class="input-group">
                            <input type="password" class="form-control" id="edit_gsu_password_confirm" name="password_confirm"
                                   placeholder="Confirm new password" autocomplete="new-password">
                            <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('edit_gsu_password_confirm')">
                                <i class="mdi mdi-eye" id="edit_gsu_password_confirm_icon"></i>
                            </button>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="mdi mdi-close"></i> Cancel
                    </button>
                    <button type="submit" class="btn btn-primary" id="editGSUBtn">
                        <i class="mdi mdi-check"></i> Update GSU User
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Add GSU User Modal -->
<div class="modal fade" id="addGSUModal" tabindex="-1" aria-labelledby="addGSUModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addGSUModalLabel">
                    <i class="mdi mdi-shield-account text-primary"></i> Add New GSU User
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="addGSUForm" action="<?= base_url('admin/users/create-gsu') ?>" method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="gsu_username" class="form-label">Username <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="gsu_username" name="username" required
                               placeholder="Enter username" autocomplete="off">
                        <div class="form-text">Username must be unique and contain only letters, numbers, and underscores.</div>
                    </div>
                    <div class="mb-3">
                        <label for="gsu_email" class="form-label">Email <span class="text-danger">*</span></label>
                        <input type="email" class="form-control" id="gsu_email" name="email" required
                               placeholder="Enter email address (e.g., user@gmail.com)" autocomplete="off">
                        <div class="form-text">This email will be used for password recovery.</div>
                    </div>
                    <div class="mb-3">
                        <label for="gsu_password" class="form-label">Password <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="password" class="form-control" id="gsu_password" name="password" required
                                   placeholder="Enter password" autocomplete="new-password">
                            <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('gsu_password')">
                                <i class="mdi mdi-eye" id="gsu_password_icon"></i>
                            </button>
                        </div>
                        <div class="form-text">Password must be at least 8 characters long.</div>
                    </div>
                    <div class="mb-3">
                        <label for="gsu_password_confirm" class="form-label">Confirm Password <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="password" class="form-control" id="gsu_password_confirm" name="password_confirm" required
                                   placeholder="Confirm password" autocomplete="new-password">
                            <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('gsu_password_confirm')">
                                <i class="mdi mdi-eye" id="gsu_password_confirm_icon"></i>
                            </button>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="gsu_access_level" class="form-label">Access Level <span class="text-danger">*</span></label>
                        <select class="form-select" id="gsu_access_level" name="access_level" required>
                            <option value="full" selected>Full Access - Complete GSU portal access</option>
                            <option value="partial">Partial Access - Approved applications only</option>
                        </select>
                        <div class="form-text">
                            <strong>Full Access:</strong> Complete access to all GSU portal features including pending, approved, cancelled applications.<br>
                            <strong>Partial Access:</strong> Limited access - can only view approved vehicle pass applications.
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="mdi mdi-close"></i> Cancel
                    </button>
                    <button type="submit" class="btn btn-primary" id="addGSUBtn">
                        <i class="mdi mdi-check"></i> Create GSU User
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Add Cashier Modal -->
<div class="modal fade" id="addCashierModal" tabindex="-1" aria-labelledby="addCashierModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addCashierModalLabel">
                    <i class="mdi mdi-cash-register text-success"></i> Add New Cashier
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="addCashierForm" action="<?= base_url('admin/users/create-cashier') ?>" method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="cashier_username" class="form-label">Username <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="cashier_username" name="username" required
                               placeholder="Enter username" autocomplete="off">
                        <div class="form-text">Username must be unique and contain only letters, numbers, and underscores.</div>
                    </div>
                    <div class="mb-3">
                        <label for="cashier_email" class="form-label">Email <span class="text-danger">*</span></label>
                        <input type="email" class="form-control" id="cashier_email" name="email" required
                               placeholder="Enter email address (e.g., user@gmail.com)" autocomplete="off">
                        <div class="form-text">This email will be used for password recovery.</div>
                    </div>
                    <div class="mb-3">
                        <label for="cashier_password" class="form-label">Password <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="password" class="form-control" id="cashier_password" name="password" required
                                   placeholder="Enter password" autocomplete="new-password">
                            <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('cashier_password')">
                                <i class="mdi mdi-eye" id="cashier_password_icon"></i>
                            </button>
                        </div>
                        <div class="form-text">Password must be at least 8 characters long.</div>
                    </div>
                    <div class="mb-3">
                        <label for="cashier_password_confirm" class="form-label">Confirm Password <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="password" class="form-control" id="cashier_password_confirm" name="password_confirm" required
                                   placeholder="Confirm password" autocomplete="new-password">
                            <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('cashier_password_confirm')">
                                <i class="mdi mdi-eye" id="cashier_password_confirm_icon"></i>
                            </button>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="mdi mdi-close"></i> Cancel
                    </button>
                    <button type="submit" class="btn btn-success" id="addCashierBtn">
                        <i class="mdi mdi-check"></i> Create Cashier
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Wait for libraries to load
(function() {
    function showMessage(message, type) {
        // Try to use toastr if available, otherwise use alert
        if (typeof toastr !== 'undefined') {
            toastr[type](message);
        } else {
            alert(message);
        }
    }
    
    function initPage() {
        // Flash messages
        <?php if(session()->getFlashdata('success')): ?>
            showMessage('<?= addslashes(session()->getFlashdata('success')) ?>', 'success');
        <?php endif; ?>

        <?php if(session()->getFlashdata('error')): ?>
            showMessage('<?= addslashes(session()->getFlashdata('error')) ?>', 'error');
        <?php endif; ?>

        <?php if(session()->getFlashdata('errors')): ?>
            <?php foreach(session()->getFlashdata('errors') as $error): ?>
                showMessage('<?= addslashes($error) ?>', 'error');
            <?php endforeach; ?>
        <?php endif; ?>
        
        // Initialize event handlers
        if (typeof $ !== 'undefined') {
            $('#addGSUForm').on('submit', handleGSUSubmit);
            $('#addCashierForm').on('submit', handleCashierSubmit);
            $('#editGSUForm').on('submit', handleEditGSUSubmit);
            $('#editCashierForm').on('submit', handleEditCashierSubmit);
            $('#addGSUModal, #addCashierModal, #editGSUModal, #editCashierModal').on('hidden.bs.modal', resetModal);
        }
    }
    
    // Store showMessage globally
    window.showMessage = showMessage;
    
    // Try to initialize immediately, or wait for DOMContentLoaded
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(initPage, 100);
        });
    } else {
        setTimeout(initPage, 100);
    }
})();

function togglePassword(fieldId) {
    const field = document.getElementById(fieldId);
    const icon = document.getElementById(fieldId + '_icon');
    
    if (field.type === 'password') {
        field.type = 'text';
        icon.classList.remove('mdi-eye');
        icon.classList.add('mdi-eye-off');
    } else {
        field.type = 'password';
        icon.classList.remove('mdi-eye-off');
        icon.classList.add('mdi-eye');
    }
}

function handleGSUSubmit(e) {
    e.preventDefault();
    
    const password = $('#gsu_password').val();
    const confirmPassword = $('#gsu_password_confirm').val();
    
    if (password !== confirmPassword) {
        showMessage('Passwords do not match', 'error');
        return;
    }
    
    if (password.length < 8) {
        showMessage('Password must be at least 8 characters long', 'error');
        return;
    }
    
    const formData = $(this).serialize();
    const submitBtn = $('#addGSUBtn');
    const originalText = submitBtn.html();
    
    submitBtn.prop('disabled', true).html('<i class="mdi mdi-loading mdi-spin"></i> Creating...');
    
    $.ajax({
        url: $(this).attr('action'),
        method: 'POST',
        data: formData,
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                showMessage(response.message, 'success');
                $('#addGSUModal').modal('hide');
                $('#addGSUForm')[0].reset();
                setTimeout(() => window.location.reload(), 1500);
            } else {
                showMessage(response.error || 'Failed to create GSU user', 'error');
            }
        },
        error: function(xhr, status, error) {
            console.error('Error creating GSU user:', error);
            showMessage('Failed to create GSU user. Please try again.', 'error');
        },
        complete: function() {
            submitBtn.prop('disabled', false).html(originalText);
        }
    });
}

function handleCashierSubmit(e) {
    e.preventDefault();
    
    const password = $('#cashier_password').val();
    const confirmPassword = $('#cashier_password_confirm').val();
    
    if (password !== confirmPassword) {
        showMessage('Passwords do not match', 'error');
        return;
    }
    
    if (password.length < 8) {
        showMessage('Password must be at least 8 characters long', 'error');
        return;
    }
    
    const formData = $(this).serialize();
    const submitBtn = $('#addCashierBtn');
    const originalText = submitBtn.html();
    
    submitBtn.prop('disabled', true).html('<i class="mdi mdi-loading mdi-spin"></i> Creating...');
    
    $.ajax({
        url: $(this).attr('action'),
        method: 'POST',
        data: formData,
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                showMessage(response.message, 'success');
                $('#addCashierModal').modal('hide');
                $('#addCashierForm')[0].reset();
                setTimeout(() => window.location.reload(), 1500);
            } else {
                showMessage(response.error || 'Failed to create Cashier', 'error');
            }
        },
        error: function(xhr, status, error) {
            console.error('Error creating Cashier:', error);
            showMessage('Failed to create Cashier. Please try again.', 'error');
        },
        complete: function() {
            submitBtn.prop('disabled', false).html(originalText);
        }
    });
}

function resetModal() {
    $(this).find('form')[0].reset();
    $(this).find('.btn[type="submit"]').prop('disabled', false);
    $(this).find('input[type="text"][id*="password"]').each(function() {
        $(this).attr('type', 'password');
        const icon = $(this).siblings('.btn').find('i');
        icon.removeClass('mdi-eye-off').addClass('mdi-eye');
    });
}

function deleteUser(userId, userType, username) {
    if (!confirm(`Are you sure you want to delete the ${userType.toUpperCase()} user "${username}"?\n\nThis action cannot be undone.`)) {
        return;
    }
    
    $.ajax({
        url: '<?= base_url('admin/users/delete') ?>',
        method: 'POST',
        dataType: 'json',
        data: {
            user_id: userId,
            user_type: userType
        },
        success: function(response) {
            if (response.success) {
                showMessage(response.message, 'success');
                // Reload page after short delay to show success message
                setTimeout(function() {
                    window.location.reload();
                }, 1000);
            } else {
                showMessage(response.error || 'Failed to delete user', 'error');
            }
        },
        error: function(xhr, status, error) {
            console.error('Error deleting user:', error);
            let errorMessage = 'Failed to delete user. Please try again.';
            
            // Parse error response if available
            if (xhr.responseJSON && xhr.responseJSON.error) {
                errorMessage = xhr.responseJSON.error;
            }
            
            showMessage(errorMessage, 'error');
        }
    });
}

function refreshStats() {
    $.ajax({
        url: '<?= base_url('admin/users/stats') ?>',
        method: 'GET',
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                $('.card.tale-bg').first().find('h4').text(`${response.stats.gsu_active} / ${response.stats.gsu_total}`);
                $('.card.tale-bg').last().find('h4').text(`${response.stats.cashier_active} / ${response.stats.cashier_total}`);
            }
        },
        error: function(xhr, status, error) {
            console.error('Error refreshing stats:', error);
        }
    });
}

function handleEditGSUSubmit(e) {
    e.preventDefault();
    
    const password = $('#edit_gsu_password').val();
    const confirmPassword = $('#edit_gsu_password_confirm').val();
    
    // Only validate passwords if they're provided
    if (password || confirmPassword) {
        if (password !== confirmPassword) {
            showMessage('Passwords do not match', 'error');
            return;
        }
        
        if (password.length < 8) {
            showMessage('Password must be at least 8 characters long', 'error');
            return;
        }
    }
    
    const formData = $(this).serialize();
    const submitBtn = $('#editGSUBtn');
    const originalText = submitBtn.html();
    
    submitBtn.prop('disabled', true).html('<i class="mdi mdi-loading mdi-spin"></i> Updating...');
    
    $.ajax({
        url: $(this).attr('action'),
        method: 'POST',
        data: formData,
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                showMessage(response.message, 'success');
                $('#editGSUModal').modal('hide');
                $('#editGSUForm')[0].reset();
                setTimeout(() => window.location.reload(), 1500);
            } else {
                showMessage(response.error || 'Failed to update GSU user', 'error');
            }
        },
        error: function(xhr, status, error) {
            console.error('Error updating GSU user:', error);
            showMessage('Failed to update GSU user. Please try again.', 'error');
        },
        complete: function() {
            submitBtn.prop('disabled', false).html(originalText);
        }
    });
}

function editGSUUser(userId, username, fullName, email, accessLevel) {
    // Populate the edit form with current values
    $('#edit_gsu_id').val(userId);
    $('#edit_gsu_username').val(username);
    $('#edit_gsu_full_name').val(fullName);
    $('#edit_gsu_email').val(email);
    $('#edit_gsu_access_level').val(accessLevel);
    
    // Clear password fields
    $('#edit_gsu_password').val('');
    $('#edit_gsu_password_confirm').val('');
    
    // Show the modal
    $('#editGSUModal').modal('show');
}

function editCashier(userId, username, fullName, email) {
    // Populate the edit form with current values
    $('#edit_cashier_id').val(userId);
    $('#edit_cashier_username').val(username);
    $('#edit_cashier_full_name').val(fullName);
    $('#edit_cashier_email').val(email);
    
    // Clear password fields
    $('#edit_cashier_password').val('');
    $('#edit_cashier_password_confirm').val('');
    
    // Show the modal
    $('#editCashierModal').modal('show');
}

function handleEditCashierSubmit(e) {
    e.preventDefault();
    
    const password = $('#edit_cashier_password').val();
    const confirmPassword = $('#edit_cashier_password_confirm').val();
    
    // Only validate passwords if they're provided
    if (password || confirmPassword) {
        if (password !== confirmPassword) {
            showMessage('Passwords do not match', 'error');
            return;
        }
        
        if (password.length < 8) {
            showMessage('Password must be at least 8 characters long', 'error');
            return;
        }
    }
    
    const formData = $(this).serialize();
    const submitBtn = $('#editCashierBtn');
    const originalText = submitBtn.html();
    
    submitBtn.prop('disabled', true).html('<i class="mdi mdi-loading mdi-spin"></i> Updating...');
    
    $.ajax({
        url: $(this).attr('action'),
        method: 'POST',
        data: formData,
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                showMessage(response.message, 'success');
                $('#editCashierModal').modal('hide');
                $('#editCashierForm')[0].reset();
                setTimeout(() => window.location.reload(), 1500);
            } else {
                showMessage(response.error || 'Failed to update Cashier', 'error');
            }
        },
        error: function(xhr, status, error) {
            console.error('Error updating Cashier:', error);
            showMessage('Failed to update Cashier. Please try again.', 'error');
        },
        complete: function() {
            submitBtn.prop('disabled', false).html(originalText);
        }
    });
}
</script>
<?= $this->endSection() ?>
