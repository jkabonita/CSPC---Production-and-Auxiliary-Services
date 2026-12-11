<?php
/** php tests/regression/vehicle_resubmission.php — synthetic uploads and SQLite only. */
$root = dirname(__DIR__, 2);
define('ENVIRONMENT', 'testing');
define('FCPATH', $root . '/public/');
require $root . '/app/Config/Paths.php';
$paths = new \Config\Paths();
require $paths->systemDirectory . '/Boot.php';
class ResubmissionTestBoot extends \CodeIgniter\Boot {
    public static function initialize($paths): void { static::definePathConstants($paths); static::bootTest($paths); }
}
ResubmissionTestBoot::initialize($paths);
set_exception_handler(static function (Throwable $e): void { fwrite(STDERR, (string) $e . PHP_EOL); exit(1); });
config('Database')->tests = ['DBDriver' => 'SQLite3', 'database' => ':memory:', 'DBPrefix' => '', 'DBDebug' => false];
$db = \Config\Database::connect();
$directory = sys_get_temp_dir() . '/vehicle-resubmission-' . bin2hex(random_bytes(8)) . '/';
mkdir($directory);
$forge = \Config\Database::forge($db);
$forge->addField(['id' => ['type' => 'INT', 'auto_increment' => true], 'student_id' => ['type' => 'INT']] + array_fill_keys([
    'status', 'approval_stage', 'requires_resubmission', 'reupload_required_documents', 'reupload_reason', 'remarks',
    'applicant_name', 'applicant_dob', 'id_expiry', 'license_number', 'address', 'plate_number', 'vehicle_year', 'vehicle_make',
    'vehicle_model', 'vehicle_color', 'vehicle_type', 'or_document', 'cr_document', 'id_document', 'student_id_scan', 'updated_at', 'created_at',
], ['type' => 'TEXT', 'null' => true]));
$forge->addKey('id', true); $forge->createTable('vehicle_passes');
$fixture = ['id' => 101, 'student_id' => 7, 'status' => 'rejected', 'approval_stage' => 'pending', 'requires_resubmission' => 1,
    'reupload_required_documents' => json_encode(['cr_document', 'id_document']), 'reupload_reason' => 'Clearer copies needed',
    'applicant_name' => 'Previous Name', 'applicant_dob' => '1990-01-01', 'id_expiry' => '2031-01-01', 'license_number' => 'N01-20-123456',
    'address' => '123 Previous Street, Nabua', 'plate_number' => 'OLD1234', 'vehicle_year' => '2019', 'vehicle_make' => 'HONDA',
    'vehicle_model' => 'CIVIC', 'vehicle_color' => 'BLACK', 'vehicle_type' => '4_wheel', 'or_document' => 'original-or.pdf',
    'cr_document' => 'original-cr.png', 'id_document' => 'original-license.png', 'student_id_scan' => 'original-valid-id.png'];
$db->table('vehicle_passes')->insert($fixture);
$model = new \App\Models\VehiclePassModel($db);
$storage = new \App\Services\VehiclePassDocumentStorage($db, $directory);
$service = new \App\Services\VehiclePassResubmission($model, $storage, $directory);
function checkResubmission(bool $ok, string $label): void { if (!$ok) throw new RuntimeException($label); echo 'PASS: ' . $label . PHP_EOL; }
class FixtureUpload extends \CodeIgniter\HTTP\Files\UploadedFile {
    public function isValid(): bool { return $this->getError() === UPLOAD_ERR_OK; }
    public function move(string $targetPath, ?string $name = null, bool $overwrite = false) {
        if (!rename($this->getTempName(), $targetPath . $name)) throw new RuntimeException('Fixture upload move failed.');
        return true;
    }
}
function resubmissionFile(string $name = 'document.png', ?string $content = null): FixtureUpload {
    $path = tempnam(sys_get_temp_dir(), 'resubmit');
    file_put_contents($path, $content ?? base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aZxkAAAAASUVORK5CYII='));
    $GLOBALS['fixtureTempFiles'][] = $path;
    return new FixtureUpload($path, $name, null, filesize($path), UPLOAD_ERR_OK);
}
function replacementFiles(): array { return ['cr_document' => resubmissionFile(), 'id_document' => resubmissionFile()]; }
try {
    $result = $service->submit($fixture, [], ['cr_document' => resubmissionFile()]);
    checkResubmission(!$result['success'] && isset($result['errors']['id_document']) && !$db->tableExists('vehicle_pass_document_chunks'), 'All requested files are required before any file is moved or archived');
    foreach ([['vehicle_year' => '1800'], ['plate_number' => []], ['applicant_dob' => '2026-02-30'], ['id_expiry' => '2020-01-01'], ['vehicle_type' => 'truck'], ['address' => 'short']] as $invalid) {
        $result = $service->submit($fixture, $invalid, replacementFiles());
        checkResubmission(!$result['success'] && isset($result['errors'][array_key_first($invalid)]), 'Invalid reviewed details return field errors: ' . array_key_first($invalid));
    }
    foreach ([resubmissionFile('document.exe'), resubmissionFile('document.png', '<?php echo "bad";'), resubmissionFile('document.png', str_repeat('x', 5 * 1024 * 1024 + 1))] as $invalidFile) {
        $result = $service->submit($fixture, [], ['cr_document' => $invalidFile, 'id_document' => resubmissionFile()]);
        checkResubmission(!$result['success'] && isset($result['errors']['cr_document']), 'Disallowed file extension, content or size is rejected before saving');
    }
    $db->table('vehicle_passes')->insert(['id' => 102, 'student_id' => 8, 'plate_number' => 'DUP1234']);
    $result = $service->submit($fixture, ['plate_number' => 'DUP1234'], replacementFiles());
    checkResubmission(!$result['success'] && isset($result['errors']['plate_number']), 'Duplicate plate numbers return an error instead of silently ignoring the correction');
    checkResubmission($model->find(101)['requires_resubmission'] == 1 && $model->find(101)['cr_document'] === 'original-cr.png', 'Validation failures preserve the rejection request and original documents');
    $result = $service->submit($fixture, ['applicant_name' => 'Corrected Name', 'plate_number' => 'NEW1234', 'vehicle_color' => 'SILVER'], replacementFiles());
    $saved = $model->find(101);
    checkResubmission($result['success'] && $saved['status'] === 'pending' && $saved['requires_resubmission'] == 0 && $saved['reupload_required_documents'] === null, 'A complete replacement returns the application to Pending and clears the request');
    checkResubmission($saved['applicant_name'] === 'Corrected Name' && $saved['plate_number'] === 'NEW1234' && $saved['vehicle_color'] === 'SILVER', 'Reviewed scan fields are saved with the replacements');
    checkResubmission($saved['or_document'] === 'original-or.pdf' && $saved['student_id_scan'] === 'original-valid-id.png', 'Unrequested documents remain unchanged');
    unlink($directory . $saved['cr_document']);
    checkResubmission($storage->read($saved['cr_document']) !== null, 'Replacement documents remain readable without their local cached files');
    $db->query("CREATE TRIGGER reject_resubmission BEFORE UPDATE ON vehicle_passes BEGIN SELECT RAISE(ABORT, 'fixture save failure'); END");
    try { $service->submit($fixture, [], replacementFiles()); throw new LogicException('Expected save failure'); }
    catch (RuntimeException $error) { checkResubmission($error->getMessage() !== 'Expected save failure', 'A failed model save is reported as a failure'); }
    checkResubmission($db->table('vehicle_pass_document_chunks')->countAllResults() === 2 && $model->find(101) === $saved, 'A failed application save removes staged archives and keeps the prior complete submission');
    $db->query('DROP TRIGGER reject_resubmission'); $db->resetTransStatus();
    $orOnly = array_replace($saved, ['requires_resubmission' => 1, 'reupload_required_documents' => '["or_document"]']);
    $result = $service->submit($orOnly, ['vehicle_color' => 'WHITE', 'applicant_name' => 'Ignored unrequested change'], ['or_document' => resubmissionFile()]);
    checkResubmission($result['success'] && $model->find(101)['vehicle_color'] === 'WHITE' && $model->find(101)['applicant_name'] === 'Corrected Name', 'An OR-only request saves reviewed vehicle details and ignores unrelated personal fields');
    try { \App\Services\VehiclePassResubmission::requiredDocuments(['reupload_required_documents' => '["../invalid"]']); throw new LogicException('Accepted invalid selection'); }
    catch (RuntimeException $e) { checkResubmission(true, 'Invalid requested document fields cannot become upload targets'); }
    $session = new class {
        public array $data = [];
        public function get($key = null) { return $key === null ? $this->data : ($this->data[$key] ?? null); }
    };
    \Config\Services::injectMock('session', $session);
    $reflection = new ReflectionClass(\App\Controllers\Student\VehiclePassController::class);
    $controller = $reflection->newInstanceWithoutConstructor();
    $reflection->getProperty('session')->setValue($controller, $session);
    $reflection->getProperty('vehiclePassModel')->setValue($controller, $model);
    $request = new \CodeIgniter\HTTP\IncomingRequest(config('App'), new \CodeIgniter\HTTP\URI('http://localhost/'), null, new \CodeIgniter\HTTP\UserAgent());
    $request->setMethod('POST');
    $controller->initController($request, new \CodeIgniter\HTTP\Response(config('App')), service('logger'));
    checkResubmission($controller->processReupload(101)->getStatusCode() === 401, 'Expired sessions receive a JSON sign-in error before processing uploads');
    $session->data = ['student_logged_in' => true, 'student_id' => 8];
    checkResubmission($controller->processReupload(101)->getStatusCode() === 403, 'Another student cannot replace application documents');
    $session->data['student_id'] = 7;
    checkResubmission($controller->processReupload(101)->getStatusCode() === 400, 'Completed requests cannot be submitted again');
    $request->setMethod('GET');
    checkResubmission($controller->processReupload(101)->getStatusCode() === 405, 'Document replacements require POST');
} finally {
    foreach (glob($directory . '*') as $path) unlink($path);
    rmdir($directory);
    foreach ($GLOBALS['fixtureTempFiles'] ?? [] as $path) if (is_file($path)) unlink($path);
    $db->close();
}
