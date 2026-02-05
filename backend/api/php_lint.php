<?php
// REMOVED: diagnostic file removed for production deployment.
http_response_code(410);
echo json_encode(['success' => false, 'message' => 'Removed - diagnostic file'], JSON_PRETTY_PRINT);
exit;

echo "Scanning PHP files under: $base\n\n";

// Check if shell_exec available
$canShell = function_exists('shell_exec') && is_callable('shell_exec');
echo "shell_exec available: " . ($canShell ? 'yes' : 'no') . "\n\n";

$errors = [];
foreach ($files as $f) {
    echo "Checking: $f\n";
    if ($canShell) {
        $out = shell_exec('php -l ' . escapeshellarg($f) . ' 2>&1');
        echo trim($out) . "\n\n";
        if (stripos($out, 'Errors parsing') !== false || stripos($out, 'Parse error') !== false) {
            $errors[$f] = trim($out);
        }
    } else {
        echo "Cannot run php -l because shell_exec is unavailable.\n";
        echo "Try running 'php -l /path/to/file.php' via SSH or enable shell_exec temporarily.\n\n";
        break;
    }
}

if (!empty($errors)) {
    echo "\nSummary: Files with parse errors:\n";
    foreach ($errors as $file => $msg) {
        echo "- $file: $msg\n";
    }
} else {
    echo "\nNo parse errors found by php -l (or shell_exec not available).\n";
}

exit;