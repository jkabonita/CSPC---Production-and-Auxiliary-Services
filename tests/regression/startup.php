<?php
/**
 * Run: php tests/regression/startup.php
 * Checks relocated-checkout startup and exception rendering without a database.
 */

$root = dirname(__DIR__, 2);

if (in_array($argv[1] ?? '', ['--cookie-config', '--exception', '--exception-after-events'], true)) {
    define('ENVIRONMENT', $argv[2]);
    define('FCPATH', $root . '/public/');
    require $root . '/app/Config/Paths.php';
    $paths = new \Config\Paths();
    require $paths->systemDirectory . '/Boot.php';
    \CodeIgniter\Boot::bootConsole($paths);
    if ($argv[1] === '--cookie-config') {
        $cookie = config('Cookie');
        exit($cookie->secure === ($argv[2] === 'production') && $cookie->httponly && $cookie->samesite === 'Lax' ? 0 : 1);
    }
    if ($argv[1] === '--exception-after-events') {
        \CodeIgniter\Events\Events::trigger('pre_system');
        throw new RuntimeException('STARTUP_REGRESSION_EXPECTED');
    }
    trigger_error('STARTUP_REGRESSION_EXPECTED', E_USER_WARNING);
    exit(99); // The framework must handle the warning and exit first.
}

function runStartupProcess(array $command, string $directory): array
{
    $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $directory);
    if (! is_resource($process)) {
        throw new RuntimeException('Could not start PHP.');
    }
    $output = stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    return [proc_close($process), $output];
}

$cacheFile = $root . '/writable/cache/FileLocatorCache';
$previousCache = is_file($cacheFile) ? file_get_contents($cacheFile) : null;

try {
    // Simulate a cache shipped from another machine, including its missing helper.
    $staleCache = ['search' => ['Helpers/kint_helper' => ['php' => [1 => [
        $root . '/missing-old-checkout/system/Helpers/kint_helper.php',
    ]]]]];
    if (file_put_contents($cacheFile, '<?php return ' . var_export($staleCache, true) . ';') === false) {
        throw new RuntimeException('Could not create stale-cache fixture.');
    }
    [$code, $output] = runStartupProcess([PHP_BINARY, 'spark', 'list'], $root);
    if ($code !== 0 || ! str_contains($output, 'Launches the CodeIgniter PHP-Development Server.')) {
        throw new RuntimeException('Spark failed with a stale locator cache: ' . $output);
    }
    echo "PASS: Spark ignores paths from an old checkout.\n";

    foreach (['production', 'development'] as $environment) {
        [$cookieCode, $cookieOutput] = runStartupProcess([
            PHP_BINARY, __FILE__, '--cookie-config', $environment,
        ], $root);
        if ($cookieCode !== 0) {
            throw new RuntimeException("HTTPS-only cookie configuration failed for $environment: " . $cookieOutput);
        }
        echo "PASS: $environment cookie transport policy is correct.\n";

        foreach ([0, 1] as $ignoreArgs) {
            foreach (['--exception' => 'ErrorException', '--exception-after-events' => 'RuntimeException'] as $mode => $type) {
                [$code, $output] = runStartupProcess([
                    PHP_BINARY, '-d', 'zend.exception_ignore_args=' . $ignoreArgs,
                    __FILE__, $mode, $environment,
                ], $root);
                if ($code !== 1 || ! str_contains($output, '[' . $type . ']')
                    || ! str_contains($output, 'STARTUP_REGRESSION_EXPECTED')
                    || str_contains($output, 'Undefined array key')
                    || str_contains($output, 'Fatal error')
                    || str_contains($output, 'Uncaught ')) {
                    throw new RuntimeException("Exception rendering failed ($environment, ignore_args=$ignoreArgs): " . $output);
                }
                echo "PASS: $environment $mode renders the original error with ignore_args=$ignoreArgs.\n";
            }
        }
    }
} finally {
    if ($previousCache === null) {
        unlink($cacheFile);
    } else {
        file_put_contents($cacheFile, $previousCache);
    }
}
