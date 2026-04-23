<div class="row">
    <div class="col-md-3 text-center">
        <img src="<?= $student['photo_url'] ?>" 
             alt="<?= esc($student['name']) ?>" 
             class="rounded-circle mb-2" 
             style="width: 80px; height: 80px; object-fit: cover; border: 3px solid #007bff;"
             onerror="this.onerror=null; this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNzAiIGhlaWdodD0iNzAiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+PHJlY3Qgd2lkdGg9IjcwIiBoZWlnaHQ9IjcwIiBmaWxsPSIjZGRkIi8+PHRleHQgeD0iNTAlIiB5PSI1MCUiIGZvbnQtc2l6ZT0iMjgiIGZpbGw9IiM5OTkiIGR5PSIuM2VtIiB0ZXh0LWFuY2hvcj0ibWlkZGxlIj4/PC90ZXh0Pjwvc3ZnPg==';">
        
        <h5 class="mb-1 font-weight-bold"><?= esc($student['name']) ?></h5>
        <small class="text-muted d-block mb-2">
            <?= !empty($student['student_id_number']) ? 'ID: ' . esc($student['student_id_number']) : '<span class="text-warning">No ID assigned</span>' ?>
        </small>
        
        <?php if (!empty($student['program'])): ?>
            <span class="badge badge-info"><?= esc($student['program']) ?></span>
        <?php endif; ?>
        <?php if (!empty($student['college'])): ?>
            <span class="badge badge-secondary mt-1"><?= esc($student['college']) ?></span>
        <?php endif; ?>
    </div>
    
    <div class="col-md-9">
        <div class="row">
            <div class="col-sm-6 mb-2">
                <div class="d-flex align-items-center">
                    <i class="mdi mdi-email-outline me-2 text-primary"></i>
                    <div>
                        <small class="text-muted d-block">Email</small>
                        <span class="font-weight-medium"><?= esc($student['email']) ?></span>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 mb-2">
                <div class="d-flex align-items-center">
                    <i class="mdi mdi-phone-outline me-2 text-success"></i>
                    <div>
                        <small class="text-muted d-block">Phone</small>
                        <span class="font-weight-medium"><?= !empty($student['phone']) ? esc($student['phone']) : '<span class="text-muted">Not set</span>' ?></span>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 mb-2">
                <div class="d-flex align-items-center">
                    <i class="mdi mdi-school-outline me-2 text-warning"></i>
                    <div>
                        <small class="text-muted d-block">College</small>
                        <span class="font-weight-medium"><?= !empty($student['college']) ? esc($student['college']) : '<span class="text-muted">Not set</span>' ?></span>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 mb-2">
                <div class="d-flex align-items-center">
                    <i class="mdi mdi-calendar-check me-2 text-info"></i>
                    <div>
                        <small class="text-muted d-block">Registered</small>
                        <span class="font-weight-medium"><?= date('M j, Y', strtotime($student['created_at'])) ?></span>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 mb-2">
                <div class="d-flex align-items-center">
                    <i class="mdi mdi-clock-outline me-2 text-secondary"></i>
                    <div>
                        <small class="text-muted d-block">Last Login</small>
                        <?= $student['last_login'] 
                            ? '<span class="badge badge-success">' . date('M j, g:i A', strtotime($student['last_login'])) . '</span>' 
                            : '<span class="badge badge-secondary">Never</span>' ?>
                    </div>
                </div>
            </div>
            <?php if (!empty($student['date_of_birth'])): ?>
            <div class="col-sm-6 mb-2">
                <div class="d-flex align-items-center">
                    <i class="mdi mdi-cake-variant me-2 text-danger"></i>
                    <div>
                        <small class="text-muted d-block">Birthday</small>
                        <span class="font-weight-medium"><?= date('M j, Y', strtotime($student['date_of_birth'])) ?></span>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
        
        <?php if (!empty($student['address'])): ?>
        <div class="mt-2">
            <div class="d-flex align-items-start">
                <i class="mdi mdi-map-marker me-2 text-danger"></i>
                <div>
                    <small class="text-muted d-block">Address</small>
                    <span class="small"><?= esc($student['address']) ?></span>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <?php if (!empty($student['bio'])): ?>
        <div class="mt-2 p-2 bg-light rounded">
            <small class="text-muted d-block mb-1"><i class="mdi mdi-text-box-outline me-1"></i>Bio</small>
            <p class="small mb-0 font-italic"><?= nl2br(esc($student['bio'])) ?></p>
        </div>
        <?php endif; ?>
    </div>
</div>

<hr class="my-3">

<!-- Statistics Section -->
<h6 class="text-muted mb-3"><i class="mdi mdi-chart-box me-1"></i> Order Statistics</h6>
<div class="row">
    <div class="col-6 col-md-3 mb-2">
        <div class="text-center p-3 bg-light rounded border-start border-primary border-3">
            <i class="mdi mdi-cart-outline text-primary" style="font-size: 24px;"></i>
            <h4 class="mb-0 mt-2 font-weight-bold"><?= intval($student['total_orders'] ?? 0) ?></h4>
            <small class="text-muted">Total Orders</small>
        </div>
    </div>
    <div class="col-6 col-md-3 mb-2">
        <div class="text-center p-3 bg-light rounded border-start border-warning border-3">
            <i class="mdi mdi-clock-outline text-warning" style="font-size: 24px;"></i>
            <h4 class="mb-0 mt-2 font-weight-bold"><?= intval($student['pending_orders'] ?? 0) ?></h4>
            <small class="text-muted">Pending</small>
        </div>
    </div>
    <div class="col-6 col-md-3 mb-2">
        <div class="text-center p-3 bg-light rounded border-start border-success border-3">
            <i class="mdi mdi-check-circle-outline text-success" style="font-size: 24px;"></i>
            <h4 class="mb-0 mt-2 font-weight-bold"><?= intval($student['completed_orders'] ?? 0) ?></h4>
            <small class="text-muted">Completed</small>
        </div>
    </div>
    <div class="col-6 col-md-3 mb-2">
        <div class="text-center p-3 bg-light rounded border-start border-info border-3">
            <i class="mdi mdi-cash text-info" style="font-size: 24px;"></i>
            <h4 class="mb-0 mt-2 font-weight-bold">₱<?= number_format(floatval($student['total_spent'] ?? 0), 2) ?></h4>
            <small class="text-muted">Total Spent</small>
        </div>
    </div>
</div>

<?php if (!empty($student['recent_orders'])): ?>
<hr class="my-3">
<h6 class="text-muted mb-3"><i class="mdi mdi-cart-outline me-1"></i> Recent Orders (Last 5)</h6>
<div class="table-responsive">
    <table class="table table-sm table-hover mb-0">
        <thead class="bg-light">
            <tr>
                <th>Order #</th>
                <th>Products</th>
                <th class="text-right">Amount</th>
                <th class="text-center">Status</th>
                <th>Date</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($student['recent_orders'] as $order): ?>
                <tr>
                    <td><strong class="text-primary"><?= esc($order['order_number']) ?></strong></td>
                    <td>
                        <?php if (!empty($order['products'])): ?>
                            <small class="text-truncate d-inline-block" style="max-width: 200px;" title="<?= esc($order['products']) ?>">
                                <?= esc($order['products']) ?>
                            </small>
                        <?php else: ?>
                            <small class="text-muted fst-italic">No items</small>
                        <?php endif; ?>
                    </td>
                    <td class="text-right font-weight-bold">₱<?= number_format(floatval($order['total_amount']), 2) ?></td>
                    <td class="text-center">
                        <?php
                        $statusClass = 'badge-secondary';
                        $statusText = ucfirst(str_replace('_', ' ', $order['status']));
                        switch ($order['status']) {
                            case 'completed':
                                $statusClass = 'badge-success';
                                $statusText = 'Completed';
                                break;
                            case 'ready':
                                $statusClass = 'badge-primary';
                                $statusText = 'Ready';
                                break;
                            case 'awaiting_or':
                                $statusClass = 'badge-warning';
                                $statusText = 'Awaiting OR';
                                break;
                            case 'pending':
                                $statusClass = 'badge-warning';
                                $statusText = 'Pending';
                                break;
                            case 'confirmed':
                                $statusClass = 'badge-info';
                                $statusText = 'Confirmed';
                                break;
                            case 'cancelled':
                                $statusClass = 'badge-danger';
                                $statusText = 'Cancelled';
                                break;
                        }
                        ?>
                        <span class="badge <?= $statusClass ?>"><?= $statusText ?></span>
                    </td>
                    <td><small><?= date('M j, Y g:i A', strtotime($order['created_at'])) ?></small></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php else: ?>
<div class="text-center py-3 bg-light rounded mt-3">
    <i class="mdi mdi-cart-off text-muted" style="font-size: 32px;"></i>
    <p class="text-muted mb-0 mt-2">No orders yet</p>
</div>
<?php endif; ?>

<?php if (!empty($student['vehicle_passes'])): ?>
<hr class="my-3">
<h6 class="text-muted mb-3"><i class="mdi mdi-car me-1"></i> Vehicle Pass Applications (<?= count($student['vehicle_passes']) ?>)</h6>
<div class="table-responsive">
    <table class="table table-sm table-hover mb-0">
        <thead class="bg-light">
            <tr>
                <th>Application #</th>
                <th>Vehicle</th>
                <th>Plate #</th>
                <th class="text-center">Sticker</th>
                <th class="text-center">Status</th>
                <th>Approved</th>
                <th>Expires</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($student['vehicle_passes'] as $pass): ?>
                <tr>
                    <td>
                        <strong class="text-primary"><?= esc($pass['application_number']) ?></strong>
                        <br><small class="text-muted">Applied: <?= date('M j, Y', strtotime($pass['created_at'])) ?></small>
                    </td>
                    <td>
                        <?php if (!empty($pass['vehicle_make']) || !empty($pass['vehicle_model'])): ?>
                            <div class="d-flex align-items-center">
                                <i class="mdi mdi-car me-1 text-secondary"></i>
                                <div>
                                    <span><?= esc($pass['vehicle_make'] ?? '') ?> <?= esc($pass['vehicle_model'] ?? '') ?></span>
                                    <?php if (!empty($pass['vehicle_year'])): ?>
                                        <small class="text-muted">(<?= esc($pass['vehicle_year']) ?>)</small>
                                    <?php endif; ?>
                                    <?php if (!empty($pass['vehicle_color'])): ?>
                                        <br><small class="text-muted"><i class="mdi mdi-palette me-1"></i><?= esc($pass['vehicle_color']) ?></small>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php else: ?>
                            <small class="text-muted fst-italic">N/A</small>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="badge badge-dark"><?= esc($pass['plate_number']) ?></span>
                    </td>
                    <td class="text-center">
                        <?php if (!empty($pass['sticker_number'])): ?>
                            <span class="badge badge-primary"><?= esc($pass['sticker_number']) ?></span>
                        <?php else: ?>
                            <small class="text-muted">—</small>
                        <?php endif; ?>
                    </td>
                    <td class="text-center">
                        <?php
                        $vpStatusClass = 'badge-secondary';
                        $vpIcon = 'mdi-help-circle';
                        switch ($pass['status']) {
                            case 'approved':
                                $vpStatusClass = 'badge-success';
                                $vpIcon = 'mdi-check-circle';
                                break;
                            case 'pending':
                                $vpStatusClass = 'badge-warning';
                                $vpIcon = 'mdi-clock';
                                break;
                            case 'under_review':
                                $vpStatusClass = 'badge-info';
                                $vpIcon = 'mdi-eye';
                                break;
                            case 'rejected':
                                $vpStatusClass = 'badge-danger';
                                $vpIcon = 'mdi-close-circle';
                                break;
                            case 'cancelled':
                                $vpStatusClass = 'badge-danger';
                                $vpIcon = 'mdi-cancel';
                                break;
                            case 'invalid':
                                $vpStatusClass = 'badge-danger';
                                $vpIcon = 'mdi-alert-circle';
                                break;
                            case 'expired':
                                $vpStatusClass = 'badge-dark';
                                $vpIcon = 'mdi-calendar-remove';
                                break;
                        }
                        ?>
                        <span class="badge <?= $vpStatusClass ?>">
                            <i class="mdi <?= $vpIcon ?> me-1"></i><?= ucfirst(str_replace('_', ' ', esc($pass['status']))) ?>
                        </span>
                    </td>
                    <td>
                        <?php if (!empty($pass['approved_at'])): ?>
                            <small class="text-success"><?= date('M j, Y', strtotime($pass['approved_at'])) ?></small>
                        <?php else: ?>
                            <small class="text-muted">—</small>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if (!empty($pass['valid_until'])): ?>
                            <?php
                            $expiryDate = strtotime($pass['valid_until']);
                            $isExpired = $expiryDate < time();
                            $isNearExpiry = !$isExpired && $expiryDate < strtotime('+30 days');
                            ?>
                            <small class="<?= $isExpired ? 'text-danger font-weight-bold' : ($isNearExpiry ? 'text-warning' : 'text-success') ?>">
                                <?php if ($isExpired): ?>
                                    <i class="mdi mdi-alert me-1"></i>
                                <?php elseif ($isNearExpiry): ?>
                                    <i class="mdi mdi-clock-alert me-1"></i>
                                <?php endif; ?>
                                <?= date('M j, Y', $expiryDate) ?>
                            </small>
                        <?php else: ?>
                            <small class="text-muted">Not set</small>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php else: ?>
<hr class="my-3">
<h6 class="text-muted mb-3"><i class="mdi mdi-car me-1"></i> Vehicle Pass Applications</h6>
<div class="text-center py-3 bg-light rounded">
    <i class="mdi mdi-car-off text-muted" style="font-size: 32px;"></i>
    <p class="text-muted mb-0 mt-2">No vehicle pass applications</p>
</div>
<?php endif; ?>
