<?php
/**
 * Customer Controller
 * Handles customer endpoints
 */

class CustomerController
{
    private $customer;

    public function __construct()
    {
        $this->customer = new Customer();
    }

    /**
     * GET /api/customer
     * Get all customers
     */
    public function getIndex()
    {
        try {
            $admin_id = $GLOBALS['admin_id'] ?? null;

            if (!$admin_id) {
                ResponseHelper::error('Unauthorized', [], 401);
            }

            $page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
            $per_page = isset($_GET['per_page']) ? (int) $_GET['per_page'] : 20;

            $result = $this->customer->getAll($admin_id, $page, $per_page);

            ResponseHelper::paginated($result['customers'], $result['total'], $page, $per_page);

        } catch (Exception $e) {
            ResponseHelper::error('Error: ' . $e->getMessage(), [], 500);
        }
    }

    /**
     * GET /api/customer/search
     * Search customers
     */
    public function getSearch()
    {
        try {
            $admin_id = $GLOBALS['admin_id'] ?? null;

            if (!$admin_id) {
                ResponseHelper::error('Unauthorized', [], 401);
            }

            if (!isset($_GET['q'])) {
                ResponseHelper::error('Search query required', [], 400);
            }

            $search_term = ValidationHelper::sanitizeString($_GET['q']);

            $customers = $this->customer->search($admin_id, $search_term);

            ResponseHelper::success($customers, 'Customers found', 200);

        } catch (Exception $e) {
            ResponseHelper::error('Error: ' . $e->getMessage(), [], 500);
        }
    }

    /**
     * POST /api/customer
     * Create new customer
     */
    public function postIndex()
    {
        try {
            $admin_id = $GLOBALS['admin_id'] ?? null;

            if (!$admin_id) {
                ResponseHelper::error('Unauthorized', [], 401);
            }

            $data = ValidationHelper::getInputData();

            // Validate required fields
            $errors = ValidationHelper::validateRequired($data, ['customer_name']);

            if (!empty($errors)) {
                ResponseHelper::error('Validation failed', $errors, 400);
            }

            // Validate GSTIN/GST IN if provided (accept both field names)
            $gst_field = isset($data['gst_in']) ? 'gst_in' : 'gstin';
            $gst_value = $data['gst_in'] ?? $data['gstin'] ?? null;

            if ($gst_value && !empty($gst_value) && !ValidationHelper::validateGSTIN($gst_value)) {
                ResponseHelper::error('Invalid GSTIN', [$gst_field => 'Invalid GSTIN format'], 400);
            }

            // Validate email if provided
            $email = $data['email'] ?? null;
            if ($email && !empty($email) && !ValidationHelper::validateEmail($email)) {
                ResponseHelper::error('Invalid email', ['email' => 'Invalid email format'], 400);
            }

            // Validate phone if provided (accept both field names)
            $phone = $data['phone_number'] ?? $data['mobile_primary'] ?? null;
            if ($phone && !empty($phone) && !ValidationHelper::validatePhone($phone)) {
                ResponseHelper::error('Invalid phone', ['phone_number' => 'Invalid phone format'], 400);
            }

            // Create customer
            $customer_id = $this->customer->create($admin_id, $data);

            if (!$customer_id) {
                ResponseHelper::error('Failed to create customer', [], 500);
            }

            $customer = $this->customer->getById($admin_id, $customer_id);

            ResponseHelper::success($customer, 'Customer created successfully', 201);

        } catch (Exception $e) {
            ResponseHelper::error('Error: ' . $e->getMessage(), [], 500);
        }
    }

    /**
     * GET /api/customer/{id}
     * Get customer by ID
     */
    public function getById($customer_id)
    {
        try {
            $admin_id = $GLOBALS['admin_id'] ?? null;

            if (!$admin_id) {
                ResponseHelper::error('Unauthorized', [], 401);
            }

            $customer = $this->customer->getById($admin_id, $customer_id);

            if (!$customer) {
                ResponseHelper::error('Customer not found', [], 404);
            }

            ResponseHelper::success($customer, 'Customer retrieved', 200);

        } catch (Exception $e) {
            ResponseHelper::error('Error: ' . $e->getMessage(), [], 500);
        }
    }

    /**
     * PUT /api/customer/{id}
     * Update customer
     */
    public function putById($customer_id)
    {
        try {
            $admin_id = $GLOBALS['admin_id'] ?? null;

            if (!$admin_id) {
                ResponseHelper::error('Unauthorized', [], 401);
            }

            $data = ValidationHelper::getInputData();

            // Validate GSTIN if provided
            if (isset($data['gstin']) && !ValidationHelper::validateGSTIN($data['gstin'])) {
                ResponseHelper::error('Invalid GSTIN', ['gstin' => 'Invalid GSTIN format'], 400);
            }

            // Validate email if provided
            if (isset($data['email']) && !ValidationHelper::validateEmail($data['email'])) {
                ResponseHelper::error('Invalid email', ['email' => 'Invalid email format'], 400);
            }

            if ($this->customer->update($admin_id, $customer_id, $data)) {
                $customer = $this->customer->getById($admin_id, $customer_id);
                ResponseHelper::success($customer, 'Customer updated successfully', 200);
            } else {
                ResponseHelper::error('Failed to update customer', [], 500);
            }

        } catch (Exception $e) {
            ResponseHelper::error('Error: ' . $e->getMessage(), [], 500);
        }
    }

    /**
     * DELETE /api/customer/{id}
     * Delete customer (soft delete)
     */
    public function deleteById($customer_id)
    {
        try {
            $admin_id = $GLOBALS['admin_id'] ?? null;

            if (!$admin_id) {
                ResponseHelper::error('Unauthorized', [], 401);
            }

            if ($this->customer->delete($admin_id, $customer_id)) {
                ResponseHelper::success([], 'Customer deleted successfully', 200);
            } else {
                ResponseHelper::error('Failed to delete customer', [], 500);
            }

        } catch (Exception $e) {
            ResponseHelper::error('Error: ' . $e->getMessage(), [], 500);
        }
    }
}
?>