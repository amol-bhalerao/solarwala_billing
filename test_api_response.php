<?php
// REMOVED: diagnostic file removed for production deployment.
http_response_code(410);
echo 'Removed - diagnostic file';
exit;

$db_handler = new Database();
$db = $db_handler->connect();

$admin_id = 2; // Assuming admin_id is 2

echo "=== ITEM API RESPONSE ===\n";
$itemModel = new Item();
$itemResult = $itemModel->getAll($admin_id, 1, 20);
echo json_encode($itemResult, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n\n";

echo "=== CUSTOMER API RESPONSE ===\n";
$customerModel = new Customer();
$customerResult = $customerModel->getAll($admin_id, 1, 20);
echo json_encode($customerResult, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
?>