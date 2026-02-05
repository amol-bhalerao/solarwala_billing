<?php
/**
 * Transaction Controller
 * Handles transaction and ledger operations
 */

class TransactionController {
    private $transaction;
    private $customer;
    
    public function __construct() {
        $this->transaction = new Transaction();
        $this->customer = new Customer();
    }
    
    /**
     * GET /api/transaction
     * Get all transactions
     */
    public function getIndex() {
        try {
            $admin_id = $GLOBALS['admin_id'] ?? null;
            
            if (!$admin_id) {
                ResponseHelper::error('Unauthorized', [], 401);
            }
            
            $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
            $per_page = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 20;
            
            $result = $this->transaction->getAll($admin_id, $page, $per_page);
            
            ResponseHelper::paginated($result['transactions'], $result['total'], $page, $per_page);
            
        } catch (Exception $e) {
            ResponseHelper::error('Error: ' . $e->getMessage(), [], 500);
        }
    }
    
    /**
     * POST /api/transaction
     * Record new transaction
     */
    public function postIndex() {
        try {
            $admin_id = $GLOBALS['admin_id'] ?? null;
            
            if (!$admin_id) {
                ResponseHelper::error('Unauthorized', [], 401);
            }
            
            $data = ValidationHelper::getInputData();
            
            // Validate required fields
            $errors = ValidationHelper::validateRequired($data, ['transaction_date', 'transaction_type', 'amount']);
            
            if (!empty($errors)) {
                ResponseHelper::error('Validation failed', $errors, 400);
            }
            
            // Validate date format
            if (!$this->isValidDate($data['transaction_date'])) {
                ResponseHelper::error('Invalid date format', ['transaction_date' => 'Invalid date'], 400);
            }
            
            // Check customer exists if provided
            if (isset($data['customer_id']) && !$this->customer->getById($admin_id, $data['customer_id'])) {
                ResponseHelper::error('Customer not found', ['customer_id' => 'Customer does not exist'], 400);
            }
            
            // Record transaction
            $transaction_id = $this->transaction->record($admin_id, $data);
            
            if (!$transaction_id) {
                ResponseHelper::error('Failed to record transaction', [], 500);
            }
            
            $transaction = $this->transaction->getById($admin_id, $transaction_id);
            
            ResponseHelper::success($transaction, 'Transaction recorded successfully', 201);
            
        } catch (Exception $e) {
            ResponseHelper::error('Error: ' . $e->getMessage(), [], 500);
        }
    }
    
    /**
     * GET /api/transaction/customer/{customer_id}
     * Get transactions for customer
     */
    public function getCustomerByCustomerId($customer_id) {
        try {
            $admin_id = $GLOBALS['admin_id'] ?? null;
            
            if (!$admin_id) {
                ResponseHelper::error('Unauthorized', [], 401);
            }
            
            // Check customer exists
            if (!$this->customer->getById($admin_id, $customer_id)) {
                ResponseHelper::error('Customer not found', [], 404);
            }
            
            $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
            $per_page = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 50;
            
            $result = $this->transaction->getByCustomer($admin_id, $customer_id, $page, $per_page);
            
            ResponseHelper::paginated($result['transactions'], $result['total'], $page, $per_page);
            
        } catch (Exception $e) {
            ResponseHelper::error('Error: ' . $e->getMessage(), [], 500);
        }
    }
    
    /**
     * GET /api/transaction/{id}
     * Get transaction by ID
     */
    public function getById($transaction_id) {
        try {
            $admin_id = $GLOBALS['admin_id'] ?? null;
            
            if (!$admin_id) {
                ResponseHelper::error('Unauthorized', [], 401);
            }
            
            $transaction = $this->transaction->getById($admin_id, $transaction_id);
            
            if (!$transaction) {
                ResponseHelper::error('Transaction not found', [], 404);
            }
            
            ResponseHelper::success($transaction, 'Transaction retrieved', 200);
            
        } catch (Exception $e) {
            ResponseHelper::error('Error: ' . $e->getMessage(), [], 500);
        }
    }
    
    /**
     * Helper function to validate date
     */
    private function isValidDate($date, $format = 'Y-m-d') {
        $d = DateTime::createFromFormat($format, $date);
        return $d && $d->format($format) === $date;
    }
}
?>
