<?php
if (getenv('CI_ENVIRONMENT') !== 'development') { http_response_code(404); exit('Not found'); }
echo "<h2>PHP Configuration Check</h2>";
echo "<h3>PHP Version: " . phpversion() . "</h3>";

echo "<h3>GD Extension Status:</h3>";
if (extension_loaded('gd')) {
    echo "✅ GD Extension is ENABLED<br>";
    $gdInfo = gd_info();
    echo "<pre>";
    print_r($gdInfo);
    echo "</pre>";
} else {
    echo "❌ GD Extension is NOT ENABLED<br>";
}

echo "<h3>Available Extensions:</h3>";
$extensions = get_loaded_extensions();
sort($extensions);
echo "<pre>";
foreach ($extensions as $ext) {
    echo $ext . "\n";
}
echo "</pre>";

echo "<h3>PHP INI Location:</h3>";
echo "Loaded php.ini: " . php_ini_loaded_file() . "<br>";
echo "Additional .ini files: " . php_ini_scanned_files() . "<br>";

phpinfo();
?>
