<?php
/**
 * Find and lint any config.local.php files in common locations
 * Upload this to /api/ and visit: https://yourdomain/api/find_config_local.php
 * It will check candidate paths, report existence, run php -l if possible, and show a masked excerpt.
 */
header('Content-Type: application/json');
$paths = [
    dirname(__DIR__) . '/config.local.php',
    dirname(__DIR__) . '/config/config.local.php',
    dirname(__DIR__, 3) . '/secrets/config.local.php',
    dirname(__DIR__, 3) . '/public_html/secrets/config.local.php',
    dirname(__DIR__, 4) . '/secrets/config.local.php',
];

$results = [];
$canShell = function_exists('shell_exec') && is_callable('shell_exec');
foreach ($paths as $p) {
    $exists = file_exists($p);
    $readable = $exists && is_readable($p);
    $results[$p] = ['exists' => $exists, 'readable' => $readable];
    if ($readable) {
        // try to run php -l
        if ($canShell) {
            $out = shell_exec('php -l ' . escapeshellarg($p) . ' 2>&1');
            $results[$p]['lint'] = trim($out);
            $results[$p]['has_error'] = (stripos($out, 'Errors parsing') !== false || stripos($out, 'Parse error') !== false);
        }
        // show a masked excerpt (mask DB_PASS and any line with 'password')
        $content = file_get_contents($p);
        $masked = preg_replace('/(DB_PASS\'\'\s*,\s*\')([^\']+)(\')/i', '$1****$3', $content);
        $masked = preg_replace('/(password\s*=?\s*["\'])([^"\']+)(["\'])/i', '$1****$3', $masked);
        $results[$p]['excerpt'] = substr($masked, 0, 2000);
    }
}

// Also check main config.php parse (quick)
$main = dirname(__DIR__) . '/config/config.php';
if (file_exists($main)) {
    $canShell && $results['config_php_lint'] = trim(shell_exec('php -l ' . escapeshellarg($main) . ' 2>&1'));
}

echo json_encode($results, JSON_PRETTY_PRINT);
exit;
