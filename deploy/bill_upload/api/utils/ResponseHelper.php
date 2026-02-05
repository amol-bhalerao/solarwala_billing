<?php
/**
 * Response Helper Class
 * Standardized API response format
 */

class ResponseHelper {
    
    /**
     * Send successful response
     * @param array $data Response data
     * @param string $message Success message
     * @param int $status HTTP status code
     */
    public static function success($data = [], $message = 'Success', $status = 200) {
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
    public static function error($message = 'Error', $errors = [], $status = 400) {
        http_response_code($status);
        echo json_encode([
            'success' => false,
            'message' => $message,
            'errors' => $errors
        ]);
        exit;
    }
    
    /**
     * Paginated response
     * @param array $data Data items
     * @param int $total Total records
     * @param int $page Current page
     * @param int $per_page Records per page
     */
    public static function paginated($data = [], $total = 0, $page = 1, $per_page = 20) {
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
