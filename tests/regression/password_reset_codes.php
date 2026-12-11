<?php
/** Run: php tests/regression/password_reset_codes.php. Uses an isolated SQLite database. */
$root = dirname(__DIR__, 2);
define('ENVIRONMENT', 'testing');
define('FCPATH', $root . '/public/');
require $root . '/app/Config/Paths.php';
$paths = new \Config\Paths();
require $paths->systemDirectory . '/Boot.php';
class PasswordResetCodeTestBoot extends \CodeIgniter\Boot
{
    public static function initialize($paths): void
    {
        static::definePathConstants($paths);
        static::bootTest($paths);
    }
}
PasswordResetCodeTestBoot::initialize($paths);

function checkResetCode(bool $ok, string $message): void
{
    if (!$ok) {
        throw new RuntimeException($message);
    }
    echo 'PASS: ' . $message . PHP_EOL;
}
Config\Services::injectMock('request', new class {
    public function getIPAddress(): string { return '127.0.0.1'; }
    public function getUserAgent(): object {
        return new class { public function getAgentString(): string { return 'Regression test'; } };
    }
});

config('Database')->tests = [
    'DBDriver' => 'SQLite3',
    'database' => ':memory:',
    'DBPrefix' => '',
    'DBDebug' => true,
];
$db = \Config\Database::connect();
$db->query('CREATE TABLE user_verification_codes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    email VARCHAR(255) NOT NULL,
    code VARCHAR(6) NOT NULL,
    expires_at DATETIME NOT NULL,
    is_used INTEGER NOT NULL DEFAULT 0,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at DATETIME NOT NULL
)');

$model = new \App\Models\UserVerificationCodeModel();
$email = 'password-reset-regression@example.test';
$code = $model->generateVerificationCodeByEmail($email);
$stored = $db->table('user_verification_codes')->where('email', $email)->get()->getRowArray();
checkResetCode((bool) preg_match('/^\d{6}$/', $code) && $stored && $stored['code'] === $code, 'Generates and stores a six-digit reset code');
checkResetCode($model->verifyCodeByEmail($email, $code), 'Accepts a valid unused reset code');
checkResetCode(!$model->verifyCodeByEmail($email, $code), 'Consumes the reset code after its first use');

$expiredCode = '000001';
$db->table('user_verification_codes')->insert([
    'email' => $email,
    'code' => $expiredCode,
    'expires_at' => '2000-01-01 00:00:00',
    'is_used' => 0,
    'created_at' => '2000-01-01 00:00:00',
]);
checkResetCode(!$model->verifyCodeByEmail($email, $expiredCode), 'Rejects expired reset codes');
checkResetCode($model->deleteCodeByEmailAndCode($email, $expiredCode), 'Removes an undelivered reset code');

$mailConfig = new \Config\Email();
$mailConfig->transport = 'smtp';
$mailConfig->SMTPHost = 'smtp.example.test';
$mailConfig->SMTPUser = 'fixture-user';
$mailConfig->SMTPPass = ' fixture pass ';
$mailConfig->SMTPPort = 587;
$mailConfig->SMTPCrypto = 'tls';
$mailer = new \PHPMailer\PHPMailer\PHPMailer(true);
$mailConfig->configureTransport($mailer);
checkResetCode(
    $mailer->Mailer === 'smtp'
        && $mailer->Host === 'smtp.example.test'
        && $mailer->Username === 'fixture-user'
        && $mailer->Password === 'fixturepass'
        && $mailer->SMTPSecure === \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS,
    'Uses configured SMTP with normalized app-password whitespace and TLS'
);
