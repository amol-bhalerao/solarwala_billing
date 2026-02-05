<?php
/**
 * Local configuration overrides
 * - Keep this file OUT of version control
 * - Place it outside the webroot when possible and set permissions to 600
 * - Use only for secrets and environment-specific overrides
 */

// Database overrides (Hostinger example)
if (!defined('DB_HOST'))
    define('DB_HOST', '127.0.0.1');
if (!defined('DB_NAME'))
    define('DB_NAME', 'u441114691_pavtibook');
if (!defined('DB_USER'))
    define('DB_USER', 'u441114691_pavtibook');
if (!defined('DB_PASS'))
    define('DB_PASS', 'Aarya@20211234567890');

// Frontend & base URL
if (!defined('FRONTEND_URL'))
    define('FRONTEND_URL', 'https://bill.solarwalaa.com');
if (!defined('BASE_URL'))
    define('BASE_URL', 'https://bill.solarwalaa.com/api/');

// App environment and secret
if (!defined('APP_ENV'))
    define('APP_ENV', 'production');
if (!defined('APP_SECRET'))
    define('APP_SECRET', 'CHANGE_ME_TO_A_LONG_RANDOM_SECRET');

// File notes
// - Set file permissions: chmod 600 config.local.php
// - Do not commit this file, add to .gitignore
?>