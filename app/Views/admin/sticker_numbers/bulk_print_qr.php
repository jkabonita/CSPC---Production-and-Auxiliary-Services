<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bulk Print QR Codes - Sticker Numbers</title>
    <style>
        /* Reset and base styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', 'Roboto', 'Helvetica Neue', Arial, sans-serif;
            background-color: #f5f5f5;
            color: #333;
        }
        
        /* Google Fonts import for better typography */
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@500;600;700;800&family=Montserrat:wght@600;700;800&display=swap');
        
        /* ==========================================
           TYPE COLOR DEFINITIONS
           - YELLOW for Employees
           - BLUE for Students
           - VIOLET for Visitors
           ========================================== */
        
        :root {
            /* Employee - Yellow/Orange */
            --employee-primary: #FFD700;
            --employee-secondary: #FFA000;
            --employee-gradient: linear-gradient(135deg, #FFD700 0%, #FFA000 50%, #FF8F00 100%);
            --employee-text: #5D4037;
            --employee-bg: #FFFDE7;
            --employee-border: #FFB300;
            
            /* Student - Blue */
            --student-primary: #2196F3;
            --student-secondary: #1976D2;
            --student-gradient: linear-gradient(135deg, #42A5F5 0%, #2196F3 50%, #1976D2 100%);
            --student-text: #0D47A1;
            --student-bg: #E3F2FD;
            --student-border: #1E88E5;
            
            /* Visitor - Violet/Purple */
            --visitor-primary: #9C27B0;
            --visitor-secondary: #7B1FA2;
            --visitor-gradient: linear-gradient(135deg, #BA68C8 0%, #9C27B0 50%, #7B1FA2 100%);
            --visitor-text: #4A148C;
            --visitor-bg: #F3E5F5;
            --visitor-border: #8E24AA;
        }
        
        /* Print controls - hidden when printing */
        .print-controls {
            background: #2c3e50;
            color: white;
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 100;
        }
        
        .print-controls h1 {
            font-size: 1.2rem;
            font-weight: 500;
        }
        
        .print-controls .btn-group {
            display: flex;
            gap: 10px;
        }
        
        .print-controls button {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.2s;
        }
        
        .btn-print {
            background: #27ae60;
            color: white;
        }
        
        .btn-print:hover {
            background: #219a52;
        }
        
        .btn-back {
            background: #95a5a6;
            color: white;
        }
        
        .btn-back:hover {
            background: #7f8c8d;
        }
        
        .print-info {
            background: #34495e;
            padding: 10px 20px;
            color: #bdc3c7;
            font-size: 0.9rem;
        }
        
        /* Legend for type colors */
        .type-legend {
            background: white;
            padding: 12px 20px;
            display: flex;
            justify-content: center;
            gap: 30px;
            border-bottom: 1px solid #eee;
        }
        
        .legend-item {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.9rem;
            font-weight: 500;
        }
        
        .legend-color {
            width: 24px;
            height: 24px;
            border-radius: 4px;
            border: 2px solid rgba(0,0,0,0.1);
        }
        
        .legend-color.employee { background: var(--employee-gradient); }
        .legend-color.student { background: var(--student-gradient); }
        .legend-color.visitor { background: var(--visitor-gradient); }
        
        /* Page container for screen preview */
        .pages-container {
            padding: 20px;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 30px;
        }
        
        /* Each print page - 8.5 x 13 inches (Folio/Legal) - NO MARGINS */
        .print-page {
            width: 8.5in;
            height: 13in;
            background: white;
            box-shadow: 0 4px 20px rgba(0,0,0,0.15);
            padding: 0;
            display: grid;
            grid-template-columns: 4.25in 4.25in;
            grid-template-rows: 6.5in 6.5in;
            gap: 0;
            position: relative;
        }
        
        /* Each QR code cell - SQUARE layout */
        .qr-cell {
            width: 4.25in;
            height: 6.5in;
            border: 1px solid #ddd;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 0.1in;
            background-color: white;
            position: relative;
            overflow: hidden;
        }
        
        /* Type-specific background colors */
        .qr-cell.type-employee { background-color: var(--employee-bg); }
        .qr-cell.type-student { background-color: var(--student-bg); }
        .qr-cell.type-visitor { background-color: var(--visitor-bg); }
        
        /* CSPC Background Image - behind QR code and texts */
        .qr-cell::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: url('https://i.ibb.co/KxZ9pQsB/CSPC-Background.jpg');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            opacity: 0.3;
            z-index: 0;
            pointer-events: none;
        }
        
        .qr-cell > * {
            position: relative;
            z-index: 1;
        }
        
        /* Type Label Banner at Top */
        .type-banner {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            padding: 14px 0;
            text-align: center;
            font-family: 'Montserrat', 'Segoe UI', sans-serif;
            font-size: 1.4rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 6px;
            z-index: 2;
            color: white;
            text-shadow: 1px 1px 3px rgba(0,0,0,0.3);
        }
        
        .type-banner.employee {
            background: #FFA000;
        }
        
        .type-banner.student {
            background: #1976D2;
        }
        
        .type-banner.visitor {
            background: #7B1FA2;
        }
        
        /* QR Code Container with type-specific border */
        .qr-container {
            background: white;
            border-radius: 24px;
            padding: 8px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            margin-top: 0.55in;
            border: 4px solid transparent;
        }
        
        .type-employee .qr-container { border-color: var(--employee-border); }
        .type-student .qr-container { border-color: var(--student-border); }
        .type-visitor .qr-container { border-color: var(--visitor-border); }
        
        /* QR Code - MAXIMUM SIZE */
        .qr-cell .qr-image {
            width: 3.2in;
            height: 3.2in;
            object-fit: contain;
            display: block;
        }
        
        /* Bottom section with logo + institution name + sticker number */
        .qr-cell .bottom-section {
            margin-top: 0.12in;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        
        .qr-cell .institution-row {
            display: flex;
            align-items: center;
            gap: 12px;
            background: #1a4a7c;
            padding: 10px 20px;
            border-radius: 12px;
        }
        
        .qr-cell .cspc-logo {
            width: 50px;
            height: 50px;
            object-fit: contain;
        }
        
        .qr-cell .institution-text {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 3px;
        }
        
        .qr-cell .institution-name {
            font-size: 0.85rem;
            font-weight: 700;
            color: white;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-family: 'Poppins', 'Segoe UI', sans-serif;
        }
        
        .qr-cell .vehicle-pass-label {
            font-size: 0.7rem;
            font-weight: 600;
            color: #f1c40f;
            text-transform: uppercase;
            letter-spacing: 2px;
            font-family: 'Poppins', 'Segoe UI', sans-serif;
        }
        
        /* Sticker Number with Type-specific styling */
        .qr-cell .sticker-number {
            font-size: 3rem;
            font-weight: 800;
            margin-top: 0.15in;
            letter-spacing: 6px;
            font-family: 'Montserrat', 'Segoe UI', sans-serif;
            padding: 12px 40px;
            border-radius: 16px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
        }
        
        .type-employee .sticker-number {
            background: #FFA000;
            color: white;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.3);
        }
        
        .type-student .sticker-number {
            background: #1976D2;
            color: white;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.2);
        }
        
        .type-visitor .sticker-number {
            background: #7B1FA2;
            color: white;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.2);
        }
        
        /* Empty cell placeholder */
        .qr-cell.empty {
            background-color: #f8f9fa;
            border-style: dotted;
            border-color: #dee2e6;
        }
        
        .qr-cell.empty::before {
            display: none;
        }
        
        .qr-cell.empty::after {
            content: "Empty";
            color: #ccc;
            font-style: italic;
        }
        
        /* Page number - hidden */
        .page-number {
            display: none;
        }
        
        /* Print styles - FULL PAGE, NO MARGINS */
        @media print {
            @page {
                size: 8.5in 13in;
                margin: 0 !important;
            }
            
            html, body {
                width: 8.5in;
                height: 13in;
                margin: 0 !important;
                padding: 0 !important;
                background: white;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            
            .print-controls,
            .print-info,
            .type-legend {
                display: none !important;
            }
            
            .pages-container {
                padding: 0;
                gap: 0;
                margin: 0;
            }
            
            .print-page {
                width: 8.5in;
                height: 13in;
                box-shadow: none;
                page-break-after: always;
                page-break-inside: avoid;
                margin: 0;
                padding: 0;
                gap: 0;
            }
            
            .print-page:last-child {
                page-break-after: auto;
            }
            
            .qr-cell {
                border: 1px solid #ccc;
                padding: 0.05in;
            }
            
            .qr-cell.type-employee { background-color: var(--employee-bg) !important; }
            .qr-cell.type-student { background-color: var(--student-bg) !important; }
            .qr-cell.type-visitor { background-color: var(--visitor-bg) !important; }
            
            .qr-container {
                padding: 8px;
            }
            
            .qr-cell .qr-image {
                width: 3.1in;
                height: 3.1in;
            }
            
            .qr-cell::before {
                opacity: 0.25;
            }
            
            .type-banner {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            
            .type-banner.employee { background: #FFA000 !important; }
            .type-banner.student { background: #1976D2 !important; }
            .type-banner.visitor { background: #7B1FA2 !important; }
            
            .qr-cell .institution-row {
                background: #1a4a7c !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            
            .qr-cell .bottom-section {
                margin-top: 0.08in;
            }
            
            .qr-cell .sticker-number {
                font-size: 2.8rem;
                margin-top: 0.1in;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            
            .type-employee .sticker-number { background: #FFA000 !important; }
            .type-student .sticker-number { background: #1976D2 !important; }
            .type-visitor .sticker-number { background: #7B1FA2 !important; }
            
            .page-number {
                display: none !important;
            }
        }
        
        /* No stickers message */
        .no-stickers {
            text-align: center;
            padding: 60px;
            color: #666;
        }
        
        .no-stickers h2 {
            color: #e74c3c;
            margin-bottom: 15px;
        }
    </style>
</head>
<body>
    <!-- Print Controls -->
    <div class="print-controls">
        <h1>Bulk Print QR Codes</h1>
        <div class="btn-group">
            <button class="btn-back" onclick="window.close();">
                Close
            </button>
            <button class="btn-print" onclick="window.print();">
                Print All
            </button>
        </div>
    </div>
    
    <div class="print-info">
        Paper Size: 8.5" x 13" (Folio) | 4 QR codes per page | Total: <?= count($stickers) ?> sticker(s) on <?= ceil(count($stickers) / 4) ?> page(s)
    </div>
    
    <!-- Type Legend -->
    <div class="type-legend">
        <div class="legend-item">
            <div class="legend-color employee"></div>
            <span>YELLOW - Employees</span>
        </div>
        <div class="legend-item">
            <div class="legend-color student"></div>
            <span>BLUE - Students</span>
        </div>
        <div class="legend-item">
            <div class="legend-color visitor"></div>
            <span>VIOLET - Visitors</span>
        </div>
    </div>
    
    <!-- Pages Container -->
    <div class="pages-container">
        <?php if (empty($stickers)): ?>
            <div class="no-stickers">
                <h2>No Stickers Selected</h2>
                <p>Please go back and select stickers to print.</p>
                <button class="btn-back" onclick="window.close();" style="margin-top: 20px; padding: 10px 30px;">
                    Go Back
                </button>
            </div>
        <?php else: ?>
            <?php 
            // Calculate pages needed (4 QR codes per page)
            $totalPages = ceil(count($stickers) / 4);
            $stickerIndex = 0;
            
            // Type labels for display
            $typeLabels = [
                'employee' => 'EMPLOYEE',
                'student' => 'STUDENT',
                'visitor' => 'VISITOR'
            ];
            
            for ($page = 1; $page <= $totalPages; $page++): 
            ?>
                <div class="print-page">
                    <?php for ($cell = 0; $cell < 4; $cell++): ?>
                        <?php if ($stickerIndex < count($stickers)): 
                            $sticker = $stickers[$stickerIndex];
                            $applicantType = $stickersData[$sticker] ?? 'visitor';
                            $typeLabel = $typeLabels[$applicantType] ?? 'VISITOR';
                            $stickerIndex++;
                        ?>
                            <div class="qr-cell type-<?= esc($applicantType) ?>">
                                <!-- Type Banner at Top -->
                                <div class="type-banner <?= esc($applicantType) ?>">
                                    <?= $typeLabel ?>
                                </div>
                                
                                <!-- QR Code with border -->
                                <div class="qr-container">
                                    <img class="qr-image" 
                                         src="<?= base_url('admin/sticker-numbers/qr/' . $sticker) ?>" 
                                         alt="QR Code for <?= esc($sticker) ?>">
                                </div>
                                
                                <!-- Bottom: Logo + Institution Name + Sticker Number -->
                                <div class="bottom-section">
                                    <div class="institution-row">
                                        <img class="cspc-logo" 
                                             src="https://i.ibb.co/99cLycKY/CSPC-Logo.png" 
                                             alt="CSPC">
                                        <div class="institution-text">
                                            <span class="institution-name">Camarines Sur Polytechnic Colleges</span>
                                            <span class="vehicle-pass-label">Vehicle Pass</span>
                                        </div>
                                    </div>
                                    <div class="sticker-number"><?= esc($sticker) ?></div>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="qr-cell empty"></div>
                        <?php endif; ?>
                    <?php endfor; ?>
                    <div class="page-number">Page <?= $page ?> of <?= $totalPages ?></div>
                </div>
            <?php endfor; ?>
        <?php endif; ?>
    </div>
    
    <script>
        console.log('[BULK-PRINT] Loaded <?= count($stickers) ?> stickers for printing');
    </script>
</body>
</html>
