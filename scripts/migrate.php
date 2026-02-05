<?php
/**
 * Run SQL files in database/migrations in order
 * Usage: php migrate.php
 */

require_once __DIR__ . '/../backend/config/Database.php';
$db = new Database();
$pdo = $db->getConnection();

$migDir = __DIR__ . '/../database/migrations';
$files = glob($migDir . '/*.sql');
sort($files);
foreach ($files as $f) {
    echo "Applying migration: " . basename($f) . PHP_EOL;
    $sql = file_get_contents($f);
    try {
        $pdo->exec($sql);
        echo "OK\n";
    } catch (Exception $e) {
        echo "ERROR: " . $e->getMessage() . PHP_EOL;
        // Stop on error
        exit(1);
    }
}

echo "All migrations applied." . PHP_EOL;
