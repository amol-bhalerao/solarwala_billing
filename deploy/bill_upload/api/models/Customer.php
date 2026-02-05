<?php
/**
 * Customer Model
 * Manages customer data and ledger
 */

class Customer
{
    private $db;
    private $table = 'customers';

    public function __construct()
    {
        $db_handler = new Database();
        $this->db = $db_handler->connect();
    }

    /**
     * Get all customers for admin (paginated)
     */
    public function getAll($admin_id, $page = 1, $per_page = 20)
    {
        $offset = ($page - 1) * $per_page;

        $query = "SELECT id, customer_name, customer_type, gstin, email, mobile_primary, 
                         phone, address_line1, address_line2, city, state, postal_code, 
                         billing_address_same, shipping_address_line1, shipping_address_line2,
                         shipping_city, shipping_state, shipping_postal_code, credit_limit, 
                         credit_period_days, opening_balance, opening_balance_type, notes,
                         is_active, created_at
                  FROM {$this->table} 
                  WHERE admin_id = :admin_id 
                  AND is_active = TRUE
                  ORDER BY customer_name ASC 
                  LIMIT :limit OFFSET :offset";

        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':admin_id', $admin_id);
        $stmt->bindParam(':limit', $per_page, PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Get total count
        $count_query = "SELECT COUNT(*) as total FROM {$this->table} WHERE admin_id = :admin_id AND is_active = TRUE";
        $count_stmt = $this->db->prepare($count_query);
        $count_stmt->bindParam(':admin_id', $admin_id);
        $count_stmt->execute();
        $result = $count_stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'customers' => $customers,
            'total' => $result['total']
        ];
    }

    /**
     * Get customer by ID
     */
    public function getById($admin_id, $customer_id)
    {
        $query = "SELECT * FROM {$this->table} 
                 WHERE id = :id AND admin_id = :admin_id";

        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':id', $customer_id);
        $stmt->bindParam(':admin_id', $admin_id);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Search customers
     */
    public function search($admin_id, $search_term)
    {
        $query = "SELECT id, customer_name, gstin, email, mobile_primary, city, state
                  FROM {$this->table} 
                  WHERE admin_id = :admin_id 
                  AND (customer_name LIKE :search OR gstin LIKE :search 
                       OR email LIKE :search OR mobile_primary LIKE :search)
                  AND is_active = TRUE
                  LIMIT 50";

        $stmt = $this->db->prepare($query);
        $search_param = '%' . $search_term . '%';
        $stmt->bindParam(':admin_id', $admin_id);
        $stmt->bindParam(':search', $search_param);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Create new customer
     */
    public function create($admin_id, $data)
    {
        // Handle both form field names and database field names
        $customer_type = $data['customer_type'] ?? 'Business';
        $gstin = !empty($data['gst_in']) ? $data['gst_in'] : (!empty($data['gstin']) ? $data['gstin'] : null);
        $pan = !empty($data['pan']) ? $data['pan'] : null;
        $email = !empty($data['email']) ? $data['email'] : null;
        $mobile_primary = !empty($data['phone_number']) ? $data['phone_number'] : (!empty($data['mobile_primary']) ? $data['mobile_primary'] : null);
        $mobile_alternate = !empty($data['mobile_alternate']) ? $data['mobile_alternate'] : null;
        $phone = !empty($data['phone']) ? $data['phone'] : null;
        $address_line1 = !empty($data['address_line1']) ? $data['address_line1'] : null;
        $address_line2 = !empty($data['address_line2']) ? $data['address_line2'] : null;
        $city = !empty($data['city']) ? $data['city'] : null;
        $state = !empty($data['state']) ? $data['state'] : null;
        $state_code = !empty($data['state_code']) ? $data['state_code'] : null;
        $postal_code = !empty($data['pincode']) ? $data['pincode'] : (!empty($data['postal_code']) ? $data['postal_code'] : null);
        $billing_address_same = $data['billing_address_same'] ?? true;
        $notes = !empty($data['notes']) ? $data['notes'] : null;
        $credit_limit = $data['credit_limit'] ?? 0;
        $credit_period_days = $data['credit_period_days'] ?? 0;
        $opening_balance = $data['opening_balance'] ?? 0;
        $opening_balance_type = $data['opening_balance_type'] ?? 'Debit';
        $customer_name = $data['customer_name'] ?? '';

        $query = "INSERT INTO {$this->table} 
                 (admin_id, customer_name, customer_type, gstin, pan, email, 
                  mobile_primary, mobile_alternate, phone, address_line1, address_line2, 
                  city, state, state_code, postal_code, billing_address_same,
                  credit_limit, credit_period_days, opening_balance, 
                  opening_balance_type, is_active, notes) 
                 VALUES (:admin_id, :customer_name, :customer_type, :gstin, :pan, :email, 
                         :mobile_primary, :mobile_alternate, :phone, :address_line1, :address_line2, 
                         :city, :state, :state_code, :postal_code, :billing_address_same,
                         :credit_limit, :credit_period_days, :opening_balance, 
                         :opening_balance_type, TRUE, :notes)";

        $stmt = $this->db->prepare($query);

        // Use execute with array of parameters instead of bindParam
        // This avoids reference issues with bindParam
        $result = $stmt->execute([
            ':admin_id' => $admin_id,
            ':customer_name' => $customer_name,
            ':customer_type' => $customer_type,
            ':gstin' => $gstin,
            ':pan' => $pan,
            ':email' => $email,
            ':mobile_primary' => $mobile_primary,
            ':mobile_alternate' => $mobile_alternate,
            ':phone' => $phone,
            ':address_line1' => $address_line1,
            ':address_line2' => $address_line2,
            ':city' => $city,
            ':state' => $state,
            ':state_code' => $state_code,
            ':postal_code' => $postal_code,
            ':billing_address_same' => $billing_address_same,
            ':credit_limit' => $credit_limit,
            ':credit_period_days' => $credit_period_days,
            ':opening_balance' => $opening_balance,
            ':opening_balance_type' => $opening_balance_type,
            ':notes' => $notes
        ]);

        if ($result) {
            $customer_id = $this->db->lastInsertId();

            // Create ledger entry
            $this->createLedgerEntry($admin_id, $customer_id, $opening_balance);

            return $customer_id;
        }

        return false;
    }

    /**
     * Update customer
     */
    public function update($admin_id, $customer_id, $data)
    {
        $fields = [];
        $params = [':admin_id' => $admin_id, ':id' => $customer_id];

        $allowed_fields = [
            'customer_name',
            'customer_type',
            'gstin',
            'pan',
            'email',
            'mobile_primary',
            'mobile_alternate',
            'phone',
            'address_line1',
            'address_line2',
            'city',
            'state',
            'state_code',
            'postal_code',
            'billing_address_same',
            'shipping_address_line1',
            'shipping_address_line2',
            'shipping_city',
            'shipping_state',
            'shipping_state_code',
            'shipping_postal_code',
            'credit_limit',
            'credit_period_days',
            'is_active',
            'notes'
        ];

        foreach ($allowed_fields as $field) {
            if (isset($data[$field])) {
                $fields[] = "$field = :$field";
                $params[":$field"] = $data[$field];
            }
        }

        if (empty($fields)) {
            return false;
        }

        $fields[] = "updated_at = NOW()";
        $query = "UPDATE {$this->table} SET " . implode(', ', $fields) .
            " WHERE id = :id AND admin_id = :admin_id";

        $stmt = $this->db->prepare($query);
        return $stmt->execute($params);
    }

    /**
     * Delete customer
     */
    public function delete($admin_id, $customer_id)
    {
        // Soft delete
        $query = "UPDATE {$this->table} 
                 SET is_active = FALSE, updated_at = NOW()
                 WHERE id = :id AND admin_id = :admin_id";

        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':id', $customer_id);
        $stmt->bindParam(':admin_id', $admin_id);

        return $stmt->execute();
    }

    /**
     * Create customer ledger entry
     */
    private function createLedgerEntry($admin_id, $customer_id, $opening_balance)
    {
        $query = "INSERT INTO customer_ledger (admin_id, customer_id, opening_balance, outstanding_balance) 
                 VALUES (:admin_id, :customer_id, :opening_balance, :outstanding_balance)
                 ON DUPLICATE KEY UPDATE 
                 opening_balance = VALUES(opening_balance), 
                 outstanding_balance = VALUES(outstanding_balance)";

        $stmt = $this->db->prepare($query);

        return $stmt->execute([
            ':admin_id' => $admin_id,
            ':customer_id' => $customer_id,
            ':opening_balance' => $opening_balance,
            ':outstanding_balance' => $opening_balance
        ]);
    }
}
?>