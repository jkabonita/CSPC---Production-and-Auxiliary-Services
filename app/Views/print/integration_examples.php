<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Print Preview Integration Examples - PRODAXSYS</title>
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    
    <!-- Print Preview Integration -->
    <script src="<?= base_url('assets/js/print-preview/print-preview-integration.js') ?>"></script>
    
    <style>
        .code-block {
            background: #1f2937;
            color: #f3f4f6;
            padding: 1rem;
            border-radius: 0.5rem;
            font-family: 'Courier New', monospace;
            font-size: 0.875rem;
            line-height: 1.5;
            overflow-x: auto;
        }
        
        .example-card {
            transition: all 0.3s ease;
        }
        
        .example-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
        }
    </style>
</head>
<body class="bg-gray-100 min-h-screen">
    <!-- Header -->
    <header class="bg-gradient-to-r from-blue-600 to-blue-800 text-white py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center">
                <h1 class="text-4xl font-bold mb-2">Print Preview Integration Examples</h1>
                <p class="text-blue-100 text-lg">Learn how to implement print preview functionality across PRODAXSYS</p>
            </div>
        </div>
    </header>

    <!-- Content -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <!-- Introduction -->
        <div class="bg-white rounded-lg shadow-lg p-8 mb-12">
            <h2 class="text-2xl font-bold text-gray-800 mb-4">
                <i class="fas fa-info-circle text-blue-600 mr-2"></i>
                Overview
            </h2>
            <p class="text-gray-600 mb-4">
                The Print Preview System provides a consistent and user-friendly way to preview documents before printing or downloading as PDF. 
                All print functions in PRODAXSYS now include preview functionality to improve user experience and print quality.
            </p>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-6">
                <div class="bg-blue-50 p-4 rounded-lg text-center">
                    <i class="fas fa-eye text-blue-600 text-2xl mb-2"></i>
                    <h3 class="font-bold text-gray-800">Preview First</h3>
                    <p class="text-sm text-gray-600">Always preview before printing</p>
                </div>
                <div class="bg-green-50 p-4 rounded-lg text-center">
                    <i class="fas fa-file-pdf text-green-600 text-2xl mb-2"></i>
                    <h3 class="font-bold text-gray-800">PDF Export</h3>
                    <p class="text-sm text-gray-600">Export to PDF from preview</p>
                </div>
                <div class="bg-purple-50 p-4 rounded-lg text-center">
                    <i class="fas fa-cogs text-purple-600 text-2xl mb-2"></i>
                    <h3 class="font-bold text-gray-800">Configurable</h3>
                    <p class="text-sm text-gray-600">Customizable options and styles</p>
                </div>
            </div>
        </div>

        <!-- Example 1: Simple Receipt Preview -->
        <div class="example-card bg-white rounded-lg shadow-lg p-8 mb-8">
            <h3 class="text-xl font-bold text-gray-800 mb-4">
                <i class="fas fa-receipt text-green-600 mr-2"></i>
                Example 1: Receipt Preview
            </h3>
            <p class="text-gray-600 mb-4">
                The simplest way to add print preview to a receipt. Just add the <code class="bg-gray-200 px-2 py-1 rounded text-sm">data-print-preview</code> attribute.
            </p>
            
            <!-- Demo Button -->
            <div class="mb-4">
                <button data-print-preview="receipt" 
                        data-order-id="1"
                        data-title="Sample Receipt Preview"
                        class="bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition-all duration-200">
                    <i class="fas fa-eye mr-2"></i>Preview Sample Receipt
                </button>
            </div>
            
            <!-- Code Example -->
            <details class="mb-4">
                <summary class="cursor-pointer text-blue-600 font-medium hover:text-blue-800">Show HTML Code</summary>
                <div class="code-block mt-2">
&lt;button data-print-preview="receipt" 
        data-order-id="1"
        data-title="Sample Receipt Preview"
        class="bg-blue-600 text-white px-6 py-3 rounded-lg"&gt;
    &lt;i class="fas fa-eye mr-2"&gt;&lt;/i&gt;Preview Receipt
&lt;/button&gt;
                </div>
            </details>
        </div>

        <!-- Example 2: Sales Report Preview -->
        <div class="example-card bg-white rounded-lg shadow-lg p-8 mb-8">
            <h3 class="text-xl font-bold text-gray-800 mb-4">
                <i class="fas fa-chart-line text-purple-600 mr-2"></i>
                Example 2: Sales Report Preview
            </h3>
            <p class="text-gray-600 mb-4">
                Preview sales reports with custom data and options. This example shows how to pass report parameters.
            </p>
            
            <!-- Demo Button -->
            <div class="mb-4">
                <button onclick="showSalesReportPreview()" 
                        class="bg-purple-600 text-white px-6 py-3 rounded-lg hover:bg-purple-700 transition-all duration-200">
                    <i class="fas fa-chart-bar mr-2"></i>Preview Sales Report
                </button>
            </div>
            
            <!-- Code Example -->
            <details class="mb-4">
                <summary class="cursor-pointer text-blue-600 font-medium hover:text-blue-800">Show JavaScript Code</summary>
                <div class="code-block mt-2">
function showSalesReportPreview() {
    const reportData = {
        start_date: '2024-01-01',
        end_date: '2024-12-31',
        filters: { college: 'all' }
    };
    
    PrintPreview.report('sales_report', reportData);
}

// Or using HTML attributes:
&lt;button data-print-preview="sales_report"
        data-start-date="2024-01-01"
        data-end-date="2024-12-31"
        data-title="Sales Report Preview"&gt;
    Preview Sales Report
&lt;/button&gt;
                </div>
            </details>
        </div>

        <!-- Example 3: Custom Document Preview -->
        <div class="example-card bg-white rounded-lg shadow-lg p-8 mb-8">
            <h3 class="text-xl font-bold text-gray-800 mb-4">
                <i class="fas fa-file-alt text-orange-600 mr-2"></i>
                Example 3: Custom Document Preview
            </h3>
            <p class="text-gray-600 mb-4">
                Create custom document previews with your own HTML content. Perfect for dynamic reports or custom documents.
            </p>
            
            <!-- Demo Button -->
            <div class="mb-4">
                <button onclick="showCustomDocumentPreview()" 
                        class="bg-orange-600 text-white px-6 py-3 rounded-lg hover:bg-orange-700 transition-all duration-200">
                    <i class="fas fa-file-alt mr-2"></i>Preview Custom Document
                </button>
            </div>
            
            <!-- Code Example -->
            <details class="mb-4">
                <summary class="cursor-pointer text-blue-600 font-medium hover:text-blue-800">Show JavaScript Code</summary>
                <div class="code-block mt-2">
function showCustomDocumentPreview() {
    const customData = {
        title: 'Student Activity Report',
        content: `
            &lt;h2&gt;Activity Summary&lt;/h2&gt;
            &lt;p&gt;This is a custom document with dynamic content.&lt;/p&gt;
            &lt;table class="w-full border"&gt;
                &lt;tr&gt;&lt;th&gt;Activity&lt;/th&gt;&lt;th&gt;Date&lt;/th&gt;&lt;th&gt;Status&lt;/th&gt;&lt;/tr&gt;
                &lt;tr&gt;&lt;td&gt;Event 1&lt;/td&gt;&lt;td&gt;2024-01-15&lt;/td&gt;&lt;td&gt;Completed&lt;/td&gt;&lt;/tr&gt;
            &lt;/table&gt;
        `
    };
    
    // Use the preview system
    printPreviewInstance.showPreview('custom', customData, {
        title: 'Custom Document Preview',
        orientation: 'portrait',
        paperSize: 'A4'
    });
}
                </div>
            </details>
        </div>

        <!-- Example 4: Form Integration -->
        <div class="example-card bg-white rounded-lg shadow-lg p-8 mb-8">
            <h3 class="text-xl font-bold text-gray-800 mb-4">
                <i class="fas fa-wpforms text-indigo-600 mr-2"></i>
                Example 4: Form Data Integration
            </h3>
            <p class="text-gray-600 mb-4">
                Integrate print preview with forms to capture user input and include it in the preview.
            </p>
            
            <!-- Demo Form -->
            <form id="sample-form" class="mb-4 space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Student Name</label>
                        <input type="text" name="student_name" value="John Doe" 
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Student ID</label>
                        <input type="text" name="student_id" value="2024-001234" 
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Report Type</label>
                    <select name="report_type" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        <option value="academic">Academic Report</option>
                        <option value="financial">Financial Report</option>
                        <option value="activity">Activity Report</option>
                    </select>
                </div>
                
                <button type="button" 
                        data-print-preview="custom"
                        data-source="form"
                        data-title="Student Report Preview"
                        class="bg-indigo-600 text-white px-6 py-3 rounded-lg hover:bg-indigo-700 transition-all duration-200">
                    <i class="fas fa-eye mr-2"></i>Preview Form Report
                </button>
            </form>
            
            <!-- Code Example -->
            <details class="mb-4">
                <summary class="cursor-pointer text-blue-600 font-medium hover:text-blue-800">Show HTML Code</summary>
                <div class="code-block mt-2">
&lt;form id="sample-form"&gt;
    &lt;input type="text" name="student_name" /&gt;
    &lt;input type="text" name="student_id" /&gt;
    &lt;select name="report_type"&gt;...&lt;/select&gt;
    
    &lt;button type="button" 
            data-print-preview="custom"
            data-source="form"
            data-title="Student Report Preview"&gt;
        Preview Form Report
    &lt;/button&gt;
&lt;/form&gt;
                </div>
            </details>
        </div>

        <!-- Integration Guide -->
        <div class="bg-white rounded-lg shadow-lg p-8 mb-8">
            <h2 class="text-2xl font-bold text-gray-800 mb-6">
                <i class="fas fa-cogs text-blue-600 mr-2"></i>
                Integration Guide
            </h2>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                <!-- HTML Attributes -->
                <div>
                    <h3 class="text-lg font-bold text-gray-800 mb-4">HTML Attributes</h3>
                    <div class="space-y-3">
                        <div class="bg-gray-50 p-3 rounded">
                            <code class="text-sm font-mono text-blue-600">data-print-preview</code>
                            <p class="text-sm text-gray-600 mt-1">Document type (receipt, sales_report, etc.)</p>
                        </div>
                        <div class="bg-gray-50 p-3 rounded">
                            <code class="text-sm font-mono text-blue-600">data-title</code>
                            <p class="text-sm text-gray-600 mt-1">Preview window title</p>
                        </div>
                        <div class="bg-gray-50 p-3 rounded">
                            <code class="text-sm font-mono text-blue-600">data-source</code>
                            <p class="text-sm text-gray-600 mt-1">Data source: form, attributes, function</p>
                        </div>
                        <div class="bg-gray-50 p-3 rounded">
                            <code class="text-sm font-mono text-blue-600">data-orientation</code>
                            <p class="text-sm text-gray-600 mt-1">Portrait or landscape</p>
                        </div>
                        <div class="bg-gray-50 p-3 rounded">
                            <code class="text-sm font-mono text-blue-600">data-paper-size</code>
                            <p class="text-sm text-gray-600 mt-1">A4, Letter, Legal</p>
                        </div>
                    </div>
                </div>
                
                <!-- JavaScript API -->
                <div>
                    <h3 class="text-lg font-bold text-gray-800 mb-4">JavaScript API</h3>
                    <div class="space-y-3">
                        <div class="bg-gray-50 p-3 rounded">
                            <code class="text-sm font-mono text-blue-600">PrintPreview.receipt(orderId)</code>
                            <p class="text-sm text-gray-600 mt-1">Quick receipt preview</p>
                        </div>
                        <div class="bg-gray-50 p-3 rounded">
                            <code class="text-sm font-mono text-blue-600">PrintPreview.report(type, data)</code>
                            <p class="text-sm text-gray-600 mt-1">Quick report preview</p>
                        </div>
                        <div class="bg-gray-50 p-3 rounded">
                            <code class="text-sm font-mono text-blue-600">printPreviewInstance.showPreview()</code>
                            <p class="text-sm text-gray-600 mt-1">Full preview with options</p>
                        </div>
                        <div class="bg-gray-50 p-3 rounded">
                            <code class="text-sm font-mono text-blue-600">PrintPreview.showLoading()</code>
                            <p class="text-sm text-gray-600 mt-1">Show loading overlay</p>
                        </div>
                        <div class="bg-gray-50 p-3 rounded">
                            <code class="text-sm font-mono text-blue-600">PrintPreview.showError()</code>
                            <p class="text-sm text-gray-600 mt-1">Show error message</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Best Practices -->
        <div class="bg-white rounded-lg shadow-lg p-8">
            <h2 class="text-2xl font-bold text-gray-800 mb-6">
                <i class="fas fa-lightbulb text-yellow-600 mr-2"></i>
                Best Practices
            </h2>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="space-y-4">
                    <div class="flex items-start space-x-3">
                        <div class="flex-shrink-0 w-6 h-6 bg-green-100 rounded-full flex items-center justify-center">
                            <i class="fas fa-check text-green-600 text-sm"></i>
                        </div>
                        <div>
                            <h4 class="font-bold text-gray-800">Always Preview First</h4>
                            <p class="text-sm text-gray-600">Replace direct print buttons with preview buttons for better UX.</p>
                        </div>
                    </div>
                    
                    <div class="flex items-start space-x-3">
                        <div class="flex-shrink-0 w-6 h-6 bg-green-100 rounded-full flex items-center justify-center">
                            <i class="fas fa-check text-green-600 text-sm"></i>
                        </div>
                        <div>
                            <h4 class="font-bold text-gray-800">Descriptive Titles</h4>
                            <p class="text-sm text-gray-600">Use clear, descriptive titles for preview windows.</p>
                        </div>
                    </div>
                    
                    <div class="flex items-start space-x-3">
                        <div class="flex-shrink-0 w-6 h-6 bg-green-100 rounded-full flex items-center justify-center">
                            <i class="fas fa-check text-green-600 text-sm"></i>
                        </div>
                        <div>
                            <h4 class="font-bold text-gray-800">Error Handling</h4>
                            <p class="text-sm text-gray-600">Handle preview errors gracefully with fallback options.</p>
                        </div>
                    </div>
                </div>
                
                <div class="space-y-4">
                    <div class="flex items-start space-x-3">
                        <div class="flex-shrink-0 w-6 h-6 bg-yellow-100 rounded-full flex items-center justify-center">
                            <i class="fas fa-exclamation text-yellow-600 text-sm"></i>
                        </div>
                        <div>
                            <h4 class="font-bold text-gray-800">Loading States</h4>
                            <p class="text-sm text-gray-600">Show loading indicators for better perceived performance.</p>
                        </div>
                    </div>
                    
                    <div class="flex items-start space-x-3">
                        <div class="flex-shrink-0 w-6 h-6 bg-yellow-100 rounded-full flex items-center justify-center">
                            <i class="fas fa-exclamation text-yellow-600 text-sm"></i>
                        </div>
                        <div>
                            <h4 class="font-bold text-gray-800">Mobile Friendly</h4>
                            <p class="text-sm text-gray-600">Ensure preview works well on mobile devices.</p>
                        </div>
                    </div>
                    
                    <div class="flex items-start space-x-3">
                        <div class="flex-shrink-0 w-6 h-6 bg-yellow-100 rounded-full flex items-center justify-center">
                            <i class="fas fa-exclamation text-yellow-600 text-sm"></i>
                        </div>
                        <div>
                            <h4 class="font-bold text-gray-800">Keyboard Shortcuts</h4>
                            <p class="text-sm text-gray-600">Support Ctrl+P for preview and Escape for cancel.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="bg-gray-800 text-white py-8 mt-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <p class="text-gray-400">
                Print Preview Integration Examples - PRODAXSYS © <?= date('Y') ?> CSPC
            </p>
        </div>
    </footer>

    <!-- JavaScript for Examples -->
    <script>
        // Example functions
        function showSalesReportPreview() {
            const reportData = {
                start_date: '2024-01-01',
                end_date: '2024-12-31',
                salesData: [
                    {
                        order_number: 'ORD20240001',
                        order_date: '2024-01-15',
                        customer_name: 'Juan Dela Cruz',
                        college: 'College of Engineering',
                        total_amount: 450.00,
                        status: 'completed'
                    },
                    {
                        order_number: 'ORD20240002',
                        order_date: '2024-01-16',
                        customer_name: 'Maria Santos',
                        college: 'College of Business',
                        total_amount: 325.50,
                        status: 'completed'
                    }
                ]
            };
            
            PrintPreview.report('sales_report', reportData);
        }
        
        function showCustomDocumentPreview() {
            const customData = {
                title: 'Student Activity Report',
                content: `
                    <h2 style="color: #2d3748; margin-bottom: 20px;">Activity Summary</h2>
                    <p style="margin-bottom: 15px;">This is a custom document with dynamic content generated from form data.</p>
                    
                    <h3 style="color: #4a5568; margin: 20px 0 10px;">Recent Activities</h3>
                    <table style="width: 100%; border-collapse: collapse; margin-bottom: 20px;">
                        <thead>
                            <tr style="background: #f7fafc;">
                                <th style="padding: 12px; border: 1px solid #e2e8f0; text-align: left;">Activity</th>
                                <th style="padding: 12px; border: 1px solid #e2e8f0; text-align: left;">Date</th>
                                <th style="padding: 12px; border: 1px solid #e2e8f0; text-align: left;">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td style="padding: 10px; border: 1px solid #e2e8f0;">Campus Event Participation</td>
                                <td style="padding: 10px; border: 1px solid #e2e8f0;">2024-01-15</td>
                                <td style="padding: 10px; border: 1px solid #e2e8f0;">
                                    <span style="background: #c6f6d5; color: #22543d; padding: 4px 8px; border-radius: 4px; font-size: 12px;">Completed</span>
                                </td>
                            </tr>
                            <tr>
                                <td style="padding: 10px; border: 1px solid #e2e8f0;">Library Workshop</td>
                                <td style="padding: 10px; border: 1px solid #e2e8f0;">2024-01-20</td>
                                <td style="padding: 10px; border: 1px solid #e2e8f0;">
                                    <span style="background: #c6f6d5; color: #22543d; padding: 4px 8px; border-radius: 4px; font-size: 12px;">Completed</span>
                                </td>
                            </tr>
                            <tr>
                                <td style="padding: 10px; border: 1px solid #e2e8f0;">Community Service</td>
                                <td style="padding: 10px; border: 1px solid #e2e8f0;">2024-01-25</td>
                                <td style="padding: 10px; border: 1px solid #e2e8f0;">
                                    <span style="background: #fed7d7; color: #742a2a; padding: 4px 8px; border-radius: 4px; font-size: 12px;">Pending</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    
                    <div style="background: #ebf8ff; border: 1px solid #90cdf4; border-radius: 8px; padding: 16px; margin-top: 20px;">
                        <h4 style="color: #2c5282; margin: 0 0 8px;">Summary</h4>
                        <p style="margin: 0; color: #2d3748;">Total activities completed: 2 out of 3</p>
                    </div>
                `
            };
            
            // Use the preview system
            printPreviewInstance.showPreview('custom', customData, {
                title: 'Custom Student Activity Report',
                orientation: 'portrait',
                paperSize: 'A4'
            });
        }
        
        // Override form data processing for the example
        window.getFormReportData = function() {
            const form = document.getElementById('sample-form');
            const formData = new FormData(form);
            const data = {};
            
            for (let [key, value] of formData.entries()) {
                data[key] = value;
            }
            
            // Generate custom content based on form data
            const content = `
                <h2>Student Report: ${data.student_name}</h2>
                <p><strong>Student ID:</strong> ${data.student_id}</p>
                <p><strong>Report Type:</strong> ${data.report_type}</p>
                <p><strong>Generated:</strong> ${new Date().toLocaleDateString()}</p>
                
                <div style="background: #f7fafc; padding: 20px; border-radius: 8px; margin: 20px 0;">
                    <h3>Report Details</h3>
                    <p>This is a dynamically generated report based on the form data above. 
                       The content can be customized based on the report type and other parameters.</p>
                </div>
            `;
            
            return {
                title: `${data.report_type.charAt(0).toUpperCase() + data.report_type.slice(1)} Report - ${data.student_name}`,
                content: content
            };
        };
        
        console.log('🎉 Print Preview Integration Examples loaded!');
    </script>
</body>
</html>