<?php
/**
 * Invoice Model
 * Manages invoice generation and data
 */


class Invoice
{
    /**
     * Update invoice totals with provided values
     */
    public function updateTotals($invoice_id, $total_taxable = null, $total_cgst = null, $total_sgst = null, $total_igst = null, $total_tax = null, $grand_total = null)
    {
        try {
            // If totals aren't provided, compute from invoice_items
            if ($total_taxable === null) {
                $query = "SELECT 
                            SUM(taxable_amount) as total_taxable,
                            SUM(cgst_amount) as total_cgst,
                            SUM(sgst_amount) as total_sgst,
                            SUM(igst_amount) as total_igst,
                            SUM(total_amount) as grand_total
                          FROM {$this->invoice_items_table} WHERE invoice_id = :invoice_id";

                $stmt = $this->db->prepare($query);
                $stmt->bindParam(':invoice_id', $invoice_id);
                $stmt->execute();
                $result = $stmt->fetch(PDO::FETCH_ASSOC);

                $total_taxable = (float) ($result['total_taxable'] ?? 0);
                $total_cgst = (float) ($result['total_cgst'] ?? 0);
                $total_sgst = (float) ($result['total_sgst'] ?? 0);
                $total_igst = (float) ($result['total_igst'] ?? 0);
                $grand_total = (float) ($result['grand_total'] ?? 0);

                $total_tax = $total_cgst + $total_sgst + $total_igst;
            }

            $update_query = "UPDATE {$this->invoice_table}
                           SET total_taxable_amount = :taxable,
                               total_cgst = :cgst,
                               total_sgst = :sgst,
                               total_igst = :igst,
                               total_tax_amount = :tax_total,
                               grand_total = :grand_total,
                               updated_at = NOW()
                           WHERE id = :id";

            $stmt = $this->db->prepare($update_query);
            $stmt->bindParam(':taxable', $total_taxable);
            $stmt->bindParam(':cgst', $total_cgst);
            $stmt->bindParam(':sgst', $total_sgst);
            $stmt->bindParam(':igst', $total_igst);
            $stmt->bindParam(':tax_total', $total_tax);
            $stmt->bindParam(':grand_total', $grand_total);
            $stmt->bindParam(':id', $invoice_id);
            return $stmt->execute();
        } catch (Exception $e) {
            return 'DB_ERROR: ' . $e->getMessage();
        }
    }

    private $db;
    private $invoice_table = 'invoices';
    private $invoice_items_table = 'invoice_items';

    public function generateInvoiceNumber($admin_id)
    {
        try {
            // Lock table to prevent duplicate numbers
            $this->db->query("LOCK TABLES {$this->invoice_table} WRITE");

            // Get latest invoice number for this admin and year
            $query = "SELECT MAX(CAST(SUBSTRING_INDEX(invoice_number, '-', -1) AS UNSIGNED)) as last_num 
                     FROM {$this->invoice_table} 
                     WHERE admin_id = :admin_id AND YEAR(invoice_date) = YEAR(NOW())";

            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':admin_id', $admin_id);
            $stmt->execute();

            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $last_num = $result['last_num'] ?? 0;
            $next_num = $last_num + 1;

            // Generate invoice number (e.g., INV-2026-00001)
            $invoice_number = 'INV-' . date('Y') . '-' . str_pad($next_num, 5, '0', STR_PAD_LEFT);

            $this->db->query("UNLOCK TABLES");

            return $invoice_number;
        } catch (Exception $e) {
            $this->db->query("UNLOCK TABLES");
            return false;
        }
    }

    public function __construct()
    {
        $db_handler = new Database();
        $this->db = $db_handler->connect();
    }


    public function create($admin_id, $data)
    {
        try {
            // Generate invoice number BEFORE starting transaction (LOCK TABLES breaks transaction state)
            $invoice_number = $this->generateInvoiceNumber($admin_id);

            if (!$invoice_number) {
                throw new Exception('Failed to generate invoice number');
            }

            $this->db->beginTransaction();

            $query = "INSERT INTO {$this->invoice_table} 
                     (admin_id, invoice_number, invoice_date, customer_id, invoice_type, 
                      supply_type, delivery_note, buyer_order_no, buyer_order_date,
                      reference_number, reference_date, total_taxable_amount, 
                      total_cgst, total_sgst, total_igst, total_tax_amount, grand_total,
                      notes, invoice_status, payment_status) 
                     VALUES (:admin_id, :invoice_number, :invoice_date, :customer_id, :invoice_type, 
                             :supply_type, :delivery_note, :buyer_order_no, :buyer_order_date,
                             :reference_number, :reference_date, 0, 0, 0, 0, 0, 0,
                             :notes, 'Draft', 'Unpaid')";

            $stmt = $this->db->prepare($query);

            $invoice_type = $data['invoice_type'] ?? 'Tax Invoice';
            $supply_type = $data['supply_type'] ?? 'Intra-State';
            $delivery_note = $data['delivery_note'] ?? null;
            $buyer_order_no = $data['buyer_order_no'] ?? null;
            $buyer_order_date = $data['buyer_order_date'] ?? null;
            $reference_number = $data['reference_number'] ?? null;
            $reference_date = $data['reference_date'] ?? null;
            $notes = $data['notes'] ?? null;

            $stmt->bindParam(':admin_id', $admin_id);
            $stmt->bindParam(':invoice_number', $invoice_number);
            $stmt->bindParam(':invoice_date', $data['invoice_date']);
            $stmt->bindParam(':customer_id', $data['customer_id']);
            $stmt->bindParam(':invoice_type', $invoice_type);
            $stmt->bindParam(':supply_type', $supply_type);
            $stmt->bindParam(':delivery_note', $delivery_note);
            $stmt->bindParam(':buyer_order_no', $buyer_order_no);
            $stmt->bindParam(':buyer_order_date', $buyer_order_date);
            $stmt->bindParam(':reference_number', $reference_number);
            $stmt->bindParam(':reference_date', $reference_date);
            $stmt->bindParam(':notes', $notes);

            if (!$stmt->execute()) {
                throw new Exception('Failed to create invoice');
            }

            $invoice_id = $this->db->lastInsertId();

            // Persist invoice items if provided
            $total_taxable = 0;
            $total_cgst = 0;
            $total_sgst = 0;
            $total_igst = 0;

            if (!empty($data['items']) && is_array($data['items'])) {
                foreach ($data['items'] as $idx => $item) {
                    // Ensure line number is set
                    $item['item_line_number'] = $item['item_line_number'] ?? ($idx + 1);

                    $added = $this->addItem($invoice_id, $admin_id, $item);
                    if ($added !== true && $added !== 1) {
                        // Propagate underlying DB error (if available) for easier debugging
                        $underlying = is_string($added) ? $added : json_encode($added);
                        throw new Exception('Failed to add invoice item at index ' . $idx . '; addItem returned: ' . $underlying);
                    }

                    // Recompute totals consistently with addItem
                    $quantity = $item['quantity'] ?? 0;
                    $unit_price = $item['unit_price'] ?? 0;
                    $taxable = $quantity * $unit_price;
                    $cgst = $taxable * (($item['cgst_percentage'] ?? 0) / 100);
                    $sgst = $taxable * (($item['sgst_percentage'] ?? 0) / 100);
                    $igst = $taxable * (($item['igst_percentage'] ?? 0) / 100);

                    $total_taxable += $taxable;
                    $total_cgst += $cgst;
                    $total_sgst += $sgst;
                    $total_igst += $igst;
                }

                $total_tax = $total_cgst + $total_sgst + $total_igst;
                $grand_total = $total_taxable + $total_tax;

                // Update invoice totals
                $this->updateTotals($invoice_id, $total_taxable, $total_cgst, $total_sgst, $total_igst, $total_tax, $grand_total);
            }

            if ($this->db->inTransaction()) {
                $this->db->commit();
            }

            return $invoice_id;

        } catch (Exception $e) {
            // Only attempt rollback if a transaction is active
            try {
                if ($this->db->inTransaction()) {
                    $this->db->rollBack();
                }
            } catch (Exception $ex) {
                // Ignore rollback errors
            }
            // Return the error message for debugging
            return 'DB_ERROR: ' . $e->getMessage();
        }
    }

    /**
     * Add item to invoice
     */
    public function addItem($invoice_id, $admin_id, $data)
    {
        try {
            $query = "INSERT INTO {$this->invoice_items_table} 
                     (invoice_id, item_id, item_name, item_description, hsn_sac_code, quantity, 
                      unit_of_measurement, unit_price, taxable_amount,
                      cgst_percentage, cgst_amount, sgst_percentage, sgst_amount,
                      igst_percentage, igst_amount, total_amount, batch_number,
                      expiry_date, serial_number, item_line_number) 
                     VALUES (:invoice_id, :item_id, :item_name, :item_description, :hsn_sac_code, :quantity,
                             :unit_of_measurement, :unit_price, :taxable_amount,
                             :cgst_percentage, :cgst_amount, :sgst_percentage, :sgst_amount,
                             :igst_percentage, :igst_amount, :total_amount, :batch_number,
                             :expiry_date, :serial_number, :item_line_number)";

            $stmt = $this->db->prepare($query);

            // Calculate tax amounts
            $taxable_amount = $data['quantity'] * $data['unit_price'];
            $cgst_amount = ($taxable_amount * $data['cgst_percentage']) / 100;
            $sgst_amount = ($taxable_amount * $data['sgst_percentage']) / 100;
            $igst_amount = ($taxable_amount * $data['igst_percentage']) / 100;
            $total_amount = $taxable_amount + $cgst_amount + $sgst_amount + $igst_amount;

            // Normalize item fields and ensure optional fields are safe
            $item_id = isset($data['item_id']) && $data['item_id'] !== '' ? $data['item_id'] : null;
            $item_name = $data['item_name'] ?? 'Item';
            $item_description = $data['item_description'] ?? null;
            $hsn_sac_code = $data['hsn_sac_code'] ?? null;
            $quantity = isset($data['quantity']) ? $data['quantity'] : 0;
            $unit_of_measurement = $data['unit_of_measurement'] ?? 'Nos';
            $unit_price = isset($data['unit_price']) ? $data['unit_price'] : 0;
            $cgst_percentage = isset($data['cgst_percentage']) ? $data['cgst_percentage'] : 0;
            $sgst_percentage = isset($data['sgst_percentage']) ? $data['sgst_percentage'] : 0;
            $igst_percentage = isset($data['igst_percentage']) ? $data['igst_percentage'] : 0;
            $batch_number = $data['batch_number'] ?? null;
            $expiry_date = $data['expiry_date'] ?? null;
            $serial_number = $data['serial_number'] ?? null;
            $item_line_number = $data['item_line_number'] ?? null;

            $stmt->bindParam(':invoice_id', $invoice_id);
            // Bind item_id with explicit PDO::PARAM_NULL when null
            if ($item_id === null) {
                $stmt->bindValue(':item_id', null, PDO::PARAM_NULL);
            } else {
                $stmt->bindParam(':item_id', $item_id);
            }
            $stmt->bindParam(':item_name', $item_name);
            $stmt->bindParam(':item_description', $item_description);
            $stmt->bindParam(':hsn_sac_code', $hsn_sac_code);
            $stmt->bindParam(':quantity', $quantity);
            $stmt->bindParam(':unit_of_measurement', $unit_of_measurement);
            $stmt->bindParam(':unit_price', $unit_price);
            $stmt->bindParam(':taxable_amount', $taxable_amount);
            $stmt->bindParam(':cgst_percentage', $cgst_percentage);
            $stmt->bindParam(':cgst_amount', $cgst_amount);
            $stmt->bindParam(':sgst_percentage', $sgst_percentage);
            $stmt->bindParam(':sgst_amount', $sgst_amount);
            $stmt->bindParam(':igst_percentage', $igst_percentage);
            $stmt->bindParam(':igst_amount', $igst_amount);
            $stmt->bindParam(':total_amount', $total_amount);
            $stmt->bindParam(':batch_number', $batch_number);
            $stmt->bindParam(':expiry_date', $expiry_date);
            $stmt->bindParam(':serial_number', $serial_number);
            $stmt->bindParam(':item_line_number', $item_line_number);

            return $stmt->execute();

        } catch (Exception $e) {
            return 'DB_ERROR: ' . $e->getMessage();
        }
    }

    /**
     * Get invoice by ID with items
     */
    public function getById($admin_id, $invoice_id)
    {
        $query = "SELECT i.*, c.customer_name, c.gstin as customer_gstin, c.address_line1 as customer_address,
                         c.city as customer_city, c.state as customer_state, c.state_code as customer_state_code,
                         c.postal_code as customer_postal_code, c.email as customer_email, 
                         c.mobile_primary as customer_mobile
                  FROM {$this->invoice_table} i
                  JOIN customers c ON i.customer_id = c.id
                  WHERE i.id = :id AND i.admin_id = :admin_id";

        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':id', $invoice_id);
        $stmt->bindParam(':admin_id', $admin_id);
        $stmt->execute();

        $invoice = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($invoice) {
            // Get invoice items
            $items_query = "SELECT * FROM {$this->invoice_items_table} WHERE invoice_id = :invoice_id ORDER BY item_line_number";
            $items_stmt = $this->db->prepare($items_query);
            $items_stmt->bindParam(':invoice_id', $invoice_id);
            $items_stmt->execute();

            $items = $items_stmt->fetchAll(PDO::FETCH_ASSOC);
            // For each item, fetch item_description from items table
            foreach ($items as &$item) {
                if (!empty($item['item_id'])) {
                    $desc_query = "SELECT item_description FROM items WHERE id = :item_id AND admin_id = :admin_id";
                    $desc_stmt = $this->db->prepare($desc_query);
                    $desc_stmt->bindParam(':item_id', $item['item_id']);
                    $desc_stmt->bindParam(':admin_id', $admin_id);
                    $desc_stmt->execute();
                    $desc_result = $desc_stmt->fetch(PDO::FETCH_ASSOC);
                    $item['item_description'] = $desc_result['item_description'] ?? $item['item_description'] ?? null;
                } else {
                    $item['item_description'] = $item['item_description'] ?? null;
                }
            }
            $invoice['items'] = $items;

            // Include payments summary if payments table exists
            try {
                require_once __DIR__ . '/Payment.php';
                $paymentModel = new Payment();
                $received = $paymentModel->sumByInvoice($invoice_id);
                $invoice['received_amount'] = number_format((float) $received, 2, '.', '');
                $invoice['pending_amount'] = number_format(max(0, $invoice['grand_total'] - $received), 2, '.', '');
                $invoice['payments'] = $paymentModel->getByInvoice($invoice_id);
            } catch (Exception $e) {
                // Ignore if payments model isn't available
                $invoice['received_amount'] = 0;
                $invoice['pending_amount'] = $invoice['grand_total'] ?? 0;
                $invoice['payments'] = [];
            }
        }

        return $invoice;
    }

    /**
     * Get all invoices for admin
     */
    public function getAll($admin_id, $page = 1, $per_page = 20)
    {
        $offset = ($page - 1) * $per_page;

        $query = "SELECT i.id, i.invoice_number, i.invoice_date, i.customer_id, c.customer_name,
                         i.grand_total, i.invoice_status, i.payment_status, i.created_at
                  FROM {$this->invoice_table} i
                  JOIN customers c ON i.customer_id = c.id
                  WHERE i.admin_id = :admin_id
                  ORDER BY i.invoice_date DESC, i.id DESC
                  LIMIT :limit OFFSET :offset";

        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':admin_id', $admin_id);
        $stmt->bindParam(':limit', $per_page, PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $invoices = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Get total count
        $count_query = "SELECT COUNT(*) as total FROM {$this->invoice_table} WHERE admin_id = :admin_id";
        $count_stmt = $this->db->prepare($count_query);
        $count_stmt->bindParam(':admin_id', $admin_id);
        $count_stmt->execute();
        $result = $count_stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'invoices' => $invoices,
            'total' => $result['total']
        ];
    }


    /**
     * Finalize invoice (generate/send)
     */
    public function finalize($admin_id, $invoice_id)
    {
        $query = "UPDATE {$this->invoice_table} 
                 SET invoice_status = 'Generated', updated_at = NOW()
                 WHERE id = :id AND admin_id = :admin_id";

        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':id', $invoice_id);
        $stmt->bindParam(':admin_id', $admin_id);

        return $stmt->execute();
    }
}
?>