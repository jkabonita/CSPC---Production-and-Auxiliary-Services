<?php
/** php tests/regression/vehicle_documents.php — synthetic files and SQLite only. */
$root = dirname(__DIR__, 2);
define('ENVIRONMENT', 'testing');
define('FCPATH', $root . '/public/');
require $root . '/app/Config/Paths.php';
$paths = new \Config\Paths();
require $paths->systemDirectory . '/Boot.php';
class VehicleDocumentTestBoot extends \CodeIgniter\Boot
{
    public static function initialize($paths): void { static::definePathConstants($paths); static::bootTest($paths); }
}
VehicleDocumentTestBoot::initialize($paths);
set_exception_handler(static function (Throwable $e): void { fwrite(STDERR, (string) $e . PHP_EOL); exit(1); });
config('Database')->tests = ['DBDriver' => 'SQLite3', 'database' => ':memory:', 'DBPrefix' => '', 'DBDebug' => true];
$db = \Config\Database::connect();
$directory = sys_get_temp_dir() . '/vehicle-documents-' . bin2hex(random_bytes(8)) . '/';
mkdir($directory);
$storage = new \App\Services\VehiclePassDocumentStorage($db, $directory);
function checkDocument(bool $ok, string $label): void {
    if (!$ok) throw new RuntimeException($label);
    echo 'PASS: ' . $label . PHP_EOL;
}
function rejectsDocument(callable $operation, string $label): void {
    try { $operation(); } catch (RuntimeException $e) { checkDocument(true, $label); return; }
    throw new RuntimeException($label);
}
function documentResponse() { return new \CodeIgniter\HTTP\Response(config('App')); }
$session = new class {
    public array $data = [];
    public function get($key = null) { return $key === null ? $this->data : ($this->data[$key] ?? null); }
    public function getFlashdata($key = null) { return null; }
};
\Config\Services::injectMock('session', $session);
function documentController(string $role, $session) {
    $reflection = new ReflectionClass(implode(chr(92), ['App', 'Controllers', $role, 'VehiclePassController']));
    $controller = $reflection->newInstanceWithoutConstructor();
    $reflection->getProperty('session')->setValue($controller, $session);
    $reflection->getProperty('vehiclePassModel')->setValue($controller, new class {
        public function find($id) { return $id == 101 ? ['student_id' => 7, 'or_document' => 'fixture.pdf'] : null; }
    });
    if ($role === 'GSUAdmin') $reflection->getProperty('adminModel')->setValue($controller, new class {
        public function find($id) { return $id ? ['id' => $id] : null; }
    });
    $request = new \CodeIgniter\HTTP\IncomingRequest(config('App'), new \CodeIgniter\HTTP\URI('http://localhost/'), null, new \CodeIgniter\HTTP\UserAgent());
    $controller->initController($request, documentResponse(), service('logger'));
    return $controller;
}
try {
    checkDocument($storage->read('missing.png') === null && !$db->tableExists('vehicle_pass_document_chunks'), 'Missing files do not create storage tables on reads');
    file_put_contents($directory . 'fixture.pdf', '%PDF-1.4' . random_bytes(700000));
    $expected = file_get_contents($directory . 'fixture.pdf');
    $db->transBegin();
    rejectsDocument(fn() => $storage->store('fixture.pdf'), 'Schema initialization cannot implicitly commit an application transaction');
    $db->transRollback();
    $storage->store('fixture.pdf');
    checkDocument($db->table('vehicle_pass_document_chunks')->countAllResults() === 3, 'Large binary uploads use bounded database chunks');
    unlink($directory . 'fixture.pdf');
    $storage = new \App\Services\VehiclePassDocumentStorage($db, $directory);
    checkDocument($storage->read('fixture.pdf') === $expected, 'A fresh storage instance reads identical bytes after local files disappear');
    $availability = $storage->availability(['or_document' => 'fixture.pdf', 'cr_document' => 'missing.png']);
    checkDocument($availability['or_document'] && !$availability['cr_document'], 'Cards distinguish archived files from missing documents without reading content');
    $response = $storage->respond(documentResponse(), 'fixture.pdf');
    checkDocument($response->getBody() === $expected && $response->getHeaderLine('Content-Type') === 'application/pdf', 'PDF previews return their original bytes and MIME type');
    checkDocument(str_contains($response->getHeaderLine('Cache-Control'), 'private') && str_contains($response->getHeaderLine('Cache-Control'), 'no-store') && $response->getHeaderLine('X-Content-Type-Options') === 'nosniff', 'Private documents are not publicly cached or MIME-sniffed');
    $response = $storage->respond(documentResponse(), 'fixture.pdf', true);
    checkDocument(str_starts_with($response->getHeaderLine('Content-Disposition'), 'attachment;') && (int) $response->getHeaderLine('Content-Length') === strlen($expected), 'Downloads have attachment and exact byte-length headers');
    $response = $storage->respond(documentResponse(), 'missing.png');
    checkDocument($response->getStatusCode() === 404 && str_contains($response->getBody(), 'reupload') && !str_contains($response->getBody(), $directory), 'Lost originals return an actionable message without filesystem details');
    rejectsDocument(fn() => $storage->read('../private.txt'), 'Document filenames cannot traverse directories');
    file_put_contents($directory . 'legacy.png', 'legacy-fixture');
    checkDocument($storage->read('legacy.png') === 'legacy-fixture', 'Existing local files remain accessible');
    unlink($directory . 'legacy.png');
    checkDocument($storage->read('legacy.png') === 'legacy-fixture', 'Opening a legacy upload archives it for subsequent deployments');
    file_put_contents($directory . 'replace.png', 'first-version');
    $storage->store('replace.png');
    file_put_contents($directory . 'replace.png', 'second-version');
    $storage->store('replace.png');
    unlink($directory . 'replace.png');
    checkDocument($storage->read('replace.png') === 'second-version', 'A replacement returns only the newly committed content');
    foreach (['viewDocument', 'downloadDocument'] as $method) {
        $session->data = [];
        $response = documentController('Student', $session)->$method(101, 'or_document');
        checkDocument($response->getStatusCode() === 302, 'Unauthenticated student ' . $method . ' redirects to login');
        $session->data = ['student_logged_in' => true, 'student_id' => 8];
        try { documentController('Student', $session)->$method(101, 'or_document'); throw new RuntimeException('Ownership check failed'); }
        catch (\CodeIgniter\Exceptions\PageNotFoundException $e) { checkDocument(true, 'Other students cannot ' . $method); }
        $session->data['student_id'] = 7;
        checkDocument(documentController('Student', $session)->$method(101, 'or_document')->getBody() === $expected, 'The applicant can ' . $method . ' after filesystem loss');
        $session->data = ['admin_logged_in' => true, 'admin_id' => 1];
        checkDocument(documentController('Admin', $session)->$method(101, 'or_document')->getBody() === $expected, 'Admin can ' . $method . ' from durable storage');
        $session->data = ['gsu_admin_logged_in' => true, 'gsu_admin_id' => 1];
        checkDocument(documentController('GSUAdmin', $session)->$method(101, 'or_document')->getBody() === $expected, 'GSU can ' . $method . ' from durable storage');
        $session->data = ['student_logged_in' => true, 'student_id' => 7];
        try { documentController('Student', $session)->$method(101, 'student_id'); throw new RuntimeException('Type allowlist failed'); }
        catch (\CodeIgniter\Exceptions\PageNotFoundException $e) { checkDocument(true, 'Unlisted fields cannot be served as documents'); }
    }
    // Fail the second chunk to exercise a real rollback, rather than a mocked save.
    file_put_contents($directory . 'replace.png', random_bytes(700000));
    $db->query("CREATE TRIGGER reject_document_chunk BEFORE INSERT ON vehicle_pass_document_chunks WHEN NEW.chunk_index = 1 BEGIN SELECT RAISE(ABORT, 'fixture storage failure'); END");
    rejectsDocument(fn() => $storage->store('replace.png'), 'A failed chunk aborts the durable save');
    $db->query('DROP TRIGGER reject_document_chunk');
    $db->resetTransStatus();
    checkDocument($storage->read('replace.png') === 'second-version', 'A failed replacement preserves the previous complete document');
    $db->table('vehicle_pass_document_chunks')->where('filename', 'fixture.pdf')->where('chunk_index', 1)->delete();
    rejectsDocument(fn() => $storage->read('fixture.pdf'), 'Incomplete stored content is never served as a successful document');
    $routes = service('routes'); $routes->loadRoutes();
    checkDocument(isset($routes->getRoutes('GET')['admin/vehicle-passes/download/([0-9]+)/([^/]+)']), 'Admin download routes accept document field names containing underscores');
} finally {
    foreach (glob($directory . '*') as $file) unlink($file);
    rmdir($directory);
    $db->close();
}
