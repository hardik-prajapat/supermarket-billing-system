<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "s_b";
// Set this to the store's verified UPI ID (VPA), e.g. store@bank.
$merchant_upi_id = '7878010287@ybl';

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");
if (session_status() === PHP_SESSION_NONE) session_start();
function require_admin() {
    if (empty($_SESSION['admin_logged_in'])) { header('Location: login.php'); exit; }
    $role = $_SESSION['role'] ?? 'admin';
    $page = basename($_SERVER['SCRIPT_NAME'] ?? '');
    $allowed = [
        'staff.php' => ['admin'],
        'index.php' => ['admin','manager','cashier'],
        'invoice_create.php' => ['admin','manager','cashier'],
        'invoice_view.php' => ['admin','manager','cashier'],
        'invoices.php' => ['admin','manager','cashier'],
        'returns.php' => ['admin','manager','cashier'],
        'customers.php' => ['admin','manager','cashier'],
    ];
    $roles = $allowed[$page] ?? ['admin','manager'];
    if (!in_array($role, $roles, true)) { http_response_code(403); exit('You do not have permission to access this page.'); }
}
function require_roles(array $roles) {
    require_admin();
    if (!in_array($_SESSION['role'] ?? 'admin', $roles, true)) { http_response_code(403); exit('You do not have permission to access this page.'); }
}
function csrf_token() { if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); return $_SESSION['csrf_token']; }

function e($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function money($value) { return "₹" . number_format((float)$value, 2); }
?>
