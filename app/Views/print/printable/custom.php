<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Document') ?> - PRODAXSYS</title>
    
    <style>
        @page {
            size: <?= $options['paperSize'] ?? 'A4' ?> <?= $options['orientation'] ?? 'portrait' ?>;
            margin: 0.5in;
        }
        
        @media print {
            body { 
                background: white !important; 
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
                font-size: 11pt;
                line-height: 1.3;
                color: black;
                font-family: 'Arial', sans-serif;
                margin: 0;
                padding: 0;
            }
            
            .document-container { 
                width: 100%; 
                margin: 0;
                padding: 10px;
                box-shadow: none;
                border: none;
            }
            
            .print-header { 
                background-color: #4a5568 !important; 
                color: white !important; 
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
        
        body { 
            font-family: Arial, sans-serif;
            font-size: 12px;
            line-height: 1.4;
            color: #1a202c;
        }
        
        .document-container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            padding: 20px;
        }
        
        .print-header {
            background: linear-gradient(135deg, #4a5568 0%, #2d3748 100%);
            color: white;
            padding: 20px;
            text-align: center;
            border-radius: 8px;
            margin-bottom: 30px;
        }
        
        .header-title {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .content-section {
            background: #f8f9fa;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            min-height: 400px;
        }
        
        .footer-section {
            text-align: center;
            padding: 20px;
            background: #4a5568;
            color: white;
            border-radius: 8px;
        }
        
        /* Basic typography */
        h1, h2, h3, h4, h5, h6 {
            color: #2d3748;
            margin-bottom: 10px;
        }
        
        p {
            margin-bottom: 10px;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        
        table th, table td {
            padding: 8px;
            border: 1px solid #e2e8f0;
            text-align: left;
        }
        
        table th {
            background: #e2e8f0;
            font-weight: bold;
        }
        
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .font-bold { font-weight: bold; }
    </style>
</head>
<body>
    <div class="document-container">
        <!-- Header -->
        <div class="print-header">
            <div class="header-title"><?= esc($title ?? 'Document') ?></div>
            <p>Production and Auxiliary Services System</p>
            <p>Camarines Sur Polytechnic Colleges</p>
            <div style="background: rgba(255,255,255,0.2); padding: 10px; border-radius: 5px; margin-top: 10px;">
                <strong>Generated on <?= date('F j, Y \a\t g:i A') ?></strong>
            </div>
        </div>

        <!-- Content Section -->
        <div class="content-section">
            <?php if (isset($content) && !empty($content)): ?>
                <?= $content ?>
            <?php else: ?>
                <div class="text-center" style="padding: 60px 20px;">
                    <h3 style="color: #666; margin-bottom: 10px;">No Content Available</h3>
                    <p style="color: #888;">The document content is empty or not provided.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Footer -->
        <div class="footer-section">
            <p style="margin: 0 0 10px;"><strong>PRODAXSYS Document</strong></p>
            <p style="margin: 0; font-size: 10px; opacity: 0.8;">
                Production and Auxiliary Services © <?= date('Y') ?> CSPC
            </p>
        </div>
    </div>
</body>
</html>