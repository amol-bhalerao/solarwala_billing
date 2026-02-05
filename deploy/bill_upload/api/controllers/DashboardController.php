<?php
/**
 * Dashboard Controller
 * Handles dashboard statistics and reports
 */

class DashboardController {
    private $db;
    
    public function __construct() {
        $db_handler = new Database();
        $this->db = $db_handler->connect();
    }
    
    /**
     * GET /api/dashboard/overview
     * Get dashboard overview statistics
     */
    public function getOverview() {
        try {
            $admin_id = $GLOBALS['admin_id'] ?? null;
            
            if (!$admin_id) {
                ResponseHelper::error('Unauthorized', [], 401);
            }
            
            $overview = [];
            
            // Total Invoices
            $invoices_query = "SELECT COUNT(*) as total, SUM(grand_total) as total_amount 
                              FROM invoices 
                              WHERE admin_id = :admin_id AND MONTH(created_at) = MONTH(NOW())";
            $invoices_stmt = $this->db->prepare($invoices_query);
            $invoices_stmt->bindParam(':admin_id', $admin_id);
            $invoices_stmt->execute();
            $invoices_data = $invoices_stmt->fetch(PDO::FETCH_ASSOC);
            
            $overview['total_invoices_month'] = $invoices_data['total'] ?? 0;
            $overview['total_invoiced_amount'] = $invoices_data['total_amount'] ?? 0;
            
            // Outstanding Amount
            $outstanding_query = "SELECT SUM(outstanding_balance) as outstanding 
                                 FROM customer_ledger 
                                 WHERE admin_id = :admin_id";
            $outstanding_stmt = $this->db->prepare($outstanding_query);
            $outstanding_stmt->bindParam(':admin_id', $admin_id);
            $outstanding_stmt->execute();
            $outstanding_data = $outstanding_stmt->fetch(PDO::FETCH_ASSOC);
            
            $overview['outstanding_balance'] = $outstanding_data['outstanding'] ?? 0;
            
            // Total Customers
            $customers_query = "SELECT COUNT(*) as total FROM customers WHERE admin_id = :admin_id AND is_active = TRUE";
            $customers_stmt = $this->db->prepare($customers_query);
            $customers_stmt->bindParam(':admin_id', $admin_id);
            $customers_stmt->execute();
            $customers_data = $customers_stmt->fetch(PDO::FETCH_ASSOC);
            
            $overview['total_customers'] = $customers_data['total'] ?? 0;
            
            // Total Items
            $items_query = "SELECT COUNT(*) as total FROM items WHERE admin_id = :admin_id AND is_active = TRUE";
            $items_stmt = $this->db->prepare($items_query);
            $items_stmt->bindParam(':admin_id', $admin_id);
            $items_stmt->execute();
            $items_data = $items_stmt->fetch(PDO::FETCH_ASSOC);
            
            $overview['total_items'] = $items_data['total'] ?? 0;
            
            // Recent Invoices
            $recent_query = "SELECT i.id, i.invoice_number, i.invoice_date, c.customer_name, i.grand_total, i.payment_status 
                            FROM invoices i
                            JOIN customers c ON i.customer_id = c.id
                            WHERE i.admin_id = :admin_id
                            ORDER BY i.created_at DESC
                            LIMIT 5";
            $recent_stmt = $this->db->prepare($recent_query);
            $recent_stmt->bindParam(':admin_id', $admin_id);
            $recent_stmt->execute();
            
            $overview['recent_invoices'] = $recent_stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Total Quotations
            $quotations_query = "SELECT COUNT(*) as total FROM quotations WHERE admin_id = :admin_id";
            $quotations_stmt = $this->db->prepare($quotations_query);
            $quotations_stmt->bindParam(':admin_id', $admin_id);
            $quotations_stmt->execute();
            $quotations_data = $quotations_stmt->fetch(PDO::FETCH_ASSOC);
            
            $overview['total_quotations'] = $quotations_data['total'] ?? 0;
            
            ResponseHelper::success($overview, 'Dashboard overview retrieved', 200);
            
        } catch (Exception $e) {
            ResponseHelper::error('Error: ' . $e->getMessage(), [], 500);
        }
    }
    
    /**
     * GET /api/dashboard/invoices-by-month
     * Get invoice data by month
     */
    public function getInvoicesByMonth() {
        try {
            $admin_id = $GLOBALS['admin_id'] ?? null;
            
            if (!$admin_id) {
                ResponseHelper::error('Unauthorized', [], 401);
            }
            
            $query = "SELECT MONTH(invoice_date) as month, YEAR(invoice_date) as year,
                            COUNT(*) as invoice_count, SUM(grand_total) as total_amount
                     FROM invoices
                     WHERE admin_id = :admin_id AND YEAR(invoice_date) = YEAR(NOW())
                     GROUP BY YEAR(invoice_date), MONTH(invoice_date)
                     ORDER BY month ASC";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':admin_id', $admin_id);
            $stmt->execute();
            
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            ResponseHelper::success($data, 'Monthly invoice data retrieved', 200);
            
        } catch (Exception $e) {
            ResponseHelper::error('Error: ' . $e->getMessage(), [], 500);
        }
    }
    
    /**
     * GET /api/dashboard/customer-ledger
     * Get customer ledger summary
     */
    public function getCustomerLedger() {
        try {
            $admin_id = $GLOBALS['admin_id'] ?? null;
            
            if (!$admin_id) {
                ResponseHelper::error('Unauthorized', [], 401);
            }
            
            $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
            $per_page = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 20;
            $offset = ($page - 1) * $per_page;
            
            $query = "SELECT cl.*, c.customer_name, c.gstin
                     FROM customer_ledger cl
                     JOIN customers c ON cl.customer_id = c.id
                     WHERE cl.admin_id = :admin_id
                     ORDER BY cl.outstanding_balance DESC
                     LIMIT :limit OFFSET :offset";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':admin_id', $admin_id);
            $stmt->bindParam(':limit', $per_page, PDO::PARAM_INT);
            $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            
            $ledger = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Get total count
            $count_query = "SELECT COUNT(*) as total FROM customer_ledger WHERE admin_id = :admin_id";
            $count_stmt = $this->db->prepare($count_query);
            $count_stmt->bindParam(':admin_id', $admin_id);
            $count_stmt->execute();
            $result = $count_stmt->fetch(PDO::FETCH_ASSOC);
            
            ResponseHelper::paginated($ledger, $result['total'], $page, $per_page);
            
        } catch (Exception $e) {
            ResponseHelper::error('Error: ' . $e->getMessage(), [], 500);
        }
    }
    
    /**
     * GET /api/dashboard/top-customers
     * Get top customers by sales
     */
    public function getTopCustomers() {
        try {
            $admin_id = $GLOBALS['admin_id'] ?? null;
            
            if (!$admin_id) {
                ResponseHelper::error('Unauthorized', [], 401);
            }
            
            $query = "SELECT c.id, c.customer_name, COUNT(i.id) as invoice_count, 
                            SUM(i.grand_total) as total_sales
                     FROM customers c
                     LEFT JOIN invoices i ON c.id = i.customer_id AND i.admin_id = :admin_id
                     WHERE c.admin_id = :admin_id
                     GROUP BY c.id, c.customer_name
                     ORDER BY total_sales DESC
                     LIMIT 10";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':admin_id', $admin_id);
            $stmt->execute();
            
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            ResponseHelper::success($data, 'Top customers retrieved', 200);
            
        } catch (Exception $e) {
            ResponseHelper::error('Error: ' . $e->getMessage(), [], 500);
        }
    }
    
    /**
     * GET /api/dashboard/payment-status
     * Get payment status summary
     */
    public function getPaymentStatus() {
        try {
            $admin_id = $GLOBALS['admin_id'] ?? null;
            
            if (!$admin_id) {
                ResponseHelper::error('Unauthorized', [], 401);
            }
            
            $query = "SELECT payment_status, COUNT(*) as count, SUM(grand_total) as total
                     FROM invoices
                     WHERE admin_id = :admin_id
                     GROUP BY payment_status";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':admin_id', $admin_id);
            $stmt->execute();
            
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            ResponseHelper::success($data, 'Payment status summary retrieved', 200);
            
        } catch (Exception $e) {
            ResponseHelper::error('Error: ' . $e->getMessage(), [], 500);
        }
    }
    
    /**
     * GET /api/dashboard/outstanding-invoices
     * Get outstanding invoices
     */
    public function getOutstandingInvoices() {
        try {
            $admin_id = $GLOBALS['admin_id'] ?? null;
            
            if (!$admin_id) {
                ResponseHelper::error('Unauthorized', [], 401);
            }
            
            $query = "SELECT i.id, i.invoice_number, i.invoice_date, i.due_date,
                            c.customer_name, i.grand_total,
                            DATEDIFF(NOW(), i.invoice_date) as days_outstanding
                     FROM invoices i
                     JOIN customers c ON i.customer_id = c.id
                     WHERE i.admin_id = :admin_id 
                     AND i.payment_status IN ('Unpaid', 'Partial')
                     ORDER BY i.invoice_date ASC";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':admin_id', $admin_id);
            $stmt->execute();
            
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            ResponseHelper::success($data, 'Outstanding invoices retrieved', 200);
            
        } catch (Exception $e) {
            ResponseHelper::error('Error: ' . $e->getMessage(), [], 500);
        }
    }
}
?>
