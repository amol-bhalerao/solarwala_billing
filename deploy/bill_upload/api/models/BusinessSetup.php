<?php
/**
 * Business Setup Model
 * Manages business configuration and settings
 */

class BusinessSetup
{
    private $db;
    private $table = 'business_setup';

    public function __construct()
    {
        $db_handler = new Database();
        $this->db = $db_handler->connect();
    }

    /**
     * Get business setup for admin
     */
    public function getByAdminId($admin_id)
    {
        $query = "SELECT * FROM {$this->table} WHERE admin_id = :admin_id";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':admin_id', $admin_id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Check if business setup exists
     */
    public function exists($admin_id)
    {
        $query = "SELECT COUNT(*) as count FROM {$this->table} WHERE admin_id = :admin_id";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':admin_id', $admin_id);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['count'] > 0;
    }

    /**
     * Create business setup
     */
    public function create($admin_id, $data)
    {
        $query = "INSERT INTO {$this->table} 
                 (admin_id, business_name, address_line1, address_line2, city, state, 
                  state_code, postal_code, gstin, pan, email, contact_number, 
                  alternate_contact, website, bank_account_number, bank_ifsc_code, 
                  bank_name, bank_branch, upi_id, is_hsn_applicable, is_sac_applicable) 
                 VALUES (:admin_id, :business_name, :address_line1, :address_line2, :city, :state, 
                         :state_code, :postal_code, :gstin, :pan, :email, :contact_number, 
                         :alternate_contact, :website, :bank_account_number, :bank_ifsc_code, 
                         :bank_name, :bank_branch, :upi_id, :is_hsn_applicable, :is_sac_applicable)";

        $stmt = $this->db->prepare($query);

        // Prepare variables for binding
        $address_line2 = $data['address_line2'] ?? null;
        $pan = $data['pan'] ?? null;
        $alternate_contact = $data['alternate_contact'] ?? null;
        $website = $data['website'] ?? null;
        $bank_branch = $data['bank_branch'] ?? null;
        $upi_id = $data['upi_id'] ?? null;
        $is_hsn = $data['is_hsn_applicable'] ?? true;
        $is_sac = $data['is_sac_applicable'] ?? false;

        $stmt->bindParam(':admin_id', $admin_id);
        $stmt->bindParam(':business_name', $data['business_name']);
        $stmt->bindParam(':address_line1', $data['address_line1']);
        $stmt->bindParam(':address_line2', $address_line2);
        $stmt->bindParam(':city', $data['city']);
        $stmt->bindParam(':state', $data['state']);
        $stmt->bindParam(':state_code', $data['state_code']);
        $stmt->bindParam(':postal_code', $data['postal_code']);
        $stmt->bindParam(':gstin', $data['gstin']);
        $stmt->bindParam(':pan', $pan);
        $stmt->bindParam(':email', $data['email']);
        $stmt->bindParam(':contact_number', $data['contact_number']);
        $stmt->bindParam(':alternate_contact', $alternate_contact);
        $stmt->bindParam(':website', $website);
        $stmt->bindParam(':bank_account_number', $data['bank_account_number']);
        $stmt->bindParam(':bank_ifsc_code', $data['bank_ifsc_code']);
        $stmt->bindParam(':bank_name', $data['bank_name']);
        $stmt->bindParam(':bank_branch', $bank_branch);
        $stmt->bindParam(':upi_id', $upi_id);
        $stmt->bindParam(':is_hsn_applicable', $is_hsn, PDO::PARAM_BOOL);
        $stmt->bindParam(':is_sac_applicable', $is_sac, PDO::PARAM_BOOL);

        return $stmt->execute();
    }

    /**
     * Update business setup
     */
    public function update($admin_id, $data)
    {
        $fields = [];
        $params = [':admin_id' => $admin_id];

        $allowed_fields = [
            'business_name',
            'address_line1',
            'address_line2',
            'city',
            'state',
            'state_code',
            'postal_code',
            'gstin',
            'pan',
            'email',
            'contact_number',
            'alternate_contact',
            'website',
            'bank_account_number',
            'bank_ifsc_code',
            'bank_name',
            'bank_branch',
            'upi_id',
            'is_hsn_applicable',
            'is_sac_applicable',
            'invoice_terms_conditions',
            'quotation_terms_conditions',
            'eway_bill_terms_conditions',
            'invoice_declaration',
            // Added for UI/print/currency settings
            'show_company_logo',
            'show_terms_in_print',
            'company_logo_url',
            'default_currency'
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
        $query = "UPDATE {$this->table} SET " . implode(', ', $fields) . " WHERE admin_id = :admin_id";

        $stmt = $this->db->prepare($query);
        return $stmt->execute($params);
    }

    /**
     * Update business logo
     */
    public function updateLogo($admin_id, $logo_data, $mime_type)
    {
        $query = "UPDATE {$this->table} 
                 SET business_logo = :logo, logo_mime_type = :mime_type, updated_at = NOW()
                 WHERE admin_id = :admin_id";

        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':admin_id', $admin_id);
        $stmt->bindParam(':logo', $logo_data, PDO::PARAM_LOB);
        $stmt->bindParam(':mime_type', $mime_type);

        return $stmt->execute();
    }

    /**
     * Get business logo
     */
    public function getLogo($admin_id)
    {
        $query = "SELECT business_logo, logo_mime_type FROM {$this->table} WHERE admin_id = :admin_id";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':admin_id', $admin_id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Update signature image
     */
    public function updateSignature($admin_id, $signature_data, $mime_type)
    {
        $query = "UPDATE {$this->table} 
                 SET signature_image = :signature, signature_mime_type = :mime_type, updated_at = NOW()
                 WHERE admin_id = :admin_id";

        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':admin_id', $admin_id);
        $stmt->bindParam(':signature', $signature_data, PDO::PARAM_LOB);
        $stmt->bindParam(':mime_type', $mime_type);

        return $stmt->execute();
    }
}
?>