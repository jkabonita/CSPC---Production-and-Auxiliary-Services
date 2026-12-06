<?php
/** Isolated SQLite persistence and controller checks; no application accounts are read or changed. */
$root = dirname(__DIR__, 2);
define('ENVIRONMENT', 'testing');
define('FCPATH', $root . '/public/');
require $root . '/app/Config/Paths.php';
$paths = new \Config\Paths();
require $paths->systemDirectory . '/Boot.php';
class SchoolIdTestBoot extends \CodeIgniter\Boot
{
    public static function initialize(\Config\Paths $paths): void { static::definePathConstants($paths); static::bootTest($paths); }
}
SchoolIdTestBoot::initialize($paths);
helper(['url', 'form']);
function checkSchoolId(bool $ok, string $label): void { if (!$ok) throw new RuntimeException($label); echo "PASS: $label\n"; }
$db = \Config\Database::connect(['DBDriver' => 'SQLite3', 'database' => ':memory:', 'DBPrefix' => '', 'DBDebug' => true], false);
$fields = ['id' => ['type' => 'INTEGER', 'auto_increment' => true]];
foreach (['student_id','name','student_id_number','student_id_card_image','student_id_card_uploaded_at','student_id_verification_method','phone','date_of_birth','address','bio','program','college','profile_photo','photo','google_photo','google_photo_synced','total_spent','created_at','updated_at'] as $field) $fields[$field] = ['type' => 'TEXT', 'null' => true];
$forge = \Config\Database::forge($db); $forge->addField($fields); $forge->addKey('id', true); $forge->createTable('student_profiles');
require $root . '/app/Database/Migrations/2026-12-07-100000_AddStudentIdOfficePending.php';
$migration = new \App\Database\Migrations\AddStudentIdOfficePending($forge); $migration->up(); $migration->up();
checkSchoolId($db->fieldExists('student_id_office_pending_at', 'student_profiles'), 'Additive migration is safe to run twice');
$model = new \App\Models\StudentProfileModel($db);
$session = new class {
    public array $data = ['student_id' => 51, 'student_name' => 'Fixture Student'];
    public function get(?string $key = null): mixed { return $key === null ? $this->data : ($this->data[$key] ?? null); }
    public function set(array|string $key, mixed $value = null): void { $this->data = array_merge($this->data, is_array($key) ? $key : [$key => $value]); }
};
\Config\Services::injectMock('session', $session);
$auth = new class {
    public array $record = ['id' => 51, 'email' => 'fixture@my.cspc.edu.ph', 'password' => 'fixture-hash'];
    public function find($id) { return $this->record; }
};
class SchoolIdTestController extends \App\Controllers\Student\ProfileController
{
    public function __construct($auth, $profile) { $this->studentAuthModel = $auth; $this->studentProfileModel = $profile; }
}
function callSchoolId($auth, $model, string $method, array $data = []): array {
    $request = new \CodeIgniter\HTTP\IncomingRequest(config('App'), new \CodeIgniter\HTTP\URI('http://localhost/api/profile/' . $method), null, new \CodeIgniter\HTTP\UserAgent());
    $request->setMethod('POST'); $request->setHeader('Content-Type', 'application/json'); $request->setBody(json_encode($data));
    $response = new \CodeIgniter\HTTP\Response(config('App'));
    $controller = new SchoolIdTestController($auth, $model); $controller->initController($request, $response, service('logger'));
    $result = $controller->$method(); return [$result->getStatusCode(), json_decode($result->getBody(), true)];
}
[$code, $result] = callSchoolId($auth, $model, 'checkSetupStatus');
checkSchoolId($result['setup_required'] === ['student_id'], 'Missing ID prompts once before a choice');
[$code, $result] = callSchoolId($auth, $model, 'deferStudentId');
checkSchoolId($code === 200 && $result['student_status']['student_id_office_pending'] && !$result['student_status']['has_student_id'] && !$result['student_status']['profile_complete'], 'Office choice remains pending with no invented or verified ID');
$profile = $model->findByStudentId(51); $timestamp = $profile['student_id_office_pending_at'];
checkSchoolId($timestamp !== null && $profile['student_id_number'] === null, 'New-profile office deferral is persisted');
$session->data = ['student_id' => 51]; // New navigation/session, same database record.
[$code, $result] = callSchoolId($auth, $model, 'checkSetupStatus');
checkSchoolId($result['setup_required'] === [] && $result['student_status']['student_id_office_pending'], 'Office choice survives a fresh session');
callSchoolId($auth, $model, 'deferStudentId');
checkSchoolId($model->findByStudentId(51)['student_id_office_pending_at'] === $timestamp, 'Repeated deferral is idempotent');
$auth->record['password'] = '';
[$code, $result] = callSchoolId($auth, $model, 'checkSetupStatus');
checkSchoolId($result['setup_required'] === ['password'], 'Office deferral does not bypass password setup');
$auth->record['password'] = 'fixture-hash';
foreach (['', 'ABC123', '26100987', '2610098765'] as $number) {
    [$code, $result] = callSchoolId($auth, $model, 'setupStudentId', ['student_id_number' => $number]);
    checkSchoolId($code === 422 && !$result['success'], 'Server rejects malformed student number: ' . ($number ?: '(empty)'));
}
$model->createProfile(52, ['student_id_number' => '261009876']);
[$code, $result] = callSchoolId($auth, $model, 'setupStudentId', ['student_id_number' => '261009876']);
checkSchoolId($code === 409 && $result['is_duplicate'] && $model->findByStudentId(51)['student_id_number'] === null, 'Duplicate number cannot overwrite another student');
[$code, $result] = callSchoolId($auth, $model, 'setupStudentId', ['student_id_number' => '261009877', 'verification_method' => 'verified', 'student_name' => 'Untrusted OCR Name']);
$profile = $model->findByStudentId(51);
checkSchoolId($code === 200 && $result['success'] && $profile['student_id_number'] === '261009877' && $profile['student_id_office_pending_at'] === null && $profile['student_id_verification_method'] === 'manual', 'Manual submission resumes after deferral and clears pending state');
checkSchoolId($profile['name'] === 'Fixture Student', 'OCR does not overwrite the account name');
$created = $model->createProfile(53, ['student_id_card_image' => 'fictional.png', 'student_id_verification_method' => 'ocr_upload']);
checkSchoolId($model->find($created)['student_id_card_image'] === 'fictional.png', 'New-profile creation preserves ID upload fields');
$auth->record['email'] = 'fixture@cspc.edu.ph';
[$code] = callSchoolId($auth, $model, 'deferStudentId'); checkSchoolId($code === 403, 'Employee account cannot submit a student deferral');
$session->data = [];
[$code] = callSchoolId($auth, $model, 'deferStudentId'); checkSchoolId($code === 401, 'Guest cannot defer student identification');
[$code] = callSchoolId($auth, $model, 'setupStudentId'); checkSchoolId($code === 401, 'Guest cannot submit student identification');
// Exercise the actual navigation filter with fixture identity and a mocked model factory.
\Config\Services::injectMock('sessionManager', new class {
    public function isUserLoggedIn(string $type): bool { return true; }
    public function getActiveSessionType(): string { return 'student'; }
    public function getUserSession(string $type): array { return ['id' => 51]; }
});
$navigationModel = new class {
    public array $record = ['id' => 51, 'email' => 'fixture@my.cspc.edu.ph', 'password' => 'fixture-hash', 'student_id_office_pending_at' => '2026-12-07 10:00:00'];
    public function find($id) { return $this->record; }
};
\CodeIgniter\Config\Factories::injectMock('models', \App\Models\StudentModel::class, $navigationModel);
$filter = new \App\Filters\StudentAuthFilter();
$request = new \CodeIgniter\HTTP\IncomingRequest(config('App'), new \CodeIgniter\HTTP\URI('http://localhost/student/vehicle-pass/create'), null, new \CodeIgniter\HTTP\UserAgent());
$request->setMethod('GET');
checkSchoolId($filter->before($request) === null, 'Office-pending students can navigate to the vehicle-pass form');
$navigationModel->record['student_id_office_pending_at'] = null;
$redirect = $filter->before($request);
checkSchoolId($redirect instanceof \CodeIgniter\HTTP\RedirectResponse && str_contains($redirect->getHeaderLine('Location'), 'setup=student_id'), 'Missing ID with no choice still receives the onboarding prompt');
$navigationModel->record['student_id_office_pending_at'] = '2026-12-07 10:00:00';
$navigationModel->record['password'] = '';
$redirect = $filter->before($request);
checkSchoolId($redirect instanceof \CodeIgniter\HTTP\RedirectResponse && str_contains($redirect->getHeaderLine('Location'), 'setup=password'), 'Navigation still requires password setup after ID deferral');
$db->close();
