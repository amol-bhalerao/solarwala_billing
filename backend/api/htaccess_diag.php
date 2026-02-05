<?php
// REMOVED: diagnostic file removed for production deployment.
http_response_code(410);
echo json_encode(['success' => false, 'message' => 'Removed - diagnostic file'], JSON_PRETTY_PRINT);
exit;

$resp = ['time' => date('c'), 'steps' => []];

$htpath = __DIR__ . '/.htaccess';
$resp['steps']['htaccess_exists'] = file_exists($htpath);
if ($resp['steps']['htaccess_exists']) {
    $content = @file_get_contents($htpath);
    $resp['steps']['htaccess_length'] = $content === false ? 0 : strlen($content);
    // return a snippet only to avoid huge dumps
    $resp['steps']['htaccess_snippet'] = $content === false ? null : substr($content, 0, 2000);
}

// Build a URL pointing to test_static.html inside this script dir (should be /api/test_static.html)
$proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$scriptDir = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
$base = rtrim($proto . '://' . $host . $scriptDir, '/');
$url = $base . '/test_static.html';
$resp['steps']['probe_url'] = $url;

// Try a HEAD request (fallback to GET if HEAD unsupported)
$headers = null;
$httpCode = null;
$curlErr = null;

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HEADER, true);
curl_setopt($ch, CURLOPT_NOBODY, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);
$result = curl_exec($ch);
if ($result === false) {
    $curlErr = curl_error($ch);
} else {
    $header_size = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $header_text = substr($result, 0, $header_size);
    $lines = preg_split('/\r?\n/', trim($header_text));
    $headers = [];
    foreach ($lines as $ln) {
        if (strpos($ln, ':') !== false) {
            [$k, $v] = array_map('trim', explode(':', $ln, 2));
            $headers[$k] = $v;
        }
    }
}
curl_close($ch);

$resp['steps']['probe_http_code'] = $httpCode;
$resp['steps']['probe_error'] = $curlErr;
$resp['steps']['probe_headers'] = $headers;

// Check if our security header exists (case-insensitive)
$expectedHeader = 'X-Content-Type-Options';
$resp['steps']['expected_header'] = $expectedHeader;
$resp['steps']['header_present'] = false;
if (is_array($headers)) {
    $lowerHeaders = array_change_key_case($headers, CASE_LOWER);
    $resp['steps']['probe_headers_canonical'] = $lowerHeaders; // helpful for debugging
    $resp['steps']['header_present'] = array_key_exists(strtolower($expectedHeader), $lowerHeaders);
}

// Also include a quick check whether the API root (e.g., /api/) returns the API root JSON
$apiRootUrl = rtrim($base, '/') . '/';
$ch2 = curl_init($apiRootUrl);
curl_setopt($ch2, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch2, CURLOPT_HEADER, false);
curl_setopt($ch2, CURLOPT_TIMEOUT, 10);
$indexBody = curl_exec($ch2);
$indexErr = null;
if ($indexBody === false) {
    $indexErr = curl_error($ch2);
    $resp['steps']['api_index_error'] = $indexErr;
} else {
    $decoded = @json_decode($indexBody, true);
    $resp['steps']['api_index_response'] = $decoded ?: $indexBody;
}
curl_close($ch2);

// Additional probes: try alternate ways of addressing the same endpoint
$probeVariants = [
    'direct' => rtrim($base, '/') . '/auth/check-admin',
    'index_pathinfo' => rtrim($base, '/') . '/index.php/auth/check-admin',
    'index_query' => rtrim($base, '/') . '/index.php?path=auth/check-admin'
];
$resp['steps']['probes'] = [];
foreach ($probeVariants as $k => $probeUrl) {
    $chp = curl_init($probeUrl);
    curl_setopt($chp, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($chp, CURLOPT_HEADER, true);
    curl_setopt($chp, CURLOPT_TIMEOUT, 10);
    $res = curl_exec($chp);
    if ($res === false) {
        $resp['steps']['probes'][$k] = ['url' => $probeUrl, 'error' => curl_error($chp)];
        curl_close($chp);
        continue;
    }
    $hsize = curl_getinfo($chp, CURLINFO_HEADER_SIZE);
    $status = curl_getinfo($chp, CURLINFO_HTTP_CODE);
    $header_text = substr($res, 0, $hsize);
    $body_text = substr($res, $hsize);
    // short body
    $body_short = strlen($body_text) > 1000 ? substr($body_text, 0, 1000) . '...[truncated]' : $body_text;
    $hdrs = [];
    foreach (preg_split('/\r?\n/', trim($header_text)) as $ln) {
        if (strpos($ln, ':') !== false) {
            [$kk, $vv] = array_map('trim', explode(':', $ln, 2));
            $hdrs[$kk] = $vv;
        }
    }
    $resp['steps']['probes'][$k] = ['url' => $probeUrl, 'status' => $status, 'headers' => $hdrs, 'body' => $body_short];
    curl_close($chp);
}

echo json_encode($resp, JSON_PRETTY_PRINT);
exit;
