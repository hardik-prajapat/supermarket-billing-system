-- Run once against the database configured in config.php (currently s_b).
ALTER TABLE products ADD COLUMN cost_price DECIMAL(10,2) NOT NULL DEFAULT 0;
ALTER TABLE invoice_items ADD COLUMN unit_cost DECIMAL(10,2) NOT NULL DEFAULT 0;
ALTER TABLE invoices ADD COLUMN discount DECIMAL(10,2) NOT NULL DEFAULT 0, ADD COLUMN points_redeemed INT NOT NULL DEFAULT 0, ADD COLUMN points_earned INT NOT NULL DEFAULT 0, ADD COLUMN points_reversed INT NOT NULL DEFAULT 0, ADD COLUMN points_recredited INT NOT NULL DEFAULT 0, ADD COLUMN coupon_code VARCHAR(40) NULL;
ALTER TABLE customers ADD COLUMN loyalty_points INT NOT NULL DEFAULT 0, ADD COLUMN lifetime_spend DECIMAL(12,2) NOT NULL DEFAULT 0, ADD COLUMN membership_level ENUM('Standard','Silver','Gold') NOT NULL DEFAULT 'Standard', ADD COLUMN discount_percent DECIMAL(5,2) NOT NULL DEFAULT 0;

CREATE TABLE IF NOT EXISTS employees (
  employee_id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(60) NOT NULL UNIQUE,
  full_name VARCHAR(120) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','manager','cashier') NOT NULL DEFAULT 'cashier',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE IF NOT EXISTS coupons (
  coupon_id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(40) NOT NULL UNIQUE,
  discount_type ENUM('percent','fixed') NOT NULL,
  discount_value DECIMAL(10,2) NOT NULL,
  min_order DECIMAL(10,2) NOT NULL DEFAULT 0,
  expires_at DATE NULL,
  max_uses INT NULL,
  used_count INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1
);
CREATE TABLE IF NOT EXISTS expenses (
  expense_id INT AUTO_INCREMENT PRIMARY KEY,
  category ENUM('Rent','Electricity','Salaries','Supplies','Other') NOT NULL DEFAULT 'Other',
  description VARCHAR(255) NOT NULL,
  amount DECIMAL(10,2) NOT NULL,
  expense_date DATE NOT NULL,
  created_by INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY(created_by) REFERENCES employees(employee_id) ON DELETE SET NULL
);
CREATE TABLE IF NOT EXISTS sales_returns (
  return_id INT AUTO_INCREMENT PRIMARY KEY,
  invoice_id INT NOT NULL,
  employee_id INT NULL,
  refund_total DECIMAL(10,2) NOT NULL,
  reason VARCHAR(255) NOT NULL,
  return_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY(invoice_id) REFERENCES invoices(invoice_id) ON DELETE RESTRICT,
  FOREIGN KEY(employee_id) REFERENCES employees(employee_id) ON DELETE SET NULL
);
CREATE TABLE IF NOT EXISTS sales_return_items (
  return_item_id INT AUTO_INCREMENT PRIMARY KEY,
  return_id INT NOT NULL,
  invoice_item_id INT NOT NULL,
  product_id INT NOT NULL,
  quantity INT NOT NULL,
  unit_refund DECIMAL(10,2) NOT NULL,
  unit_cost DECIMAL(10,2) NOT NULL DEFAULT 0,
  FOREIGN KEY(return_id) REFERENCES sales_returns(return_id) ON DELETE CASCADE,
  FOREIGN KEY(invoice_item_id) REFERENCES invoice_items(item_id) ON DELETE RESTRICT,
  FOREIGN KEY(product_id) REFERENCES products(product_id) ON DELETE RESTRICT
);
