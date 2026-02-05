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
            $this->db->rollBack();
            return false;
        }
    }

    /**
     * Add item to quotation
     */
    public function addItem($quotation_id, $data)
    {
        try {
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

            // Calculate tax amounts
            $taxable_amount = $data['quantity'] * $data['unit_price'];
            $cgst_amount = ($taxable_amount * $data['cgst_percentage']) / 100;
            $sgst_amount = ($taxable_amount * $data['sgst_percentage']) / 100;
            $igst_amount = ($taxable_amount * $data['igst_percentage']) / 100;
            $total_amount = $taxable_amount + $cgst_amount + $sgst_amount + $igst_amount;

            $item_id = isset($data['item_id']) && $data['item_id'] !== '' ? $data['item_id'] : null;
            $item_description = $data['item_description'] ?? null;
            $hsn_sac_code = $data['hsn_sac_code'] ?? null;
            $unit_of_measurement = $data['unit_of_measurement'] ?? 'Nos';
            $item_line_number = $data['item_line_number'] ?? null;

            $stmt->bindParam(':quotation_id', $quotation_id);
            if ($item_id === null) {
                $stmt->bindValue(':item_id', null, PDO::PARAM_NULL);
            } else {
                $stmt->bindParam(':item_id', $item_id);
            }
            $stmt->bindParam(':item_name', $data['item_name']);
            $stmt->bindParam(':item_description', $item_description);
            $stmt->bindParam(':hsn_sac_code', $hsn_sac_code);
            $stmt->bindParam(':quantity', $data['quantity']);
            $stmt->bindParam(':unit_of_measurement', $unit_of_measurement);
            $stmt->bindParam(':unit_price', $data['unit_price']);
            $stmt->bindParam(':taxable_amount', $taxable_amount);
            $stmt->bindParam(':cgst_percentage', $data['cgst_percentage']);
            $stmt->bindParam(':cgst_amount', $cgst_amount);
            $stmt->bindParam(':sgst_percentage', $data['sgst_percentage']);
            $stmt->bindParam(':sgst_amount', $sgst_amount);
            $stmt->bindParam(':igst_percentage', $data['igst_percentage']);
            $stmt->bindParam(':igst_amount', $igst_amount);
            $stmt->bindParam(':total_amount', $total_amount);
            $stmt->bindParam(':item_line_number', $item_line_number);

            return $stmt->execute();

        } catch (Exception $e) {
            return false;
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
}
?>