<?php
/**
 * Business Setup Controller
 * Handles business configuration endpoints
 */

class BusinesssetupController {
    private $business_setup;
    
    public function __construct() {
        $this->business_setup = new BusinessSetup();
    }
    
    /**
     * GET /api/businesssetup
     * Get business setup for current admin
     */
    public function getIndex() {
        try {
            $admin_id = $GLOBALS['admin_id'] ?? null;
            
            if (!$admin_id) {
                ResponseHelper::error('Unauthorized', [], 401);
            }
            
            $setup = $this->business_setup->getByAdminId($admin_id);
            
            if (!$setup) {
                ResponseHelper::success(null, 'Business setup not configured yet', 200);
            }
            
            // Remove BLOB fields for response
            unset($setup['business_logo']);
            unset($setup['signature_image']);
            
            ResponseHelper::success($setup, 'Business setup retrieved', 200);
            
        } catch (Exception $e) {
            ResponseHelper::error('Error: ' . $e->getMessage(), [], 500);
        }
    }
    
    /**
     * POST /api/businesssetup
     * Create business setup
     */
    public function postIndex() {
        try {
            $admin_id = $GLOBALS['admin_id'] ?? null;
            
            if (!$admin_id) {
                ResponseHelper::error('Unauthorized', [], 401);
            }
            
            // Check if already exists
            if ($this->business_setup->exists($admin_id)) {
                ResponseHelper::error('Business setup already configured. Use PUT to update.', [], 400);
            }
            
            $data = ValidationHelper::getInputData();
            
            // Validate required fields
            $required = ['business_name', 'address_line1', 'city', 'state', 'state_code', 
                        'postal_code', 'gstin', 'email', 'contact_number', 
                        'bank_account_number', 'bank_ifsc_code', 'bank_name'];
            $errors = ValidationHelper::validateRequired($data, $required);
            
            if (!empty($errors)) {
                ResponseHelper::error('Validation failed', $errors, 400);
            }
            
            // Validate GSTIN
            if (!ValidationHelper::validateGSTIN($data['gstin'])) {
                ResponseHelper::error('Invalid GSTIN format', ['gstin' => 'Invalid GSTIN'], 400);
            }
            
            // Validate email
            if (!ValidationHelper::validateEmail($data['email'])) {
                ResponseHelper::error('Invalid email format', ['email' => 'Invalid email'], 400);
            }
            
            // Validate phone
            if (!ValidationHelper::validatePhone($data['contact_number'])) {
                ResponseHelper::error('Invalid phone format', ['contact_number' => 'Invalid phone'], 400);
            }
            
            // Validate IFSC
            if (!ValidationHelper::validateIFSC($data['bank_ifsc_code'])) {
                ResponseHelper::error('Invalid IFSC code', ['bank_ifsc_code' => 'Invalid IFSC'], 400);
            }
            
            // Create setup
            if ($this->business_setup->create($admin_id, $data)) {
                $setup = $this->business_setup->getByAdminId($admin_id);
                unset($setup['business_logo']);
                unset($setup['signature_image']);
                ResponseHelper::success($setup, 'Business setup created successfully', 201);
            } else {
                ResponseHelper::error('Failed to create business setup', [], 500);
            }
            
        } catch (Exception $e) {
            ResponseHelper::error('Error: ' . $e->getMessage(), [], 500);
        }
    }
    
    /**
     * PUT /api/businesssetup
     * Update business setup
     */
    public function putIndex() {
        try {
            $admin_id = $GLOBALS['admin_id'] ?? null;
            
            if (!$admin_id) {
                ResponseHelper::error('Unauthorized', [], 401);
            }
            
            $data = ValidationHelper::getInputData();
            
            // Basic validation for key fields if provided
            if (isset($data['gstin']) && !ValidationHelper::validateGSTIN($data['gstin'])) {
                ResponseHelper::error('Invalid GSTIN format', ['gstin' => 'Invalid GSTIN'], 400);
            }
            
            if (isset($data['email']) && !ValidationHelper::validateEmail($data['email'])) {
                ResponseHelper::error('Invalid email format', ['email' => 'Invalid email'], 400);
            }
            
            if (isset($data['contact_number']) && !ValidationHelper::validatePhone($data['contact_number'])) {
                ResponseHelper::error('Invalid phone format', ['contact_number' => 'Invalid phone'], 400);
            }
            
            if (isset($data['bank_ifsc_code']) && !ValidationHelper::validateIFSC($data['bank_ifsc_code'])) {
                ResponseHelper::error('Invalid IFSC code', ['bank_ifsc_code' => 'Invalid IFSC'], 400);
            }
            
            // Update setup
            if ($this->business_setup->update($admin_id, $data)) {
                $setup = $this->business_setup->getByAdminId($admin_id);
                unset($setup['business_logo']);
                unset($setup['signature_image']);
                ResponseHelper::success($setup, 'Business setup updated successfully', 200);
            } else {
                ResponseHelper::error('Failed to update business setup', [], 500);
            }
            
        } catch (Exception $e) {
            ResponseHelper::error('Error: ' . $e->getMessage(), [], 500);
        }
    }
    
    /**
     * POST /api/businesssetup/upload-logo
     * Upload business logo
     */
    public function postUploadLogo() {
        try {
            $admin_id = $GLOBALS['admin_id'] ?? null;
            
            if (!$admin_id) {
                ResponseHelper::error('Unauthorized', [], 401);
            }
            
            if (!isset($_FILES['logo'])) {
                ResponseHelper::error('Logo file is required', [], 400);
            }
            
            $file = $_FILES['logo'];
            
            if ($file['error'] !== UPLOAD_ERR_OK) {
                ResponseHelper::error('File upload error', ['logo' => 'Upload failed'], 400);
            }
            
            if ($file['size'] > MAX_FILE_SIZE) {
                ResponseHelper::error('File size exceeds maximum allowed', ['logo' => 'File too large'], 400);
            }
            
            if (!in_array($file['type'], ALLOWED_IMAGE_TYPES)) {
                ResponseHelper::error('Invalid file type. Only JPEG, PNG, GIF allowed', [], 400);
            }
            
            $logo_data = file_get_contents($file['tmp_name']);
            
            if ($this->business_setup->updateLogo($admin_id, $logo_data, $file['type'])) {
                ResponseHelper::success([], 'Logo uploaded successfully', 200);
            } else {
                ResponseHelper::error('Failed to upload logo', [], 500);
            }
            
        } catch (Exception $e) {
            ResponseHelper::error('Error: ' . $e->getMessage(), [], 500);
        }
    }
    
    /**
     * GET /api/businesssetup/logo
     * Get business logo
     */
    public function getLogoIndex() {
        try {
            $admin_id = $GLOBALS['admin_id'] ?? null;
            
            if (!$admin_id) {
                ResponseHelper::error('Unauthorized', [], 401);
            }
            
            $logo = $this->business_setup->getLogo($admin_id);
            
            if (!$logo || !$logo['business_logo']) {
                http_response_code(404);
                exit;
            }
            
            header('Content-Type: ' . $logo['logo_mime_type']);
            echo $logo['business_logo'];
            exit;
            
        } catch (Exception $e) {
            ResponseHelper::error('Error: ' . $e->getMessage(), [], 500);
        }
    }
    
    /**
     * POST /api/businesssetup/upload-signature
     * Upload signature image
     */
    public function postUploadSignature() {
        try {
            $admin_id = $GLOBALS['admin_id'] ?? null;
            
            if (!$admin_id) {
                ResponseHelper::error('Unauthorized', [], 401);
            }
            
            if (!isset($_FILES['signature'])) {
                ResponseHelper::error('Signature file is required', [], 400);
            }
            
            $file = $_FILES['signature'];
            
            if ($file['error'] !== UPLOAD_ERR_OK) {
                ResponseHelper::error('File upload error', ['signature' => 'Upload failed'], 400);
            }
            
            if ($file['size'] > MAX_FILE_SIZE) {
                ResponseHelper::error('File size exceeds maximum allowed', ['signature' => 'File too large'], 400);
            }
            
            if (!in_array($file['type'], ALLOWED_IMAGE_TYPES)) {
                ResponseHelper::error('Invalid file type. Only JPEG, PNG, GIF allowed', [], 400);
            }
            
            $signature_data = file_get_contents($file['tmp_name']);
            
            if ($this->business_setup->updateSignature($admin_id, $signature_data, $file['type'])) {
                ResponseHelper::success([], 'Signature uploaded successfully', 200);
            } else {
                ResponseHelper::error('Failed to upload signature', [], 500);
            }
            
        } catch (Exception $e) {
            ResponseHelper::error('Error: ' . $e->getMessage(), [], 500);
        }
    }
}
?>
