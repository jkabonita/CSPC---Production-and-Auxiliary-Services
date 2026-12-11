<?php
// Run: php tests/regression/login_access.php [deployment checkout path]
// Exercise the real controller and view without opening a database connection.
$root = dirname(__DIR__, 2);
$appRoot = $argv[1] ?? $root;
define('ENVIRONMENT', 'testing');
define('FCPATH', $root . '/public/');
require $root . '/app/Config/Paths.php';
$paths = new \Config\Paths();
require $paths->systemDirectory . '/Boot.php';
\CodeIgniter\Boot::bootConsole($paths);
require_once $appRoot . '/app/Controllers/Auth.php';
\Config\Services::injectMock('security', new class {
    public function getHash(): string { return 'login-access-test'; }
    public function getTokenName(): string { return 'csrf_test'; }
    public function getHeaderName(): string { return 'X-CSRF-TOKEN'; }
});
\Config\Services::injectMock('session', new class {
    public function getFlashdata(?string $key = null): mixed { return null; }
});

$reflection = new ReflectionClass(\App\Controllers\Auth::class);
foreach (['guest', 'student', 'staff', 'mixed'] as $scenario) {
    $sessions = [];
    if (in_array($scenario, ['student', 'mixed'], true)) {
        $sessions['student_1'] = ['type' => 'student', 'id' => 1];
    }
    if (in_array($scenario, ['staff', 'mixed'], true)) {
        $sessions['admin_2'] = ['type' => 'admin', 'id' => 2];
    }
    $manager = new class($sessions) {
        public function __construct(public array $sessions) {}
        public function getActiveSessions(): array { return $this->sessions; }
        public function isUserLoggedIn(string $type): bool {
            return isset($this->sessions[$type . '_1']);
        }
    };
    $controller = $reflection->newInstanceWithoutConstructor();
    $reflection->getProperty('sessionManager')->setValue($controller, $manager);
    $reflection->getProperty('response')->setValue($controller, new \CodeIgniter\HTTP\Response(config('App')));
    $result = $controller->login();
    if ($result->getStatusCode() !== 200 || $result->hasHeader('Location')
        || !str_contains($result->getBody(), 'Sign in to your account')
        || !str_contains($result->getHeaderLine('Cache-Control'), 'no-store')
        || $manager->sessions !== $sessions) {
        throw new RuntimeException('Login access regression for ' . $scenario);
    }
    echo 'PASS: ' . $scenario . ' receives the uncached sign-in form and keeps existing sessions.' . PHP_EOL;
}
