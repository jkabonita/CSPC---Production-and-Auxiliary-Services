<?php
if (getenv('CI_ENVIRONMENT') !== 'development') { http_response_code(404); exit('Not found'); }
/**
 * Real-Time Monitoring Dashboard
 * Live log streaming with WebSocket-style updates
 * Access: http://localhost:8080/monitoring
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

// AJAX Endpoint - Stream logs
if (isset($_GET['action']) && $_GET['action'] === 'stream_logs') {
    header('Content-Type: application/json');
    
    $lastId = $_GET['last_id'] ?? 0;
    $logFile = WRITEPATH . 'logs/log-' . date('Y-m-d') . '.log';
    
    try {
        $logs = [];
        if (file_exists($logFile)) {
            $allLogs = file($logFile);
            
            // Filter for monitoring-related logs
            $patterns = [
                '[ORDER-MONITOR]',
                '[ORDER-EMAIL]',
                '[ORDER-STATUS-UPDATE]',
                '[AUTO-CANCEL]',
                '[MANUAL-TEST]'
            ];
            
            foreach ($allLogs as $index => $line) {
                foreach ($patterns as $pattern) {
                    if (strpos($line, $pattern) !== false && $index > $lastId) {
                        $logs[] = [
                            'id' => $index,
                            'content' => $line,
                            'timestamp' => extractTimestamp($line),
                            'type' => extractLogType($line),
                            'level' => extractLogLevel($line)
                        ];
                        break;
                    }
                }
            }
        }
        
        // Get system status
        $monitoringActive = checkMonitoringActive();
        
        echo json_encode([
            'success' => true,
            'logs' => $logs,
            'last_id' => !empty($logs) ? end($logs)['id'] : $lastId,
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

// AJAX Endpoint - Get statistics
if (isset($_GET['action']) && $_GET['action'] === 'get_stats') {
    header('Content-Type: application/json');
    
    try {
        // Order statistics
        $stats = [
            'orders' => [
                'total' => $db->table('orders')->countAllResults(),
                'pending' => $db->table('orders')->where('status', 'pending')->countAllResults(),
                'confirmed' => $db->table('orders')->where('status', 'confirmed')->countAllResults(),
                'ready' => $db->table('orders')->where('status', 'ready')->countAllResults(),
                'completed' => $db->table('orders')->where('status', 'completed')->countAllResults(),
                'cancelled' => $db->table('orders')->where('status', 'cancelled')->countAllResults(),
            ],
            'today' => [
                'orders' => $db->table('orders')->where('DATE(created_at)', date('Y-m-d'))->countAllResults(),
                'emails_sent' => countTodayLogs('[ORDER-EMAIL] ✅ SUCCESS'),
                'emails_failed' => countTodayLogs('[ORDER-EMAIL] ❌'),
                'status_changes' => countTodayLogs('[ORDER-MONITOR] 📝 STATUS CHANGE'),
            ],
            'monitoring' => [
                'active' => checkMonitoringActive(),
                'last_check' => getLastMonitoringTimestamp(),
                'uptime' => calculateMonitoringUptime(),
            ]
        ];
        
        echo json_encode([
            'success' => true,
            'stats' => $stats,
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

// Helper functions
function extractTimestamp($line) {
    if (preg_match('/(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})/', $line, $matches)) {
        return $matches[1];
    }
    return date('Y-m-d H:i:s');
}

function extractLogType($line) {
    if (strpos($line, '[ORDER-MONITOR]') !== false) return 'monitor';
    if (strpos($line, '[ORDER-EMAIL]') !== false) return 'email';
    if (strpos($line, '[ORDER-STATUS-UPDATE]') !== false) return 'status';
    if (strpos($line, '[AUTO-CANCEL]') !== false) return 'auto-cancel';
    if (strpos($line, '[MANUAL-TEST]') !== false) return 'manual-test';
    return 'other';
}

function extractLogLevel($line) {
    if (strpos($line, 'ERROR') !== false || strpos($line, '❌') !== false) return 'error';
    if (strpos($line, 'WARNING') !== false || strpos($line, '⚠') !== false) return 'warning';
    if (strpos($line, '✅') !== false || strpos($line, 'SUCCESS') !== false) return 'success';
    return 'info';
}

function checkMonitoringActive() {
    $logFile = WRITEPATH . 'logs/log-' . date('Y-m-d') . '.log';
    if (!file_exists($logFile)) return false;
    
    $logs = file($logFile);
    $recentLogs = array_filter($logs, function($line) {
        if (strpos($line, '[ORDER-MONITOR]') === false) return false;
        if (preg_match('/(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})/', $line, $matches)) {
            $logTime = strtotime($matches[1]);
            return (time() - $logTime) < 60; // Active if log within last 60 seconds
        }
        return false;
    });
    
    return count($recentLogs) > 0;
}

function getLastMonitoringTimestamp() {
    $logFile = WRITEPATH . 'logs/log-' . date('Y-m-d') . '.log';
    if (!file_exists($logFile)) return 'Never';
    
    $logs = array_reverse(file($logFile));
    foreach ($logs as $line) {
        if (strpos($line, '[ORDER-MONITOR]') !== false) {
            if (preg_match('/(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})/', $line, $matches)) {
                return $matches[1];
            }
        }
    }
    
    return 'Unknown';
}

function calculateMonitoringUptime() {
    $logFile = WRITEPATH . 'logs/log-' . date('Y-m-d') . '.log';
    if (!file_exists($logFile)) return '0m';
    
    $logs = file($logFile);
    $startTime = null;
    
    foreach ($logs as $line) {
        if (strpos($line, '[ORDER-MONITOR] 🚀 Monitoring system STARTED') !== false) {
            if (preg_match('/(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})/', $line, $matches)) {
                $startTime = strtotime($matches[1]);
                break;
            }
        }
    }
    
    if (!$startTime) return 'Unknown';
    
    $uptime = time() - $startTime;
    $hours = floor($uptime / 3600);
    $minutes = floor(($uptime % 3600) / 60);
    
    if ($hours > 0) {
        return $hours . 'h ' . $minutes . 'm';
    }
    return $minutes . 'm';
}

function countTodayLogs($pattern) {
    $logFile = WRITEPATH . 'logs/log-' . date('Y-m-d') . '.log';
    if (!file_exists($logFile)) return 0;
    
    $logs = file($logFile);
    return count(array_filter($logs, function($line) use ($pattern) {
        return strpos($line, $pattern) !== false;
    }));
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Real-Time Monitoring Dashboard - ProdAxSys</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @keyframes pulse-dot {
            0%, 100% { transform: scale(0.9); opacity: 1; }
            50% { transform: scale(1.1); opacity: 0.7; }
        }
        
        @keyframes slide-in-right {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        
        @keyframes fade-in {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .pulse-dot {
            animation: pulse-dot 1.5s infinite;
        }
        
        .log-entry {
            animation: slide-in-right 0.3s ease-out;
        }
        
        .stat-card {
            animation: fade-in 0.5s ease-out;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        
        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
        }
        
        .log-line {
            font-family: 'Courier New', monospace;
            font-size: 0.75rem;
            line-height: 1.5;
            padding: 0.5rem;
            border-left: 3px solid #3b82f6;
            background-color: #f8fafc;
            margin-bottom: 0.25rem;
            word-wrap: break-word;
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
        
        .log-line.monitor {
            border-left-color: #8b5cf6;
            background-color: #faf5ff;
        }
        
        .monitoring-active {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            box-shadow: 0 0 30px rgba(16, 185, 129, 0.6);
        }
        
        .monitoring-inactive {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
        }
        
        .feature-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
            color: white;
            border-radius: 0.5rem;
            font-weight: 600;
            font-size: 0.875rem;
            box-shadow: 0 4px 6px rgba(59, 130, 246, 0.3);
        }
        
        .scrollbar-thin::-webkit-scrollbar {
            width: 6px;
        }
        
        .scrollbar-thin::-webkit-scrollbar-track {
            background: #f1f5f9;
        }
        
        .scrollbar-thin::-webkit-scrollbar-thumb {
            background: #94a3b8;
            border-radius: 3px;
        }
        
        .scrollbar-thin::-webkit-scrollbar-thumb:hover {
            background: #64748b;
        }
    </style>
</head>
<body class="bg-gray-50">
    <!-- Header -->
    <div class="bg-gradient-to-r from-blue-600 via-blue-700 to-blue-800 text-white shadow-lg">
        <div class="container mx-auto px-4 py-6">
            <div class="flex items-center justify-between flex-wrap gap-4">
                <div>
                    <h1 class="text-3xl font-bold mb-2 flex items-center gap-3">
                        <i class="fas fa-chart-line"></i>
                        Real-Time Monitoring Dashboard
                    </h1>
                    <p class="text-blue-100">Live order monitoring & email system analytics</p>
                </div>
                <div class="flex items-center gap-4">
                    <div id="monitoringStatus" class="monitoring-inactive text-white px-6 py-3 rounded-lg font-bold text-center">
                        <div class="flex items-center gap-2">
                            <div class="pulse-dot w-3 h-3 bg-white rounded-full"></div>
                            <span id="statusText">CHECKING...</span>
                        </div>
                        <div class="text-xs mt-1" id="lastUpdate">Initializing...</div>
                    </div>
                    <a href="monitor_dashboard.php" class="bg-white text-blue-600 px-4 py-2 rounded-lg font-semibold hover:bg-blue-50 transition">
                        <i class="fas fa-cog mr-2"></i>Control Panel
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <div class="container mx-auto px-4 py-6">
        <!-- Feature Highlights -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-6">
            <h2 class="text-xl font-bold text-gray-800 mb-4 flex items-center gap-2">
                <i class="fas fa-star text-yellow-500"></i>
                New Features - Real-Time Monitoring System
            </h2>
            <div class="grid md:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="feature-badge">
                    <i class="fas fa-database"></i>
                    <span>Database Polling (3s)</span>
                </div>
                <div class="feature-badge">
                    <i class="fas fa-envelope"></i>
                    <span>Auto Email Sending</span>
                </div>
                <div class="feature-badge">
                    <i class="fas fa-clock"></i>
                    <span>Auto-Expiry (7 days)</span>
                </div>
                <div class="feature-badge">
                    <i class="fas fa-bell"></i>
                    <span>In-App Notifications</span>
                </div>
            </div>
            <div class="mt-4 p-4 bg-blue-50 border-l-4 border-blue-500 text-blue-800 rounded">
                <p class="font-semibold mb-1"><i class="fas fa-info-circle mr-2"></i>How It Works:</p>
                <p class="text-sm">The monitoring system continuously scans the database every 3 seconds for order status changes. When detected, it automatically sends appropriate emails to students, creates in-app notifications, and logs all activities. Orders older than 7 days are automatically cancelled with email notifications.</p>
            </div>
        </div>
        
        <!-- Statistics Dashboard -->
        <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-4 mb-6">
            <div class="stat-card bg-white rounded-lg shadow-md p-4">
                <div class="text-gray-500 text-sm font-semibold uppercase flex items-center gap-2">
                    <i class="fas fa-shopping-cart"></i> Total
                </div>
                <div id="stat-total" class="text-3xl font-bold text-gray-800">0</div>
                <div class="text-xs text-gray-500 mt-1">All orders</div>
            </div>
            <div class="stat-card bg-yellow-50 rounded-lg shadow-md p-4 border-t-4 border-yellow-500">
                <div class="text-yellow-700 text-sm font-semibold uppercase flex items-center gap-2">
                    <i class="fas fa-clock"></i> Pending
                </div>
                <div id="stat-pending" class="text-3xl font-bold text-yellow-600">0</div>
                <div class="text-xs text-yellow-600 mt-1">Awaiting action</div>
            </div>
            <div class="stat-card bg-blue-50 rounded-lg shadow-md p-4 border-t-4 border-blue-500">
                <div class="text-blue-700 text-sm font-semibold uppercase flex items-center gap-2">
                    <i class="fas fa-check-circle"></i> Confirmed
                </div>
                <div id="stat-confirmed" class="text-3xl font-bold text-blue-600">0</div>
                <div class="text-xs text-blue-600 mt-1">Being prepared</div>
            </div>
            <div class="stat-card bg-green-50 rounded-lg shadow-md p-4 border-t-4 border-green-500">
                <div class="text-green-700 text-sm font-semibold uppercase flex items-center gap-2">
                    <i class="fas fa-box-open"></i> Ready
                </div>
                <div id="stat-ready" class="text-3xl font-bold text-green-600">0</div>
                <div class="text-xs text-green-600 mt-1">Ready for pickup</div>
            </div>
            <div class="stat-card bg-gray-50 rounded-lg shadow-md p-4 border-t-4 border-gray-500">
                <div class="text-gray-700 text-sm font-semibold uppercase flex items-center gap-2">
                    <i class="fas fa-check-double"></i> Completed
                </div>
                <div id="stat-completed" class="text-3xl font-bold text-gray-600">0</div>
                <div class="text-xs text-gray-600 mt-1">Picked up</div>
            </div>
            <div class="stat-card bg-red-50 rounded-lg shadow-md p-4 border-t-4 border-red-500">
                <div class="text-red-700 text-sm font-semibold uppercase flex items-center gap-2">
                    <i class="fas fa-times-circle"></i> Cancelled
                </div>
                <div id="stat-cancelled" class="text-3xl font-bold text-red-600">0</div>
                <div class="text-xs text-red-600 mt-1">Cancelled orders</div>
            </div>
        </div>
        
        <!-- Today's Activity -->
        <div class="grid md:grid-cols-4 gap-4 mb-6">
            <div class="bg-white rounded-lg shadow-md p-4">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-gray-600 text-sm font-semibold">Today's Orders</span>
                    <i class="fas fa-calendar-day text-blue-500"></i>
                </div>
                <div id="today-orders" class="text-2xl font-bold text-blue-600">0</div>
            </div>
            <div class="bg-white rounded-lg shadow-md p-4">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-gray-600 text-sm font-semibold">Emails Sent</span>
                    <i class="fas fa-envelope-circle-check text-green-500"></i>
                </div>
                <div id="today-emails-sent" class="text-2xl font-bold text-green-600">0</div>
            </div>
            <div class="bg-white rounded-lg shadow-md p-4">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-gray-600 text-sm font-semibold">Emails Failed</span>
                    <i class="fas fa-envelope-open-text text-red-500"></i>
                </div>
                <div id="today-emails-failed" class="text-2xl font-bold text-red-600">0</div>
            </div>
            <div class="bg-white rounded-lg shadow-md p-4">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-gray-600 text-sm font-semibold">Status Changes</span>
                    <i class="fas fa-exchange-alt text-purple-500"></i>
                </div>
                <div id="today-status-changes" class="text-2xl font-bold text-purple-600">0</div>
            </div>
        </div>
        
        <!-- Monitoring Info -->
        <div class="grid md:grid-cols-3 gap-4 mb-6">
            <div class="bg-white rounded-lg shadow-md p-4">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-gray-600 text-sm font-semibold">Monitoring Status</span>
                    <i class="fas fa-heartbeat text-red-500"></i>
                </div>
                <div id="monitoring-active-text" class="text-lg font-bold text-gray-800">Checking...</div>
            </div>
            <div class="bg-white rounded-lg shadow-md p-4">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-gray-600 text-sm font-semibold">Last Check</span>
                    <i class="fas fa-clock text-blue-500"></i>
                </div>
                <div id="last-check-time" class="text-lg font-bold text-gray-800">--</div>
            </div>
            <div class="bg-white rounded-lg shadow-md p-4">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-gray-600 text-sm font-semibold">System Uptime</span>
                    <i class="fas fa-server text-green-500"></i>
                </div>
                <div id="system-uptime" class="text-lg font-bold text-gray-800">--</div>
            </div>
        </div>
        
        <!-- Live Logs -->
        <div class="bg-white rounded-lg shadow-md p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-xl font-bold text-gray-800 flex items-center gap-2">
                    <i class="fas fa-stream text-blue-500"></i>
                    Live Activity Stream
                </h2>
                <div class="flex items-center gap-3">
                    <div class="flex items-center text-sm text-gray-500">
                        <div class="w-2 h-2 bg-green-500 rounded-full mr-2 pulse-dot"></div>
                        <span>Streaming every 2 seconds</span>
                    </div>
                    <button onclick="clearLogs()" class="bg-red-500 hover:bg-red-600 text-white px-3 py-1 rounded text-sm">
                        <i class="fas fa-trash mr-1"></i> Clear View
                    </button>
                    <button onclick="toggleAutoScroll()" id="autoScrollBtn" class="bg-blue-500 hover:bg-blue-600 text-white px-3 py-1 rounded text-sm">
                        <i class="fas fa-arrows-down-to-line mr-1"></i> Auto-scroll: ON
                    </button>
                </div>
            </div>
            
            <div id="logsContainer" class="bg-gray-50 rounded p-4 max-h-[600px] overflow-y-auto scrollbar-thin">
                <p class="text-gray-500 italic text-center py-8">
                    <i class="fas fa-spinner fa-spin mr-2"></i>
                    Waiting for monitoring activity...
                </p>
            </div>
            
            <div class="mt-4 flex items-center justify-between text-sm text-gray-600">
                <div>
                    <i class="fas fa-info-circle mr-1"></i>
                    Log entries: <span id="logCount" class="font-bold">0</span>
                </div>
                <div>
                    Last update: <span id="logLastUpdate" class="font-bold">--</span>
                </div>
            </div>
        </div>
        
        <!-- Help Section -->
        <div class="bg-gradient-to-r from-purple-50 to-blue-50 border border-purple-200 rounded-lg p-6 mt-6">
            <h3 class="text-lg font-bold text-purple-900 mb-3 flex items-center gap-2">
                <i class="fas fa-question-circle"></i>
                How to Use This Dashboard
            </h3>
            <div class="grid md:grid-cols-2 gap-4 text-sm text-purple-800">
                <div>
                    <p class="font-semibold mb-2"><i class="fas fa-terminal mr-2 text-purple-600"></i>Step 1: Start Monitoring</p>
                    <code class="bg-purple-100 px-2 py-1 rounded block mb-1">php spark orders:monitor-status</code>
                    <p class="text-xs text-purple-700">Run this command in a terminal to start the monitoring system</p>
                </div>
                <div>
                    <p class="font-semibold mb-2"><i class="fas fa-eye mr-2 text-blue-600"></i>Step 2: Watch Live Logs</p>
                    <p class="text-purple-700">This dashboard auto-updates every 2 seconds. You'll see:</p>
                    <ul class="list-disc list-inside text-xs text-purple-700 mt-1 space-y-1">
                        <li>Real-time order status changes</li>
                        <li>Email sending success/failures</li>
                        <li>Auto-expiry notifications</li>
                        <li>System health metrics</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        let lastLogId = 0;
        let autoScroll = true;
        let logEntries = [];
        
        // Update dashboard
        function updateDashboard() {
            // Update statistics
            fetch('?action=get_stats')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Order stats
                        document.getElementById('stat-total').textContent = data.stats.orders.total;
                        document.getElementById('stat-pending').textContent = data.stats.orders.pending;
                        document.getElementById('stat-confirmed').textContent = data.stats.orders.confirmed;
                        document.getElementById('stat-ready').textContent = data.stats.orders.ready;
                        document.getElementById('stat-completed').textContent = data.stats.orders.completed;
                        document.getElementById('stat-cancelled').textContent = data.stats.orders.cancelled;
                        
                        // Today stats
                        document.getElementById('today-orders').textContent = data.stats.today.orders;
                        document.getElementById('today-emails-sent').textContent = data.stats.today.emails_sent;
                        document.getElementById('today-emails-failed').textContent = data.stats.today.emails_failed;
                        document.getElementById('today-status-changes').textContent = data.stats.today.status_changes;
                        
                        // Monitoring info
                        const statusEl = document.getElementById('monitoringStatus');
                        const statusText = document.getElementById('statusText');
                        const activeText = document.getElementById('monitoring-active-text');
                        
                        if (data.stats.monitoring.active) {
                            statusEl.className = 'monitoring-active text-white px-6 py-3 rounded-lg font-bold text-center';
                            statusText.textContent = 'MONITORING ACTIVE';
                            activeText.innerHTML = '<i class="fas fa-check-circle text-green-600 mr-2"></i>Active';
                        } else {
                            statusEl.className = 'monitoring-inactive text-white px-6 py-3 rounded-lg font-bold text-center';
                            statusText.textContent = 'MONITORING OFFLINE';
                            activeText.innerHTML = '<i class="fas fa-times-circle text-red-600 mr-2"></i>Offline';
                        }
                        
                        document.getElementById('last-check-time').textContent = data.stats.monitoring.last_check;
                        document.getElementById('system-uptime').textContent = data.stats.monitoring.uptime;
                        document.getElementById('lastUpdate').textContent = 'Updated: ' + data.timestamp;
                    }
                })
                .catch(error => console.error('Stats update error:', error));
            
            // Stream logs
            fetch(`?action=stream_logs&last_id=${lastLogId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.logs.length > 0) {
                        data.logs.forEach(log => {
                            addLogEntry(log);
                        });
                        lastLogId = data.last_id;
                        document.getElementById('logLastUpdate').textContent = new Date().toLocaleTimeString();
                    }
                })
                .catch(error => console.error('Log stream error:', error));
        }
        
        // Add log entry to display
        function addLogEntry(log) {
            logEntries.push(log);
            
            const container = document.getElementById('logsContainer');
            
            // Clear placeholder if exists
            if (container.querySelector('.italic')) {
                container.innerHTML = '';
            }
            
            const logDiv = document.createElement('div');
            logDiv.className = `log-line log-entry ${log.level} ${log.type}`;
            logDiv.innerHTML = `
                <div class="flex items-start justify-between gap-2">
                    <span class="text-gray-500 text-xs flex-shrink-0">${log.timestamp}</span>
                    <span class="flex-1">${escapeHtml(log.content)}</span>
                </div>
            `;
            
            container.appendChild(logDiv);
            
            // Update count
            document.getElementById('logCount').textContent = logEntries.length;
            
            // Auto-scroll
            if (autoScroll) {
                container.scrollTop = container.scrollHeight;
            }
            
            // Keep only last 100 logs
            if (logEntries.length > 100) {
                logEntries.shift();
                container.firstChild.remove();
            }
        }
        
        // Clear logs
        function clearLogs() {
            logEntries = [];
            document.getElementById('logsContainer').innerHTML = '<p class="text-gray-500 italic text-center py-8"><i class="fas fa-broom mr-2"></i>Logs cleared. Waiting for new activity...</p>';
            document.getElementById('logCount').textContent = '0';
        }
        
        // Toggle auto-scroll
        function toggleAutoScroll() {
            autoScroll = !autoScroll;
            const btn = document.getElementById('autoScrollBtn');
            if (autoScroll) {
                btn.innerHTML = '<i class="fas fa-arrows-down-to-line mr-1"></i> Auto-scroll: ON';
                btn.className = 'bg-blue-500 hover:bg-blue-600 text-white px-3 py-1 rounded text-sm';
            } else {
                btn.innerHTML = '<i class="fas fa-pause mr-1"></i> Auto-scroll: OFF';
                btn.className = 'bg-gray-500 hover:bg-gray-600 text-white px-3 py-1 rounded text-sm';
            }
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
            
            // Update every 2 seconds
            setInterval(updateDashboard, 2000);
            
            console.log('✅ Real-time monitoring dashboard initialized');
            console.log('📊 Auto-updating every 2 seconds');
        });
    </script>
</body>
</html>
