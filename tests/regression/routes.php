<?php
define('ENVIRONMENT', 'testing');
define('FCPATH', dirname(__DIR__, 2) . '/public/');
require dirname(__DIR__, 2) . '/app/Config/Paths.php';
$paths = new \Config\Paths();
require $paths->systemDirectory . '/Boot.php';
\CodeIgniter\Boot::bootConsole($paths);
$routes = service('routes');
$routes->loadRoutes();
foreach ($routes->getRoutes('GET') as $path => $handler) {
    if (str_starts_with($path, 'test/email/')) {
        throw new RuntimeException('Email test endpoints must be unavailable outside development.');
    }
}
$issues = [];
$count = 0;
foreach (['GET', 'POST', 'PUT', 'DELETE', 'PATCH', 'OPTIONS'] as $verb) {
    foreach ($routes->getRoutes($verb) as $path => $handler) {
        $count++;
        if (!is_string($handler)) continue;
        [$class, $method] = array_pad(explode('::', $handler, 2), 2, 'index');
        $method = explode('/', $method)[0];
        try {
            $r = new ReflectionClass($class);
            if (!$r->hasMethod($method) || !$r->getMethod($method)->isPublic()) {
                $issues[] = compact('verb', 'path', 'handler');
            }
        } catch (Throwable $e) {
            $issues[] = compact('verb', 'path', 'handler') + ['error' => $e->getMessage()];
        }
    }
}
echo json_encode(['routes' => $count, 'issues' => $issues], JSON_PRETTY_PRINT), PHP_EOL;

exit($issues === [] ? 0 : 1);
