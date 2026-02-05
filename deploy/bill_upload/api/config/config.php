<?php
/**
 * Global Application Configuration
 * NaVe Pavtibook - GST Billing System
 */

// Set error reporting
error_reporting(E_ALL);
ini_set('display_errors', 0); // Don't display errors in production
ini_set('log_errors', 1);
ini_set('error_log', dirname(__DIR__) . '/logs/error.log');

// Application constants
define('APP_NAME', 'NaVe Pavtibook');
define('APP_VERSION', '1.0.0');
define('APP_ENV', 'production'); // development or production

// Allow local overrides from config.local.php (keep out of VCS)
// Search common locations (project config dir, account-level public_html/secrets, or a top-level secrets dir)
$local_candidates = [
    dirname(__DIR__) . '/config.local.php',
    dirname(__DIR__, 3) . '/secrets/config.local.php',      // /.../public_html/secrets/config.local.php when backend is at public_html/bill/api/
    dirname(__DIR__, 3) . '/public_html/secrets/config.local.php',
    dirname(__DIR__, 4) . '/secrets/config.local.php',
    '/home/' . (getenv('USER') ?: '') . '/public_html/secrets/config.local.php'
];
$local_config_path = null;
foreach ($local_candidates as $candidate) {
    if ($candidate && file_exists($candidate)) {
        $local_config_path = $candidate;
        require_once $local_config_path;
        break;
    }
}
// If none found, $local_config_path remains null; defaults below will apply

// Base URL (defaults - can be overridden in config.local.php)
if (!defined('BASE_URL'))
    define('BASE_URL', 'https://bill.solarwalaa.com/api/');
if (!defined('FRONTEND_URL'))
    define('FRONTEND_URL', 'https://bill.solarwalaa.com');

// Database constants (defaults - can be overridden in config.local.php)
if (!defined('DB_HOST'))
    define('DB_HOST', '127.0.0.1');
if (!defined('DB_NAME'))
    define('DB_NAME', 'u441114691_pavtibook');
if (!defined('DB_USER'))
    define('DB_USER', 'u441114691_pavtibook');
if (!defined('DB_PASS'))
    define('DB_PASS', 'Aarya@20211234567890');

// Session & Token settings
define('SESSION_TIMEOUT', 1800); // 30 minutes
define('TOKEN_EXPIRY', 86400); // 24 hours
define('TOKEN_LENGTH', 32);

// File upload settings
define('MAX_FILE_SIZE', 5242880); // 5MB
define('UPLOAD_PATH', dirname(__DIR__) . '/uploads/');
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/gif']);
define('ALLOWED_DOC_TYPES', ['application/pdf']);

// Invoice settings
define('INVOICE_PREFIX', 'INV');
define('INVOICE_START_NUMBER', 1000);
define('QUOTATION_PREFIX', 'QT');
define('QUOTATION_START_NUMBER', 100);
define('EWAY_BILL_PREFIX', 'EWB');

// GST settings
define('DEFAULT_CGST_RATE', 9);
define('DEFAULT_SGST_RATE', 9);
define('DEFAULT_IGST_RATE', 18);

// E-Way Bill validity (in hours)
define('EWAY_BILL_VALIDITY_HOURS', 1); // 1 hour per 100 km (simplified)

// Password hashing
define('PASSWORD_ALGORITHM', PASSWORD_BCRYPT);
define('PASSWORD_OPTIONS', ['cost' => 10]);

// API Response headers
header('Content-Type: application/json; charset=utf-8');
// Restrict CORS to configured FRONTEND_URL and handle dynamic origin securely
$allowed_origins = [FRONTEND_URL];
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (in_array($origin, $allowed_origins)) {
    header('Access-Control-Allow-Origin: ' . $origin);
}
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Credentials: true');

// Block unexpected host headers (basic protection)
// Allow the configured FRONTEND host plus the actual HTTP_HOST (useful for subfolder/subdomain installs)
$allowedHosts = array_filter([
    parse_url(FRONTEND_URL, PHP_URL_HOST) ?: null,
    $_SERVER['HTTP_HOST'] ?? null,
    'localhost'
]);
if (isset($_SERVER['HTTP_HOST']) && !in_array($_SERVER['HTTP_HOST'], $allowedHosts)) {
    // Log the unexpected host; do not abort to avoid availability issues on shared hosts
    error_log('[config] Unexpected Host: ' . ($_SERVER['HTTP_HOST'] ?? '(none)'), 3, dirname(__DIR__) . '/logs/error.log');
    // If you want to strictly block unknown hosts, uncomment the next lines
    // http_response_code(403);
    // echo json_encode(['success' => false, 'message' => 'Forbidden']);
    // exit;
}

// Handle CORS preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Autoload classes
spl_autoload_register(function ($class) {
    $directories = [
        dirname(__DIR__) . '/models/',
        dirname(__DIR__) . '/controllers/',
        dirname(__DIR__) . '/middleware/',
        dirname(__DIR__) . '/utils/',
        dirname(__DIR__) . '/validators/',
        dirname(__DIR__) . '/config/'
    ];

    foreach ($directories as $directory) {
        $file = $directory . $class . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});
?>