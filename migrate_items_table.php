<?php
require 'backend/config/config.php';
require 'backend/config/Database.php';

try {
    $db_handler = new Database();
    $db = $db_handler->connect();

    // Check if item_type column exists
    $stmt = $db->query("SHOW COLUMNS FROM items LIKE 'item_type'");
    $exists = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$exists) {
        echo "Adding item_type column...\n";

        // Add the column after item_name
        $db->exec("ALTER TABLE items ADD COLUMN item_type ENUM('Product', 'Service', 'Both') DEFAULT 'Product' AFTER item_name");

        echo "✓ item_type column added successfully\n";

        // Verify
        $stmt = $db->query("SHOW COLUMNS FROM items WHERE Field = 'item_type'");
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($result) {
            echo "✓ Verified: " . json_encode($result) . "\n";
        }
    } else {
        echo "✓ item_type column already exists\n";
    }

    // Also add purchase_price if it doesn't exist
    $stmt = $db->query("SHOW COLUMNS FROM items LIKE 'purchase_price'");
    $exists = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$exists) {
        echo "Adding purchase_price column...\n";
        $db->exec("ALTER TABLE items ADD COLUMN purchase_price DECIMAL(12, 2) DEFAULT 0 AFTER unit_of_measurement");
        echo "✓ purchase_price column added successfully\n";
    } else {
        echo "✓ purchase_price column already exists\n";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>