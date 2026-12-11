<?php
/** Run: php tests/regression/google_login.php. Uses only an isolated in-memory database. */
$root = dirname(__DIR__, 2);
define('ENVIRONMENT', 'testing');
define('FCPATH', $root . '/public/');
require $root . '/app/Config/Paths.php';
$paths = new \Config\Paths();
require $paths->systemDirectory . '/Boot.php';
class GoogleLoginTestBoot extends \CodeIgniter\Boot
{
    public static function initialize($paths): void { static::definePathConstants($paths); static::bootTest($paths); }
}
GoogleLoginTestBoot::initialize($paths);
helper(['url', 'dynamic_url']);
// A remote photo must never be downloaded on the authentication request.
function cacheGooglePhoto($url, $uid) { throw new RuntimeException('Photo download blocked the login response'); }
function checkGoogleLogin(bool $ok, string $label): void {
    if (!$ok) throw new RuntimeException($label);
    echo 'PASS: ' . $label . PHP_EOL;
}
$routes = service('routes'); $routes->loadRoutes();
checkGoogleLogin(isset($routes->getRoutes('POST')['api/profile/sync-google-photo']), 'Deferred photo endpoint is registered at the URL used by the dashboard');
config('Database')->tests = ['DBDriver' => 'SQLite3', 'database' => ':memory:', 'DBPrefix' => '', 'DBDebug' => true];
$db = \Config\Database::connect();
$forge = \Config\Database::forge($db);
foreach ([new \App\Models\StudentAuthModel(), new \App\Models\StudentProfileModel()] as $model) {
    $fields = ['id' => ['type' => 'INTEGER', 'auto_increment' => true]];
    $reflection = new ReflectionClass($model);
    foreach (array_merge($reflection->getProperty('allowedFields')->getValue($model), ['created_at', 'updated_at']) as $field) {
        $fields[$field] = ['type' => $field === 'student_id' ? 'INTEGER' : 'TEXT', 'null' => true];
    }
    $forge->addField($fields); $forge->addKey('id', true);
    $forge->createTable($reflection->getProperty('table')->getValue($model));
}
$session = new class {
    public array $data = [];
    public bool $closed = false;
    public function get($key = null) { return $key === null ? $this->data : ($this->data[$key] ?? null); }
    public function set($key, $value = null): void {
        if ($this->closed) throw new RuntimeException('Session was written after releasing the lock');
        $this->data = array_merge($this->data, is_array($key) ? $key : [$key => $value]);
    }
    public function remove($key): void { unset($this->data[$key]); }
    public function close(): void { $this->closed = true; }
};
$cache = new class {
    private array $data = [];
    public function get($key) { return $this->data[$key] ?? null; }
    public function save($key, $value, $ttl = 60): bool { $this->data[$key] = $value; return true; }
    public function delete($key): bool { unset($this->data[$key]); return true; }
};
\Config\Services::injectMock('session', $session);
\Config\Services::injectMock('cache', $cache);
$students = new \App\Models\StudentModel();
$manager = new class($session) {
    public array $last = [];
    public function __construct(private $session) {}
    public function setUserSession($type, $data): bool {
        $this->last = $data;
        $this->session->set(['student_id' => $data['id'], 'student_logged_in' => true]);
        return true;
    }
};
$verification = new class {
    public function deleteAllCodesForUser($id): void {}
    public function deleteAllCodesForEmail($email): void {}
};
function callGoogleController($class, $method, array $properties, array $payload, bool $token = true): array {
    $request = new \CodeIgniter\HTTP\IncomingRequest(config('App'), new \CodeIgniter\HTTP\URI('http://localhost/'), null, new \CodeIgniter\HTTP\UserAgent());
    $request->setMethod('POST'); $request->setBody(json_encode($payload));
    $request->setHeader('Content-Type', 'application/json');
    if ($token) $request->setHeader('Authorization', 'Bearer isolated-test-token');
    $reflection = new ReflectionClass($class);
    $controller = $reflection->newInstanceWithoutConstructor();
    foreach ($properties as $key => $value) $reflection->getProperty($key)->setValue($controller, $value);
    $controller->initController($request, new \CodeIgniter\HTTP\Response(config('App')), service('logger'));
    $response = $reflection->getMethod($method)->invoke($controller, ...($reflection->getMethod($method)->isPrivate() ? [$payload] : []));
    return [$response->getStatusCode(), json_decode($response->getBody(), true), $response];
}
$properties = ['session' => $session, 'studentModel' => $students, 'sessionManager' => $manager, 'verificationModel' => $verification];
$payload = ['uid' => 'google-login-regression', 'email' => 'fixture@my.cspc.edu.ph', 'displayName' => 'Fixture Student',
    'photoURL' => 'https://lh3.googleusercontent.com/isolated-test', 'emailVerified' => true, 'fastLogin' => true, 'authTime' => 'now'];
\Config\Services::injectMock('firebaseTokenVerifier', new class($payload) {
    public function __construct(private array $payload) {}
    public function verify(string $token): object {
        if ($token !== 'isolated-test-token') throw new RuntimeException('Invalid test token');
        return (object) ['sub' => $this->payload['uid'], 'email' => $this->payload['email'], 'name' => $this->payload['displayName'], 'picture' => $this->payload['photoURL']];
    }
});
$photoFile = WRITEPATH . 'profile_photos/google_login_regression_' . getmypid() . '.jpg';
try {
    [, $result] = callGoogleController(\App\Controllers\Auth::class, 'firebaseAuth', $properties, $payload, false);
    checkGoogleLogin(!$result['success'] && $db->table('students_auth')->countAllResults() === 0, 'Missing authorization cannot create an account');
    [, $result] = callGoogleController(\App\Controllers\Auth::class, 'firebaseAuth', $properties, $payload);
    $id = $manager->last['id'];
    checkGoogleLogin($result['success'] && $db->table('students_auth')->countAllResults() === 1 && $db->table('student_profiles')->countAllResults() === 1, 'First Google login creates auth and profile without downloading a photo');
    checkGoogleLogin($result['setup_required'] === ['password', 'student_id'] && $session->get('google_photo_sync_' . $id), 'New students retain setup requirements and schedule photo sync');
    checkGoogleLogin($students->find($id)['google_photo'] === $payload['photoURL'] && $manager->last['photo'] === null, 'Google source is persisted while the session uses an avatar');
    checkGoogleLogin($result['welcome'] === ['name' => 'Fixture Student', 'photo_url' => $payload['photoURL']]
        && str_ends_with($result['redirect'], '/student/dashboard') && !$session->get('student_login_welcome'),
        'Google returns the verified name and photo for a login-page welcome, with a direct dashboard destination');
    echo 'First-user controller time: ' . $result['performance']['auth_time_ms'] . ' ms (isolated SQLite)' . PHP_EOL;
    callGoogleController(\App\Controllers\Auth::class, 'firebaseAuth', $properties, $payload);
    checkGoogleLogin($db->table('students_auth')->countAllResults() === 1, 'Repeat sign-in reuses the account');
    file_put_contents($photoFile, 'local-cache-fixture');
    $students->update($id, ['photo' => basename($photoFile)]);
    callGoogleController(\App\Controllers\Auth::class, 'firebaseAuth', $properties, $payload);
    checkGoogleLogin(!$session->get('google_photo_sync_' . $id) && $manager->last['photo'] === basename($photoFile), 'Fresh cached photo is reused without a sync request');
    [, $cachedResult] = callGoogleController(\App\Controllers\Auth::class, 'firebaseAuth', $properties, $payload);
    checkGoogleLogin(str_contains($cachedResult['welcome']['photo_url'], '/profile-photo/' . basename($photoFile)), 'Welcome reuses an existing cached profile photo');
    touch($photoFile, time() - 8 * 86400); clearstatcache();
    callGoogleController(\App\Controllers\Auth::class, 'firebaseAuth', $properties, $payload);
    checkGoogleLogin($session->get('google_photo_sync_' . $id) && $manager->last['photo'] === basename($photoFile), 'Stale cached photo stays visible while refresh is deferred');
    unlink($photoFile); clearstatcache();
    [, $result] = callGoogleController(\App\Controllers\Auth::class, 'firebaseAuth', $properties, $payload);
    checkGoogleLogin($result['success'] && $manager->last['photo'] === null, 'Missing cached photo cannot trigger an emergency download during sign-in');

    $properties['activityLogger'] = new class { public function logLogin($id, $method): void {} };
    foreach (['createStudentSessionAjax', 'createUserSessionAjax'] as $method) {
        [, $result] = callGoogleController(\App\Controllers\Auth::class, $method, $properties, $students->find($id));
        checkGoogleLogin($result['success'] && $result['welcome']['name'] === 'Fixture Student'
            && str_ends_with($result['redirect'], '/student/dashboard') && !$session->get('student_login_welcome'),
            $method . ' returns a personalized login welcome without staging a dashboard modal');
    }
    [, , $response] = callGoogleController(\App\Controllers\Auth::class, 'createUserSession', $properties, $students->find($id));
    checkGoogleLogin(str_ends_with($response->getHeaderLine('Location'), '/login') && $session->get('student_login_welcome') === (int) $id,
        'Email verification and non-AJAX password sign-in redirect to /login with a one-time welcome');

    $image = new class($session) {
        public bool $fail = false;
        public int $calls = 0;
        public $afterDownload;
        public function __construct(private $session) {}
        public function cacheGooglePhoto($url, $uid) {
            checkGoogleLogin($this->session->closed, 'Photo download starts after the PHP session lock is released');
            checkGoogleLogin($url === 'https://lh3.googleusercontent.com/isolated-test' && $uid === 'google-login-regression', 'Sync uses saved account sources');
            $this->calls++;
            if ($this->afterDownload) ($this->afterDownload)();
            return $this->fail ? null : 'google_synced_fixture.jpg';
        }
    };
    $profileProperties = ['studentAuthModel' => new \App\Models\StudentAuthModel(), 'studentProfileModel' => new \App\Models\StudentProfileModel(), 'imageService' => $image];
    [, $result] = callGoogleController(\App\Controllers\Student\ProfileController::class, 'syncGooglePhoto', $profileProperties, ['background' => true]);
    checkGoogleLogin($result['success'] && $students->find($id)['photo'] === 'google_synced_fixture.jpg', 'Deferred photo sync persists the photo and returns its local URL');
    $session->closed = false;
    callGoogleController(\App\Controllers\Student\ProfileController::class, 'syncGooglePhoto', $profileProperties, ['background' => true]);
    checkGoogleLogin($image->calls === 1, 'Consumed photo sync is not downloaded again');
    $session->set('google_photo_sync_' . $id, true); $image->fail = true;
    [, $result] = callGoogleController(\App\Controllers\Student\ProfileController::class, 'syncGooglePhoto', $profileProperties, ['background' => true]);
    checkGoogleLogin(!$result['success'] && $students->find($id)['photo'] === 'google_synced_fixture.jpg' && $session->get('student_logged_in'), 'Failed photo sync preserves the signed-in session and previous photo');
    $session->closed = false; $session->set('google_photo_sync_' . $id, true); $image->fail = false;
    $image->afterDownload = static fn () => $db->table('student_profiles')->where('student_id', $id)->update(['photo' => 'uploaded_during_sync.jpg']);
    [, $result] = callGoogleController(\App\Controllers\Student\ProfileController::class, 'syncGooglePhoto', $profileProperties, ['background' => true]);
    checkGoogleLogin($result['success'] && !isset($result['photo_url']) && $students->find($id)['photo'] === 'uploaded_during_sync.jpg', 'Deferred sync cannot overwrite a photo uploaded while the download was running');
    $session->closed = false; $session->data = [];
    [$status, $result] = callGoogleController(\App\Controllers\Student\ProfileController::class, 'syncGooglePhoto', $profileProperties, ['background' => true]);
    checkGoogleLogin($status === 401 && !$result['success'], 'Photo sync requires an authenticated student');
} finally {
    if (is_file($photoFile)) unlink($photoFile);
}
