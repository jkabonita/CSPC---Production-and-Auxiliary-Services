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
if (preg_match('#^/(assets|images|js|css)/#', $path) || preg_match('#^/uploads/product-examples/[a-z0-9-]+\.webp$#', $path) || $path === '/favicon.ico') {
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
// Deterministic CSRF fields for rendering only; no real session is created.
\Config\Services::injectMock('security', new class {
    public function getHash(): string { return 'preview-only-token'; }
    public function getTokenName(): string { return 'csrf_preview'; }
    public function getHeaderName(): string { return 'X-CSRF-TOKEN'; }
});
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
function previewRender(string $view, array $data): void {
    $html = view($view, $data);
    if (isset($_GET['mock'])) {
        $mock = file_get_contents(__DIR__ . '/student_portal_mock.js');
        $head = strpos($html, '<head>');
        if ($head !== false) $html = substr_replace($html, '<head><script>' . $mock . '</script>', $head, 6);
    }
    echo $html;
}
$state = $_GET['state'] ?? 'populated';
if (($_GET['page'] ?? '') === 'reupload') {
    session()->set(['student_logged_in' => true, 'student_id' => 0, 'student_name' => 'Alex Student']);
    $required = match ($_GET['documents'] ?? 'all') {
        'id' => ['student_id_scan'], 'license' => ['id_document'], 'cr' => ['cr_document'], 'or' => ['or_document'],
        default => ['or_document', 'cr_document', 'id_document', 'student_id_scan'],
    };
    previewRender('student/vehicle_pass/reupload', [
        'application' => ['id' => 101, 'application_number' => 'VP-FIXTURE-101', 'applicant_name' => 'PREVIOUS APPLICANT',
            'license_number' => 'N01-20-123456', 'applicant_dob' => '1990-01-01', 'id_expiry' => '2031-01-01',
            'address' => '123 Previous Street, Nabua', 'plate_number' => 'OLD1234', 'vehicle_year' => '2019',
            'vehicle_make' => 'OLD MAKE', 'vehicle_model' => 'OLD MODEL', 'vehicle_color' => 'BLACK', 'vehicle_type' => 'motorcycle',
            'or_document' => 'previous-or.pdf', 'cr_document' => 'previous-cr.png', 'id_document' => 'previous-license.png'],
        'requiredDocuments' => $required, 'reuploadReason' => $state === 'escaping' ? '<img src=x onerror=alert(1)>' : 'Please upload complete documents. The vehicle details and license number need to be readable.',
        'documentAvailability' => ['or_document' => true, 'cr_document' => true, 'id_document' => false, 'student_id_scan' => false],
    ]);
    return;
}
$name = $state === 'escaping' ? '<img src=x onerror=alert(1)> Student' : 'Alex Student';
session()->set([
    'student_logged_in' => $state !== 'guest',
    'student_id' => $state === 'guest' ? null : (isset($_GET['mock'], $_GET['setup']) ? 51 : 0),
    'student_name' => $name,
    'student_email' => 'preview@example.test',
    'cart_count' => 3,
]);

if (($_GET['page'] ?? '') === 'messages') {
    previewRender('student/messages/index', ['messages' => $state === 'empty' ? [] : [
        ['id' => 1, 'sender_type' => 'student', 'message' => 'Hello! Can I check on my campus shirt order?', 'created_at' => '2026-12-07 09:00:00'],
        ['id' => 2, 'sender_type' => 'admin', 'message' => 'Hi Alex! Please share your order number and we will check it for you.', 'created_at' => '2026-12-07 09:01:00'],
    ]]);
    return;
}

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
$page = $_GET['page'] ?? '';
if ($page === 'products') {
    $search = $_GET['search'] ?? '';
    $category = $_GET['category'] ?? '';
    $availability = $_GET['availability'] ?? '';
    $catalog = array_merge($products, [array_merge($products[0], ['id' => 900010, 'name' => 'Campus Jacket', 'stock' => 0])]);
    $catalog = array_map(static fn ($product) => $product + ['category_id' => 1], $catalog);
    $catalog[0]['variation_count'] = 2; $catalog[0]['min_price'] = 250; $catalog[0]['max_price'] = 350; $catalog[0]['option_count'] = 3;
    $catalog = array_values(array_filter($catalog, static fn ($product) =>
        ($search === '' || stripos($product['name'], $search) !== false) &&
        ($category === '' || (int) $category === $product['category_id']) &&
        ($availability === '' || ($availability === 'active' ? $product['stock'] > 0 : $product['stock'] <= 0))));
    previewRender('student/products/index', [
        'products' => $state === 'empty' ? [] : $catalog,
        'categories' => [['id' => 1, 'name' => 'Campus essentials'], ['id' => 2, 'name' => 'School supplies']],
        'currentSearch' => $search, 'currentCategory' => $category, 'currentSort' => $_GET['sort'] ?? 'name',
        'currentAvailability' => $availability, 'hasFilters' => $search !== '' || $category !== '' || $availability !== '',
        'totalProducts' => $state === 'empty' ? 0 : count($catalog), 'totalPages' => 2, 'currentPage' => 1,
    ]);
    return;
}
if ($page === 'orders') {
    $orders = [];
    foreach (['pending', 'confirmed', 'awaiting_or', 'ready', 'completed', 'cancelled'] as $i => $status) {
        $orders[] = ['id' => 900000 + $i, 'order_number' => 'PAXS-00' . (42 + $i), 'status' => $status,
            'created_at' => date('Y-m-d 10:00:00', strtotime('-' . $i . ' days')), 'updated_at' => date('Y-m-d 11:00:00'),
            'total_amount' => 250 + $i * 50, 'payment_method' => 'cash', 'delivery_method' => 'pickup',
            'items' => [['product_name' => $state === 'escaping' ? '<img src=x onerror=alert(1)> Campus shirt' : 'CSPC Campus Shirt', 'quantity' => 1, 'price' => 250, 'product_image' => null]]];
    }
    previewRender('student/orders/index', ['orders' => $state === 'empty' ? [] : $orders, 'totalSpent' => 1450.50]);
    return;
}
if ($page === 'vehicle-pass') {
    $applications = [];
    foreach (['pending', 'approved', 'rejected'] as $i => $status) {
        $applications[] = ['id' => 900000 + $i, 'application_number' => 'VP-2026-00' . (42 + $i), 'status' => $status,
            'created_at' => '2026-12-05 09:00:00', 'vehicle_make' => $state === 'escaping' ? '<img src=x onerror=alert(1)>' : 'Honda',
            'vehicle_model' => 'Click', 'vehicle_year' => 2024, 'vehicle_color' => 'Black', 'vehicle_type' => 'motorcycle', 'plate_number' => 'TEST 123',
            'price' => 150, 'approval_stage' => 'payment_completed', 'payment_completed_at' => $status === 'approved' ? '2026-12-06 09:00:00' : null,
            'sticker_number' => $status === 'approved' ? 'TEST-042' : null, 'sticker_valid_until' => '2028-12-06',
            'or_number' => 'TEST-001', 'edit_consent_status' => null, 'remarks' => $status === 'rejected' ? 'Please provide a clearer registration image.' : null];
    }
    if ($state === 'empty') $applications = [];
    $active = array_filter($applications, static fn ($app) => in_array($app['status'], ['pending', 'approved']));
    previewRender('student/vehicle_pass/index', ['applications' => $applications, 'activeApplications' => $active, 'maxApplications' => 2, 'canApply' => count($active) < 2]);
    return;
}
if ($page === 'profile') {
    session()->set('student_email', 'alex@my.cspc.edu.ph');
    previewRender('student/profile/index', [
        'studentProfile' => ['created_at' => '2026-08-01', 'phone' => $state === 'empty' ? '' : '09123456789',
            'date_of_birth' => '2003-05-20', 'college' => 'CCS', 'program' => 'BS Information Technology',
            'address' => $state === 'escaping' ? '<img src=x onerror=alert(1)>' : 'Nabua, Camarines Sur', 'bio' => '', 'student_id_office_pending_at' => '2026-12-01 10:00:00'],
        'profileStats' => ['total_orders' => 12, 'total_spent' => 1450.50], 'activityStats' => [], 'recentActivity' => [],
    ]);
    return;
}
previewRender('student/dashboard/index', [
    'student' => ['name' => $name],
    'featuredActive' => $state === 'empty' ? [] : $products,
    'featuredInactive' => $state === 'empty' ? [] : [array_merge($products[0], ['id' => 900010, 'name' => 'Campus Jacket', 'stock' => 0])],
    'featuredExamples' => $state === 'empty' ? array_slice(\Config\PaxsProductExamples::all(), 0, 6) : [],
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
