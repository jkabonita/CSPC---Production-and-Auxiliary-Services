<?php
/** php tests/regression/gsu_status_update.php — SQLite only; no email or remote APIs. */
$root = dirname(__DIR__, 2);
define('ENVIRONMENT', 'testing');
define('FCPATH', $root . '/public/');
require $root . '/app/Config/Paths.php';
$paths = new \Config\Paths();
require $paths->systemDirectory . '/Boot.php';
class GsuStatusTestBoot extends \CodeIgniter\Boot
{
    public static function initialize($paths): void { static::definePathConstants($paths); static::bootTest($paths); }
}
GsuStatusTestBoot::initialize($paths);
helper('dynamic_url');
set_exception_handler(static function (Throwable $e): void { fwrite(STDERR, (string) $e . PHP_EOL); exit(1); });
config('Database')->tests = ['DBDriver' => 'SQLite3', 'database' => ':memory:', 'DBPrefix' => '', 'DBDebug' => false];
$db = \Config\Database::connect();
$forge = \Config\Database::forge($db);
$forge->addField([
    'id' => ['type' => 'INTEGER', 'auto_increment' => true],
    'student_id' => ['type' => 'INTEGER'],
    'application_number' => ['type' => 'VARCHAR', 'constraint' => 50],
    'status' => ['type' => 'VARCHAR', 'constraint' => 30],
    'approval_stage' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'pending'],
] + array_fill_keys(['remarks', 'reviewed_by', 'reviewed_at', 'approved_by', 'approved_at', 'qr_expires_at', 'updated_at', 'created_at', 'requires_resubmission', 'reupload_required_documents', 'reupload_reason', 'or_document', 'cr_document', 'id_document', 'student_id_scan'], ['type' => 'TEXT', 'null' => true]));
$forge->addKey('id', true);
$forge->createTable('vehicle_passes');
$db->table('vehicle_passes')->insert(['id' => 1, 'student_id' => 7, 'application_number' => 'VP-FIXTURE-1', 'status' => 'pending', 'student_id_scan' => 'fixture.png']);
$session = new class {
    public array $data = ['gsu_admin_logged_in' => true, 'gsu_admin_id' => 9];
    public function get($key = null) { return $key === null ? $this->data : ($this->data[$key] ?? null); }
    public function set($key, $value = null): void { $this->data = array_merge($this->data, is_array($key) ? $key : [$key => $value]); }
    public function setFlashdata($key, $value = null): void { $this->set($key, $value); }
};
\Config\Services::injectMock('session', $session);
class GsuStatusHarness extends \App\Controllers\GSUAdmin\VehiclePassController
{
    public array $notifications = [];
    public bool $notificationFailure = false;
    protected function sendVehiclePassNotificationsAsync(int $applicationId, int $studentId, string $status, ?string $remarks, bool $requireResubmission, array $application, array $resubmitDocuments = [], bool $isUpdatingResubmission = false): bool
    {
        $this->notifications[] = compact('applicationId', 'studentId', 'status', 'application', 'resubmitDocuments');
        if ($this->notificationFailure) throw new Error('Fixture notification failure');
        return true;
    }
}
function checkStatus(bool $ok, string $label): void {
    if (!$ok) throw new RuntimeException($label);
    echo 'PASS: ' . $label . PHP_EOL;
}
function statusController($db, $session, string $access = 'full'): GsuStatusHarness {
    $reflection = new ReflectionClass(GsuStatusHarness::class);
    $controller = $reflection->newInstanceWithoutConstructor();
    foreach (['vehiclePassModel' => new \App\Models\VehiclePassModel($db), 'session' => $session,
        'adminModel' => new class($access) {
            public function __construct(private string $access) {}
            public function find($id) { return ['id' => $id, 'access_level' => $this->access]; }
        }] as $name => $value) $reflection->getProperty($name)->setValue($controller, $value);
    return $controller;
}
function submitStatus($controller, array $payload, bool $json = true, string $method = 'POST', bool $ajax = true): array {
    $request = new \CodeIgniter\HTTP\IncomingRequest(config('App'), new \CodeIgniter\HTTP\URI('http://localhost/gsu/vehicle-pass/update-status'), null, new \CodeIgniter\HTTP\UserAgent());
    $request->setMethod($method);
    if ($ajax) $request->setHeader('X-Requested-With', 'XMLHttpRequest');
    if ($json) { $request->setHeader('Content-Type', 'application/json'); $request->setBody(json_encode($payload)); }
    else $request->setGlobal('post', $payload);
    $controller->initController($request, new \CodeIgniter\HTTP\Response(config('App')), service('logger'));
    $response = $controller->updateStatus();
    return [$response->getStatusCode(), json_decode($response->getBody(), true)];
}
$payload = ['application_id' => '1', 'status' => 'rejected', 'remarks' => '', 'require_resubmission' => '1', 'resubmit_documents' => ['student_id_scan']];
$controller = statusController($db, $session);
[$code, $body] = submitStatus($controller, $payload);
checkStatus($code === 200 && $body['success'], 'Rejection with a selected reupload document succeeds on a database without the history table');
$record = $db->table('vehicle_passes')->where('id', 1)->get()->getRowArray();
checkStatus($record['status'] === 'rejected' && (int) $record['requires_resubmission'] === 1 && json_decode($record['reupload_required_documents'], true) === ['student_id_scan'], 'Status and the selected document are saved');
$history = $db->table('vehicle_pass_submissions')->get()->getResultArray();
checkStatus(count($history) === 1 && $history[0]['student_id_scan'] === 'fixture.png' && $history[0]['status'] === 'resubmission_required', 'The previous submission is recorded for review');
checkStatus(count($controller->notifications) === 1 && $body['notification_sent'] === true, 'Notifications are sent after a successful save and accurately reported');
checkStatus($controller->notifications[0]['application']['status'] === 'rejected', 'Notifications use the newly saved application');
[$code, $body] = submitStatus($controller, array_replace($payload, ['status' => 'under_review', 'remarks' => 'Please upload a clearer ID.']), false);
checkStatus($code === 200 && $body['success'] && $db->table('vehicle_pass_submissions')->countAllResults() === 2, 'Regular form requests also save a numbered submission history');
// Exercise a real persistence failure with production-style DBDebug=false.
$db->query("CREATE TRIGGER reject_status_history BEFORE INSERT ON vehicle_pass_submissions BEGIN SELECT RAISE(ABORT, 'fixture history failure'); END");
$before = $db->table('vehicle_passes')->where('id', 1)->get()->getRowArray();
$notificationsBefore = count($controller->notifications);
[$code, $body] = submitStatus($controller, $payload);
checkStatus($code === 500 && !$body['success'] && !str_contains(json_encode($body), 'fixture history'), 'Storage failures return safe JSON instead of an uncaught PHP error');
checkStatus($db->table('vehicle_passes')->where('id', 1)->get()->getRowArray() === $before && count($controller->notifications) === $notificationsBefore, 'A failed history save rolls back the status and sends no notification');
$db->query('DROP TRIGGER reject_status_history');
$db->resetTransStatus();
$controller->notificationFailure = true;
[$code, $body] = submitStatus($controller, $payload);
checkStatus($code === 200 && $body['success'] && $body['notification_sent'] === false, 'A notification failure does not misreport a committed update as failed');
$controller->notificationFailure = false;
foreach ([['resubmit_documents' => ['not_a_document']], ['resubmit_documents' => 'student_id_scan'], ['resubmit_documents' => []], ['status' => 'not_a_status'], ['remarks' => []], ['application_id' => 'bad']] as $invalid) {
    [$code, $body] = submitStatus($controller, array_replace($payload, $invalid));
    checkStatus($code === 400 && !$body['success'], 'Malformed status requests are rejected before writes: ' . array_key_first($invalid));
}
[$code] = submitStatus($controller, array_replace($payload, ['application_id' => 999]));
checkStatus($code === 404, 'Unknown applications are rejected without a save');
[$code] = submitStatus($controller, $payload, true, 'GET');
checkStatus($code === 400, 'Status changes require POST');
[$code] = submitStatus($controller, array_replace($payload, ['status' => 'pending', 'require_resubmission' => '0', 'resubmit_documents' => []]), false, 'POST', false);
$record = $db->table('vehicle_passes')->where('id', 1)->get()->getRowArray();
checkStatus($code === 302 && $record['status'] === 'pending' && (int) $record['requires_resubmission'] === 0 && $record['reupload_required_documents'] === null, 'A regular browser form redirects after saving and clearing a withdrawn reupload request');
[$code] = submitStatus(statusController($db, $session, 'partial'), $payload);
checkStatus($code === 403, 'Partial-access GSU accounts cannot update status');
$session->data = [];
[$code] = submitStatus($controller, $payload);
checkStatus($code === 401, 'Unauthenticated requests cannot update status');
$db->close();
