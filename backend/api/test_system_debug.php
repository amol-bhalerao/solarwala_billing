<?php
// REMOVED: diagnostic file removed for production deployment.
http_response_code(410);
echo json_encode(['success' => false, 'message' => 'Removed - diagnostic file'], JSON_PRETTY_PRINT);
exit;


// Try to load config using same candidate logic as index.php
$configCandidates = [
    dirname(__DIR__) . '/config/config.php',
    __DIR__ . '/config/config.php',
    dirname(__DIR__, 2) . '/config/config.php'
];
$configFound = false;
foreach ($configCandidates as $candidate) {
    $resp['steps']['checked_config_candidates'][] = $candidate;
    if ($candidate && file_exists($candidate)) {
        $resp['steps']['config_used'] = $candidate;
        require_once $candidate;
        $configFound = true;
        break;
    }
}
if (!$configFound) {
    $resp['error'] = 'Configuration file not found. Checked: ' . implode(', ', $configCandidates);
    echo json_encode($resp, JSON_PRETTY_PRINT);
    exit;
}

// Database connect
try {
    $db = new Database();
    $conn = $db->getConnection();
    $resp['steps']['db_connected'] = true;
} catch (Throwable $t) {
    $resp['steps']['db_connected'] = false;
    $resp['error_db_connect'] = $t->getMessage();
    $resp['trace'] = $t->getTraceAsString();
    echo json_encode($resp, JSON_PRETTY_PRINT);
    exit;
}

// Check key tables existence
try {
    $keyTables = ['admin_users', 'admin_sessions', 'invoices', 'payments', 'customers', 'items'];
    $tables = [];
    foreach ($keyTables as $t) {
        $stmt = $conn->prepare("SELECT COUNT(*) AS c FROM information_schema.tables WHERE table_schema = :schema AND table_name = :name");
        // Use bindValue to allow constants (DB_NAME) and avoid pass-by-reference errors
        $stmt->bindValue(':schema', DB_NAME);
        $stmt->bindValue(':name', $t);
        $stmt->execute();
        $r = $stmt->fetch(PDO::FETCH_ASSOC);
        $tables[$t] = $r && isset($r['c']) && (int) $r['c'] > 0;
    }
    $resp['steps']['tables'] = $tables;
} catch (Throwable $t) {
    $resp['error_tables'] = $t->getMessage();
    $resp['trace_tables'] = $t->getTraceAsString();
    echo json_encode($resp, JSON_PRETTY_PRINT);
    exit;
}

// Local API requests
function apiRequestLocal($method, $path, $data = null)
{
    // Build a base URL that includes the API script directory (e.g., /api)
    $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $root = defined('BASE_URL') ? rtrim(BASE_URL, '/') : "$proto://$host";
    $scriptDir = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/'); // usually '/api'
    if ($scriptDir && strpos($root, $scriptDir) === false) {
        $base = $root . $scriptDir;
    } else {
        $base = $root;
    }

    $url = rtrim($base, '/') . '/' . ltrim($path, '/');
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
    $decoded = json_decode($body, true);
    return ['success' => true, 'status' => $status, 'header' => $header, 'body' => $decoded ?: $body];
}

try {
    $resp['steps']['api_auth_check'] = apiRequestLocal('GET', 'auth/check-admin');
} catch (Throwable $t) {
    $resp['steps']['api_auth_check_error'] = $t->getMessage();
}

// Try the index.php PATH_INFO variant as well
try {
    $resp['steps']['api_auth_check_index_pathinfo'] = apiRequestLocal('GET', 'index.php/auth/check-admin');
} catch (Throwable $t) {
    $resp['steps']['api_auth_check_index_pathinfo_error'] = $t->getMessage();
}

try {
    $loginData = ['email' => 'admin@solarwalaa.com', 'password' => 'Admin@123'];
    $resp['steps']['api_login_attempt'] = apiRequestLocal('POST', 'auth/login', $loginData);
} catch (Throwable $t) {
    $resp['steps']['api_login_error'] = $t->getMessage();
}

// Also try the index.php PATH_INFO variant for login
try {
    $resp['steps']['api_login_attempt_index_pathinfo'] = apiRequestLocal('POST', 'index.php/auth/login', $loginData);
} catch (Throwable $t) {
    $resp['steps']['api_login_index_error'] = $t->getMessage();
}

// Try to write to logs directory to detect permission issues
$logTest = [];
$logFile = dirname(__DIR__) . '/logs/api_test_debug.log';
$canWrite = is_writable(dirname($logFile)) || (file_exists($logFile) && is_writable($logFile));
$logTest['log_path'] = $logFile;
$logTest['dir_writable'] = is_writable(dirname($logFile));
$logTest['file_exists'] = file_exists($logFile);
if ($canWrite) {
    $msg = "[debug_test] " . date('c') . " - test write\n";
    file_put_contents($logFile, $msg, FILE_APPEND | LOCK_EX);
    $logTest['write_result'] = 'ok';
} else {
    $logTest['write_result'] = 'not_writable';
}
$resp['steps']['log_test'] = $logTest;

echo json_encode($resp, JSON_PRETTY_PRINT);
exit;
