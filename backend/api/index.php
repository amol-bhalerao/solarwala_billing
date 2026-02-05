<?php
/**
 * NaVe Pavtibook - API Router
 * Main entry point for all API requests
 */

// Load configuration from one of the common locations to support different deployment layouts
$configCandidates = [
    dirname(__DIR__) . '/config/config.php',      // expected when backend root is parent of api (backend/config/config.php)
    __DIR__ . '/config/config.php',               // when backend is placed inside api (api/config/config.php)
    dirname(__DIR__, 2) . '/config/config.php'    // additional fallback (two levels up)
];
$configFound = false;
foreach ($configCandidates as $candidate) {
    if ($candidate && file_exists($candidate)) {
        require_once $candidate;
        $configFound = true;
        break;
    }
}
if (!$configFound) {
    // Log and return an informative error so hoster logs capture the issue
    $msg = 'Configuration file not found. Checked: ' . implode(', ', $configCandidates);
    error_log('[startup] ' . $msg);
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Server misconfiguration', 'details' => (defined('APP_ENV') && APP_ENV === 'development') ? $msg : 'Internal Server Error']);
    exit;
}

// Get request method and path
$method = $_SERVER['REQUEST_METHOD'];
// Allow HTTP method override via common headers or query param (helps environments that block PUT/PATCH)
// Priority: X-HTTP-Method-Override header, or _method query parameter
try {
    $headers = function_exists('getallheaders') ? getallheaders() : [];
    $headersLower = array_change_key_case($headers, CASE_LOWER);
    if (isset($headersLower['x-http-method-override'])) {
        $override = strtoupper($headersLower['x-http-method-override']);
        if (in_array($override, ['PUT','PATCH','DELETE'])) {
            $method = $override;
            error_log("[routing] Method overridden by X-HTTP-Method-Override: $override");
        }
    } elseif (isset($_GET['_method'])) {
        $override = strtoupper($_GET['_method']);
        if (in_array($override, ['PUT','PATCH','DELETE'])) {
            $method = $override;
            error_log("[routing] Method overridden by _method query param: $override");
        }
    }
} catch (Throwable $t) {
    // ignore method override errors
}
// Prefer explicit 'path' query parameter to support hosts without .htaccess
if (isset($_GET['path']) && strlen(trim($_GET['path'])) > 0) {
    $path = trim($_GET['path'], '/');
} else {
    $request_path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

    // Determine base path dynamically based on script location to support sub-folder deployment
    $script_dir = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
    $base_path = $script_dir === '' ? '/' : $script_dir . '/';
    if (strpos($request_path, $base_path) === 0) {
        // remove base_path prefix
        $path = substr($request_path, strlen($base_path));
    } else {
        // fallback: trim leading slash
        $path = ltrim($request_path, '/');
    }

    // Support PATH_INFO forms where the URL may include 'index.php' as the first segment
    $segments_tmp = array_values(array_filter(explode('/', $path)));
    if (isset($segments_tmp[0]) && $segments_tmp[0] === 'index.php') {
        array_shift($segments_tmp);
        $path = implode('/', $segments_tmp);
    }
}

// Final segments to route
$segments = array_values(array_filter(explode('/', $path)));

// Support PATH_INFO forms where the URL may include 'index.php' as the first segment
// e.g., /api/index.php/auth/check-admin should be treated as /api/auth/check-admin
if (isset($segments[0]) && $segments[0] === 'index.php') {
    array_shift($segments);
    $segments = array_values($segments);
}

// Route mapping
try {
    if (empty($segments)) {
        // Friendly API root response (helps health checks and avoids hard 400 errors)
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'message' => 'NaVe Pavtibook API',
            'routes' => ['/auth/login', '/auth/check-admin']
        ]);
        exit;
    }

    $controller = $segments[0];
    $action = isset($segments[1]) ? $segments[1] : 'index';
    $id = isset($segments[2]) ? $segments[2] : null;

    // Check if second segment is numeric (ID) or action
    if (isset($segments[1]) && is_numeric($segments[1])) {
        $action = 'index';
        $id = $segments[1];
    }

    // Convert action name from kebab-case to camelCase (check-admin -> checkAdmin)
    $action = implode('', array_map('ucfirst', explode('-', $action)));
    $action = lcfirst($action); // Ensure first letter is lowercase

    // Convert controller name to class format (auth -> AuthController)
    $controller_class = ucfirst($controller) . 'Controller';

    if (!class_exists($controller_class)) {
        // Attempt to load controller from common locations (supports different deployment layouts)
        $controllerFound = false;
        $candidateControllerPaths = [
            __DIR__ . '/controllers/' . $controller_class . '.php',
            dirname(__DIR__) . '/controllers/' . $controller_class . '.php',
            dirname(__DIR__, 2) . '/controllers/' . $controller_class . '.php'
        ];

        foreach ($candidateControllerPaths as $cp) {
            if (file_exists($cp)) {
                require_once $cp;
                if (class_exists($controller_class)) {
                    $controllerFound = true;
                    break;
                }
            }
        }

        if (!$controllerFound) {
            // Log attempted controller paths to help debugging
            $logMessage = "[routing] Controller not found: $controller_class. Tried: " . implode(', ', $candidateControllerPaths) . "\n";
            $logFile = dirname(__DIR__, 1) . '/logs/error.log';
            if (is_writable(dirname($logFile)) || (file_exists($logFile) && is_writable($logFile))) {
                error_log($logMessage, 3, $logFile);
            } else {
                error_log($logMessage);
            }

            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Controller not found']);
            exit;
        }
    }

    // Instantiate controller
    $controller_instance = new $controller_class();

    // Check if authentication is required
    $auth_required = true;
    $public_routes = ['auth'];

    // List of auth endpoints that don't require authentication
    $public_auth_actions = ['signup', 'login', 'logout', 'check-admin'];

    if (!in_array($controller, $public_routes)) {
        // Non-auth controllers always require authentication
        $auth = new AuthMiddleware();
        $auth->validateToken();
    } elseif (in_array($controller, $public_routes) && !in_array($action, $public_auth_actions)) {
        // Auth controller actions not in public list require authentication
        $auth = new AuthMiddleware();
        $auth->validateToken();
    }

    // Check if method exists
    // If we have an ID, use method with 'ById' suffix (get+ById, put+ById, delete+ById)
    // Otherwise use the standard action-based method
    if ($id) {
        $method_name = strtolower($method) . 'ById';
    } else {
        $method_name = strtolower($method) . ucfirst($action);
    }

    if (!method_exists($controller_instance, $method_name)) {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
        exit;
    }

    // Call the appropriate method
    if ($id) {
        $controller_instance->$method_name($id);
    } else {
        $controller_instance->$method_name();
    }

} catch (Exception $e) {
    // Log full exception details for debugging
    $logMessage = "[api] Exception: " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine() . "\n" . $e->getTraceAsString() . "\n";
    // Use configured error log path if available
    $logFile = dirname(__DIR__, 1) . '/logs/error.log';
    if (is_writable(dirname($logFile)) || (file_exists($logFile) && is_writable($logFile))) {
        error_log($logMessage, 3, $logFile);
    } else {
        // fallback to PHP error log
        error_log($logMessage);
    }

    // Return minimal response to client
    http_response_code(500);
    $resp = [
        'success' => false,
        'message' => 'Internal Server Error'
    ];
    // If developer mode explicitly enabled, include message for debugging
    if (defined('APP_ENV') && APP_ENV === 'development') {
        $resp['error'] = $e->getMessage();
    }

    // Add a short debug header (safe truncated message)
    header('X-Debug-Error: ' . substr($e->getMessage(), 0, 150));

    echo json_encode($resp);
}
?>