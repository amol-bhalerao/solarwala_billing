<?php
/**
 * Authentication Middleware
 * Handles token validation for protected routes
 */

class AuthMiddleware
{
    private $db;
    private $admin_id;
    private $token;

    public function __construct()
    {
        $db_handler = new Database();
        $this->db = $db_handler->connect();
    }

    /**
     * Validate authentication token
     * @return boolean
     */
    public function validateToken()
    {
        try {
            // Get token from Authorization header
            // Try multiple ways to get headers since getallheaders() might not be available
            $token = null;

            // Method 1: getallheaders() if available
            if (function_exists('getallheaders')) {
                $headers = getallheaders();
                if (isset($headers['Authorization'])) {
                    $auth_header = $headers['Authorization'];
                } elseif (isset($headers['authorization'])) {
                    $auth_header = $headers['authorization'];
                }
            }

            // Method 2: Check $_SERVER for Authorization header
            if (!isset($auth_header) && isset($_SERVER['HTTP_AUTHORIZATION'])) {
                $auth_header = $_SERVER['HTTP_AUTHORIZATION'];
            }

            // Method 3: Check for Bearer token in HTTP_AUTHORIZATION
            if (!isset($auth_header)) {
                http_response_code(401);
                throw new Exception('Missing authorization token');
            }

            // Extract token from Bearer scheme
            if (strpos($auth_header, 'Bearer ') !== 0) {
                http_response_code(401);
                throw new Exception('Invalid authorization header format');
            }

            $this->token = substr($auth_header, 7); // Remove 'Bearer ' prefix

            // Verify token in database
            $query = "SELECT s.admin_id, a.id, a.username, a.email 
                     FROM admin_sessions s 
                     JOIN admin_users a ON s.admin_id = a.id
                     WHERE s.token = :token 
                     AND s.is_active = TRUE 
                     AND s.expires_at > NOW()
                     AND a.is_active = TRUE";

            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':token', $this->token);
            $stmt->execute();

            $result = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$result) {
                http_response_code(401);
                throw new Exception('Invalid or expired token');
            }

            // Update last activity
            $update_query = "UPDATE admin_sessions SET last_activity = NOW() WHERE token = :token";
            $update_stmt = $this->db->prepare($update_query);
            $update_stmt->bindParam(':token', $this->token);
            $update_stmt->execute();

            // Store admin info in global context
            $GLOBALS['admin_id'] = $result['admin_id'];
            $GLOBALS['admin_user'] = $result;

            $this->admin_id = $result['admin_id'];

            return true;

        } catch (Exception $e) {
            http_response_code(401);
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
            exit;
        }
    }

    /**
     * Get current admin ID
     */
    public function getAdminId()
    {
        return $this->admin_id;
    }

    /**
     * Get current admin details
     */
    public function getAdminUser()
    {
        return $GLOBALS['admin_user'] ?? null;
    }
}
?>