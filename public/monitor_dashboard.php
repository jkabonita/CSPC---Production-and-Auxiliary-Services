<?php
if (getenv('CI_ENVIRONMENT') !== 'development') { http_response_code(404); exit('Not found'); }
/**
 * Real-Time Order Monitoring Dashboard
 * AJAX-powered live monitoring with 5-second updates
 * Comprehensive logging visualization
 */

require_once __DIR__ . '/../vendor/autoload.php';

// Load CodeIgniter
$pathsConfig = FCPATH . '../app/Config/Paths.php';
require realpath($pathsConfig) ?: $pathsConfig;

$paths = new Config\Paths();
$bootstrap = rtrim($paths->systemDirectory, '\\/ ') . '/bootstrap.php';
$app = require realpath($bootstrap) ?: $bootstrap;
$app->initialize();

$context = is_cli() ? 'php-cli' : 'web';
$app->setContext($context);

$db = \Config\Database::connect();

// AJAX Endpoint - Return JSON data
if (isset($_GET['ajax']) && $_GET['ajax'] === 'status') {
    header('Content-Type: application/json');
    
    try {
        // Get order statistics
        $stats = [
            'total' => $db->table('orders')->countAllResults(),
            'pending' => $db->table('orders')->where('status', 'pending')->countAllResults(),
            'confirmed' => $db->table('orders')->where('status', 'confirmed')->countAllResults(),
            'ready' => $db->table('orders')->where('status', 'ready')->countAllResults(),
            'completed' => $db->table('orders')->where('status', 'completed')->countAllResults(),
            'cancelled' => $db->table('orders')->where('status', 'cancelled')->countAllResults(),
        ];
        
        // Get recent orders
        $recentOrders = $db->table('orders o')
            ->select('o.id, o.order_number, o.status, o.total_amount, o.created_at, o.updated_at, sa.email, sp.name as student_name')
            ->join('students_auth sa', 'o.student_id = sa.id', 'left')
            ->join('student_profiles sp', 'sa.id = sp.student_id', 'left')
            ->orderBy('o.updated_at', 'DESC')
            ->limit(10)
            ->get()->getResultArray();
        
        // Get recent logs
        $logFile = WRITEPATH . 'logs/log-' . date('Y-m-d') . '.log';
        $recentLogs = [];
        if (file_exists($logFile)) {
            $logs = file($logFile);
            $orderLogs = array_filter($logs, function($line) {
                return strpos($line, '[ORDER-MONITOR]') !== false || 
                       strpos($line, '[ORDER-EMAIL]') !== false ||
                       strpos($line, '[ORDER-STATUS-UPDATE]') !== false ||
                       strpos($line, '[AUTO-CANCEL]') !== false;
            });
            $recentLogs = array_slice(array_reverse($orderLogs), 0, 50);
        }
        
        // Get monitoring status
        $monitoringActive = false;
        $monitorLogFile = WRITEPATH . 'logs/log-' . date('Y-m-d') . '.log';
        if (file_exists($monitorLogFile)) {
            $lastMinuteLogs = file($monitorLogFile);
            $recentMonitorLogs = array_filter($lastMinuteLogs, function($line) {
                // Check if log is from last 60 seconds
                if (preg_match('/(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})/', $line, $matches)) {
                    $logTime = strtotime($matches[1]);
                    return (time() - $logTime) < 60 && strpos($line, '[ORDER-MONITOR]') !== false;
                }
                return false;
            });
            $monitoringActive = count($recentMonitorLogs) > 0;
        }
        
        echo json_encode([
            'success' => true,
            'stats' => $stats,
            'orders' => $recentOrders,
            'logs' => $recentLogs,
            'monitoring_active' => $monitoringActive,
            'timestamp' => date('Y-m-d H:i:s')
        ]);
    } catch (\Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
    exit;
}

// AJAX Endpoint - Trigger status change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_status') {
    header('Content-Type: application/json');
    
    $orderId = $_POST['order_id'] ?? null;
    $newStatus = $_POST['new_status'] ?? null;
    
    if ($orderId && $newStatus) {
        try {
            // Log the manual status change
            log_message('info', "[MANUAL-TEST] Changing order {$orderId} to status: {$newStatus}");
            
            $updated = $db->table('orders')
                ->where('id', $orderId)
                ->update([
                    'status' => $newStatus,
                    'updated_at' => date('Y-m-d H:i:s')
                ]);
            
            if ($updated) {
                log_message('info', "[MANUAL-TEST] ✅ Order {$orderId} status changed to {$newStatus} successfully");
                
                echo json_encode([
                    'success' => true,
                    'message' => "Status changed to '{$newStatus}'. Monitoring will detect this within 3-5 seconds!"
                ]);
            } else {
                log_message('error', "[MANUAL-TEST] ❌ Failed to change order {$orderId} status");
                echo json_encode([
                    'success' => false,
                    'message' => 'Failed to update order status'
                ]);
            }
        } catch (\Exception $e) {
            log_message('error', "[MANUAL-TEST] Exception: " . $e->getMessage());
            echo json_encode([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Missing order_id or new_status'
        ]);
    }
    exit;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Real-Time Order Monitoring Dashboard - ProdAxSys</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @keyframes pulse-ring {
            0% { transform: scale(0.95); opacity: 1; }
            50% { transform: scale(1); opacity: 0.7; }
            100% { transform: scale(0.95); opacity: 1; }
        }
        
        .pulse-ring {
            animation: pulse-ring 2s infinite;
        }
        
        @keyframes slide-in {
            from { transform: translateX(-100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        
        .log-entry {
            animation: slide-in 0.3s ease-out;
        }
        
        .status-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 0.375rem;
            font-size: 0.875rem;
            font-weight: 600;
        }
        
        .status-pending { background-color: #fef3c7; color: #d97706; }
        .status-confirmed { background-color: #dbeafe; color: #2563eb; }
        .status-ready { background-color: #dcfce7; color: #16a34a; }
        .status-completed { background-color: #e5e7eb; color: #4b5563; }
        .status-cancelled { background-color: #fee2e2; color: #dc2626; }
        
        .monitoring-active {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            box-shadow: 0 0 20px rgba(16, 185, 129, 0.5);
        }
        
        .monitoring-inactive {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
        }
        
        .stat-card {
            transition: transform 0.2s, box-shadow 0.2s;
        }
        
        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }
        
        .log-line {
            font-family: 'Courier New', monospace;
            font-size: 0.75rem;
            line-height: 1.4;
            padding: 0.5rem;
            border-left: 3px solid #3b82f6;
            background-color: #f8fafc;
            margin-bottom: 0.25rem;
        }
        
        .log-line.success {
            border-left-color: #10b981;
            background-color: #f0fdf4;
        }
        
        .log-line.error {
            border-left-color: #ef4444;
            background-color: #fef2f2;
        }
        
        .log-line.warning {
            border-left-color: #f59e0b;
            background-color: #fffbeb;
        }
    </style>
</head>
<body class="bg-gray-50">
    <div class="container mx-auto px-4 py-6">
        <!-- Header -->
        <div class="bg-gradient-to-r from-blue-600 to-blue-800 text-white rounded-lg shadow-lg p-6 mb-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold mb-2">📊 Real-Time Order Monitoring Dashboard</h1>
                    <p class="text-blue-100">Live monitoring with 5-second AJAX updates</p>
                </div>
                <div id="monitoringStatus" class="monitoring-inactive text-white px-6 py-3 rounded-lg font-bold text-center">
                    <div class="flex items-center">
                        <div class="pulse-ring w-3 h-3 bg-white rounded-full mr-2"></div>
                        <span id="statusText">CHECKING...</span>
                    </div>
                    <div class="text-xs mt-1" id="lastUpdate">Initializing...</div>
                </div>
            </div>
        </div>
        
        <!-- Alert Container -->
        <div id="alertContainer"></div>
        
        <!-- Statistics Cards -->
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4 mb-6">
            <div class="stat-card bg-white rounded-lg shadow-md p-4">
                <div class="text-gray-500 text-sm font-semibold uppercase">Total</div>
                <div id="stat-total" class="text-3xl font-bold text-gray-800">0</div>
            </div>
            <div class="stat-card bg-white rounded-lg shadow-md p-4">
                <div class="text-yellow-600 text-sm font-semibold uppercase">Pending</div>
                <div id="stat-pending" class="text-3xl font-bold text-yellow-600">0</div>
            </div>
            <div class="stat-card bg-white rounded-lg shadow-md p-4">
                <div class="text-blue-600 text-sm font-semibold uppercase">Confirmed</div>
                <div id="stat-confirmed" class="text-3xl font-bold text-blue-600">0</div>
            </div>
            <div class="stat-card bg-white rounded-lg shadow-md p-4">
                <div class="text-green-600 text-sm font-semibold uppercase">Ready</div>
                <div id="stat-ready" class="text-3xl font-bold text-green-600">0</div>
            </div>
            <div class="stat-card bg-white rounded-lg shadow-md p-4">
                <div class="text-gray-600 text-sm font-semibold uppercase">Completed</div>
                <div id="stat-completed" class="text-3xl font-bold text-gray-600">0</div>
            </div>
            <div class="stat-card bg-white rounded-lg shadow-md p-4">
                <div class="text-red-600 text-sm font-semibold uppercase">Cancelled</div>
                <div id="stat-cancelled" class="text-3xl font-bold text-red-600">0</div>
            </div>
        </div>
        
        <!-- Main Content Grid -->
        <div class="grid lg:grid-cols-2 gap-6">
            <!-- Recent Orders -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-xl font-bold text-gray-800">📦 Recent Orders (Latest 10)</h2>
                    <div class="flex items-center text-sm text-gray-500">
                        <div class="w-2 h-2 bg-green-500 rounded-full mr-2 pulse-ring"></div>
                        Live
                    </div>
                </div>
                
                <div id="ordersContainer" class="space-y-2 max-h-96 overflow-y-auto">
                    <p class="text-gray-500 italic text-center py-8">Loading orders...</p>
                </div>
            </div>
            
            <!-- Live Logs -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-xl font-bold text-gray-800">📝 Live Activity Logs (Last 50)</h2>
                    <button onclick="clearLogs()" class="text-sm bg-red-500 hover:bg-red-600 text-white px-3 py-1 rounded">
                        Clear View
                    </button>
                </div>
                
                <div id="logsContainer" class="space-y-1 max-h-96 overflow-y-auto bg-gray-50 p-3 rounded">
                    <p class="text-gray-500 italic text-center py-8">Waiting for activity...</p>
                </div>
            </div>
        </div>
        
        <!-- Instructions -->
        <div class="bg-blue-50 border-l-4 border-blue-500 p-6 mt-6 rounded-lg">
            <h3 class="text-lg font-bold text-blue-900 mb-3">🚀 How to Test Real-Time Monitoring</h3>
            <div class="grid md:grid-cols-2 gap-4 text-sm">
                <div>
                    <p class="font-semibold text-blue-800 mb-2">Step 1: Start Monitoring System</p>
                    <code class="bg-blue-100 px-2 py-1 rounded block">php spark orders:monitor-status</code>
                    <p class="text-blue-700 mt-1">Run this in a separate terminal window</p>
                </div>
                <div>
                    <p class="font-semibold text-blue-800 mb-2">Step 2: Watch This Dashboard</p>
                    <p class="text-blue-700">This page auto-updates every 5 seconds</p>
                    <p class="text-blue-700">Status indicator will turn GREEN when monitoring is active</p>
                </div>
                <div>
                    <p class="font-semibold text-blue-800 mb-2">Step 3: Trigger Changes</p>
                    <p class="text-blue-700">Click "Change Status" buttons on order cards</p>
                    <p class="text-blue-700">Watch logs update in real-time!</p>
                </div>
                <div>
                    <p class="font-semibold text-blue-800 mb-2">Step 4: Verify Emails</p>
                    <p class="text-blue-700">Check inbox for automatic emails</p>
                    <p class="text-blue-700">Emails sent within 3-5 seconds of status change</p>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        let updateInterval;
        let previousLogCount = 0;
        
        // Fetch and update dashboard
        function updateDashboard() {
            fetch('?ajax=status')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Update stats
                        document.getElementById('stat-total').textContent = data.stats.total;
                        document.getElementById('stat-pending').textContent = data.stats.pending;
                        document.getElementById('stat-confirmed').textContent = data.stats.confirmed;
                        document.getElementById('stat-ready').textContent = data.stats.ready;
                        document.getElementById('stat-completed').textContent = data.stats.completed;
                        document.getElementById('stat-cancelled').textContent = data.stats.cancelled;
                        
                        // Update monitoring status
                        const statusEl = document.getElementById('monitoringStatus');
                        const statusText = document.getElementById('statusText');
                        const lastUpdate = document.getElementById('lastUpdate');
                        
                        if (data.monitoring_active) {
                            statusEl.className = 'monitoring-active text-white px-6 py-3 rounded-lg font-bold text-center';
                            statusText.textContent = 'MONITORING ACTIVE';
                        } else {
                            statusEl.className = 'monitoring-inactive text-white px-6 py-3 rounded-lg font-bold text-center';
                            statusText.textContent = 'MONITORING OFFLINE';
                        }
                        lastUpdate.textContent = 'Updated: ' + data.timestamp;
                        
                        // Update orders
                        updateOrders(data.orders);
                        
                        // Update logs
                        updateLogs(data.logs);
                    }
                })
                .catch(error => {
                    console.error('Update error:', error);
                });
        }
        
        // Update orders display
        function updateOrders(orders) {
            const container = document.getElementById('ordersContainer');
            
            if (orders.length === 0) {
                container.innerHTML = '<p class="text-gray-500 italic text-center py-8">No orders found</p>';
                return;
            }
            
            let html = '';
            orders.forEach(order => {
                const updatedTime = new Date(order.updated_at).toLocaleString();
                html += `
                    <div class="border border-gray-200 rounded-lg p-3 hover:bg-gray-50 transition">
                        <div class="flex items-start justify-between">
                            <div class="flex-1">
                                <div class="font-semibold text-gray-800">${order.order_number}</div>
                                <div class="text-sm text-gray-600">${order.student_name || 'Guest'}</div>
                                <div class="text-xs text-gray-500 mt-1">
                                    <span class="status-badge status-${order.status}">${order.status.toUpperCase()}</span>
                                    <span class="ml-2">₱${parseFloat(order.total_amount).toFixed(2)}</span>
                                </div>
                                <div class="text-xs text-gray-400 mt-1">Updated: ${updatedTime}</div>
                            </div>
                            <div class="ml-3 space-y-1">
                                ${order.status !== 'confirmed' ? `<button onclick="changeStatus(${order.id}, 'confirmed', '${order.order_number}')" class="block w-full bg-blue-500 hover:bg-blue-600 text-white px-2 py-1 rounded text-xs">→ Confirm</button>` : ''}
                                ${order.status !== 'ready' ? `<button onclick="changeStatus(${order.id}, 'ready', '${order.order_number}')" class="block w-full bg-green-500 hover:bg-green-600 text-white px-2 py-1 rounded text-xs">→ Ready</button>` : ''}
                                ${order.status !== 'cancelled' ? `<button onclick="changeStatus(${order.id}, 'cancelled', '${order.order_number}')" class="block w-full bg-red-500 hover:bg-red-600 text-white px-2 py-1 rounded text-xs">→ Cancel</button>` : ''}
                            </div>
                        </div>
                    </div>
                `;
            });
            
            container.innerHTML = html;
        }
        
        // Update logs display
        function updateLogs(logs) {
            const container = document.getElementById('logsContainer');
            
            if (logs.length === 0) {
                container.innerHTML = '<p class="text-gray-500 italic text-center py-8">No activity yet. Monitoring system may be offline.</p>';
                return;
            }
            
            // Check if new logs arrived
            if (logs.length > previousLogCount) {
                // Flash the logs container
                container.style.backgroundColor = '#fef3c7';
                setTimeout(() => {
                    container.style.backgroundColor = '#f9fafb';
                }, 300);
            }
            previousLogCount = logs.length;
            
            let html = '';
            logs.forEach(log => {
                let className = 'log-line';
                if (log.includes('✅') || log.includes('SUCCESS')) {
                    className += ' success';
                } else if (log.includes('❌') || log.includes('ERROR')) {
                    className += ' error';
                } else if (log.includes('⚠') || log.includes('WARNING')) {
                    className += ' warning';
                }
                
                html += `<div class="${className} log-entry">${escapeHtml(log)}</div>`;
            });
            
            container.innerHTML = html;
            
            // Auto-scroll to bottom
            container.scrollTop = container.scrollHeight;
        }
        
        // Change order status
        function changeStatus(orderId, newStatus, orderNumber) {
            if (!confirm(`Change order ${orderNumber} to status: ${newStatus}?\n\nThis will trigger email sending if monitoring is active!`)) {
                return;
            }
            
            showAlert('info', `Changing order ${orderNumber} to ${newStatus}...`);
            
            const formData = new FormData();
            formData.append('action', 'change_status');
            formData.append('order_id', orderId);
            formData.append('new_status', newStatus);
            
            fetch('', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert('success', data.message);
                    // Force immediate update
                    updateDashboard();
                } else {
                    showAlert('error', data.message);
                }
            })
            .catch(error => {
                showAlert('error', 'Error: ' + error.message);
            });
        }
        
        // Show alert
        function showAlert(type, message) {
            const container = document.getElementById('alertContainer');
            const colors = {
                success: 'bg-green-50 border-green-400 text-green-800',
                error: 'bg-red-50 border-red-400 text-red-800',
                warning: 'bg-yellow-50 border-yellow-400 text-yellow-800',
                info: 'bg-blue-50 border-blue-400 text-blue-800'
            };
            
            const alert = document.createElement('div');
            alert.className = `${colors[type]} border-l-4 p-4 mb-4 rounded`;
            alert.innerHTML = `
                <div class="flex items-center justify-between">
                    <p class="font-semibold">${message}</p>
                    <button onclick="this.parentElement.parentElement.remove()" class="text-xl font-bold ml-4">&times;</button>
                </div>
            `;
            
            container.appendChild(alert);
            
            // Auto-remove after 5 seconds
            setTimeout(() => {
                alert.remove();
            }, 5000);
        }
        
        // Clear logs view
        function clearLogs() {
            document.getElementById('logsContainer').innerHTML = '<p class="text-gray-500 italic text-center py-8">Logs cleared. Waiting for new activity...</p>';
            previousLogCount = 0;
        }
        
        // Escape HTML
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        
        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            // Initial update
            updateDashboard();
            
            // Update every 5 seconds
            updateInterval = setInterval(updateDashboard, 5000);
            
            console.log('✅ Real-time monitoring dashboard initialized');
            console.log('📊 Auto-updating every 5 seconds');
        });
    </script>
</body>
</html>
