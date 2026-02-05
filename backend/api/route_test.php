<?php
// REMOVED: diagnostic file removed for production deployment.
http_response_code(410);
echo json_encode(['success' => false, 'message' => 'Removed - diagnostic file'], JSON_PRETTY_PRINT);
exit;

$out = [
    'uri' => $_SERVER['REQUEST_URI'] ?? null,
    'path_info' => $_SERVER['PATH_INFO'] ?? null,
    'script_name' => $_SERVER['SCRIPT_NAME'] ?? null,
    'query' => $_SERVER['QUERY_STRING'] ?? null,
    'method' => $_SERVER['REQUEST_METHOD'] ?? null,
    'headers' => get_req_headers(),
];
echo json_encode($out, JSON_PRETTY_PRINT);
