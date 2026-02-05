<?php
/**
 * Response Helper Class
 * Standardized API response format
 */

class ResponseHelper
{

    /**
     * Send successful response
     * @param array $data Response data
     * @param string $message Success message
     * @param int $status HTTP status code
     */
    public static function success($data = [], $message = 'Success', $status = 200)
    {
        http_response_code($status);
        echo json_encode([
            'success' => true,
            'message' => $message,
            'data' => $data
        ]);
        exit;
    }

    /**
     * Send error response
     * @param string $message Error message
     * @param array $errors Detailed errors
     * @param int $status HTTP status code
     */
    public static function error($message = 'Error', $errors = [], $status = 400)
    {
        http_response_code($status);

        // Determine debug mode: APP_ENV=development OR query param debug=1 OR X-Debug header present
        $isDebug = (defined('APP_ENV') && APP_ENV === 'development')
            || (isset($_GET['debug']) && ($_GET['debug'] === '1' || $_GET['debug'] === 'true'))
            || (!empty($_SERVER['HTTP_X_DEBUG']) && in_array(strtolower($_SERVER['HTTP_X_DEBUG']), ['1', 'true', 'yes']));

        $response = [
            'success' => false,
            'message' => $message,
            'errors' => $errors
        ];

        // If debug requested, attempt to attach recent server log lines (safe, optional)
        if ($isDebug) {
            $logFile = dirname(__DIR__, 1) . '/logs/error.log';
            $debugLog = null;
            if (file_exists($logFile) && is_readable($logFile)) {
                $lines = @file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
                if (is_array($lines)) {
                    $debugLog = array_slice($lines, -30);
                }
            }
            if ($debugLog !== null) {
                $response['debug_log'] = $debugLog;
            }

            // If errors contains structured debug info, include it under 'debug' key
            if (isset($errors['debug'])) {
                $response['debug'] = $errors['debug'];
            }
        }

        echo json_encode($response);
        exit;
    }

    /**
     * Paginated response
     * @param array $data Data items
     * @param int $total Total records
     * @param int $page Current page
     * @param int $per_page Records per page
     */
    public static function paginated($data = [], $total = 0, $page = 1, $per_page = 20)
    {
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'data' => $data,
            'pagination' => [
                'total' => $total,
                'page' => $page,
                'per_page' => $per_page,
                'total_pages' => ceil($total / $per_page)
            ]
        ]);
        exit;
    }
}
?>