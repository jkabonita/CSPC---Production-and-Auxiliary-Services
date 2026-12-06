<?php
    // Pre-calculate vehicle type display for print
    $printVehicleType = $application['vehicle_type'] ?? 'motorcycle';
    $printVehicleTypeDisplay = $printVehicleType === '4_wheel' ? '4-Wheel Vehicle' : 'Motorcycle';
    
    // Pre-calculate sticker expiration for print
    $printStickerExpiration = null;
    if (!empty($application['sticker_valid_until'])) {
        $printStickerExpiration = $application['sticker_valid_until'];
    } elseif (!empty($application['sticker_assigned_at'])) {
        $printStickerExpiration = date('Y-m-d', strtotime($application['sticker_assigned_at'] . ' +2 years'));
    }
    $isPrintStickerExpired = $printStickerExpiration && strtotime($printStickerExpiration) < time();
    ?>
<!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>Vehicle Pass Application - <?= esc($application['application_number']) ?></title>
            <style>
                * { margin: 0; padding: 0; box-sizing: border-box; }
                body {
                    font-family: Arial, sans-serif;
                    font-size: 11pt;
                    line-height: 1.5;
                    padding: 15mm;
                    color: #000;
                    background: white;
                }
                .header {
                    text-align: center;
                    border-bottom: 3px solid #000;
                    padding-bottom: 12px;
                    margin-bottom: 15px;
                }
                .header h1 { font-size: 18pt; margin-bottom: 3px; }
                .header p { font-size: 10pt; color: #555; }
                .section {
                    margin-bottom: 15px;
                    page-break-inside: avoid;
                }
                .section-title {
                    background: #f0f0f0;
                    padding: 6px 10px;
                    font-size: 11pt;
                    font-weight: bold;
                    border-left: 4px solid #000;
                    margin-bottom: 8px;
                }
                .info-grid {
                    display: grid;
                    grid-template-columns: 1fr 1fr;
                    gap: 10px;
                }
                .info-grid-3 {
                    display: grid;
                    grid-template-columns: 1fr 1fr 1fr;
                    gap: 10px;
                }
                .info-item {
                    margin-bottom: 6px;
                }
                .info-label {
                    font-size: 8pt;
                    color: #666;
                    text-transform: uppercase;
                    font-weight: 600;
                    margin-bottom: 1px;
                }
                .info-value {
                    font-size: 10pt;
                    color: #000;
                    font-weight: 500;
                }
                .status-badge {
                    display: inline-block;
                    padding: 3px 10px;
                    background: #000;
                    color: white;
                    border-radius: 4px;
                    font-size: 9pt;
                    font-weight: bold;
                }
                .approval-badge {
                    display: inline-block;
                    padding: 3px 10px;
                    background: #059669;
                    color: white;
                    border-radius: 4px;
                    font-size: 9pt;
                    font-weight: bold;
                }
                .vehicle-type-badge {
                    display: inline-block;
                    padding: 4px 12px;
                    background: #f59e0b;
                    color: white;
                    border-radius: 4px;
                    font-size: 10pt;
                    font-weight: bold;
                }
                .vehicle-type-badge.four-wheel {
                    background: #3b82f6;
                }
                .plate-number {
                    display: inline-block;
                    padding: 6px 14px;
                    background: #000;
                    color: white;
                    font-weight: bold;
                    font-size: 14pt;
                    letter-spacing: 2px;
                    border-radius: 4px;
                }
                .sticker-number {
                    display: inline-block;
                    padding: 6px 14px;
                    background: #059669;
                    color: white;
                    font-weight: bold;
                    font-size: 12pt;
                    border-radius: 4px;
                }
                table {
                    width: 100%;
                    border-collapse: collapse;
                    margin-top: 8px;
                    font-size: 9pt;
                }
                table th, table td {
                    padding: 6px;
                    text-align: left;
                    border-bottom: 1px solid #ddd;
                }
                table th {
                    background: #f5f5f5;
                    font-weight: 600;
                }
                .footer {
                    margin-top: 25px;
                    padding-top: 12px;
                    border-top: 2px solid #000;
                    text-align: center;
                    font-size: 8pt;
                    color: #666;
                }
                .two-column-row {
                    display: flex;
                    justify-content: space-between;
                    margin-bottom: 5px;
                }
                .ocr-note {
                    font-size: 8pt;
                    color: #666;
                    font-style: italic;
                    margin-top: -5px;
                    margin-bottom: 8px;
                }
                @media print {
                    body { padding: 10mm; }
                    .section { page-break-inside: avoid; }
                }
            </style>
        </head>
        <body>
            <!-- Header -->
            <div class="header">
                <img src="<?= base_url('images/branding/paxs-logo.png') ?>" width="48" height="48" alt="CSPC PAXS" style="display:block;object-fit:contain;margin:0 auto 8px">
                <h1>VEHICLE PASS APPLICATION</h1>
                <p>Camarines Sur Polytechnic Colleges - GSU Office</p>
            </div>

            <!-- Application Info -->
            <div class="section">
                <div class="two-column-row">
                    <div><strong>Application Number:</strong> <?= esc($application['application_number']) ?></div>
                    <div style="text-align: right;">
                        <span class="status-badge"><?= strtoupper(str_replace('_', ' ', $application['status'])) ?></span>
                        <?php if ($application['status'] === 'approved' && !empty($application['approval_stage'])): ?>
                        <span class="approval-badge" style="margin-left: 5px;"><?= strtoupper(str_replace('_', ' ', $application['approval_stage'])) ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="two-column-row">
                    <div><strong>Date Applied:</strong> <?= date('F j, Y', strtotime($application['created_at'])) ?></div>
                    <div style="text-align: right;"><strong>Time:</strong> <?= date('g:i A', strtotime($application['created_at'])) ?></div>
                </div>
                <div class="two-column-row">
                    <div><strong>Applicant Type:</strong> <?= ucfirst($application['applicant_type'] ?? 'student') ?></div>
                    <div style="text-align: right;"><strong>Price:</strong> ₱<?= number_format($application['price'] ?? 0, 2) ?></div>
                </div>
            </div>

            <!-- Member Profile (from student_profiles) -->
            <div class="section">
                <div class="section-title">MEMBER PROFILE</div>
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">Full Name (Account)</div>
                        <div class="info-value"><?= esc($application['name'] ?? 'N/A') ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Email Address</div>
                        <div class="info-value"><?= esc($application['email'] ?? 'N/A') ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Phone Number</div>
                        <div class="info-value"><?= esc($application['phone'] ?: 'Not provided') ?></div>
                    </div>
                    <?php if (!empty($application['student_id_number'])): ?>
                    <div class="info-item">
                        <div class="info-label">Student ID Number</div>
                        <div class="info-value"><?= esc($application['student_id_number']) ?></div>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($application['college'])): ?>
                    <div class="info-item">
                        <div class="info-label">College</div>
                        <div class="info-value"><?= esc($application['college']) ?></div>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($application['program'])): ?>
                    <div class="info-item">
                        <div class="info-label">Program</div>
                        <div class="info-value"><?= esc($application['program']) ?></div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Application Information (OCR-Scanned from Driver's License) -->
            <div class="section">
                <div class="section-title">APPLICATION INFORMATION (OCR-SCANNED)</div>
                <p class="ocr-note">Data extracted from submitted driver's license</p>
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">Full Name (From License)</div>
                        <div class="info-value"><?= esc($application['applicant_name'] ?? 'N/A') ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Date of Birth</div>
                        <div class="info-value"><?= !empty($application['applicant_dob']) ? date('F j, Y', strtotime($application['applicant_dob'])) : 'N/A' ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">License Number</div>
                        <div class="info-value" style="font-family: monospace; font-weight: bold;"><?= esc($application['license_number'] ?? 'N/A') ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">ID Expiration Date</div>
                        <div class="info-value" style="<?= !empty($application['id_expiry']) && strtotime($application['id_expiry']) < time() ? 'color: #dc2626; font-weight: bold;' : '' ?>">
                            <?= !empty($application['id_expiry']) ? date('F j, Y', strtotime($application['id_expiry'])) : 'N/A' ?>
                            <?= !empty($application['id_expiry']) && strtotime($application['id_expiry']) < time() ? ' (EXPIRED)' : '' ?>
                        </div>
                    </div>
                    <?php if (!empty($application['address'])): ?>
                    <div class="info-item" style="grid-column: span 2;">
                        <div class="info-label">Address (From License)</div>
                        <div class="info-value"><?= esc($application['address']) ?></div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Vehicle Information -->
            <div class="section">
                <div class="section-title">VEHICLE INFORMATION</div>
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">Vehicle Type</div>
                        <div class="info-value">
                            <span class="vehicle-type-badge <?= $printVehicleType === '4_wheel' ? 'four-wheel' : '' ?>">
                                <?= $printVehicleTypeDisplay ?>
                            </span>
                        </div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Plate Number</div>
                        <div class="info-value"><span class="plate-number"><?= esc($application['plate_number']) ?></span></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Vehicle Manufacturer</div>
                        <div class="info-value"><?= esc($application['vehicle_make']) ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Vehicle Model</div>
                        <div class="info-value"><?= esc($application['vehicle_model']) ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Vehicle Year</div>
                        <div class="info-value"><?= esc($application['vehicle_year']) ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Vehicle Color</div>
                        <div class="info-value"><?= esc($application['vehicle_color']) ?></div>
                    </div>
                    <?php if (!empty($application['sticker_number'])): ?>
                    <div class="info-item">
                        <div class="info-label">Sticker Number</div>
                        <div class="info-value"><span class="sticker-number"><?= esc($application['sticker_number']) ?></span></div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Application Timeline -->
            <div class="section">
                <div class="section-title">APPLICATION TIMELINE</div>
                <table>
                    <thead>
                        <tr>
                            <th style="width: 35%;">Event</th>
                            <th style="width: 40%;">Date & Time</th>
                            <th style="width: 25%;">By</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Application Submitted</td>
                            <td><?= date('M j, Y \\a\\t g:i A', strtotime($application['created_at'])) ?></td>
                            <td><?= esc($application['name'] ?? 'Applicant') ?></td>
                        </tr>
                        <?php if (!empty($application['reviewed_at'])): ?>
                        <tr>
                            <td>Application Reviewed</td>
                            <td><?= date('M j, Y \\a\\t g:i A', strtotime($application['reviewed_at'])) ?></td>
                            <td><?= esc($reviewedBy['full_name'] ?? $reviewedBy['name'] ?? 'Admin') ?></td>
                        </tr>
                        <?php endif; ?>
                        <?php if (!empty($application['approved_at'])): ?>
                        <tr>
                            <td>Application Approved</td>
                            <td><?= date('M j, Y \\a\\t g:i A', strtotime($application['approved_at'])) ?></td>
                            <td><?= esc($approvedBy['full_name'] ?? $approvedBy['name'] ?? 'Admin') ?></td>
                        </tr>
                        <?php endif; ?>
                        <?php if (!empty($application['sticker_assigned_at'])): ?>
                        <tr>
                            <td>Sticker Assigned</td>
                            <td><?= date('M j, Y \\a\\t g:i A', strtotime($application['sticker_assigned_at'])) ?></td>
                            <td>GSU Admin</td>
                        </tr>
                        <?php endif; ?>
                        <?php if (!empty($application['payment_completed_at'])): ?>
                        <tr>
                            <td>Payment Completed</td>
                            <td><?= date('M j, Y \\a\\t g:i A', strtotime($application['payment_completed_at'])) ?></td>
                            <td><?= !empty($application['or_number']) ? 'OR#: ' . esc($application['or_number']) : 'Cashier' ?></td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($application['status'] == 'approved' && !empty($application['sticker_number'])): ?>
            <!-- Vehicle Pass Validity -->
            <div class="section">
                <div class="section-title">VEHICLE PASS VALIDITY</div>
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">Sticker Valid From</div>
                        <div class="info-value">
                            <?= !empty($application['sticker_assigned_at']) ? date('F j, Y', strtotime($application['sticker_assigned_at'])) : 'N/A' ?>
                        </div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Sticker Valid Until</div>
                        <div class="info-value" style="<?= $isPrintStickerExpired ? 'color: #dc2626; font-weight: bold;' : 'color: #059669; font-weight: bold;' ?>">
                            <?php if ($printStickerExpiration): ?>
                                <?= date('F j, Y', strtotime($printStickerExpiration)) ?>
                                <?= $isPrintStickerExpired ? ' (EXPIRED)' : '' ?>
                            <?php else: ?>
                                Pending sticker assignment
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Validity Status</div>
                        <div class="info-value">
                            <?php if ($printStickerExpiration): ?>
                                <?php if ($isPrintStickerExpired): ?>
                                    <span style="color: #dc2626; font-weight: bold;">⚠ EXPIRED</span>
                                <?php else: ?>
                                    <span style="color: #059669; font-weight: bold;">✓ ACTIVE (2-Year Policy)</span>
                                <?php endif; ?>
                            <?php else: ?>
                                Pending
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php if (!empty($application['or_number'])): ?>
                    <div class="info-item">
                        <div class="info-label">OR Number</div>
                        <div class="info-value" style="font-family: monospace; font-weight: bold;"><?= esc($application['or_number']) ?></div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <?php if (!empty($application['remarks'])): ?>
            <!-- Remarks -->
            <div class="section">
                <div class="section-title">REMARKS</div>
                <p style="padding: 8px 10px; background: #f9f9f9; border-left: 3px solid #666; font-size: 10pt;"><?= nl2br(esc($application['remarks'])) ?></p>
            </div>
            <?php endif; ?>

            <!-- Footer -->
            <div class="footer">
           
                <p>Printed on: <?= date('F j, Y \\a\\t g:i A') ?></p>
            </div>
        </body>
        </html>
