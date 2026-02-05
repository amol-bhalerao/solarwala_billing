<?php
/**
 * Admin Session Model
 * Manages authentication tokens and sessions
 */

class AdminSession
{
    private $db;
    private $table = 'admin_sessions';

    public function __construct()
    {
        $db_handler = new Database();
        $this->db = $db_handler->connect();
    }

    /**
     * Create new session token
     */
    public function createSession($admin_id, $ip_address, $user_agent)
    {
        try {
            // Invalidate previous sessions
            $this->invalidatePreviousSessions($admin_id);

            // Generate token
            $token = bin2hex(random_bytes(16));

            // Set expiry (24 hours)
            $expires_at = date('Y-m-d H:i:s', strtotime('+24 hours'));

            $query = "INSERT INTO {$this->table} 
                     (admin_id, token, ip_address, user_agent, expires_at, is_active) 
                     VALUES (:admin_id, :token, :ip_address, :user_agent, :expires_at, TRUE)";

            $stmt = $this->db->prepare($query);

            $stmt->bindParam(':admin_id', $admin_id);
            $stmt->bindParam(':token', $token);
            $stmt->bindParam(':ip_address', $ip_address);
            $stmt->bindParam(':user_agent', $user_agent);
            $stmt->bindParam(':expires_at', $expires_at);

            if ($stmt->execute()) {
                return [
                    'token' => $token,
                    'expires_at' => $expires_at,
                    'admin_id' => $admin_id
                ];
            }

            // Log an unexpected failure to execute
            $errorInfo = $stmt->errorInfo();
            $msg = "[admin_session] Failed to execute insert: " . json_encode($errorInfo) . "\n";
            error_log($msg, 3, dirname(__DIR__) . '/logs/error.log');

            return false;

        } catch (Exception $e) {
            // Log exception details for investigation
            $msg = "[admin_session] Exception creating session: " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine() . "\n" . $e->getTraceAsString() . "\n";
            error_log($msg, 3, dirname(__DIR__) . '/logs/error.log');
            return false;
        }
    }

    /**
     * Invalidate previous sessions
     */
    public function invalidatePreviousSessions($admin_id)
    {
        $query = "UPDATE {$this->table} SET is_active = FALSE WHERE admin_id = :admin_id AND is_active = TRUE";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':admin_id', $admin_id);
        return $stmt->execute();
    }

    /**
     * Get session by token
     */
    public function getByToken($token)
    {
        $query = "SELECT * FROM {$this->table} 
                 WHERE token = :token AND is_active = TRUE AND expires_at > NOW()";

        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':token', $token);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Logout (invalidate token)
     */
    public function logout($token)
    {
        $query = "UPDATE {$this->table} SET is_active = FALSE WHERE token = :token";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':token', $token);
        return $stmt->execute();
    }

    /**
     * Clean expired sessions
     */
    public function cleanExpiredSessions()
    {
        $query = "DELETE FROM {$this->table} WHERE expires_at < NOW()";
        return $this->db->query($query);
    }
}
?>