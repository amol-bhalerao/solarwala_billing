<?php

class Payment
{
    private $db;
    private $table = 'payments';

    public function __construct()
    {
        $db_handler = new Database();
        $this->db = $db_handler->connect();
    }

    public function create($admin_id, $invoice_id, $data)
    {
        try {
            $query = "INSERT INTO {$this->table} (admin_id, invoice_id, amount, method, reference, note)
                      VALUES (:admin_id, :invoice_id, :amount, :method, :reference, :note)";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':admin_id', $admin_id);
            $stmt->bindParam(':invoice_id', $invoice_id);
            $stmt->bindParam(':amount', $data['amount']);
            $stmt->bindParam(':method', $data['method']);
            $stmt->bindParam(':reference', $data['reference']);
            $stmt->bindParam(':note', $data['note']);
            if ($stmt->execute()) {
                return $this->db->lastInsertId();
            }
            return false;
        } catch (Exception $e) {
            return 'DB_ERROR: ' . $e->getMessage();
        }
    }

    public function getByInvoice($invoice_id)
    {
        $query = "SELECT * FROM {$this->table} WHERE invoice_id = :invoice_id ORDER BY created_at DESC";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':invoice_id', $invoice_id);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function sumByInvoice($invoice_id)
    {
        $query = "SELECT SUM(amount) as received FROM {$this->table} WHERE invoice_id = :invoice_id";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':invoice_id', $invoice_id);
        $stmt->execute();
        $res = $stmt->fetch(PDO::FETCH_ASSOC);
        return $res['received'] ?? 0;
    }
}
