-- Add item_description to invoice_items if not present
ALTER TABLE invoice_items ADD COLUMN item_description LONGTEXT AFTER item_name;