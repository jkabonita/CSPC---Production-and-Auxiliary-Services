<?= $this->extend('layouts/admin/skydash_admin_layout') ?>

<?= $this->section('page_title') ?>Member Management<?= $this->endSection() ?>

<?= $this->section('page_styles') ?>
<style>
/* Clickable row styles */
.clickable-row {
    transition: background-color 0.2s ease;
}

.clickable-row:hover {
    background-color: rgba(0, 123, 255, 0.1) !important;
}

.clickable-row td {
    vertical-align: middle;
}
</style>
<?= $this->endSection() ?>

<?= $this->section('breadcrumb') ?>
<li class="breadcrumb-item active">Member Management</li>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<!-- Enhanced Member Management with Skydash UI -->
<div class="row">
    <div class="col-md-12 grid-margin">
        <!-- Page Header Card -->
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h4 class="card-title mb-0">Member Management</h4>
                        <p class="text-muted mt-1">Manage member accounts and monitor activity</p>
                    </div>
                    <div class="d-flex gap-2">
                      
                        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="exportMembers()">
                            <i class="mdi mdi-download"></i> Export
                        </button>
                     
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Edit Member Modal - Compact Design -->
<div class="modal fade" id="editStudentModal" tabindex="-1" role="dialog" aria-labelledby="editStudentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-warning text-white py-2">
                <h6 class="modal-title mb-0"><i class="mdi mdi-account-edit"></i> Edit Member</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <form id="editStudentForm">
                <div class="modal-body p-2">
                    <div class="row">
                        <div class="col-md-6 mb-2">
                            <label for="edit_name" class="form-label small">Full Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control form-control-sm" id="edit_name" name="name" required>
                        </div>
                        <div class="col-md-6 mb-2">
                            <label for="edit_email" class="form-label small">Email <span class="text-muted">(Read-only)</span></label>
                            <input type="email" class="form-control form-control-sm" id="edit_email" name="email" readonly>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-2">
                            <label for="edit_phone" class="form-label small">Phone</label>
                            <input type="text" class="form-control form-control-sm" id="edit_phone" name="phone" placeholder="+63 900 000 0000">
                        </div>
                        <div class="col-md-6 mb-2">
                            <label for="edit_student_id_number" class="form-label small">Member ID</label>
                            <input type="text" class="form-control form-control-sm" id="edit_student_id_number" name="student_id_number" placeholder="e.g., 221001064" maxlength="50">
                            <div id="student_id_number_feedback" class="mt-1" style="display: none;"></div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-2">
                            <label for="edit_date_of_birth" class="form-label small">Date of Birth</label>
                            <input type="date" class="form-control form-control-sm" id="edit_date_of_birth" name="date_of_birth">
                        </div>
                        <div class="col-md-6 mb-2">
                            <label for="edit_college" class="form-label small">College</label>
                            <select class="form-control form-control-sm" id="edit_college" name="college">
                                <option value="">Select College</option>
                                <option value="CCS">CCS</option>
                                <option value="CEA">CEA</option>
                                <option value="CTHBM">CTHBM</option>
                                <option value="CAS">CAS</option>
                                <option value="CHS">CHS</option>
                                <option value="CTDE">CTDE</option>
                                <option value="BUHI">CSPC - Buhi</option>
                                <option value="GRAD">Graduate School</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-2">
                        <label for="edit_address" class="form-label small">Address</label>
                        <textarea class="form-control form-control-sm" id="edit_address" name="address" rows="2"></textarea>
                    </div>
                    <div class="mb-2">
                        <label for="edit_bio" class="form-label small">Bio</label>
                        <textarea class="form-control form-control-sm" id="edit_bio" name="bio" rows="2"></textarea>
                    </div>
                </div>
                
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">
                        <i class="mdi mdi-close"></i> Cancel
                    </button>
                    <button type="submit" class="btn btn-sm btn-warning" id="saveStudentBtn">
                        <i class="mdi mdi-check"></i> Save
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Member Statistics Cards -->
<div class="row">
    <div class="col-xl-3 col-sm-6 grid-margin stretch-card">
        <div class="card">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="mb-1">Total Members</h6>
                        <h3 class="text-primary mb-0" id="total-students">0</h3>
                        <p class="text-muted mb-0">Registered</p>
                    </div>
                    <div class="icon icon-box-primary">
                        <span class="mdi mdi-account-group icon-item"></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-sm-6 grid-margin stretch-card">
        <div class="card">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="mb-1">Active Members</h6>
                        <h3 class="text-success mb-0" id="active-students">0</h3>
                        <p class="text-muted mb-0">Active now</p>
                    </div>
                    <div class="icon icon-box-success">
                        <span class="mdi mdi-account-check icon-item"></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-sm-6 grid-margin stretch-card">
        <div class="card">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="mb-1">New This Month</h6>
                        <h3 class="text-warning mb-0" id="new-students-month">0</h3>
                        <p class="text-muted mb-0">Registered</p>
                    </div>
                    <div class="icon icon-box-warning">
                        <span class="mdi mdi-account-plus icon-item"></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-sm-6 grid-margin stretch-card">
        <div class="card">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="mb-1">Total Orders</h6>
                        <h3 class="text-info mb-0" id="student-orders">0</h3>
                        <p class="text-muted mb-0">Member purchases</p>
                    </div>
                    <div class="icon icon-box-info">
                        <span class="mdi mdi-cart icon-item"></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12 grid-margin">
        <!-- Filters Card -->
        <div class="card">
            <div class="card-body">
                <div class="row align-items-end">
                    <div class="col-md-3">
                        <div class="form-group">
                            <label class="form-label">Date From</label>
                            <input type="date" class="form-control" id="date-from">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label class="form-label">Date To</label>
                            <input type="date" class="form-control" id="date-to">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label class="form-label">Search Members</label>
                            <input type="text" class="form-control" id="search-input" placeholder="Search by name, email, ID, or course...">
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group d-flex gap-2">
                            <button type="button" class="btn btn-secondary btn-sm" onclick="clearFilters()" title="Clear all filters">
                                <i class="mdi mdi-filter-remove"></i> Clear
                            </button>
                            <button type="button" class="btn btn-primary btn-sm" onclick="refreshTable()" title="Refresh table">
                                <i class="mdi mdi-refresh"></i> Refresh
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
        <div class="col-md-12 grid-margin stretch-card">
        <!-- Members Table Card -->
        <div class="card">
            <div class="card-body">
                <h4 class="card-title">Members</h4>
                
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>
                                    <div class="form-check form-check-muted m-0">
                                        <label class="form-check-label">
                                            <input type="checkbox" class="form-check-input" id="select-all">
                                            <i class="input-helper"></i>
                                        </label>
                                    </div>
                                </th>
                                <th>Member</th>
                                <th>ID Number</th>
                                <th>Contact Info</th>
                                <th>College</th>
                                <th>Last Activity</th>
                                <th>Orders</th>
                                <th>Total Spent</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="students-tbody">
                            <tr>
                                <td colspan="9" class="text-center py-5">
                                    <div class="d-flex flex-column align-items-center">
                                        <div class="spinner-border text-primary mb-3" role="status">
                                            <span class="sr-only">Loading...</span>
                                        </div>
                                        <p class="text-muted font-weight-medium">Loading members...</p>
                                        <p class="text-muted small">Please wait while we fetch the latest data</p>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                
                <!-- Pagination -->
                <div class="d-flex justify-content-between align-items-center mt-3">
                    <div class="text-muted small">
                        Showing <span id="showing-from">0</span> to <span id="showing-to">0</span> of <span id="total-records">0</span> members
                    </div>
                    <div class="btn-group" role="group" id="pagination-controls">
                        <!-- Pagination buttons will be inserted here -->
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Member Details Modal - Compact Design -->
<div class="modal fade" id="studentDetailsModal" tabindex="-1" role="dialog" aria-labelledby="studentDetailsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white py-2">
                <h6 class="modal-title mb-0"><i class="mdi mdi-account"></i> Member Details</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <div class="modal-body p-2" style="max-height: 75vh; overflow-y: auto;">
                <div id="student-details-content">
                    <div class="d-flex justify-content-center align-items-center py-3">
                        <div class="text-center">
                            <div class="spinner-border spinner-border-sm text-primary mb-2" role="status">
                                <span class="sr-only">Loading...</span>
                            </div>
                            <p class="text-muted small mb-0">Loading...</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">
                    <i class="mdi mdi-close"></i> Close
                </button>
                <button type="button" class="btn btn-sm btn-primary" id="edit-student">
                    <i class="mdi mdi-pencil"></i> Edit
                </button>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('page_scripts') ?>
<script>
// Enhanced Member Management with Skydash UI integration
console.log('👥 Member Management with Skydash UI loaded');

// Define base URL for use in JavaScript
const BASE_URL = '<?= base_url() ?>';
const PLACEHOLDER_IMG = BASE_URL + 'assets/images/faces/default-avatar.png';

let currentPage = 1;
let totalPages = 1;
let isLoading = false;

document.addEventListener('DOMContentLoaded', function() {
    console.log('🚀 Member Management initialized');
    loadStudents();
    loadStudentStats();
    setupEventListeners();
    
    // Auto-refresh every 60 seconds
    setInterval(loadStudents, 60000);
});

function setupEventListeners() {
    // Filter events
    document.getElementById('date-from').addEventListener('change', function() {
        console.log('📅 Date from filter changed:', this.value);
        currentPage = 1;
        loadStudents();
        updateFilterBadge();
    });
    
    document.getElementById('date-to').addEventListener('change', function() {
        console.log('📅 Date to filter changed:', this.value);
        currentPage = 1;
        loadStudents();
        updateFilterBadge();
    });
    
    // Search with debounce
    let searchTimeout;
    document.getElementById('search-input').addEventListener('input', function() {
        console.log('🔍 Search input changed:', this.value);
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => {
            currentPage = 1;
            loadStudents();
            updateFilterBadge();
        }, 500);
    });
    
    // Select all checkbox
    document.getElementById('select-all').addEventListener('change', function() {
        const checkboxes = document.querySelectorAll('#students-tbody input[type="checkbox"]');
        checkboxes.forEach(checkbox => {
            checkbox.checked = this.checked;
        });
    });
}

// Setup clickable rows
function setupClickableRows() {
    const rows = document.querySelectorAll('#students-tbody tr.clickable-row');
    rows.forEach(row => {
        row.addEventListener('click', function(e) {
            // Don't trigger if clicking on checkbox, buttons, or action column
            if (e.target.closest('input[type="checkbox"], button, .btn-group')) {
                return;
            }
            const studentId = this.dataset.studentId;
            if (studentId) {
                viewStudent(studentId);
            }
        });
    });
}

function updateFilterBadge() {
    let activeFilters = 0;
    
    if (document.getElementById('date-from').value) activeFilters++;
    if (document.getElementById('date-to').value) activeFilters++;
    if (document.getElementById('search-input').value.trim()) activeFilters++;
    
    console.log('🏷️ Active filters:', activeFilters);
}

function loadStudents(page = 1) {
    if (isLoading) return;
    isLoading = true;
    
    // Update current page BEFORE making the request
    currentPage = page;
    console.log('📄 Loading page:', currentPage);
    
    const dateFrom = document.getElementById('date-from').value;
    const dateTo = document.getElementById('date-to').value;
    const search = document.getElementById('search-input').value;
    
    const requestData = {
        page: currentPage,
        date_from: dateFrom,
        date_to: dateTo,
        search: search,
        _t: Date.now() // Cache busting parameter
    };
    
    fetch(BASE_URL + 'admin/students/data', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': window.APP_CONFIG?.csrfToken || ''
        },
        body: JSON.stringify(requestData)
    })
    .then(response => response.json())
    .then(data => {
        console.log('Students API Response:', data);
        if (data.success) {
            renderStudentsTable(data.students);
            updatePagination(data.pagination);
        } else {
            showStudentsError('Error loading students: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error loading students:', error);
        showStudentsError('Error loading students. Please try again.');
    })
    .finally(() => {
        isLoading = false;
    });
}

function renderStudentsTable(students) {
    const tbody = document.getElementById('students-tbody');
    
    if (students.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="9" class="text-center py-5">
                    <div class="d-flex flex-column align-items-center">
                        <div class="bg-light rounded-circle d-flex align-items-center justify-content-center mb-3" style="width: 64px; height: 64px;">
                            <i class="mdi mdi-account-group text-muted" style="font-size: 32px;"></i>
                        </div>
                        <p class="text-muted font-weight-medium">No students found</p>
                        <p class="text-muted small">Try adjusting your filters or search terms</p>
                    </div>
                </td>
            </tr>
        `;
        return;
    }
    
    console.log('Rendering students:', students);
    
    let html = '';
    students.forEach(student => {
        html += `
            <tr class="hover-row clickable-row" data-student-id="${student.id}" style="cursor: pointer;">
                <td onclick="event.stopPropagation();">
                    <div class="form-check form-check-muted m-0">
                        <label class="form-check-label">
                            <input type="checkbox" value="${student.id}" class="form-check-input">
                            <i class="input-helper"></i>
                        </label>
                    </div>
                </td>
                <td>
                    <div class="d-flex align-items-center">
                        <img src="${student.photo_url || PLACEHOLDER_IMG}" alt="" 
                             class="me-3" style="width: 40px; height: 40px; border-radius: 50%; object-fit: cover;" 
                             onerror="this.onerror=null; this.src=PLACEHOLDER_IMG;">
                        <div>
                            <div class="font-weight-medium text-dark">${student.name}</div>
                            <div class="small text-muted">${student.course || student.program || ''}</div>
                        </div>
                    </div>
                </td>
                <td>
                    <div>
                        <div class="font-weight-medium text-dark">${student.student_id || 'Not set'}</div>
                        <div class="small text-muted">${student.year_level || student.college || ''}</div>
                    </div>
                </td>
                <td>
                    <div>
                        <div class="small"><i class="mdi mdi-email-outline me-1"></i>${student.email}</div>
                        <div class="small text-muted"><i class="mdi mdi-phone-outline me-1"></i>${student.phone || 'Not set'}</div>
                    </div>
                </td>
                <td>
                    <div class="font-weight-medium text-dark">${student.year_level || student.college || 'Not set'}</div>
                </td>
                <td>
                    <div>
                        <div class="small"><i class="mdi mdi-clock-outline me-1"></i>${student.last_login ? formatDate(student.last_login) : '<span class="text-muted">Never</span>'}</div>
                        <div class="small text-muted"><i class="mdi mdi-calendar-plus me-1"></i>Reg: ${formatDate(student.created_at)}</div>
                    </div>
                </td>
                <td>
                    <div>
                        <div class="font-weight-bold text-dark">${student.total_orders || 0}</div>
                        <div class="small text-success">${student.completed_orders || 0} completed</div>
                        <div class="small text-muted">${student.pending_orders || 0} pending</div>
                    </div>
                </td>
                <td>
                    <div class="font-weight-bold text-dark">₱${parseFloat(student.total_spent || 0).toFixed(2)}</div>
                </td>
                <td onclick="event.stopPropagation();">
                    <div class="btn-group" role="group">
                        <button type="button" class="btn btn-outline-warning btn-sm" onclick="editStudentModal(${student.id})" title="Edit Student">
                            <i class="mdi mdi-pencil"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `;
    });
    tbody.innerHTML = html;
    
    // Add click handler for clickable rows
    setupClickableRows();
}

function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString() + ' ' + date.toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
}

function loadStudentStats() {
    console.log('🔄 Loading student stats from API...');
    
    fetch(BASE_URL + 'admin/students/stats', {
        method: 'GET',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': window.APP_CONFIG?.csrfToken || ''
        },
        credentials: 'same-origin' // Include session cookies
    })
    .then(response => {
        console.log('📡 Student Stats Response Status:', response.status);
        console.log('📡 Student Stats Response Headers:', response.headers);
        return response.json();
    })
    .then(data => {
        console.log('📊 Student Stats API Response:', data);
        if (data.success) {
            console.log('✅ Successfully loaded student stats');
            document.getElementById('total-students').textContent = data.total_students || 0;
            document.getElementById('active-students').textContent = data.active_students || 0;
            document.getElementById('new-students-month').textContent = data.new_students_month || 0;
            document.getElementById('student-orders').textContent = data.total_orders || 0;
        } else {
            console.error('❌ Error loading student stats:', data.message);
            // Set to 0 on error but show actual error in console
            document.getElementById('total-students').textContent = '0';
            document.getElementById('active-students').textContent = '0';
            document.getElementById('new-students-month').textContent = '0';
            document.getElementById('student-orders').textContent = '0';
            
            // Show error message as toast if available
            if (typeof showToast === 'function') {
                showToast('Failed to load student statistics: ' + data.message, 'error');
            }
        }
    })
    .catch(error => {
        console.error('💥 Error loading student stats:', error);
        // Set to 0 on error
        document.getElementById('total-students').textContent = '0';
        document.getElementById('active-students').textContent = '0';
        document.getElementById('new-students-month').textContent = '0';
        document.getElementById('student-orders').textContent = '0';
        
        // Show error message as toast if available
        if (typeof showToast === 'function') {
            showToast('Network error loading student statistics', 'error');
        }
    });
}

function viewStudent(studentId) {
    console.log('=== VIEW STUDENT DEBUG ===');
    console.log('Student ID:', studentId);
    console.log('BASE_URL:', BASE_URL);
    
    const fullUrl = BASE_URL + 'admin/students/view/' + studentId;
    console.log('Full URL:', fullUrl);
    
    const modal = new bootstrap.Modal(document.getElementById('studentDetailsModal'));
    const contentDiv = document.getElementById('student-details-content');
    
    // Show loading state
    contentDiv.innerHTML = `
        <div class="text-center py-5">
            <div class="spinner-border text-primary" role="status">
                <span class="sr-only">Loading...</span>
            </div>
            <p class="text-muted mt-3">Loading student details...</p>
        </div>
    `;
    
    modal.show();
    
    // Debug: Check available CSRF tokens
    console.log('CSRF Token Sources:');
    console.log('  - window.ADMIN_CONFIG?.csrfToken:', window.ADMIN_CONFIG?.csrfToken);
    console.log('  - window.APP_CONFIG?.csrfToken:', window.APP_CONFIG?.csrfToken);
    console.log('  - document.querySelector meta csrf:', document.querySelector('meta[name="csrf-token"]')?.content);
    
    // Try to get CSRF token from multiple sources
    const csrfToken = window.ADMIN_CONFIG?.csrfToken || window.APP_CONFIG?.csrfToken || document.querySelector('meta[name="csrf-token"]')?.content || '';
    console.log('Using CSRF Token:', csrfToken || 'NONE');
    
    // Fetch real student data from API
    console.log('Fetching from:', fullUrl);
    fetch(fullUrl, {
        method: 'GET',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
            'X-Requested-With': 'XMLHttpRequest'
        },
        credentials: 'same-origin'
    })
    .then(response => {
        console.log('=== RESPONSE DEBUG ===');
        console.log('Response Status:', response.status);
        console.log('Response OK:', response.ok);
        console.log('Response URL:', response.url);
        console.log('Content-Type:', response.headers.get('content-type'));
        
        // If not OK, try to get the response body for debugging
        if (!response.ok) {
            return response.text().then(text => {
                console.log('=== ERROR RESPONSE BODY ===');
                console.log(text.substring(0, 2000)); // First 2000 chars
                throw new Error(`HTTP error! status: ${response.status}`);
            });
        }
        return response.json();
    })
    .then(data => {
        console.log('=== SUCCESS DATA ===');
        console.log('Data:', data);
        
        if (data.success) {
            // Display the returned HTML
            contentDiv.innerHTML = data.html;
            
            // Set up edit button if it exists
            const editBtn = document.getElementById('edit-student');
            if (editBtn) {
                editBtn.onclick = () => editStudentModal(studentId);
            }
        } else {
            contentDiv.innerHTML = `
                <div class="alert alert-danger" role="alert">
                    <i class="mdi mdi-alert-circle"></i>
                    <strong>Error:</strong> ${data.message || 'Failed to load student details'}
                </div>
            `;
        }
    })
    .catch(error => {
        console.error('=== FETCH ERROR ===');
        console.error('Error:', error);
        console.error('Error message:', error.message);
        console.error('Error stack:', error.stack);
        
        contentDiv.innerHTML = `
            <div class="alert alert-danger" role="alert">
                <i class="mdi mdi-alert-circle"></i>
                <strong>Error:</strong> Failed to load student details. Please try again.
                <br><small class="text-muted">${error.message}</small>
            </div>
            <div class="text-center">
                <button class="btn btn-primary btn-sm" onclick="viewStudent(${studentId})">
                    <i class="mdi mdi-refresh"></i> Retry
                </button>
            </div>
        `;
        
        // Show toast if available
        if (typeof toastr !== 'undefined') {
            toastr.error('Failed to load student details');
        }
    });
}

function viewStudentOrders(studentId) {
    window.location.href = BASE_URL + 'admin/orders?student_id=' + studentId;
}

function editStudent(studentId) {
    window.location.href = BASE_URL + 'admin/students/edit/' + studentId;
}

function refreshTable() {
    console.log('🔄 Refreshing table...');
    currentPage = 1; // Reset to first page
    loadStudents();
    loadStudentStats();
    if (typeof toastr !== 'undefined') {
        toastr.info('Table refreshed!', 'Refresh');
    }
}

function clearFilters() {
    console.log('🧹 Clearing filters...');
    document.getElementById('date-from').value = '';
    document.getElementById('date-to').value = '';
    document.getElementById('search-input').value = '';
    currentPage = 1; // Reset to first page
    loadStudents();
    updateFilterBadge();
    if (typeof toastr !== 'undefined') {
        toastr.info('Filters cleared!', 'Clear Filters');
    }
}

function exportMembers() {
    const dateFrom = document.getElementById('date-from').value;
    const dateTo = document.getElementById('date-to').value;
    const search = document.getElementById('search-input').value;
    
    const params = new URLSearchParams({
        date_from: dateFrom,
        date_to: dateTo,
        search: search
    });
    
    window.open(BASE_URL + 'admin/students/export?' + params, '_blank');
}

function updatePagination(pagination) {
    document.getElementById('showing-from').textContent = pagination.from || 0;
    document.getElementById('showing-to').textContent = pagination.to || 0;
    document.getElementById('total-records').textContent = pagination.total || 0;
    
    // Generate pagination controls with Bootstrap styling
    const paginationControls = document.getElementById('pagination-controls');
    let html = '';
    
    // Previous button
    if (pagination.current_page > 1) {
        html += `<button class="btn btn-outline-primary btn-sm" onclick="loadStudents(${pagination.current_page - 1})">Previous</button>`;
    }
    
    // Page numbers
    for (let i = 1; i <= pagination.total_pages; i++) {
        html += `<button class="btn ${i === pagination.current_page ? 'btn-primary' : 'btn-outline-primary'} btn-sm" onclick="loadStudents(${i})">${i}</button>`;
    }
    
    // Next button
    if (pagination.current_page < pagination.total_pages) {
        html += `<button class="btn btn-outline-primary btn-sm" onclick="loadStudents(${pagination.current_page + 1})">Next</button>`;
    }
    
    paginationControls.innerHTML = html;
}

function showStudentsError(message) {
    const tbody = document.getElementById('students-tbody');
    tbody.innerHTML = `
        <tr>
            <td colspan="9" class="text-center py-5">
                <div class="d-flex flex-column align-items-center">
                    <div class="bg-danger text-white rounded-circle d-flex align-items-center justify-content-center mb-3" style="width: 64px; height: 64px;">
                        <i class="mdi mdi-alert-circle" style="font-size: 32px;"></i>
                    </div>
                    <p class="text-danger font-weight-medium">Error Loading Students</p>
                    <p class="text-muted small">${message}</p>
                    <button class="btn btn-primary btn-sm mt-2" onclick="loadStudents()">
                        <i class="mdi mdi-refresh"></i> Try Again
                    </button>
                </div>
            </td>
        </tr>
    `;
}

/**
 * Open edit student modal and load student data
 */
function editStudentModal(studentId) {
    // Close the view modal if it's open
    const viewModal = bootstrap.Modal.getInstance(document.getElementById('studentDetailsModal'));
    if (viewModal) {
        viewModal.hide();
    }
    
    // Reset form
    document.getElementById('editStudentForm').reset();
    
    // Hide feedback
    const feedback = document.getElementById('student_id_number_feedback');
    if (feedback) {
        feedback.style.display = 'none';
    }
    
    // Show edit modal
    const editModal = new bootstrap.Modal(document.getElementById('editStudentModal'));
    editModal.show();
    
    // Load student data
    fetch(BASE_URL + 'admin/students/get-data/' + studentId, {
        method: 'GET',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': window.APP_CONFIG?.csrfToken || ''
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const student = data.student;
            
            // Populate form fields - check elements exist before setting values
            const setFieldValue = (id, value) => {
                const el = document.getElementById(id);
                if (el) el.value = value || '';
            };
            
            setFieldValue('edit_name', student.name);
            setFieldValue('edit_email', student.email);
            setFieldValue('edit_phone', student.phone);
            setFieldValue('edit_student_id_number', student.student_id_number);
            setFieldValue('edit_date_of_birth', student.date_of_birth);
            setFieldValue('edit_college', student.college);  // Fixed: was 'edit_department'
            setFieldValue('edit_address', student.address);
            setFieldValue('edit_bio', student.bio);
            
            // Store student ID for form submission and duplicate check
            document.getElementById('editStudentForm').dataset.studentId = studentId;
            
            // Setup real-time duplicate check for student ID number
            setupStudentIdDuplicateCheck(studentId);
        } else {
            if (typeof toastr !== 'undefined') {
                toastr.error(data.error || 'Failed to load student data');
            } else {
                alert('Failed to load student data: ' + (data.error || 'Unknown error'));
            }
            editModal.hide();
        }
    })
    .catch(error => {
        console.error('Error loading student data:', error);
        if (typeof toastr !== 'undefined') {
            toastr.error('Failed to load student data');
        } else {
            alert('Failed to load student data');
        }
        editModal.hide();
    });
}

/**
 * Setup real-time duplicate check for student ID number
 */
let studentIdCheckTimeout = null;
function setupStudentIdDuplicateCheck(currentStudentId) {
    const input = document.getElementById('edit_student_id_number');
    const feedback = document.getElementById('student_id_number_feedback');
    const submitBtn = document.getElementById('saveStudentBtn');
    
    if (!input || !feedback) return;
    
    // Remove existing listeners
    const newInput = input.cloneNode(true);
    input.parentNode.replaceChild(newInput, input);
    
    newInput.addEventListener('input', function() {
        const value = this.value.trim();
        
        // Clear previous timeout
        if (studentIdCheckTimeout) {
            clearTimeout(studentIdCheckTimeout);
        }
        
        // Hide feedback if empty
        if (!value) {
            feedback.style.display = 'none';
            newInput.classList.remove('is-invalid', 'is-valid');
            if (submitBtn) submitBtn.disabled = false;
            return;
        }
        
        // Show loading
        feedback.style.display = 'block';
        feedback.innerHTML = '<small class="text-muted"><i class="fas fa-spinner fa-spin"></i> Checking availability...</small>';
        
        // Debounce the API call
        studentIdCheckTimeout = setTimeout(() => {
            fetch(BASE_URL + 'admin/students/check-student-id-number?student_id_number=' + encodeURIComponent(value) + '&current_student_id=' + currentStudentId, {
                method: 'GET',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': window.APP_CONFIG?.csrfToken || ''
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    if (data.available) {
                        // Available
                        feedback.innerHTML = '<small class="text-success"><i class="fas fa-check-circle"></i> This student ID number is available</small>';
                        newInput.classList.remove('is-invalid');
                        newInput.classList.add('is-valid');
                        if (submitBtn) submitBtn.disabled = false;
                    } else {
                        // Taken - show with profile photo
                        const takenBy = data.taken_by;
                        feedback.innerHTML = `
                            <div class="alert alert-danger py-3 px-3 mb-0">
                                <div class="d-flex align-items-start gap-3">
                                    <div class="flex-shrink-0">
                                        <img src="${takenBy.photo}" 
                                             alt="${takenBy.name}" 
                                             class="rounded-circle" 
                                             style="width: 48px; height: 48px; object-fit: cover; border: 2px solid #fff; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                                    </div>
                                    <div class="flex-grow-1">
                                        <div class="d-flex align-items-start gap-2 mb-2">
                                            <i class="fas fa-exclamation-triangle text-danger mt-1"></i>
                                            <strong class="text-danger">Student ID number already in use</strong>
                                        </div>
                                        <small class="d-block text-muted">
                                            This number is assigned to:<br>
                                            <strong class="text-dark">${takenBy.name}</strong>
                                            <span class="text-muted">(${takenBy.email})</span>
                                        </small>
                                        <small class="d-block mt-2 text-muted">
                                            <i class="fas fa-info-circle"></i> Please contact the PAXS office to resolve this issue.
                                        </small>
                                    </div>
                                </div>
                            </div>
                        `;
                        newInput.classList.remove('is-valid');
                        newInput.classList.add('is-invalid');
                        if (submitBtn) submitBtn.disabled = true;
                    }
                } else {
                    feedback.innerHTML = '<small class="text-danger"><i class="fas fa-exclamation-circle"></i> Error checking availability</small>';
                    newInput.classList.remove('is-valid');
                    if (submitBtn) submitBtn.disabled = false; // Allow submission, server will validate
                }
            })
            .catch(error => {
                console.error('Error checking student ID:', error);
                feedback.innerHTML = '<small class="text-danger"><i class="fas fa-exclamation-circle"></i> Error checking availability</small>';
                newInput.classList.remove('is-valid');
                if (submitBtn) submitBtn.disabled = false; // Allow submission, server will validate
            });
        }, 500); // 500ms debounce
    });
}

/**
 * Handle edit student form submission
 */
document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('editStudentForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const studentId = this.dataset.studentId;
        if (!studentId) {
            alert('Student ID not found');
            return;
        }
        
        const formData = new FormData(this);
        
        // Log form data for debugging
        console.log('=== FORM SUBMISSION DEBUG ===');
        console.log('Student ID:', studentId);
        console.log('URL:', BASE_URL + '/admin/students/update-student/' + studentId);
        console.log('Form Data:');
        for (let [key, value] of formData.entries()) {
            console.log(`  ${key}: ${value}`);
        }
        console.log('CSRF Token:', window.APP_CONFIG?.csrfToken || 'NOT FOUND');
        
        const submitBtn = document.getElementById('saveStudentBtn');
        const originalText = submitBtn.innerHTML;
        
        // Disable submit button
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="mdi mdi-loading mdi-spin"></i> Saving...';
        
        fetch(BASE_URL + 'admin/students/update-student/' + studentId, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': window.APP_CONFIG?.csrfToken || '',
                'X-Requested-With': 'XMLHttpRequest' // Force AJAX detection
            },
            body: formData
        })
        .then(response => {
            // Enhanced logging
            console.log('=== RESPONSE DEBUG ===');
            console.log('Response status:', response.status);
            console.log('Response OK:', response.ok);
            console.log('Response type:', response.type);
            console.log('Response URL:', response.url);
            console.log('Content-Type:', response.headers.get('content-type'));
            
            // Log all response headers
            console.log('All Headers:');
            for (let [key, value] of response.headers.entries()) {
                console.log(`  ${key}: ${value}`);
            }
            
            // Check if response is JSON before parsing
            const contentType = response.headers.get('content-type');
            if (!contentType || !contentType.includes('application/json')) {
                // Get the HTML response to see what error occurred
                return response.text().then(html => {
                    console.error('=== FULL HTML RESPONSE ===');
                    console.error(html);
                    throw new Error('Server returned HTML instead of JSON. Check console for full response.');
                });
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                if (typeof toastr !== 'undefined') {
                    toastr.success(data.message || 'Student updated successfully!');
                } else {
                    alert('Student updated successfully!');
                }
                
                // Hide modal
                const modal = bootstrap.Modal.getInstance(document.getElementById('editStudentModal'));
                modal.hide();
                
                // Reload students table
                loadStudents();
                loadStudentStats();
            } else {
                if (typeof toastr !== 'undefined') {
                    toastr.error(data.error || 'Failed to update student');
                } else {
                    alert('Failed to update student: ' + (data.error || 'Unknown error'));
                }
            }
        })
        .catch(error => {
            console.error('Error updating student:', error);
            if (typeof toastr !== 'undefined') {
                toastr.error('Failed to update student');
            } else {
                alert('Failed to update student');
            }
        })
        .finally(() => {
            // Re-enable submit button
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
        });
    });
});

console.log('✅ Skydash Student Management scripts loaded successfully');
</script>
<?= $this->endSection() ?>
