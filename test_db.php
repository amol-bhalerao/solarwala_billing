<?php
// REMOVED: diagnostic file removed for production deployment.
http_response_code(410);
echo 'Removed - diagnostic file';
exit;


    // Check items table
    $stmt = $db->query('DESC items');
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "Items table structure:\n";
    foreach ($columns as $col) {
        echo "  - " . $col['Field'] . " (" . $col['Type'] . ")\n";
    }

    // Try to select from items
    $test = $db->query('SELECT id, item_name, item_type FROM items LIMIT 1');
    echo "\nSelect from items successful\n";

    // Check admin users
    $stmt = $db->query('SELECT id, username, email FROM admin_users LIMIT 1');
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($result) {
        echo "Found admin user: " . json_encode($result) . "\n";
    } else {
        echo "No admin users found\n";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString();
}
?>