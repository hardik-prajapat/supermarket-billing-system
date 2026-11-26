-- Run once on the database selected in config.php to enable payment tracking
-- for an existing installation. New installations get these fields from database.sql.
ALTER TABLE invoices
    ADD COLUMN payment_status ENUM('unpaid','paid') NOT NULL DEFAULT 'unpaid',
    ADD COLUMN payment_method VARCHAR(30) NULL,
    ADD COLUMN paid_at DATETIME NULL;
