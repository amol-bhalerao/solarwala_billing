<?php
/**
 * Admin User Model
 * Handles admin user operations
 */

class AdminUser {
    private $db;
    private $table = 'admin_users';
    
    public function __construct() {
        $db_handler = new Database();
        $this->db = $db_handler->connect();
    }
    
    /**
     * Get user by ID
     */
    public function getById($id) {
        $query = "SELECT id, username, email, first_name, last_name, mobile, is_active, 
                         created_at, updated_at, last_login 
                  FROM {$this->table} 
                  WHERE id = :id";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get user by username
     */
    public function getByUsername($username) {
        $query = "SELECT id, username, email, password, first_name, last_name, mobile, is_active, 
                         created_at, updated_at, last_login 
                  FROM {$this->table} 
                  WHERE username = :username";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':username', $username);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get user by email
     */
    public function getByEmail($email) {
        $query = "SELECT id, username, email, password, first_name, last_name, mobile, is_active 
                  FROM {$this->table} 
                  WHERE email = :email";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Check if admin exists
     */
    public function adminExists() {
        $query = "SELECT COUNT(*) as count FROM {$this->table}";
        $stmt = $this->db->query($query);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['count'] > 0;
    }
    
    /**
     * Create new admin user (signup)
     */
    public function create($data) {
        $query = "INSERT INTO {$this->table} 
                 (username, email, password, first_name, last_name, mobile, is_active) 
                 VALUES (:username, :email, :password, :first_name, :last_name, :mobile, TRUE)";
        
        $stmt = $this->db->prepare($query);
        
        // Hash password
        $hashed_password = password_hash($data['password'], PASSWORD_BCRYPT, ['cost' => 10]);
        
        $stmt->bindParam(':username', $data['username']);
        $stmt->bindParam(':email', $data['email']);
        $stmt->bindParam(':password', $hashed_password);
        $stmt->bindParam(':first_name', $data['first_name']);
        $stmt->bindParam(':last_name', $data['last_name']);
        $stmt->bindParam(':mobile', $data['mobile']);
        
        if ($stmt->execute()) {
            return $this->db->lastInsertId();
        }
        
        return false;
    }
    
    /**
     * Update user profile
     */
    public function updateProfile($id, $data) {
        $query = "UPDATE {$this->table} 
                 SET first_name = :first_name, 
                     last_name = :last_name, 
                     mobile = :mobile, 
                     email = :email,
                     updated_at = NOW()
                 WHERE id = :id";
        
        $stmt = $this->db->prepare($query);
        
        $stmt->bindParam(':id', $id);
        $stmt->bindParam(':first_name', $data['first_name']);
        $stmt->bindParam(':last_name', $data['last_name']);
        $stmt->bindParam(':mobile', $data['mobile']);
        $stmt->bindParam(':email', $data['email']);
        
        return $stmt->execute();
    }
    
    /**
     * Change password
     */
    public function changePassword($id, $new_password) {
        $query = "UPDATE {$this->table} 
                 SET password = :password, updated_at = NOW()
                 WHERE id = :id";
        
        $stmt = $this->db->prepare($query);
        
        $hashed_password = password_hash($new_password, PASSWORD_BCRYPT, ['cost' => 10]);
        
        $stmt->bindParam(':id', $id);
        $stmt->bindParam(':password', $hashed_password);
        
        return $stmt->execute();
    }
    
    /**
     * Verify password
     */
    public function verifyPassword($hashed_password, $plain_password) {
        return password_verify($plain_password, $hashed_password);
    }
    
    /**
     * Update last login
     */
    public function updateLastLogin($id) {
        $query = "UPDATE {$this->table} SET last_login = NOW() WHERE id = :id";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':id', $id);
        return $stmt->execute();
    }
}
?>
