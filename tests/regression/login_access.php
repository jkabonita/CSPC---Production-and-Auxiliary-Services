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
$session = new class {
    public array $data = [];
    public function get($key) { return $this->data[$key] ?? null; }
    public function remove($key): void { unset($this->data[$key]); }
    public function getFlashdata(?string $key = null): mixed { return null; }
};
\Config\Services::injectMock('session', $session);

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

function loginPageConfig($response): array {
    preg_match('/<script id="loginConfig" type="application\/json">(.*?)<\/script>/s', $response->getBody(), $match);
    return json_decode($match[1], true, 512, JSON_THROW_ON_ERROR);
}
$session->data = ['student_logged_in' => true, 'student_id' => 7, 'student_name' => '<Fixture> Student',
    'student_email' => 'fixture@example.test', 'student_login_welcome' => 7];
$result = $controller->login();
$config = loginPageConfig($result);
if (($config['welcome']['name'] ?? '') !== '<Fixture> Student'
    || !str_ends_with($config['dashboardUrl'], '/student/dashboard')
    || $session->get('student_login_welcome') !== null
    || !str_contains($result->getBody(), 'Welcome, &lt;Fixture&gt; Student!')) {
    throw new RuntimeException('Completed email-code/password sign-in must welcome the authenticated student safely on /login');
}
if (loginPageConfig($controller->login())['welcome'] !== null) throw new RuntimeException('Refreshing /login repeated the welcome');
$session->data['student_login_welcome'] = 99;
if (loginPageConfig($controller->login())['welcome'] !== null) throw new RuntimeException('Welcome leaked across student sessions');
$session->data['student_login_welcome'] = 7;
$session->data['student_logged_in'] = false;
if (loginPageConfig($controller->login())['welcome'] !== null) throw new RuntimeException('Guest received an authenticated welcome');
echo 'PASS: Completed sign-in welcomes only the current student on /login once; refresh, other sessions and guests cannot replay it.' . PHP_EOL;

$session->data = ['student_logged_in' => true, 'student_id' => 7, 'student_name' => 'Fixture Student',
    'student_email' => 'fixture@example.test', 'student_login_welcome' => 7];
$dashboard = view('student/dashboard/index', ['student' => ['name' => 'Fixture Student']]);
if (str_contains($dashboard, 'id="login-welcome"') || str_contains($dashboard, 'showLoginWelcome')
    || str_contains($dashboard, 'login-welcome.css') || !str_contains($dashboard, 'id="password-setup-modal"')
    || !str_contains($dashboard, 'id="student-id-setup-modal"')) {
    throw new RuntimeException('Dashboard must omit the welcome while preserving required account-setup dialogs');
}
echo 'PASS: Rendered dashboard excludes the welcome even with a pending marker and preserves account-setup dialogs.' . PHP_EOL;
