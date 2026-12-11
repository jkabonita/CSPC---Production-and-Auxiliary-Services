<?php
/** Production dependency smoke checks. Generates documents in memory and sends no email. */
$root = dirname(__DIR__, 2);
define('ENVIRONMENT', 'testing');
define('FCPATH', $root . '/public/');
require $root . '/app/Config/Paths.php';
$paths = new \Config\Paths();
require $paths->systemDirectory . '/Boot.php';
class DependencyBoot extends \CodeIgniter\Boot {
    public static function initialize($paths): void { static::definePathConstants($paths); static::bootTest($paths); }
}
DependencyBoot::initialize($paths);
set_exception_handler(static function (Throwable $e): void { fwrite(STDERR, (string) $e . PHP_EOL); exit(1); });
function dependencyCheck(bool $ok, string $label): void {
    if (!$ok) throw new RuntimeException($label);
    echo 'PASS: ' . $label . PHP_EOL;
}
$pdf = (new \App\Services\PDFService())->generateVehiclePassReport([], ['total_applications' => 0])->getBody();
dependencyCheck(is_string($pdf) && str_starts_with($pdf, '%PDF-'), 'Application PDF service generates a valid PDF');
$source = \setasign\Fpdi\PdfParser\StreamReader::createByString($pdf);
$mpdf = new \Mpdf\Mpdf(['tempDir' => WRITEPATH . 'cache/mpdf-audit']);
dependencyCheck($mpdf->setSourceFile($source) === 1, 'FPDI can reopen generated report pages through mPDF');
$mpdf->WriteHTML('<h1>Fixture receipt</h1><p>PHP 120.00</p>');
dependencyCheck(str_starts_with($mpdf->Output('', 'S'), '%PDF-'), 'mPDF generates a receipt in memory');
$qr = (new \Endroid\QrCode\Writer\PngWriter())->write(new \Endroid\QrCode\QrCode(data: 'audit-fixture'));
dependencyCheck(str_starts_with($qr->getString(), "\x89PNG"), 'QR generation remains compatible');
$mail = new \PHPMailer\PHPMailer\PHPMailer(true);
$mail->setFrom('fixture@example.test', 'Fixture');
$mail->addAddress('recipient@example.test');
$mail->Subject = 'Audit fixture';
$mail->isHTML(true);
$mail->Body = '<p>Fixture notification</p>';
$mail->AltBody = 'Fixture notification';
dependencyCheck($mail->preSend() && str_contains($mail->getSentMIMEMessage(), 'multipart/alternative'), 'PHPMailer builds HTML and plain text notification MIME without sending');
