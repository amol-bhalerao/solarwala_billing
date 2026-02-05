<?php
/**
 * Item/Product Model
 * Manages items, products, and services
 */

class Item
{
    private $db;
    private $table = 'items';

    public function __construct()
    {
        $db_handler = new Database();
        $this->db = $db_handler->connect();
    }

    /**
     * Get all items for admin (paginated)
     */
    public function getAll($admin_id, $page = 1, $per_page = 20)
    {
        $offset = ($page - 1) * $per_page;

        $query = "SELECT id, item_name, item_type, item_description, hsn_code, sac_code, 
                         unit_of_measurement, purchase_price, unit_price, cgst_percentage, sgst_percentage, 
                         igst_percentage, current_stock, reorder_level, item_category, is_active
                  FROM {$this->table} 
                  WHERE admin_id = :admin_id 
                  AND is_active = TRUE
                  ORDER BY item_name ASC 
                  LIMIT :limit OFFSET :offset";

        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':admin_id', $admin_id);
        $stmt->bindParam(':limit', $per_page, PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Get total count
        $count_query = "SELECT COUNT(*) as total FROM {$this->table} WHERE admin_id = :admin_id AND is_active = TRUE";
        $count_stmt = $this->db->prepare($count_query);
        $count_stmt->bindParam(':admin_id', $admin_id);
        $count_stmt->execute();
        $result = $count_stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'items' => $items,
            'total' => $result['total']
        ];
    }

    /**
     * Get item by ID
     */
    public function getById($admin_id, $item_id)
    {
        $query = "SELECT * FROM {$this->table} 
                 WHERE id = :id AND admin_id = :admin_id";

        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':id', $item_id);
        $stmt->bindParam(':admin_id', $admin_id);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Search items
     */
    public function search($admin_id, $search_term)
    {
        $query = "SELECT id, item_name, item_type, item_description, hsn_code, sac_code, 
                         purchase_price, unit_price, cgst_percentage, sgst_percentage, igst_percentage
                  FROM {$this->table} 
                  WHERE admin_id = :admin_id 
                  AND (item_name LIKE :search OR item_description LIKE :search 
                       OR hsn_code LIKE :search OR sac_code LIKE :search)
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
     * Create new item
     */
    public function create($admin_id, $data)
    {
        $query = "INSERT INTO {$this->table} 
                 (admin_id, item_name, item_type, item_description, hsn_code, sac_code, 
                  unit_of_measurement, purchase_price, unit_price, cgst_percentage, sgst_percentage, 
                  igst_percentage, opening_stock, current_stock, reorder_level, 
                  item_category, is_active) 
                 VALUES (:admin_id, :item_name, :item_type, :item_description, :hsn_code, :sac_code, 
                         :unit_of_measurement, :purchase_price, :unit_price, :cgst_percentage, :sgst_percentage, 
                         :igst_percentage, :opening_stock, :current_stock, :reorder_level, 
                         :item_category, TRUE)";

        $stmt = $this->db->prepare($query);

        $item_description = $data['item_description'] ?? null;
        $item_type = $data['item_type'] ?? 'Product';
        $hsn_code = $data['hsn_code'] ?? null;
        $sac_code = $data['sac_code'] ?? null;

        // Convert empty strings to null for optional fields
        $hsn_code = ($hsn_code === '') ? null : $hsn_code;
        $sac_code = ($sac_code === '') ? null : $sac_code;
        $item_description = ($item_description === '') ? null : $item_description;

        $unit_of_measurement = $data['unit_of_measurement'] ?? 'Nos';
        $purchase_price = $data['purchase_price'] ?? 0;
        $cgst_percentage = $data['cgst_percentage'] ?? 0;
        $sgst_percentage = $data['sgst_percentage'] ?? 0;
        $igst_percentage = $data['igst_percentage'] ?? 0;
        $opening_stock = $data['opening_stock'] ?? 0;
        $reorder_level = $data['reorder_level'] ?? 0;
        $item_category = $data['item_category'] ?? null;
        $item_category = ($item_category === '') ? null : $item_category;

        $stmt->bindParam(':admin_id', $admin_id);
        $stmt->bindParam(':item_name', $data['item_name']);
        $stmt->bindParam(':item_type', $item_type);
        $stmt->bindParam(':item_description', $item_description);
        $stmt->bindParam(':hsn_code', $hsn_code);
        $stmt->bindParam(':sac_code', $sac_code);
        $stmt->bindParam(':unit_of_measurement', $unit_of_measurement);
        $stmt->bindParam(':purchase_price', $purchase_price);
        $stmt->bindParam(':unit_price', $data['unit_price']);
        $stmt->bindParam(':cgst_percentage', $cgst_percentage);
        $stmt->bindParam(':sgst_percentage', $sgst_percentage);
        $stmt->bindParam(':igst_percentage', $igst_percentage);
        $stmt->bindParam(':opening_stock', $opening_stock, PDO::PARAM_INT);
        $stmt->bindParam(':current_stock', $opening_stock, PDO::PARAM_INT);
        $stmt->bindParam(':reorder_level', $reorder_level, PDO::PARAM_INT);
        $stmt->bindParam(':item_category', $item_category);

        try {
            if ($stmt->execute()) {
                return $this->db->lastInsertId();
            }
        } catch (PDOException $e) {
            // Log error for debugging
            error_log("Item create error: " . $e->getMessage());
            throw new Exception("Database error: " . $e->getMessage());
        }

        return false;
    }

    /**
     * Update item
     */
    public function update($admin_id, $item_id, $data)
    {
        $fields = [];
        $params = [':admin_id' => $admin_id, ':id' => $item_id];

        $allowed_fields = [
            'item_name',
            'item_type',
            'item_description',
            'hsn_code',
            'sac_code',
            'unit_of_measurement',
            'purchase_price',
            'unit_price',
            'cgst_percentage',
            'sgst_percentage',
            'igst_percentage',
            'reorder_level',
            'item_category',
            'is_active'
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
     * Update stock
     */
    public function updateStock($admin_id, $item_id, $quantity)
    {
        $query = "UPDATE {$this->table} 
                 SET current_stock = current_stock - :quantity, updated_at = NOW()
                 WHERE id = :id AND admin_id = :admin_id";

        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':id', $item_id);
        $stmt->bindParam(':admin_id', $admin_id);
        $stmt->bindParam(':quantity', $quantity);

        return $stmt->execute();
    }

    /**
     * Delete item
     */
    public function delete($admin_id, $item_id)
    {
        $query = "DELETE FROM {$this->table} 
                 WHERE id = :id AND admin_id = :admin_id";

        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':id', $item_id);
        $stmt->bindParam(':admin_id', $admin_id);

        return $stmt->execute();
    }
}
?>