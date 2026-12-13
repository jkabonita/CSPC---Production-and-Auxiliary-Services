<?php
/** php tests/regression/codebase_security.php — generated identities, uploads and SQLite only. */
$root = dirname(__DIR__, 2);
define('ENVIRONMENT', 'testing');
define('FCPATH', $root . '/public/');
require $root . '/app/Config/Paths.php';
$paths = new \Config\Paths();
require $paths->systemDirectory . '/Boot.php';
class AuditTestBoot extends \CodeIgniter\Boot {
    public static function initialize($paths): void { static::definePathConstants($paths); static::bootTest($paths); }
}
AuditTestBoot::initialize($paths);
set_exception_handler(static function (Throwable $e): void { fwrite(STDERR, (string) $e . PHP_EOL); exit(1); });
helper(['url', 'form']);
config('Database')->tests = ['DBDriver' => 'SQLite3', 'database' => ':memory:', 'DBPrefix' => '', 'DBDebug' => false];
$db = \Config\Database::connect();
function auditCheck(bool $ok, string $label): void {
    if (!$ok) throw new RuntimeException($label);
    echo "PASS: $label\n";
}
function auditReject(callable $callback, string $label): void {
    try { $callback(); } catch (Throwable $e) { auditCheck(true, $label); return; }
    throw new RuntimeException($label);
}
function auditRequest(string $method = 'POST', array $data = [], array $headers = []): \CodeIgniter\HTTP\IncomingRequest {
    $request = new \CodeIgniter\HTTP\IncomingRequest(config('App'), new \CodeIgniter\HTTP\URI('https://portal.example/action'), null, new \CodeIgniter\HTTP\UserAgent());
    $request->setMethod($method)->setBody(json_encode($data));
    $request->setHeader('Content-Type', 'application/json');
    foreach ($headers as $name => $value) $request->setHeader($name, $value);
    return $request;
}
function auditController(string $class, array $properties, $request): object {
    $reflection = new ReflectionClass($class);
    $controller = $reflection->newInstanceWithoutConstructor();
    foreach ($properties as $name => $value) $reflection->getProperty($name)->setValue($controller, $value);
    $controller->initController($request, new \CodeIgniter\HTTP\Response(config('App')), service('logger'));
    return $controller;
}
$session = new class extends \CodeIgniter\Session\Session {
    public array $data = [];
    public function __construct() {}
    public function get($key = null) { return $key === null ? $this->data : ($this->data[$key] ?? null); }
    public function has($key): bool { return isset($this->data[$key]); }
    public function set($key, $value = null): void { $this->data = array_replace($this->data, is_array($key) ? $key : [$key => $value]); }
    public function remove($keys): void { foreach ((array) $keys as $key) unset($this->data[$key]); }
};
\Config\Services::injectMock('session', $session);

// Exercise actual RS256 verification with locally generated RSA keys; no Google requests.
$keyOptions = ['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA];
$windowsConfig = dirname(PHP_BINARY) . '/extras/ssl/openssl.cnf';
if (is_file($windowsConfig)) $keyOptions['config'] = $windowsConfig;
$private = openssl_pkey_new($keyOptions);
openssl_pkey_export($private, $privatePem, null, $keyOptions);
$publicPem = openssl_pkey_get_details($private)['key'];
$verifier = new class($publicPem) extends \App\Services\FirebaseTokenVerifier {
    public function __construct(private string $publicKey) {}
    protected function certificates(): array { return ['fixture' => $this->publicKey]; }
};
$claims = ['iss' => 'https://securetoken.google.com/prodaxsys', 'aud' => 'prodaxsys', 'sub' => 'fixture-user',
    'email' => 'fixture@example.test', 'email_verified' => true, 'iat' => time() - 10, 'exp' => time() + 3600,
    'auth_time' => time() - 20, 'firebase' => ['sign_in_provider' => 'google.com']];
$sign = fn($values, $key = null, $kid = 'fixture') => \Firebase\JWT\JWT::encode($values, $key ?? $privatePem, 'RS256', $kid);
auditCheck($verifier->verify($sign($claims))->sub === 'fixture-user', 'A correctly signed Google identity is accepted');
foreach (['aud' => 'other-project', 'iss' => 'https://attacker.test', 'exp' => time() - 10, 'iat' => time() + 100,
    'auth_time' => time() + 100, 'email_verified' => false, 'sub' => '', 'firebase' => ['sign_in_provider' => 'password']] as $field => $value) {
    auditReject(fn() => $verifier->verify($sign(array_replace($claims, [$field => $value]))), 'Rejects invalid identity claim: ' . $field);
}
$other = openssl_pkey_new($keyOptions);
openssl_pkey_export($other, $otherPem, null, $keyOptions);
auditReject(fn() => $verifier->verify($sign($claims, $otherPem)), 'Forged signatures cannot authenticate');
auditReject(fn() => $verifier->verify($sign($claims, null, 'unknown')), 'Unknown signing keys cannot authenticate');
auditReject(fn() => $verifier->verify('arbitrary-bearer-token'), 'A bearer string alone cannot authenticate');
\Config\Services::injectMock('firebaseTokenVerifier', $verifier);
$request = auditRequest('POST', ['uid' => 'victim', 'email' => 'victim@example.test', 'fastLogin' => true, 'authTime' => 'now'], ['Authorization' => 'Bearer ' . $sign($claims)]);
$controller = auditController(\App\Controllers\Auth::class, [], $request);
auditCheck($controller->firebaseAuth()->getStatusCode() === 401, 'Fast login cannot substitute another account for the signed identity');

$filter = new \App\Filters\SameOriginFilter();
foreach ([['Origin' => 'https://portal.example'], ['Referer' => 'https://portal.example/form'], ['Sec-Fetch-Site' => 'same-origin']] as $headers) {
    auditCheck($filter->before(auditRequest('POST', [], $headers)) === null, 'Existing same-origin form and AJAX submissions are accepted');
}
foreach ([['Origin' => 'https://evil.test'], ['Origin' => 'null'], ['Origin' => 'https://portal.example.evil.test'], ['Origin' => 'https://portal.example:444'], ['Sec-Fetch-Site' => 'cross-site']] as $headers) {
    auditCheck($filter->before(auditRequest('POST', [], $headers))->getStatusCode() === 403, 'Cross-origin and opaque writes are blocked');
}
auditCheck($filter->before(auditRequest())->getStatusCode() === 403, 'Requests without browser provenance or a CSRF token are blocked');
auditCheck($filter->before(auditRequest('POST', [], ['X-CSRF-TOKEN' => service('security')->getHash()])) === null, 'Non-browser clients can submit a valid session CSRF token');
auditCheck($filter->before(auditRequest('GET')) === null, 'Read requests remain available');
$headers = new \App\Filters\SecurityHeadersFilter();
$response = new \CodeIgniter\HTTP\Response(config('App'));
$response->setHeader('X-Powered-By', 'fixture');
$headers->after(auditRequest('GET'), $response);
auditCheck(str_contains($response->getHeaderLine('Permissions-Policy'), 'camera=(self)') && $response->getHeaderLine('X-Frame-Options') === 'SAMEORIGIN', 'Camera capture and same-site PDF previews remain available');
auditCheck(! $response->hasHeader('X-Powered-By') && ! $response->hasHeader('X-Security-Filter'), 'Responses omit runtime identifiers');
$policy = explode('; ', $response->getHeaderLine('Content-Security-Policy'));
auditCheck(! array_diff(["base-uri 'self'", "form-action 'self'", "frame-ancestors 'self'", "object-src 'none'"], $policy), 'Browser policy restricts forms, base URLs, framing and plugins');
auditCheck(in_array('securityHeaders', config('Filters')->required['after'], true), 'Response policies run as a required filter');
$cors = \CodeIgniter\HTTP\Cors::factory();
$crossOrigin = auditRequest('GET', [], ['Origin' => 'https://attacker.test']);
$response = new \CodeIgniter\HTTP\Response(config('App'));
$cors->addResponseHeaders($crossOrigin, $response);
auditCheck(! $response->hasHeader('Access-Control-Allow-Origin') && ! $response->hasHeader('Access-Control-Allow-Credentials'), 'Cross-site reads cannot access portal responses');
$preflight = $cors->handlePreflightRequest(
    auditRequest('OPTIONS', [], ['Origin' => 'https://attacker.test', 'Access-Control-Request-Method' => 'POST']),
    new \CodeIgniter\HTTP\Response(config('App')),
);
auditCheck($preflight->getStatusCode() === 204 && ! $preflight->hasHeader('Access-Control-Allow-Origin'), 'Cross-site writes fail their browser preflight');
auditCheck(! str_contains(file_get_contents(FCPATH . '.htaccess'), 'Access-Control-'), 'The web server leaves CORS to CodeIgniter');
foreach (['app/Controllers/Auth.php', 'app/Controllers/Api/NotificationModalController.php', 'app/Controllers/Admin/Students.php'] as $controller) {
    auditCheck(! str_contains(file_get_contents($root . '/' . $controller), 'Access-Control-Allow-Origin'), "No endpoint bypasses the global browser policy: $controller");
}
foreach (['student/dashboard', 'login', 'student/orders', 'api/notifications'] as $page) {
    $request = auditRequest('GET');
    $request->getUri()->setPath('/' . $page);
    $response = new \CodeIgniter\HTTP\Response(config('App'));
    $response->setHeader('Cache-Control', 'public, max-age=3600');
    $headers->after($request, $response);
    $cache = $response->getHeaderLine('Cache-Control');
    auditCheck(str_contains($cache, 'private') && str_contains($cache, 'no-store') && ! str_contains($cache, 'public'), "Personalized content stays private on $page");
}
$request = auditRequest('GET');
$request->getUri()->setPath('/product-thumbnail/catalog.jpg');
$response = new \CodeIgniter\HTTP\Response(config('App'));
$response->removeHeader('Cache-Control');
$response->setHeader('Content-Type', 'image/jpeg')->setHeader('Cache-Control', 'public, max-age=3600');
$headers->after($request, $response);
auditCheck($response->getHeaderLine('Cache-Control') === 'public, max-age=3600', 'Public product thumbnails remain cacheable');
foreach (['test/notifications/cleanup', 'test/email/all', 'debug/session', 'gsu/clear-reset-cache', 'admin/vehicle-passes/view-document-debug/1/id_document'] as $path) {
    auditCheck(\App\Filters\DevelopmentOnlyFilter::isDiagnostic($path), 'Production diagnostics are blocked: ' . $path);
}
auditCheck(!\App\Filters\DevelopmentOnlyFilter::isDiagnostic('student/vehicle-pass/process-reupload/1'), 'Normal document resubmission stays available');

// Generate model-shaped tables in memory. Application database connections are never used.
$forge = \Config\Database::forge($db);
foreach ([new \App\Models\ShoppingCartModel(), new \App\Models\OrderModel(), new \App\Models\OrderItemModel(), new \App\Models\NotificationModel(), new \App\Models\NotificationPreferencesModel()] as $model) {
    $reflection = new ReflectionClass($model);
    $fields = ['id' => ['type' => 'INTEGER', 'auto_increment' => true]];
    foreach (array_merge($reflection->getProperty('allowedFields')->getValue($model), ['created_at', 'updated_at']) as $field) {
        $fields[$field] = ['type' => in_array($field, ['student_id', 'user_id', 'order_id', 'product_id', 'quantity', 'is_read'], true) ? 'INTEGER' : 'TEXT', 'null' => true];
    }
    $forge->addField($fields); $forge->addKey('id', true); $forge->createTable($reflection->getProperty('table')->getValue($model));
}
$db->query('CREATE TABLE products (id INTEGER PRIMARY KEY, name TEXT, description TEXT, price REAL, stock INTEGER)');
$db->query('CREATE TABLE product_variations (id INTEGER PRIMARY KEY, product_id INTEGER, variation_name TEXT, is_required INTEGER DEFAULT 0)');
$db->query('CREATE TABLE product_variation_options (id INTEGER PRIMARY KEY, variation_id INTEGER, option_name TEXT, price_adjustment REAL, stock_adjustment INTEGER, is_active INTEGER)');
$db->table('products')->insertBatch([
    ['id' => 1, 'name' => 'Fixture Shirt', 'price' => 100, 'stock' => 10], ['id' => 2, 'name' => 'Other Product', 'price' => 20, 'stock' => 5],
]);
$db->table('product_variations')->insertBatch([['id' => 1, 'product_id' => 1, 'variation_name' => 'Size'], ['id' => 2, 'product_id' => 2, 'variation_name' => 'Size']]);
$db->table('product_variation_options')->insertBatch([
    ['id' => 1, 'variation_id' => 1, 'option_name' => 'Small', 'price_adjustment' => 120, 'stock_adjustment' => 3, 'is_active' => 1],
    ['id' => 2, 'variation_id' => 2, 'option_name' => 'Other', 'price_adjustment' => 1, 'stock_adjustment' => 100, 'is_active' => 1],
    ['id' => 3, 'variation_id' => 1, 'option_name' => 'Inactive', 'price_adjustment' => 1, 'stock_adjustment' => 100, 'is_active' => 0],
]);
$resolver = new \App\Services\CheckoutItems($db);
$items = $resolver->resolve([['product_id' => 1, 'quantity' => 2, 'price' => -100, 'selected_variations' => [['option_id' => 1, 'option_name' => 'Forged']]]]);
auditCheck($items[0]['subtotal'] === 240.0 && str_contains($items[0]['selected_variations'], 'Small'), 'Checkout uses catalog prices and option names');
foreach ([0, -1, 1.5, 'many', 10001] as $quantity) {
    auditReject(fn() => $resolver->resolve([['product_id' => 1, 'quantity' => $quantity]]), 'Invalid checkout quantity is rejected: ' . $quantity);
}
foreach ([2, 3, 999] as $option) auditReject(fn() => $resolver->resolve([['product_id' => 1, 'quantity' => 1, 'variations' => [['option_id' => $option]]]]), 'Options must be active and belong to the purchased product: ' . $option);
auditReject(fn() => $resolver->resolve([['product_id' => 1, 'quantity' => 6], ['product_id' => 1, 'quantity' => 6]]), 'Duplicate cart rows cannot bypass the combined stock limit');
auditReject(fn() => $resolver->resolve([['product_id' => 1, 'quantity' => 4, 'variations' => [['option_id' => 1]]]]), 'Variant stock is enforced');
$db->table('product_variations')->where('id', 1)->update(['is_required' => 1]);
auditReject(fn() => $resolver->resolve([['product_id' => 1, 'quantity' => 1]]), 'Required variation groups cannot be omitted');
auditCheck(count($resolver->resolve([['product_id' => 1, 'quantity' => 1, 'variations' => [['option_id' => 1]]]])) === 1, 'Required variation selections remain purchasable');
$db->table('product_variations')->where('id', 1)->update(['is_required' => 0]);

$session->data = ['student_id' => 1, 'student_logged_in' => true];
$cart = new \App\Models\ShoppingCartModel($db);
$cartId = $cart->insert(['student_id' => 2, 'product_id' => 1, 'quantity' => 1]);
foreach (['updateItem', 'updateItemVariations', 'removeItem'] as $action) {
    $request = auditRequest('POST', ['cart_item_id' => $cartId, 'quantity' => 9, 'selected_variations' => [['option_id' => 1]]]);
    $controller = auditController(\App\Controllers\Api\CartController::class, ['cartModel' => $cart], $request);
    auditCheck($controller->$action()->getStatusCode() === 404 && (int) $cart->find($cartId)['quantity'] === 1, 'A student cannot mutate another student cart through ' . $action);
}
$ownId = $cart->insert(['student_id' => 1, 'product_id' => 1, 'quantity' => 1]);
$controller = auditController(\App\Controllers\Api\CartController::class, ['cartModel' => $cart], auditRequest('POST', ['cart_item_id' => $ownId]));
auditCheck($controller->removeItem()->getStatusCode() === 200 && !$cart->find($ownId) && $cart->find($cartId), 'JSON cart removal deletes only the signed-in student item');

$db->query('CREATE TABLE vehicle_passes (id INTEGER PRIMARY KEY, student_id INTEGER, student_id_scan TEXT, sticker_placement_proof TEXT)');
$db->table('vehicle_passes')->insert(['id' => 1, 'student_id' => 2, 'student_id_scan' => 'private.png', 'sticker_placement_proof' => 'private.jpg']);
$documents = auditController(\App\Controllers\DocumentServeController::class, ['vehiclePassModel' => new \App\Models\VehiclePassModel($db)], auditRequest('GET'));
auditCheck($documents->serveVehiclePassDocument(1, 'student_id_scan')->getStatusCode() === 403, 'Document compatibility URLs enforce application ownership');
auditCheck($documents->serveStickerProof('private.jpg')->getStatusCode() === 404, 'Sticker proof aliases enforce application ownership');
$session->data = [];
$documents = auditController(\App\Controllers\DocumentServeController::class, ['vehiclePassModel' => new \App\Models\VehiclePassModel($db)], auditRequest('GET'));
auditCheck($documents->serveVehiclePassDocument(1, 'student_id_scan')->getStatusCode() === 401 && $documents->serveStickerProof('private.jpg')->getStatusCode() === 401, 'Guest document requests require authentication');

// Deliberate item failure after order insertion must leave no order behind.
$session->data = ['student_id' => 1, 'student_logged_in' => true];
$payload = ['first_name' => 'Test', 'last_name' => 'Student', 'email' => 'fixture@example.test', 'phone' => '09123456789', 'product_id' => 1, 'quantity' => 2];
$properties = ['cartModel' => $cart, 'productModel' => new \App\Models\ProductModel($db), 'orderModel' => new \App\Models\OrderModel($db),
    'orderItemModel' => new class($db) extends \App\Models\OrderItemModel { public bool $attempted = false; public function insert($data = null, bool $returnID = true) { $this->attempted = true; return false; } }];
$checkout = auditController(\App\Controllers\Student\CheckoutController::class, $properties, auditRequest('POST', $payload));
$result = json_decode($checkout->processOrder()->getBody(), true);
auditCheck(!$result['success'] && $properties['orderItemModel']->attempted && $db->table('orders')->countAllResults() === 0, 'Failed order items roll back the order instead of leaving partial data');
$properties['orderItemModel'] = new \App\Models\OrderItemModel($db);
$properties['notificationService'] = new class { public function notifyAdminsNewOrder(...$args) { throw new Error('Expected notification failure'); } };
$properties['profileModel'] = new class { public function findByStudentId($id) { throw new RuntimeException('No email in this isolated fixture'); } };
$checkout = auditController(\App\Controllers\Student\CheckoutController::class, $properties, auditRequest('POST', $payload));
$result = json_decode($checkout->processOrder()->getBody(), true);
auditCheck($result['success'] && $db->table('orders')->countAllResults() === 1 && $db->table('order_items')->countAllResults() === 1, 'Orders commit completely and survive a notification failure');
auditCheck((int) $db->table('products')->where('id', 1)->get()->getRowArray()['stock'] === 10, 'Submission leaves inventory deduction to the staff completion workflow');
auditCheck((float) $db->table('orders')->get()->getRowArray()['total_amount'] === 200.0, 'Saved order totals match catalog prices');
foreach (['processOrder', 'buyNow'] as $action) {
    $checkout = auditController(\App\Controllers\Student\CheckoutController::class, $properties, auditRequest('POST', array_replace($payload, ['quantity' => 1.5])));
    auditCheck($checkout->$action()->getStatusCode() === 422 && $db->table('orders')->countAllResults() === 1, $action . ' rejects fractional quantities before saving');
}

// Identical numeric IDs in separate role tables must never share notifications.
$completion = new \App\Services\OrderCompletion($db);
$savedOrder = $db->table('orders')->get()->getRowArray();
$savedId = (int) $savedOrder['id'];
$completion->save($savedId, ['status' => 'completed']);
$completion->save($savedId, ['status' => 'completed', 'or_number' => 'FIXTURE-OR']);
auditCheck((int) $db->table('products')->where('id', 1)->get()->getRowArray()['stock'] === 8, 'Completion retries and receipt edits deduct stock exactly once');
auditReject(fn() => $completion->save($savedId, ['status' => 'ready']), 'Completed orders cannot reopen and deduct inventory again');
$newId = $db->table('orders')->insert(['student_id' => 1, 'status' => 'ready']) ? (int) $db->insertID() : 0;
$db->table('order_items')->insertBatch([
    ['order_id' => $newId, 'product_id' => 1, 'quantity' => 1, 'selected_variations' => json_encode([['option_id' => 1]])],
    ['order_id' => $newId, 'product_id' => 2, 'quantity' => 6, 'selected_variations' => null],
]);
auditReject(fn() => $completion->save($newId, ['status' => 'completed']), 'Insufficient completion inventory rejects the status transition');
auditCheck((int) $db->table('product_variation_options')->where('id', 1)->get()->getRowArray()['stock_adjustment'] === 3 && $db->table('orders')->where('id', $newId)->get()->getRowArray()['status'] === 'ready', 'Failed completion rolls back earlier inventory deductions and order status');
$db->table('order_items')->where('order_id', $newId)->where('product_id', 2)->update(['is_cancelled' => 1]);
$completion->save($newId, ['status' => 'completed']);
auditCheck((int) $db->table('product_variation_options')->where('id', 1)->get()->getRowArray()['stock_adjustment'] === 2 && (int) $db->table('products')->where('id', 2)->get()->getRowArray()['stock'] === 5, 'Completion deducts variant inventory and skips cancelled items');

$notifications = new \App\Models\NotificationModel($db);
$mine = $notifications->createNotification(1, 'system', 'Student fixture', 'Private student update')['notification_id'];
$other = $notifications->createNotification(2, 'system', 'Other student fixture', 'Another student update')['notification_id'];
$staff = $notifications->createNotification(1, 'system', 'Staff fixture', 'Private staff update', null, null, null, true)['notification_id'];
auditCheck(count($notifications->getUserNotifications(1)) === 1 && count($notifications->getUserNotifications(1, ['is_admin' => true])) === 1, 'Student and staff feeds use separate recipient columns');
$controller = auditController(\App\Controllers\Student\NotificationController::class, ['notificationModel' => $notifications], auditRequest('POST', ['notification_id' => $other]));
auditCheck($controller->markAsRead()->getStatusCode() === 404 && !(int) $notifications->find($other)['is_read'], 'Students cannot read another student notification');
$controller = auditController(\App\Controllers\Student\NotificationController::class, ['notificationModel' => $notifications], auditRequest('POST', ['notification_id' => $mine]));
auditCheck(json_decode($controller->markAsRead()->getBody(), true)['success'] && (int) $notifications->find($mine)['is_read'] === 1, 'JSON mark-read persists on the signed-in student notification');
$controller = auditController(\App\Controllers\Student\NotificationController::class, ['notificationModel' => $notifications], auditRequest('POST', ['notification_id' => $staff]));
auditCheck($controller->deleteNotification()->getStatusCode() === 404 && $notifications->find($staff) !== null, 'Students cannot delete a staff notification with the same recipient ID');
$controller = auditController(\App\Controllers\Student\NotificationController::class, ['notificationModel' => $notifications], auditRequest('GET'));
$poll = json_decode($controller->poll()->getBody(), true);
auditCheck($poll['success'] && count($poll['new_notifications']) === 1 && (int) $poll['new_notifications'][0]['id'] === (int) $mine, 'Legacy student polling reads the actual recipient column');
$session->data = ['admin_id' => 1, 'admin_logged_in' => true];
$controller = auditController(\App\Controllers\NotificationController::class, ['notificationModel' => $notifications], auditRequest('GET')->setGlobal('get', ['include_dynamic' => 'false']));
$recent = json_decode($controller->getRecentNotifications()->getBody(), true);
auditCheck($recent['success'] && count($recent['notifications']) === 1 && (int) $recent['notifications'][0]['id'] === (int) $staff, 'Staff recent-notification aliases preserve role scope');
$current = ['authenticated' => true, 'type' => 'admin', 'id' => 1];
$controller = auditController(\App\Controllers\Api\UniversalNotificationController::class, ['notificationModel' => $notifications, 'currentUser' => $current], auditRequest('POST', ['notification_id' => $other]));
auditCheck($controller->markAsRead()->getStatusCode() === 403, 'Universal notification actions reject foreign recipients');
$controller = auditController(\App\Controllers\Api\UniversalNotificationController::class, ['notificationModel' => $notifications, 'currentUser' => $current], auditRequest('POST'));
auditCheck(json_decode($controller->markAllAsRead()->getBody(), true)['success'] && (int) $notifications->find($staff)['is_read'] === 1 && !(int) $notifications->find($other)['is_read'], 'Mark-all-read persists only within the authenticated role');
$session->data = ['student_id' => 1, 'student_logged_in' => true];
$print = auditController(\App\Controllers\PrintPreviewController::class, [], auditRequest('GET'));
auditCheck($print->reportPreview()->getStatusCode() === 403, 'Student print access cannot load staff reports');
