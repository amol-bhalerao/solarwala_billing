<?php
// REMOVED: diagnostic file removed for production deployment.
http_response_code(410);
echo 'Removed - diagnostic file';
exit;

$path = dirname(__DIR__) . '/config/config.php';
if (!file_exists($path)) {
    echo "config.php not found at: $path\n";
    exit;
}

// Attempt include
include_once $path;

echo "Included; APP_ENV=" . (defined('APP_ENV') ? APP_ENV : '(not defined)') . "\n";
echo "BASE_URL=" . (defined('BASE_URL') ? BASE_URL : '(not defined)') . "\n";

// Test writing to logs dir without relying on constants from config
$logDir = dirname(__DIR__) . '/logs';
$testFile = $logDir . '/test_include_write.log';
if (is_writable($logDir) || (!file_exists($testFile) && is_writable(dirname($logDir)))) {
    file_put_contents($testFile, "[test_include] " . date('c') . " - write ok\n", FILE_APPEND | LOCK_EX);
    echo "Log write: ok (wrote to $testFile)\n";
} else {
    echo "Log write: failed - dir writable? " . (is_writable($logDir) ? 'yes' : 'no') . "\n";
}

echo "Done.\n";
exit;
