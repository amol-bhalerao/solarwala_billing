<?php
/**
 * E-Way Bill Controller
 * Handles e-Way bill generation and management
 */

class EwaybillController {
    private $eway_bill;
    private $invoice;
    
    public function __construct() {
        $this->eway_bill = new EwayBill();
        $this->invoice = new Invoice();
    }
    
    /**
     * GET /api/ewaybill
     * Get all e-Way bills
     */
    public function getIndex() {
        try {
            $admin_id = $GLOBALS['admin_id'] ?? null;
            
            if (!$admin_id) {
                ResponseHelper::error('Unauthorized', [], 401);
            }
            
            $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
            $per_page = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 20;
            
            $result = $this->eway_bill->getAll($admin_id, $page, $per_page);
            
            ResponseHelper::paginated($result['eway_bills'], $result['total'], $page, $per_page);
            
        } catch (Exception $e) {
            ResponseHelper::error('Error: ' . $e->getMessage(), [], 500);
        }
    }
    
    /**
     * POST /api/ewaybill/create
     * Create e-Way bill from invoice
     */
    public function postCreate() {
        try {
            $admin_id = $GLOBALS['admin_id'] ?? null;
            
            if (!$admin_id) {
                ResponseHelper::error('Unauthorized', [], 401);
            }
            
            $data = ValidationHelper::getInputData();
            
            // Validate required fields
            $errors = ValidationHelper::validateRequired($data, ['invoice_id']);
            
            if (!empty($errors)) {
                ResponseHelper::error('Validation failed', $errors, 400);
            }
            
            // Create e-Way bill
            try {
                $eway_bill_id = $this->eway_bill->createFromInvoice($admin_id, $data['invoice_id'], $data);
                
                if (!$eway_bill_id) {
                    throw new Exception('Failed to create e-Way bill');
                }
                
                $eway_bill = $this->eway_bill->getById($admin_id, $eway_bill_id);
                
                ResponseHelper::success($eway_bill, 'E-Way bill created successfully', 201);
                
            } catch (Exception $e) {
                ResponseHelper::error('Failed to create e-Way bill: ' . $e->getMessage(), [], 400);
            }
            
        } catch (Exception $e) {
            ResponseHelper::error('Error: ' . $e->getMessage(), [], 500);
        }
    }
    
    /**
     * GET /api/ewaybill/{id}
     * Get e-Way bill by ID
     */
    public function getById($eway_bill_id) {
        try {
            $admin_id = $GLOBALS['admin_id'] ?? null;
            
            if (!$admin_id) {
                ResponseHelper::error('Unauthorized', [], 401);
            }
            
            $eway_bill = $this->eway_bill->getById($admin_id, $eway_bill_id);
            
            if (!$eway_bill) {
                ResponseHelper::error('E-Way bill not found', [], 404);
            }
            
            // Generate QR code data
            $eway_bill['qr_code_data'] = $this->eway_bill->generateQRCodeData($eway_bill);
            
            ResponseHelper::success($eway_bill, 'E-Way bill retrieved', 200);
            
        } catch (Exception $e) {
            ResponseHelper::error('Error: ' . $e->getMessage(), [], 500);
        }
    }
    
    /**
     * GET /api/ewaybill/invoice/{invoice_id}
     * Get e-Way bill for invoice
     */
    public function getInvoiceByInvoiceId($invoice_id) {
        try {
            $admin_id = $GLOBALS['admin_id'] ?? null;
            
            if (!$admin_id) {
                ResponseHelper::error('Unauthorized', [], 401);
            }
            
            $eway_bill = $this->eway_bill->getByInvoiceId($admin_id, $invoice_id);
            
            if (!$eway_bill) {
                ResponseHelper::success(null, 'No e-Way bill found for this invoice', 200);
            }
            
            // Generate QR code data
            $eway_bill['qr_code_data'] = $this->eway_bill->generateQRCodeData($eway_bill);
            
            ResponseHelper::success($eway_bill, 'E-Way bill retrieved', 200);
            
        } catch (Exception $e) {
            ResponseHelper::error('Error: ' . $e->getMessage(), [], 500);
        }
    }
    
    /**
     * PUT /api/ewaybill/{id}/status
     * Update e-Way bill status
     */
    public function putStatusById($eway_bill_id) {
        try {
            $admin_id = $GLOBALS['admin_id'] ?? null;
            
            if (!$admin_id) {
                ResponseHelper::error('Unauthorized', [], 401);
            }
            
            $data = ValidationHelper::getInputData();
            
            // Validate status
            $valid_statuses = ['Generated', 'Printed', 'In-Transit', 'Delivered', 'Rejected', 'Cancelled'];
            
            if (!isset($data['status']) || !in_array($data['status'], $valid_statuses)) {
                ResponseHelper::error('Invalid status', ['status' => 'Invalid status value'], 400);
            }
            
            if ($this->eway_bill->updateStatus($admin_id, $eway_bill_id, $data['status'])) {
                $eway_bill = $this->eway_bill->getById($admin_id, $eway_bill_id);
                ResponseHelper::success($eway_bill, 'E-Way bill status updated', 200);
            } else {
                ResponseHelper::error('Failed to update e-Way bill status', [], 500);
            }
            
        } catch (Exception $e) {
            ResponseHelper::error('Error: ' . $e->getMessage(), [], 500);
        }
    }
}
?>
