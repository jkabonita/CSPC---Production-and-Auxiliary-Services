<?php
/** Signing-key HTTP/cache regression using generated certificates; no remote accounts or requests. */
$root = dirname(__DIR__, 2);
define('ENVIRONMENT', 'testing');
define('FCPATH', $root . '/public/');
require $root . '/app/Config/Paths.php';
$paths = new \Config\Paths();
require $paths->systemDirectory . '/Boot.php';
class CertificateTestBoot extends \CodeIgniter\Boot {
    public static function initialize($paths): void { static::definePathConstants($paths); static::bootTest($paths); }
}
CertificateTestBoot::initialize($paths);
set_exception_handler(static function (Throwable $e): void { fwrite(STDERR, (string) $e . PHP_EOL); exit(1); });
function certificateCheck(bool $ok, string $label): void {
    if (!$ok) throw new RuntimeException($label);
    echo 'PASS: ' . $label . PHP_EOL;
}
$cache = new class {
    public array $values = [];
    public ?int $ttl = null;
    public function get(string $key) { return $this->values[$key] ?? null; }
    public function save(string $key, $value, int $ttl): bool { $this->values[$key] = $value; $this->ttl = $ttl; return true; }
    public function reset(): void { $this->values = []; $this->ttl = null; }
};
$client = new class {
    public $response;
    public int $calls = 0;
    public array $options = [];
    public function get(string $url, array $options) {
        certificateCheck($url === 'https://www.googleapis.com/robot/v1/metadata/x509/securetoken@system.gserviceaccount.com', 'Keys are fetched only from the Google signing-key endpoint');
        $this->calls++; $this->options = $options; return $this->response;
    }
};
\Config\Services::injectMock('cache', $cache);
\Config\Services::injectMock('curlrequest', $client);
$options = ['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA];
$windowsConfig = dirname(PHP_BINARY) . '/extras/ssl/openssl.cnf';
if (is_file($windowsConfig)) $options['config'] = $windowsConfig;
$private = openssl_pkey_new($options);
openssl_pkey_export($private, $pem, null, $options);
$csr = openssl_csr_new(['commonName' => 'fixture.example.test'], $private, $options);
$certificate = openssl_csr_sign($csr, null, $private, 1, $options);
openssl_x509_export($certificate, $certificatePem);
$project = (string) env('FIREBASE_PROJECT_ID', 'prodaxsys');
$claims = ['aud' => $project, 'iss' => 'https://securetoken.google.com/' . $project, 'sub' => 'fixture-user',
    'email' => 'fixture@example.test', 'email_verified' => true, 'iat' => time() - 10, 'exp' => time() + 3600,
    'auth_time' => time() - 20, 'firebase' => ['sign_in_provider' => 'google.com']];
$token = \Firebase\JWT\JWT::encode($claims, $pem, 'RS256', 'fixture');
$verifier = new \App\Services\FirebaseTokenVerifier();
$response = static fn() => (new \CodeIgniter\HTTP\Response(config('App')))->removeHeader('Cache-Control')->setJSON(['fixture' => $certificatePem]);
$client->response = $response()->addHeader('Cache-Control', 'public, max-age=7200')->addHeader('Cache-Control', 'max-age=3600, must-revalidate');
certificateCheck($verifier->verify($token)->sub === 'fixture-user', 'Valid sign-in survives multiple Cache-Control header lines from Google');
certificateCheck($cache->ttl === 3600, 'Repeated cache directives use the shortest advertised lifetime');
certificateCheck($client->options['verify'] === true && $client->options['allow_redirects'] === false, 'Signing-key retrieval keeps TLS verification and disallows redirects');
$calls = $client->calls;
$verifier->verify($token);
certificateCheck($client->calls === $calls, 'Subsequent sign-ins reuse cached signing keys');
foreach (['' => 300, 'public, max-age=900' => 900, 'public, max-age=999999' => 86400, 'public, max-age=0' => null, 'no-store, max-age=900' => null] as $header => $ttl) {
    $cache->reset(); $client->response = $response();
    if ($header !== '') $client->response->addHeader('Cache-Control', $header);
    certificateCheck($verifier->verify($token)->sub === 'fixture-user' && $cache->ttl === $ttl, 'Cache lifetime handles missing, normal, bounded and zero max-age: ' . ($header ?: 'missing'));
}
$cache->reset(); $client->response = $response()->setStatusCode(503);
try { $verifier->verify($token); throw new RuntimeException('Non-success signing-key response was accepted'); }
catch (UnexpectedValueException $e) { certificateCheck($cache->values === [], 'Failed signing-key responses cannot authenticate or enter the cache'); }
