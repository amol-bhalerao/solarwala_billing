<?php
/**
 * E-Way Bill Model
 * Manages e-Way bill generation for transport/supply
 */

class EwayBill
{
    private $db;
    private $table = 'eway_bills';

    public function __construct()
    {
        $db_handler = new Database();
        $this->db = $db_handler->connect();
    }

    /**
     * Generate e-Way bill number
     */
    public function generateEwayBillNumber($admin_id)
    {
        try {
            // Get latest e-Way bill number
            $query = "SELECT MAX(CAST(SUBSTRING_INDEX(eway_bill_number, '-', -1) AS UNSIGNED)) as last_num 
                     FROM {$this->table} 
                     WHERE admin_id = :admin_id AND YEAR(eway_bill_date) = YEAR(NOW())";

            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':admin_id', $admin_id);
            $stmt->execute();

            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $last_num = $result['last_num'] ?? 0;
            $next_num = $last_num + 1;

            // Generate e-Way bill number
            $eway_bill_number = EWAY_BILL_PREFIX . '-' . date('Y') . '-' . str_pad($next_num, 8, '0', STR_PAD_LEFT);

            return $eway_bill_number;

        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Create e-Way bill from invoice
     */
    public function createFromInvoice($admin_id, $invoice_id, $data)
    {
        try {
            // Get invoice details
            $invoice_query = "SELECT i.*, bs.address_line1 as from_address, bs.state as from_state, 
                             bs.state_code as from_state_code
                         FROM invoices i
                         JOIN business_setup bs ON i.admin_id = bs.admin_id
                         WHERE i.id = :id AND i.admin_id = :admin_id";

            $invoice_stmt = $this->db->prepare($invoice_query);
            $invoice_stmt->bindParam(':id', $invoice_id);
            $invoice_stmt->bindParam(':admin_id', $admin_id);
            $invoice_stmt->execute();

            $invoice = $invoice_stmt->fetch(PDO::FETCH_ASSOC);

            if (!$invoice) {
                throw new Exception('Invoice not found');
            }

            // Generate e-Way bill number
            $eway_bill_number = $this->generateEwayBillNumber($admin_id);

            if (!$eway_bill_number) {
                throw new Exception('Failed to generate e-Way bill number');
            }

            // Get to address from customer
            $customer_query = "SELECT address_line1, city, state, state_code, postal_code 
                              FROM customers 
                              WHERE id = :id";

            $customer_stmt = $this->db->prepare($customer_query);
            $customer_stmt->bindParam(':id', $invoice['customer_id']);
            $customer_stmt->execute();

            $customer = $customer_stmt->fetch(PDO::FETCH_ASSOC);

            // Calculate validity
            $distance = $data['distance_km'] ?? 100;
            $hours_validity = (int) ceil($distance / 100); // 1 hour per 100 km
            $validity_from = new DateTime();
            $validity_to = clone $validity_from;
            $validity_to->modify("+{$hours_validity} hours");

            $query = "INSERT INTO {$this->table} 
                     (admin_id, invoice_id, eway_bill_number, eway_bill_date, 
                      supply_type, transaction_type, sub_transaction_type,
                      from_address, from_state, from_state_code,
                      to_address, to_state, to_state_code, distance_km,
                      vehicle_number, vehicle_type, transporter_id,
                      gst_in_transporter, transporter_name,
                      eway_bill_validity_from, eway_bill_validity_to, eway_bill_status) 
                     VALUES (:admin_id, :invoice_id, :eway_bill_number, NOW(),
                             :supply_type, :transaction_type, :sub_transaction_type,
                             :from_address, :from_state, :from_state_code,
                             :to_address, :to_state, :to_state_code, :distance_km,
                             :vehicle_number, :vehicle_type, :transporter_id,
                             :gst_in_transporter, :transporter_name,
                             :eway_bill_validity_from, :eway_bill_validity_to, 'Generated')";

            $stmt = $this->db->prepare($query);

            $supply_type = $data['supply_type'] ?? 'Outward-Supply';
            $transaction_type = $data['transaction_type'] ?? 'Regular';
            $sub_transaction_type = $data['sub_transaction_type'] ?? 'Supply';
            $vehicle_number = $data['vehicle_number'] ?? null;
            $vehicle_type = $data['vehicle_type'] ?? null;
            $transporter_id = $data['transporter_id'] ?? null;
            $gst_in_transporter = $data['gst_in_transporter'] ?? null;
            $transporter_name = $data['transporter_name'] ?? null;

            $stmt->bindParam(':admin_id', $admin_id);
            $stmt->bindParam(':invoice_id', $invoice_id);
            $stmt->bindParam(':eway_bill_number', $eway_bill_number);
            $stmt->bindParam(':supply_type', $supply_type);
            $stmt->bindParam(':transaction_type', $transaction_type);
            $stmt->bindParam(':sub_transaction_type', $sub_transaction_type);
            $stmt->bindValue(':from_address', $invoice['from_address']);
            $stmt->bindValue(':from_state', $invoice['from_state']);
            $stmt->bindValue(':from_state_code', $invoice['from_state_code']);
            $stmt->bindValue(':to_address', $customer['address_line1']);
            $stmt->bindValue(':to_state', $customer['state']);
            $stmt->bindValue(':to_state_code', $customer['state_code']);
            $stmt->bindParam(':distance_km', $distance, PDO::PARAM_INT);
            $stmt->bindParam(':vehicle_number', $vehicle_number);
            $stmt->bindParam(':vehicle_type', $vehicle_type);
            $stmt->bindParam(':transporter_id', $transporter_id, PDO::PARAM_INT);
            $stmt->bindParam(':gst_in_transporter', $gst_in_transporter);
            $stmt->bindParam(':transporter_name', $transporter_name);
            $stmt->bindValue(':eway_bill_validity_from', $validity_from->format('Y-m-d H:i:s'));
            $stmt->bindValue(':eway_bill_validity_to', $validity_to->format('Y-m-d H:i:s'));


            if ($stmt->execute()) {
                $eway_bill_id = $this->db->lastInsertId();
                // Copy invoice items to eway_bill_items
                $this->copyInvoiceItems($eway_bill_id, $invoice_id);
                return $eway_bill_id;
            }

            throw new Exception('Failed to create e-Way bill');

        } catch (Exception $e) {
            throw $e;
        }
    }

    /**
     * Get e-Way bill by ID
     */
    public function getById($admin_id, $eway_bill_id)
    {
        $query = "SELECT * FROM {$this->table} WHERE id = :id AND admin_id = :admin_id";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':id', $eway_bill_id);
        $stmt->bindParam(':admin_id', $admin_id);
        $stmt->execute();
        $eway_bill = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($eway_bill) {
            // Fetch items
            $eway_bill['items'] = $this->getItems($eway_bill_id);

            // Fetch shipper (business_setup)
            $bs_query = "SELECT business_name, gstin, address_line1, address_line2, city, state, state_code, postal_code, email, contact_number FROM business_setup WHERE admin_id = :admin_id LIMIT 1";
            $bs_stmt = $this->db->prepare($bs_query);
            $bs_stmt->bindParam(':admin_id', $admin_id);
            $bs_stmt->execute();
            $business = $bs_stmt->fetch(PDO::FETCH_ASSOC);

            // Fetch receiver (customer)
            $cust_query = "SELECT customer_name, gstin, address_line1, address_line2, city, state, state_code, postal_code, email, mobile_primary FROM customers WHERE id = :id LIMIT 1";
            $cust_stmt = $this->db->prepare($cust_query);
            $custId = $eway_bill['invoice_id'] ? $this->getInvoiceCustomerId($eway_bill['invoice_id']) : 0;
            $cust_stmt->bindParam(':id', $custId);
            $cust_stmt->execute();
            $customer = $cust_stmt->fetch(PDO::FETCH_ASSOC);

            // Fetch invoice details
            $inv_query = "SELECT invoice_number, invoice_date, total_taxable_amount, total_cgst, total_sgst, total_igst, total_tax_amount, grand_total FROM invoices WHERE id = :id LIMIT 1";
            $inv_stmt = $this->db->prepare($inv_query);
            $invId = $eway_bill['invoice_id'];
            $inv_stmt->bindParam(':id', $invId);
            $inv_stmt->execute();
            $invoice = $inv_stmt->fetch(PDO::FETCH_ASSOC);

            // GST summary and invoice value
            $gst_total = 0;
            $invoice_value = 0;
            foreach ($eway_bill['items'] as $item) {
                $gst_total += ($item['cgst_amount'] ?? 0) + ($item['sgst_amount'] ?? 0) + ($item['igst_amount'] ?? 0);
                $invoice_value += $item['total_amount'] ?? 0;
            }

            // Attach details
            $eway_bill['from_trader_name'] = $business['business_name'] ?? '';
            $eway_bill['from_gst_in'] = $business['gstin'] ?? '';
            $eway_bill['from_address'] = $business['address_line1'] ?? '';
            $eway_bill['from_city'] = $business['city'] ?? '';
            $eway_bill['from_state'] = $business['state'] ?? '';
            $eway_bill['from_state_code'] = $business['state_code'] ?? '';
            $eway_bill['from_pincode'] = $business['postal_code'] ?? '';
            $eway_bill['from_email'] = $business['email'] ?? '';
            $eway_bill['from_phone'] = $business['contact_number'] ?? '';

            $eway_bill['to_trader_name'] = $customer['customer_name'] ?? '';
            $eway_bill['to_gst_in'] = $customer['gstin'] ?? '';
            $eway_bill['to_address'] = $customer['address_line1'] ?? '';
            $eway_bill['to_city'] = $customer['city'] ?? '';
            $eway_bill['to_state'] = $customer['state'] ?? '';
            $eway_bill['to_state_code'] = $customer['state_code'] ?? '';
            $eway_bill['to_pincode'] = $customer['postal_code'] ?? '';
            $eway_bill['to_email'] = $customer['email'] ?? '';
            $eway_bill['to_phone'] = $customer['mobile_primary'] ?? '';

            $eway_bill['invoice_number'] = $invoice['invoice_number'] ?? '';
            $eway_bill['invoice_date'] = $invoice['invoice_date'] ?? '';
            $eway_bill['invoice_value'] = $invoice_value;
            $eway_bill['gst_total'] = $gst_total;
            $eway_bill['total_taxable_amount'] = $invoice['total_taxable_amount'] ?? 0;
            $eway_bill['total_cgst'] = $invoice['total_cgst'] ?? 0;
            $eway_bill['total_sgst'] = $invoice['total_sgst'] ?? 0;
            $eway_bill['total_igst'] = $invoice['total_igst'] ?? 0;
            $eway_bill['total_tax_amount'] = $invoice['total_tax_amount'] ?? 0;
            $eway_bill['grand_total'] = $invoice['grand_total'] ?? 0;
        }
        return $eway_bill;
    }

    // Helper to get customer_id from invoice
    private function getInvoiceCustomerId($invoice_id)
    {
        $query = "SELECT customer_id FROM invoices WHERE id = :id LIMIT 1";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':id', $invoice_id);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? $row['customer_id'] : 0;
    }

    /**
     * Get e-Way bill by invoice ID
     */
    public function getByInvoiceId($admin_id, $invoice_id)
    {
        $query = "SELECT * FROM {$this->table} WHERE invoice_id = :invoice_id AND admin_id = :admin_id ORDER BY created_at DESC LIMIT 1";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':invoice_id', $invoice_id);
        $stmt->bindParam(':admin_id', $admin_id);
        $stmt->execute();
        $eway_bill = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($eway_bill) {
            // Fetch items
            $eway_bill['items'] = $this->getItems($eway_bill['id']);

            // Fetch shipper (business_setup)
            $bs_query = "SELECT business_name, gstin, address_line1, address_line2, city, state, state_code, postal_code, email, contact_number FROM business_setup WHERE admin_id = :admin_id LIMIT 1";
            $bs_stmt = $this->db->prepare($bs_query);
            $bs_stmt->bindParam(':admin_id', $admin_id);
            $bs_stmt->execute();
            $business = $bs_stmt->fetch(PDO::FETCH_ASSOC);

            // Fetch receiver (customer)
            $cust_query = "SELECT customer_name, gstin, address_line1, address_line2, city, state, state_code, postal_code, email, mobile_primary FROM customers WHERE id = :id LIMIT 1";
            $cust_stmt = $this->db->prepare($cust_query);
            $custId = $eway_bill['invoice_id'] ? $this->getInvoiceCustomerId($eway_bill['invoice_id']) : 0;
            $cust_stmt->bindParam(':id', $custId);
            $cust_stmt->execute();
            $customer = $cust_stmt->fetch(PDO::FETCH_ASSOC);

            // Fetch invoice details
            $inv_query = "SELECT invoice_number, invoice_date, total_taxable_amount, total_cgst, total_sgst, total_igst, total_tax_amount, grand_total FROM invoices WHERE id = :id LIMIT 1";
            $inv_stmt = $this->db->prepare($inv_query);
            $invId = $eway_bill['invoice_id'];
            $inv_stmt->bindParam(':id', $invId);
            $inv_stmt->execute();
            $invoice = $inv_stmt->fetch(PDO::FETCH_ASSOC);

            // GST summary and invoice value
            $gst_total = 0;
            $invoice_value = 0;
            foreach ($eway_bill['items'] as $item) {
                $gst_total += ($item['cgst_amount'] ?? 0) + ($item['sgst_amount'] ?? 0) + ($item['igst_amount'] ?? 0);
                $invoice_value += $item['total_amount'] ?? 0;
            }

            // Attach details
            $eway_bill['from_trader_name'] = $business['business_name'] ?? '';
            $eway_bill['from_gst_in'] = $business['gstin'] ?? '';
            $eway_bill['from_address'] = $business['address_line1'] ?? '';
            $eway_bill['from_city'] = $business['city'] ?? '';
            $eway_bill['from_state'] = $business['state'] ?? '';
            $eway_bill['from_state_code'] = $business['state_code'] ?? '';
            $eway_bill['from_pincode'] = $business['postal_code'] ?? '';
            $eway_bill['from_email'] = $business['email'] ?? '';
            $eway_bill['from_phone'] = $business['contact_number'] ?? '';

            $eway_bill['to_trader_name'] = $customer['customer_name'] ?? '';
            $eway_bill['to_gst_in'] = $customer['gstin'] ?? '';
            $eway_bill['to_address'] = $customer['address_line1'] ?? '';
            $eway_bill['to_city'] = $customer['city'] ?? '';
            $eway_bill['to_state'] = $customer['state'] ?? '';
            $eway_bill['to_state_code'] = $customer['state_code'] ?? '';
            $eway_bill['to_pincode'] = $customer['postal_code'] ?? '';
            $eway_bill['to_email'] = $customer['email'] ?? '';
            $eway_bill['to_phone'] = $customer['mobile_primary'] ?? '';

            $eway_bill['invoice_number'] = $invoice['invoice_number'] ?? '';
            $eway_bill['invoice_date'] = $invoice['invoice_date'] ?? '';
            $eway_bill['invoice_value'] = $invoice_value;
            $eway_bill['gst_total'] = $gst_total;
            $eway_bill['total_taxable_amount'] = $invoice['total_taxable_amount'] ?? 0;
            $eway_bill['total_cgst'] = $invoice['total_cgst'] ?? 0;
            $eway_bill['total_sgst'] = $invoice['total_sgst'] ?? 0;
            $eway_bill['total_igst'] = $invoice['total_igst'] ?? 0;
            $eway_bill['total_tax_amount'] = $invoice['total_tax_amount'] ?? 0;
            $eway_bill['grand_total'] = $invoice['grand_total'] ?? 0;
        }
        return $eway_bill;
    }
    // --- EWAY BILL ITEMS LOGIC ---
    /**
     * Get items for an e-Way bill
     */
    public function getItems($eway_bill_id)
    {
        $query = "SELECT * FROM eway_bill_items WHERE eway_bill_id = :eway_bill_id ORDER BY item_line_number";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':eway_bill_id', $eway_bill_id);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Copy invoice items to eway_bill_items
     */
    public function copyInvoiceItems($eway_bill_id, $invoice_id)
    {
        $query = "INSERT INTO eway_bill_items (
            eway_bill_id, item_id, item_name, item_description, hsn_sac_code, quantity, unit_of_measurement, unit_price, taxable_amount,
            cgst_percentage, cgst_amount, sgst_percentage, sgst_amount, igst_percentage, igst_amount, total_amount, item_line_number
        )
        SELECT :eway_bill_id, item_id, item_name, item_description, hsn_sac_code, quantity, unit_of_measurement, unit_price, taxable_amount,
            cgst_percentage, cgst_amount, sgst_percentage, sgst_amount, igst_percentage, igst_amount, total_amount, item_line_number
        FROM invoice_items WHERE invoice_id = :invoice_id";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':eway_bill_id', $eway_bill_id);
        $stmt->bindParam(':invoice_id', $invoice_id);
        return $stmt->execute();
    }

    /**
     * Get all e-Way bills for admin
     */
    public function getAll($admin_id, $page = 1, $per_page = 20)
    {
        $offset = ($page - 1) * $per_page;

        $query = "SELECT eb.id, eb.eway_bill_number, eb.eway_bill_date, eb.invoice_id,
                    i.invoice_number, eb.from_state, eb.to_state, eb.distance_km,
                    eb.vehicle_number, eb.eway_bill_status
                FROM {$this->table} eb
                LEFT JOIN invoices i ON eb.invoice_id = i.id
                WHERE eb.admin_id = :admin_id
                ORDER BY eb.eway_bill_date DESC, eb.id DESC
                LIMIT :limit OFFSET :offset";

        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':admin_id', $admin_id);
        $stmt->bindParam(':limit', $per_page, PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $eway_bills = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Get total count
        $count_query = "SELECT COUNT(*) as total FROM {$this->table} WHERE admin_id = :admin_id";
        $count_stmt = $this->db->prepare($count_query);
        $count_stmt->bindParam(':admin_id', $admin_id);
        $count_stmt->execute();
        $result = $count_stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'eway_bills' => $eway_bills,
            'total' => $result['total']
        ];
    }

    /**
     * Update e-Way bill status
     */
    public function updateStatus($admin_id, $eway_bill_id, $status)
    {
        $query = "UPDATE {$this->table} 
                 SET eway_bill_status = :status, updated_at = NOW()
                 WHERE id = :id AND admin_id = :admin_id";

        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':id', $eway_bill_id);
        $stmt->bindParam(':admin_id', $admin_id);
        $stmt->bindParam(':status', $status);

        return $stmt->execute();
    }

    /**
     * Generate QR code data
     */
    public function generateQRCodeData($eway_bill)
    {
        // QR code format: EWAYB{Bill No}|{Date}|{From State}|{To State}|{Distance}|{Vehicle}|{Amount}|{Transporter GSTIN}
        $qr_data = "EWAYB" .
            $eway_bill['eway_bill_number'] . "|" .
            $eway_bill['eway_bill_date'] . "|" .
            $eway_bill['from_state_code'] . "|" .
            $eway_bill['to_state_code'] . "|" .
            $eway_bill['distance_km'] . "|" .
            $eway_bill['vehicle_number'] . "|" .
            $eway_bill['eway_bill_status'];

        return $qr_data;
    }
}
?>