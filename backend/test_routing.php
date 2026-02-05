<?php
// REMOVED: diagnostic file removed for production deployment.
http_response_code(410);
echo 'Removed - diagnostic file';
exit;

$test_paths = [
    '/api/customer',           // Should be: controller=customer, action=index
    '/api/customer/1',         // Should be: controller=customer, action=index, id=1
    '/api/customer/search',    // Should be: controller=customer, action=search
    '/api/item',               // Should be: controller=item, action=index
    '/api/item/1',             // Should be: controller=item, action=index, id=1
    '/api/item/search',        // Should be: controller=item, action=search
];

echo "<h2>API Route Parsing Test</h2>";
echo "<table border='1' cellpadding='10'>";
echo "<tr><th>Path</th><th>Controller</th><th>Action</th><th>ID</th><th>Method</th></tr>";

foreach ($test_paths as $request_uri) {
    $base_path = '/api/';
    $path = str_replace($base_path, '', $request_uri);
    $segments = array_values(array_filter(explode('/', $path)));

    $controller = $segments[0] ?? null;
    $action = isset($segments[1]) ? $segments[1] : 'index';
    $id = isset($segments[2]) ? $segments[2] : null;

    // Check if second segment is numeric (ID) or action
    if (isset($segments[1]) && is_numeric($segments[1])) {
        $action = 'index';
        $id = $segments[1];
    }

    // Build method names for each HTTP verb
    $get_method = ($id) ? 'getById' : ('get' . ucfirst($action));
    $post_method = 'postIndex';
    $put_method = ($id) ? 'putById' : ('put' . ucfirst($action));
    $delete_method = ($id) ? 'deleteById' : ('delete' . ucfirst($action));

    echo "<tr>";
    echo "<td><strong>$request_uri</strong></td>";
    echo "<td>$controller</td>";
    echo "<td>$action</td>";
    echo "<td>" . ($id ? $id : '-') . "</td>";
    echo "<td>GET: $get_method | POST: $post_method | PUT: $put_method | DELETE: $delete_method</td>";
    echo "</tr>";
}

echo "</table>";

echo "<h2>Actual Method Names Used</h2>";
echo "<pre>";
echo "When request: GET /api/customer/1\n";
echo "- method = 'GET'\n";
echo "- segments = ['customer', '1']\n";
echo "- controller = 'customer'\n";
echo "- segments[1] = '1' (is_numeric = true)\n";
echo "- action = 'index', id = '1'\n";
echo "- method_name = strtolower('GET') . 'ById' = 'getById'\n";
echo "- Expected: CustomerController->getById(1)\n";
echo "</pre>";
?>