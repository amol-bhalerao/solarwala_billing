<?php
// REMOVED: diagnostic file removed for production deployment.
http_response_code(410);
echo 'Removed - diagnostic file';
exit;


try {
    $db_handler = new Database();
    $db = $db_handler->connect();

    // Create AdminUser instance
    $adminUser = new AdminUser();

    // Try to get the admin user by email
    $user = $adminUser->getByEmail('admin@navepavtibook.com');

    if ($user) {
        echo "Admin user found:\n";
        echo json_encode($user, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";

        // Test password verification
        $password = 'Admin@123';
        $is_valid = $adminUser->verifyPassword($user['password'], $password);
        echo "\nPassword verification: " . ($is_valid ? "PASS" : "FAIL") . "\n";
    } else {
        echo "Admin user not found\n";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString();
}
?>