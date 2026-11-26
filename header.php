<?php if(!isset($pageTitle)) $pageTitle="Supermarket Billing System"; ?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?=e($pageTitle)?> | Supermarket ERP</title><link rel="stylesheet" href="style.css"></head><body>
<header class="topbar"><a class="brand" href="index.php"><span class="brand-icon">S</span><span>SuperMart<small>Billing & Inventory ERP</small></span></a><div class="top-note">Management Portal · <?=e($_SESSION['admin_username']??'Admin')?> &nbsp; <a href="logout.php" style="color:#2563eb;text-decoration:none">Logout</a></div></header>
<div class="layout"><aside class="sidebar">
<div class="nav-label">MAIN MENU</div>
<a href="index.php">▦ &nbsp; Dashboard</a><?php if(in_array($_SESSION['role']??'admin',['admin','manager'],true)): ?><a href="categories.php">▤ &nbsp; Categories</a><a href="products.php">▣ &nbsp; Products</a><?php endif; ?><a href="customers.php">♙ &nbsp; Customers</a><a href="invoice_create.php">＋ &nbsp; Create Invoice</a><a href="invoices.php">▧ &nbsp; Invoices</a><a href="returns.php">↩ &nbsp; Returns</a><?php if(in_array($_SESSION['role']??'admin',['admin','manager'],true)): ?><a href="reports.php">▥ &nbsp; Sales & Profit</a><a href="expenses.php">₹ &nbsp; Expenses</a><a href="coupons.php">％ &nbsp; Coupons</a><?php endif; ?><?php if(($_SESSION['role']??'admin')==='admin'): ?><a href="staff.php">♟ &nbsp; Employees</a><?php endif; ?>
<div class="sidebar-foot">BCA 5th Semester<br>Mini Project</div></aside><main class="content">
