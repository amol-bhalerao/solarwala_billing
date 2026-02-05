<?php
// REMOVED: diagnostic file removed for production deployment.
http_response_code(410);
echo json_encode(['success' => false, 'message' => 'Removed - diagnostic file'], JSON_PRETTY_PRINT);
exit;

$logDir = dirname(__DIR__) . '/logs';
$logFile = $logDir . '/error.log';
$resp = ['time' => date('c'), 'path' => $logFile, 'checks' => []];

$resp['checks']['dir_exists'] = is_dir($logDir);
$resp['checks']['dir_perms'] = $resp['checks']['dir_exists'] ? substr(sprintf('%o', fileperms($logDir)), -4) : null;
$resp['checks']['dir_is_writable'] = is_writable($logDir);

$resp['checks']['file_exists'] = file_exists($logFile);
if ($resp['checks']['file_exists']) {
    $resp['checks']['file_perms'] = substr(sprintf('%o', fileperms($logFile)), -4);
    $resp['checks']['file_is_writable'] = is_writable($logFile);
    $resp['checks']['file_owner'] = fileowner($logFile);
    $resp['checks']['file_group'] = filegroup($logFile);
}

// Attempt to write
$testMsg = "[log_write_test] " . date('c') . " - test write\n";
$writeResult = @file_put_contents($logFile, $testMsg, FILE_APPEND | LOCK_EX);
$resp['write_attempt'] = $writeResult === false ? 'failed' : 'ok';
if ($writeResult === false) {
    $last = error_get_last();
    $resp['write_error'] = $last;
}

// Also try error_log() (3rd param) to write
$errorLogResult = false;
try {
    $errorLogResult = @error_log($testMsg, 3, $logFile);
} catch (Throwable $t) {
    $resp['error_log_exception'] = $t->getMessage();
}
$resp['error_log_result'] = $errorLogResult === true ? 'ok' : 'failed';

// Print out php info for helpful context (limited)
$resp['php_version'] = phpversion();
if (function_exists('posix_getpwuid') && $resp['checks']['file_exists']) {
    $pw = posix_getpwuid($resp['checks']['file_owner']);
    $gr = posix_getgrgid($resp['checks']['file_group']);
    $resp['file_owner_name'] = $pw ? $pw['name'] : null;
    $resp['file_group_name'] = $gr ? $gr['name'] : null;
}

echo json_encode($resp, JSON_PRETTY_PRINT);
exit;