-- (removed early eway_bill_items definition - moved to after `eway_bills` to avoid FK errors)

-- NaVe Pavtibook - Database Schema
-- GST-Compliant Billing & Accounting System
-- MySQL Database Setup

-- Create Database
CREATE DATABASE IF NOT EXISTS `u441114691_pavtibook`;
USE `u441114691_pavtibook`;

-- =============================================
-- ADMIN USERS TABLE
-- =============================================
CREATE TABLE IF NOT EXISTS `admin_users` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `username` VARCHAR(100) UNIQUE NOT NULL,
  `email` VARCHAR(255) UNIQUE NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `first_name` VARCHAR(100),
  `last_name` VARCHAR(100),
  `mobile` VARCHAR(20),
  `is_active` BOOLEAN DEFAULT TRUE,
  `last_login` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_username (username),
  INDEX idx_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- ADMIN SESSIONS TABLE
-- =============================================
CREATE TABLE IF NOT EXISTS `admin_sessions` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `admin_id` INT NOT NULL,
  `token` VARCHAR(64) NOT NULL,
  `ip_address` VARCHAR(45),
  `user_agent` TEXT,
  `expires_at` DATETIME,
  `last_activity` DATETIME DEFAULT NULL,
  `is_active` BOOLEAN DEFAULT TRUE,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`admin_id`) REFERENCES `admin_users` (`id`) ON DELETE CASCADE,
  INDEX idx_token (token),
  INDEX idx_admin_id (admin_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- 1. INVOICE ITEMS (moved)
-- =============================================
-- Consolidated invoice_items definition available later in this file (section 8). Removed duplicate to avoid conflicts.


-- =============================================
-- 3. BUSINESS SETUP TABLE
-- =============================================
CREATE TABLE IF NOT EXISTS `business_setup` (
      `company_logo_url` VARCHAR(500),
      `signature_url` VARCHAR(500),
      `company_stamp_url` VARCHAR(500),
    `show_terms_in_print` BOOLEAN DEFAULT TRUE,
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `admin_id` INT UNIQUE NOT NULL,
  `business_name` VARCHAR(255) NOT NULL,
  `business_logo` LONGBLOB,
  `logo_mime_type` VARCHAR(50),
  `address_line1` VARCHAR(255) NOT NULL,
  `address_line2` VARCHAR(255),
  `city` VARCHAR(100) NOT NULL,
  `state` VARCHAR(100) NOT NULL,
  `state_code` VARCHAR(2) NOT NULL,
  `postal_code` VARCHAR(10) NOT NULL,
  `gstin` VARCHAR(15) UNIQUE NOT NULL,
  `pan` VARCHAR(10),
  `email` VARCHAR(255),
  `contact_number` VARCHAR(20),
  `alternate_contact` VARCHAR(20),
  `website` VARCHAR(255),
  `bank_account_number` VARCHAR(20),
  `bank_ifsc_code` VARCHAR(11),
  `bank_name` VARCHAR(100),
  `bank_branch` VARCHAR(100),
  `upi_id` VARCHAR(100),
  `invoice_terms_conditions` LONGTEXT,
  `quotation_terms_conditions` LONGTEXT,
  `eway_bill_terms_conditions` LONGTEXT,
  `invoice_declaration` LONGTEXT,
  `signature_image` LONGBLOB,
  `signature_mime_type` VARCHAR(50),
  `is_hsn_applicable` BOOLEAN DEFAULT TRUE,
  `is_sac_applicable` BOOLEAN DEFAULT FALSE,
  `show_company_logo` BOOLEAN DEFAULT TRUE,
  `show_company_address` BOOLEAN DEFAULT TRUE,
  `show_company_gstin` BOOLEAN DEFAULT TRUE,
  `show_company_email` BOOLEAN DEFAULT TRUE,
  `show_company_phone` BOOLEAN DEFAULT TRUE,
  `show_bank_details` BOOLEAN DEFAULT FALSE,
  `show_terms_conditions` BOOLEAN DEFAULT TRUE,
  `show_signature` BOOLEAN DEFAULT TRUE,
  `default_currency` VARCHAR(10) DEFAULT 'INR',
  `print_template` VARCHAR(50) DEFAULT 'standard',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`admin_id`) REFERENCES `admin_users` (`id`) ON DELETE CASCADE,
  INDEX idx_admin_id (admin_id),
  INDEX idx_gstin (gstin)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- 4. ITEMS/PRODUCTS/SERVICES TABLE
-- =============================================
CREATE TABLE IF NOT EXISTS `items` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `admin_id` INT NOT NULL,
  `item_name` VARCHAR(255) NOT NULL,
  `item_type` ENUM('Product', 'Service', 'Both') DEFAULT 'Product',
  `item_description` LONGTEXT,
  `hsn_code` VARCHAR(10),
  `sac_code` VARCHAR(10),
  `unit_of_measurement` VARCHAR(20),
  `purchase_price` DECIMAL(12, 2) DEFAULT 0,
  `unit_price` DECIMAL(12, 2) NOT NULL,
  `cgst_percentage` DECIMAL(5, 2) DEFAULT 0,
  `sgst_percentage` DECIMAL(5, 2) DEFAULT 0,
  `igst_percentage` DECIMAL(5, 2) DEFAULT 0,
  `opening_stock` INT DEFAULT 0,
  `current_stock` INT DEFAULT 0,
  `reorder_level` INT DEFAULT 0,
  `item_category` VARCHAR(100),
  `is_active` BOOLEAN DEFAULT TRUE,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`admin_id`) REFERENCES `admin_users` (`id`) ON DELETE CASCADE,
  INDEX idx_admin_id (admin_id),
  INDEX idx_item_name (item_name),
  INDEX idx_hsn_code (hsn_code),
  INDEX idx_sac_code (sac_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- 5. CUSTOMERS TABLE
-- =============================================
CREATE TABLE IF NOT EXISTS `customers` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `admin_id` INT NOT NULL,
  `customer_name` VARCHAR(255) NOT NULL,
  `customer_type` ENUM('Business', 'Individual', 'Government') DEFAULT 'Business',
  `gstin` VARCHAR(15),
  `pan` VARCHAR(10),
  `email` VARCHAR(255),
  `mobile_primary` VARCHAR(20),
  `mobile_alternate` VARCHAR(20),
  `phone` VARCHAR(20),
  `address_line1` VARCHAR(255),
  `address_line2` VARCHAR(255),
  `city` VARCHAR(100),
  `state` VARCHAR(100),
  `state_code` VARCHAR(2),
  `postal_code` VARCHAR(10),
  `billing_address_same` BOOLEAN DEFAULT TRUE,
  `shipping_address_line1` VARCHAR(255),
  `shipping_address_line2` VARCHAR(255),
  `shipping_city` VARCHAR(100),
  `shipping_state` VARCHAR(100),
  `shipping_state_code` VARCHAR(2),
  `shipping_postal_code` VARCHAR(10),
  `credit_limit` DECIMAL(15, 2) DEFAULT 0,
  `credit_period_days` INT DEFAULT 0,
  `opening_balance` DECIMAL(15, 2) DEFAULT 0,
  `opening_balance_type` ENUM('Debit', 'Credit') DEFAULT 'Debit',
  `is_active` BOOLEAN DEFAULT TRUE,
  `notes` LONGTEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`admin_id`) REFERENCES `admin_users` (`id`) ON DELETE CASCADE,
  INDEX idx_admin_id (admin_id),
  INDEX idx_customer_name (customer_name),
  INDEX idx_gstin (gstin)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- 6. TRANSPORT/VEHICLE DETAILS TABLE
-- =============================================
CREATE TABLE IF NOT EXISTS `transport_details` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `admin_id` INT NOT NULL,
  `transport_name` VARCHAR(255),
  `vehicle_number` VARCHAR(20),
  `vehicle_type` ENUM('LCV', 'HCV', 'Auto', 'Bike', 'Other') DEFAULT 'HCV',
  `transporter_name` VARCHAR(255),
  `transporter_contact` VARCHAR(20),
  `lr_number` VARCHAR(50),
  `lr_date` DATE,
  `driver_name` VARCHAR(255),
  `driver_phone` VARCHAR(20),
  `driver_license` VARCHAR(50),
  `is_active` BOOLEAN DEFAULT TRUE,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`admin_id`) REFERENCES `admin_users` (`id`) ON DELETE CASCADE,
  INDEX idx_admin_id (admin_id),
  INDEX idx_vehicle_number (vehicle_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- 7. INVOICES TABLE
-- =============================================
CREATE TABLE IF NOT EXISTS `invoices` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `admin_id` INT NOT NULL,
  `invoice_number` VARCHAR(50) UNIQUE NOT NULL,
  `invoice_date` DATE NOT NULL,
  `customer_id` INT NOT NULL,
  `invoice_type` ENUM('Tax Invoice', 'Bill of Supply', 'Revised Invoice') DEFAULT 'Tax Invoice',
  `supply_type` ENUM('Intra-State', 'Inter-State', 'Import', 'Export') DEFAULT 'Intra-State',
  `delivery_note` VARCHAR(255),
  `buyer_order_no` VARCHAR(100),
  `buyer_order_date` DATE,
  `dispatch_from_address_id` INT,
  `dispatch_date` DATE,
  `port_code` VARCHAR(20),
  `currency` VARCHAR(3) DEFAULT 'INR',
  `reference_number` VARCHAR(100),
  `reference_date` DATE,
  `total_taxable_amount` DECIMAL(15, 2) NOT NULL DEFAULT 0,
  `total_cgst` DECIMAL(15, 2) NOT NULL DEFAULT 0,
  `total_sgst` DECIMAL(15, 2) NOT NULL DEFAULT 0,
  `total_igst` DECIMAL(15, 2) NOT NULL DEFAULT 0,
  `total_tax_amount` DECIMAL(15, 2) NOT NULL DEFAULT 0,
  `grand_total` DECIMAL(15, 2) NOT NULL DEFAULT 0,
  `round_off_amount` DECIMAL(10, 2) DEFAULT 0,
  `notes` LONGTEXT,
  `terms_and_conditions` LONGTEXT,
  `invoice_status` ENUM('Draft', 'Generated', 'Sent', 'Viewed', 'Paid', 'Cancelled') DEFAULT 'Draft',
  `payment_status` ENUM('Unpaid', 'Partial', 'Paid') DEFAULT 'Unpaid',
  `payment_terms` VARCHAR(255),
  `due_date` DATE,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`admin_id`) REFERENCES `admin_users` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`),
  INDEX idx_admin_id (admin_id),
  INDEX idx_invoice_number (invoice_number),
  INDEX idx_invoice_date (invoice_date),
  INDEX idx_customer_id (customer_id),
  INDEX idx_invoice_status (invoice_status),
  INDEX idx_payment_status (payment_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- 8. INVOICE ITEMS TABLE
-- =============================================
CREATE TABLE IF NOT EXISTS `invoice_items` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `invoice_id` INT NOT NULL,
  `item_id` INT,
  `item_name` VARCHAR(255) NOT NULL,
  `item_description` LONGTEXT,
  `hsn_sac_code` VARCHAR(20),
  `quantity` DECIMAL(10, 3) NOT NULL,
  `unit_of_measurement` VARCHAR(20),
  `unit_price` DECIMAL(12, 2) NOT NULL,
  `taxable_amount` DECIMAL(15, 2) NOT NULL,
  `cgst_percentage` DECIMAL(5, 2) DEFAULT 0,
  `cgst_amount` DECIMAL(15, 2) DEFAULT 0,
  `sgst_percentage` DECIMAL(5, 2) DEFAULT 0,
  `sgst_amount` DECIMAL(15, 2) DEFAULT 0,
  `igst_percentage` DECIMAL(5, 2) DEFAULT 0,
  `igst_amount` DECIMAL(15, 2) DEFAULT 0,
  `total_amount` DECIMAL(15, 2) NOT NULL,
  `batch_number` VARCHAR(100),
  `expiry_date` DATE,
  `serial_number` VARCHAR(100),
  `item_line_number` INT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`item_id`) REFERENCES `items` (`id`),
  INDEX idx_invoice_id (invoice_id),
  INDEX idx_item_id (item_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- PAYMENTS TABLE
-- =============================================
CREATE TABLE IF NOT EXISTS `payments` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `admin_id` INT NOT NULL,
  `invoice_id` INT NOT NULL,
  `amount` DECIMAL(12,2) NOT NULL DEFAULT 0,
  `method` VARCHAR(50) NOT NULL DEFAULT 'cash',
  `reference` VARCHAR(255) DEFAULT NULL,
  `note` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE,
  FOREIGN KEY (admin_id) REFERENCES admin_users(id) ON DELETE CASCADE,
  INDEX idx_invoice_id (invoice_id),
  INDEX idx_admin_id (admin_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =============================================
-- 9. E-WAY BILLS TABLE
-- =============================================
CREATE TABLE IF NOT EXISTS `eway_bills` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `admin_id` INT NOT NULL,
  `invoice_id` INT NOT NULL,
  `eway_bill_number` VARCHAR(50) UNIQUE,
  `eway_bill_date` DATE,
  `supply_type` ENUM('Outward-Supply', 'Inward-Supply', 'Intra-State Transfer') DEFAULT 'Outward-Supply',
  `transaction_type` ENUM('Regular', 'Bill to ship to') DEFAULT 'Regular',
  `sub_transaction_type` ENUM('Supply', 'Job Work', 'For Repair', 'For Testing') DEFAULT 'Supply',
  `from_address` VARCHAR(255) NOT NULL,
  `from_state` VARCHAR(100),
  `from_state_code` VARCHAR(2),
  `to_address` VARCHAR(255) NOT NULL,
  `to_state` VARCHAR(100),
  `to_state_code` VARCHAR(2),
  `distance_km` INT,
  `vehicle_number` VARCHAR(20),
  `vehicle_type` VARCHAR(50),
  `transporter_id` INT,
  `gst_in_transporter` VARCHAR(15),
  `transporter_name` VARCHAR(255),
  `eway_bill_validity_from` DATETIME,
  `eway_bill_validity_to` DATETIME,
  `eway_bill_status` ENUM('Generated', 'Printed', 'In-Transit', 'Delivered', 'Rejected', 'Cancelled') DEFAULT 'Generated',
  `qr_code` LONGTEXT,
  `generated_date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`admin_id`) REFERENCES `admin_users` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`),
  FOREIGN KEY (`transporter_id`) REFERENCES `transport_details` (`id`),
  INDEX idx_admin_id (admin_id),
  INDEX idx_invoice_id (invoice_id),
  INDEX idx_eway_bill_number (eway_bill_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- E-WAY BILL ITEMS (moved here so parent table exists before FK creation)
CREATE TABLE IF NOT EXISTS `eway_bill_items` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `eway_bill_id` INT NOT NULL,
  `item_id` INT,
  `item_name` VARCHAR(255) NOT NULL,
  `item_description` LONGTEXT,
  `hsn_sac_code` VARCHAR(20),
  `quantity` DECIMAL(10, 3) NOT NULL,
  `unit_of_measurement` VARCHAR(20),
  `unit_price` DECIMAL(12, 2) NOT NULL,
  `taxable_amount` DECIMAL(15, 2) NOT NULL,
  `cgst_percentage` DECIMAL(5, 2) DEFAULT 0,
  `cgst_amount` DECIMAL(15, 2) DEFAULT 0,
  `sgst_percentage` DECIMAL(5, 2) DEFAULT 0,
  `sgst_amount` DECIMAL(15, 2) DEFAULT 0,
  `igst_percentage` DECIMAL(5, 2) DEFAULT 0,
  `igst_amount` DECIMAL(15, 2) DEFAULT 0,
  `total_amount` DECIMAL(15, 2) NOT NULL,
  `item_line_number` INT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`eway_bill_id`) REFERENCES `eway_bills` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`item_id`) REFERENCES `items` (`id`),
  INDEX idx_eway_bill_id (eway_bill_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- 10. QUOTATIONS TABLE
-- =============================================
CREATE TABLE IF NOT EXISTS `quotations` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `admin_id` INT NOT NULL,
  `quotation_number` VARCHAR(50) UNIQUE NOT NULL,
  `quotation_date` DATE NOT NULL,
  `customer_id` INT NOT NULL,
  `validity_date` DATE,
  `reference_number` VARCHAR(100),
  `total_taxable_amount` DECIMAL(15, 2) NOT NULL DEFAULT 0,
  `total_cgst` DECIMAL(15, 2) NOT NULL DEFAULT 0,
  `total_sgst` DECIMAL(15, 2) NOT NULL DEFAULT 0,
  `total_igst` DECIMAL(15, 2) NOT NULL DEFAULT 0,
  `total_tax_amount` DECIMAL(15, 2) NOT NULL DEFAULT 0,
  `grand_total` DECIMAL(15, 2) NOT NULL DEFAULT 0,
  `notes` LONGTEXT,
  `terms_and_conditions` LONGTEXT,
  `with_gst` BOOLEAN DEFAULT TRUE,
  `quotation_status` ENUM('Draft', 'Generated', 'Sent', 'Accepted', 'Rejected', 'Expired') DEFAULT 'Draft',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`admin_id`) REFERENCES `admin_users` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`),
  INDEX idx_admin_id (admin_id),
  INDEX idx_quotation_number (quotation_number),
  INDEX idx_customer_id (customer_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- 11. QUOTATION ITEMS TABLE
-- =============================================
CREATE TABLE IF NOT EXISTS `quotation_items` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `quotation_id` INT NOT NULL,
  `item_id` INT,
  `item_name` VARCHAR(255) NOT NULL,
  `item_description` LONGTEXT,
  `hsn_sac_code` VARCHAR(20),
  `quantity` DECIMAL(10, 3) NOT NULL,
  `unit_of_measurement` VARCHAR(20),
  `unit_price` DECIMAL(12, 2) NOT NULL,
  `taxable_amount` DECIMAL(15, 2) NOT NULL,
  `cgst_percentage` DECIMAL(5, 2) DEFAULT 0,
  `cgst_amount` DECIMAL(15, 2) DEFAULT 0,
  `sgst_percentage` DECIMAL(5, 2) DEFAULT 0,
  `sgst_amount` DECIMAL(15, 2) DEFAULT 0,
  `igst_percentage` DECIMAL(5, 2) DEFAULT 0,
  `igst_amount` DECIMAL(15, 2) DEFAULT 0,
  `total_amount` DECIMAL(15, 2) NOT NULL,
  `item_line_number` INT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`quotation_id`) REFERENCES `quotations` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`item_id`) REFERENCES `items` (`id`),
  INDEX idx_quotation_id (quotation_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- 12. TRANSACTIONS/LEDGER TABLE
-- =============================================
CREATE TABLE IF NOT EXISTS `transactions` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `admin_id` INT NOT NULL,
  `transaction_date` DATE NOT NULL,
  `transaction_type` ENUM('Invoice', 'Payment Received', 'Expense', 'Purchase', 'Credit Note', 'Debit Note', 'Other') DEFAULT 'Invoice',
  `transaction_reference_type` VARCHAR(50),
  `transaction_reference_id` INT,
  `customer_id` INT,
  `description` VARCHAR(255),
  `amount` DECIMAL(15, 2) NOT NULL,
  `debit_amount` DECIMAL(15, 2) DEFAULT 0,
  `credit_amount` DECIMAL(15, 2) DEFAULT 0,
  `balance` DECIMAL(15, 2) DEFAULT 0,
  `payment_method` ENUM('Cash', 'Cheque', 'Bank Transfer', 'Card', 'Online', 'Other') DEFAULT 'Bank Transfer',
  `reference_number` VARCHAR(100),
  `remarks` LONGTEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`admin_id`) REFERENCES `admin_users` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`),
  INDEX idx_admin_id (admin_id),
  INDEX idx_transaction_date (transaction_date),
  INDEX idx_customer_id (customer_id),
  INDEX idx_transaction_type (transaction_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- 13. CUSTOMER LEDGER VIEW (Materialized)
-- =============================================
CREATE TABLE IF NOT EXISTS `customer_ledger` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `admin_id` INT NOT NULL,
  `customer_id` INT NOT NULL,
  `opening_balance` DECIMAL(15, 2) DEFAULT 0,
  `total_invoiced` DECIMAL(15, 2) DEFAULT 0,
  `total_paid` DECIMAL(15, 2) DEFAULT 0,
  `total_credit_notes` DECIMAL(15, 2) DEFAULT 0,
  `outstanding_balance` DECIMAL(15, 2) DEFAULT 0,
  `last_transaction_date` DATE,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY unique_customer (admin_id, customer_id),
  FOREIGN KEY (`admin_id`) REFERENCES `admin_users` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
  INDEX idx_outstanding_balance (outstanding_balance)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- 14. AUDIT LOG TABLE
-- =============================================
CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `admin_id` INT,
  `action_type` VARCHAR(100) NOT NULL,
  `module` VARCHAR(100),
  `record_id` INT,
  `old_values` JSON,
  `new_values` JSON,
  `ip_address` VARCHAR(45),
  `user_agent` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`admin_id`) REFERENCES `admin_users` (`id`) ON DELETE SET NULL,
  INDEX idx_admin_id (admin_id),
  INDEX idx_created_at (created_at),
  INDEX idx_action_type (action_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- 15. APPLICATION SETTINGS TABLE
-- =============================================
CREATE TABLE IF NOT EXISTS `app_settings` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `admin_id` INT NOT NULL,
  `setting_key` VARCHAR(100) NOT NULL,
  `setting_value` LONGTEXT,
  `setting_type` ENUM('String', 'Number', 'Boolean', 'JSON') DEFAULT 'String',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY unique_setting (admin_id, setting_key),
  FOREIGN KEY (`admin_id`) REFERENCES `admin_users` (`id`) ON DELETE CASCADE,
  INDEX idx_admin_id (admin_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- Create Indexes for Performance
-- =============================================
-- Using IF NOT EXISTS to avoid duplicate key errors on re-runs
CREATE INDEX IF NOT EXISTS idx_invoices_created_date ON invoices(created_at);
CREATE INDEX IF NOT EXISTS idx_invoices_admin_date ON invoices(admin_id, created_at);
CREATE INDEX IF NOT EXISTS idx_quotations_created_date ON quotations(created_at);
CREATE INDEX IF NOT EXISTS idx_customers_admin_active ON customers(admin_id, is_active);
CREATE INDEX IF NOT EXISTS idx_items_admin_active ON items(admin_id, is_active);

-- Sample Admin User (Password: Admin@123 - hashed with bcrypt)
-- INSERT IGNORE: Will skip if username or email already exists (handles duplicates)
INSERT IGNORE INTO `admin_users` (`username`, `email`, `password`, `first_name`, `last_name`, `is_active`)
VALUES ('admin', 'admin@solarwalaa.com', '$2y$10$yMV/yU2iDPl0Ah.qIKETUOpQahwIyQPWXfgxN2fpRXGDPxVJhVKO.', 'Admin', 'User', TRUE);
-- Ensure admin user exists (id=1)
INSERT IGNORE INTO admin_users (id, username, email, password, first_name, last_name, is_active)
VALUES (1, 'admin', 'admin@solarwalaa.com', '$2y$10$yMV/yU2iDPl0Ah.qIKETUOpQahwIyQPWXfgxN2fpRXGDPxVJhVKO.', 'Admin', 'User', TRUE);

-- Insert full business_setup record for admin_id=1 (adjust values as needed)
INSERT IGNORE INTO business_setup (
  admin_id, business_name, business_logo, logo_mime_type, address_line1, address_line2, city, state, state_code, postal_code,
  gstin, pan, email, contact_number, alternate_contact, website, bank_account_number, bank_ifsc_code, bank_name, bank_branch, upi_id,
  invoice_terms_conditions, quotation_terms_conditions, eway_bill_terms_conditions, invoice_declaration, signature_image, signature_mime_type,
  is_hsn_applicable, is_sac_applicable, show_company_logo, show_company_address, show_company_gstin, show_company_email, show_company_phone,
  show_bank_details, show_terms_conditions, show_signature, default_currency, print_template, company_logo_url, signature_url, company_stamp_url, show_terms_in_print
) VALUES (
  1, 'ABLE TECHNOFICIENT (OPC) PRIVATE LIMITED', NULL, NULL, 'SRNO-10/2, KIRADPURA, JASWANTPURA', NULL, 'AURANGABAD', 'Maharashtra', 'MH', '431001',
  '22AAAAA0000A1Z5', 'AAAAA0000A', 'admin@solarwalaa.com', '9999999999', NULL, 'https://www.abletech.com', '1234567890', 'SBIN0000001', 'SBI', 'Aurangabad', 'able@upi',
  'Invoice terms here', 'Quotation terms here', 'Eway bill terms here', 'Invoice declaration here', NULL, NULL,
  TRUE, FALSE, TRUE, TRUE, TRUE, TRUE, TRUE,
  FALSE, TRUE, TRUE, 'INR', 'standard', 'https://www.solarwalaa.com/assets/img/logo.png', NULL, NULL, TRUE
);