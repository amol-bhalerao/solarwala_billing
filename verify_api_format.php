<?php
require 'backend/config/config.php';
require 'backend/config/Database.php';
require 'backend/models/Item.php';
require 'backend/models/Customer.php';
require 'backend/utils/ResponseHelper.php';

// Simulate the API response for items
$admin_id = 2;
$itemModel = new Item();
$result = $itemModel->getAll($admin_id, 1, 20);

// This is what ResponseHelper::paginated() returns
$response = [
    'success' => true,
    'data' => $result['items'],
    'pagination' => [
        'total' => $result['total'],
        'page' => 1,
        'per_page' => 20,
        'total_pages' => ceil($result['total'] / 20)
    ]
];

echo "API Response Structure:\n";
echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n\n";

echo "Frontend expects: response.data?.items || response.data\n";
echo "Frontend will get: " . count($response['data']) . " items\n";
?>