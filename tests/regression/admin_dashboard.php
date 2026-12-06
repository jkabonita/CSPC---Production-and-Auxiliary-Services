<?php
/**
 * Run: php tests/regression/admin_dashboard.php
 * Uses connection-local MySQL temporary tables. Application records are never changed.
 */
$root = dirname(__DIR__, 2);
define('FCPATH', $root . '/public/');
define('ENVIRONMENT', 'production');
require $root . '/app/Config/Paths.php';
$paths = new \Config\Paths();
require $paths->systemDirectory . '/Boot.php';
\CodeIgniter\Boot::bootConsole($paths);

class DashboardRegressionController extends \App\Controllers\Admin\Dashboard
{
    public function __construct()
    {
        $this->response = \Config\Services::response();
    }
    protected function initializeAdmin() { return true; }
}

function checkDashboard($actual, $expected, string $label): void
{
    if ($actual !== $expected && !(is_float($expected) && is_int($actual) && (float) $actual === $expected)) {
        throw new RuntimeException($label . ': expected ' . var_export($expected, true) . ', received ' . var_export($actual, true));
    }
    echo "PASS: $label\n";
}

$db = \Config\Database::connect();
$tables = [];
try {
    $schemas = [
        'orders' => 'id INT PRIMARY KEY, student_id INT, status VARCHAR(30), total_amount DECIMAL(12,2), created_at DATETIME',
        'products' => 'id INT PRIMARY KEY, stock INT, price DECIMAL(12,2), cost_price DECIMAL(12,2)',
        'order_items' => 'order_id INT, product_id INT, quantity INT, price DECIMAL(12,2)',
        'students_auth' => 'id INT PRIMARY KEY, created_at DATETIME',
        'vehicle_passes' => 'id INT PRIMARY KEY, status VARCHAR(30), created_at DATETIME'
    ];
    foreach ($schemas as $name => $schema) {
        if ($db->query("CREATE TEMPORARY TABLE $name ($schema)") === false) {
            throw new RuntimeException('Could not create isolated fixture: ' . $name);
        }
        $tables[] = $name;
    }
    $controller = new DashboardRegressionController();
    $statsMethod = new ReflectionMethod(\App\Controllers\Admin\Dashboard::class, 'getDashboardStats');
    $empty = $statsMethod->invoke($controller);
    checkDashboard($empty['total_orders'], 0, 'Empty database has zero orders');
    checkDashboard($empty['total_revenue'], 0.0, 'Empty database has zero revenue');
    checkDashboard($empty['orders_growth'], 0.0, 'Zero versus zero growth');
    $quick = json_decode($controller->getQuickStats()->getJSON(), true);
    checkDashboard($quick['success'], true, 'Quick stats works without a products.status column');
    checkDashboard($quick['todays_orders'], $quick['today_orders'], 'Quick stats keeps both order-count keys');
    checkDashboard(array_key_exists('todays_revenue', $quick), true, 'Quick stats preserves the today revenue field');

    $db->query("INSERT INTO products VALUES (1, 4, 100, 20), (2, 12, 50, 10)");
    $db->query("INSERT INTO orders VALUES
        (1, 1, 'completed', 100, CURDATE()),
        (2, 1, 'ready', 50, CURDATE()),
        (3, 1, 'pending', 900, CURDATE() - INTERVAL 1 DAY),
        (4, 1, 'pending', 900, CURDATE() - INTERVAL 1 DAY),
        (5, 1, 'pending', 900, CURDATE() - INTERVAL 1 DAY),
        (6, 1, 'cancelled', 900, CURDATE() - INTERVAL 1 DAY),
        (7, 1, 'completed', 300, CURDATE() - INTERVAL 40 DAY)");
    $db->query("INSERT INTO order_items VALUES (1, 1, 1, 100), (2, 2, 1, 50)");
    $db->query("INSERT INTO students_auth VALUES (1, CURDATE()), (2, CURDATE() - INTERVAL 40 DAY)");
    $db->query("INSERT INTO vehicle_passes VALUES (1, 'pending', CURDATE()), (2, 'approved', CURDATE())");
    $stats = $statsMethod->invoke($controller);
    checkDashboard($stats['todays_orders'], 2, 'Today order count uses calendar days');
    checkDashboard($stats['orders_growth'], -50.0, 'Daily decrease retains its negative sign');
    checkDashboard($stats['revenue_growth'], -50.0, 'Revenue compares 30-day revenue rather than order counts');
    checkDashboard($stats['total_revenue'], 450.0, 'Ready and completed revenue is consistent and excludes pending/cancelled');
    checkDashboard($stats['todays_revenue'], 150.0, 'Today revenue uses the same eligible statuses');
    checkDashboard($stats['low_stock_count'], 1, 'Low stock uses the actual product schema');
    $quick = json_decode($controller->getQuickStats()->getJSON(), true);
    foreach (['todays_orders', 'orders_growth', 'revenue_growth', 'total_revenue', 'total_vehicle_passes', 'pending_vehicle_passes', 'total_students', 'new_students_month'] as $key) {
        checkDashboard($quick[$key], $stats[$key], 'Initial and refreshed statistics agree: ' . $key);
    }
    $db->query("DELETE FROM orders WHERE id >= 3");
    $stats = $statsMethod->invoke($controller);
    checkDashboard($stats['orders_growth'], null, 'A missing daily baseline is not shown as a fabricated percentage');
    checkDashboard($stats['revenue_growth'], null, 'A missing revenue baseline is explicit');
    echo "Dashboard regression checks passed.\n";
} finally {
    foreach (array_reverse($tables) as $name) {
        $db->query("DROP TEMPORARY TABLE $name");
    }
    $db->close();
}
