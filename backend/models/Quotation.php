<?php
/**
 * Quotation Model
 * Manages quotation generation and data
 */

class Quotation
{

    /**
     * Update terms and conditions for a quotation
     */
    public function updateTerms($quotation_id, $terms)
    {
        $query = "UPDATE {$this->quotation_table} SET terms_and_conditions = :terms WHERE id = :id";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':terms', $terms);
        $stmt->bindParam(':id', $quotation_id);
        return $stmt->execute();
    }
    private $db;
    private $quotation_table = 'quotations';
    private $quotation_items_table = 'quotation_items';

    public function __construct()
    {
        $db_handler = new Database();
        $this->db = $db_handler->connect();
    }

    /**
     * Generate next quotation number
     */
    public function generateQuotationNumber($admin_id)
    {
        try {
            $query = "SELECT MAX(CAST(SUBSTRING_INDEX(quotation_number, '-', -1) AS UNSIGNED)) as last_num 
                     FROM {$this->quotation_table} 
                     WHERE admin_id = :admin_id AND YEAR(quotation_date) = YEAR(NOW())";

            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':admin_id', $admin_id);
            $stmt->execute();

            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $last_num = $result['last_num'] ?? QUOTATION_START_NUMBER - 1;
            $next_num = $last_num + 1;

            $quotation_number = QUOTATION_PREFIX . '-' . date('Y') . '-' . str_pad($next_num, 5, '0', STR_PAD_LEFT);

            return $quotation_number;

        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Create new quotation
     */
    public function create($admin_id, $data)
    {
        try {
            $this->db->beginTransaction();

            $quotation_number = $this->generateQuotationNumber($admin_id);

            if (!$quotation_number) {
                throw new Exception('Failed to generate quotation number');
            }

            $query = "INSERT INTO {$this->quotation_table} 
                     (admin_id, quotation_number, quotation_date, customer_id, validity_date,
                      reference_number, total_taxable_amount, total_cgst, total_sgst, 
                      total_igst, total_tax_amount, grand_total, notes, terms_and_conditions, quotation_status, with_gst) 
                     VALUES (:admin_id, :quotation_number, :quotation_date, :customer_id, :validity_date,
                         :reference_number, 0, 0, 0, 0, 0, 0, :notes, :terms, 'Draft', :with_gst)";

            $stmt = $this->db->prepare($query);

            $validity_date = $data['validity_date'] ?? null;
            $reference_number = $data['reference_number'] ?? null;
            $notes = $data['notes'] ?? null;
            $terms = $data['terms'] ?? null;

            $stmt->bindParam(':admin_id', $admin_id);
            $stmt->bindParam(':quotation_number', $quotation_number);
            $stmt->bindParam(':quotation_date', $data['quotation_date']);
            $stmt->bindParam(':customer_id', $data['customer_id']);
            $stmt->bindParam(':validity_date', $validity_date);
            $stmt->bindParam(':reference_number', $reference_number);
            $stmt->bindParam(':notes', $notes);
            $stmt->bindParam(':terms', $terms);
            $with_gst = isset($data['with_gst']) && $data['with_gst'] ? 1 : 0;
            $stmt->bindParam(':with_gst', $with_gst, PDO::PARAM_INT);

            if (!$stmt->execute()) {
                throw new Exception('Failed to create quotation');
            }

            $quotation_id = $this->db->lastInsertId();

            // Persist quotation items if provided
            if (!empty($data['items']) && is_array($data['items'])) {
                foreach ($data['items'] as $idx => $item) {
                    // Ensure line number is set
                    $item['item_line_number'] = $item['item_line_number'] ?? ($idx + 1);
                    // Normalize price field name to unit_price expected by addItem
                    if (!isset($item['unit_price']) && isset($item['price'])) {
                        $item['unit_price'] = $item['price'];
                    }
                    // Ensure description field is available under 'item_description' (support 'description' from client)
                    if (!isset($item['item_description']) && isset($item['description'])) {
                        $item['item_description'] = $item['description'];
                    }
                    $added = $this->addItem($quotation_id, $item);
                    if ($added !== true && $added !== 1) {
                        $underlying = is_string($added) ? $added : json_encode($added);
                        throw new Exception('Failed to add quotation item at index ' . $idx . '; addItem returned: ' . $underlying);
                    }
                }
                // Recompute totals from the added items
                $this->updateTotals($quotation_id);
            }

            $this->db->commit();

            return $quotation_id;

        } catch (Exception $e) {
            // Log exception details to help diagnose failures during quotation creation
            $this->db->rollBack();
            try {
                $logFile = dirname(__DIR__, 1) . '/logs/error.log';
                $msg = "[quotation-create] " . date('c') . " - Exception: " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine() . "\n" . $e->getTraceAsString() . "\n";
                @file_put_contents($logFile, $msg, FILE_APPEND);
            } catch (Throwable $t) {
                // ignore logging failures
            }
            return false;
        }
    }

    /**
     * Add item to quotation
     */
    public function addItem($quotation_id, $data)
    {
        try {
            // Normalize and validate inputs
            $quantity = isset($data['quantity']) ? (float) $data['quantity'] : 1.0;
            // Support both 'unit_price' and legacy 'price'
            $unit_price = null;
            if (isset($data['unit_price'])) {
                $unit_price = (float) $data['unit_price'];
            } elseif (isset($data['price'])) {
                $unit_price = (float) $data['price'];
            }
            if ($unit_price === null) {
                return 'Missing unit_price for item';
            }

            $cgst_pct = isset($data['cgst_percentage']) ? (float) $data['cgst_percentage'] : 0.0;
            $sgst_pct = isset($data['sgst_percentage']) ? (float) $data['sgst_percentage'] : 0.0;
            $igst_pct = isset($data['igst_percentage']) ? (float) $data['igst_percentage'] : 0.0;

            // If item_id provided but item_name or description missing, try to fetch them from items table
            $item_id = isset($data['item_id']) && $data['item_id'] !== '' ? $data['item_id'] : null;
            // Support both 'item_description' and legacy 'description'
            $item_description = $data['item_description'] ?? $data['description'] ?? null;
            $item_name = $data['item_name'] ?? null;
            $hsn_sac_code = $data['hsn_sac_code'] ?? null;
            if ($item_id !== null && (empty($item_name) || empty($item_description) || empty($hsn_sac_code))) {
                $stmtItem = $this->db->prepare('SELECT item_name, hsn_code, item_description FROM items WHERE id = :id AND admin_id = (SELECT admin_id FROM quotations WHERE id = :qid LIMIT 1) LIMIT 1');
                $stmtItem->bindParam(':id', $item_id);
                $stmtItem->bindParam(':qid', $quotation_id);
                $stmtItem->execute();
                $row = $stmtItem->fetch(PDO::FETCH_ASSOC);
                if ($row) {
                    if (empty($item_name) && isset($row['item_name'])) {
                        $item_name = $row['item_name'];
                    }
                    if (empty($hsn_sac_code) && isset($row['hsn_code'])) {
                        $hsn_sac_code = $row['hsn_code'];
                    }
                    if (empty($item_description) && isset($row['item_description'])) {
                        $item_description = $row['item_description'];
                    }
                }
            }
            if (empty($item_name)) {
                $item_name = $data['item_name'] ?? 'Item';
            }

            $unit_of_measurement = $data['unit_of_measurement'] ?? 'Nos';
            $item_line_number = $data['item_line_number'] ?? null;

            // Calculate tax amounts
            $taxable_amount = $quantity * $unit_price;
            $cgst_amount = ($taxable_amount * $cgst_pct) / 100.0;
            $sgst_amount = ($taxable_amount * $sgst_pct) / 100.0;
            $igst_amount = ($taxable_amount * $igst_pct) / 100.0;
            $total_amount = $taxable_amount + $cgst_amount + $sgst_amount + $igst_amount;

            // Ensure description is a string (avoid inserting NULL) and log a short preview for debugging
            if ($item_description === null) {
                $item_description = '';
            }
            try {
                $preview = substr(strip_tags((string) $item_description), 0, 200);
                $logMsg = "[quotation-item] " . date('c') . " - QID:$quotation_id - item_id:" . ($item_id ?? 'null') . " - item_name:" . ($item_name ?? '') . " - desc_len:" . strlen((string) $item_description) . " - desc_preview:" . $preview . "\n";
                @file_put_contents(dirname(__DIR__, 1) . '/logs/error.log', $logMsg, FILE_APPEND);
            } catch (Throwable $t) {
                // ignore logging errors
            }

            $query = "INSERT INTO {$this->quotation_items_table} 
                     (quotation_id, item_id, item_name, item_description, hsn_sac_code, 
                      quantity, unit_of_measurement, unit_price, taxable_amount,
                      cgst_percentage, cgst_amount, sgst_percentage, sgst_amount,
                      igst_percentage, igst_amount, total_amount, item_line_number) 
                     VALUES (:quotation_id, :item_id, :item_name, :item_description, :hsn_sac_code, 
                             :quantity, :unit_of_measurement, :unit_price, :taxable_amount,
                             :cgst_percentage, :cgst_amount, :sgst_percentage, :sgst_amount,
                             :igst_percentage, :igst_amount, :total_amount, :item_line_number)";

            $stmt = $this->db->prepare($query);

            // Bind all parameters before executing
            $stmt->bindParam(':quotation_id', $quotation_id);
            if ($item_id === null) {
                $stmt->bindValue(':item_id', null, PDO::PARAM_NULL);
            } else {
                $stmt->bindParam(':item_id', $item_id);
            }
            $stmt->bindValue(':item_name', $item_name, PDO::PARAM_STR);
            $stmt->bindValue(':item_description', $item_description, PDO::PARAM_STR);
            $stmt->bindValue(':hsn_sac_code', $hsn_sac_code, PDO::PARAM_STR);
            $stmt->bindValue(':quantity', $quantity);
            $stmt->bindValue(':unit_of_measurement', $unit_of_measurement, PDO::PARAM_STR);
            $stmt->bindValue(':unit_price', $unit_price);
            $stmt->bindValue(':taxable_amount', $taxable_amount);
            $stmt->bindValue(':cgst_percentage', $cgst_pct);
            $stmt->bindValue(':cgst_amount', $cgst_amount);
            $stmt->bindValue(':sgst_percentage', $sgst_pct);
            $stmt->bindValue(':sgst_amount', $sgst_amount);
            $stmt->bindValue(':igst_percentage', $igst_pct);
            $stmt->bindValue(':igst_amount', $igst_amount);
            $stmt->bindValue(':total_amount', $total_amount);
            $stmt->bindValue(':item_line_number', $item_line_number);

            // Execute and log stored preview on success
            if ($stmt->execute()) {
                try {
                    $previewStored = substr(strip_tags((string)$item_description), 0, 200);
                    $logMsg = "[quotation-item-stored] " . date('c') . " - QID:$quotation_id - item_id:" . ($item_id ?? 'null') . " - len:" . strlen((string)$item_description) . " - preview:" . $previewStored . "\n";
                    @file_put_contents(dirname(__DIR__, 1) . '/logs/error.log', $logMsg, FILE_APPEND);
                } catch (Throwable $t) {
                    // ignore logging failures
                }
                return true;
            }
            $stmt->bindValue(':hsn_sac_code', $hsn_sac_code);
            $stmt->bindValue(':quantity', $quantity);
            $stmt->bindValue(':unit_of_measurement', $unit_of_measurement);
            $stmt->bindValue(':unit_price', $unit_price);
            $stmt->bindValue(':taxable_amount', $taxable_amount);
            $stmt->bindValue(':cgst_percentage', $cgst_pct);
            $stmt->bindValue(':cgst_amount', $cgst_amount);
            $stmt->bindValue(':sgst_percentage', $sgst_pct);
            $stmt->bindValue(':sgst_amount', $sgst_amount);
            $stmt->bindValue(':igst_percentage', $igst_pct);
            $stmt->bindValue(':igst_amount', $igst_amount);
            $stmt->bindValue(':total_amount', $total_amount);
            $stmt->bindValue(':item_line_number', $item_line_number);

            if ($stmt->execute()) {
                return true;
            }

            // If execution failed, return error info
            $err = $stmt->errorInfo();
            return 'DB error: ' . ($err[2] ?? json_encode($err));

        } catch (Exception $e) {
            return 'Exception: ' . $e->getMessage();
        }
    }

    /**
     * Get quotation by ID
     */
    public function getById($admin_id, $quotation_id)
    {
        $query = "SELECT q.*, c.customer_name, c.gstin as customer_gstin, c.address_line1 as customer_address,
                    c.city as customer_city, c.state as customer_state, q.validity_date
                FROM {$this->quotation_table} q
                JOIN customers c ON q.customer_id = c.id
                WHERE q.id = :id AND q.admin_id = :admin_id";

        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':id', $quotation_id);
        $stmt->bindParam(':admin_id', $admin_id);
        $stmt->execute();

        $quotation = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($quotation) {
            // Get quotation items
            $items_query = "SELECT * FROM {$this->quotation_items_table} WHERE quotation_id = :quotation_id";
            $items_stmt = $this->db->prepare($items_query);
            $items_stmt->bindParam(':quotation_id', $quotation_id);
            $items_stmt->execute();
            $items = $items_stmt->fetchAll(PDO::FETCH_ASSOC);
            // Ensure all item fields are present for frontend
            foreach ($items as &$item) {
                if (!isset($item['hsn_sac_code']) && isset($item['hsn_code'])) {
                    $item['hsn_sac_code'] = $item['hsn_code'];
                }
                if (!isset($item['unit_of_measurement'])) {
                    $item['unit_of_measurement'] = 'Nos';
                }
                // Ensure description field exists (may be null in DB)
                if (!isset($item['item_description']) || $item['item_description'] === null) {
                    $item['item_description'] = '';
                }
                if (!isset($item['cgst_percentage'])) {
                    $item['cgst_percentage'] = 0;
                }
                if (!isset($item['sgst_percentage'])) {
                    $item['sgst_percentage'] = 0;
                }
                if (!isset($item['igst_percentage'])) {
                    $item['igst_percentage'] = 0;
                }
            }
            $quotation['items'] = $items;

            // Add GST details summary for frontend
            $quotation['with_gst'] = (isset($quotation['with_gst']) && $quotation['with_gst']) ? true : false;
            $quotation['gst_details'] = [
                'total_cgst' => $quotation['total_cgst'] ?? 0,
                'total_sgst' => $quotation['total_sgst'] ?? 0,
                'total_igst' => $quotation['total_igst'] ?? 0,
                'total_tax_amount' => $quotation['total_tax_amount'] ?? 0
            ];
            // Add expiry date for frontend
            $quotation['expiry_date'] = $quotation['validity_date'] ?? null;
        }

        return $quotation;
    }

    /**
     * Get all quotations for admin
     */
    public function getAll($admin_id, $page = 1, $per_page = 20)
    {
        $offset = ($page - 1) * $per_page;

        $query = "SELECT q.id, q.quotation_number, q.quotation_date, q.customer_id, c.customer_name,
                         q.grand_total, q.quotation_status, q.validity_date, q.created_at
                  FROM {$this->quotation_table} q
                  JOIN customers c ON q.customer_id = c.id
                  WHERE q.admin_id = :admin_id
                  ORDER BY q.quotation_date DESC, q.id DESC
                  LIMIT :limit OFFSET :offset";

        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':admin_id', $admin_id);
        $stmt->bindParam(':limit', $per_page, PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $quotations = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Get total count
        $count_query = "SELECT COUNT(*) as total FROM {$this->quotation_table} WHERE admin_id = :admin_id";
        $count_stmt = $this->db->prepare($count_query);
        $count_stmt->bindParam(':admin_id', $admin_id);
        $count_stmt->execute();
        $result = $count_stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'quotations' => $quotations,
            'total' => $result['total']
        ];
    }

    /**
     * Update quotation totals
     */
    public function updateTotals($quotation_id)
    {
        try {
            $query = "SELECT 
                     SUM(taxable_amount) as total_taxable,
                     SUM(cgst_amount) as total_cgst,
                     SUM(sgst_amount) as total_sgst,
                     SUM(igst_amount) as total_igst,
                     SUM(total_amount) as grand_total
                     FROM {$this->quotation_items_table}
                     WHERE quotation_id = :quotation_id";

            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':quotation_id', $quotation_id);
            $stmt->execute();

            $totals = $stmt->fetch(PDO::FETCH_ASSOC);

            $update_query = "UPDATE {$this->quotation_table}
                           SET total_taxable_amount = :taxable,
                               total_cgst = :cgst,
                               total_sgst = :sgst,
                               total_igst = :igst,
                               total_tax_amount = :tax_total,
                               grand_total = :grand_total,
                               updated_at = NOW()
                           WHERE id = :id";

            $update_stmt = $this->db->prepare($update_query);

            $tax_total = ($totals['total_cgst'] ?? 0) + ($totals['total_sgst'] ?? 0) + ($totals['total_igst'] ?? 0);

            $taxable = $totals['total_taxable'] ?? 0;
            $cgst = $totals['total_cgst'] ?? 0;
            $sgst = $totals['total_sgst'] ?? 0;
            $igst = $totals['total_igst'] ?? 0;
            $grand_total = $totals['grand_total'] ?? 0;

            $update_stmt->bindParam(':id', $quotation_id);
            $update_stmt->bindParam(':taxable', $taxable);
            $update_stmt->bindParam(':cgst', $cgst);
            $update_stmt->bindParam(':sgst', $sgst);
            $update_stmt->bindParam(':igst', $igst);
            $update_stmt->bindParam(':tax_total', $tax_total);
            $update_stmt->bindParam(':grand_total', $grand_total);

            return $update_stmt->execute();

        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Delete all items for a quotation
     */
    public function deleteItems($quotation_id)
    {
        try {
            $stmt = $this->db->prepare("DELETE FROM {$this->quotation_items_table} WHERE quotation_id = :qid");
            $stmt->bindParam(':qid', $quotation_id);
            return $stmt->execute();
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Update quotation and its items (if items provided replace them)
     */
    public function update($admin_id, $quotation_id, $data)
    {
        try {
            $this->db->beginTransaction();

            // Prepare update fields
            $quotation_date = $data['quotation_date'] ?? null;
            $customer_id = $data['customer_id'] ?? null;
            $validity_date = $data['valid_date'] ?? ($data['validity_date'] ?? null);
            $reference_number = $data['reference_number'] ?? null;
            $notes = $data['notes'] ?? null;
            $terms = $data['terms'] ?? null;
            $with_gst = isset($data['with_gst']) && $data['with_gst'] ? 1 : 0;
            $quotation_status = $data['quotation_status'] ?? null;

            $query = "UPDATE {$this->quotation_table} SET 
                     quotation_date = :quotation_date,
                     customer_id = :customer_id,
                     validity_date = :validity_date,
                     reference_number = :reference_number,
                     notes = :notes,
                     terms_and_conditions = :terms,
                     with_gst = :with_gst
                     " . ($quotation_status !== null ? ", quotation_status = :quotation_status" : "") . "
                     WHERE id = :id AND admin_id = :admin_id";

            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':quotation_date', $quotation_date);
            $stmt->bindParam(':customer_id', $customer_id);
            $stmt->bindParam(':validity_date', $validity_date);
            $stmt->bindParam(':reference_number', $reference_number);
            $stmt->bindParam(':notes', $notes);
            $stmt->bindParam(':terms', $terms);
            $stmt->bindParam(':with_gst', $with_gst, PDO::PARAM_INT);
            if ($quotation_status !== null) {
                $stmt->bindParam(':quotation_status', $quotation_status);
            }
            $stmt->bindParam(':id', $quotation_id);
            $stmt->bindParam(':admin_id', $admin_id);

            if (!$stmt->execute()) {
                $this->db->rollBack();
                return false;
            }

            // If items provided, replace them
            if (!empty($data['items']) && is_array($data['items'])) {
                // Delete existing items
                if (!$this->deleteItems($quotation_id)) {
                    $this->db->rollBack();
                    return false;
                }
                // Add provided items
                foreach ($data['items'] as $idx => $item) {
                    $item['item_line_number'] = $item['item_line_number'] ?? ($idx + 1);
                    if (!isset($item['unit_price']) && isset($item['price'])) {
                        $item['unit_price'] = $item['price'];
                    }
                    $added = $this->addItem($quotation_id, $item);
                    if ($added !== true && $added !== 1) {
                        $this->db->rollBack();
                        return $added; // return error string
                    }
                }
                // Recompute totals
                if (!$this->updateTotals($quotation_id)) {
                    $this->db->rollBack();
                    return false;
                }
            }

            $this->db->commit();
            return true;

        } catch (Exception $e) {
            try {
                $this->db->rollBack();
            } catch (Throwable $t) {
            }
            return false;
        }
    }
}
?>