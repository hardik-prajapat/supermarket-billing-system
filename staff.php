<?php
require_once 'config.php'; require_roles(['admin']);
$error=''; $notice='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (!hash_equals(csrf_token(), $_POST['csrf_token'] ?? '')) $error='Session expired. Refresh and try again.';
    elseif (isset($_POST['toggle_id'])) {
        $id=(int)$_POST['toggle_id'];
        if ($id===(int)($_SESSION['employee_id']??0)) $error='You cannot deactivate your own account.';
        else { $st=$conn->prepare('UPDATE employees SET is_active=IF(is_active=1,0,1) WHERE employee_id=?');$st->bind_param('i',$id);$st->execute();$notice='Staff status updated.'; }
    } else {
        $username=trim($_POST['username']??'');$fullName=trim($_POST['full_name']??'');$password=$_POST['password']??'';$role=$_POST['role']??'cashier';
        if ($username===''||$fullName===''||strlen($password)<8||!in_array($role,['manager','cashier'],true)) $error='Enter a name, username, role and password of at least 8 characters.';
        else { $hash=password_hash($password,PASSWORD_DEFAULT);$st=$conn->prepare('INSERT INTO employees(username,full_name,password_hash,role) VALUES(?,?,?,?)');$st->bind_param('ssss',$username,$fullName,$hash,$role);try{$st->execute();$notice='Staff account created.';}catch(Throwable $ex){$error='Username is already in use or account could not be created.';} }
    }
}
$rows=$conn->query('SELECT employee_id,username,full_name,role,is_active,created_at FROM employees ORDER BY employee_id DESC');
include 'header.php';
?>
<h1>Employee & Role Management</h1><p class="muted">Create manager and cashier accounts. Admin access uses the existing admin login.</p>
<?php if($error):?><div class="alert"><?=e($error)?></div><?php endif;?><?php if($notice):?><div class="payment-success"><?=e($notice)?></div><?php endif;?>
<div class="form-card"><h2>Add Staff Account</h2><form method="post"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><div class="form-grid" style="margin-top:16px"><div><label>Full Name</label><input name="full_name" required></div><div><label>Username</label><input name="username" required autocomplete="off"></div><div><label>Password (8+ characters)</label><input type="password" name="password" minlength="8" required></div><div><label>Role</label><select name="role"><option value="cashier">Cashier</option><option value="manager">Manager</option></select></div></div><div class="form-actions"><button>Create Account</button></div></form></div>
<div class="panel table-wrap"><h2>Staff Accounts</h2><table><tr><th>Name</th><th>Username</th><th>Role</th><th>Status</th><th>Action</th></tr><?php while($r=$rows->fetch_assoc()):?><tr><td><?=e($r['full_name'])?></td><td><?=e($r['username'])?></td><td><?=e(ucfirst($r['role']))?></td><td><?=$r['is_active']?'Active':'Inactive'?></td><td><form method="post"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="toggle_id" value="<?=$r['employee_id']?>"><button class="btn secondary small" type="submit"><?=$r['is_active']?'Deactivate':'Activate'?></button></form></td></tr><?php endwhile;?></table></div>
<?php include 'footer.php';?>
