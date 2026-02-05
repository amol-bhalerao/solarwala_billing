<?php
/**
 * Reset admin user for development
 */

require_once dirname(__FILE__) . '/config/config.php';

try {
    $db_handler = new Database();
    $db = $db_handler->connect();

    // Delete existing admin user
    $query = "DELETE FROM admin_users";
    $stmt = $db->prepare($query);
    $stmt->execute();

    echo "Admin users cleared successfully\n";

    // Delete admin sessions
    $query = "DELETE FROM admin_sessions";
    $stmt = $db->prepare($query);
    $stmt->execute();

    echo "Admin sessions cleared successfully\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>