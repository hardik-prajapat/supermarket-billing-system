<?php
require_once 'config.php'; require_admin(); $error='';$readOnly=($_SESSION['role']??'admin')==='cashier';
if($_SERVER['REQUEST_METHOD']==='POST'){
    if($readOnly){http_response_code(403);exit('Cashier accounts can view customer loyalty details but cannot edit customer records.');}
    $id=(int)($_POST['id']??0);$name=trim($_POST['customer_name']??'');$phone=trim($_POST['phone']??'');$email=trim($_POST['email']??'');$address=trim($_POST['address']??'');$discount=max(0,min(50,(float)($_POST['discount_percent']??0)));
    if(!$name)$error='Customer name is required.';
    elseif($id){$s=$conn->prepare('UPDATE customers SET customer_name=?,phone=?,email=?,address=?,discount_percent=? WHERE customer_id=?');$s->bind_param('ssssdi',$name,$phone,$email,$address,$discount,$id);}
    else{$s=$conn->prepare('INSERT INTO customers(customer_name,phone,email,address,discount_percent) VALUES(?,?,?,?,?)');$s->bind_param('ssssd',$name,$phone,$email,$address,$discount);}
    if(!$error&&$s->execute()){header('Location: customers.php');exit;}
}
if(isset($_GET['delete'])){if($readOnly){http_response_code(403);exit('Cashier accounts cannot delete customer records.');}$id=(int)$_GET['delete'];$s=$conn->prepare('DELETE FROM customers WHERE customer_id=?');$s->bind_param('i',$id);$s->execute();}
$edit=null;if(isset($_GET['edit'])){$id=(int)$_GET['edit'];$s=$conn->prepare('SELECT * FROM customers WHERE customer_id=?');$s->bind_param('i',$id);$s->execute();$edit=$s->get_result()->fetch_assoc();}
$q='%'.($_GET['q']??'').'%';$s=$conn->prepare('SELECT * FROM customers WHERE customer_name LIKE ? OR phone LIKE ? ORDER BY customer_id DESC');$s->bind_param('ss',$q,$q);$s->execute();$rows=$s->get_result();include 'header.php';
?>
<h1>Customers & Loyalty</h1><?php if($error):?><div class="alert"><?=e($error)?></div><?php endif;?>
<?php if(!$readOnly):?><div class="form-card"><h2><?=$edit?'Edit':'Add'?> Customer</h2><form method="post"><input type="hidden" name="id" value="<?=e($edit['customer_id']??'')?>"><div class="form-grid"><div><label>Name</label><input name="customer_name" required value="<?=e($edit['customer_name']??'')?>"></div><div><label>Phone</label><input name="phone" value="<?=e($edit['phone']??'')?>"></div><div><label>Email</label><input name="email" value="<?=e($edit['email']??'')?>"></div><div><label>Address</label><input name="address" value="<?=e($edit['address']??'')?>"></div><div><label>Special Discount (%)</label><input type="number" name="discount_percent" min="0" max="50" step="0.01" value="<?=e($edit['discount_percent']??'0')?>"></div></div><div class="form-actions"><button>Save</button></div></form></div><?php endif;?>
<div class="toolbar"><h2>Customer List</h2><form class="search"><input name="q" placeholder="Search customers" value="<?=e($_GET['q']??'')?>"><button>Search</button></form></div>
<div class="panel table-wrap"><table><tr><th>Name</th><th>Phone</th><th>Email</th><th>Member Level</th><th>Points</th><th>Discount</th><?php if(!$readOnly):?><th>Actions</th><?php endif;?></tr><?php while($r=$rows->fetch_assoc()):?><tr><td><?=e($r['customer_name'])?></td><td><?=e($r['phone'])?></td><td><?=e($r['email'])?></td><td><span class="badge"><?=e($r['membership_level'])?></span></td><td><?=$r['loyalty_points']?></td><td><?=e($r['discount_percent'])?>%</td><?php if(!$readOnly):?><td><a href="?edit=<?=$r['customer_id']?>">Edit</a> <a href="?delete=<?=$r['customer_id']?>" onclick="return confirmDelete()">Delete</a></td><?php endif;?></tr><?php endwhile;?></table></div><?php include 'footer.php';?>
