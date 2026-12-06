<?php
/**
 * Isolated view fixture. No login endpoint or application mutations are available.
 * Run: php -S 127.0.0.1:8099 -t public tests/regression/student_dashboard_preview.php
 * Preview /, /?state=empty, /?state=guest or /?state=escaping.
 */
if (PHP_SAPI !== 'cli-server') {
    exit("Run this fixture with the PHP development server.\n");
}
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (preg_match('#^/(assets|images|js|css)/#', $path) || $path === '/favicon.ico') {
    return false;
}
if ($path !== '/' || $_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(404);
    exit('View fixture only. Application requests are disabled.');
}

$root = dirname(__DIR__, 2);
define('ENVIRONMENT', 'testing');
define('FCPATH', $root . '/public/');
require $root . '/app/Config/Paths.php';
$paths = new \Config\Paths();
require $paths->systemDirectory . '/Boot.php';
class StudentDashboardPreviewBoot extends \CodeIgniter\Boot
{
    public static function initialize(\Config\Paths $paths): void
    {
        static::definePathConstants($paths);
        static::bootTest($paths);
    }
}
StudentDashboardPreviewBoot::initialize($paths);
config('App')->baseURL = 'http://127.0.0.1:8099/';
// Supply view data in memory. Do not create authenticated cookies or DB sessions.
\Config\Services::injectMock('session', new class {
    private array $data = [];
    public function set(array|string $key, mixed $value = null): void
    {
        $this->data = array_merge($this->data, is_array($key) ? $key : [$key => $value]);
    }
    public function get(?string $key = null): mixed { return $key === null ? $this->data : ($this->data[$key] ?? null); }
    public function has(string $key): bool { return isset($this->data[$key]); }
    public function getFlashdata(?string $key = null): mixed { return null; }
});
$state = $_GET['state'] ?? 'populated';
$name = $state === 'escaping' ? '<img src=x onerror=alert(1)> Student' : 'Alex Student';
session()->set([
    'student_logged_in' => $state !== 'guest',
    'student_id' => $state === 'guest' ? null : 0,
    'student_name' => $name,
    'student_email' => 'preview@example.test',
    'cart_count' => 3,
]);

$products = [];
foreach (['CSPC Campus Shirt', 'Student Notebook', 'Campus Tote Bag', 'University Lanyard', 'CSPC Polo Shirt', 'Campus Essentials Kit'] as $i => $label) {
    $products[] = [
        'id' => 900000 + $i,
        'name' => $state === 'escaping' ? '<img src=x onerror=alert(1)>' : $label,
        'description' => 'A practical essential for your campus day.',
        'price' => 250 + $i * 50,
        'stock' => 10,
        'image' => null,
    ];
}
echo view('student/dashboard/index', [
    'student' => ['name' => $name],
    'featuredActive' => $state === 'empty' ? [] : $products,
    'featuredInactive' => $state === 'empty' ? [] : [array_merge($products[0], ['id' => 900010, 'name' => 'Campus Jacket', 'stock' => 0])],
    'totalOrders' => 12,
    'pendingOrders' => 2,
    'readyOrders' => 1,
    'cartCount' => 3,
    'totalSpent' => 1450.50,
    'recentOrders' => $state === 'empty' ? [] : [
        ['order_number' => 'PAXS-0042', 'status' => 'ready', 'created_at' => '2026-12-06 10:00:00', 'total_amount' => 450, 'item_count' => 2],
        ['order_number' => 'PAXS-0041', 'status' => 'pending', 'created_at' => '2026-12-05 09:00:00', 'total_amount' => 250, 'item_count' => 1],
        ['order_number' => 'PAXS-0040', 'status' => 'completed', 'created_at' => '2026-12-04 11:00:00', 'total_amount' => 750, 'item_count' => 3],
    ],
]);
