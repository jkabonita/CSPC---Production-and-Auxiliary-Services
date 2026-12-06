<?php
/**
 * Isolated preview of the actual view with no login, database, or submission route.
 * Run: php -S 127.0.0.1:8098 -t public tests/regression/vehicle_pass_preview.php
 * This is a test router outside public/, not an application endpoint.
 */
if (PHP_SAPI !== 'cli-server') {
    exit("Run this fixture with the PHP development server.\n");
}
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (str_starts_with($path, '/assets/')) {
    return false;
}
if ($path !== '/') {
    http_response_code(404);
    exit('Preview only. No application records can be submitted here.');
}
function base_url(string $path = ''): string { return '/' . ltrim($path, '/'); }
function esc($value): string { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
function old(string $key, $default = '') { return $default; }
function csrf_field(): string { return ''; }
function session(): object { return new class {
    public function getFlashdata(string $key) { return null; }
    public function get(string $key) { return null; }
}; }
class VehiclePassPreview
{
    private array $sections = [];
    private string $section = '';
    public function extend(string $layout): string { return ''; }
    public function section(string $name): string { $this->section = $name; ob_start(); return ''; }
    public function endSection(): string { $this->sections[$this->section] = ob_get_clean(); return ''; }
    public function render(): void
    {
        $applicantType = 'student';
        include dirname(__DIR__, 2) . '/app/Views/student/vehicle_pass/create.php';
        echo '<!doctype html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
        echo '<title>Vehicle Pass OCR Test Preview</title><script src="https://cdn.tailwindcss.com"></script>';
        echo '<style>body{font:15px system-ui;background:#f5f6fa}form{max-width:1000px;margin:auto}.text-primary{color:#3c50e0}.bg-primary{background:#3c50e0}.text-black{color:#1c2434}.border-stroke{border-color:#e2e8f0}.text-bodydark{color:#64748b}.shadow-card{box-shadow:0 2px 4px #0001}.text-title-lg{font-size:28px}.text-title-sm{font-size:20px}</style>';
        echo '</head><body>' . $this->sections['content'] . $this->sections['scripts'] . '</body></html>';
    }
}
(new VehiclePassPreview())->render();
