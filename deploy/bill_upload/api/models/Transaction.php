<?php
/**
 * Transaction Model
 * Manages financial transactions and ledger
 */

class Transaction
{
    private $db;
    private $table = 'transactions';

    public function __construct()
    {
        $db_handler = new Database();
        $this->db = $db_handler->connect();
    }

    /**
     * Record transaction
     */
    public function record($admin_id, $data)
    {
        try {
            $debit = 0;
            $credit = 0;

            if ($data['transaction_type'] === 'Invoice' || $data['transaction_type'] === 'Debit Note') {
                $debit = $data['amount'] ?? 0;
            } else if ($data['transaction_type'] === 'Payment Received' || $data['transaction_type'] === 'Credit Note') {
                $credit = $data['amount'] ?? 0;
            }

            $query = "INSERT INTO {$this->table} 
                     (admin_id, transaction_date, transaction_type, transaction_reference_type,
                      transaction_reference_id, customer_id, description, amount,
                      debit_amount, credit_amount, payment_method, reference_number, remarks) 
                     VALUES (:admin_id, :transaction_date, :transaction_type, :transaction_reference_type,
                             :transaction_reference_id, :customer_id, :description, :amount,
                             :debit_amount, :credit_amount, :payment_method, :reference_number, :remarks)";

            $stmt = $this->db->prepare($query);

            $transaction_reference_type = $data['transaction_reference_type'] ?? null;
            $transaction_reference_id = $data['transaction_reference_id'] ?? null;
            $customer_id = $data['customer_id'] ?? null;
            $description = $data['description'] ?? null;
            $payment_method = $data['payment_method'] ?? 'Bank Transfer';
            $reference_number = $data['reference_number'] ?? null;
            $remarks = $data['remarks'] ?? null;

            $stmt->bindParam(':admin_id', $admin_id);
            $stmt->bindParam(':transaction_date', $data['transaction_date']);
            $stmt->bindParam(':transaction_type', $data['transaction_type']);
            $stmt->bindParam(':transaction_reference_type', $transaction_reference_type);
            $stmt->bindParam(':transaction_reference_id', $transaction_reference_id);
            $stmt->bindParam(':customer_id', $customer_id);
            $stmt->bindParam(':description', $description);
            $stmt->bindParam(':amount', $data['amount']);
            $stmt->bindParam(':debit_amount', $debit);
            $stmt->bindParam(':credit_amount', $credit);
            $stmt->bindParam(':payment_method', $payment_method);
            $stmt->bindParam(':reference_number', $reference_number);
            $stmt->bindParam(':remarks', $remarks);

            if ($stmt->execute()) {
                // Update customer ledger if customer_id provided
                if (isset($data['customer_id'])) {
                    $this->updateCustomerLedger($admin_id, $data['customer_id']);
                }

                return $this->db->lastInsertId();
            }

            return false;

        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Get all transactions for admin
     */
    public function getAll($admin_id, $page = 1, $per_page = 20)
    {
        $offset = ($page - 1) * $per_page;

        $query = "SELECT t.*, c.customer_name
                 FROM {$this->table} t
                 LEFT JOIN customers c ON t.customer_id = c.id
                 WHERE t.admin_id = :admin_id
                 ORDER BY t.transaction_date DESC, t.id DESC
                 LIMIT :limit OFFSET :offset";

        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':admin_id', $admin_id);
        $stmt->bindParam(':limit', $per_page, PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Get total count
        $count_query = "SELECT COUNT(*) as total FROM {$this->table} WHERE admin_id = :admin_id";
        $count_stmt = $this->db->prepare($count_query);
        $count_stmt->bindParam(':admin_id', $admin_id);
        $count_stmt->execute();
        $result = $count_stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'transactions' => $transactions,
            'total' => $result['total']
        ];
    }

    /**
     * Get transactions by customer
     */
    public function getByCustomer($admin_id, $customer_id, $page = 1, $per_page = 50)
    {
        $offset = ($page - 1) * $per_page;

        $query = "SELECT * FROM {$this->table}
                 WHERE admin_id = :admin_id AND customer_id = :customer_id
                 ORDER BY transaction_date DESC, id DESC
                 LIMIT :limit OFFSET :offset";

        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':admin_id', $admin_id);
        $stmt->bindParam(':customer_id', $customer_id);
        $stmt->bindParam(':limit', $per_page, PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Get total count
        $count_query = "SELECT COUNT(*) as total FROM {$this->table} 
                       WHERE admin_id = :admin_id AND customer_id = :customer_id";
        $count_stmt = $this->db->prepare($count_query);
        $count_stmt->bindParam(':admin_id', $admin_id);
        $count_stmt->bindParam(':customer_id', $customer_id);
        $count_stmt->execute();
        $result = $count_stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'transactions' => $transactions,
            'total' => $result['total']
        ];
    }

    /**
     * Update customer ledger after transaction
     */
    private function updateCustomerLedger($admin_id, $customer_id)
    {
        try {
            // Calculate running balance
            $query = "SELECT 
                     SUM(CASE WHEN debit_amount > 0 THEN debit_amount ELSE 0 END) as total_debit,
                     SUM(CASE WHEN credit_amount > 0 THEN credit_amount ELSE 0 END) as total_credit
                     FROM {$this->table}
                     WHERE admin_id = :admin_id AND customer_id = :customer_id";

            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':admin_id', $admin_id);
            $stmt->bindParam(':customer_id', $customer_id);
            $stmt->execute();

            $result = $stmt->fetch(PDO::FETCH_ASSOC);

            // Get opening balance
            $customer_query = "SELECT opening_balance, opening_balance_type FROM customers 
                             WHERE id = :id AND admin_id = :admin_id";
            $customer_stmt = $this->db->prepare($customer_query);
            $customer_stmt->bindParam(':id', $customer_id);
            $customer_stmt->bindParam(':admin_id', $admin_id);
            $customer_stmt->execute();

            $customer = $customer_stmt->fetch(PDO::FETCH_ASSOC);

            $opening_balance = $customer['opening_balance'] ?? 0;
            $opening_type = $customer['opening_balance_type'] ?? 'Debit';

            // Calculate outstanding balance
            $opening = ($opening_type === 'Debit') ? $opening_balance : -$opening_balance;
            $total_debit = $result['total_debit'] ?? 0;
            $total_credit = $result['total_credit'] ?? 0;

            $outstanding = $opening + $total_debit - $total_credit;

            // Update customer ledger
            $update_query = "UPDATE customer_ledger
                           SET opening_balance = :opening,
                               total_invoiced = :total_invoiced,
                               total_paid = :total_paid,
                               outstanding_balance = :outstanding,
                               last_transaction_date = NOW()
                           WHERE admin_id = :admin_id AND customer_id = :customer_id";

            $update_stmt = $this->db->prepare($update_query);
            $update_stmt->bindParam(':admin_id', $admin_id);
            $update_stmt->bindParam(':customer_id', $customer_id);
            $update_stmt->bindParam(':opening', $opening);
            $update_stmt->bindParam(':total_invoiced', $total_debit);
            $update_stmt->bindParam(':total_paid', $total_credit);
            $update_stmt->bindParam(':outstanding', $outstanding);

            return $update_stmt->execute();

        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Get transaction by ID
     */
    public function getById($admin_id, $transaction_id)
    {
        $query = "SELECT * FROM {$this->table}
                 WHERE id = :id AND admin_id = :admin_id";

        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':id', $transaction_id);
        $stmt->bindParam(':admin_id', $admin_id);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
?>