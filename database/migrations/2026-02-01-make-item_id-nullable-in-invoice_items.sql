-- Allow item_id to be nullable to support ad-hoc items
ALTER TABLE invoice_items MODIFY COLUMN item_id INT NULL;

-- Also make item_id nullable on quotation_items and eway_bill_items for consistency
ALTER TABLE quotation_items MODIFY COLUMN item_id INT NULL;
ALTER TABLE eway_bill_items MODIFY COLUMN item_id INT NULL;