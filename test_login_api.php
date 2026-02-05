<?php
// REMOVED: diagnostic file removed for production deployment.
http_response_code(410);
echo json_encode(['success' => false, 'message' => 'Removed - diagnostic file'], JSON_PRETTY_PRINT);
exit;


require 'backend/config/config.php';
require 'backend/config/Database.php';
require 'backend/models/AdminUser.php';
require 'backend/utils/ValidationHelper.php';

try {
    $data = [
        'email' => 'admin@navepavtibook.com',
        'password' => 'Admin@123'
    ];

    $adminUser = new AdminUser();

    // Get user by email
    $user = $adminUser->getByEmail($data['email']);

    if (!$user) {
        echo json_encode(['success' => false, 'message' => 'User not found']);
        exit;
    }

    // Verify password
    if (!$adminUser->verifyPassword($user['password'], $data['password'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid password']);
        exit;
    }

    if (!$user['is_active']) {
        echo json_encode(['success' => false, 'message' => 'User is inactive']);
        exit;
    }

    echo json_encode([
        'success' => true,
        'message' => 'Login successful',
        'data' => [
            'token' => 'test-token-' . time(),
            'admin' => [
                'id' => $user['id'],
                'username' => $user['username'],
                'email' => $user['email']
            ]
        ]
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>