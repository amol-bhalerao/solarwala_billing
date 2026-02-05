<?php
// REMOVED: diagnostic file removed for production deployment.
http_response_code(410);
echo json_encode(['success' => false, 'message' => 'Removed - diagnostic file'], JSON_PRETTY_PRINT);
exit;

$baseDir = dirname(__DIR__);
$logsDir = $baseDir . '/logs';
$errorLog = $logsDir . '/error.log';
$htaccess = $logsDir . '/.htaccess';
$resp = ['time' => date('c'), 'actions' => []];

// Create logs dir if missing
if (!is_dir($logsDir)) {
    $ok = @mkdir($logsDir, 0775, true);
    $resp['actions']['mkdir'] = $ok ? 'created' : 'failed';
} else {
    $resp['actions']['mkdir'] = 'exists';
}

// Create .htaccess to deny web access
$htcontent = "<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n    Order allow,deny\n    Deny from all\n</IfModule>\n";
if (!file_exists($htaccess)) {
    $w = @file_put_contents($htaccess, $htcontent);
    $resp['actions']['htaccess'] = $w === false ? 'failed' : 'written';
} else {
    $resp['actions']['htaccess'] = 'exists';
}

// Create error.log file if missing
if (!file_exists($errorLog)) {
    $touch = @file_put_contents($errorLog, "[created] " . date('c') . "\n");
    $resp['actions']['error_log_create'] = $touch === false ? 'failed' : 'created';
} else {
    $resp['actions']['error_log_create'] = 'exists';
}

// Attempt to set permissions
$resp['actions']['chmod_dir'] = @chmod($logsDir, 0775) ? 'ok' : 'failed';
$resp['actions']['chmod_file'] = @chmod($errorLog, 0664) ? 'ok' : 'failed';

// Try a test write
$test = @file_put_contents($errorLog, "[create_logs_dir] " . date('c') . " - test write\n", FILE_APPEND | LOCK_EX);
$resp['actions']['test_write'] = $test === false ? 'failed' : 'ok';

// Return diagnostics
$resp['checks'] = [
    'dir_exists' => is_dir($logsDir),
    'dir_perms' => is_dir($logsDir) ? substr(sprintf('%o', fileperms($logsDir)), -4) : null,
    'dir_is_writable' => is_dir($logsDir) ? is_writable($logsDir) : false,
    'file_exists' => file_exists($errorLog),
    'file_perms' => file_exists($errorLog) ? substr(sprintf('%o', fileperms($errorLog)), -4) : null,
    'file_is_writable' => file_exists($errorLog) ? is_writable($errorLog) : false
];

echo json_encode($resp, JSON_PRETTY_PRINT);
exit;