<?php
// REMOVED: diagnostic file removed for production deployment.
http_response_code(410);
echo json_encode(['success' => false, 'message' => 'Removed - diagnostic file'], JSON_PRETTY_PRINT);
exit;


// Helper: safe mask
function mask($s)
{
    if (!$s)
        return '';
    $len = strlen($s);
    if ($len <= 2)
        return str_repeat('*', $len);
    return substr($s, 0, 1) . str_repeat('*', max(1, $len - 2)) . substr($s, -1);
}

$results = [];
$results['time'] = date('c');
$results['php_version'] = PHP_VERSION;
$results['app_env'] = defined('APP_ENV') ? APP_ENV : 'unknown';
$results['base_url'] = defined('BASE_URL') ? BASE_URL : null;
$results['frontend_url'] = defined('FRONTEND_URL') ? FRONTEND_URL : null;

// Config local detection
$results['local_config_loaded'] = isset(
    $local_config_path
) ? $local_config_path : null;

// DB check
try {
    $db = new Database();
    $conn = $db->getConnection();
    $results['db_connected'] = true;
    // Show masked credentials if constants exist
    $results['db'] = [
        'host' => defined('DB_HOST') ? DB_HOST : 'unknown',
        'name' => defined('DB_NAME') ? DB_NAME : 'unknown',
        'user' => defined('DB_USER') ? mask(DB_USER) : 'unknown'
    ];
    // Check key tables
    $keyTables = ['admin_users', 'admin_sessions', 'invoices', 'payments', 'customers', 'items'];
    $tables = [];
    foreach ($keyTables as $t) {
        $stmt = $conn->prepare("SELECT COUNT(*) AS c FROM information_schema.tables WHERE table_schema = :schema AND table_name = :name");
        $stmt->bindParam(':schema', DB_NAME);
        $stmt->bindParam(':name', $t);
        $stmt->execute();
        $r = $stmt->fetch(PDO::FETCH_ASSOC);
        $tables[$t] = $r && isset($r['c']) && (int) $r['c'] > 0;
    }
    $results['tables'] = $tables;
} catch (Exception $e) {
    $results['db_connected'] = false;
    $results['db_error'] = $e->getMessage();
}

// Test making a local request to the API (auth check-admin)
function apiRequest($method, $path, $data = null)
{
    $base = defined('BASE_URL') ? rtrim(BASE_URL, '/') : null;
    if (!$base) {
        // Try to build from current host
        $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $base = "$proto://$host";
    }
    $url = $base . '/' . ltrim($path, '/');

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HEADER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    if (strtoupper($method) === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        if ($data !== null) {
            $json = json_encode($data);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $json);
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        }
    }
    $resp = curl_exec($ch);
    if ($resp === false) {
        $err = curl_error($ch);
        curl_close($ch);
        return ['success' => false, 'error' => $err];
    }
    $header_size = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $header = substr($resp, 0, $header_size);
    $body = substr($resp, $header_size);
    curl_close($ch);

    // Try to decode body
    $decoded = json_decode($body, true);
    return ['success' => true, 'status' => $status, 'header' => $header, 'body' => $decoded ?: $body];
}

$results['api_test'] = [];
// test check-admin GET
$results['api_test']['auth_check'] = apiRequest('GET', 'auth/check-admin');
// test routing root
$results['api_test']['root'] = apiRequest('GET', '');
// test test_routing endpoint
$results['api_test']['test_routing'] = apiRequest('GET', 'test_routing.php');
// try a login POST with sample credentials (do NOT log returned token)
$loginData = ['email' => 'admin@solarwalaa.com', 'password' => 'Admin@123'];
$loginResp = apiRequest('POST', 'auth/login', $loginData);
// mask tokens in body if present
if (isset($loginResp['body']['token'])) {
    $loginResp['body']['token'] = mask($loginResp['body']['token']);
}
$results['api_test']['login_attempt'] = $loginResp;

// Test log writable
$logTest = [];
$logFile = dirname(__DIR__) . '/logs/api_test.log';
$canWrite = is_writable(dirname($logFile)) || (file_exists($logFile) && is_writable($logFile));
$logTest['log_path'] = $logFile;
$logTest['dir_writable'] = is_writable(dirname($logFile));
$logTest['file_exists'] = file_exists($logFile);
if ($canWrite) {
    $msg = "[test] " . date('c') . " - test write\n";
    file_put_contents($logFile, $msg, FILE_APPEND | LOCK_EX);
    $logTest['write_result'] = 'ok';
} else {
    $logTest['write_result'] = 'not_writable';
}
$results['log_test'] = $logTest;

// Write a summary to error log for remote debugging
$summary = "[system_test] " . date('c') . " => " . json_encode(['php' => PHP_VERSION, 'db_connected' => $results['db_connected'] ?? false]) . "\n";
if (is_writable(dirname(__DIR__) . '/logs') || (file_exists(dirname(__DIR__) . '/logs/error.log') && is_writable(dirname(__DIR__) . '/logs/error.log'))) {
    error_log($summary, 3, dirname(__DIR__) . '/logs/error.log');
}

header('Content-Type: application/json');
echo json_encode($results, JSON_PRETTY_PRINT);
exit;
