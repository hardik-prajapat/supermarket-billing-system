<?php
require_once 'config.php';
if (!empty($_SESSION['admin_logged_in'])) { header('Location: index.php'); exit; }
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
 $username=trim($_POST['username']??''); $password=$_POST['password']??'';
 // Starter credentials for local academic demo. Change before real deployment.
 $account = null;
 try { $staff = $conn->prepare('SELECT employee_id,username,password_hash,role FROM employees WHERE username=? AND is_active=1 LIMIT 1'); $staff->bind_param('s',$username); $staff->execute(); $account=$staff->get_result()->fetch_assoc(); } catch (Throwable $ignored) { /* The original demo admin remains usable before migration. */ }
 if (!empty($account) && password_verify($password,$account['password_hash'])) {
  session_regenerate_id(true); $_SESSION['admin_logged_in']=true; $_SESSION['admin_username']=$account['username']; $_SESSION['role']=$account['role']; $_SESSION['employee_id']=(int)$account['employee_id']; header('Location: index.php'); exit;
 }
 if ($username==='admin' && $password==='admin123') { session_regenerate_id(true); $_SESSION['admin_logged_in']=true; $_SESSION['admin_username']='admin'; $_SESSION['role']='admin'; $_SESSION['employee_id']=null; header('Location: index.php'); exit; }
 $error='Incorrect username or password.';
}
?><!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Admin Login</title><link rel="stylesheet" href="style.css"></head><body class="login-page"><div class="login-card"><div class="brand-icon">S</div><h1>SuperMart Admin</h1><p class="muted">Sign in to manage billing and inventory</p><?php if($error):?><div class="alert"><?=e($error)?></div><?php endif;?><form method="post"><label>Username</label><input name="username" required autocomplete="username"><label>Password</label><input name="password" type="password" required autocomplete="current-password"><button class="login-btn" type="submit">Login</button></form><small>Demo login: admin / admin123</small></div></body></html>
