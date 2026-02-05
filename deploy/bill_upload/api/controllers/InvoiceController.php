<?php
/**
 * Invoice Controller
 * Handles invoice generation and management
 */

class InvoiceController
{
    private $invoice;
    private $item;
    private $customer;

    public function __construct()
    {
        $this->invoice = new Invoice();
        $this->item = new Item();
        $this->customer = new Customer();
    }

    /**
     * GET /api/invoice
     * Get all invoices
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

            $result = $this->invoice->getAll($admin_id, $page, $per_page);

            ResponseHelper::paginated($result['invoices'], $result['total'], $page, $per_page);

        } catch (Exception $e) {
            ResponseHelper::error('Error: ' . $e->getMessage(), [], 500);
        }
    }

    /**
     * POST /api/invoice
     * Create new invoice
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
            $errors = ValidationHelper::validateRequired($data, ['invoice_date', 'customer_id']);
            if (!empty($errors)) {
                ResponseHelper::error('Validation failed', $errors, 400);
            }
            // Validate date format
            if (!$this->isValidDate($data['invoice_date'])) {
                ResponseHelper::error('Invalid date format', ['invoice_date' => 'Invalid date'], 400);
            }
            // Check if customer exists
            if (!$this->customer->getById($admin_id, $data['customer_id'])) {
                ResponseHelper::error('Customer not found', ['customer_id' => 'Customer does not exist'], 400);
            }
            // Create invoice
            $invoice_id = $this->invoice->create($admin_id, $data);
            if (!$invoice_id || !is_numeric($invoice_id)) {
                ResponseHelper::error('Failed to create invoice (model returned false)', ['debug' => $invoice_id], 500);
            }
            // Items (if provided) are persisted by the Invoice model's create() method.
            // No need to re-add items here to avoid duplicates.
            $invoice = $this->invoice->getById($admin_id, $invoice_id);
            ResponseHelper::success([
                'invoice' => $invoice,
                'invoice_id' => $invoice_id
            ], 'Invoice created successfully', 201);

        } catch (Exception $e) {
            ResponseHelper::error('Error: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()], 500);
        }
    }

    /**
     * GET /api/invoice/{id}
     * Get invoice by ID
     */
    public function getById($invoice_id)
    {
        try {
            $admin_id = $GLOBALS['admin_id'] ?? null;

            if (!$admin_id) {
                ResponseHelper::error('Unauthorized', [], 401);
            }

            $invoice = $this->invoice->getById($admin_id, $invoice_id);

            if (!$invoice) {
                ResponseHelper::error('Invoice not found', [], 404);
            }

            // Fetch business setup details and merge into invoice response
            require_once __DIR__ . '/../models/BusinessSetup.php';
            $businessSetupModel = new BusinessSetup();
            $business_details = $businessSetupModel->getByAdminId($admin_id);
            if ($business_details) {
                // Remove BLOB fields for response (as in BusinesssetupController)
                unset($business_details['business_logo']);
                unset($business_details['signature_image']);
            }
            $invoice['business_details'] = $business_details;

            ResponseHelper::success($invoice, 'Invoice retrieved', 200);

        } catch (Exception $e) {
            ResponseHelper::error('Error: ' . $e->getMessage(), [], 500);
        }
    }

    /**
     * POST /api/invoice/{id}/item
     * Add item to invoice
     */
    public function postItemByInvoiceId($invoice_id)
    {
        try {
            $admin_id = $GLOBALS['admin_id'] ?? null;

            if (!$admin_id) {
                ResponseHelper::error('Unauthorized', [], 401);
            }

            // Verify invoice exists
            $invoice = $this->invoice->getById($admin_id, $invoice_id);
            if (!$invoice) {
                ResponseHelper::error('Invoice not found', [], 404);
            }

            $data = ValidationHelper::getInputData();

            // Validate required fields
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

            // Add item
            if (!$this->invoice->addItem($invoice_id, $admin_id, $data)) {
                ResponseHelper::error('Failed to add item', [], 500);
            }

            // Update totals (recompute from items)
            $this->invoice->updateTotals($invoice_id, null, null, null, null, null, null);

            $invoice = $this->invoice->getById($admin_id, $invoice_id);

            ResponseHelper::success($invoice, 'Item added successfully', 201);

        } catch (Exception $e) {
            ResponseHelper::error('Error: ' . $e->getMessage(), [], 500);
        }
    }

    /**
     * POST /api/invoice/{id}/payment
     * Record a payment against an invoice
     */
    public function postPaymentByInvoiceId($invoice_id)
    {
        try {
            $admin_id = $GLOBALS['admin_id'] ?? null;
            if (!$admin_id) {
                ResponseHelper::error('Unauthorized', [], 401);
            }

            $invoice = $this->invoice->getById($admin_id, $invoice_id);
            if (!$invoice) {
                ResponseHelper::error('Invoice not found', [], 404);
            }

            $data = ValidationHelper::getInputData();
            $errors = ValidationHelper::validateRequired($data, ['amount', 'method']);
            if (!empty($errors)) {
                ResponseHelper::error('Validation failed', $errors, 400);
            }

            require_once __DIR__ . '/../models/Payment.php';
            $paymentModel = new Payment();
            $res = $paymentModel->create($admin_id, $invoice_id, $data);
            if (!$res || is_string($res) && strpos($res, 'DB_ERROR') === 0) {
                ResponseHelper::error('Failed to record payment', ['debug' => $res], 500);
            }

            // Re-fetch invoice to include payments summary
            $invoice = $this->invoice->getById($admin_id, $invoice_id);

            ResponseHelper::success($invoice, 'Payment recorded', 201);

        } catch (Exception $e) {
            ResponseHelper::error('Error: ' . $e->getMessage(), [], 500);
        }
    }

    /**
     * POST /api/invoice/{id}/finalize
     * Finalize and generate invoice
     */
    public function postFinalizeByInvoiceId($invoice_id)
    {
        try {
            $admin_id = $GLOBALS['admin_id'] ?? null;

            if (!$admin_id) {
                ResponseHelper::error('Unauthorized', [], 401);
            }

            // Get invoice
            $invoice = $this->invoice->getById($admin_id, $invoice_id);
            if (!$invoice) {
                ResponseHelper::error('Invoice not found', [], 404);
            }

            if (empty($invoice['items'])) {
                ResponseHelper::error('Invoice must have at least one item', [], 400);
            }

            // Finalize
            if ($this->invoice->finalize($admin_id, $invoice_id)) {
                $invoice = $this->invoice->getById($admin_id, $invoice_id);
                ResponseHelper::success($invoice, 'Invoice finalized successfully', 200);
            } else {
                ResponseHelper::error('Failed to finalize invoice', [], 500);
            }

        } catch (Exception $e) {
            ResponseHelper::error('Error: ' . $e->getMessage(), [], 500);
        }
    }

    /**
     * Helper function to validate date format
     */
    private function isValidDate($date, $format = 'Y-m-d')
    {
        $d = DateTime::createFromFormat($format, $date);
        return $d && $d->format($format) === $date;
    }
}
?>