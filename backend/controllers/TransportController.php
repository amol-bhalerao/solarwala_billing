<?php
/**
 * Transport Controller
 * Handles transporters CRUD for e-way bill
 */
class TransportController
{
    private $table = 'transport_details';
    private $db;
    public function __construct()
    {
        $db_handler = new Database();
        $this->db = $db_handler->connect();
    }
    // GET /api/transport - list all
    public function getIndex()
    {
        $admin_id = $GLOBALS['admin_id'] ?? null;
        if (!$admin_id)
            ResponseHelper::error('Unauthorized', [], 401);
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE admin_id = :admin_id AND is_active = 1 ORDER BY transport_name");
        $stmt->bindParam(':admin_id', $admin_id);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        ResponseHelper::success($rows);
    }
    // POST /api/transport - create
    public function postCreate()
    {
        $admin_id = $GLOBALS['admin_id'] ?? null;
        if (!$admin_id)
            ResponseHelper::error('Unauthorized', [], 401);
        $data = ValidationHelper::getInputData();
        $query = "INSERT INTO {$this->table} (admin_id, transport_name, vehicle_number, vehicle_type, transporter_name, transporter_contact, is_active) VALUES (:admin_id, :transport_name, :vehicle_number, :vehicle_type, :transporter_name, :transporter_contact, 1)";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':admin_id', $admin_id);
        $stmt->bindParam(':transport_name', $data['transport_name']);
        $stmt->bindParam(':vehicle_number', $data['vehicle_number']);
        $stmt->bindParam(':vehicle_type', $data['vehicle_type']);
        $stmt->bindParam(':transporter_name', $data['transporter_name']);
        $stmt->bindParam(':transporter_contact', $data['transporter_contact']);
        $stmt->execute();
        $id = $this->db->lastInsertId();
        ResponseHelper::success(['id' => $id], 'Transporter created', 201);
    }
}
