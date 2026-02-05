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
eway_bill_id, item_id, item_name, item_description, hsn_sac_code, quantity, unit_of_measurement, unit_price,
taxable_amount,
cgst_percentage, cgst_amount, sgst_percentage, sgst_amount, igst_percentage, igst_amount, total_amount, item_line_number
)
SELECT :eway_bill_id, item_id, item_name, item_description, hsn_sac_code, quantity, unit_of_measurement, unit_price,
taxable_amount,
cgst_percentage, cgst_amount, sgst_percentage, sgst_amount, igst_percentage, igst_amount, total_amount, item_line_number
FROM invoice_items WHERE invoice_id = :invoice_id";
$stmt = $this->db->prepare($query);
$stmt->bindParam(':eway_bill_id', $eway_bill_id);
$stmt->bindParam(':invoice_id', $invoice_id);
return $stmt->execute();
}