<?php
/**
 * Uploads write/read test for NaVe Pavtibook
 * Place this at /api/upload_test.php and call it in browser: https://<host>/api/upload_test.php
 * It will attempt to create and delete a temporary file in ../uploads/ and report results.
 */

require_once dirname(__DIR__) . '/config/config.php';

header('Content-Type: application/json');

$uploadDir = dirname(__DIR__) . '/uploads/';
$testFile = $uploadDir . 'upload_test_' . uniqid() . '.txt';
$result = [
    'ok' => false,
    'upload_dir' => $uploadDir,
    'dir_exists' => is_dir($uploadDir),
    'dir_writable' => is_writable($uploadDir),
];

try {
    if (!is_dir($uploadDir)) {
        if (!mkdir($uploadDir, 0755, true)) {
            $result['error'] = 'failed_to_create_directory';
            echo json_encode($result, JSON_PRETTY_PRINT);
            exit;
        }
    }

    if (!is_writable($uploadDir)) {
        $result['error'] = 'directory_not_writable';
        echo json_encode($result, JSON_PRETTY_PRINT);
        exit;
    }

    $written = file_put_contents($testFile, "test " . date('c'));
    if ($written === false) {
        $result['error'] = 'file_write_failed';
        echo json_encode($result, JSON_PRETTY_PRINT);
        exit;
    }

    // verify file exists and delete it
    $result['file_exists_after_write'] = file_exists($testFile);
    unlink($testFile);

    $result['ok'] = true;
    echo json_encode($result, JSON_PRETTY_PRINT);
    exit;

} catch (Exception $e) {
    $result['error'] = $e->getMessage();
    echo json_encode($result, JSON_PRETTY_PRINT);
    exit;
}
