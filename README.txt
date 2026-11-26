SUPERMARKET BILLING SYSTEM – BCA 5th Semester Mini Project
=========================================================

TECHNOLOGY
- Frontend: HTML, CSS, JavaScript
- Backend: PHP
- Database: MySQL
- Local server: XAMPP
- Editor: VS Code

INSTALLATION (XAMPP)
1. Install and open XAMPP.
2. Start Apache and MySQL.
3. Extract the "supermarket-billing-system" folder into:
   C:\xampp\htdocs\
4. Open http://localhost/phpmyadmin
5. Select Import and import database.sql from this project folder.
   This creates the database "s_b" used by config.php.
6. Check config.php. Default XAMPP settings are:
   host=localhost, user=root, password= (blank)
7. Open in browser:
   http://localhost/supermarket-billing-system/

MODULES
- Dashboard
- Category Management (Create, Read, Update, Delete, Search)
- Product Management (Create, Read, Update, Delete, Search)
- On-hand versus total stock tracking (for example, 99 / 100) with inventory progress indicators
- Customer Management (Create, Read, Update, Delete, Search)
- Invoice Creation with multiple products, stock checking and automatic stock reduction
- Invoice list, invoice details and print bill
- Cash and card checkout recording, plus UPI QR payment links and payment status tracking
- Product returns with quantity limits, refunds and automatic inventory restocking
- Employee accounts with Admin, Manager and Cashier permissions
- Customer loyalty points, Silver/Gold membership, special discounts and coupons
- Expense tracking and profit reports using product unit costs
- Date-filtered sales reports and CSV export

DATABASE TABLES
1. categories: category master
2. products: product master; linked to categories
3. customers: customer master
4. invoices: invoice header; linked to customers
5. invoice_items: products and quantities for each invoice
6. employees: staff accounts, password hashes and roles
7. coupons: discount code rules and usage limits
8. expenses: dated operating expenses
9. sales_returns and sales_return_items: refunds and returned products

NOTE: The assignment guideline suggests approximately 2–4 related tables. This working billing design uses 5 tables because invoice header and invoice line items are separated to correctly support multiple products per bill and relational database design. Confirm the final schema with your project mentor.

IMPORTANT
- Create the database by importing database.sql before opening the website.
- This is an academic starter project. Test it locally and understand the PHP and SQL before your viva.
- Product records already used in invoices cannot be deleted, and categories with products cannot be deleted, to preserve invoice history.
- Tax rate is entered at invoice creation. Enter the rate required by your faculty/demo; default is 0%.
- Cash and card are recorded as paid at checkout. For UPI, set $merchant_upi_id in config.php to the store's verified UPI ID. The QR encodes the invoice amount and opens a UPI payment request; staff must verify receipt in the merchant UPI app before marking the invoice paid. This demo does not verify payments automatically.
- For an existing database, run payment_migration.sql once in phpMyAdmin against the database named in config.php. New installs receive the payment columns from database.sql.
- For an existing database, also run advanced_features_migration.sql once after payment_migration.sql. It adds the tables and columns for returns, employee roles, loyalty, coupons, expenses and cost-based profit reports. Do not rerun the ALTER statements.
- Run stock_tracking_migration.sql once after advanced_features_migration.sql on existing databases. It adds each product's total-stock baseline and estimates it from current inventory plus recorded sales minus returns.
- Enter each product's purchase/unit cost in Products so the profit report can calculate cost of goods. Existing historical invoices have no recorded unit cost and therefore cannot produce an accurate past margin.
- Loyalty earns 1 point per ₹100 spent. Every 10 points can reduce an invoice by ₹1. Silver membership starts at ₹10,000 lifetime spend and Gold at ₹50,000. Customer-specific discounts and coupon discounts apply at checkout.
- Refunds are calculated proportionally from the original invoice total, returned quantities are restored to inventory, and eligible loyalty points are adjusted.
- The demo admin is admin / admin123. Use Employees to add Manager or Cashier accounts; staff passwords are stored as hashes.
- QR generation loads the pinned QRCode.js library from cdnjs, so the browser needs internet access to display the QR; the UPI payment link remains available as a fallback.

ADMIN LOGIN (local demo)
Username: admin
Password: admin123

Added: Admin login/logout, session protection, and a simple monthly sales bar graph in Reports. Change demo credentials before any real use.
