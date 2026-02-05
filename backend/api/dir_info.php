<?php
/**
 * Directory info diagnostic for NaVe Pavtibook API folder
 * Upload to /api/ and visit https://yourdomain/api/dir_info.php
 * Shows files, sizes, permissions, and .htaccess contents in this directory
 */

header('Content-Type: text/plain');
$dir = __DIR__;
echo "API directory: $dir\n\n";

$files = scandir($dir);
foreach ($files as $f) {
    $path = $dir . DIRECTORY_SEPARATOR . $f;
    $isFile = is_file($path) ? 'file' : (is_dir($path) ? 'dir' : 'other');
    $size = is_file($path) ? filesize($path) . ' bytes' : '';
    $perms = substr(sprintf('%o', fileperms($path)), -4);
    echo sprintf("%s  %-6s %8s  perms=%s\n", $f, $isFile, $size, $perms);
}

echo "\nChecking important files existence:\n";
$checks = ['test_static.html', 'test_php_simple.php', 'upload_test.php', 'test_system.php', 'index.php', '.htaccess'];
foreach ($checks as $c) {
    $p = $dir . DIRECTORY_SEPARATOR . $c;
    echo sprintf("%s => exists=%s, is_readable=%s, is_writable=%s\n", $c, file_exists($p) ? 'YES' : 'NO', is_readable($p) ? 'YES' : 'NO', is_writable($p) ? 'YES' : 'NO');
}

echo "\n.htaccess contents (if present):\n";
$ht = $dir . DIRECTORY_SEPARATOR . '.htaccess';
if (file_exists($ht)) {
    echo "--- begin .htaccess ---\n" . file_get_contents($ht) . "\n--- end .htaccess ---\n";
} else {
    echo "(no .htaccess in this dir)\n";
}

echo "\nPHP info summary:\n";
echo "PHP version: " . PHP_VERSION . "\n";
echo "Server software: " . ($_SERVER['SERVER_SOFTWARE'] ?? 'unknown') . "\n";

// Test reading parent /uploads/index.html
$u = dirname($dir) . '/uploads/index.html';
if (file_exists($u)) {
    echo "\nuploads/index.html exists and readable: YES\n";
} else {
    echo "\nuploads/index.html exists and readable: NO\n";
}

exit;