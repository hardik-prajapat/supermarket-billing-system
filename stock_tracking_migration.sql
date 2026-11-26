-- Run once after advanced_features_migration.sql on an existing installation.
ALTER TABLE products ADD COLUMN total_stock INT NOT NULL DEFAULT 0;

-- Estimate original stock for existing products from current stock plus net recorded sales.
UPDATE products p
LEFT JOIN (
  SELECT ii.product_id, SUM(ii.quantity) quantity_sold
  FROM invoice_items ii GROUP BY ii.product_id
) sold ON sold.product_id=p.product_id
LEFT JOIN (
  SELECT sri.product_id, SUM(sri.quantity) quantity_returned
  FROM sales_return_items sri GROUP BY sri.product_id
) returned ON returned.product_id=p.product_id
SET p.total_stock=p.stock+COALESCE(sold.quantity_sold,0)-COALESCE(returned.quantity_returned,0);
