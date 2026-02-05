<?php
/**
 * Quotation Controller
 * Handles quotation management
 */

class QuotationController
{
    private $quotation;
    private $customer;

    public function __construct()
    {
        $this->quotation = new Quotation();
        $this->customer = new Customer();
    }

    /**
     * GET /api/quotation
     * Get all quotations (paginated)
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

            $result = $this->quotation->getAll($admin_id, $page, $per_page);

            ResponseHelper::paginated($result['quotations'], $result['total'], $page, $per_page);
        } catch (Exception $e) {
            ResponseHelper::error('Error: ' . $e->getMessage(), [], 500);
        }
    }


    /**
     * GET /api/quotation/{id}
     * Get quotation by ID
     */
    public function getById($quotation_id)
    {
        try {
            $admin_id = $GLOBALS['admin_id'] ?? null;

            if (!$admin_id) {
                ResponseHelper::error('Unauthorized', [], 401);
            }

            $quotation = $this->quotation->getById($admin_id, $quotation_id);

            if (!$quotation) {
                ResponseHelper::error('Quotation not found', [], 404);
            }

            ResponseHelper::success($quotation, 'Quotation retrieved', 200);

        } catch (Exception $e) {
            ResponseHelper::error('Error: ' . $e->getMessage(), [], 500);
        }
    }

    /**
     * POST /api/quotation
     * Create new quotation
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
            $errors = ValidationHelper::validateRequired($data, ['quotation_date', 'customer_id']);
            if (!empty($errors)) {
                ResponseHelper::error('Validation failed', $errors, 400);
            }

            // Validate customer exists
            if (!$this->customer->getById($admin_id, $data['customer_id'])) {
                ResponseHelper::error('Customer not found', ['customer_id' => 'Customer does not exist'], 400);
            }

            $quotation_id = $this->quotation->create($admin_id, $data);

            if (!$quotation_id || !is_numeric($quotation_id)) {
                ResponseHelper::error('Failed to create quotation', ['debug' => $quotation_id], 500);
            }

            $quotation = $this->quotation->getById($admin_id, $quotation_id);

            ResponseHelper::success([
                'quotation' => $quotation,
                'quotation_id' => $quotation_id
            ], 'Quotation created successfully', 201);

        } catch (Exception $e) {
            ResponseHelper::error('Error: ' . $e->getMessage(), [], 500);
        }
    }

    /**
     * POST /api/quotation/{id}/item
     * Add item to quotation
     */
    public function postItemByQuotationId($quotation_id)
    {
        try {
            $admin_id = $GLOBALS['admin_id'] ?? null;

            if (!$admin_id) {
                ResponseHelper::error('Unauthorized', [], 401);
            }

            $quotation = $this->quotation->getById($admin_id, $quotation_id);
            if (!$quotation) {
                ResponseHelper::error('Quotation not found', [], 404);
            }

            $data = ValidationHelper::getInputData();

            $errors = ValidationHelper::validateRequired($data, [
                'item_name',
                'quantity',
                'unit_price',
                'cgst_percentage',
                'sgst_percentage',
                'igst_percentage'
            ]);

            if (!empty($errors)) {
                ResponseHelper::error('Validation failed', $errors, 400);
            }

            if (!$this->quotation->addItem($quotation_id, $data)) {
                ResponseHelper::error('Failed to add item', [], 500);
            }

            $this->quotation->updateTotals($quotation_id);

            $quotation = $this->quotation->getById($admin_id, $quotation_id);

            ResponseHelper::success($quotation, 'Item added successfully', 201);

        } catch (Exception $e) {
            ResponseHelper::error('Error: ' . $e->getMessage(), [], 500);
        }
    }
}
?>