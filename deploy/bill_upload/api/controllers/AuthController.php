<?php
/**
 * Authentication Controller
 * Handles login, signup, and logout operations
 */

class AuthController
{
    private $admin_user;
    private $admin_session;

    public function __construct()
    {
        $this->admin_user = new AdminUser();
        $this->admin_session = new AdminSession();
    }

    /**
     * POST /api/auth/signup
     * One-time admin signup
     */
    public function postSignup()
    {
        try {
            // Check if admin already exists
            if ($this->admin_user->adminExists()) {
                ResponseHelper::error('Admin user already exists', [], 403);
            }

            // Get input data
            $data = ValidationHelper::getInputData();

            // Validate required fields
            $required = ['username', 'email', 'password', 'confirm_password', 'first_name', 'last_name'];
            $errors = ValidationHelper::validateRequired($data, $required);

            if (!empty($errors)) {
                ResponseHelper::error('Validation failed', $errors, 400);
            }

            // Validate email
            if (!ValidationHelper::validateEmail($data['email'])) {
                ResponseHelper::error('Invalid email format', ['email' => 'Invalid email format'], 400);
            }

            // Validate password
            if (!ValidationHelper::validatePassword($data['password'])) {
                ResponseHelper::error(
                    'Password must be at least 8 characters with uppercase, lowercase, and number',
                    ['password' => 'Invalid password format'],
                    400
                );
            }

            // Check password match
            if ($data['password'] !== $data['confirm_password']) {
                ResponseHelper::error('Passwords do not match', ['confirm_password' => 'Passwords do not match'], 400);
            }

            // Check username uniqueness
            if ($this->admin_user->getByUsername($data['username'])) {
                ResponseHelper::error('Username already exists', ['username' => 'Username already exists'], 400);
            }

            // Check email uniqueness
            if ($this->admin_user->getByEmail($data['email'])) {
                ResponseHelper::error('Email already exists', ['email' => 'Email already exists'], 400);
            }

            // Create admin user
            $admin_id = $this->admin_user->create($data);

            if (!$admin_id) {
                ResponseHelper::error('Failed to create admin user', [], 500);
            }

            ResponseHelper::success(['admin_id' => $admin_id], 'Admin user created successfully. Please login.', 201);

        } catch (Exception $e) {
            ResponseHelper::error('Error during signup: ' . $e->getMessage(), [], 500);
        }
    }

    /**
     * POST /api/auth/login
     * Admin login - accepts either username or email
     */
    public function postLogin()
    {
        try {
            $data = ValidationHelper::getInputData();

            // Validate that password is provided
            if (empty($data['password'])) {
                ResponseHelper::error('Validation failed', ['password' => 'Password is required'], 400);
            }

            // Accept either username or email
            if (empty($data['username']) && empty($data['email'])) {
                ResponseHelper::error('Validation failed', ['username' => 'Username or email is required'], 400);
            }

            // Get user by username or email
            $user = null;
            if (!empty($data['username'])) {
                $user = $this->admin_user->getByUsername($data['username']);
            } elseif (!empty($data['email'])) {
                $user = $this->admin_user->getByEmail($data['email']);
            }

            if (!$user || !$this->admin_user->verifyPassword($user['password'], $data['password'])) {
                ResponseHelper::error('Invalid credentials', [], 401);
            }

            if (!$user['is_active']) {
                ResponseHelper::error('User account is inactive', [], 403);
            }

            // Update last login
            $this->admin_user->updateLastLogin($user['id']);

            // Create session
            $ip_address = $_SERVER['REMOTE_ADDR'];
            $user_agent = $_SERVER['HTTP_USER_AGENT'];

            $session = $this->admin_session->createSession($user['id'], $ip_address, $user_agent);

            if (!$session) {
                ResponseHelper::error('Failed to create session', [], 500);
            }

            ResponseHelper::success([
                'token' => $session['token'],
                'admin' => [
                    'id' => $user['id'],
                    'username' => $user['username'],
                    'email' => $user['email'],
                    'first_name' => $user['first_name'],
                    'last_name' => $user['last_name'],
                    'mobile' => $user['mobile']
                ]
            ], 'Login successful', 200);

        } catch (Exception $e) {
            ResponseHelper::error('Login error: ' . $e->getMessage(), [], 500);
        }
    }

    /**
     * POST /api/auth/logout
     * Admin logout
     */
    public function postLogout()
    {
        try {
            $data = ValidationHelper::getInputData();

            if (!isset($data['token'])) {
                ResponseHelper::error('Token is required', [], 400);
            }

            $this->admin_session->logout($data['token']);

            ResponseHelper::success([], 'Logout successful', 200);

        } catch (Exception $e) {
            ResponseHelper::error('Logout error: ' . $e->getMessage(), [], 500);
        }
    }

    /**
     * GET /api/auth/profile
     * Get current user profile (requires authentication)
     */
    public function getProfile()
    {
        try {
            $admin_id = $GLOBALS['admin_id'] ?? null;

            if (!$admin_id) {
                ResponseHelper::error('Unauthorized', [], 401);
            }

            $user = $this->admin_user->getById($admin_id);

            if (!$user) {
                ResponseHelper::error('User not found', [], 404);
            }

            ResponseHelper::success($user, 'Profile retrieved successfully', 200);

        } catch (Exception $e) {
            ResponseHelper::error('Error: ' . $e->getMessage(), [], 500);
        }
    }

    /**
     * PUT /api/auth/profile
     * Update user profile
     */
    public function putProfile()
    {
        try {
            $admin_id = $GLOBALS['admin_id'] ?? null;

            if (!$admin_id) {
                ResponseHelper::error('Unauthorized', [], 401);
            }

            $data = ValidationHelper::getInputData();

            // Validate required fields
            $errors = ValidationHelper::validateRequired($data, ['first_name', 'last_name', 'email', 'mobile']);
            if (!empty($errors)) {
                ResponseHelper::error('Validation failed', $errors, 400);
            }

            // Validate email
            if (!ValidationHelper::validateEmail($data['email'])) {
                ResponseHelper::error('Invalid email format', ['email' => 'Invalid email'], 400);
            }

            // Update profile
            if ($this->admin_user->updateProfile($admin_id, $data)) {
                $user = $this->admin_user->getById($admin_id);
                ResponseHelper::success($user, 'Profile updated successfully', 200);
            } else {
                ResponseHelper::error('Failed to update profile', [], 500);
            }

        } catch (Exception $e) {
            ResponseHelper::error('Error: ' . $e->getMessage(), [], 500);
        }
    }

    /**
     * POST /api/auth/change-password
     * Change password
     */
    public function postChangePassword()
    {
        try {
            $admin_id = $GLOBALS['admin_id'] ?? null;

            if (!$admin_id) {
                ResponseHelper::error('Unauthorized', [], 401);
            }

            $data = ValidationHelper::getInputData();

            // Validate required fields
            $errors = ValidationHelper::validateRequired($data, ['current_password', 'new_password', 'confirm_password']);
            if (!empty($errors)) {
                ResponseHelper::error('Validation failed', $errors, 400);
            }

            // Get user
            $user = $this->admin_user->getById($admin_id);

            // Verify current password
            if (!$this->admin_user->verifyPassword($user['password'], $data['current_password'])) {
                ResponseHelper::error('Current password is incorrect', ['current_password' => 'Incorrect'], 400);
            }

            // Validate new password
            if (!ValidationHelper::validatePassword($data['new_password'])) {
                ResponseHelper::error(
                    'Password must be at least 8 characters with uppercase, lowercase, and number',
                    ['new_password' => 'Invalid format'],
                    400
                );
            }

            // Check match
            if ($data['new_password'] !== $data['confirm_password']) {
                ResponseHelper::error('Passwords do not match', ['confirm_password' => 'Do not match'], 400);
            }

            // Change password
            if ($this->admin_user->changePassword($admin_id, $data['new_password'])) {
                ResponseHelper::success([], 'Password changed successfully', 200);
            } else {
                ResponseHelper::error('Failed to change password', [], 500);
            }

        } catch (Exception $e) {
            ResponseHelper::error('Error: ' . $e->getMessage(), [], 500);
        }
    }

    /**
     * GET /api/auth/check-admin
     * Check if admin exists (for signup page)
     */
    public function getCheckAdmin()
    {
        try {
            $exists = $this->admin_user->adminExists();
            ResponseHelper::success(['admin_exists' => $exists], 'Check complete', 200);
        } catch (Exception $e) {
            ResponseHelper::error('Error: ' . $e->getMessage(), [], 500);
        }
    }
}
?>