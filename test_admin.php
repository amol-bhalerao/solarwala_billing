<?php
// REMOVED: diagnostic file removed for production deployment.
http_response_code(410);
echo 'Removed - diagnostic file';
exit;


// Check admin users table
echo "=== Admin Users ===\n";
$stmt = $db->query('SELECT id, username, email, is_active FROM admin_users');
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($users) {
    foreach ($users as $user) {
        echo "ID: {$user['id']}, Email: {$user['email']}, Active: {$user['is_active']}\n";
    }
} else {
    echo "No admin users found\n";
}

// Check if we can select the password field
echo "\n=== User with Password ===\n";
$stmt = $db->query('SELECT id, email, password FROM admin_users WHERE email = "admin@navepavtibook.com" LIMIT 1');
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if ($user) {
    echo "User: {$user['email']}\n";
    echo "Password hash (first 20 chars): " . substr($user['password'], 0, 20) . "...\n";

    // Try password_verify
    $password = 'Admin@123';
    $result = password_verify($password, $user['password']);
    echo "Password verify result: " . ($result ? 'TRUE' : 'FALSE') . "\n";
} else {
    echo "No user found\n";
}
?>