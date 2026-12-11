<?php
/** Run: php tests/regression/transactional_email.php. Captures MIME; never sends email. */
$root = dirname(__DIR__, 2);
define('ENVIRONMENT', 'testing');
define('FCPATH', $root . '/public/');
require $root . '/app/Config/Paths.php';
$paths = new \Config\Paths();
require $paths->systemDirectory . '/Boot.php';
class TransactionalEmailTestBoot extends \CodeIgniter\Boot
{
    public static function initialize($paths): void
    {
        static::definePathConstants($paths);
        static::bootTest($paths);
    }
}
TransactionalEmailTestBoot::initialize($paths);
set_exception_handler(static function (Throwable $error): void {
    fwrite(STDERR, get_class($error) . ': ' . $error->getMessage() . PHP_EOL);
    exit(1);
});
config('App')->baseURL = 'https://prodaxsys.example.test/';

use App\Services\TransactionalEmailTemplate as Template;
use PHPMailer\PHPMailer\PHPMailer;

function emailCheck(bool $ok, string $message): void
{
    if (!$ok) {
        throw new RuntimeException($message);
    }
    echo 'PASS: ' . $message . PHP_EOL;
}

function messageEmbedsImage(array $message, string $filename): bool
{
    foreach ($message['attachments'] as $attachment) {
        if ($attachment[2] === $filename && $attachment[6] === 'inline') {
            $cid = $attachment[7];
            return str_contains($message['mime'], 'Content-ID: <' . $cid . '>')
                && str_contains($message['html'], 'src="cid:' . $cid . '"');
        }
    }
    return false;
}

class CapturedTransactionalMail extends PHPMailer
{
    public static array $messages = [];
    public static bool $fail = false;
    public function send(): bool
    {
        if (self::$fail) {
            throw new RuntimeException('Simulated transport failure');
        }
        if (!$this->preSend()) {
            return false;
        }
        self::$messages[] = [
            'html' => $this->Body, 'text' => $this->AltBody, 'subject' => $this->Subject,
            'mime' => $this->getSentMIMEMessage(), 'recipients' => $this->getToAddresses(),
            'attachments' => $this->getAttachments(), 'host' => $this->Host,
            'from' => $this->From, 'from_name' => $this->FromName, 'priority' => $this->Priority,
        ];
        return true;
    }
}
class CapturedTransactionalConfig extends \Config\Email
{
    protected function newPHPMailer(): PHPMailer
    {
        return new CapturedTransactionalMail(true);
    }
}

$config = new CapturedTransactionalConfig();
$config->transport = 'smtp';
$config->SMTPHost = 'smtp.zoho.com';
$config->SMTPUser = 'sender@example.test';
$config->SMTPPass = 'fixture-password';
$config->fromEmail = 'sender@example.test';
$config->fromName = 'PRODAXSYS - CSPC';
$config->replyToEmail = 'support@example.test';
$to = 'first@example.test';
$name = 'Avery <img src=x onerror=alert(1)> & Co';
$order = [
    'id' => 31, 'order_number' => 'ORD-2026-0031', 'total_amount' => 1250.50, 'or_number' => 'OR-8421',
    'created_at' => '2026-12-12 08:30:00', 'confirmed_at' => '2026-12-12 09:00:00',
    'ready_at' => '2026-12-12 09:30:00', 'payment_completed_at' => '2026-12-12 10:00:00',
    'cancelled_at' => '2026-12-12 11:00:00', 'cancellation_reason' => 'Customer request <script>alert(1)</script>',
    'pickup_location' => 'PAXS Office', 'qr_expires_in_days' => 7,
    'items' => [['product_name' => 'CSPC shirt & cap', 'quantity' => 2, 'price' => 625.25,
        'selected_variations' => json_encode([['variation_name' => 'Size', 'option_name' => 'L <svg onload=alert(1)>']])]],
];
$pass = [
    'id' => 41, 'application_number' => 'VP-2026-0041', 'price' => 150.00, 'or_number' => 'OR-9241',
    'vehicle_make' => 'Honda', 'vehicle_model' => 'City', 'plate_number' => 'ABC 1234', 'sticker_number' => 'ST-341',
    'approved_at' => '2026-12-12 08:30:00', 'payment_completed_at' => '2026-12-12 10:00:00',
    'valid_from' => '2026-12-12', 'valid_until' => '2027-12-12', 'remarks' => 'Upload a clear scan <script>bad</script>',
    'reupload_required_documents' => json_encode(['student_id_scan', 'cr_document']),
    'old_sticker' => 'ST-111', 'new_sticker' => 'ST-341', 'student_name' => $name,
    'renewal_notes' => 'Renewed for the next year.',
];
$mail = new \App\Services\EmailService($config);
foreach (['sendStudentVerificationCode', 'sendAdminVerificationCode', 'sendPasswordResetCode', 'sendVerificationCode', 'sendStudentPasswordResetCode'] as $method) {
    emailCheck($mail->$method($to, $name, '012345'), $method . ' produces valid MIME');
    $last = CapturedTransactionalMail::$messages[array_key_last(CapturedTransactionalMail::$messages)];
    emailCheck(str_contains($last['html'], '012345') && str_contains($last['text'], '012345'), 'Code keeps leading zero in both message parts');
}
emailCheck($mail->sendPasswordResetLinkEmail($to, $name, 'https://prodaxsys.example.test/staff/reset-password/fixture', 'staff'), 'Unified staff reset uses a link');
foreach (['sendOrderPlacedEmail', 'sendOrderCompletedEmail', 'sendOrderConfirmationEmail', 'sendOrderCompletionEmail'] as $method) {
    emailCheck($mail->$method($to, $name, $order), $method . ' delegates to branded order mail');
}
foreach (['sendVehiclePassApprovedEmail', 'sendVehiclePassRejectedEmail', 'sendVehiclePassUnderReviewEmail', 'sendVehiclePassUpdateEmail'] as $method) {
    emailCheck($mail->$method($to, $name, $pass), $method . ' delegates to branded vehicle-pass mail');
}
$admin = new \App\Services\AdminEmailService($config);
emailCheck($admin->sendVerificationCode($to, $name, '012345'), 'Admin sign-in code');
emailCheck($admin->sendPasswordResetEmail($to, $name, '012345'), 'Admin reset code');
foreach ([\App\Services\CashierEmailService::class, \App\Services\GSUEmailService::class] as $class) {
    emailCheck((new $class($config))->sendPasswordResetEmail($to, $name, 'fixture', 'https://prodaxsys.example.test/reset/fixture'), $class . ' reset link');
}
$orders = new \App\Services\OrderEmailService($config);
foreach (['sendOrderPlacedEmail', 'sendOrderConfirmedEmail', 'sendOrderReadyEmail', 'sendOrderCompletedEmail', 'sendOrderCancelledEmail', 'sendOrderSentToCashierEmail'] as $method) {
    emailCheck($orders->$method($to, $name, $order), $method . ' renders');
}
$orders->sendOrderCompletedEmail($to, $name, $order);
$receipt = CapturedTransactionalMail::$messages[array_key_last(CapturedTransactionalMail::$messages)];
foreach (['OR-8421', 'ORD-2026-0031', 'PHP 1,250.50', 'Size:', '625.25', 'Dec 12, 2026, 10:00 AM PHT'] as $value) {
    emailCheck(str_contains($receipt['html'], $value) && str_contains($receipt['text'], $value), 'Order receipt retains ' . $value);
}
emailCheck(str_contains($receipt['subject'], 'receipt'), 'Completed order is labeled as a receipt, not ready for pickup');
$orderReceipt = $receipt;
$orders->sendOrderCompletedEmail($to, $name, $order + ['is_update' => true]);
emailCheck(str_contains(CapturedTransactionalMail::$messages[array_key_last(CapturedTransactionalMail::$messages)]['subject'], 'Updated'), 'OR corrections are labeled as updated receipts');
$passes = new \App\Services\VehiclePassEmailService($config);
foreach (['sendVehiclePassApprovedEmail', 'sendVehiclePassRejectedEmail', 'sendVehiclePassUnderReviewEmail', 'sendStickerAssignedEmail', 'sendVehiclePassFullyApprovedEmail', 'sendVehiclePassResubmissionEmail', 'sendStickerRenewalNotification', 'sendPaymentCompletedEmail'] as $method) {
    emailCheck($passes->$method($to, $name, $pass), $method . ' renders');
}
$passes->sendPaymentCompletedEmail($to, $name, $pass);
$receipt = CapturedTransactionalMail::$messages[array_key_last(CapturedTransactionalMail::$messages)];
foreach (['OR-9241', 'VP-2026-0041', 'PHP 150.00', 'ABC 1234', 'ST-341'] as $value) {
    emailCheck(str_contains($receipt['html'], $value) && str_contains($receipt['text'], $value), 'Vehicle receipt retains ' . $value);
}
emailCheck($passes->sendEditConsentRequestEmail($to, $name, $pass, 'Staff <b>Name</b>', 'GSU', 'Correct sticker number'), 'Edit consent request');
emailCheck($passes->sendStickerUpdateNotification($to, $pass), 'Sticker number update');
$passes->sendVehiclePassResubmissionEmail($to, $name, $pass);
$resubmission = CapturedTransactionalMail::$messages[array_key_last(CapturedTransactionalMail::$messages)];
emailCheck(str_contains($resubmission['text'], 'Student ID Scan') && str_contains($resubmission['text'], 'Certificate of Registration (CR)'), 'JSON resubmission list preserved');
$pass['reupload_required_documents'] = ['or_document', 'sticker_placement_proof'];
emailCheck($passes->sendVehiclePassResubmissionEmail($to, $name, $pass), 'Array resubmission list supported');

// Use a locally generated QR fixture; no external services or account writes.
$qrDir = WRITEPATH . 'cache/email-test-' . bin2hex(random_bytes(4));
mkdir($qrDir, 0700, true);
$qr = $qrDir . '/qr.png';
file_put_contents($qr, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9Wl6WAAAAABJRU5ErkJggg=='));
try {
    $orders->sendOrderReadyEmail($to, $name, $order + ['qr_code_path' => $qr]);
    $ready = CapturedTransactionalMail::$messages[array_key_last(CapturedTransactionalMail::$messages)];
    emailCheck(messageEmbedsImage($ready, 'qr_code_image.png'), 'Order pickup QR embedded in MIME and HTML');
    $pass['qr_code'] = 'cache/' . basename($qrDir) . '/qr.png';
    $passes->sendVehiclePassApprovedEmail($to, $name, $pass);
    $approved = CapturedTransactionalMail::$messages[array_key_last(CapturedTransactionalMail::$messages)];
    emailCheck(messageEmbedsImage($approved, 'vehicle_pass_qr.png'), 'Vehicle QR attachment preserved');
    $orders->sendOrderCompletedEmail('second@example.test', 'Second Student', $order);
    $next = CapturedTransactionalMail::$messages[array_key_last(CapturedTransactionalMail::$messages)];
    emailCheck($next['recipients'] === [['second@example.test', 'Second Student']] && count($next['attachments']) === 2 && !str_contains($next['mime'], 'qr_code_image'), 'Repeated sends isolate recipients and QR attachments');
} finally {
    unlink($qr);
    rmdir($qrDir);
}

foreach (CapturedTransactionalMail::$messages as $message) {
    if ($message['host'] !== 'smtp.zoho.com' || $message['from'] !== 'sender@example.test' || $message['from_name'] !== 'PRODAXSYS - CSPC') {
        throw new RuntimeException('Shared transport or sender identity changed');
    }
    $mime = $message['mime'];
    if (!str_contains($mime, 'multipart/alternative') || !str_contains($mime, 'text/plain; charset=UTF-8')
        || !str_contains($mime, 'text/html; charset=UTF-8') || !messageEmbedsImage($message, 'cspc.png')
        || !messageEmbedsImage($message, 'paxs.png') || preg_match('/^(Precedence:|List-Unsubscribe:|X-MSMail-Priority: High)/mi', $mime)
        || $message['priority'] !== 3 || str_contains($message['html'], '<script') || str_contains($message['html'], '<svg')
        || str_contains($message['html'], '<img src=x') || strlen($message['html']) > 90000) {
        throw new RuntimeException('Invalid transactional message structure: ' . $message['subject']);
    }
}
emailCheck(true, 'Every email has both logos, UTF-8 HTML/plain text, normal priority, escaped content and no scripts or bulk headers');

$count = count(CapturedTransactionalMail::$messages);
emailCheck(!$mail->sendPasswordResetLinkEmail($to, $name, 'javascript:alert(1)'), 'Rejects unsafe reset links');
emailCheck(!$mail->sendPasswordResetCode('invalid-address', $name, '012345'), 'Invalid recipient returns a handled failure');
CapturedTransactionalMail::$fail = true;
emailCheck(!$mail->sendPasswordResetCode($to, $name, '012345'), 'SMTP failures return false to existing callers');
CapturedTransactionalMail::$fail = false;
emailCheck(count(CapturedTransactionalMail::$messages) === $count, 'Failure cases do not deliver messages');
emailCheck(Template::date('invalid-date') === '' && Template::date(null) === '', 'Missing dates do not invent payment times');
emailCheck(Template::safeUrl('https://user:pass@example.test/') === '' && Template::safeUrl("https://example.test/\r\n") === '', 'Rejects credential-bearing and malformed links');

// Exercise the unified staff caller against the required token schema, with a captured sender.
config('Database')->tests = ['DBDriver' => 'SQLite3', 'database' => ':memory:', 'DBPrefix' => '', 'DBDebug' => true];
$db = \Config\Database::connect();
$db->query("CREATE TABLE password_reset_tokens (id INTEGER PRIMARY KEY AUTOINCREMENT, user_type TEXT NOT NULL CHECK(user_type IN ('admin','cashier','gsu')), user_id INTEGER NOT NULL, email TEXT NOT NULL, token TEXT NOT NULL, token_hash TEXT NOT NULL, expires_at TEXT NOT NULL, used_at TEXT, created_at TEXT NOT NULL)");
$session = new class {
    public function setFlashdata($key, $value = null): void {}
    public function get($key = null) { return null; }
};
\Config\Services::injectMock('session', $session);
\Config\Services::injectMock('validation', new class {
    public function setRules($rules): void {}
    public function withRequest($request): self { return $this; }
    public function run(): bool { return true; }
});
$request = new \CodeIgniter\HTTP\IncomingRequest(config('App'), new \CodeIgniter\HTTP\SiteURI(config('App'), 'staff/forgot-password'), null, new \CodeIgniter\HTTP\UserAgent());
$request->setMethod('POST')->setGlobal('post', ['email' => 'gsu@example.test']);
$request->setHeader('Referer', 'https://prodaxsys.example.test/staff/forgot-password');
\Config\Services::injectMock('request', $request);
$reflection = new ReflectionClass(\App\Controllers\UnifiedAuth::class);
$controller = $reflection->newInstanceWithoutConstructor();
$capturedSender = new class {
    public bool $success = true;
    public array $messages = [];
    public function sendPasswordResetLinkEmail($to, $name, $link, $role): bool {
        $this->messages[] = compact('to', 'name', 'link', 'role');
        return $this->success;
    }
};
foreach (['resetTokenModel' => new \App\Models\PasswordResetTokenModel($db), 'emailService' => $capturedSender, 'adminModel' => new class {
    public function where($field, $value): self { return $this; }
    public function first(): array { return ['id' => 12, 'username' => 'gsu_staff', 'email' => 'gsu@example.test', 'full_name' => 'GSU Staff']; }
}] as $property => $value) {
    $reflection->getProperty($property)->setValue($controller, $value);
}
$controller->initController($request, new \CodeIgniter\HTTP\Response(config('App')), service('logger'));
$controller->processForgotPassword();
$tokenRow = $db->table('password_reset_tokens')->get()->getRowArray();
emailCheck($tokenRow && $tokenRow['user_type'] === 'gsu' && strlen($tokenRow['token']) === 64 && password_verify($tokenRow['token'], $tokenRow['token_hash']), 'Unified staff reset stores the required hash and valid GSU role');
emailCheck(str_ends_with($capturedSender->messages[0]['link'], '/staff/reset-password/' . $tokenRow['token']), 'Unified staff email contains the real reset URL');
$capturedSender->success = false;
$controller->processForgotPassword();
emailCheck($db->table('password_reset_tokens')->countAllResults() === 1, 'Failed staff reset delivery removes only the undelivered token');

if ($output = getenv('EMAIL_PREVIEW_DIR')) {
    if (!is_dir($output)) mkdir($output, 0700, true);
    $previews = ['order-receipt' => $orderReceipt, 'vehicle-receipt' => $receipt, 'resubmission' => $resubmission];
    $mail->sendPasswordResetCode($to, 'Avery Santos', '012345');
    $previews['password-reset'] = CapturedTransactionalMail::$messages[array_key_last(CapturedTransactionalMail::$messages)];
    foreach ($previews as $label => $message) {
        $html = $message['html'];
        foreach ($message['attachments'] as $attachment) {
            if ($attachment[6] === 'inline' && is_file($attachment[0])) {
                $html = str_replace('cid:' . $attachment[7], 'data:' . $attachment[4] . ';base64,' . base64_encode(file_get_contents($attachment[0])), $html);
            }
        }
        file_put_contents($output . '/' . $label . '.html', $html);
    }
}
// Export only fixture messages for an independent MIME parser. No SMTP is used.
if ($output = getenv('EMAIL_MIME_DIR')) {
    if (!is_dir($output)) mkdir($output, 0700, true);
    foreach (CapturedTransactionalMail::$messages as $index => $message) {
        file_put_contents($output . '/' . $index . '.eml', $message['mime']);
    }
}

echo 'Captured ' . count(CapturedTransactionalMail::$messages) . ' messages; no SMTP messages sent.' . PHP_EOL;
