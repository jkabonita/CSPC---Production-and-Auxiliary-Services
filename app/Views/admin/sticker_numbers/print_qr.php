<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title) ?></title>
    <style>
        /* Google Fonts import for better typography */
        @import url('https://fonts.googleapis.com/css2?family=Montserrat:wght@600;700;800&display=swap');
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        /* ==========================================
           TYPE COLOR DEFINITIONS (Solid Colors)
           - YELLOW/ORANGE for Employees
           - BLUE for Students
           - VIOLET for Visitors
           ========================================== */
        
        :root {
            /* Employee - Yellow/Orange */
            --employee-color: #FFA000;
            --employee-bg: #FFFDE7;
            --employee-border: #FFB300;
            
            /* Student - Blue */
            --student-color: #1976D2;
            --student-bg: #E3F2FD;
            --student-border: #1E88E5;
            
            /* Visitor - Violet/Purple */
            --visitor-color: #7B1FA2;
            --visitor-bg: #F3E5F5;
            --visitor-border: #8E24AA;
        }
        
        body {
            font-family: 'Montserrat', 'Arial', sans-serif;
            background: #f5f5f5;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        
        /* Type-specific body backgrounds */
        body.type-employee { background: #FFFDE7; }
        body.type-student { background: #E3F2FD; }
        body.type-visitor { background: #F3E5F5; }
        
        .print-container {
            background: white;
            border-radius: 32px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.15);
            padding: 0;
            text-align: center;
            max-width: 420px;
            width: 100%;
            overflow: hidden;
            position: relative;
        }
        
        /* Type Banner Header */
        .type-banner {
            padding: 22px 20px;
            text-align: center;
            font-family: 'Montserrat', 'Segoe UI', sans-serif;
            font-size: 1.6rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 8px;
            color: white;
            text-shadow: 1px 1px 3px rgba(0,0,0,0.3);
        }
        
        .type-banner.employee {
            background: var(--employee-color);
        }
        
        .type-banner.student {
            background: var(--student-color);
        }
        
        .type-banner.visitor {
            background: var(--visitor-color);
        }
        
        .content-wrapper {
            padding: 25px 30px 30px;
        }
        
        .sticker-number-display {
            font-size: 54px;
            font-weight: 800;
            margin-bottom: 18px;
            letter-spacing: 6px;
            font-family: 'Montserrat', 'Arial', sans-serif;
            padding: 16px 36px;
            border-radius: 24px;
            display: inline-block;
            box-shadow: 0 5px 18px rgba(0,0,0,0.15);
            color: white;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.3);
        }
        
        .type-employee .sticker-number-display {
            background: var(--employee-color);
        }
        
        .type-student .sticker-number-display {
            background: var(--student-color);
        }
        
        .type-visitor .sticker-number-display {
            background: var(--visitor-color);
        }
        
        .qr-container {
            background: white;
            padding: 16px;
            border-radius: 28px;
            display: inline-block;
            margin: 12px 0;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            border: 4px solid transparent;
        }
        
        .type-employee .qr-container { border-color: var(--employee-border); }
        .type-student .qr-container { border-color: var(--student-border); }
        .type-visitor .qr-container { border-color: var(--visitor-border); }
        
        .qr-container img {
            display: block;
            max-width: 220px;
            height: auto;
            border-radius: 12px;
        }
        
        /* Institution row */
        .institution-row {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            background: #1a4a7c;
            padding: 14px 24px;
            border-radius: 20px;
            margin-bottom: 15px;
        }
        
        .cspc-logo {
            width: 55px;
            height: 55px;
            object-fit: contain;
        }
        
        .institution-text {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 4px;
        }
        
        .institution-name {
            font-size: 0.95rem;
            font-weight: 700;
            color: white;
            letter-spacing: 0.5px;
            font-family: 'Montserrat', 'Segoe UI', sans-serif;
        }
        
        .vehicle-pass-label {
            font-size: 0.75rem;
            font-weight: 600;
            color: #f1c40f;
            text-transform: uppercase;
            letter-spacing: 2px;
            font-family: 'Montserrat', 'Segoe UI', sans-serif;
        }
        
        .sticker-info {
            margin-top: 15px;
            padding: 15px;
            border-radius: 20px;
            text-align: left;
        }
        
        .type-employee .sticker-info { background: var(--employee-bg); border: 1px solid var(--employee-border); }
        .type-student .sticker-info { background: var(--student-bg); border: 1px solid var(--student-border); }
        .type-visitor .sticker-info { background: var(--visitor-bg); border: 1px solid var(--visitor-border); }
        
        .sticker-info .row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid rgba(0,0,0,0.08);
        }
        
        .sticker-info .row:last-child {
            border-bottom: none;
        }
        
        .sticker-info .label {
            color: #64748b;
            font-size: 13px;
            font-weight: 500;
        }
        
        .sticker-info .value {
            color: #1e293b;
            font-weight: 600;
            font-size: 13px;
        }
        
        /* Type Badge in Info */
        .type-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: white;
        }
        
        .type-badge.employee {
            background: var(--employee-color);
        }
        
        .type-badge.student {
            background: var(--student-color);
        }
        
        .type-badge.visitor {
            background: var(--visitor-color);
        }
        
        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .status-available { background: #dcfce7; color: #166534; }
        .status-assigned { background: #dbeafe; color: #1e40af; }
        .status-damaged { background: #fee2e2; color: #991b1b; }
        .status-lost { background: #fef3c7; color: #92400e; }
        .status-expired { background: #f3f4f6; color: #6b7280; }
        
        .print-instructions {
            margin-top: 20px;
            padding: 15px;
            background: #fffbeb;
            border: 1px solid #fcd34d;
            border-radius: 20px;
            font-size: 13px;
            color: #92400e;
        }
        
        .btn-group {
            margin-top: 20px;
            display: flex;
            gap: 12px;
            justify-content: center;
        }
        
        .btn {
            padding: 14px 28px;
            border-radius: 18px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            border: none;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-primary {
            color: white;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        }
        
        .type-employee .btn-primary {
            background: var(--employee-color);
        }
        
        .type-student .btn-primary {
            background: var(--student-color);
        }
        
        .type-visitor .btn-primary {
            background: var(--visitor-color);
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0,0,0,0.25);
        }
        
        .btn-secondary {
            background: #f1f5f9;
            color: #475569;
        }
        
        .btn-secondary:hover {
            background: #e2e8f0;
            transform: translateY(-2px);
        }
        
        /* Type Legend */
        .type-legend {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin-top: 20px;
            padding-top: 15px;
            border-top: 1px solid #eee;
        }
        
        .legend-item {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 0.75rem;
            color: #666;
        }
        
        .legend-color {
            width: 16px;
            height: 16px;
            border-radius: 8px;
            border: 1px solid rgba(0,0,0,0.1);
        }
        
        .legend-color.employee { background: var(--employee-color); }
        .legend-color.student { background: var(--student-color); }
        .legend-color.visitor { background: var(--visitor-color); }
        
        /* Print styles */
        @media print {
            body {
                background: white !important;
                padding: 0;
            }
            
            .print-container {
                box-shadow: none;
                max-width: none;
            }
            
            .btn-group,
            .print-instructions,
            .type-legend {
                display: none !important;
            }
            
            .sticker-info {
                border: 1px solid #ccc !important;
            }
            
            .qr-container {
                border: 2px solid #ccc !important;
            }
            
            .type-banner {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            
            .type-banner.employee { background: var(--employee-color) !important; }
            .type-banner.student { background: var(--student-color) !important; }
            .type-banner.visitor { background: var(--visitor-color) !important; }
            
            .sticker-number-display {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            
            .type-employee .sticker-number-display { background: var(--employee-color) !important; }
            .type-student .sticker-number-display { background: var(--student-color) !important; }
            .type-visitor .sticker-number-display { background: var(--visitor-color) !important; }
            
            .institution-row {
                background: #1a4a7c !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            
            .type-badge {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            
            .type-badge.employee { background: var(--employee-color) !important; }
            .type-badge.student { background: var(--student-color) !important; }
            .type-badge.visitor { background: var(--visitor-color) !important; }
        }
    </style>
</head>
<body class="type-<?= esc($applicantType ?? 'visitor') ?>">
    <?php
    // Type labels
    $typeLabels = [
        'employee' => 'EMPLOYEE',
        'student' => 'STUDENT',
        'visitor' => 'VISITOR'
    ];
    $currentType = $applicantType ?? 'visitor';
    $typeLabel = $typeLabels[$currentType] ?? 'VISITOR';
    ?>
    
    <div class="print-container type-<?= esc($currentType) ?>">
        <!-- Type Banner Header -->
        <div class="type-banner <?= esc($currentType) ?>">
            <?= $typeLabel ?>
        </div>
        
        <div class="content-wrapper">
            <div class="sticker-number-display"><?= esc($stickerNumber) ?></div>
            
            <div class="qr-container">
                <img src="<?= esc($qrUrl) ?>" alt="QR Code for <?= esc($stickerNumber) ?>">
            </div>
            
            <!-- Institution Row -->
            <div class="institution-row">
                <img class="cspc-logo" 
                     src="https://i.ibb.co/99cLycKY/CSPC-Logo.png" 
                     alt="CSPC">
                <div class="institution-text">
                    <span class="institution-name">Camarines Sur Polytechnic Colleges</span>
                    <span class="vehicle-pass-label">Vehicle Pass</span>
                </div>
            </div>
            
            <?php if ($sticker): ?>
            <div class="sticker-info">
                <div class="row">
                    <span class="label">Type</span>
                    <span class="value">
                        <span class="type-badge <?= esc($currentType) ?>">
                            <?= $typeLabel ?>
                        </span>
                    </span>
                </div>
                <div class="row">
                    <span class="label">Status</span>
                    <span class="value">
                        <?php
                        $status = $sticker['status'] ?? 'available';
                        $statusClass = 'status-' . strtolower($status);
                        ?>
                        <span class="status-badge <?= $statusClass ?>"><?= ucfirst(esc($status)) ?></span>
                    </span>
                </div>
                
                <?php if (!empty($sticker['vehicle_pass_id'])): ?>
                <div class="row">
                    <span class="label">Application</span>
                    <span class="value"><?= esc($sticker['application_number'] ?? 'N/A') ?></span>
                </div>
                <?php endif; ?>
                
                <?php if (!empty($sticker['student_name'])): ?>
                <div class="row">
                    <span class="label">Assigned To</span>
                    <span class="value"><?= esc($sticker['student_name']) ?></span>
                </div>
                <?php endif; ?>
                
                <?php if (!empty($sticker['assigned_at'])): ?>
                <div class="row">
                    <span class="label">Assigned Date</span>
                    <span class="value"><?= date('M d, Y', strtotime($sticker['assigned_at'])) ?></span>
                </div>
                <?php endif; ?>
                
                <?php if (!empty($sticker['valid_until'])): ?>
                <div class="row">
                    <span class="label">Valid Until</span>
                    <span class="value"><?= date('M d, Y', strtotime($sticker['valid_until'])) ?></span>
                </div>
                <?php endif; ?>
            </div>
            <?php else: ?>
            <div class="sticker-info">
                <div class="row">
                    <span class="label">Type</span>
                    <span class="value">
                        <span class="type-badge <?= esc($currentType) ?>">
                            <?= $typeLabel ?>
                        </span>
                    </span>
                </div>
                <div class="row">
                    <span class="label">Status</span>
                    <span class="value">
                        <span class="status-badge status-available">Available</span>
                    </span>
                </div>
                <div class="row">
                    <span class="label">Note</span>
                    <span class="value">This sticker is in the available pool</span>
                </div>
            </div>
            <?php endif; ?>
            
            <div class="print-instructions">
                <strong>Print Instructions:</strong><br>
                Click the "Print" button below or press <kbd>Ctrl+P</kbd> to print this QR code.
            </div>
            
            <div class="btn-group">
                <button class="btn btn-primary" onclick="window.print()">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="6 9 6 2 18 2 18 9"></polyline>
                        <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                        <rect x="6" y="14" width="12" height="8"></rect>
                    </svg>
                    Print
                </button>
                <a href="<?= base_url('admin/sticker-numbers') ?>" class="btn btn-secondary">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="19" y1="12" x2="5" y2="12"></line>
                        <polyline points="12 19 5 12 12 5"></polyline>
                    </svg>
                    Back
                </a>
            </div>
            
            <!-- Type Legend -->
            <div class="type-legend">
                <div class="legend-item">
                    <div class="legend-color employee"></div>
                    <span>Employee</span>
                </div>
                <div class="legend-item">
                    <div class="legend-color student"></div>
                    <span>Student</span>
                </div>
                <div class="legend-item">
                    <div class="legend-color visitor"></div>
                    <span>Visitor</span>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
