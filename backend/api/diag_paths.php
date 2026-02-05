<?php
/**
 * Lightweight diagnostics (non-invasive)
 * Reports whether common config paths exist/readable without reading file contents.
 * Upload to /api/ and visit: https://yourdomain/api/diag_paths.php
 */
header('Content-Type: application/json');
$paths = [
    dirname(__DIR__) . '/config.local.php',
    dirname(__DIR__, 3) . '/secrets/config.local.php',
    dirname(__DIR__, 3) . '/public_html/secrets/config.local.php',
    dirname(__DIR__, 4) . '/secrets/config.local.php',
    dirname(__DIR__) . '/config/config.php'
];

$out = ['time' => date('c'), 'checked' => []];
foreach ($paths as $p) {
    $out['checked'][] = [
        'path' => $p,
        'exists' => file_exists($p),
        'readable' => is_readable($p),
        'is_file' => is_file($p),
        'is_dir' => is_dir($p)
    ];
}

// Check ability to write a small file in logs (non-sensitive test)
$logDir = dirname(__DIR__) . '/logs';
$testFile = $logDir . '/diag_write_test.txt';
if (is_dir($logDir) && is_writable($logDir)) {
    $w = @file_put_contents($testFile, "diag test " . date('c') . "\n", FILE_APPEND | LOCK_EX);
    $out['log_write'] = ($w !== false && file_exists($testFile));
    if ($out['log_write']) {
        // remove test file
        @unlink($testFile);
    }
} else {
    $out['log_write'] = false;
}

echo json_encode($out, JSON_PRETTY_PRINT);
exit;